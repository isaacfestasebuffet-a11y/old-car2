<?php
$adminAtivo = 'venda';
$adminTitulo = 'Negociações';
$adminSub = 'Acompanhe quem demonstrou interesse, converse e registre a venda quando fechar o negócio.';
require __DIR__ . '/partials/admin_top.php';
$abertos = array_filter($interesses, fn($i) => in_array($i['status'], ['interesse', 'negociacao'], true));
?>
<section class="cartao" id="interesses" aria-labelledby="int-titulo">
  <div class="cartao-cab">
    <div><h2 id="int-titulo">Interesses</h2><p><?= plural(count($abertos), 'em aberto', 'em aberto') ?> de <?= count($interesses) ?> no total</p></div>
  </div>
  <?php if ($interesses): ?>
  <div class="tabela-rola" tabindex="0" role="region" aria-label="Interesses dos clientes">
    <table class="tabela">
      <thead><tr><th>Cliente</th><th>Veículo</th><th class="num">Preço</th><th class="num">Data</th><th>Andamento</th><th class="num">Ações</th></tr></thead>
      <tbody>
        <?php foreach ($interesses as $i): $aberto = in_array($i['status'], ['interesse', 'negociacao'], true); ?>
          <tr>
            <td><b><?= e($i['nome_usuario']) ?></b><span class="tb-sub"><?= e($i['email_usuario']) ?></span></td>
            <td><div class="tb-carro"><img src="<?= e(imgVeiculo($i, 330)) ?>" alt="" width="64" height="44" loading="lazy"><span><b><?= e($i['nome_carro']) ?></b><small><?= e($i['sku']) ?></small></span></div></td>
            <td class="num"><?= moeda($i['preco']) ?></td>
            <td class="num"><?= dataBr($i['data_interesse']) ?></td>
            <td>
              <form method="post" action="<?= rota('venda', 'interesse_status') ?>" class="form-inline" data-auto-envio-form>
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$i['id_interesse'] ?>">
                <label class="sr" for="is<?= (int)$i['id_interesse'] ?>">Andamento do interesse de <?= e($i['nome_usuario']) ?></label>
                <select id="is<?= (int)$i['id_interesse'] ?>" name="status" class="mini">
                  <?php foreach (['interesse', 'negociacao', 'vendido', 'cancelado'] as $st): ?><option value="<?= $st ?>"<?= $i['status'] === $st ? ' selected' : '' ?>><?= rotuloStatusInteresse($st) ?></option><?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-contorno btn-sm sem-js">Salvar</button>
              </form>
            </td>
            <td class="acoes">
              <a class="botao-ico" href="<?= rota('chat', 'admin', ['id' => (int)$i['id_interesse']]) ?>" aria-label="Conversar com <?= e($i['nome_usuario']) ?>"><?= icone('chat') ?></a><?php if ((int)$i['nao_lidas']): ?><b class="selo"><?= (int)$i['nao_lidas'] ?></b><?php endif; ?>
              <?php if ($aberto): ?><a class="botao-ico" href="<?= rota('venda', 'index', ['carro' => (int)$i['id_carro'], 'email' => $i['email_usuario']]) ?>#nova-venda" aria-label="Registrar venda para <?= e($i['nome_usuario']) ?>"><?= icone('cifrao') ?></a><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <div class="vazio"><?= icone('coracao') ?><p>Nenhum interesse registrado ainda. Eles aparecem quando um cliente clica em “Tenho interesse” no site.</p></div>
  <?php endif; ?>
</section>

<div class="grade-lado">
  <section class="cartao" aria-labelledby="v-titulo">
    <div class="cartao-cab"><h2 id="v-titulo">Vendas registradas</h2></div>
    <?php if ($vendas): ?>
    <div class="tabela-rola" tabindex="0" role="region" aria-label="Vendas">
      <table class="tabela">
        <thead><tr><th>Data</th><th>Cliente</th><th>Veículo</th><th class="num">Valor</th><th>Status</th><th class="num">Ações</th></tr></thead>
        <tbody>
          <?php foreach ($vendas as $vd): ?>
            <tr>
              <td class="num"><?= dataBr($vd['data_venda']) ?></td>
              <td><?= e($vd['nome_cliente']) ?><span class="tb-sub"><?= e($vd['email_cliente'] ?? '') ?></span></td>
              <td><?= e($vd['nome_carro']) ?><span class="tb-sub"><?= e($vd['sku']) ?></span></td>
              <td class="num"><?= moeda($vd['valor']) ?></td>
              <td>
                <form method="post" action="<?= rota('venda', 'status') ?>" class="form-inline" data-auto-envio-form>
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$vd['id_venda'] ?>">
                  <label class="sr" for="vs<?= (int)$vd['id_venda'] ?>">Status da venda</label>
                  <select id="vs<?= (int)$vd['id_venda'] ?>" name="status" class="mini">
                    <option value="concluida"<?= $vd['status'] === 'concluida' ? ' selected' : '' ?>>Concluída</option>
                    <option value="cancelada"<?= $vd['status'] === 'cancelada' ? ' selected' : '' ?>>Cancelada</option>
                  </select>
                  <button type="submit" class="btn btn-contorno btn-sm sem-js">Salvar</button>
                </form>
              </td>
              <td class="acoes">
                <form method="post" action="<?= rota('venda', 'excluir') ?>" data-confirma="Excluir esta venda? O veículo volta para o estoque como disponível.">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$vd['id_venda'] ?>">
                  <button type="submit" class="botao-ico perigo" aria-label="Excluir venda"><?= icone('lixo') ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
      <div class="vazio"><?= icone('cifrao') ?><p>Nenhuma venda registrada ainda.</p></div>
    <?php endif; ?>
  </section>

  <section class="cartao" id="nova-venda" aria-labelledby="nv-titulo">
    <div class="cartao-cab"><div><h2 id="nv-titulo">Registrar venda</h2><p>O carro sai do estoque e o interesse do comprador é marcado como vendido.</p></div></div>
    <?php if ($produtosDisponiveis && $clientes): ?>
    <form method="post" action="<?= rota('venda', 'store') ?>" class="form-grade">
      <?= csrf_field() ?>
      <div class="campo largo"><label for="nv-cli">Cliente</label>
        <select id="nv-cli" name="id_cliente" required><option value="">Escolha o cliente</option>
          <?php foreach ($clientes as $cl): ?><option value="<?= (int)$cl['id_cliente'] ?>"<?= $preCliente === (int)$cl['id_cliente'] ? ' selected' : '' ?>><?= e($cl['nome']) ?><?= $cl['email'] ? ' (' . e($cl['email']) . ')' : '' ?></option><?php endforeach; ?>
        </select></div>
      <div class="campo largo"><label for="nv-car">Veículo</label>
        <select id="nv-car" name="id_carro" required data-preco-destino="nv-valor"><option value="">Escolha o veículo</option>
          <?php foreach ($produtosDisponiveis as $p): ?><option value="<?= (int)$p['id_carro'] ?>" data-preco="<?= (int)$p['preco'] ?>"<?= $preCarro === (int)$p['id_carro'] ? ' selected' : '' ?>><?= e($p['nome']) ?> (<?= e($p['sku']) ?>) — <?= moeda($p['preco']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="campo largo"><label for="nv-valor">Valor da venda (R$)</label><input id="nv-valor" name="valor_venda" required inputmode="decimal" placeholder="0,00"></div>
      <div class="form-acoes largo"><button type="submit" class="btn btn-acao">Registrar venda</button></div>
    </form>
    <?php else: ?>
      <div class="vazio"><p><?= !$clientes ? 'Cadastre um cliente antes de registrar uma venda.' : 'Não há veículos disponíveis para venda.' ?></p><a class="btn btn-contorno btn-sm" href="<?= rota(!$clientes ? 'cliente' : 'produto', 'index') ?>"><?= !$clientes ? 'Ir para clientes' : 'Ir para veículos' ?></a></div>
    <?php endif; ?>
  </section>
</div>
<?php $adminJs = ['painel']; require __DIR__ . '/partials/admin_bottom.php'; ?>
