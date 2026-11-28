<?php
/**
 * Abertura do painel do vendedor (menu lateral + barra superior). Fechamento em admin_bottom.php.
 * Variáveis: $adminAtivo, $adminTitulo, $adminSub (opcional), $adminCss (lista, opcional), $adminAcao (html opcional)
 */
require_once __DIR__ . '/../../models/interesse.php';
require_once __DIR__ . '/../../models/mensagem.php';

$adminAtivo = $adminAtivo ?? '';
$adminTitulo = $adminTitulo ?? 'Painel';
$adminSub = $adminSub ?? '';
$adminCss = $adminCss ?? [];
$adminNome = (string)($_SESSION['nome'] ?? 'Administrador');
$adminInicial = mb_strtoupper(mb_substr(trim($adminNome), 0, 1)) ?: 'A';

$notifInteresses = 0;
$notifMsgs = ['naoLidas' => 0, 'itens' => []];
try {
    $notifInteresses = (new Interesse())->contarAbertos();
    $notifMsgs = (new Mensagem())->resumoAdmin(6);
} catch (Throwable $e) {
}
$naoLidasAdmin = (int)$notifMsgs['naoLidas'];

$menu = [
    'dashboard' => ['painel', 'Visão geral', rota('auth', 'dashboard'), 0],
    'chat'      => ['chat', 'Conversas', rota('chat', 'admin'), $naoLidasAdmin],
    'venda'     => ['cifrao', 'Negociações', rota('venda', 'index'), $notifInteresses],
    'produto'   => ['carro', 'Veículos', rota('produto', 'index'), 0],
    'cliente'   => ['pessoas', 'Clientes e alertas', rota('cliente', 'index'), 0],
    'entrada'   => ['caixa', 'Estoque', rota('entrada', 'index'), 0],
    'relatorio' => ['grafico', 'Relatórios', rota('relatorio', 'index'), 0],
    'categoria' => ['tag', 'Categorias', rota('categoria', 'index'), 0],
];
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#101820">
<title><?= e($adminTitulo) ?> — Painel OLD CAR</title>
<link rel="icon" type="image/svg+xml" href="public/assets/img/logo-oldcar-icon.svg">
<link rel="preload" as="font" type="font/woff2" crossorigin href="public/assets/fonts/archivo-latin-wdth-normal.woff2">
<link rel="stylesheet" href="<?= e(asset('css/oc-core.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/admin-shell.css')) ?>">
<?php foreach ($adminCss as $arq): ?><link rel="stylesheet" href="<?= e(asset('css/' . $arq . '.css')) ?>"><?php endforeach; ?>
<script>document.documentElement.classList.add('js')</script>
</head>
<body class="adm">
<a class="skip" href="#conteudo">Ir para o conteúdo</a>

<aside class="adm-lado" id="adm-lado" aria-label="Menu do painel">
  <div class="adm-marca">
    <svg viewBox="0 0 64 64" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#22303C"/><path d="M14 46 30 18h8L22 46z" fill="#9FD0E8"/><path d="M28 46 44 18h8L36 46z" fill="#EF6C1A"/></svg>
    <span>OLD<b>CAR</b></span>
    <button type="button" class="adm-fechar" aria-label="Fechar menu" data-adm-fecha><?= icone('fechar') ?></button>
  </div>
  <nav class="adm-nav" aria-label="Seções">
    <?php foreach ($menu as $chave => [$ic, $rot, $url, $badge]): ?>
      <a href="<?= e($url) ?>"<?= $adminAtivo === $chave ? ' aria-current="page"' : '' ?>><?= icone($ic) ?><span><?= e($rot) ?></span><?php if ($badge > 0): ?><b class="selo" data-badge="<?= e($chave) ?>"><?= $badge ?></b><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="adm-pe">
    <a class="adm-site" href="index.php" target="_blank" rel="noopener"><?= icone('olho') ?>Ver o site</a>
    <div class="adm-usuario">
      <span class="adm-avatar" aria-hidden="true"><?= e($adminInicial) ?></span>
      <span class="adm-quem"><b><?= e($adminNome) ?></b><small>Administrador</small></span>
      <form method="post" action="<?= rota('auth', 'logout') ?>">
        <?= csrf_field() ?>
        <button type="submit" class="adm-sair" aria-label="Sair do painel"><?= icone('sair') ?></button>
      </form>
    </div>
  </div>
</aside>
<div class="adm-fundo" data-adm-fecha hidden></div>

<div class="adm-main">
  <header class="adm-topo">
    <button type="button" class="icone-btn adm-burger" aria-label="Abrir menu" aria-controls="adm-lado" aria-expanded="false"><?= icone('menu') ?></button>
    <div class="adm-titulos">
      <h1><?= e($adminTitulo) ?></h1>
      <?php if ($adminSub): ?><p><?= e($adminSub) ?></p><?php endif; ?>
    </div>
    <div class="adm-topo-acoes">
      <?= $adminAcao ?? '' ?>
      <div class="notif" data-notif data-url="<?= e(rota('chat', 'notificacoes')) ?>" data-url-chat="<?= e(rota('chat', 'admin')) ?>">
        <button type="button" class="icone-btn notif-btn" aria-expanded="false" aria-controls="notif-lista" aria-label="Notificações: <?= $naoLidasAdmin ?> mensagens não lidas e <?= $notifInteresses ?> interesses em aberto">
          <?= icone('sino') ?><b class="selo notif-selo"<?= ($naoLidasAdmin + $notifInteresses) ? '' : ' hidden' ?>><?= $naoLidasAdmin + $notifInteresses ?></b>
        </button>
        <div class="notif-caixa" id="notif-lista" hidden>
          <div class="notif-cab"><strong>Notificações</strong><a class="link" href="<?= rota('chat', 'admin') ?>">Abrir conversas</a></div>
          <p class="notif-resumo"><span data-n-msg><?= plural($naoLidasAdmin, 'mensagem não lida', 'mensagens não lidas') ?></span> e <a class="link" href="<?= rota('venda', 'index') ?>#interesses" data-n-int><?= plural($notifInteresses, 'interesse em aberto', 'interesses em aberto') ?></a></p>
          <ul class="notif-itens">
            <?php foreach ($notifMsgs['itens'] as $it): ?>
              <li><a href="<?= rota('chat', 'admin', ['id' => $it['id']]) ?>"<?= $it['naoLidas'] ? ' class="nova"' : '' ?>>
                <b><?= e($it['nome']) ?></b><span><?= e($it['carro']) ?></span><em><?= $it['deMim'] ? 'Você: ' : '' ?><?= e($it['texto']) ?></em><small><?= e($it['quando']) ?></small>
              </a></li>
            <?php endforeach; ?>
            <?php if (!$notifMsgs['itens']): ?><li class="notif-vazio">Nenhuma conversa ainda.</li><?php endif; ?>
          </ul>
        </div>
      </div>
    </div>
  </header>

  <?php $flashOk = $ok ?? Auth::flash('flash_ok'); $flashErro = $erro ?? Auth::flash('flash_erro'); ?>
  <div class="toasts" aria-live="polite">
    <?php if (!empty($flashOk)): ?><div class="toast" role="status"><?= icone('check') ?><span><?= e($flashOk) ?></span></div><?php endif; ?>
    <?php if (!empty($flashErro)): ?><div class="toast toast-erro" role="alert"><?= icone('fechar') ?><span><?= e($flashErro) ?></span></div><?php endif; ?>
  </div>

  <main class="adm-conteudo" id="conteudo">
