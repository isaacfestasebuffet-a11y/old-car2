<?php
require_once __DIR__ . '/../config/google.php';
// Cadastro só com a conta Google: garante que o e-mail do cliente existe de verdade (o Google confirma o e-mail).
$erro = $erro ?? '';
$vitrine = $vitrine ?? [];
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#101820">
<meta name="robots" content="noindex">
<title>Criar conta — OLD CAR</title>
<link rel="icon" type="image/svg+xml" href="public/assets/img/logo-oldcar-icon.svg">
<link rel="preload" as="font" type="font/woff2" crossorigin href="public/assets/fonts/archivo-latin-wdth-normal.woff2">
<link rel="stylesheet" href="<?= e(asset('css/oc-core.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/login.css')) ?>">
<script>document.documentElement.classList.add('js')</script>
</head>
<body class="auth">
<main class="auth-grade" id="conteudo">
  <section class="auth-form-lado">
    <a class="auth-logo" href="index.php" aria-label="OLD CAR, voltar para o site">
      <svg viewBox="0 0 64 64" aria-hidden="true"><rect width="64" height="64" rx="14" fill="#101820"/><path d="M14 46 30 18h8L22 46z" fill="#9FD0E8"/><path d="M28 46 44 18h8L36 46z" fill="#EF6C1A"/></svg>
      <span>OLD<b>CAR</b></span>
    </a>

    <div class="auth-caixa">
      <h1>Criar conta</h1>
      <p class="auth-sub">Com a conta você avisa o vendedor do seu interesse e conversa com ele pelo chat.</p>

      <?php if ($erro): ?>
        <div class="aviso erro" role="alert"><?= icone('fechar') ?><span><?= e($erro) ?></span></div>
      <?php endif; ?>

      <?php $googleFrom = 'cadastro'; require __DIR__ . '/partials/google_btn.php'; ?>
      <p class="auth-nota">O cadastro é feito com a sua conta Google. Assim todo cliente tem um e-mail que existe de verdade, e você não precisa criar mais uma senha.
        Ao criar a conta, você concorda com a <a class="link" href="<?= rota('site', 'privacidade') ?>">Política de Privacidade</a>.</p>

      <p class="auth-troca">Já tem conta? <a class="link" href="<?= rota('auth', 'form') ?>">Entrar</a></p>
    </div>
    <a class="auth-voltar link-seta" href="index.php"><?= icone('seta-esq') ?>Voltar para o site</a>
  </section>
  <?php require __DIR__ . '/partials/auth_lado.php'; ?>
</main>
<script src="<?= e(asset('js/oc-ui.js')) ?>" defer></script>
</body>
</html>
