<?php
/* Janela de bate-papo com o vendedor (cliente).
   $chatId: id do interesse (0 = ainda sem interesse; a janela fica escondida até o cliente clicar em "Tenho interesse")
   $chatCarro: nome do veículo; $chatFoto: foto pequena; $chatNaoLidas: respostas novas; $chatAbrir: abre ao carregar */
$chatId = (int)($chatId ?? 0);
$chatNaoLidas = (int)($chatNaoLidas ?? 0);
?>
<div class="chat" data-chat data-id="<?= $chatId ?>" data-csrf="<?= e(chat_csrf()) ?>"
     data-url-enviar="<?= e(rota('chat', 'enviar')) ?>" data-url-mensagens="<?= e(rota('chat', 'mensagens')) ?>"
     data-url-pagina="<?= e(rota('chat', 'conversa')) ?>" data-papel="usuario"<?= !empty($chatAbrir) ? ' data-abrir="1"' : '' ?><?= $chatId ? '' : ' hidden' ?>>
  <button type="button" class="chat-lancador" aria-expanded="false" aria-controls="chat-painel">
    <?= icone('chat') ?><span class="chat-lancador-txt">Conversar com o vendedor</span>
    <b class="selo chat-selo"<?= $chatNaoLidas ? '' : ' hidden' ?>><?= $chatNaoLidas ?></b>
  </button>

  <section class="chat-painel" id="chat-painel" role="dialog" aria-modal="false" aria-labelledby="chat-titulo" hidden>
    <header class="chat-cab">
      <img class="chat-foto" src="<?= e($chatFoto ?? 'public/assets/img/placeholder-carro.svg') ?>" alt="" width="48" height="48">
      <div class="chat-cab-txt">
        <h2 id="chat-titulo" class="chat-titulo">Vendedor OLD CAR</h2>
        <p class="chat-sub" data-chat-carro><?= e($chatCarro ?? '') ?></p>
      </div>
      <a class="icone-btn chat-cheia" href="<?= e(rota('chat', 'conversa', ['id' => $chatId])) ?>" data-chat-cheia aria-label="Abrir a conversa em tela cheia"><?= icone('expandir') ?></a>
      <button type="button" class="icone-btn chat-fechar" aria-label="Fechar conversa"><?= icone('fechar') ?></button>
    </header>
    <div class="chat-msgs" role="log" aria-live="polite" aria-label="Mensagens">
      <p class="chat-carregando">Carregando conversa…</p>
    </div>
    <form class="chat-form" autocomplete="off">
      <label for="chat-texto" class="sr">Sua mensagem</label>
      <textarea id="chat-texto" name="texto" rows="1" maxlength="1000" placeholder="Escreva sua mensagem" required></textarea>
      <button type="submit" class="chat-enviar" aria-label="Enviar mensagem"><?= icone('enviar') ?></button>
    </form>
    <p class="chat-dica">Enter envia. Shift + Enter pula linha.</p>
  </section>
</div>
