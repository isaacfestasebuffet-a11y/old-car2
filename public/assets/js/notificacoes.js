/* OLD CAR — painel do vendedor: menu lateral no celular e sino de notificações (atualiza a cada 15 s). */
(function () {
  'use strict';

  /* menu lateral no celular */
  var lado = document.getElementById('adm-lado');
  var fundo = document.querySelector('.adm-fundo');
  var burger = document.querySelector('.adm-burger');
  function abrirMenu() { lado.classList.add('aberto'); fundo.hidden = false; burger.setAttribute('aria-expanded', 'true'); var a = lado.querySelector('a, button'); a && a.focus(); }
  function fecharMenu() { if (!lado.classList.contains('aberto')) return; lado.classList.remove('aberto'); fundo.hidden = true; burger.setAttribute('aria-expanded', 'false'); burger.focus(); }
  if (lado && burger) {
    burger.addEventListener('click', abrirMenu);
    Array.prototype.forEach.call(document.querySelectorAll('[data-adm-fecha]'), function (b) { b.addEventListener('click', fecharMenu); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fecharMenu(); });
  }

  /* sino */
  var raiz = document.querySelector('[data-notif]');
  if (!raiz) return;
  var btn = raiz.querySelector('.notif-btn');
  var caixa = raiz.querySelector('.notif-caixa');
  var selo = raiz.querySelector('.notif-selo');
  var lista = raiz.querySelector('.notif-itens');
  var nMsg = raiz.querySelector('[data-n-msg]');
  var nInt = raiz.querySelector('[data-n-int]');
  var url = raiz.getAttribute('data-url');
  var urlChat = raiz.getAttribute('data-url-chat');
  var ultimoTotal = selo && !selo.hidden ? parseInt(selo.textContent, 10) || 0 : 0;

  function abrir() { caixa.hidden = false; btn.setAttribute('aria-expanded', 'true'); }
  function fechar() { caixa.hidden = true; btn.setAttribute('aria-expanded', 'false'); }
  btn.addEventListener('click', function (e) { e.stopPropagation(); caixa.hidden ? abrir() : fechar(); });
  document.addEventListener('click', function (e) { if (!caixa.hidden && !raiz.contains(e.target)) fechar(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !caixa.hidden) { fechar(); btn.focus(); } });

  function el(tag, cls, txt) { var x = document.createElement(tag); if (cls) x.className = cls; if (txt != null) x.textContent = txt; return x; }
  function plural(n, um, varios) { return n + ' ' + (n === 1 ? um : varios); }

  function desenhar(d) {
    var total = d.total || 0;
    selo.textContent = total;
    selo.hidden = total <= 0;
    btn.setAttribute('aria-label', 'Notificações: ' + plural(d.naoLidas || 0, 'mensagem não lida', 'mensagens não lidas') + ' e ' + plural(d.interesses || 0, 'interesse em aberto', 'interesses em aberto'));
    nMsg && (nMsg.textContent = plural(d.naoLidas || 0, 'mensagem não lida', 'mensagens não lidas'));
    nInt && (nInt.textContent = plural(d.interesses || 0, 'interesse em aberto', 'interesses em aberto'));
    var bChat = document.querySelector('[data-badge=chat]');
    if (bChat) { bChat.textContent = d.naoLidas; bChat.hidden = !d.naoLidas; }
    lista.textContent = '';
    (d.itens || []).forEach(function (i) {
      var li = el('li');
      var a = el('a', i.naoLidas > 0 ? 'nova' : '');
      a.href = urlChat + '&id=' + encodeURIComponent(i.id);
      a.appendChild(el('b', null, i.nome));
      a.appendChild(el('span', null, i.carro));
      a.appendChild(el('em', null, (i.deMim ? 'Você: ' : '') + i.texto));
      a.appendChild(el('small', null, i.quando));
      li.appendChild(a);
      lista.appendChild(li);
    });
    if (!(d.itens || []).length) lista.appendChild(el('li', 'notif-vazio', 'Nenhuma conversa ainda.'));
    if (total > ultimoTotal && window.ocToast) window.ocToast('Nova atividade de cliente: confira as conversas.');
    ultimoTotal = total;
    document.dispatchEvent(new CustomEvent('oc:notificacoes', { detail: d }));
  }

  function atualizar() {
    if (document.hidden) return;
    fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(desenhar)
      .catch(function () {});
  }
  setInterval(atualizar, 15000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) atualizar(); });
})();
