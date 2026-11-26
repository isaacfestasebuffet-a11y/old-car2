<?php
$veiculos = $veiculos ?? [];
$categorias = $categorias ?? [];
$total = count($veiculos);
$anoMin = (int)($limites['ano_min'] ?? 1940);
$anoMax = (int)($limites['ano_max'] ?? date('Y'));
$val = fn(string $k) => (string)($filtros[$k] ?? '');
$qtdFiltros = count($chips ?? []);

$titulo = ($categoriaAtual ? $categoriaAtual . ' clássicos à venda' : 'Carros antigos à venda') . ' — OLD CAR';
$descricao = 'Veja ' . plural($total, 'veículo clássico', 'veículos clássicos') . ' com fotos, ficha completa e preço. Filtre por categoria, marca, ano, preço, câmbio e cor.';
$pagina = 'catalogo';
$categoriaAtiva = (int)($filtros['categoria'] ?: 0);
$css = ['catalogo'];
$js = ['catalogo'];
require __DIR__ . '/partials/site_header.php';

$campoRadio = function (string $nome, array $opcoes, string $atual, string $todos) {
    ob_start(); ?>
    <div class="pilulas">
      <label><input type="radio" name="<?= e($nome) ?>" value=""<?= $atual === '' ? ' checked' : '' ?>><span><?= e($todos) ?></span></label>
      <?php foreach ($opcoes as $o): ?>
        <label><input type="radio" name="<?= e($nome) ?>" value="<?= e($o) ?>"<?= $atual === (string)$o ? ' checked' : '' ?>><span><?= e($o) ?></span></label>
      <?php endforeach; ?>
    </div>
    <?php return ob_get_clean();
};
?>
<main id="conteudo">
  <section class="cat-topo">
    <div class="wrap">
      <ol class="trilha" aria-label="Você está em">
        <li><a href="index.php">Início</a></li>
        <li><a href="<?= rota('catalogo') ?>">Veículos</a></li>
        <?php if ($categoriaAtual): ?><li aria-current="page"><?= e($categoriaAtual) ?></li><?php endif; ?>
      </ol>
      <h1 class="pg-titulo"><?= e($categoriaAtual ?: 'Clássicos à venda') ?></h1>
      <nav class="cat-atalhos" aria-label="Categorias">
        <a href="<?= rota('catalogo') ?>"<?= !$categoriaAtiva ? ' aria-current="page"' : '' ?>>Todos <span class="num"><?= array_sum($contagem ?? []) ?></span></a>
        <?php foreach ($categorias as $cat): ?>
          <a href="<?= rota('catalogo', 'index', ['categoria' => (int)$cat['id']]) ?>"<?= $categoriaAtiva === (int)$cat['id'] ? ' aria-current="page"' : '' ?>><?= e($cat['nome']) ?> <span class="num"><?= (int)($contagem[(int)$cat['id']] ?? 0) ?></span></a>
        <?php endforeach; ?>
      </nav>
    </div>
  </section>

  <div class="wrap cat-corpo">
    <aside class="filtros" id="filtros-painel" aria-labelledby="filtros-titulo">
      <form id="filtros" method="get" action="index.php" class="filtros-form">
        <input type="hidden" name="controller" value="catalogo">
        <input type="hidden" name="action" value="index">
        <div class="filtros-topo">
          <h2 id="filtros-titulo">Filtrar</h2>
          <button type="button" class="icone-btn filtros-fechar" aria-label="Fechar filtros" data-fecha-filtros><?= icone('fechar') ?></button>
        </div>

        <div class="campo" id="busca">
          <label for="f-q">Buscar</label>
          <div class="busca-linha">
            <?= icone('busca') ?>
            <input id="f-q" type="search" name="q" value="<?= e($val('q')) ?>" maxlength="60" placeholder="Modelo, marca ou ano" autocomplete="off">
          </div>
        </div>

        <fieldset class="grupo">
          <legend>Categoria</legend>
          <div class="pilulas">
            <label><input type="radio" name="categoria" value=""<?= !$categoriaAtiva ? ' checked' : '' ?>><span>Todas</span></label>
            <?php foreach ($categorias as $cat): ?>
              <label><input type="radio" name="categoria" value="<?= (int)$cat['id'] ?>"<?= $categoriaAtiva === (int)$cat['id'] ? ' checked' : '' ?>><span><?= e($cat['nome']) ?></span></label>
            <?php endforeach; ?>
          </div>
        </fieldset>

        <div class="campo">
          <label for="f-marca">Marca</label>
          <select id="f-marca" name="marca">
            <option value="">Todas as marcas</option>
            <?php foreach ($marcas as $m): ?><option<?= $val('marca') === $m ? ' selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?>
          </select>
        </div>

        <fieldset class="grupo">
          <legend>Ano</legend>
          <div class="par">
            <div class="campo">
              <label for="f-ano-de" class="sr">Ano de</label>
              <select id="f-ano-de" name="ano_de">
                <option value="">De</option>
                <?php for ($a = $anoMin; $a <= $anoMax; $a++): ?><option<?= $val('ano_de') === (string)$a ? ' selected' : '' ?>><?= $a ?></option><?php endfor; ?>
              </select>
            </div>
            <div class="campo">
              <label for="f-ano-ate" class="sr">Ano até</label>
              <select id="f-ano-ate" name="ano_ate">
                <option value="">Até</option>
                <?php for ($a = $anoMax; $a >= $anoMin; $a--): ?><option<?= $val('ano_ate') === (string)$a ? ' selected' : '' ?>><?= $a ?></option><?php endfor; ?>
              </select>
            </div>
          </div>
        </fieldset>

        <fieldset class="grupo">
          <legend>Preço (R$)</legend>
          <div class="par">
            <div class="campo">
              <label for="f-pmin" class="sr">Preço mínimo</label>
              <input id="f-pmin" name="preco_min" inputmode="numeric" placeholder="Mínimo" value="<?= $val('preco_min') !== '' ? e(number_format((float)$val('preco_min'), 0, ',', '.')) : '' ?>" data-moeda>
            </div>
            <div class="campo">
              <label for="f-pmax" class="sr">Preço máximo</label>
              <input id="f-pmax" name="preco_max" inputmode="numeric" placeholder="Máximo" value="<?= $val('preco_max') !== '' ? e(number_format((float)$val('preco_max'), 0, ',', '.')) : '' ?>" data-moeda>
            </div>
          </div>
        </fieldset>

        <fieldset class="grupo"><legend>Câmbio</legend><?= $campoRadio('cambio', $cambios, $val('cambio'), 'Todos') ?></fieldset>
        <fieldset class="grupo"><legend>Combustível</legend><?= $campoRadio('combustivel', $combustiveis, $val('combustivel'), 'Todos') ?></fieldset>

        <div class="campo">
          <label for="f-cor">Cor</label>
          <select id="f-cor" name="cor">
            <option value="">Todas as cores</option>
            <?php foreach ($cores as $cor): ?><option<?= $val('cor') === $cor ? ' selected' : '' ?>><?= e($cor) ?></option><?php endforeach; ?>
          </select>
        </div>

        <label class="check">
          <input type="checkbox" name="reservados" value="0"<?= !$mostrarReservados ? ' checked' : '' ?>>
          <span>Mostrar só os disponíveis (esconder reservados)</span>
        </label>

        <div class="filtros-acoes">
          <button type="submit" class="btn btn-escuro btn-bloco">Ver resultados</button>
          <?php if ($qtdFiltros || !$mostrarReservados || $ordem !== 'relevancia'): ?><a class="btn btn-fantasma btn-bloco" href="<?= rota('catalogo') ?>">Limpar filtros</a><?php endif; ?>
        </div>
      </form>
    </aside>
    <div class="filtros-fundo" data-fecha-filtros hidden></div>

    <section class="resultados" aria-labelledby="res-titulo">
      <div class="res-barra">
        <h2 class="res-total" id="res-titulo" aria-live="polite"><span class="num"><?= $total ?></span> <?= $total === 1 ? 'veículo encontrado' : 'veículos encontrados' ?></h2>
        <div class="res-ferramentas">
          <button type="button" class="btn btn-contorno btn-sm filtros-abrir" aria-controls="filtros-painel" aria-expanded="false"><?= icone('filtro') ?>Filtros<?= $qtdFiltros ? ' (' . $qtdFiltros . ')' : '' ?></button>
          <button type="button" class="btn btn-contorno btn-sm so-favoritos" aria-pressed="false"><?= icone('coracao') ?>Favoritos</button>
          <label class="ordem">
            <span>Ordenar</span>
            <select name="ordem" form="filtros" class="entrada" data-auto-envio>
              <?php foreach ($ordens as $k => $rot): ?><option value="<?= e($k) ?>"<?= $ordem === $k ? ' selected' : '' ?>><?= e($rot) ?></option><?php endforeach; ?>
            </select>
          </label>
        </div>
      </div>

      <?php if (!empty($chips)): ?>
        <ul class="chips" aria-label="Filtros aplicados">
          <?php foreach ($chips as $ch): ?>
            <li><a href="<?= e($ch['url']) ?>" aria-label="Remover filtro <?= e($ch['rotulo']) ?>"><?= e($ch['rotulo']) ?><?= icone('fechar') ?></a></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <?php if ($veiculos): ?>
        <div class="grade-cartas grade-res">
          <?php foreach ($veiculos as $i => $v) { $cardPrioridade = $i < 3; require __DIR__ . '/partials/card_veiculo.php'; } ?>
        </div>
        <div class="vazio vazio-fav" hidden>
          <?= icone('coracao') ?>
          <h3>Nenhum favorito nesta busca</h3>
          <p>Toque no coração de um card para salvar o carro aqui.</p>
        </div>
      <?php else: ?>
        <div class="vazio">
          <?= icone('busca') ?>
          <h3>Nenhum veículo com esses filtros</h3>
          <p>Tire um filtro ou crie um alerta para saber quando chegar.</p>
          <div class="vazio-acoes">
            <a class="btn btn-escuro" href="<?= rota('catalogo') ?>">Ver todos os veículos</a>
            <a class="btn btn-contorno" href="index.php#alertas">Criar alerta</a>
          </div>
        </div>
      <?php endif; ?>
    </section>
  </div>
</main>
<?php require __DIR__ . '/partials/site_footer.php'; ?>
