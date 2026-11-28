<?php
require_once __DIR__ . '/../config/google.php';
$emailAnterior = $emailAnterior ?? '';
$vitrine = $vitrine ?? [];
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#101820">
<meta name="robots" content="noindex">
<title>Entrar — OLD CAR</title>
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
      <h1>Entrar</h1>
      <p class="auth-sub">Acesse para conversar com o vendedor e acompanhar seus interesses.</p>

      <?php if (!empty($erro)): ?><div class="aviso erro" role="alert"><?= icone('fechar') ?><span><?= e($erro) ?></span></div><?php endif; ?>
      <?php if (!empty($ok)): ?><div class="aviso ok" role="status"><?= icone('check') ?><span><?= e($ok) ?></span></div><?php endif; ?>

      <?php $googleFrom = 'login'; require __DIR__ . '/partials/google_btn.php'; ?>
      <div class="auth-ou"><span>ou entre com seu e-mail</span></div>

      <form method="post" action="<?= rota('auth', 'login') ?>" class="auth-campos" novalidate>
        <?= csrf_field() ?>
        <div class="campo">
          <label for="email">E-mail</label>
          <input id="email" type="email" name="email" required maxlength="100" autocomplete="email" inputmode="email" value="<?= e($emailAnterior) ?>"<?= $emailAnterior ? '' : ' autofocus' ?>>
        </div>
        <div class="campo">
          <label for="senha">Senha</label>
          <div class="senha">
            <input id="senha" type="password" name="senha" required autocomplete="current-password"<?= $emailAnterior ? ' autofocus' : '' ?>>
            <button type="button" aria-label="Mostrar senha" aria-pressed="false"><?= icone('olho') ?></button>
          </div>
        </div>
        <button type="submit" class="btn btn-acao btn-lg btn-bloco">Entrar</button>
      </form>

      <p class="auth-troca">Ainda não tem conta? <a class="link" href="<?= rota('usuario', 'create') ?>">Criar conta</a></p>
    </div>
    <a class="auth-voltar link-seta" href="index.php"><?= icone('seta-esq') ?>Voltar para o site</a>
  </section>
  <?php require __DIR__ . '/partials/auth_lado.php'; ?>
</main>
<script src="<?= e(asset('js/oc-ui.js')) ?>" defer></script>
</body>
</html>
