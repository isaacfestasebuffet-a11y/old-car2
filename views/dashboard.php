<?php
$adminAtivo = 'dashboard';
$adminTitulo = 'Visão geral';
$adminSub = 'Olá, ' . explode(' ', trim((string)($_SESSION['nome'] ?? '')))[0] . '. Veja o que precisa de resposta hoje.';
$adminCss = ['dashboard'];
$adminJs = ['chart.umd.min', 'dashboard'];
$adminAcao = '<a class="btn btn-acao btn-sm" href="' . e(rota('produto', 'index')) . '#form-veiculo">' . icone('carro') . '<span>Novo veículo</span></a>';
require __DIR__ . '/partials/admin_top.php';
$temVendas = array_sum($grafMeses['valores']) > 0;
?>
<section class="kpis" aria-label="Números principais">
  <a class="kpi kpi--destaque" href="<?= rota('chat', 'admin') ?>">
    <span class="kpi-rot"><?= icone('chat') ?>Mensagens sem resposta</span>
    <span class="kpi-valor num"><?= (int)$naoLidas ?></span>
    <span class="kpi-nota"><?= $naoLidas ? 'Clientes esperando o seu retorno' : 'Tudo respondido' ?></span>
  </a>
  <a class="kpi" href="<?= rota('venda', 'index') ?>#interesses">
    <span class="kpi-rot"><?= icone('coracao') ?>Interesses em aberto</span>
    <span class="kpi-valor num"><?= (int)$interessesAbertos ?></span>
    <span class="kpi-nota">Novos e em negociação</span>
  </a>
  <a class="kpi" href="<?= rota('produto', 'index') ?>">
    <span class="kpi-rot"><?= icone('carro') ?>Veículos à venda</span>
    <span class="kpi-valor num"><?= (int)$porStatus['disponivel'] ?></span>
    <span class="kpi-nota"><?= plural((int)$porStatus['reservado'], 'reservado', 'reservados') ?>, <?= plural((int)$porStatus['vendido'], 'vendido', 'vendidos') ?></span>
  </a>
  <div class="kpi">
    <span class="kpi-rot"><?= icone('caixa') ?>Valor do estoque</span>
    <span class="kpi-valor num" title="<?= moeda($valorEstoque) ?>"><?= moedaCurta($valorEstoque) ?></span>
    <span class="kpi-nota">Soma dos preços anunciados</span>
  </div>
  <div class="kpi">
    <span class="kpi-rot"><?= icone('cifrao') ?>Vendas no mês</span>
    <span class="kpi-valor num" title="<?= moeda($faturamentoMes) ?>"><?= moedaCurta($faturamentoMes) ?></span>
    <span class="kpi-nota"><?= plural((int)$vendasMes, 'venda concluída', 'vendas concluídas') ?></span>
  </div>
</section>

<div class="grade-lado">
  <section class="cartao" aria-labelledby="g-mes">
    <div class="cartao-cab">
      <div><h2 id="g-mes">Faturamento por mês</h2><p>Vendas concluídas nos últimos 12 meses. Total histórico: <b class="num"><?= moeda($faturamentoTotal) ?></b> em <?= plural((int)$totalVendas, 'venda', 'vendas') ?>.</p></div>
    </div>
    <?php if ($temVendas): ?>
      <div class="grafico"><canvas id="graf-mes" role="img" aria-label="Gráfico de barras do faturamento mensal"></canvas></div>
      <details class="grafico-tabela"><summary>Ver em tabela</summary>
        <table class="tabela"><thead><tr><th>Mês</th><th class="num">Faturamento</th></tr></thead><tbody>
          <?php foreach ($grafMeses['rotulos'] as $i => $r): ?><tr><td><?= e($r) ?></td><td class="num"><?= moeda($grafMeses['valores'][$i]) ?></td></tr><?php endforeach; ?>
        </tbody></table>
      </details>
      <script type="application/json" id="dados-mes"><?= json_encode($grafMeses, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
    <?php else: ?>
      <div class="vazio"><?= icone('grafico') ?><h3>Nenhuma venda registrada ainda</h3><p>Quando você registrar a primeira venda, o faturamento aparece aqui mês a mês.</p><a class="btn btn-contorno btn-sm" href="<?= rota('venda', 'index') ?>">Registrar venda</a></div>
    <?php endif; ?>
  </section>

  <section class="cartao" aria-labelledby="g-cat">
    <div class="cartao-cab"><div><h2 id="g-cat">Veículos por categoria</h2><p><?= plural((int)$totalCarros, 'veículo cadastrado', 'veículos cadastrados') ?></p></div></div>
    <ul class="barras">
      <?php $maxCat = max(1, ...array_map(fn($c) => (int)$c['qtd'], $grafCategorias ?: [['qtd' => 1]])); ?>
      <?php foreach ($grafCategorias as $c): ?>
        <li><span class="barras-rot"><?= e($c['nome']) ?></span><span class="barras-trilho"><span class="barras-valor" style="--p:<?= round((int)$c['qtd'] / $maxCat * 100) ?>%"></span></span><b class="num"><?= (int)$c['qtd'] ?></b></li>
      <?php endforeach; ?>
    </ul>
    <div class="mini-numeros">
      <a href="<?= rota('cliente', 'index') ?>"><b class="num"><?= (int)$totalClientes ?></b><span>clientes</span></a>
      <a href="<?= rota('cliente', 'index') ?>#alertas"><b class="num"><?= (int)$totalAlertas ?></b><span>alertas de chegada</span></a>
    </div>
  </section>
</div>

<div class="grade-2">
  <section class="cartao" aria-labelledby="t-conv">
    <div class="cartao-cab"><h2 id="t-conv">Conversas recentes</h2><a class="link" href="<?= rota('chat', 'admin') ?>">Abrir caixa de entrada</a></div>
    <?php if ($conversas): ?>
      <ul class="lista-conv">
        <?php foreach ($conversas as $c): ?>
          <li><a href="<?= rota('chat', 'admin', ['id' => (int)$c['id_interesse']]) ?>"<?= (int)$c['nao_lidas'] ? ' class="nova"' : '' ?>>
            <img src="<?= e(imgVeiculo($c, 330)) ?>" alt="" width="56" height="40" loading="lazy">
            <span class="lc-txt"><b><?= e($c['nome_usuario']) ?></b><small><?= e($c['nome_carro']) ?></small><em><?= $c['ultima_remetente'] === 'admin' ? 'Você: ' : '' ?><?= e(mb_strimwidth((string)$c['ultima_texto'], 0, 80, '…')) ?></em></span>
            <span class="lc-meta"><small><?= chatHora($c['ultima_data']) ?></small><?php if ((int)$c['nao_lidas']): ?><b class="selo"><?= (int)$c['nao_lidas'] ?></b><?php endif; ?></span>
          </a></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <div class="vazio"><?= icone('chat') ?><p>As conversas começam quando um cliente clica em “Tenho interesse”.</p></div>
    <?php endif; ?>
  </section>

  <section class="cartao" aria-labelledby="t-int">
    <div class="cartao-cab"><h2 id="t-int">Últimos interesses</h2><a class="link" href="<?= rota('venda', 'index') ?>#interesses">Ver todos</a></div>
    <?php if ($interessesRecentes): ?>
      <div class="tabela-rola" tabindex="0" role="region" aria-label="Últimos interesses">
        <table class="tabela">
          <thead><tr><th>Cliente</th><th>Veículo</th><th>Status</th><th class="num">Quando</th></tr></thead>
          <tbody>
            <?php foreach ($interessesRecentes as $i): ?>
              <tr>
                <td><?= e($i['nome_usuario']) ?><span class="tb-sub"><?= e($i['email_usuario']) ?></span></td>
                <td><?= e($i['nome_carro']) ?></td>
                <td><span class="tag <?= classeStatusInteresse($i['status']) ?>"><?= rotuloStatusInteresse($i['status']) ?></span></td>
                <td class="num"><?= dataBr($i['data_interesse']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="vazio"><?= icone('coracao') ?><p>Nenhum interesse ainda.</p></div>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/partials/admin_bottom.php'; ?>
