<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/produto.php';
require_once __DIR__ . '/../models/categoria.php';

// Painel: cadastrar, editar e excluir veículos (com até 3 fotos: link ou envio de arquivo).
class ProdutoController
{
    public const COMBUSTIVEIS = ['Gasolina', 'Álcool', 'Diesel', 'Flex', 'Elétrico'];
    public const CAMBIOS = ['Manual', 'Automático'];

    public function index(?string $erro = null, ?array $editarPost = null, ?array $fotosPost = null): void
    {
        Auth::requireAdmin();
        $produtoModel = new Produto();

        $filtros = [
            'q'         => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60),
            'categoria' => (int)($_GET['categoria'] ?? 0) ?: '',
            'status'    => in_array($_GET['status'] ?? '', Produto::STATUS, true) ? $_GET['status'] : '',
        ];
        $produtos = $produtoModel->buscarCatalogo($filtros + ['ordem' => 'recentes']);
        $categorias = (new Categoria())->listarAtivas();

        $editar = $editarPost;
        $fotos = $fotosPost ?? [];
        if ($editar === null && isset($_GET['id'])) {
            $editar = $produtoModel->detalhe((int)$_GET['id']);
            $fotos = $editar ? $produtoModel->fotos((int)$editar['id_carro']) : [];
            if (!$editar) {
                $erro = 'Veículo não encontrado.';
            }
        }
        $skuSugerido = $editar['sku'] ?? $produtoModel->proximoSku();
        $combustiveis = self::COMBUSTIVEIS;
        $cambios = self::CAMBIOS;
        $erro = $erro ?? Auth::flash('flash_erro');
        $ok = Auth::flash('flash_ok');

        require __DIR__ . '/../views/produtos.php';
    }

    public function salvar(): void
    {
        Auth::requireAdmin();
        $id = (int)($_POST['id'] ?? 0);
        $txt = fn(string $k, int $max) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
        $intOuNulo = fn(string $k) => ($_POST[$k] ?? '') === '' ? null : (int)$_POST[$k];
        $precoBruto = str_replace(['.', ','], ['', '.'], (string)($_POST['preco'] ?? ''));

        $d = [
            'nome' => $txt('nome', 80), 'sku' => strtoupper($txt('sku', 30)), 'marca' => $txt('marca', 30),
            'modelo' => $txt('modelo', 40), 'ano' => (int)($_POST['ano'] ?? 0), 'cor' => $txt('cor', 30) ?: null,
            'combustivel' => in_array($_POST['combustivel'] ?? '', self::COMBUSTIVEIS, true) ? $_POST['combustivel'] : null,
            'cambio' => in_array($_POST['cambio'] ?? '', self::CAMBIOS, true) ? $_POST['cambio'] : null,
            'km' => $intOuNulo('km'), 'motor' => $txt('motor', 60) ?: null, 'potencia_cv' => $intOuNulo('potencia_cv'),
            'portas' => $intOuNulo('portas'), 'origem' => in_array($_POST['origem'] ?? '', ['Nacional', 'Importado'], true) ? $_POST['origem'] : null,
            'n_chassi' => strtoupper($txt('n_chassi', 17)) ?: null, 'preco' => is_numeric($precoBruto) ? (float)$precoBruto : 0,
            'descricao' => trim((string)($_POST['descricao'] ?? '')) ?: null, 'destaque' => !empty($_POST['destaque']) ? 1 : 0,
            'id_categoria' => (int)($_POST['id_categoria'] ?? 0) ?: null,
            'status' => in_array($_POST['status'] ?? '', Produto::STATUS, true) ? $_POST['status'] : 'disponivel',
        ];

        $erro = null;
        $anoMax = (int)date('Y') + 1;
        if ($d['nome'] === '' || $d['sku'] === '' || $d['marca'] === '' || $d['modelo'] === '') {
            $erro = 'Preencha nome, código, marca e modelo.';
        } elseif ($d['ano'] < 1886 || $d['ano'] > $anoMax) {
            $erro = 'Informe um ano entre 1886 e ' . $anoMax . '.';
        } elseif ($d['preco'] <= 0) {
            $erro = 'Informe um preço maior que zero.';
        } elseif ($d['km'] !== null && $d['km'] < 0) {
            $erro = 'A quilometragem não pode ser negativa.';
        } elseif ($d['portas'] !== null && ($d['portas'] < 1 || $d['portas'] > 6)) {
            $erro = 'Informe de 1 a 6 portas.';
        } elseif ($d['descricao'] !== null && mb_strlen($d['descricao']) > 2000) {
            $erro = 'A descrição pode ter no máximo 2.000 caracteres.';
        }

        $produtoModel = new Produto();
        if ($erro === null && $produtoModel->skuExiste($d['sku'], $id)) {
            $erro = 'Já existe um veículo com este código.';
        }

        // Fotos: cada uma das 3 posições aceita um link (https) ou um arquivo enviado
        $fotos = [];
        $novosArquivos = [];
        for ($i = 0; $i < Produto::MAX_FOTOS && $erro === null; $i++) {
            $url = mb_substr(trim((string)($_POST['foto_url'][$i] ?? '')), 0, 500);
            $credito = mb_substr(trim((string)($_POST['foto_credito'][$i] ?? '')), 0, 160);
            $fonte = mb_substr(trim((string)($_POST['foto_fonte'][$i] ?? '')), 0, 500);
            $arquivo = $this->arquivoEnviado($i);
            if ($arquivo !== null) {
                $res = $this->salvarUpload($arquivo);
                if (isset($res['erro'])) {
                    $erro = 'Foto ' . ($i + 1) . ': ' . $res['erro'];
                    break;
                }
                $url = $res['caminho'];
                $novosArquivos[] = $url;
            }
            if ($url === '') {
                continue;
            }
            if (strpos($url, 'uploads/') !== 0 && !preg_match('#^https://[^\s"<>]+$#i', $url)) {
                $erro = 'Foto ' . ($i + 1) . ': use um link que comece com https:// ou envie um arquivo.';
                break;
            }
            if ($fonte !== '' && !preg_match('#^https?://[^\s"<>]+$#i', $fonte)) {
                $fonte = '';
            }
            $fotos[] = ['url' => $url, 'credito' => $credito, 'fonte_url' => $fonte];
        }

        if ($erro !== null) {
            $this->apagarLocais($novosArquivos);
            $this->index($erro, $d + ['id_carro' => $id, 'status_veiculo' => $d['status']], $fotos);
            return;
        }

        try {
            $antigas = $id > 0 ? array_column($produtoModel->fotos($id), 'url') : [];
            if ($id > 0) {
                $produtoModel->atualizar($id, $d, $fotos);
            } else {
                $id = $produtoModel->inserir($d, $fotos);
            }
            // arquivos enviados antes e que saíram do anúncio
            $this->apagarLocais(array_diff($antigas, array_column($fotos, 'url')));
        } catch (PDOException $e) {
            $this->apagarLocais($novosArquivos);
            error_log('OLD CAR salvar veículo: ' . $e->getMessage());
            $msg = $e->getCode() === '23000' ? 'Código ou número de chassi já cadastrado em outro veículo.' : 'Não foi possível salvar o veículo. Confira os dados e tente de novo.';
            $this->index($msg, $d + ['id_carro' => (int)($_POST['id'] ?? 0), 'status_veiculo' => $d['status']], $fotos);
            return;
        }

        $_SESSION['flash_ok'] = (int)($_POST['id'] ?? 0) > 0 ? 'Veículo atualizado.' : 'Veículo cadastrado e publicado no site.';
        header("Location: " . rota('produto', 'index'));
        exit;
    }

    public function deletar(): void
    {
        Auth::requireAdmin();
        $id = (int)($_POST['id'] ?? 0);
        try {
            $arquivos = [];
            $res = $id > 0 ? (new Produto())->deletar($id, $arquivos) : 'erro';
            if ($res === 'ok') {
                $this->apagarLocais($arquivos);
                $_SESSION['flash_ok'] = 'Veículo excluído.';
            } elseif ($res === 'com_vendas') {
                $_SESSION['flash_erro'] = 'Este veículo tem vendas registradas e não pode ser excluído. Marque-o como vendido.';
            } else {
                $_SESSION['flash_erro'] = 'Veículo não encontrado.';
            }
        } catch (PDOException $e) {
            $_SESSION['flash_erro'] = 'Não foi possível excluir o veículo.';
        }
        header("Location: " . rota('produto', 'index'));
        exit;
    }

    private function arquivoEnviado(int $i): ?array
    {
        $f = $_FILES['foto_arquivo'] ?? null;
        if (!$f || !isset($f['error'][$i]) || $f['error'][$i] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return ['name' => $f['name'][$i], 'tmp_name' => $f['tmp_name'][$i], 'size' => $f['size'][$i], 'error' => $f['error'][$i]];
    }

    // Valida tipo real, extensão e tamanho; grava em uploads/ com nome aleatório
    private function salvarUpload(array $f): array
    {
        $permitidas = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
        if ($f['error'] !== UPLOAD_ERR_OK) {
            return ['erro' => 'não foi possível enviar o arquivo.'];
        }
        if ($f['size'] > 4 * 1024 * 1024) {
            return ['erro' => 'o arquivo deve ter no máximo 4 MB.'];
        }
        if (!isset($permitidas[$ext])) {
            return ['erro' => 'use JPG, PNG ou WEBP.'];
        }
        $mime = function_exists('finfo_open') ? finfo_file(finfo_open(FILEINFO_MIME_TYPE), $f['tmp_name']) : $permitidas[$ext];
        if ($mime !== $permitidas[$ext] || @getimagesize($f['tmp_name']) === false) {
            return ['erro' => 'o arquivo não é uma imagem válida.'];
        }
        $pasta = __DIR__ . '/../uploads/';
        if (!is_dir($pasta)) {
            mkdir($pasta, 0755, true);
        }
        $nome = bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $pasta . $nome)) {
            return ['erro' => 'falha ao gravar a imagem no servidor.'];
        }
        return ['caminho' => 'uploads/' . $nome];
    }

    // Só apaga arquivos dentro de uploads/ (nunca links externos nem caminhos arbitrários)
    private function apagarLocais(array $caminhos): void
    {
        foreach ($caminhos as $c) {
            if (is_string($c) && preg_match('#^uploads/[a-f0-9]{16}\.(jpe?g|png|webp)$#', $c)) {
                $arq = __DIR__ . '/../' . $c;
                if (is_file($arq)) {
                    @unlink($arq);
                }
            }
        }
    }
}
