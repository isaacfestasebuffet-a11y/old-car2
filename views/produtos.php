<?php
$adminAtivo = 'produto';
$adminTitulo = 'Veículos';
$adminSub = plural(count($produtos), 'veículo', 'veículos') . ' na lista. Tudo o que você salvar aqui aparece no site na hora.';
$adminCss = ['produtos'];
$adminJs = ['produtos'];
$adminAcao = '<a class="btn btn-acao btn-sm" href="' . e(rota('produto', 'index')) . '#form-veiculo">' . icone('carro') . '<span>Novo veículo</span></a>';
require __DIR__ . '/partials/admin_top.php';

$ed = $editar ?? [];
$editando = !empty($ed['id_carro']);
$v = fn(string $k, $padrao = '') => $ed[$k] ?? $padrao;
?>
<section class="cartao" aria-labelledby="lista-titulo">
  <div class="cartao-cab"><h2 id="lista-titulo">Estoque anunciado</h2></div>
  <form method="get" action="index.php" class="filtro-barra">
    <input type="hidden" name="controller" value="produto"><input type="hidden" name="action" value="index">
    <div class="campo"><label for="fq">Buscar</label><input id="fq" type="search" name="q" value="<?= e($filtros['q']) ?>" placeholder="Nome, marca, código ou ano"></div>
    <div class="campo"><label for="fc">Categoria</label>
      <select id="fc" name="categoria"><option value="">Todas</option><?php foreach ($categorias as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (string)$filtros['categoria'] === (string)$c['id'] ? ' selected' : '' ?>><?= e($c['nome']) ?></option><?php endforeach; ?></select></div>
    <div class="campo"><label for="fs">Status</label>
      <select id="fs" name="status"><option value="">Todos</option><?php foreach (Produto::STATUS as $st): ?><option value="<?= $st ?>"<?= $filtros['status'] === $st ? ' selected' : '' ?>><?= rotuloStatusVeiculo($st) ?></option><?php endforeach; ?></select></div>
    <button type="submit" class="btn btn-escuro">Filtrar</button>
    <?php if (array_filter($filtros)): ?><a class="btn btn-fantasma" href="<?= rota('produto', 'index') ?>">Limpar</a><?php endif; ?>
  </form>

  <div class="tabela-rola" tabindex="0" role="region" aria-label="Lista de veículos">
    <table class="tabela">
      <thead><tr><th>Veículo</th><th>Categoria</th><th class="num">Ano</th><th class="num">Km</th><th class="num">Preço</th><th>Status</th><th class="num">Ações</th></tr></thead>
      <tbody>
        <?php foreach ($produtos as $p): ?>
          <tr>
            <td><div class="tb-carro"><img src="<?= e(imgVeiculo($p, 330)) ?>" alt="" loading="lazy" width="64" height="44"><span><b><?= e($p['nome']) ?></b><small><?= e($p['sku']) ?></small></span></div></td>
            <td><?= e($p['categoria_nome'] ?? '—') ?></td>
            <td class="num"><?= (int)$p['ano'] ?></td>
            <td class="num"><?= e(km($p['km'])) ?></td>
            <td class="num"><?= moeda($p['preco']) ?></td>
            <td><span class="tag <?= classeStatusVeiculo($p['status_veiculo']) ?>"><?= rotuloStatusVeiculo($p['status_veiculo']) ?></span><?php if ((int)$p['destaque']): ?> <span class="tag info lisa">Destaque</span><?php endif; ?></td>
            <td class="acoes">
              <a class="botao-ico" href="<?= rota('catalogo', 'detalhe', ['id' => (int)$p['id_carro']]) ?>" target="_blank" rel="noopener" aria-label="Ver <?= e($p['nome']) ?> no site"><?= icone('olho') ?></a>
              <a class="botao-ico" href="<?= rota('produto', 'index', ['id' => (int)$p['id_carro']]) ?>#form-veiculo" aria-label="Editar <?= e($p['nome']) ?>"><?= icone('editar') ?></a>
              <form method="post" action="<?= rota('produto', 'deletar') ?>" data-confirma="Excluir <?= e($p['nome']) ?>? Interesses e conversas deste carro também serão apagados. Não dá para desfazer.">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id_carro'] ?>">
                <button type="submit" class="botao-ico perigo" aria-label="Excluir <?= e($p['nome']) ?>"><?= icone('lixo') ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$produtos): ?><tr><td colspan="7" class="vazio-celula">Nenhum veículo com esses filtros.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="cartao" id="form-veiculo" aria-labelledby="form-titulo">
  <div class="cartao-cab">
    <div><h2 id="form-titulo"><?= $editando ? 'Editar ' . e($ed['nome']) : 'Cadastrar veículo' ?></h2><p>Campos com * são obrigatórios.</p></div>
    <?php if ($editando): ?><a class="btn btn-fantasma btn-sm" href="<?= rota('produto', 'index') ?>#form-veiculo">Cancelar edição</a><?php endif; ?>
  </div>
  <?php if (!empty($erro) && ($editarPost ?? null) !== null): ?><div class="aviso erro" role="alert"><?= icone('fechar') ?><span><?= e($erro) ?></span></div><?php endif; ?>

  <form method="post" action="<?= rota('produto', 'salvar') ?>" enctype="multipart/form-data" class="form-veiculo">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$v('id_carro', 0) ?>">

    <fieldset class="bloco-form">
      <legend>Identificação</legend>
      <div class="form-grade">
        <div class="campo largo"><label for="p-nome">Nome no anúncio *</label><input id="p-nome" name="nome" required maxlength="80" value="<?= e($v('nome')) ?>" placeholder="Ex.: Ford Maverick GT"></div>
        <div class="campo"><label for="p-marca">Marca *</label><input id="p-marca" name="marca" required maxlength="30" value="<?= e($v('marca')) ?>"></div>
        <div class="campo"><label for="p-modelo">Modelo *</label><input id="p-modelo" name="modelo" required maxlength="40" value="<?= e($v('modelo')) ?>"></div>
        <div class="campo"><label for="p-ano">Ano *</label><input id="p-ano" name="ano" type="number" required min="1886" max="<?= (int)date('Y') + 1 ?>" value="<?= e($v('ano')) ?>"></div>
        <div class="campo"><label for="p-cat">Categoria</label>
          <select id="p-cat" name="id_categoria"><option value="">Sem categoria</option><?php foreach ($categorias as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$v('id_categoria', 0) === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['nome']) ?></option><?php endforeach; ?></select></div>
        <div class="campo"><label for="p-sku">Código do anúncio *</label><input id="p-sku" name="sku" required maxlength="30" value="<?= e($v('sku', $skuSugerido)) ?>"></div>
        <div class="campo"><label for="p-chassi">Nº do chassi</label><input id="p-chassi" name="n_chassi" maxlength="17" value="<?= e($v('n_chassi')) ?>"></div>
      </div>
    </fieldset>

    <fieldset class="bloco-form">
      <legend>Preço e situação</legend>
      <div class="form-grade">
        <div class="campo"><label for="p-preco">Preço (R$) *</label><input id="p-preco" name="preco" required inputmode="numeric" value="<?= $v('preco') !== '' ? e(number_format((float)$v('preco'), 0, ',', '.')) : '' ?>" data-moeda></div>
        <div class="campo"><label for="p-status">Status</label>
          <select id="p-status" name="status"><?php foreach (Produto::STATUS as $st): ?><option value="<?= $st ?>"<?= $v('status_veiculo', 'disponivel') === $st ? ' selected' : '' ?>><?= rotuloStatusVeiculo($st) ?></option><?php endforeach; ?></select></div>
        <label class="check check-caixa"><input type="checkbox" name="destaque" value="1"<?= (int)$v('destaque', 0) ? ' checked' : '' ?>><span><b>Destaque</b> Aparece primeiro nas vitrines do site</span></label>
      </div>
    </fieldset>

    <fieldset class="bloco-form">
      <legend>Ficha técnica</legend>
      <div class="form-grade">
        <div class="campo"><label for="p-km">Quilometragem</label><input id="p-km" name="km" type="number" min="0" value="<?= e($v('km')) ?>"></div>
        <div class="campo"><label for="p-motor">Motor</label><input id="p-motor" name="motor" maxlength="60" value="<?= e($v('motor')) ?>" placeholder="Ex.: V8 4.9 (302)"></div>
        <div class="campo"><label for="p-cv">Potência (cv)</label><input id="p-cv" name="potencia_cv" type="number" min="1" max="2000" value="<?= e($v('potencia_cv')) ?>"></div>
        <div class="campo"><label for="p-cambio">Câmbio</label>
          <select id="p-cambio" name="cambio"><option value="">—</option><?php foreach ($cambios as $o): ?><option<?= $v('cambio') === $o ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select></div>
        <div class="campo"><label for="p-comb">Combustível</label>
          <select id="p-comb" name="combustivel"><option value="">—</option><?php foreach ($combustiveis as $o): ?><option<?= $v('combustivel') === $o ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select></div>
        <div class="campo"><label for="p-cor">Cor</label><input id="p-cor" name="cor" maxlength="30" value="<?= e($v('cor')) ?>"></div>
        <div class="campo"><label for="p-portas">Portas</label><input id="p-portas" name="portas" type="number" min="1" max="6" value="<?= e($v('portas')) ?>"></div>
        <div class="campo"><label for="p-origem">Origem</label>
          <select id="p-origem" name="origem"><option value="">—</option><?php foreach (['Nacional', 'Importado'] as $o): ?><option<?= $v('origem') === $o ? ' selected' : '' ?>><?= $o ?></option><?php endforeach; ?></select></div>
        <div class="campo largo"><label for="p-desc">Descrição</label><textarea id="p-desc" name="descricao" maxlength="2000" rows="4" placeholder="Conte a história do modelo e o estado deste exemplar."><?= e($v('descricao')) ?></textarea></div>
      </div>
    </fieldset>

    <fieldset class="bloco-form">
      <legend>Fotos (até 3)</legend>
      <p class="ajuda">Para cada foto, cole um link (https://…) ou envie um arquivo JPG, PNG ou WEBP de até 4 MB. A primeira é a capa. Se a foto for de outra pessoa, informe o crédito e a licença.</p>
      <div class="fotos-form">
        <?php for ($i = 0; $i < Produto::MAX_FOTOS; $i++): $f = $fotos[$i] ?? ['url' => '', 'credito' => '', 'fonte_url' => '']; ?>
          <div class="foto-slot" data-slot>
            <div class="foto-prev"><img src="<?= e($f['url'] !== '' ? foto($f['url'], 330) : 'public/assets/img/placeholder-carro.svg') ?>" alt="Prévia da foto <?= $i + 1 ?>" data-prev width="330" height="220"><span class="foto-n"><?= $i === 0 ? 'Capa' : 'Foto ' . ($i + 1) ?></span></div>
            <div class="campo"><label for="fu<?= $i ?>">Link da foto</label><input id="fu<?= $i ?>" name="foto_url[]" maxlength="500" value="<?= e($f['url']) ?>" placeholder="https://" data-url></div>
            <div class="campo"><label for="fa<?= $i ?>">Ou envie um arquivo</label><input id="fa<?= $i ?>" type="file" name="foto_arquivo[]" accept="image/jpeg,image/png,image/webp" data-arquivo></div>
            <div class="campo"><label for="fc<?= $i ?>">Crédito</label><input id="fc<?= $i ?>" name="foto_credito[]" maxlength="160" value="<?= e($f['credito'] ?? '') ?>" placeholder="Foto: autor / fonte (licença)"></div>
            <div class="campo"><label for="ff<?= $i ?>">Página de origem</label><input id="ff<?= $i ?>" name="foto_fonte[]" maxlength="500" value="<?= e($f['fonte_url'] ?? '') ?>" placeholder="https://"></div>
            <button type="button" class="btn btn-fantasma btn-sm" data-limpar>Remover esta foto</button>
          </div>
        <?php endfor; ?>
      </div>
    </fieldset>

    <div class="form-acoes">
      <button type="submit" class="btn btn-acao btn-lg"><?= $editando ? 'Salvar alterações' : 'Cadastrar veículo' ?></button>
      <?php if ($editando): ?><a class="btn btn-contorno btn-lg" href="<?= rota('catalogo', 'detalhe', ['id' => (int)$ed['id_carro']]) ?>" target="_blank" rel="noopener">Ver no site</a><?php endif; ?>
    </div>
  </form>
</section>
<?php require __DIR__ . '/partials/admin_bottom.php'; ?>
