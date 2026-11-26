<?php
$adminAtivo = 'relatorio';
$adminTitulo = 'Relatórios';
$adminSub = 'Vendas por período e o estoque disponível agora.';
$adminAcao = '<button type="button" class="btn btn-contorno btn-sm" data-imprimir>' . icone('lista') . '<span>Imprimir</span></button>';
require __DIR__ . '/partials/admin_top.php';
$qtd = count($vendasPeriodo);
?>
<section class="cartao nao-imprime" aria-label="Período">
  <form method="get" action="index.php" class="filtro-barra">
    <input type="hidden" name="controller" value="relatorio"><input type="hidden" name="action" value="index">
    <div class="campo"><label for="r-de">De</label><input id="r-de" type="date" name="data_inicio" value="<?= e($data_inicio) ?>"></div>
    <div class="campo"><label for="r-ate">Até</label><input id="r-ate" type="date" name="data_fim" value="<?= e($data_fim) ?>"></div>
    <button type="submit" class="btn btn-escuro">Ver período</button>
  </form>
</section>

<section class="kpis" aria-label="Resumo do período">
  <div class="kpi kpi--destaque"><span class="kpi-rot"><?= icone('cifrao') ?>Faturado no período</span><span class="kpi-valor num" title="<?= moeda($totalPeriodo) ?>"><?= moedaCurta($totalPeriodo) ?></span><span class="kpi-nota"><?= dataBr($data_inicio) ?> a <?= dataBr($data_fim) ?></span></div>
  <div class="kpi"><span class="kpi-rot"><?= icone('check') ?>Vendas concluídas</span><span class="kpi-valor num"><?= $qtd ?></span></div>
  <div class="kpi"><span class="kpi-rot"><?= icone('grafico') ?>Ticket médio</span><span class="kpi-valor num"><?= moedaCurta($qtd ? $totalPeriodo / $qtd : 0) ?></span></div>
  <div class="kpi"><span class="kpi-rot"><?= icone('caixa') ?>Disponível para venda</span><span class="kpi-valor num"><?= count($estoqueDisponivel) ?></span><span class="kpi-nota"><?= moeda($valorDisponivel) ?> em anúncios</span></div>
</section>

<section class="cartao" aria-labelledby="rv-titulo">
  <div class="cartao-cab"><h2 id="rv-titulo">Vendas no período</h2></div>
  <?php if ($vendasPeriodo): ?>
  <div class="tabela-rola" tabindex="0" role="region" aria-label="Vendas no período">
    <table class="tabela">
      <thead><tr><th>Data</th><th>Cliente</th><th>Veículo</th><th class="num">Valor</th></tr></thead>
      <tbody>
        <?php foreach ($vendasPeriodo as $vd): ?><tr><td class="num"><?= dataBr($vd['data_venda']) ?></td><td><?= e($vd['nome_cliente']) ?></td><td><?= e($vd['marca'] . ' ' . $vd['modelo']) ?></td><td class="num"><?= moeda($vd['valor']) ?></td></tr><?php endforeach; ?>
      </tbody>
      <tfoot><tr><th colspan="3">Total</th><th class="num"><?= moeda($totalPeriodo) ?></th></tr></tfoot>
    </table>
  </div>
  <?php else: ?><div class="vazio"><?= icone('cifrao') ?><p>Nenhuma venda concluída entre <?= dataBr($data_inicio) ?> e <?= dataBr($data_fim) ?>.</p></div><?php endif; ?>
</section>

<section class="cartao" aria-labelledby="re-titulo">
  <div class="cartao-cab"><div><h2 id="re-titulo">Estoque disponível</h2><p><?php $partes = []; foreach ($porCategoria as $n => $q) { $partes[] = e($n) . ': ' . $q; } echo implode(', ', $partes); ?></p></div></div>
  <div class="tabela-rola" tabindex="0" role="region" aria-label="Estoque disponível">
    <table class="tabela">
      <thead><tr><th>Veículo</th><th>Categoria</th><th class="num">Ano</th><th class="num">Km</th><th class="num">Preço</th></tr></thead>
      <tbody>
        <?php foreach ($estoqueDisponivel as $p): ?><tr><td><?= e($p['nome']) ?><span class="tb-sub"><?= e($p['sku']) ?></span></td><td><?= e($p['categoria_nome'] ?? '—') ?></td><td class="num"><?= (int)$p['ano'] ?></td><td class="num"><?= e(km($p['km'])) ?></td><td class="num"><?= moeda($p['preco']) ?></td></tr><?php endforeach; ?>
      </tbody>
      <tfoot><tr><th colspan="4">Total anunciado</th><th class="num"><?= moeda($valorDisponivel) ?></th></tr></tfoot>
    </table>
  </div>
</section>
<?php require __DIR__ . '/partials/admin_bottom.php'; ?>
