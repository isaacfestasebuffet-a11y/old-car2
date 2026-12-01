<?php
/* Rodapé do site + scripts. Variável opcional da view: $js (lista de arquivos em public/assets/js, sem .js) */
$js = $js ?? [];
$catsRodape = $menuCategorias ?? [];
?>
<footer class="rodape no-escuro">
  <div class="wrap rodape-in">
    <div class="rodape-marca">
      <span class="logo-nome logo-nome--claro">OLD<b>CAR</b></span>
      <p>Clássicos com ficha completa, fotos de vários ângulos e conversa direta com quem vende. Escolha o carro, clique em “Tenho interesse” e o bate-papo abre na hora.</p>
      <span class="faixa"></span>
    </div>
    <nav class="rodape-col" aria-label="Comprar">
      <h2>Comprar</h2>
      <a href="<?= rota('catalogo') ?>">Todos os veículos</a>
      <?php foreach ($catsRodape as $mc): ?><a href="<?= rota('catalogo', 'index', ['categoria' => (int)$mc['id']]) ?>"><?= e($mc['nome']) ?></a><?php endforeach; ?>
    </nav>
    <nav class="rodape-col" aria-label="Sua conta">
      <h2>Sua conta</h2>
      <?php if (Auth::isLoggedIn()): ?>
        <?php if (Auth::isAdmin()): ?><a href="<?= rota('auth', 'dashboard') ?>">Painel do vendedor</a>
        <?php else: ?><a href="<?= rota('catalogo', 'meus_interesses') ?>">Meus interesses</a><?php endif; ?>
      <?php else: ?>
        <a href="<?= rota('auth', 'form') ?>">Entrar</a>
        <a href="<?= rota('usuario', 'create') ?>">Criar conta</a>
      <?php endif; ?>
      <a href="index.php#como-funciona">Como funciona</a>
      <a href="index.php#alertas">Avisos de chegada</a>
    </nav>
    <div class="rodape-col">
      <h2>Onde estamos</h2>
      <p>Nova Iguaçu, Rio de Janeiro</p>
      <p>Atendimento pelo chat de cada anúncio</p>
      <a href="<?= rota('atendimento') ?>">Central de Atendimento</a>
    </div>
  </div>
  <div class="wrap rodape-base">
    <p>© <?= date('Y') ?> OLD CAR. Todos os direitos reservados. <a href="<?= rota('site', 'privacidade') ?>">Política de Privacidade</a></p>
    <p>Fotos dos veículos: Wikimedia Commons, com autor e licença em cada anúncio. Vídeos: Pexels.</p>
  </div>
</footer>

<script src="<?= e(asset('js/oc-ui.js')) ?>" defer></script>
<?php foreach ($js as $arq): ?><script src="<?= e(asset('js/' . $arq . '.js')) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
