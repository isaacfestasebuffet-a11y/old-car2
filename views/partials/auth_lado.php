<?php /* Lado escuro das telas de entrar e criar conta: fotos de carros do estoque. */ ?>
<aside class="auth-lado no-escuro" aria-hidden="true">
  <div class="auth-mosaico">
    <?php foreach (($vitrine ?? []) as $i => $f): ?>
      <figure class="auth-foto auth-foto--<?= $i + 1 ?>"><img src="<?= e($f['src']) ?>" alt="" loading="lazy" decoding="async"></figure>
    <?php endforeach; ?>
  </div>
  <div class="auth-lado-txt">
    <span class="faixa"></span>
    <p class="auth-frase">Gostou de um carro? Um clique em “Tenho interesse” e a conversa com o vendedor abre na hora.</p>
  </div>
</aside>
