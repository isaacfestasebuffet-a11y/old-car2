<?php
$categorias = $categorias ?? [];
$vitrine = $vitrine ?? [];
$contagem = $contagem ?? [];
$marcas = $marcas ?? [];
$totalAtivos = (int)($totalAtivos ?? 0);
$anoMin = (int)floor(((int)($limites['ano_min'] ?? 1940)) / 10) * 10;
$anoMax = (int)($limites['ano_max'] ?? date('Y'));

// foto de capa de cada categoria: o primeiro carro da vitrine dela
$capaCategoria = [];
foreach ($vitrine as $idCat => $lista) {
    if (!empty($lista)) { $capaCategoria[$idCat] = $lista[0]; }
}
$frase = [
    'coupe' => 'Duas portas, teto baixo e motor na frente da conversa.',
    'seda' => 'Banco largo, porta-malas fundo e passeio de domingo.',
    'caminhonete' => 'Picapes de trabalho que viraram peça de coleção.',
    'furgao' => 'Kombis, vans e furgões para negócio ou estrada.',
];
$primeiraCategoria = $categorias[0] ?? null;

$titulo = 'OLD CAR — Carros antigos e clássicos à venda em Nova Iguaçu, RJ';
$descricao = 'Compre coupés, sedãs, caminhonetes e furgões clássicos com ficha completa, três fotos por carro e negociação direto com o vendedor pelo chat.';
$pagina = 'home';
$css = ['car-scroll', 'home'];
$js = ['car-scroll', 'home'];
$preload = ['public/assets/anim/car-scroll/frame_0001.webp'];
$jsonLd = [
    '@context' => 'https://schema.org', '@type' => 'AutoDealer', 'name' => 'OLD CAR',
    'description' => $descricao,
    'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Nova Iguaçu', 'addressRegion' => 'RJ', 'addressCountry' => 'BR'],
];
require __DIR__ . '/partials/site_header.php';
?>
<main id="conteudo">

<!-- Abertura: o carro se aproxima conforme a página rola (96 quadros desenhados em canvas) -->
<section class="cs" id="cs" aria-label="Apresentação">
  <div class="cs-stage">
    <canvas class="cs-canvas" role="img" aria-label="Cupê clássico azul-escuro estacionado em frente a um muro de pedra, visto cada vez mais de perto conforme a página rola"></canvas>
    <noscript><img class="cs-fallback" src="public/assets/anim/car-scroll/frame_0048.webp" alt="Cupê clássico azul-escuro estacionado em frente a um muro de pedra"></noscript>
    <div class="cs-shade"></div>

    <div class="cs-pins" aria-hidden="true" data-de="0.36" data-ate="0.7">
      <div class="cs-pin" data-f1="36" data-x1=".33" data-y1=".57" data-f2="68" data-x2=".29" data-y2=".58"><i></i><span>Faróis duplos</span></div>
      <div class="cs-pin" data-f1="36" data-x1=".53" data-y1=".72" data-f2="68" data-x2=".535" data-y2=".74"><i></i><span>Rodas originais</span></div>
      <div class="cs-pin" data-f1="36" data-x1=".70" data-y1=".57" data-f2="68" data-x2=".76" data-y2=".60"><i></i><span>Pintura de época</span></div>
    </div>

    <div class="cs-copy">
      <div class="cs-step" data-de="0" data-ate="0.27">
        <h1 class="cs-titulo">Carros antigos à venda, vistos de perto.</h1>
        <div class="cs-lado">
          <p class="cs-texto"><?= $totalAtivos > 0 ? e(plural($totalAtivos, 'clássico', 'clássicos')) . ' no estoque agora: ' : '' ?>coupés, sedãs, caminhonetes e furgões com ficha completa e conversa direta com quem vende.</p>
          <p class="cs-acoes">
            <a class="btn btn-acao btn-lg" href="<?= rota('catalogo') ?>">Ver estoque</a>
            <a class="link-seta cs-link" href="#como-funciona">Como funciona <?= icone('seta') ?></a>
          </p>
        </div>
      </div>
      <div class="cs-step" data-de="0.36" data-ate="0.7">
        <h2 class="cs-titulo cs-titulo--m">Repare nos detalhes antes de sair de casa.</h2>
        <div class="cs-lado"><p class="cs-texto">Cada anúncio traz três fotos, motor, potência, quilometragem e a história do modelo.</p></div>
      </div>
      <div class="cs-step" data-de="0.78" data-ate="1">
        <h2 class="cs-titulo cs-titulo--m">Gostou? Um clique e você fala com o vendedor.</h2>
        <div class="cs-lado"><p class="cs-texto">Clique em “Tenho interesse” e o bate-papo abre na própria página do carro.</p></div>
      </div>
    </div>

    <div class="cs-trilho" aria-hidden="true"><span></span><em>Role</em></div>
    <div class="cs-carga" aria-hidden="true"><b></b></div>
  </div>
</section>

<!-- Busca rápida, sobreposta ao fim da abertura -->
<section class="busca-home" aria-labelledby="busca-titulo">
  <div class="wrap">
    <form class="busca-card" method="get" action="index.php" id="busca">
      <input type="hidden" name="controller" value="catalogo">
      <input type="hidden" name="action" value="index">
      <h2 class="sr" id="busca-titulo">Buscar veículos</h2>
      <fieldset class="busca-abas">
        <legend class="sr">Tipo de veículo</legend>
        <label><input type="radio" name="categoria" value="" checked><span>Todos</span></label>
        <?php foreach ($categorias as $cat): ?>
          <label><input type="radio" name="categoria" value="<?= (int)$cat['id'] ?>"><span><?= e($cat['nome']) ?></span></label>
        <?php endforeach; ?>
      </fieldset>
      <div class="busca-campos">
        <div class="campo">
          <label for="b-marca">Marca</label>
          <select id="b-marca" name="marca">
            <option value="">Todas as marcas</option>
            <?php foreach ($marcas as $m): ?><option><?= e($m) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="campo">
          <label for="b-ano">Ano a partir de</label>
          <select id="b-ano" name="ano_de">
            <option value="">Qualquer ano</option>
            <?php for ($a = $anoMin; $a <= $anoMax; $a += 10): ?><option value="<?= $a ?>"><?= $a ?></option><?php endfor; ?>
          </select>
        </div>
        <div class="campo">
          <label for="b-preco">Preço até</label>
          <select id="b-preco" name="preco_max">
            <option value="">Qualquer preço</option>
            <?php foreach ([100000, 200000, 300000, 500000, 1000000] as $pm): ?><option value="<?= $pm ?>"><?= moeda($pm) ?></option><?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn btn-acao btn-lg busca-ok"><?= icone('busca') ?>Buscar</button>
      </div>
    </form>
  </div>
</section>

<!-- O que cada anúncio entrega -->
<section class="beneficios" aria-label="O que você encontra em cada anúncio">
  <div class="wrap beneficios-grade">
    <div class="beneficio revela"><?= icone('lista') ?><div><h3>Ficha completa</h3><p>Motor, potência, câmbio, quilometragem e a história do modelo.</p></div></div>
    <div class="beneficio revela"><?= icone('camera') ?><div><h3>Três fotos por carro</h3><p>Frente, lateral e traseira sempre que possível, com crédito do fotógrafo.</p></div></div>
    <div class="beneficio revela"><?= icone('chat') ?><div><h3>Chat com o vendedor</h3><p>A conversa abre assim que você clica em “Tenho interesse”.</p></div></div>
    <div class="beneficio revela"><?= icone('calc') ?><div><h3>Parcelas na hora</h3><p>Simule entrada e prestação na página de cada veículo.</p></div></div>
  </div>
</section>

<!-- Vitrine por categoria, com abas -->
<section class="vitrine" id="vitrine" aria-labelledby="vitrine-titulo">
  <div class="wrap">
    <div class="sec-topo">
      <div>
        <span class="faixa"></span>
        <h2 class="sec-titulo" id="vitrine-titulo">Escolha o seu clássico</h2>
      </div>
      <a class="link-seta" href="<?= rota('catalogo') ?>">Ver todos os <?= $totalAtivos ?> veículos <?= icone('seta') ?></a>
    </div>

    <?php if ($categorias): ?>
    <div class="abas" role="tablist" aria-label="Categorias">
      <?php foreach ($categorias as $i => $cat): ?>
        <button type="button" role="tab" id="aba-<?= (int)$cat['id'] ?>" aria-controls="painel-<?= (int)$cat['id'] ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"<?= $i === 0 ? '' : ' tabindex="-1"' ?>>
          <?= e($cat['nome']) ?> <span class="abas-n num"><?= (int)($contagem[(int)$cat['id']] ?? 0) ?></span>
        </button>
      <?php endforeach; ?>
      <span class="abas-indicador" aria-hidden="true"></span>
    </div>

    <?php foreach ($categorias as $i => $cat): $lista = $vitrine[(int)$cat['id']] ?? []; ?>
      <div class="abas-painel" role="tabpanel" id="painel-<?= (int)$cat['id'] ?>" aria-labelledby="aba-<?= (int)$cat['id'] ?>"<?= $i === 0 ? '' : ' hidden' ?>>
        <?php if ($lista): ?>
          <div class="grade-cartas">
            <?php foreach ($lista as $v) { require __DIR__ . '/partials/card_veiculo.php'; } ?>
          </div>
          <p class="vitrine-mais"><a class="btn btn-contorno" href="<?= rota('catalogo', 'index', ['categoria' => (int)$cat['id']]) ?>">Ver todos os <?= e(mb_strtolower($cat['nome'])) ?></a></p>
        <?php else: ?>
          <div class="vazio"><?= icone('carro') ?><h3>Nenhum veículo nesta categoria agora</h3><p>Crie um alerta e avisamos quando chegar.</p><a class="btn btn-contorno" href="#alertas">Criar alerta</a></div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php else: ?>
      <div class="vazio"><?= icone('carro') ?><h3>O estoque ainda não foi carregado</h3><p>Importe o arquivo oldcar_db.sql no phpMyAdmin para ver os veículos.</p></div>
    <?php endif; ?>
  </div>
</section>

<!-- Categorias em destaque, com parallax nas fotos -->
<?php if ($categorias): ?>
<section class="categorias" aria-labelledby="cat-titulo">
  <div class="wrap">
    <div class="sec-topo">
      <div><span class="faixa"></span><h2 class="sec-titulo" id="cat-titulo">Quatro jeitos de ter um clássico</h2></div>
    </div>
    <div class="cat-grade">
      <?php foreach ($categorias as $i => $cat): $capa = $capaCategoria[(int)$cat['id']] ?? null; ?>
        <a class="cat-tile revela" href="<?= rota('catalogo', 'index', ['categoria' => (int)$cat['id']]) ?>">
          <span class="cat-foto" aria-hidden="true">
            <?php if ($capa): ?><img src="<?= e(imgVeiculo($capa, 960)) ?>" alt="" loading="lazy" decoding="async" data-parallax="0.12"><?php endif; ?>
          </span>
          <span class="cat-texto">
            <span class="cat-n num"><?= plural((int)($contagem[(int)$cat['id']] ?? 0), 'veículo', 'veículos') ?></span>
            <span class="cat-nome"><?= e($cat['nome']) ?></span>
            <span class="cat-frase"><?= e($frase[$cat['slug'] ?? ''] ?? ($cat['descricao'] ?? '')) ?></span>
          </span>
          <span class="cat-seta" aria-hidden="true"><?= icone('seta') ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Vídeo de fundo -->
<section class="filme no-escuro" aria-labelledby="filme-titulo">
  <video class="filme-video" muted loop playsinline preload="none" poster="https://images.pexels.com/videos/4475815/pexels-photo-4475815.jpeg?auto=compress&amp;cs=tinysrgb&amp;w=1280"
         data-src="https://videos.pexels.com/video-files/4475815/4475815-hd_1280_720_60fps.mp4" aria-hidden="true"></video>
  <div class="filme-veu"></div>
  <div class="wrap filme-in">
    <h2 class="filme-titulo revela" id="filme-titulo">Clássico se escolhe olhando de perto.</h2>
    <p class="filme-texto revela">Por isso cada carro tem três fotos e uma ficha sem enrolação. O resto você pergunta direto para o vendedor.</p>
    <div class="filme-acoes revela">
      <a class="btn btn-claro btn-lg" href="<?= rota('catalogo') ?>">Explorar o estoque</a>
      <button type="button" class="filme-play" aria-pressed="false" data-filme-toggle><?= icone('pausa') ?><span>Pausar vídeo</span></button>
    </div>
  </div>
  <p class="filme-credito">Vídeo: Hirsh Philippe / Pexels</p>
</section>

<!-- Como funciona: quatro passos reais do site -->
<section class="passos" id="como-funciona" aria-labelledby="passos-titulo">
  <div class="wrap">
    <div class="sec-topo">
      <div><span class="faixa"></span><h2 class="sec-titulo" id="passos-titulo">Como funciona</h2></div>
      <p class="sec-sub">Do anúncio à chave na mão, sem formulário longo nem ligação de telemarketing.</p>
    </div>
    <ol class="passos-lista">
      <li class="passo revela"><span class="passo-n num">1</span><h3>Encontre o carro</h3><p>Filtre por categoria, marca, ano, preço, câmbio e cor. Salve os favoritos no coração.</p></li>
      <li class="passo revela"><span class="passo-n num">2</span><h3>Clique em “Tenho interesse”</h3><p>Entre com sua conta (criar uma leva um minuto). O vendedor recebe o aviso na hora.</p></li>
      <li class="passo revela"><span class="passo-n num">3</span><h3>Converse pelo chat</h3><p>Pergunte sobre documentação, peça mais detalhes e combine a visita.</p></li>
      <li class="passo revela"><span class="passo-n num">4</span><h3>Feche o negócio</h3><p>Acompanhe cada conversa e o andamento em “Meus interesses”.</p></li>
    </ol>
  </div>
</section>

<!-- Destaque da garagem -->
<?php if (!empty($destaque)): $dUrl = rota('catalogo', 'detalhe', ['id' => (int)$destaque['id_carro']]); ?>
<section class="destaque no-escuro" aria-labelledby="destaque-titulo">
  <div class="wrap destaque-in">
    <div class="destaque-foto revela">
      <img src="<?= e(imgVeiculo($destaque, 960)) ?>" alt="<?= e($destaque['nome'] . ' ' . $destaque['ano']) ?>" loading="lazy" decoding="async" width="960" height="640">
    </div>
    <div class="destaque-texto">
      <p class="destaque-rotulo">Destaque da garagem</p>
      <h2 class="destaque-nome" id="destaque-titulo"><?= e($destaque['nome']) ?> <span class="num"><?= (int)$destaque['ano'] ?></span></h2>
      <p class="destaque-desc"><?= e($destaque['descricao']) ?></p>
      <ul class="destaque-ficha">
        <li><?= icone('engrenagem') ?><span><b>Motor</b><?= e($destaque['motor'] ?: '—') ?></span></li>
        <li><?= icone('velocimetro') ?><span><b>Potência</b><?= $destaque['potencia_cv'] ? (int)$destaque['potencia_cv'] . ' cv' : '—' ?></span></li>
        <li><?= icone('calendario') ?><span><b>Quilometragem</b><?= e(km($destaque['km'])) ?></span></li>
      </ul>
      <div class="destaque-pe">
        <p class="destaque-preco num"><?= moeda($destaque['preco']) ?></p>
        <a class="btn btn-acao btn-lg" href="<?= e($dUrl) ?>">Ver este carro</a>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Alerta de chegada -->
<section class="alertas" id="alertas" aria-labelledby="alertas-titulo">
  <div class="wrap alertas-in">
    <div>
      <h2 class="sec-titulo" id="alertas-titulo">Procurando um modelo que ainda não está aqui?</h2>
      <p class="sec-sub">Deixe seu e-mail e avisamos quando chegar um clássico da categoria que você escolher.</p>
    </div>
    <form class="alertas-form" method="post" action="<?= rota('site', 'alerta') ?>" data-ajax-form>
      <?= csrf_field() ?>
      <div class="campo">
        <label for="al-email">Seu e-mail</label>
        <input id="al-email" type="email" name="email" required maxlength="120" autocomplete="email" placeholder="nome@exemplo.com">
      </div>
      <div class="campo">
        <label for="al-cat">Categoria</label>
        <select id="al-cat" name="id_categoria">
          <option value="">Qualquer categoria</option>
          <?php foreach ($categorias as $cat): ?><option value="<?= (int)$cat['id'] ?>"><?= e($cat['nome']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-escuro btn-lg">Criar alerta</button>
      <p class="ajuda alertas-nota">Só mandamos aviso de chegada de veículo, nada de propaganda.</p>
    </form>
  </div>
</section>

</main>
<?php require __DIR__ . '/partials/site_footer.php'; ?>
