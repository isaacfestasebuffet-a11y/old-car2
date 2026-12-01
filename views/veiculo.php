<?php
$v = $veiculo;
$status = (string)($v['status_veiculo'] ?? 'disponivel');
$logado = Auth::isLoggedIn();
$ehAdmin = Auth::isAdmin();
$idCarro = (int)$v['id_carro'];
$urlAqui = rota('catalogo', 'detalhe', ['id' => $idCarro]);

$ficha = [
    ['calendario', 'Ano', (string)(int)$v['ano']],
    ['velocimetro', 'Quilometragem', km($v['km'])],
    ['engrenagem', 'Motor', $v['motor'] ?? ''],
    ['velocimetro', 'Potência', $v['potencia_cv'] ? (int)$v['potencia_cv'] . ' cv' : ''],
    ['engrenagem', 'Câmbio', $v['cambio'] ?? ''],
    ['gota', 'Combustível', $v['combustivel'] ?? ''],
    ['cor', 'Cor', $v['cor'] ?? ''],
    ['porta', 'Portas', $v['portas'] ? (string)(int)$v['portas'] : ''],
    ['bandeira', 'Origem', $v['origem'] ?? ''],
    ['tag', 'Marca', $v['marca'] ?? ''],
    ['carro', 'Modelo', $v['modelo'] ?? ''],
    ['lista', 'Código do anúncio', $v['sku'] ?? ''],
];
$ficha = array_values(array_filter($ficha, fn($f) => trim((string)$f[2]) !== ''));

$titulo = $v['nome'] . ' ' . (int)$v['ano'] . ' à venda por ' . moeda($v['preco']) . ' — OLD CAR';
$descricao = mb_substr((string)$v['descricao'], 0, 155);
$pagina = 'veiculo';
$categoriaAtiva = (int)($v['id_categoria'] ?? 0);
$css = ['veiculo', 'conversa'];
$js = ['veiculo', 'conversa'];
$ogImagem = foto($fotos[0]['url'] ?? '', 1280);
$preload = [foto($fotos[0]['url'] ?? '', 960)];
$jsonLd = [
    '@context' => 'https://schema.org', '@type' => 'Car',
    'name' => $v['nome'], 'brand' => ['@type' => 'Brand', 'name' => $v['marca']], 'model' => $v['modelo'],
    'vehicleModelDate' => (string)(int)$v['ano'], 'color' => $v['cor'], 'fuelType' => $v['combustivel'],
    'mileageFromOdometer' => ['@type' => 'QuantitativeValue', 'value' => (int)$v['km'], 'unitCode' => 'KMT'],
    'description' => $v['descricao'], 'image' => array_map(fn($f) => foto($f['url'], 1280), $fotos),
    'offers' => ['@type' => 'Offer', 'priceCurrency' => 'BRL', 'price' => (float)$v['preco'],
        'availability' => $status === 'disponivel' ? 'https://schema.org/InStock' : 'https://schema.org/LimitedAvailability'],
];
require __DIR__ . '/partials/site_header.php';
?>
<main id="conteudo" class="veiculo">
  <div class="wrap">
    <ol class="trilha" aria-label="Você está em">
      <li><a href="index.php">Início</a></li>
      <li><a href="<?= rota('catalogo') ?>">Veículos</a></li>
      <?php if (!empty($v['categoria_nome'])): ?><li><a href="<?= rota('catalogo', 'index', ['categoria' => (int)$v['id_categoria']]) ?>"><?= e($v['categoria_nome']) ?></a></li><?php endif; ?>
      <li aria-current="page"><?= e($v['nome']) ?></li>
    </ol>

    <div class="vei-grade">
      <!-- Galeria -->
      <section class="galeria" aria-label="Fotos do veículo" data-galeria>
        <div class="gal-palco">
          <?php foreach ($fotos as $i => $f): ?>
            <figure class="gal-slide<?= $i === 0 ? ' ativo' : '' ?>" data-i="<?= $i ?>"<?= $i === 0 ? '' : ' aria-hidden="true"' ?>>
              <img src="<?= e(foto($f['url'], 960)) ?>" srcset="<?= e(foto($f['url'], 500)) ?> 500w, <?= e(foto($f['url'], 960)) ?> 960w, <?= e(foto($f['url'], 1280)) ?> 1280w"
                   sizes="(max-width: 1000px) 94vw, 720px" width="960" height="640" data-grande="<?= e(foto($f['url'], 1280)) ?>"
                   alt="<?= e($v['nome'] . ' ' . (int)$v['ano'] . ', foto ' . ($i + 1) . ' de ' . count($fotos)) ?>"<?= $i === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?>>
            </figure>
          <?php endforeach; ?>
          <?php if (count($fotos) > 1): ?>
            <button type="button" class="gal-seta gal-ant" aria-label="Foto anterior"><?= icone('seta-esq') ?></button>
            <button type="button" class="gal-seta gal-prox" aria-label="Próxima foto"><?= icone('seta') ?></button>
          <?php endif; ?>
          <button type="button" class="gal-ampliar" aria-label="Ver fotos em tela cheia"><?= icone('expandir') ?><span class="gal-cont num" aria-live="polite">1 / <?= count($fotos) ?></span></button>
          <?php if ($status !== 'disponivel'): ?><span class="tag <?= classeStatusVeiculo($status) ?> gal-status"><?= rotuloStatusVeiculo($status) ?></span><?php endif; ?>
        </div>
        <?php if (count($fotos) > 1): ?>
        <div class="gal-miniaturas" role="group" aria-label="Escolher foto">
          <?php foreach ($fotos as $i => $f): ?>
            <button type="button" class="gal-mini" data-ir="<?= $i ?>" aria-label="Mostrar foto <?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>>
              <img src="<?= e(foto($f['url'], 330)) ?>" alt="" width="330" height="220" loading="lazy">
            </button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <p class="gal-credito" data-creditos='<?= e(json_encode(array_map(fn($f) => ['t' => $f['credito'] ?? '', 'u' => $f['fonte_url'] ?? ''], $fotos), JSON_UNESCAPED_UNICODE)) ?>'>
          <?= icone('camera') ?>
          <?php if (!empty($fotos[0]['credito'])): ?>
            <a href="<?= e($fotos[0]['fonte_url'] ?? '#') ?>" target="_blank" rel="noopener"><?= e($fotos[0]['credito']) ?></a>
          <?php else: ?><span>Foto do anunciante</span><?php endif; ?>
        </p>
      </section>

      <!-- Resumo e ação -->
      <aside class="vei-painel" aria-labelledby="vei-nome">
        <div class="vei-etiquetas">
          <?php if (!empty($v['categoria_nome'])): ?><span class="tag lisa"><?= e($v['categoria_nome']) ?></span><?php endif; ?>
          <span class="tag <?= classeStatusVeiculo($status) ?>"><?= rotuloStatusVeiculo($status) ?></span>
        </div>
        <h1 class="vei-nome" id="vei-nome"><?= e($v['nome']) ?></h1>
        <ul class="vei-resumo">
          <li><?= icone('calendario') ?><span class="num"><?= (int)$v['ano'] ?></span></li>
          <li><?= icone('velocimetro') ?><span class="num"><?= e(km($v['km'])) ?></span></li>
          <?php if ($v['cambio']): ?><li><?= icone('engrenagem') ?><span><?= e($v['cambio']) ?></span></li><?php endif; ?>
        </ul>
        <p class="vei-preco num"><?= moeda($v['preco']) ?></p>
        <p class="vei-parcela">ou simule as parcelas <a class="link" href="#simulador">logo abaixo</a></p>

        <div class="vei-acao" data-acao>
          <?php if ($ehAdmin): ?>
            <a class="btn btn-escuro btn-lg btn-bloco" href="<?= rota('produto', 'index', ['id' => $idCarro]) ?>#form-veiculo"><?= icone('editar') ?>Editar no painel</a>
            <p class="vei-nota">Você está no modo vendedor. Clientes veem aqui o botão “Tenho interesse”.</p>
          <?php elseif ($interesse): ?>
            <button type="button" class="btn btn-escuro btn-lg btn-bloco" data-chat-abrir><?= icone('chat') ?>Conversar com o vendedor<?php if ($naoLidas): ?><b class="selo"><?= $naoLidas ?></b><?php endif; ?></button>
            <p class="vei-nota"><?= icone('check') ?>Interesse registrado em <?= dataBr($interesse['data_interesse']) ?>. Acompanhe em <a class="link" href="<?= rota('catalogo', 'meus_interesses') ?>">Meus interesses</a>.</p>
          <?php elseif ($status === 'disponivel'): ?>
            <form method="post" action="<?= rota('catalogo', 'interesse') ?>" data-interesse>
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $idCarro ?>">
              <button type="submit" class="btn btn-acao btn-lg btn-bloco"><?= icone('coracao') ?>Tenho interesse</button>
            </form>
            <p class="vei-nota"><?= $logado ? 'O vendedor recebe o aviso na hora e a conversa abre aqui mesmo.' : 'Você entra na sua conta (ou cria uma em um minuto) e a conversa com o vendedor abre aqui mesmo.' ?></p>
          <?php else: ?>
            <button type="button" class="btn btn-contorno btn-lg btn-bloco" disabled><?= $status === 'reservado' ? 'Veículo reservado' : 'Veículo vendido' ?></button>
            <p class="vei-nota"><?= $status === 'reservado' ? 'Este carro está em negociação com outro cliente.' : 'Este carro já foi vendido.' ?> Veja opções parecidas abaixo ou <a class="link" href="index.php#alertas">crie um alerta</a>.</p>
          <?php endif; ?>
        </div>

        <div class="vei-extra">
          <button type="button" class="btn btn-contorno btn-sm" data-fav="<?= $idCarro ?>" aria-pressed="false"><?= icone('coracao') ?>Favoritar</button>
          <button type="button" class="btn btn-contorno btn-sm" data-copiar="<?= e($urlAqui) ?>"><?= icone('link') ?>Copiar link</button>
        </div>

        <ul class="vei-garantias">
          <li><?= icone('chat') ?><span>Negociação direto com o vendedor, sem intermediário</span></li>
          <li><?= icone('pin') ?><span>Veículo em Nova Iguaçu, RJ. A visita é combinada pelo chat</span></li>
        </ul>
      </aside>
    </div>

    <div class="vei-info">
      <section class="vei-bloco" aria-labelledby="sobre-titulo">
        <h2 id="sobre-titulo">Sobre este carro</h2>
        <p class="vei-desc"><?= nl2br(e($v['descricao'] ?: 'O vendedor ainda não escreveu a descrição deste veículo. Pergunte pelo chat.')) ?></p>
      </section>

      <section class="vei-bloco" aria-labelledby="ficha-titulo">
        <h2 id="ficha-titulo">Ficha técnica</h2>
        <dl class="ficha">
          <?php foreach ($ficha as [$ic, $rot, $valor]): ?>
            <div><dt><?= icone($ic) ?><?= e($rot) ?></dt><dd><?= e($valor) ?></dd></div>
          <?php endforeach; ?>
        </dl>
      </section>

      <?php $taxaJuros = 1.49; /* juros fixos do simulador, em % ao mês: o cliente não altera */ ?>
      <section class="vei-bloco simulador" id="simulador" aria-labelledby="sim-titulo" data-preco="<?= (float)$v['preco'] ?>" data-taxa="<?= $taxaJuros ?>">
        <h2 id="sim-titulo">Simule as parcelas</h2>
        <p class="ajuda">Conta aproximada pela tabela Price. A taxa e as condições finais são combinadas com o vendedor.</p>
        <div class="sim-grade">
          <div class="campo">
            <label for="sim-entrada">Entrada (R$)</label>
            <input id="sim-entrada" inputmode="numeric" value="<?= e(number_format(round((float)$v['preco'] * 0.3, -3), 0, ',', '.')) ?>" data-moeda>
            <input type="range" min="0" max="<?= (int)$v['preco'] ?>" step="1000" value="<?= (int)round((float)$v['preco'] * 0.3, -3) ?>" aria-label="Entrada" data-sim-faixa>
          </div>
          <div class="campo">
            <label for="sim-prazo">Prazo</label>
            <select id="sim-prazo">
              <?php foreach ([12, 24, 36, 48, 60] as $pz): ?><option value="<?= $pz ?>"<?= $pz === 36 ? ' selected' : '' ?>><?= $pz ?> meses</option><?php endforeach; ?>
            </select>
          </div>
          <div class="campo">
            <span class="rotulo" id="sim-taxa-rot">Juros ao mês</span>
            <p class="sim-taxa" aria-labelledby="sim-taxa-rot"><strong class="num"><?= e(number_format($taxaJuros, 2, ',', '.')) ?>%</strong> <small>taxa fixa</small></p>
          </div>
          <output class="sim-resultado" for="sim-entrada sim-prazo" aria-live="polite">
            <span class="sim-rot">Parcela estimada</span>
            <strong class="sim-valor num" data-sim-parcela>—</strong>
            <span class="sim-total" data-sim-total></span>
          </output>
        </div>
      </section>
    </div>

    <?php if ($similares): ?>
    <section class="vei-similares" aria-labelledby="sim-car-titulo">
      <div class="sec-topo">
        <div><span class="faixa"></span><h2 class="sec-titulo" id="sim-car-titulo">Outros <?= e(mb_strtolower($v['categoria_nome'] ?? 'clássicos')) ?> disponíveis</h2></div>
        <a class="link-seta" href="<?= rota('catalogo', 'index', ['categoria' => (int)$v['id_categoria']]) ?>">Ver todos <?= icone('seta') ?></a>
      </div>
      <div class="grade-cartas">
        <?php foreach ($similares as $v) { require __DIR__ . '/partials/card_veiculo.php'; } ?>
      </div>
    </section>
    <?php endif; ?>
  </div>

  <!-- Tela cheia das fotos -->
  <div class="lightbox" role="dialog" aria-modal="true" aria-label="Fotos em tela cheia" hidden>
    <button type="button" class="icone-btn lb-fechar" aria-label="Fechar"><?= icone('fechar') ?></button>
    <button type="button" class="icone-btn lb-ant" aria-label="Foto anterior"><?= icone('seta-esq') ?></button>
    <img class="lb-img" src="" alt="">
    <button type="button" class="icone-btn lb-prox" aria-label="Próxima foto"><?= icone('seta') ?></button>
    <p class="lb-legenda"></p>
  </div>
</main>

<?php
if (!$ehAdmin && ($interesse || ($status === 'disponivel' && $logado))) {
    $chatId = $interesse ? (int)$interesse['id_interesse'] : 0;
    $chatCarro = $veiculo['nome'] . ' ' . (int)$veiculo['ano'];
    $chatFoto = foto($fotos[0]['url'] ?? '', 330);
    $chatNaoLidas = $naoLidas;
    $chatAbrir = $abrirChat && $interesse;
    require __DIR__ . '/partials/chat_widget.php';
}
require __DIR__ . '/partials/site_footer.php';
?>
