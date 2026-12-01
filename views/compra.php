<?php
/* Página da compra: resumo da proposta do vendedor, botão para pagar pelo Asaas e situação do pagamento.
   Variáveis do controller: $p (proposta + carro + comprador), $situacao (aberta/concluida/encerrada/indisponivel),
   $estado (resultado da conferência no Asaas), $pagamento, $erroMp, $ehAdmin, $ok, $erro */
$carro = $p['carro'];
$nomeCarro = $carro['nome'] . ' ' . (int)$carro['ano'];
$titulo = 'Compra do ' . $nomeCarro . ' — OLD CAR';
$pagina = 'compra';
$css = ['compra'];
$voltarChat = $ehAdmin
    ? rota('chat', 'admin', ['id' => (int)$p['id_interesse']])
    : rota('chat', 'conversa', ['id' => (int)$p['id_interesse']]);
$configurada = Compra::configurada();
$modoTeste = Compra::modoTeste();
$podePagar = !$ehAdmin && $configurada && $situacao === 'aberta' && $estado !== 'pendente';
$ficha = array_filter([$carro['marca'] . ' ' . $carro['modelo'], $carro['km'] !== null ? km($carro['km']) : '', (string)$carro['cambio']]);
require __DIR__ . '/partials/site_header.php';
?>
<main id="conteudo" class="compra">
  <div class="wrap compra-in">
    <ol class="trilha" aria-label="Você está em">
      <li><a href="index.php">Início</a></li>
      <?php if (!$ehAdmin): ?><li><a href="<?= rota('catalogo', 'meus_interesses') ?>">Meus interesses</a></li><?php endif; ?>
      <li aria-current="page">Compra</li>
    </ol>
    <h1 class="pg-titulo compra-titulo"><?= $ehAdmin ? 'Proposta de compra' : 'Sua compra' ?></h1>

    <div class="compra-grade">
      <article class="compra-carro">
        <img src="<?= e(imgVeiculo($carro, 960)) ?>" alt="<?= e($nomeCarro) ?>" width="960" height="640">
        <div class="compra-carro-txt">
          <p class="compra-rot">Proposta do vendedor<?= $ehAdmin ? ' para ' . e($p['nome_comprador']) : '' ?></p>
          <h2><?= e($nomeCarro) ?></h2>
          <?php if ($ficha): ?><p class="compra-ficha"><?= e(implode(' · ', $ficha)) ?></p><?php endif; ?>
          <p class="compra-preco num"><?= moeda($p['valor'], true) ?></p>
          <?php if (abs((float)$p['valor'] - (float)$carro['preco']) >= 0.01): ?>
            <p class="compra-anuncio">Preço do anúncio: <span class="num"><?= moeda($carro['preco']) ?></span>. O valor acima foi o combinado no chat.</p>
          <?php endif; ?>
          <a class="link" href="<?= rota('catalogo', 'detalhe', ['id' => (int)$p['id_carro']]) ?>">Ver anúncio</a>
        </div>
      </article>

      <section class="compra-pagar" aria-labelledby="pagar-titulo">
        <h2 id="pagar-titulo"><?= ['concluida' => 'Compra concluída', 'encerrada' => 'Proposta encerrada'][$situacao] ?? 'Pagamento' ?></h2>

        <?php if ($situacao === 'concluida'): ?>
          <div class="aviso ok"><?= icone('check') ?><span>O pagamento foi aprovado e a compra está concluída. O vendedor vai combinar a entrega pelo chat.</span></div>
        <?php elseif ($situacao === 'encerrada'): ?>
          <div class="aviso info"><?= icone('check') ?><span>A compra deste carro foi concluída por outra proposta do vendedor, que está na conversa. Esta proposta não precisa mais ser paga.</span></div>
        <?php elseif ($estado === 'sem_carro'): ?>
          <div class="aviso erro"><?= icone('fechar') ?><span>O pagamento foi aprovado, mas o carro já tinha sido vendido. O vendedor vai falar com você no chat para devolver o valor.</span></div>
        <?php elseif ($situacao === 'indisponivel'): ?>
          <div class="aviso info"><?= icone('carro') ?><span>Este carro não está mais disponível. Fale com o vendedor pelo chat.</span></div>
        <?php elseif ($estado === 'pendente'): ?>
          <div class="aviso alerta"><?= icone('relogio') ?><span>Pagamento em análise. Se você escolheu Pix, pague o código pelo app do banco: assim que o pagamento for confirmado, a compra é concluída aqui.</span></div>
          <a class="btn btn-contorno btn-bloco" href="<?= rota('compra', 'pagar', ['msg' => (int)$p['id_mensagem']]) ?>">Atualizar situação</a>
        <?php elseif ($estado === 'recusado'): ?>
          <div class="aviso erro"><?= icone('fechar') ?><span>O último pagamento não foi aprovado. Você pode tentar de novo, com Pix ou outro cartão.</span></div>
        <?php endif; ?>

        <?php if ($erroMp): ?><div class="aviso erro"><?= icone('fechar') ?><span><?= e($erroMp) ?></span></div><?php endif; ?>

        <?php if ($pagamento): ?>
          <dl class="compra-pagamento">
            <div><dt>Pagamento</dt><dd class="num">nº <?= e((string)$pagamento['id']) ?></dd></div>
            <div><dt>Forma</dt><dd><?= e(Compra::forma($pagamento)) ?></dd></div>
          </dl>
        <?php endif; ?>

        <?php if ($ehAdmin): ?>
          <p class="compra-nota">Só o cliente pode pagar esta proposta. Esta página mostra a situação do pagamento, conferida no Asaas.</p>
        <?php elseif (!$configurada && $situacao === 'aberta'): ?>
          <div class="aviso info"><?= icone('chat') ?><span>O pagamento on-line ainda não foi ativado neste site. Combine o pagamento com o vendedor pelo chat.</span></div>
        <?php elseif ($podePagar): ?>
          <ul class="compra-formas">
            <li><b>Pix</b><span>aprovação na hora</span></li>
            <li><b>Cartão de crédito</b><span>em até 12x</span></li>
          </ul>
          <form method="post" action="<?= rota('compra', 'checkout') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="msg" value="<?= (int)$p['id_mensagem'] ?>">
            <button type="submit" class="btn btn-acao btn-lg btn-bloco">Ir para o pagamento</button>
          </form>
          <p class="compra-nota">Você vai para a página de pagamento do Asaas, escolhe Pix ou cartão e volta para cá no fim.</p>
        <?php endif; ?>

        <?php if ($configurada && $modoTeste && $situacao === 'aberta'): ?>
          <p class="compra-teste"><?= icone('escudo') ?>Ambiente de teste do Asaas: nenhum valor real é cobrado.</p>
        <?php endif; ?>

        <a class="link-seta compra-voltar" href="<?= e($voltarChat) ?>"><?= icone('seta-esq') ?>Voltar para a conversa</a>
      </section>
    </div>
  </div>
</main>
<?php require __DIR__ . '/partials/site_footer.php'; ?>
