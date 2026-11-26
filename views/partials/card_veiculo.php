<?php
/* Card de veículo. Espera $v (linha de buscarCatalogo). Opcional: $cardPrioridade (true = carrega a foto já) */
$vid = (int)$v['id_carro'];
$vUrl = rota('catalogo', 'detalhe', ['id' => $vid]);
$vStatus = (string)($v['status_veiculo'] ?? 'disponivel');
$vLazy = empty($cardPrioridade);
?>
<article class="carta<?= $vStatus !== 'disponivel' ? ' carta--' . e($vStatus) : '' ?>" data-id="<?= $vid ?>" data-preco="<?= (int)$v['preco'] ?>">
  <div class="carta-foto">
    <img src="<?= e(imgVeiculo($v, 500)) ?>" srcset="<?= e(imgVeiculo($v, 330)) ?> 330w, <?= e(imgVeiculo($v, 500)) ?> 500w, <?= e(imgVeiculo($v, 960)) ?> 960w"
         sizes="(max-width: 640px) 92vw, (max-width: 1024px) 46vw, 300px" width="500" height="333"
         alt="<?= e($v['nome'] . ' ' . $v['ano']) ?>"<?= $vLazy ? ' loading="lazy" decoding="async"' : '' ?>>
    <?php if ($vStatus === 'reservado'): ?><span class="tag warn carta-status">Reservado</span><?php endif; ?>
    <?php if ($vStatus === 'vendido'): ?><span class="tag off carta-status">Vendido</span><?php endif; ?>
    <button type="button" class="carta-fav" data-fav="<?= $vid ?>" aria-pressed="false" aria-label="Salvar <?= e($v['nome']) ?> nos favoritos"><?= icone('coracao') ?></button>
  </div>
  <div class="carta-corpo">
    <p class="carta-cat"><?= e($v['marca']) ?></p>
    <h3 class="carta-nome"><a href="<?= e($vUrl) ?>"><?= e($v['nome']) ?></a></h3>
    <ul class="carta-specs" aria-label="Ficha resumida">
      <li><?= icone('calendario') ?><span class="num"><?= (int)$v['ano'] ?></span></li>
      <li><?= icone('velocimetro') ?><span class="num"><?= e(km($v['km'])) ?></span></li>
      <li><?= icone('engrenagem') ?><span><?= e($v['cambio'] ?: '—') ?></span></li>
    </ul>
    <div class="carta-pe">
      <p class="carta-preco num"><?= moeda($v['preco']) ?></p>
      <span class="carta-ver" aria-hidden="true"><?= icone('seta') ?></span>
    </div>
  </div>
</article>
