<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/usuario.php';
require_once __DIR__ . '/../config/google.php';

class AuthController
{
    public function form(): void
    {
        
        if (Auth::isLoggedIn()) {
            header("Location: " . Auth::homeUrl($_SESSION['perfil'] ?? 'usuario'));
            exit;
        }
        $erro = Auth::flash('flash_erro');
        $ok = Auth::flash('flash_ok');
        $emailAnterior = Auth::flash('flash_email') ?? '';

        $vitrine = fotosVitrine(4);

        require __DIR__ . '/../views/login.php';
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=auth&action=form");
            exit;
        }

        $email = strtolower(trim($_POST['email'] ?? ''));
        $senha = $_POST['senha'] ?? '';

        if ($email === '' || $senha === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_erro'] = 'Informe um e-mail e uma senha válidos.';
            $_SESSION['flash_email'] = $email;
            header("Location: index.php?controller=auth&action=form");
            exit;
        }

        $usuarioModel = new Usuario();
        try {
            $user = $usuarioModel->buscarPorEmail($email);
        } catch (PDOException $e) {
            
            error_log('Falha na consulta de login OLD CAR: ' . $e->getMessage());
            $_SESSION['flash_erro'] = $e->getCode() === '42S02'
                ? 'O banco old-car ainda não foi importado. Importe o arquivo oldcar_db.sql pelo phpMyAdmin.'
                : 'Não foi possível consultar os usuários. Confira a configuração e a estrutura do banco old-car.';
            header("Location: index.php?controller=auth&action=form");
            exit;
        }

        if (!$user) {
            $_SESSION['flash_erro'] = 'Você ainda não possui cadastro. Crie sua conta para continuar.';
            header("Location: index.php?controller=usuario&action=create&email=" . urlencode($email));
            exit;
        }

        if ((int)$user['ativo'] !== 1) {
            $_SESSION['flash_erro'] = 'Esta conta está inativa. Entre em contato com a OLD CAR.';
            $_SESSION['flash_email'] = $email;
            header("Location: index.php?controller=auth&action=form");
            exit;
        }

        if (!password_verify($senha, $user['senha'])) {
            $_SESSION['flash_erro'] = 'Senha incorreta. Tente novamente.';
            $_SESSION['flash_email'] = $email;
            header("Location: index.php?controller=auth&action=form");
            exit;
        }

        
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = (int)$user['id'];
        $_SESSION['perfil'] = $user['perfil'];
        $_SESSION['nome'] = $user['nome'];
        $_SESSION['email'] = $user['email'];

        
        $retorno = $_SESSION['retorno'] ?? null;
        unset($_SESSION['retorno']);
        if ($user['perfil'] !== 'admin' && $retorno && preg_match('/^index\.php\?controller=(catalogo|compra)&/', $retorno)) {
            header("Location: " . $retorno);
            exit;
        }

        header("Location: " . Auth::homeUrl($user['perfil']));
        exit;
    }

    public function dashboard(): void
    {
        Auth::requireAdmin();

        require_once __DIR__ . '/../models/produto.php';
        require_once __DIR__ . '/../models/venda.php';
        require_once __DIR__ . '/../models/estoque.php';
        require_once __DIR__ . '/../models/cliente.php';
        require_once __DIR__ . '/../models/interesse.php';
        require_once __DIR__ . '/../models/mensagem.php';
        require_once __DIR__ . '/../models/alerta.php';

        $produtoModel = new Produto();
        $vendaModel = new Venda();
        $mensagemModel = new Mensagem();
        $interesseModel = new Interesse();

        $totalCarros = $produtoModel->total();
        $valorEstoque = $produtoModel->valorEmEstoque();
        $porStatus = (new Estoque())->contarPorStatus();
        $interessesAbertos = $interesseModel->contarAbertos();
        $naoLidas = $mensagemModel->contarNaoLidasAdmin();
        $mes = (int)date('m');
        $ano = (int)date('Y');
        $faturamentoMes = $vendaModel->calcularTotalMensal($mes, $ano);
        $vendasMes = $vendaModel->contarMensal($mes, $ano);
        $faturamentoTotal = $vendaModel->somaTotalHistorico();
        $totalVendas = $vendaModel->total();
        $totalClientes = (new Cliente())->total();
        $totalAlertas = (new Alerta())->total();

        // 12 meses completos (meses sem venda entram com zero)
        $porMes = [];
        foreach ($vendaModel->vendasPorMesUltimos(12) as $r) {
            $porMes[$r['mes']] = (float)$r['total'];
        }
        $nomesMes = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
        $grafMeses = ['rotulos' => [], 'valores' => []];
        for ($i = 11; $i >= 0; $i--) {
            $t = strtotime(date('Y-m-01') . " -$i months");
            $grafMeses['rotulos'][] = $nomesMes[(int)date('n', $t) - 1] . '/' . date('y', $t);
            $grafMeses['valores'][] = $porMes[date('Y-m', $t)] ?? 0;
        }
        $grafCategorias = $produtoModel->porCategoria();

        $interessesRecentes = $interesseModel->recentes(6);
        $conversas = $mensagemModel->conversasAdmin(5);

        require __DIR__ . '/../views/dashboard.php';
    }

    public function google(): void
    {
        $from = (($_GET['from'] ?? '') === 'cadastro') ? 'cadastro' : 'login';

        if (Auth::isLoggedIn()) {
            header("Location: " . Auth::homeUrl($_SESSION['perfil'] ?? 'usuario'));
            exit;
        }

        if (!googleConfigurado()) {
            $this->googleVoltar($from, $from === 'cadastro'
                ? 'O cadastro com Google ainda não foi ativado neste site. Tente de novo mais tarde.'
                : 'O acesso com Google ainda não foi configurado neste site. Use e-mail e senha.');
        }

        
        $state = bin2hex(random_bytes(16));
        $_SESSION['google_state'] = $state;
        $_SESSION['google_from'] = $from;

        header("Location: " . GOOGLE_AUTH_URL . '?' . http_build_query([
            'client_id'     => GOOGLE_CLIENT_ID,
            'redirect_uri'  => googleRedirectUri(),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'prompt'        => 'select_account',
        ]));
        exit;
    }

  
    public function google_callback(): void
    {
        $from = ($_SESSION['google_from'] ?? 'login') === 'cadastro' ? 'cadastro' : 'login';
        $stateSessao = (string)($_SESSION['google_state'] ?? '');
        unset($_SESSION['google_state'], $_SESSION['google_from']);

        if (!empty($_GET['error'])) {
            $this->googleVoltar($from, 'O acesso com Google foi cancelado.');
        }

        $state = (string)($_GET['state'] ?? '');
        $code = (string)($_GET['code'] ?? '');
        if ($stateSessao === '' || !hash_equals($stateSessao, $state) || $code === '' || !googleConfigurado()) {
            $this->googleVoltar($from, 'Não foi possível validar o acesso com Google. Tente novamente.');
        }

        // code -> access token
        $token = $this->googleHttp(GOOGLE_TOKEN_URL, [
            'code'          => $code,
            'client_id'     => GOOGLE_CLIENT_ID,
            'client_secret' => GOOGLE_CLIENT_SECRET,
            'redirect_uri'  => googleRedirectUri(),
            'grant_type'    => 'authorization_code',
        ]);
        $accessToken = is_array($token) ? (string)($token['access_token'] ?? '') : '';
        if ($accessToken === '') {
            $this->googleVoltar($from, 'A Google não confirmou o acesso. Tente novamente.');
        }

        
        $info = $this->googleHttp(GOOGLE_USERINFO_URL, null, ['Authorization: Bearer ' . $accessToken]);
        $email = is_array($info) ? strtolower(trim((string)($info['email'] ?? ''))) : '';
        $verificado = is_array($info) && (($info['email_verified'] ?? false) === true || ($info['email_verified'] ?? '') === 'true');
        if ($email === '' || !$verificado || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $this->googleVoltar($from, 'Sua conta Google não trouxe um e-mail verificado.');
        }

        $nome = trim((string)($info['name'] ?? ''));
        if (mb_strlen($nome) < 2) {
            $nome = (string)strstr($email, '@', true);
        }
        $nome = mb_substr($nome, 0, 100);

        $usuarioModel = new Usuario();
        try {
            $user = $usuarioModel->buscarPorEmail($email);

            if ($user) {
                if ((int)$user['ativo'] !== 1) {
                    $this->googleVoltar('login', 'Esta conta está inativa. Entre em contato com a OLD CAR.');
                }
                
                if ($user['perfil'] === 'admin') {
                    $this->googleVoltar('login', 'Contas de administrador entram apenas com e-mail e senha.');
                }
                $id = (int)$user['id'];
                $perfil = $user['perfil'];
                $nomeSessao = $user['nome'];
                $novo = false;
            } else {
                
                $id = $usuarioModel->cadastrar($nome, $email, password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT), 'usuario', 1);
                $perfil = 'usuario';
                $nomeSessao = $nome;
                $novo = true;
            }
        } catch (PDOException $e) {
            error_log('Falha no acesso com Google OLD CAR: ' . $e->getMessage());
            $this->googleVoltar($from, 'Não foi possível concluir o acesso. Tente novamente.');
        }

        if ($id <= 0) {
            $this->googleVoltar($from, 'Não foi possível concluir o acesso. Tente novamente.');
        }

        session_regenerate_id(true);
        $_SESSION['usuario_id'] = $id;
        $_SESSION['perfil'] = $perfil;
        $_SESSION['nome'] = $nomeSessao;
        $_SESSION['email'] = $email;
        if ($novo) {
            $_SESSION['flash_ok'] = 'Cadastro realizado com sucesso! Já buscando os clássicos disponíveis para você.';
        }

        $retorno = $_SESSION['retorno'] ?? null;
        unset($_SESSION['retorno']);
        if ($retorno && preg_match('/^index\.php\?controller=(catalogo|compra)&/', $retorno)) {
            header("Location: " . $retorno);
            exit;
        }

        header("Location: " . Auth::homeUrl($perfil));
        exit;
    }

    
    private function googleVoltar(string $from, string $mensagem): void
    {
        $_SESSION['flash_erro'] = $mensagem;
        header("Location: " . ($from === 'cadastro'
            ? "index.php?controller=usuario&action=create"
            : "index.php?controller=auth&action=form"));
        exit;
    }

    
    private function googleHttp(string $url, ?array $campos = null, array $cabecalhos = []): ?array
    {
        $cabecalhos[] = 'Accept: application/json';
        $resposta = false;

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_HTTPHEADER     => $cabecalhos,
            ]);
            if ($campos !== null) {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($campos));
            }
            $resposta = curl_exec($ch);
            if ($resposta === false) {
                error_log('Google OAuth (curl): ' . curl_error($ch));
            }
            curl_close($ch);
        } else {
            $opcoes = ['http' => ['method' => $campos !== null ? 'POST' : 'GET', 'timeout' => 10, 'ignore_errors' => true]];
            if ($campos !== null) {
                $cabecalhos[] = 'Content-Type: application/x-www-form-urlencoded';
                $opcoes['http']['content'] = http_build_query($campos);
            }
            $opcoes['http']['header'] = implode("\r\n", $cabecalhos);
            $resposta = @file_get_contents($url, false, stream_context_create($opcoes));
        }

        $dados = is_string($resposta) ? json_decode($resposta, true) : null;
        return is_array($dados) ? $dados : null;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        header("Location: index.php?controller=auth&action=form");
        exit;
    }
}
