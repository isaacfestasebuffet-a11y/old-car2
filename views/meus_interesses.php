<?php
$interesses = $interesses ?? [];
$naoLidas = $naoLidas ?? [];
$abertos = array_filter($interesses, fn($i) => in_array($i['status'], ['interesse', 'negociacao'], true));

$titulo = 'Meus interesses — OLD CAR';
$pagina = 'interesses';
$css = ['interesses', 'conversa'];
$js = ['conversa'];
require __DIR__ . '/partials/site_header.php';
?>
<main id="conteudo" class="interesses">
  <section class="cat-topo">
    <div class="wrap">
      <ol class="trilha" aria-label="Você está em"><li><a href="index.php">Início</a></li><li aria-current="page">Meus interesses</li></ol>
      <h1 class="pg-titulo">Meus interesses</h1>
      <p class="int-sub"><?= $abertos ? 'Converse com o vendedor sobre cada carro. As respostas chegam aqui e na página do veículo.' : 'Quando você clicar em “Tenho interesse” em um carro, ele aparece aqui com o bate-papo.' ?></p>
    </div>
  </section>

  <div class="wrap int-corpo">
    <?php if ($interesses): ?>
      <ul class="int-lista">
        <?php foreach ($interesses as $i):
          $iid = (int)$i['id_interesse'];
          $aberto = in_array($i['status'], ['interesse', 'negociacao'], true);
          $novas = (int)($naoLidas[$iid] ?? 0);
          $nomeCarro = $i['nome'] . ' ' . (int)$i['ano'];
        ?>
          <li class="int-item<?= $aberto ? '' : ' int-item--fechado' ?>">
            <a class="int-foto" href="<?= rota('catalogo', 'detalhe', ['id' => (int)$i['id_carro']]) ?>" tabindex="-1" aria-hidden="true">
              <img src="<?= e(imgVeiculo($i, 330)) ?>" alt="" width="330" height="220" loading="lazy">
            </a>
            <div class="int-info">
              <span class="tag <?= classeStatusInteresse($i['status']) ?>"><?= rotuloStatusInteresse($i['status']) ?></span>
              <h2 class="int-nome"><a href="<?= rota('catalogo', 'detalhe', ['id' => (int)$i['id_carro']]) ?>"><?= e($nomeCarro) ?></a></h2>
              <p class="int-meta"><span class="num"><?= moeda($i['preco']) ?></span><span>Interesse em <?= dataBr($i['data_interesse']) ?></span><span><?= plural((int)$i['total_mensagens'], 'mensagem', 'mensagens') ?></span></p>
            </div>
            <div class="int-acoes">
              <?php if ($aberto): ?>
                <button type="button" class="btn btn-escuro" data-chat-abrir data-id="<?= $iid ?>" data-carro="<?= e($nomeCarro) ?>" data-foto="<?= e(imgVeiculo($i, 330)) ?>">
                  <?= icone('chat') ?>Conversar<?php if ($novas): ?><b class="selo" aria-label="<?= plural($novas, 'resposta nova', 'respostas novas') ?>"><?= $novas ?></b><?php endif; ?>
                </button>
                <form method="post" action="<?= rota('catalogo', 'cancelar_interesse') ?>" data-confirma="Cancelar o interesse no <?= e($nomeCarro) ?>? A conversa fica guardada, mas você não poderá enviar novas mensagens.">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= $iid ?>">
                  <button type="submit" class="btn btn-fantasma btn-sm">Cancelar interesse</button>
                </form>
              <?php else: ?>
                <a class="btn btn-contorno" href="<?= rota('chat', 'conversa', ['id' => $iid]) ?>">Ver conversa</a>
              <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <div class="vazio">
        <?= icone('coracao') ?>
        <h2>Nenhum interesse ainda</h2>
        <p>Escolha um clássico e clique em “Tenho interesse” para falar com o vendedor.</p>
        <a class="btn btn-acao" href="<?= rota('catalogo') ?>">Ver estoque</a>
      </div>
    <?php endif; ?>
  </div>
</main>
<?php
$chatId = 0; $chatCarro = ''; $chatNaoLidas = 0;
require __DIR__ . '/partials/chat_widget.php';
require __DIR__ . '/partials/site_footer.php';
?>
