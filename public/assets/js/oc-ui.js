/* OLD CAR — comportamento comum do site: cabeçalho, menu do celular, avisos, favoritos,
   revelação ao rolar, parallax, formulários ajax e mostrar/ocultar senha. */
(function () {
  'use strict';

  var reduz = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* ---------- avisos (toasts) ---------- */
  var caixaToasts = $('.toasts');
  function fecharToast(t) {
    if (!t || t.classList.contains('sai')) return;
    t.classList.add('sai');
    setTimeout(function () { t.remove(); }, 220);
  }
  function toast(msg, tipo) {
    if (!caixaToasts) {
      caixaToasts = document.createElement('div');
      caixaToasts.className = 'toasts';
      caixaToasts.setAttribute('aria-live', 'polite');
      document.body.appendChild(caixaToasts);
    }
    var t = document.createElement('div');
    t.className = 'toast' + (tipo === 'erro' ? ' toast-erro' : '');
    t.setAttribute('role', tipo === 'erro' ? 'alert' : 'status');
    t.innerHTML = tipo === 'erro'
      ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>'
      : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
    var s = document.createElement('span');
    s.textContent = msg;
    t.appendChild(s);
    caixaToasts.appendChild(t);
    setTimeout(function () { fecharToast(t); }, 6000);
    return t;
  }
  window.ocToast = toast;
  $$('.toasts .toast').forEach(function (t) { setTimeout(function () { fecharToast(t); }, 7000); });
  document.addEventListener('click', function (e) {
    var t = e.target.closest && e.target.closest('.toast');
    if (t) fecharToast(t);
  });

  /* ---------- cabeçalho: sombra depois de rolar ---------- */
  var cab = $('#cab');
  if (cab) {
    var marcar = function () { cab.classList.toggle('rolou', window.scrollY > 8); };
    window.addEventListener('scroll', marcar, { passive: true });
    marcar();
  }

  /* ---------- gaveta do celular (foco preso, Esc fecha) ---------- */
  var gaveta = $('#gaveta');
  var botaoMenu = $('.cab-menu');
  var ultimoFoco = null;
  function abrirGaveta() {
    if (!gaveta) return;
    ultimoFoco = document.activeElement;
    gaveta.hidden = false;
    document.body.classList.add('sem-rolar');
    requestAnimationFrame(function () { gaveta.classList.add('aberta'); });
    botaoMenu && botaoMenu.setAttribute('aria-expanded', 'true');
    var primeiro = $('.gaveta-painel button, .gaveta-painel a', gaveta);
    primeiro && primeiro.focus();
  }
  function fecharGaveta() {
    if (!gaveta || gaveta.hidden) return;
    gaveta.classList.remove('aberta');
    document.body.classList.remove('sem-rolar');
    botaoMenu && botaoMenu.setAttribute('aria-expanded', 'false');
    setTimeout(function () { gaveta.hidden = true; }, reduz ? 0 : 280);
    ultimoFoco && ultimoFoco.focus && ultimoFoco.focus();
  }
  botaoMenu && botaoMenu.addEventListener('click', abrirGaveta);
  $$('[data-fecha-gaveta]').forEach(function (el) { el.addEventListener('click', fecharGaveta); });
  document.addEventListener('keydown', function (e) {
    if (!gaveta || gaveta.hidden) return;
    if (e.key === 'Escape') { fecharGaveta(); return; }
    if (e.key === 'Tab') {
      var focaveis = $$('a[href], button:not([disabled])', gaveta.querySelector('.gaveta-painel'));
      if (!focaveis.length) return;
      var a = focaveis[0], z = focaveis[focaveis.length - 1];
      if (e.shiftKey && document.activeElement === a) { e.preventDefault(); z.focus(); }
      else if (!e.shiftKey && document.activeElement === z) { e.preventDefault(); a.focus(); }
    }
  });
  window.matchMedia && window.matchMedia('(min-width: 1081px)').addEventListener('change', function (m) { if (m.matches) fecharGaveta(); });

  /* ---------- favoritos (guardados neste navegador) ---------- */
  var CHAVE = 'oc_favoritos';
  function lerFav() {
    try { return JSON.parse(localStorage.getItem(CHAVE) || '[]').map(String); } catch (e) { return []; }
  }
  function gravarFav(lista) {
    try { localStorage.setItem(CHAVE, JSON.stringify(lista)); } catch (e) { /* navegador sem armazenamento */ }
  }
  function pintarFav() {
    var favs = lerFav();
    $$('[data-fav]').forEach(function (b) {
      var on = favs.indexOf(String(b.getAttribute('data-fav'))) !== -1;
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    document.dispatchEvent(new CustomEvent('oc:favoritos', { detail: favs }));
  }
  window.ocFavoritos = lerFav;
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-fav]');
    if (!b) return;
    e.preventDefault();
    var id = String(b.getAttribute('data-fav'));
    var favs = lerFav();
    var i = favs.indexOf(id);
    if (i === -1) { favs.push(id); toast('Salvo nos favoritos deste navegador.'); }
    else { favs.splice(i, 1); toast('Removido dos favoritos.'); }
    gravarFav(favs);
    b.classList.remove('pulsa'); void b.offsetWidth; b.classList.add('pulsa');
    pintarFav();
  });
  pintarFav();

  /* ---------- revelação ao rolar ---------- */
  var revelar = $$('.revela');
  if (revelar.length) {
    if (reduz || !('IntersectionObserver' in window)) {
      revelar.forEach(function (el) { el.classList.add('visto'); });
    } else {
      var io = new IntersectionObserver(function (es) {
        es.forEach(function (en) {
          if (en.isIntersecting) { en.target.classList.add('visto'); io.unobserve(en.target); }
        });
      }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
      revelar.forEach(function (el, i) {
        el.style.transitionDelay = ((i % 4) * 70) + 'ms';
        io.observe(el);
      });
    }
  }

  /* ---------- parallax (fotos que deslizam mais devagar que a página) ---------- */
  var camadas = $$('[data-parallax]');
  if (camadas.length && !reduz) {
    var visiveis = new Set();
    var pedido = null;
    var mover = function () {
      pedido = null;
      var h = window.innerHeight;
      visiveis.forEach(function (el) {
        var caixa = el.parentElement.getBoundingClientRect();
        var meio = caixa.top + caixa.height / 2 - h / 2;
        var forca = parseFloat(el.getAttribute('data-parallax')) || 0.1;
        el.style.transform = 'translate3d(0,' + (-meio * forca).toFixed(1) + 'px,0)';
      });
    };
    var agendar = function () { if (!pedido) pedido = requestAnimationFrame(mover); };
    var obs = new IntersectionObserver(function (es) {
      es.forEach(function (en) { if (en.isIntersecting) visiveis.add(en.target); else visiveis.delete(en.target); });
      agendar();
    }, { rootMargin: '20% 0px' });
    camadas.forEach(function (el) { obs.observe(el); });
    window.addEventListener('scroll', agendar, { passive: true });
    window.addEventListener('resize', agendar);
  }

  /* ---------- formulários enviados sem recarregar (data-ajax-form) ---------- */
  $$('form[data-ajax-form]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!window.fetch || !window.FormData) return;
      e.preventDefault();
      var btn = form.querySelector('[type=submit]');
      btn && btn.classList.add('carregando');
      var dados = new FormData(form);
      dados.append('ajax', '1');
      fetch(form.action, { method: 'POST', body: dados, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json().catch(function () { return { erro: 'Não foi possível concluir agora.' }; }); })
        .then(function (j) {
          if (j && j.ok) { toast(j.mensagem || 'Pronto!'); form.reset(); }
          else toast((j && j.erro) || 'Não foi possível concluir agora.', 'erro');
        })
        .catch(function () { toast('Sem conexão. Confira sua internet e tente de novo.', 'erro'); })
        .then(function () { btn && btn.classList.remove('carregando'); });
    });
  });

  /* ---------- confirmação antes de ações que não dá para desfazer ---------- */
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.hasAttribute && f.hasAttribute('data-confirma') && !window.confirm(f.getAttribute('data-confirma'))) e.preventDefault();
  }, true);

  document.addEventListener('click', function (e) {
    if (e.target.closest && e.target.closest('[data-imprimir]')) window.print();
  });

  /* ---------- mostrar / ocultar senha ---------- */
  $$('.senha').forEach(function (box) {
    var input = box.querySelector('input');
    var btn = box.querySelector('button');
    if (!input || !btn) return;
    btn.addEventListener('click', function () {
      var mostrar = input.type === 'password';
      input.type = mostrar ? 'text' : 'password';
      btn.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
      btn.setAttribute('aria-label', mostrar ? 'Ocultar senha' : 'Mostrar senha');
    });
  });
})();
