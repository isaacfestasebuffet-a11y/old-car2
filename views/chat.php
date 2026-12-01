<?php
$titulo = 'Conversa com o vendedor — OLD CAR';
$pagina = 'conversa';
$css = ['interesses', 'conversa'];
$js = ['conversa'];
$nomeCarro = $conversa['nome_carro'] . ' ' . (int)$conversa['ano'];
require __DIR__ . '/partials/site_header.php';
?>
<main id="conteudo" class="conversa">
  <div class="wrap conversa-in">
    <ol class="trilha" aria-label="Você está em">
      <li><a href="index.php">Início</a></li>
      <li><a href="<?= rota('catalogo', 'meus_interesses') ?>">Meus interesses</a></li>
      <li aria-current="page">Conversa</li>
    </ol>
    <div class="conversa-topo">
      <img src="<?= e(imgVeiculo($conversa, 330)) ?>" alt="" width="120" height="80">
      <div>
        <span class="tag <?= classeStatusInteresse($conversa['status']) ?>"><?= rotuloStatusInteresse($conversa['status']) ?></span>
        <h1><?= e($nomeCarro) ?></h1>
        <p class="num"><?= moeda($conversa['preco']) ?> <a class="link" href="<?= rota('catalogo', 'detalhe', ['id' => (int)$conversa['id_carro']]) ?>">Ver anúncio</a></p>
      </div>
    </div>
    <?php if (!$podeEnviar): ?><div class="aviso info"><?= icone('chat') ?><span>Este interesse foi cancelado. A conversa fica aqui para consulta.</span></div><?php endif; ?>

    <div class="chat" data-chat data-modo="pagina" data-id="<?= (int)$conversa['id_interesse'] ?>" data-csrf="<?= e($csrf) ?>"
         data-url-enviar="<?= e(rota('chat', 'enviar')) ?>" data-url-mensagens="<?= e(rota('chat', 'mensagens')) ?>" data-papel="usuario">
      <section class="chat-painel" aria-labelledby="chat-titulo">
        <header class="chat-cab">
          <img class="chat-foto" src="<?= e(imgVeiculo($conversa, 330)) ?>" alt="" width="48" height="48">
          <div class="chat-cab-txt">
            <h2 id="chat-titulo" class="chat-titulo">Vendedor OLD CAR</h2>
            <p class="chat-sub"><?= e($nomeCarro) ?></p>
          </div>
        </header>
        <div class="chat-msgs" role="log" aria-live="polite" aria-label="Mensagens">
          <?php if (!$mensagens): ?><p class="chat-carregando">Carregando conversa…</p><?php endif; ?>
          <?php foreach ($mensagens as $m): /* sem JavaScript as mensagens já aparecem */ ?>
            <noscript><div class="chat-bolha <?= $m['remetente'] === 'usuario' ? 'minha' : 'outra' ?>"><p><?= e(mensagem_resumo($m['texto'])) ?></p><time><?= chatHora($m['data_envio']) ?></time></div></noscript>
          <?php endforeach; ?>
        </div>
        <?php if ($podeEnviar): ?>
        <form class="chat-form" method="post" action="<?= rota('chat', 'enviar') ?>" autocomplete="off">
          <input type="hidden" name="id" value="<?= (int)$conversa['id_interesse'] ?>">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <label for="chat-texto" class="sr">Sua mensagem</label>
          <textarea id="chat-texto" name="texto" rows="1" maxlength="1000" placeholder="Escreva sua mensagem" required></textarea>
          <button type="submit" class="chat-enviar" aria-label="Enviar mensagem"><?= icone('enviar') ?></button>
        </form>
        <?php endif; ?>
      </section>
    </div>
  </div>
</main>
<?php require __DIR__ . '/partials/site_footer.php'; ?>
