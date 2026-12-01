<?php
$adminAtivo = 'chat';
$adminTitulo = 'Conversas';
$adminSub = 'Responda os clientes interessados. As mensagens chegam na página do carro, para o cliente.';
$adminCss = ['conversa', 'admin-conversa'];
$adminJs = ['conversa', 'admin-conversa'];
require __DIR__ . '/partials/admin_top.php';
$conversas = $conversas ?? [];
?>
<div class="inbox<?= $conversa ? ' inbox--aberta' : '' ?>">
  <section class="inbox-lista cartao" aria-labelledby="inbox-titulo">
    <div class="cartao-cab">
      <h2 id="inbox-titulo">Caixa de entrada</h2>
    </div>
    <div class="campo inbox-busca">
      <label for="inbox-filtro" class="sr">Filtrar conversas</label>
      <input id="inbox-filtro" type="search" placeholder="Buscar cliente ou carro" autocomplete="off">
    </div>
    <?php if ($conversas): ?>
      <ul class="inbox-itens">
        <?php foreach ($conversas as $c): $ativa = $conversa && (int)$conversa['id_interesse'] === (int)$c['id_interesse']; ?>
          <li data-busca="<?= e(mb_strtolower($c['nome_usuario'] . ' ' . $c['email_usuario'] . ' ' . $c['nome_carro'])) ?>">
            <a href="<?= rota('chat', 'admin', ['id' => (int)$c['id_interesse']]) ?>"<?= $ativa ? ' aria-current="true"' : '' ?><?= (int)$c['nao_lidas'] && !$ativa ? ' class="nova"' : '' ?>>
              <span class="ib-av" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($c['nome_usuario'], 0, 1))) ?></span>
              <span class="ib-txt"><b><?= e($c['nome_usuario']) ?></b><small><?= e($c['nome_carro']) ?></small><em><?= $c['ultima_remetente'] === 'admin' ? 'Você: ' : '' ?><?= e(mb_strimwidth((string)$c['ultima_texto'], 0, 70, '…')) ?></em></span>
              <span class="ib-meta"><small><?= chatHora($c['ultima_data']) ?></small><?php if ((int)$c['nao_lidas'] && !$ativa): ?><b class="selo"><?= (int)$c['nao_lidas'] ?></b><?php endif; ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
      <p class="inbox-nada" hidden>Nenhuma conversa com esse termo.</p>
    <?php else: ?>
      <div class="vazio"><?= icone('chat') ?><p>Nenhuma conversa ainda. Elas começam quando o cliente clica em “Tenho interesse” e escreve.</p></div>
    <?php endif; ?>
  </section>

  <section class="inbox-conversa" aria-label="Conversa selecionada">
    <?php if ($conversa): $nomeCarro = $conversa['nome_carro'] . ' ' . (int)$conversa['ano']; ?>
      <a class="link-seta inbox-voltar" href="<?= rota('chat', 'admin') ?>"><?= icone('seta-esq') ?>Todas as conversas</a>
      <div class="chat" data-chat data-modo="pagina" data-id="<?= (int)$conversa['id_interesse'] ?>" data-csrf="<?= e($csrf) ?>"
           data-url-enviar="<?= e(rota('chat', 'enviar')) ?>" data-url-mensagens="<?= e(rota('chat', 'mensagens')) ?>" data-papel="admin">
        <section class="chat-painel" aria-labelledby="chat-titulo">
          <header class="chat-cab">
            <span class="ib-av ib-av--g" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($conversa['nome_usuario'], 0, 1))) ?></span>
            <div class="chat-cab-txt">
              <h2 id="chat-titulo" class="chat-titulo"><?= e($conversa['nome_usuario']) ?></h2>
              <p class="chat-sub"><?= e($conversa['email_usuario']) ?></p>
            </div>
            <?php if ($conversa['status'] !== 'cancelado'): /* só o vendedor vê: manda um carro como proposta de compra */ ?>
              <a class="btn btn-acao btn-sm chat-enviar-compra" href="<?= rota('compra', 'escolher', ['id' => (int)$conversa['id_interesse']]) ?>"><?= icone('cifrao') ?>Enviar compra</a>
            <?php endif; ?>
          </header>
          <div class="chat-msgs" role="log" aria-live="polite" aria-label="Mensagens"><p class="chat-carregando">Carregando conversa…</p></div>
          <form class="chat-form" method="post" action="<?= rota('chat', 'enviar') ?>" autocomplete="off">
            <input type="hidden" name="id" value="<?= (int)$conversa['id_interesse'] ?>">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <label for="chat-texto" class="sr">Resposta para <?= e($conversa['nome_usuario']) ?></label>
            <textarea id="chat-texto" name="texto" rows="1" maxlength="1000" placeholder="Escreva sua resposta" required></textarea>
            <button type="submit" class="chat-enviar" aria-label="Enviar resposta"><?= icone('enviar') ?></button>
          </form>
          <div class="respostas" aria-label="Respostas rápidas">
            <button type="button" data-resposta="Olá! O carro está disponível, sim. Quer agendar uma visita para ver de perto?">Disponível</button>
            <button type="button" data-resposta="Aceitamos troca, sim. Me conte o modelo, o ano e a quilometragem do seu carro.">Troca</button>
            <button type="button" data-resposta="A documentação está em dia e pode ser conferida na visita. Qual dia fica bom para você?">Documentação</button>
            <button type="button" data-resposta="Estamos em Nova Iguaçu, RJ. Me diga um dia e horário que eu reservo o carro para você ver.">Visita</button>
          </div>
        </section>
      </div>
    <?php else: ?>
      <div class="vazio inbox-escolha"><?= icone('chat') ?><h3>Escolha uma conversa</h3><p>Selecione um cliente na lista para ler e responder.</p></div>
    <?php endif; ?>
  </section>

  <?php if ($conversa): ?>
  <aside class="inbox-info cartao" aria-label="Sobre o interesse">
    <img src="<?= e(imgVeiculo($conversa, 500)) ?>" alt="" width="500" height="333">
    <h2><?= e($nomeCarro) ?></h2>
    <p class="num inbox-preco"><?= moeda($conversa['preco']) ?></p>
    <span class="tag <?= classeStatusInteresse($conversa['status']) ?>"><?= rotuloStatusInteresse($conversa['status']) ?></span>
    <form method="post" action="<?= rota('venda', 'interesse_status') ?>" class="inbox-status">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)$conversa['id_interesse'] ?>">
      <input type="hidden" name="voltar" value="chat">
      <div class="campo">
        <label for="st-int">Andamento</label>
        <select id="st-int" name="status">
          <?php foreach (['interesse', 'negociacao', 'vendido', 'cancelado'] as $st): ?><option value="<?= $st ?>"<?= $conversa['status'] === $st ? ' selected' : '' ?>><?= rotuloStatusInteresse($st) ?></option><?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-contorno btn-sm btn-bloco">Atualizar andamento</button>
    </form>
    <div class="inbox-links">
      <a class="btn btn-escuro btn-sm" href="<?= rota('venda', 'index', ['carro' => (int)$conversa['id_carro'], 'email' => $conversa['email_usuario']]) ?>#nova-venda"><?= icone('cifrao') ?>Registrar venda</a>
      <a class="link" href="<?= rota('catalogo', 'detalhe', ['id' => (int)$conversa['id_carro']]) ?>" target="_blank" rel="noopener">Ver anúncio</a>
    </div>
  </aside>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/partials/admin_bottom.php'; ?>
