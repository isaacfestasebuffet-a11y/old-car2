<?php
$adminAtivo = 'entrada';
$adminTitulo = 'Estoque';
$adminSub = 'Cada linha é uma passagem do carro pelo pátio: compra (entrada) e, quando houver, venda (saída).';
require __DIR__ . '/partials/admin_top.php';
?>
<div class="grade-lado">
  <section class="cartao" aria-labelledby="es-titulo">
    <div class="cartao-cab"><div><h2 id="es-titulo">Movimentação</h2><p><?= plural(count($entradas), 'registro', 'registros') ?></p></div></div>
    <div class="tabela-rola" tabindex="0" role="region" aria-label="Movimentação do estoque">
      <table class="tabela">
        <thead><tr><th>Veículo</th><th>Status</th><th class="num">Compra</th><th class="num">Venda</th><th class="num">Entrada</th><th class="num">Saída</th></tr></thead>
        <tbody>
          <?php foreach ($entradas as $en): ?>
            <tr>
              <td><div class="tb-carro"><img src="<?= e(imgVeiculo($en, 330)) ?>" alt="" width="64" height="44" loading="lazy"><span><b><?= e($en['nome']) ?></b><small><?= e($en['sku']) ?></small></span></div></td>
              <td><span class="tag <?= classeStatusVeiculo($en['status_veiculo']) ?>"><?= rotuloStatusVeiculo($en['status_veiculo']) ?></span></td>
              <td class="num"><?= $en['preco_compra'] !== null ? moeda($en['preco_compra']) : '—' ?></td>
              <td class="num"><?= $en['preco_venda'] !== null ? moeda($en['preco_venda']) : '—' ?></td>
              <td class="num"><?= dataBr($en['data_entrada']) ?></td>
              <td class="num"><?= dataBr($en['data_saida']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$entradas): ?><tr><td colspan="6" class="vazio-celula">Nenhuma movimentação ainda.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="cartao" aria-labelledby="ne-titulo">
    <div class="cartao-cab"><div><h2 id="ne-titulo">Registrar entrada</h2><p>Use quando um carro vendido voltar para a loja (recompra ou consignação).</p></div></div>
    <form method="post" action="<?= rota('entrada', 'store') ?>" class="form-grade">
      <?= csrf_field() ?>
      <div class="campo largo"><label for="ne-car">Veículo</label>
        <select id="ne-car" name="id_carro" required><option value="">Escolha o veículo</option>
          <?php foreach ($carros as $c): if (($c['status_veiculo'] ?? '') === 'disponivel') { continue; } ?><option value="<?= (int)$c['id_carro'] ?>"><?= e($c['nome'] . ' (' . $c['sku'] . ')') ?></option><?php endforeach; ?>
        </select>
        <small>Só aparecem veículos reservados ou vendidos. Carro novo no pátio? Cadastre em <a class="link" href="<?= rota('produto', 'index') ?>#form-veiculo">Veículos</a>.</small></div>
      <div class="campo largo"><label for="ne-valor">Valor de compra (R$)</label><input id="ne-valor" name="preco_compra" required inputmode="decimal" placeholder="0,00"></div>
      <div class="form-acoes largo"><button type="submit" class="btn btn-acao">Registrar entrada</button></div>
    </form>
  </section>
</div>
<?php $adminCss = []; require __DIR__ . '/partials/admin_bottom.php'; ?>
