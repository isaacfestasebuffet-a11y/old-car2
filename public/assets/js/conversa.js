/* OLD CAR — bate-papo entre cliente e vendedor.
   Funciona como janela flutuante (página do veículo e "Meus interesses") ou na página inteira
   (data-modo="pagina": conversa do cliente e caixa de entrada do vendedor).
   Novas mensagens chegam por consulta periódica (a cada 4 s com a conversa aberta). */
(function () {
  'use strict';
  var raiz = document.querySelector('[data-chat]');
  if (!raiz) return;

  var pagina = raiz.getAttribute('data-modo') === 'pagina';
  var papel = raiz.getAttribute('data-papel') || 'usuario';
  var csrf = raiz.getAttribute('data-csrf');
  var urlEnviar = raiz.getAttribute('data-url-enviar');
  var urlMsgs = raiz.getAttribute('data-url-mensagens');
  var urlPagina = raiz.getAttribute('data-url-pagina');
  var lancador = raiz.querySelector('.chat-lancador');
  var painel = raiz.querySelector('.chat-painel');
  var lista = raiz.querySelector('.chat-msgs');
  var form = raiz.querySelector('.chat-form');
  var campo = form && form.querySelector('textarea');
  var selo = raiz.querySelector('.chat-selo');
  var cheia = raiz.querySelector('[data-chat-cheia]');

  var id = parseInt(raiz.getAttribute('data-id'), 10) || 0;
  var ultimo = 0, vistos = {}, ultimoDia = '', timer = null, aberto = pagina, carregando = false, travado = false;

  function el(tag, cls, txt) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (txt != null) e.textContent = txt;
    return e;
  }

  function vazio() {
    if (lista.querySelector('.chat-bolha')) return;
    lista.innerHTML = '';
    var v = el('div', 'chat-vazio');
    v.appendChild(el('strong', null, papel === 'admin' ? 'Nenhuma mensagem ainda' : 'Comece a conversa'));
    v.appendChild(el('p', null, papel === 'admin'
      ? 'Escreva para o cliente; ele vê a resposta na página do carro.'
      : 'Pergunte sobre documentação, estado do carro ou combine uma visita. O vendedor responde por aqui.'));
    lista.appendChild(v);
  }

  function noFim() { return lista.scrollHeight - lista.scrollTop - lista.clientHeight < 80; }
  function descer() { lista.scrollTop = lista.scrollHeight; }

  function adicionar(m) {
    if (vistos[m.id]) return;
    vistos[m.id] = true;
    ultimo = Math.max(ultimo, m.id);
    var v = lista.querySelector('.chat-vazio, .chat-carregando');
    v && v.remove();
    if (m.dia && m.dia !== ultimoDia) {
      ultimoDia = m.dia;
      lista.appendChild(el('p', 'chat-dia', m.dia === new Date().toLocaleDateString('pt-BR') ? 'Hoje' : m.dia));
    }
    var minha = m.remetente === papel;
    var b = el('div', 'chat-bolha ' + (minha ? 'minha' : 'outra') + (m.compra ? ' chat-bolha--compra' : ''));
    var quem = el('span', 'sr', minha ? 'Você: ' : (papel === 'admin' ? 'Cliente: ' : 'Vendedor: '));
    b.appendChild(quem);
    if (m.compra) b.appendChild(cartaoCompra(m.compra));
    else b.appendChild(el('p', null, m.texto));
    b.appendChild(el('time', null, m.hora));
    lista.appendChild(b);
  }

  // Proposta de compra enviada pelo vendedor ("Enviar compra"): cartão com o carro, o valor e os botões
  function cartaoCompra(c) {
    var card = el('div', 'chat-compra');
    var topo = el('div', 'chat-compra-topo');
    if (c.foto) {
      var img = el('img');
      img.src = c.foto; img.alt = ''; img.width = 96; img.height = 64; img.loading = 'lazy';
      topo.appendChild(img);
    }
    var txt = el('div', 'chat-compra-txt');
    txt.appendChild(el('span', 'chat-compra-rot', 'Proposta de compra'));
    txt.appendChild(el('strong', null, c.carro));
    txt.appendChild(el('span', 'chat-compra-valor num', c.valor));
    topo.appendChild(txt);
    card.appendChild(topo);

    var aviso = { concluida: 'Compra concluída', encerrada: 'Proposta encerrada', indisponivel: 'Carro indisponível' }[c.situacao];
    if (aviso) card.appendChild(el('p', 'chat-compra-sit chat-compra-sit--' + c.situacao, aviso));

    var acoes = el('div', 'chat-compra-acoes');
    if (papel === 'usuario' && c.situacao === 'aberta') {
      var seguir = el('button', 'btn btn-contorno btn-sm', 'Continuar no chat');
      seguir.type = 'button';
      seguir.addEventListener('click', function () { if (campo && !campo.disabled) campo.focus(); });
      var ir = el('a', 'btn btn-acao btn-sm', 'Ir para a compra');
      ir.href = c.url;
      acoes.appendChild(seguir);
      acoes.appendChild(ir);
    } else {
      var ver = el('a', 'link', papel === 'admin' ? 'Ver situação do pagamento' : 'Ver detalhes da compra');
      ver.href = c.url;
      acoes.appendChild(ver);
    }
    card.appendChild(acoes);
    return card;
  }

  function buscar(inicial) {
    if (!id || carregando) return;
    carregando = true;
    var estavaNoFim = noFim();
    fetch(urlMsgs + '&id=' + id + '&apos=' + ultimo, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.erro) { if (inicial) { lista.innerHTML = ''; lista.appendChild(el('p', 'chat-carregando', 'Não foi possível abrir a conversa. Recarregue a página.')); } return; }
        var novas = j.mensagens || [];
        novas.forEach(adicionar);
        if (inicial) vazio();
        if (novas.length && (inicial || estavaNoFim)) descer();
        if (novas.length && !inicial && !aberto) mostrarSelo(novas.filter(function (m) { return m.remetente !== papel; }).length);
        travar(j.status === 'cancelado' && papel === 'usuario');
        if (selo && aberto) selo.hidden = true;
      })
      .catch(function () { /* sem rede: tenta de novo na próxima volta */ })
      .then(function () { carregando = false; });
  }

  function travar(sim) {
    if (!form || sim === travado) return;
    travado = sim;
    campo.disabled = sim;
    form.querySelector('button').disabled = sim;
    campo.placeholder = sim ? 'Este interesse foi cancelado' : 'Escreva sua mensagem';
  }

  function mostrarSelo(n) {
    if (!selo || !n) return;
    selo.textContent = (parseInt(selo.textContent, 10) || 0) + n;
    selo.hidden = false;
  }

  function agendar() {
    clearTimeout(timer);
    if (!id || !aberto) return;
    timer = setTimeout(function () {
      if (document.visibilityState === 'visible') buscar(false);
      agendar();
    }, 4000);
  }

  function abrir() {
    if (!id) return;
    aberto = true;
    if (painel) painel.hidden = false;
    raiz.classList.add('aberto');
    lancador && lancador.setAttribute('aria-expanded', 'true');
    if (selo) { selo.hidden = true; selo.textContent = '0'; }
    if (!lista.querySelector('.chat-bolha')) buscar(true); else { buscar(false); descer(); }
    agendar();
    setTimeout(function () { campo && !campo.disabled && campo.focus(); }, 60);
  }

  function fechar() {
    if (pagina) return;
    aberto = false;
    raiz.classList.remove('aberto');
    lancador && lancador.setAttribute('aria-expanded', 'false');
    clearTimeout(timer);
    setTimeout(function () { if (!aberto && painel) painel.hidden = true; }, 200);
    lancador && lancador.focus();
  }

  // troca a conversa (cliente com vários interesses) ou ativa depois do "Tenho interesse"
  function ativar(novoId, abrirJa, carro, foto) {
    novoId = parseInt(novoId, 10) || 0;
    if (!novoId) return;
    if (novoId !== id) {
      id = novoId;
      ultimo = 0; vistos = {}; ultimoDia = '';
      lista.innerHTML = '';
      lista.appendChild(el('p', 'chat-carregando', 'Carregando conversa…'));
      travar(false);
    }
    raiz.setAttribute('data-id', String(id));
    raiz.hidden = false;
    if (carro) { var c = raiz.querySelector('[data-chat-carro]'); c && (c.textContent = carro); }
    if (foto) { var f = raiz.querySelector('.chat-foto'); f && (f.src = foto); }
    if (cheia && urlPagina) cheia.href = urlPagina + '&id=' + id;
    if (abrirJa) abrir();
  }

  // envio
  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var texto = campo.value.trim();
      if (!texto || !id) { campo.focus(); return; }
      var btn = form.querySelector('button');
      btn.disabled = true;
      var dados = new FormData();
      dados.append('id', id);
      dados.append('texto', texto);
      dados.append('csrf', csrf);
      dados.append('ajax', '1');
      fetch(urlEnviar, { method: 'POST', body: dados, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (j.ok && j.mensagem) {
            adicionar(j.mensagem);
            descer();
            campo.value = '';
            ajustarAltura();
          } else if (window.ocToast) window.ocToast(j.erro || 'Não foi possível enviar.', 'erro');
        })
        .catch(function () { window.ocToast && window.ocToast('Sem conexão. Sua mensagem não foi enviada.', 'erro'); })
        .then(function () { btn.disabled = travado; campo.focus(); });
    });
    campo.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit')); }
    });
    var ajustarAltura = function () { campo.style.height = 'auto'; campo.style.height = Math.min(campo.scrollHeight, 140) + 'px'; };
    campo.addEventListener('input', ajustarAltura);
  }

  lancador && lancador.addEventListener('click', function () { aberto ? fechar() : abrir(); });
  var fechador = raiz.querySelector('.chat-fechar');
  fechador && fechador.addEventListener('click', fechar);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && aberto && !pagina) fechar(); });
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-chat-abrir]');
    if (!b) return;
    e.preventDefault();
    var seloBtn = b.querySelector('.selo');
    seloBtn && seloBtn.remove();
    var alvo = b.getAttribute('data-id') || id;
    ativar(alvo, true, b.getAttribute('data-carro'), b.getAttribute('data-foto'));
  });
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible' && aberto) buscar(false); });

  window.ocChat = { ativar: ativar, abrir: abrir, fechar: fechar };

  if (pagina) { if (id) { buscar(true); agendar(); } }
  else if (raiz.getAttribute('data-abrir') === '1' && id) abrir();
})();
