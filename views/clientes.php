<?php
$adminAtivo = 'cliente';
$adminTitulo = 'Clientes e alertas';
$adminSub = 'Quem clica em “Tenho interesse” entra aqui sozinho. Você também pode cadastrar clientes do balcão.';
require __DIR__ . '/partials/admin_top.php';
$ed = $editar ?? [];
$editando = !empty($ed['id_cliente']);
$v = fn(string $k) => $ed[$k] ?? '';
?>
<div class="grade-lado">
  <section class="cartao" aria-labelledby="cl-titulo">
    <div class="cartao-cab"><div><h2 id="cl-titulo">Clientes</h2><p><?= plural(count($clientes), 'cliente', 'clientes') ?></p></div></div>
    <?php if ($clientes): ?>
    <div class="tabela-rola" tabindex="0" role="region" aria-label="Clientes">
      <table class="tabela">
        <thead><tr><th>Nome</th><th>Contato</th><th>Interesse</th><th>Status</th><th class="num">Desde</th><th class="num">Ações</th></tr></thead>
        <tbody>
          <?php foreach ($clientes as $c): ?>
            <tr>
              <td><b><?= e($c['nome']) ?></b><?php if ($c['cpf']): ?><span class="tb-sub">CPF <?= e($c['cpf']) ?></span><?php endif; ?></td>
              <td><?= e($c['email'] ?: '—') ?><?php if ($c['celular']): ?><span class="tb-sub"><?= e($c['celular']) ?></span><?php endif; ?></td>
              <td><?= $c['marca'] ? e($c['marca'] . ' ' . $c['modelo']) : '—' ?></td>
              <td><span class="tag <?= classeStatusCliente($c['status']) ?>"><?= rotuloStatusCliente($c['status']) ?></span></td>
              <td class="num"><?= dataBr($c['data_cadastro']) ?></td>
              <td class="acoes">
                <a class="botao-ico" href="<?= rota('cliente', 'index', ['id' => (int)$c['id_cliente']]) ?>#form-cliente" aria-label="Editar <?= e($c['nome']) ?>"><?= icone('editar') ?></a>
                <form method="post" action="<?= rota('cliente', 'deletar') ?>" data-confirma="Excluir o cliente <?= e($c['nome']) ?>?">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id_cliente'] ?>">
                  <button type="submit" class="botao-ico perigo" aria-label="Excluir <?= e($c['nome']) ?>"><?= icone('lixo') ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?><div class="vazio"><?= icone('pessoas') ?><p>Nenhum cliente ainda.</p></div><?php endif; ?>
  </section>

  <section class="cartao" id="form-cliente" aria-labelledby="fc-titulo">
    <div class="cartao-cab"><h2 id="fc-titulo"><?= $editando ? 'Editar cliente' : 'Novo cliente' ?></h2><?php if ($editando): ?><a class="btn btn-fantasma btn-sm" href="<?= rota('cliente', 'index') ?>">Cancelar</a><?php endif; ?></div>
    <form method="post" action="<?= rota('cliente', 'salvar') ?>" class="form-grade">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)($ed['id_cliente'] ?? 0) ?>">
      <div class="campo largo"><label for="c-nome">Nome *</label><input id="c-nome" name="nome" required maxlength="100" value="<?= e($v('nome')) ?>" autocomplete="off"></div>
      <div class="campo largo"><label for="c-email">E-mail</label><input id="c-email" type="email" name="email" maxlength="120" value="<?= e($v('email')) ?>"></div>
      <div class="campo"><label for="c-cel">Celular</label><input id="c-cel" name="celular" maxlength="20" inputmode="tel" value="<?= e($v('celular')) ?>"></div>
      <div class="campo"><label for="c-cpf">CPF</label><input id="c-cpf" name="cpf" maxlength="14" inputmode="numeric" value="<?= e($v('cpf')) ?>"<?= $editando ? ' disabled' : '' ?>></div>
      <div class="campo largo"><label for="c-end">Endereço</label><input id="c-end" name="endereco" maxlength="150" value="<?= e($v('endereco')) ?>"></div>
      <div class="campo largo"><label for="c-car">Veículo de interesse</label>
        <select id="c-car" name="id_carro_interesse"><option value="">Nenhum</option><?php foreach ($carros as $car): ?><option value="<?= (int)$car['id_carro'] ?>"<?= (int)$v('id_carro_interesse') === (int)$car['id_carro'] ? ' selected' : '' ?>><?= e($car['nome'] . ' ' . $car['ano']) ?></option><?php endforeach; ?></select></div>
      <div class="campo largo"><label for="c-st">Status</label>
        <select id="c-st" name="status"><?php foreach (['novo', 'em_negociacao', 'comprou', 'perdido'] as $st): ?><option value="<?= $st ?>"<?= ($v('status') ?: 'novo') === $st ? ' selected' : '' ?>><?= rotuloStatusCliente($st) ?></option><?php endforeach; ?></select></div>
      <div class="form-acoes largo"><button type="submit" class="btn btn-acao"><?= $editando ? 'Salvar alterações' : 'Cadastrar cliente' ?></button></div>
    </form>
  </section>
</div>

<section class="cartao" id="alertas" aria-labelledby="al-titulo">
  <div class="cartao-cab"><div><h2 id="al-titulo">Alertas de chegada</h2><p>E-mails que pediram aviso quando chegar um clássico. Avise essas pessoas ao cadastrar um carro da categoria.</p></div></div>
  <?php if ($alertas): ?>
  <div class="tabela-rola" tabindex="0" role="region" aria-label="Alertas de chegada">
    <table class="tabela">
      <thead><tr><th>E-mail</th><th>Categoria</th><th class="num">Pedido em</th><th class="num">Ações</th></tr></thead>
      <tbody>
        <?php foreach ($alertas as $a): ?>
          <tr>
            <td><a class="link" href="mailto:<?= e($a['email']) ?>"><?= e($a['email']) ?></a></td>
            <td><?= e($a['categoria_nome']) ?></td>
            <td class="num"><?= dataBr($a['data_cadastro'], true) ?></td>
            <td class="acoes">
              <form method="post" action="<?= rota('cliente', 'alerta_excluir') ?>" data-confirma="Remover o alerta de <?= e($a['email']) ?>?">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id_alerta'] ?>">
                <button type="submit" class="botao-ico perigo" aria-label="Remover alerta de <?= e($a['email']) ?>"><?= icone('lixo') ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><div class="vazio"><?= icone('sino') ?><p>Ninguém pediu alerta ainda. O formulário fica no fim da página inicial.</p></div><?php endif; ?>
</section>
<?php require __DIR__ . '/partials/admin_bottom.php'; ?>
