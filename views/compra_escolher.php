<?php
/* "Enviar compra" (vendedor): escolhe o carro e o valor que vão como proposta na conversa.
   Variáveis do controller: $conversa (interesse + cliente + carro), $carros (à venda), $busca */
$adminAtivo = 'chat';
$adminTitulo = 'Enviar compra';
$adminSub = 'Escolha o carro que ' . $conversa['nome_usuario'] . ' vai comprar. A proposta aparece no chat com o botão “Ir para a compra”.';
$adminCss = ['compra'];
$adminAcao = '<a class="btn btn-contorno btn-sm" href="' . e(rota('chat', 'admin', ['id' => (int)$conversa['id_interesse']])) . '">' . icone('seta-esq') . '<span>Voltar para a conversa</span></a>';
require __DIR__ . '/partials/admin_top.php';
$idConversa = (int)$conversa['id_interesse'];
?>
<section class="cartao" aria-labelledby="escolha-titulo">
  <div class="cartao-cab"><h2 id="escolha-titulo">Carros à venda</h2></div>
  <form method="get" action="index.php" class="filtro-barra">
    <input type="hidden" name="controller" value="compra"><input type="hidden" name="action" value="escolher">
    <input type="hidden" name="id" value="<?= $idConversa ?>">
    <div class="campo"><label for="cq">Buscar carro</label><input id="cq" type="search" name="q" value="<?= e($busca) ?>" placeholder="Nome, marca, modelo ou ano"></div>
    <button type="submit" class="btn btn-escuro">Buscar</button>
    <?php if ($busca !== ''): ?><a class="btn btn-fantasma" href="<?= rota('compra', 'escolher', ['id' => $idConversa]) ?>">Limpar</a><?php endif; ?>
  </form>

  <?php if ($carros): ?>
  <div class="tabela-rola" tabindex="0" role="region" aria-label="Carros à venda">
    <table class="tabela compra-tabela">
      <thead><tr><th>Veículo</th><th>Categoria</th><th class="num">Preço do anúncio</th><th>Valor da proposta</th></tr></thead>
      <tbody>
        <?php foreach ($carros as $c): $daConversa = (int)$c['id_carro'] === (int)$conversa['id_carro']; $campo = 'valor-' . (int)$c['id_carro']; ?>
          <tr<?= $daConversa ? ' class="compra-linha--conversa"' : '' ?>>
            <td><div class="tb-carro"><img src="<?= e(imgVeiculo($c, 330)) ?>" alt="" loading="lazy" width="64" height="44"><span><b><?= e($c['nome']) ?> <?= (int)$c['ano'] ?></b><small><?= $daConversa ? 'Carro desta conversa' : e($c['marca'] . ' ' . $c['modelo']) ?></small></span></div></td>
            <td><?= e($c['categoria_nome'] ?? '—') ?></td>
            <td class="num"><?= moeda($c['preco']) ?></td>
            <td>
              <form method="post" action="<?= rota('compra', 'enviar') ?>" class="compra-form">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $idConversa ?>">
                <input type="hidden" name="id_carro" value="<?= (int)$c['id_carro'] ?>">
                <label class="sr" for="<?= $campo ?>">Valor da proposta para <?= e($c['nome']) ?></label>
                <span class="compra-valor"><span aria-hidden="true">R$</span><input id="<?= $campo ?>" name="valor" inputmode="numeric" required value="<?= e(number_format((float)$c['preco'], 0, ',', '.')) ?>" data-moeda></span>
                <button type="submit" class="btn btn-acao btn-sm"><?= icone('cifrao') ?>Enviar compra</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <div class="vazio"><?= icone('carro') ?><p><?= $busca !== '' ? 'Nenhum carro à venda com esse nome.' : 'Nenhum carro disponível para venda agora.' ?></p></div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/partials/admin_bottom.php'; ?>
