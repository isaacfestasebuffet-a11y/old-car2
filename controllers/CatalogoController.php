<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/produto.php';
require_once __DIR__ . '/../models/categoria.php';
require_once __DIR__ . '/../models/cliente.php';
require_once __DIR__ . '/../models/interesse.php';
require_once __DIR__ . '/../models/mensagem.php';

// Busca de veículos (filtros), página do veículo, "Tenho interesse" e "Meus interesses".
// Só demonstrar interesse e conversar com o vendedor exigem login.
class CatalogoController
{
    private const ORDENS = [
        'relevancia' => 'Mais relevantes',
        'preco_asc'  => 'Menor preço',
        'preco_desc' => 'Maior preço',
        'ano_asc'    => 'Mais antigos',
        'ano_desc'   => 'Mais novos',
        'km_asc'     => 'Menor quilometragem',
        'recentes'   => 'Chegaram por último',
    ];

    public function index(): void
    {
        $produtoModel = new Produto();

        $texto = fn(string $k, int $max) => mb_substr(trim((string)($_GET[$k] ?? '')), 0, $max);
        $q = $texto('q', 60);
        $ordem = array_key_exists($_GET['ordem'] ?? '', self::ORDENS) ? (string)$_GET['ordem'] : 'relevancia';
        $mostrarReservados = ($_GET['reservados'] ?? '1') !== '0';

        $filtros = [
            'q'           => $q,
            'categoria'   => (int)($_GET['categoria'] ?? 0) ?: '',
            'marca'       => $texto('marca', 30),
            'cor'         => $texto('cor', 30),
            'cambio'      => $texto('cambio', 20),
            'combustivel' => $texto('combustivel', 20),
            'ano_de'      => $this->ano($_GET['ano_de'] ?? ''),
            'ano_ate'     => $this->ano($_GET['ano_ate'] ?? ''),
            'preco_min'   => $this->numero($_GET['preco_min'] ?? ''),
            'preco_max'   => $this->numero($_GET['preco_max'] ?? ''),
        ];

        try {
            $veiculos = $produtoModel->buscarCatalogo($filtros + [
                'status' => $mostrarReservados ? 'ativos' : 'disponivel',
                'ordem'  => $ordem,
            ]);
            $categorias = (new Categoria())->listarAtivas();
            $marcas = $produtoModel->marcas();
            $cores = $produtoModel->cores();
            $cambios = $produtoModel->cambios();
            $combustiveis = $produtoModel->combustiveis();
            $limites = $produtoModel->limites();
            $contagem = $produtoModel->contarAtivosPorCategoria();
        } catch (PDOException $e) {
            error_log('OLD CAR catálogo: ' . $e->getMessage());
            $veiculos = $categorias = $marcas = $cores = $cambios = $combustiveis = $contagem = [];
            $limites = ['ano_min' => 1940, 'ano_max' => (int)date('Y'), 'preco_min' => 0, 'preco_max' => 0];
            $erro = 'Não foi possível carregar os veículos. Confira se o banco old-car foi importado.';
        }

        // Filtros ativos viram "chips" removíveis
        $nomesCategoria = array_column($categorias, 'nome', 'id');
        $chips = [];
        $rotulos = [
            'q' => fn($v) => '"' . $v . '"',
            'categoria' => fn($v) => $nomesCategoria[$v] ?? 'Categoria',
            'marca' => fn($v) => $v, 'cor' => fn($v) => $v, 'cambio' => fn($v) => $v, 'combustivel' => fn($v) => $v,
            'ano_de' => fn($v) => 'A partir de ' . $v, 'ano_ate' => fn($v) => 'Até ' . $v,
            'preco_min' => fn($v) => 'Mín. ' . moeda($v), 'preco_max' => fn($v) => 'Máx. ' . moeda($v),
        ];
        $base = array_filter($filtros + ['ordem' => $ordem !== 'relevancia' ? $ordem : '', 'reservados' => $mostrarReservados ? '' : '0'], fn($v) => $v !== '' && $v !== null);
        foreach ($filtros as $k => $v) {
            if ($v === '' || $v === null) { continue; }
            $sem = $base;
            unset($sem[$k]);
            $chips[] = ['rotulo' => $rotulos[$k]($v), 'url' => rota('catalogo', 'index', $sem)];
        }

        $ordens = self::ORDENS;
        $categoriaAtual = $filtros['categoria'] !== '' ? ($nomesCategoria[$filtros['categoria']] ?? null) : null;
        $ok = $ok ?? Auth::flash('flash_ok');
        $erro = $erro ?? Auth::flash('flash_erro');

        require __DIR__ . '/../views/catalogo.php';
    }

    public function detalhe(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $produtoModel = new Produto();
        $veiculo = $id > 0 ? $produtoModel->detalhe($id) : null;

        if (!$veiculo) {
            $_SESSION['flash_erro'] = 'Veículo não encontrado. Ele pode ter sido removido do estoque.';
            header("Location: " . rota('catalogo'));
            exit;
        }

        $fotos = $produtoModel->fotos($id);
        if (!$fotos) {
            $fotos = [['url' => $veiculo['imagem'] ?: '', 'credito' => null, 'fonte_url' => null]];
        }
        $similares = !empty($veiculo['id_categoria']) ? $produtoModel->similares($veiculo, 4) : [];

        // Interesse em aberto deste cliente: mostra o botão de bate-papo no lugar de "Tenho interesse"
        $interesse = null;
        $naoLidas = 0;
        if (Auth::isLoggedIn() && !Auth::isAdmin()) {
            try {
                $interesse = (new Interesse())->abertoDoUsuario((int)$_SESSION['usuario_id'], $id);
                if ($interesse) {
                    $naoLidas = (new Mensagem())->naoLidasPorInteresse((int)$_SESSION['usuario_id'])[(int)$interesse['id_interesse']] ?? 0;
                }
            } catch (PDOException $e) {
                $interesse = null;
            }
        }

        $ok = Auth::flash('flash_ok');
        $erro = Auth::flash('flash_erro');
        $abrirChat = ($_GET['chat'] ?? '') === '1';

        require __DIR__ . '/../views/veiculo.php';
    }

    // "Tenho interesse": registra o interesse e libera o bate-papo com o vendedor.
    // Com ajax=1 responde JSON (a página troca o botão sem recarregar).
    public function interesse(): void
    {
        $ajax = (($_POST['ajax'] ?? '') === '1');
        $id = (int)($_POST['id'] ?? 0);
        $destino = rota('catalogo', 'detalhe', ['id' => $id]);

        if (!Auth::isLoggedIn()) {
            $_SESSION['retorno'] = $destino;
            $_SESSION['flash_erro'] = 'Entre ou crie sua conta para avisar o vendedor do seu interesse.';
            if ($ajax) {
                json_saida(['login' => true, 'url' => rota('auth', 'form')]);
            }
            header("Location: " . rota('auth', 'form'));
            exit;
        }

        if (Auth::isAdmin()) {
            $this->saida($ajax, ['erro' => 'Contas de administrador não registram interesse em veículos.'], 403, $destino);
        }

        $veiculo = $id > 0 ? (new Produto())->detalhe($id) : null;
        if (!$veiculo || ($veiculo['status_veiculo'] ?? '') !== 'disponivel') {
            $this->saida($ajax, ['erro' => 'Este veículo não está disponível para negociação no momento.'], 409, $destino);
        }

        try {
            $res = (new Interesse())->registrar((int)$_SESSION['usuario_id'], $id);
            if ($res['status'] === 'ok') {
                (new Cliente())->registrarInteresse($_SESSION['nome'] ?? 'Cliente', $_SESSION['email'] ?? '', $id);
            }
        } catch (PDOException $e) {
            $this->saida($ajax, ['erro' => 'Não foi possível registrar seu interesse agora. Tente de novo.'], 500, $destino);
        }

        $mensagem = $res['status'] === 'ok'
            ? 'Interesse registrado! Agora você pode conversar com o vendedor.'
            : 'Você já demonstrou interesse neste veículo. Continue a conversa com o vendedor.';
        $this->saida($ajax, ['ok' => true, 'id' => $res['id'], 'novo' => $res['status'] === 'ok', 'mensagem' => $mensagem],
            200, $destino . '&chat=1', $mensagem);
    }

    public function meus_interesses(): void
    {
        Auth::requireLogin();
        if (Auth::isAdmin()) {
            header("Location: " . rota('chat', 'admin'));
            exit;
        }
        $interesses = (new Interesse())->listarPorUsuario((int)$_SESSION['usuario_id']);
        $naoLidas = [];
        try {
            $naoLidas = (new Mensagem())->naoLidasPorInteresse((int)$_SESSION['usuario_id']);
        } catch (Throwable $e) {
            $naoLidas = [];
        }
        $ok = Auth::flash('flash_ok');
        $erro = Auth::flash('flash_erro');
        require __DIR__ . '/../views/meus_interesses.php';
    }

    public function cancelar_interesse(): void
    {
        Auth::requireLogin();
        $id = (int)($_POST['id'] ?? 0);
        try {
            $ok = $id > 0 && (new Interesse())->cancelarDoUsuario($id, (int)$_SESSION['usuario_id']);
            $_SESSION[$ok ? 'flash_ok' : 'flash_erro'] = $ok ? 'Interesse cancelado.' : 'Não foi possível cancelar este interesse.';
        } catch (PDOException $e) {
            $_SESSION['flash_erro'] = 'Não foi possível cancelar este interesse.';
        }
        header("Location: " . rota('catalogo', 'meus_interesses'));
        exit;
    }

    private function saida(bool $ajax, array $dados, int $codigo, string $destino, ?string $flashOk = null): void
    {
        if ($ajax) {
            json_saida($dados, $codigo);
        }
        if (!empty($dados['erro'])) {
            $_SESSION['flash_erro'] = $dados['erro'];
        } elseif ($flashOk) {
            $_SESSION['flash_ok'] = $flashOk;
        }
        header("Location: " . $destino);
        exit;
    }

    private function numero($v): string
    {
        $v = str_replace(['.', ','], ['', '.'], trim((string)$v));
        return (is_numeric($v) && (float)$v >= 0) ? (string)(int)$v : '';
    }

    private function ano($v): string
    {
        $v = (int)$v;
        return ($v >= 1886 && $v <= (int)date('Y') + 1) ? (string)$v : '';
    }
}
