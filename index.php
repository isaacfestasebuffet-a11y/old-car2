<?php
require_once __DIR__ . '/config/env.php';
$debug = app_env('APP_DEBUG', '0') === '1';
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
date_default_timezone_set('America/Sao_Paulo');
ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.cookie_secure', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? '1' : '0');
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/config/auth.php';
Database::getConnection();

// Roteamento simples: index.php?controller=...&action=...
$controller = (string)($_GET['controller'] ?? 'site');
$action = (string)($_GET['action'] ?? ($controller === 'site' ? 'home' : 'index'));

$controllers = [
    'site'      => 'SiteController',
    'catalogo'  => 'CatalogoController',
    'auth'      => 'AuthController',
    'usuario'   => 'UsuarioController',
    'produto'   => 'ProdutoController',
    'cliente'   => 'ClienteController',
    'entrada'   => 'EntradaController',
    'venda'     => 'VendaController',
    'relatorio' => 'RelatorioController',
    'categoria' => 'CategoriaController',
    'chat'      => 'ChatController',
    'atendimento' => 'AtendimentoController',
    'compra'    => 'CompraController',
];

if (!isset($controllers[$controller])) {
    http_response_code(404);
    exit('Página não encontrada.');
}
require_once __DIR__ . '/controllers/' . $controllers[$controller] . '.php';
$c = new $controllers[$controller]();

if (!preg_match('/^[a-z_]+$/i', $action) || !method_exists($c, $action)
    || !(new ReflectionMethod($c, $action))->isPublic()) {
    http_response_code(404);
    exit('Página não encontrada.');
}

// Ações que mudam dados: só por POST e com token CSRF válido
$csrfActions = [
    'site'      => ['alerta'],
    'auth'      => ['login', 'logout'],
    'usuario'   => ['store'],
    'produto'   => ['salvar', 'deletar'],
    'cliente'   => ['salvar', 'deletar', 'alerta_excluir'],
    'entrada'   => ['store'],
    'venda'     => ['store', 'status', 'interesse_status', 'excluir'],
    'categoria' => ['salvar', 'toggle'],
    'catalogo'  => ['interesse', 'cancelar_interesse'],
    'atendimento' => ['perguntar', 'nova'],
    'compra'    => ['enviar', 'checkout'],
];

if (in_array($action, $csrfActions[$controller] ?? [], true)) {
    $ajax = (($_POST['ajax'] ?? '') === '1');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Método não permitido.');
    }
    if (!csrf_valid(isset($_POST['_csrf']) ? (string)$_POST['_csrf'] : null)) {
        http_response_code(403);
        if ($ajax) {
            header('Content-Type: application/json; charset=utf-8');
            exit(json_encode(['erro' => 'Sua sessão expirou. Recarregue a página e tente de novo.'], JSON_UNESCAPED_UNICODE));
        }
        exit('Sessão expirada ou formulário inválido. Volte à página e tente novamente.');
    }
}

$c->$action();
