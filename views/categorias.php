<?php
$adminAtivo = 'categoria';
$adminTitulo = 'Categorias';
$adminSub = 'As categorias ativas aparecem no menu, nas abas da página inicial e nos filtros da busca.';
require __DIR__ . '/partials/admin_top.php';
$ed = $editar ?? [];
?>
<div class="grade-lado">
  <section class="cartao" aria-labelledby="ct-titulo">
    <div class="cartao-cab"><h2 id="ct-titulo">Categorias</h2></div>
    <div class="tabela-rola" tabindex="0" role="region" aria-label="Categorias">
      <table class="tabela">
        <thead><tr><th>Nome</th><th>Descrição</th><th class="num">Veículos</th><th>Situação</th><th class="num">Ações</th></tr></thead>
        <tbody>
          <?php foreach ($categorias as $c): ?>
            <tr>
              <td><b><?= e($c['nome']) ?></b></td>
              <td><?= e($c['descricao'] ?: '—') ?></td>
              <td class="num"><?= (int)$c['total_carros'] ?></td>
              <td><span class="tag <?= (int)$c['ativo'] ? 'ok' : 'off' ?>"><?= (int)$c['ativo'] ? 'No site' : 'Escondida' ?></span></td>
              <td class="acoes">
                <a class="botao-ico" href="<?= rota('categoria', 'index', ['id' => (int)$c['id']]) ?>" aria-label="Editar <?= e($c['nome']) ?>"><?= icone('editar') ?></a>
                <form method="post" action="<?= rota('categoria', 'toggle') ?>">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="ativo" value="<?= (int)$c['ativo'] ? 0 : 1 ?>">
                  <button type="submit" class="btn btn-contorno btn-sm"><?= (int)$c['ativo'] ? 'Esconder' : 'Mostrar' ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
  <section class="cartao" aria-labelledby="fct-titulo">
    <div class="cartao-cab"><h2 id="fct-titulo"><?= $ed ? 'Editar categoria' : 'Nova categoria' ?></h2><?php if ($ed): ?><a class="btn btn-fantasma btn-sm" href="<?= rota('categoria', 'index') ?>">Cancelar</a><?php endif; ?></div>
    <form method="post" action="<?= rota('categoria', 'salvar') ?>" class="form-grade">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($ed['id'] ?? 0) ?>">
      <div class="campo largo"><label for="ct-nome">Nome *</label><input id="ct-nome" name="nome" required maxlength="60" value="<?= e($ed['nome'] ?? '') ?>"></div>
      <div class="campo largo"><label for="ct-desc">Descrição curta</label><input id="ct-desc" name="descricao" maxlength="160" value="<?= e($ed['descricao'] ?? '') ?>"></div>
      <div class="form-acoes largo"><button type="submit" class="btn btn-acao"><?= $ed ? 'Salvar' : 'Criar categoria' ?></button></div>
    </form>
  </section>
</div>
<?php require __DIR__ . '/partials/admin_bottom.php'; ?>
