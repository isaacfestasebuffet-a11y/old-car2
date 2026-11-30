<?php
/* Cabeçalho do site (todas as páginas públicas).
   Variáveis opcionais da view: $titulo, $descricao, $css (lista), $pagina, $categoriaAtiva, $preload (lista), $jsonLd, $canonico */
$titulo = $titulo ?? 'OLD CAR — Carros antigos e clássicos à venda';
$descricao = $descricao ?? 'Coupés, sedãs, caminhonetes e furgões clássicos com fotos de vários ângulos, ficha completa e negociação direto com o vendedor pelo chat.';
$css = $css ?? [];
$pagina = $pagina ?? '';
$categoriaAtiva = (int)($categoriaAtiva ?? 0);
$logado = Auth::isLoggedIn();
$ehAdmin = Auth::isAdmin();
$primeiroNome = $logado ? explode(' ', trim((string)($_SESSION['nome'] ?? '')))[0] : '';

$naoLidasCliente = 0;
if ($logado && !$ehAdmin) {
    try {
        require_once __DIR__ . '/../../models/mensagem.php';
        $naoLidasCliente = (new Mensagem())->naoLidasUsuario((int)$_SESSION['usuario_id']);
    } catch (Throwable $e) {
        $naoLidasCliente = 0;
    }
}

$menuCategorias = [];
try {
    require_once __DIR__ . '/../../models/categoria.php';
    $menuCategorias = (new Categoria())->listarAtivas();
} catch (Throwable $e) {
    $menuCategorias = [];
}

$conta = function (bool $gaveta) use ($logado, $ehAdmin, $primeiroNome, $naoLidasCliente): string {
    ob_start();
    if ($logado): ?>
      <?php if ($ehAdmin): ?>
        <a class="conta-link" href="<?= rota('auth', 'dashboard') ?>"><?= icone('painel') ?><span>Painel do vendedor</span></a>
      <?php else: ?>
        <a class="conta-link" href="<?= rota('catalogo', 'meus_interesses') ?>"><?= icone('chat') ?><span>Meus interesses</span><?php if ($naoLidasCliente > 0): ?><b class="selo" aria-label="<?= plural($naoLidasCliente, 'mensagem nova', 'mensagens novas') ?>"><?= $naoLidasCliente ?></b><?php endif; ?></a>
      <?php endif; ?>
      <form method="post" action="<?= rota('auth', 'logout') ?>" class="conta-sair">
        <?= csrf_field() ?>
        <button type="submit" class="conta-link"><?= icone('sair') ?><span>Sair<?= $gaveta ? '' : '<span class="sr"> da conta de ' . e($primeiroNome) . '</span>' ?></span></button>
      </form>
    <?php else: ?>
      <a class="conta-link" href="<?= rota('auth', 'form') ?>"><?= icone('usuario') ?><span>Entrar</span></a>
      <a class="conta-link" href="<?= rota('usuario', 'create') ?>"><span>Criar conta</span></a>
    <?php endif;
    return ob_get_clean();
};
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?></title>
<meta name="description" content="<?= e($descricao) ?>">
<meta name="theme-color" content="#101820">
<meta property="og:type" content="website">
<meta property="og:site_name" content="OLD CAR">
<meta property="og:title" content="<?= e($titulo) ?>">
<meta property="og:description" content="<?= e($descricao) ?>">
<?php if (!empty($ogImagem)): ?><meta property="og:image" content="<?= e($ogImagem) ?>"><?php endif; ?>
<link rel="icon" type="image/svg+xml" href="public/assets/img/logo-oldcar-icon.svg">
<link rel="preload" as="font" type="font/woff2" crossorigin href="public/assets/fonts/archivo-latin-wdth-normal.woff2">
<?php foreach ($preload ?? [] as $pre): ?><link rel="preload" as="image" href="<?= e($pre) ?>" fetchpriority="high"><?php endforeach; ?>
<link rel="preconnect" href="https://upload.wikimedia.org" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/oc-core.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<?php foreach ($css as $arq): ?><link rel="stylesheet" href="<?= e(asset('css/' . $arq . '.css')) ?>"><?php endforeach; ?>
<?php if (!empty($jsonLd)): ?><script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script><?php endif; ?>
<script>document.documentElement.classList.add('js')</script>
</head>
<body class="pg-<?= e($pagina ?: 'site') ?>">
<a class="skip" href="#conteudo">Ir para o conteúdo</a>

<div class="topo no-escuro">
  <div class="wrap topo-in">
    <p class="topo-local"><?= icone('pin') ?>Nova Iguaçu, RJ</p>
    <p class="topo-msg"><?= icone('chat') ?>Negociação direto com o vendedor, pelo chat do site</p>
    <nav class="topo-conta" aria-label="Sua conta"><?= $conta(false) ?></nav>
  </div>
</div>

<header class="cab" id="cab">
  <div class="wrap cab-in">
    <a class="logo" href="index.php" aria-label="OLD CAR, página inicial">
      <svg class="logo-marca" viewBox="0 0 64 64" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#101820"/><path d="M14 46 30 18h8L22 46z" fill="#9FD0E8"/><path d="M28 46 44 18h8L36 46z" fill="#EF6C1A"/></svg>
      <span class="logo-nome">OLD<b>CAR</b></span>
    </a>

    <nav class="cab-nav" aria-label="Principal">
      <a href="<?= rota('catalogo') ?>"<?= $pagina === 'catalogo' && !$categoriaAtiva ? ' aria-current="page"' : '' ?>>Todos</a>
      <?php foreach ($menuCategorias as $mc): ?>
        <a href="<?= rota('catalogo', 'index', ['categoria' => (int)$mc['id']]) ?>"<?= $categoriaAtiva === (int)$mc['id'] ? ' aria-current="page"' : '' ?>><?= e($mc['nome']) ?></a>
      <?php endforeach; ?>
      <a href="index.php#como-funciona">Como funciona</a>
      <a href="<?= rota('atendimento') ?>"<?= $pagina === 'atendimento' ? ' aria-current="page"' : '' ?>>Atendimento</a>
    </nav>

    <div class="cab-acoes">
      <a class="icone-btn cab-busca" href="<?= rota('catalogo') ?>#busca" aria-label="Buscar veículos"><?= icone('busca') ?></a>
      <a class="btn btn-acao cab-cta" href="<?= rota('catalogo') ?>">Ver catálogo</a>
      <button type="button" class="icone-btn cab-menu" aria-label="Abrir menu" aria-expanded="false" aria-controls="gaveta"><?= icone('menu') ?></button>
    </div>
  </div>
</header>

<div class="gaveta" id="gaveta" role="dialog" aria-modal="true" aria-label="Menu" hidden>
  <div class="gaveta-fundo" data-fecha-gaveta></div>
  <div class="gaveta-painel">
    <div class="gaveta-topo">
      <span class="logo-nome">OLD<b>CAR</b></span>
      <button type="button" class="icone-btn" data-fecha-gaveta aria-label="Fechar menu"><?= icone('fechar') ?></button>
    </div>
    <nav class="gaveta-nav" aria-label="Menu do celular">
      <a href="<?= rota('catalogo') ?>">Todos os veículos</a>
      <?php foreach ($menuCategorias as $mc): ?>
        <a href="<?= rota('catalogo', 'index', ['categoria' => (int)$mc['id']]) ?>"><?= e($mc['nome']) ?></a>
      <?php endforeach; ?>
      <a href="index.php#como-funciona" data-fecha-gaveta>Como funciona</a>
      <a href="<?= rota('atendimento') ?>">Central de Atendimento</a>
    </nav>
    <div class="gaveta-conta"><?= $conta(true) ?></div>
  </div>
</div>

<?php if (!empty($ok) || !empty($erro)): ?>
<div class="toasts" aria-live="polite">
  <?php if (!empty($ok)): ?><div class="toast" role="status"><?= icone('check') ?><span><?= e($ok) ?></span></div><?php endif; ?>
  <?php if (!empty($erro)): ?><div class="toast toast-erro" role="alert"><?= icone('fechar') ?><span><?= e($erro) ?></span></div><?php endif; ?>
</div>
<?php else: ?>
<div class="toasts" aria-live="polite"></div>
<?php endif; ?>
