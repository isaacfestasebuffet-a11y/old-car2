<?php
/* Central de Atendimento: conversa com o assistente, que mostra as fontes de cada resposta.
   Variável do controller: $historico (perguntas e respostas da conversa atual) */
$historico = $historico ?? [];
$titulo = 'Central de Atendimento — OLD CAR';
$descricao = 'Tire suas dúvidas sobre os carros, a compra, o financiamento e sua conta. O assistente responde na hora e mostra de onde tirou cada informação.';
$pagina = 'atendimento';
$css = ['atendimento'];
$js = ['atendimento'];
$sugestoes = ['Como funciona a compra?', 'Quais carros estão à venda?', 'Como funciona o financiamento?', 'Onde fica a loja?'];
$livro = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 7v14"/><path d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z"/></svg>';
require __DIR__ . '/partials/site_header.php';
?>
<main id="conteudo" class="atend">
  <section class="atend-topo">
    <div class="wrap">
      <ol class="trilha" aria-label="Você está em"><li><a href="index.php">Início</a></li><li aria-current="page">Central de Atendimento</li></ol>
      <p class="atend-selo"><?= $livro ?>Toda resposta mostra a fonte</p>
      <h1 class="pg-titulo">Central de Atendimento</h1>
      <p class="atend-sub">Pergunte sobre os carros, a compra, o financiamento ou a sua conta. O assistente responde na hora e mostra de onde tirou cada informação.</p>
    </div>
  </section>

  <div class="wrap atend-corpo">
    <div class="atend-app" data-atendimento data-state="pronto"
         data-url="<?= e(rota('atendimento', 'perguntar')) ?>"
         data-url-nova="<?= e(rota('atendimento', 'nova')) ?>"
         data-csrf="<?= e(csrf_token()) ?>">
      <div class="atend-conversa" data-transcript role="region" aria-label="Conversa" tabindex="0">
        <div class="atend-vazio" data-vazio<?= $historico ? ' hidden' : '' ?>>
          <p class="atend-ola">Olá! Como posso ajudar?</p>
          <p class="atend-dica">Escolha uma pergunta ou escreva a sua.</p>
          <div class="atend-sugestoes">
            <?php foreach ($sugestoes as $s): ?><button type="button" class="atend-sugestao" data-sugestao><?= e($s) ?></button><?php endforeach; ?>
          </div>
        </div>
      </div>

      <form class="atend-composer" data-composer>
        <label class="sr" for="atend-campo">Sua pergunta</label>
        <textarea id="atend-campo" rows="2" maxlength="500" placeholder="Pergunte qualquer coisa" autocomplete="off"></textarea>
        <div class="atend-composer-pe">
          <span class="atend-nota"><?= $livro ?>As respostas mostram as fontes</span>
          <div class="atend-botoes">
            <button type="button" class="atend-nova" data-nova<?= $historico ? '' : ' hidden' ?>>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>Nova conversa
            </button>
            <button type="submit" class="atend-redondo" data-send aria-label="Enviar pergunta" disabled>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 7-7 7 7"/><path d="M12 19V5"/></svg>
            </button>
            <button type="button" class="atend-redondo" data-stop aria-label="Parar" hidden>
              <svg viewBox="0 0 24 24" aria-hidden="true"><rect width="12" height="12" x="6" y="6" rx="2" fill="currentColor"/></svg>
            </button>
          </div>
        </div>
      </form>
      <div class="sr" role="status" aria-live="polite" aria-atomic="true" data-anuncio></div>
    </div>

    <aside class="atend-lado" aria-label="Outras formas de atendimento">
      <div class="atend-cartao">
        <h2>Prefere falar com uma pessoa?</h2>
        <p>Abra o anúncio do carro e clique em “Tenho interesse”. O bate-papo com o vendedor abre na própria página.</p>
        <a class="btn btn-acao" href="<?= rota('catalogo') ?>">Ver catálogo</a>
      </div>
      <div class="atend-cartao atend-cartao--claro">
        <h2>O que o assistente sabe</h2>
        <ul>
          <li>Os carros à venda, com preço e ficha</li>
          <li>Como comprar e falar com o vendedor</li>
          <li>O simulador de parcelas</li>
          <li>Conta, favoritos e avisos de chegada</li>
        </ul>
      </div>
    </aside>
  </div>
  <script type="application/json" id="atend-historico"><?= json_encode($historico, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
</main>
<?php require __DIR__ . '/partials/site_footer.php'; ?>
