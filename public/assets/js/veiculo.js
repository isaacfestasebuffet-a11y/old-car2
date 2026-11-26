/* OLD CAR — página do veículo: galeria (setas, miniaturas, arrastar, tela cheia), simulador,
   copiar link e "Tenho interesse" sem recarregar (libera o bate-papo na hora). */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var toast = function (m, t) { window.ocToast ? window.ocToast(m, t) : alert(m); };

  /* ---------- galeria ---------- */
  var gal = $('[data-galeria]');
  if (gal) {
    var slides = $$('.gal-slide', gal);
    var minis = $$('.gal-mini', gal);
    var cont = $('.gal-cont', gal);
    var credito = $('.gal-credito', gal);
    var creditos = [];
    try { creditos = JSON.parse(credito.getAttribute('data-creditos') || '[]'); } catch (e) { creditos = []; }
    var atual = 0;
    var ir = function (i) {
      var n = slides.length;
      atual = (i + n) % n;
      slides.forEach(function (s, k) {
        s.classList.toggle('ativo', k === atual);
        if (k === atual) s.removeAttribute('aria-hidden'); else s.setAttribute('aria-hidden', 'true');
        var img = s.querySelector('img');
        if (k === atual && img.loading === 'lazy') img.loading = 'eager';
      });
      minis.forEach(function (m, k) { if (k === atual) m.setAttribute('aria-current', 'true'); else m.removeAttribute('aria-current'); });
      if (cont) cont.textContent = (atual + 1) + ' / ' + n;
      var c = creditos[atual];
      if (credito && c) {
        var alvo = credito.querySelector('a, span');
        if (alvo && c.t) {
          if (alvo.tagName === 'A') { alvo.textContent = c.t; alvo.href = c.u || '#'; }
          else alvo.textContent = c.t;
        }
      }
    };
    var ant = $('.gal-ant', gal), prox = $('.gal-prox', gal);
    ant && ant.addEventListener('click', function () { ir(atual - 1); });
    prox && prox.addEventListener('click', function () { ir(atual + 1); });
    minis.forEach(function (m) { m.addEventListener('click', function () { ir(+m.getAttribute('data-ir')); }); });

    // arrastar com o dedo
    var palco = $('.gal-palco', gal), x0 = null;
    palco.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    palco.addEventListener('touchend', function (e) {
      if (x0 === null) return;
      var dx = e.changedTouches[0].clientX - x0;
      if (Math.abs(dx) > 40 && slides.length > 1) ir(atual + (dx < 0 ? 1 : -1));
      x0 = null;
    });

    // tela cheia
    var lb = $('.lightbox');
    var lbImg = lb && $('.lb-img', lb);
    var lbLeg = lb && $('.lb-legenda', lb);
    var antesDoLb = null;
    var pintarLb = function () {
      var img = slides[atual].querySelector('img');
      lbImg.src = img.getAttribute('data-grande') || img.src;
      lbImg.alt = img.alt;
      lbLeg.textContent = 'Foto ' + (atual + 1) + ' de ' + slides.length + (creditos[atual] && creditos[atual].t ? '. ' + creditos[atual].t : '');
    };
    var abrirLb = function () {
      if (!lb) return;
      antesDoLb = document.activeElement;
      lb.hidden = false;
      document.body.classList.add('sem-rolar');
      pintarLb();
      $('.lb-fechar', lb).focus();
    };
    var fecharLb = function () {
      if (!lb || lb.hidden) return;
      lb.hidden = true;
      document.body.classList.remove('sem-rolar');
      antesDoLb && antesDoLb.focus();
    };
    $('.gal-ampliar', gal) && $('.gal-ampliar', gal).addEventListener('click', abrirLb);
    slides.forEach(function (s) { s.addEventListener('click', abrirLb); s.style.cursor = 'zoom-in'; });
    if (lb) {
      $('.lb-fechar', lb).addEventListener('click', fecharLb);
      $('.lb-ant', lb).addEventListener('click', function () { ir(atual - 1); pintarLb(); });
      $('.lb-prox', lb).addEventListener('click', function () { ir(atual + 1); pintarLb(); });
      lb.addEventListener('click', function (e) { if (e.target === lb) fecharLb(); });
    }
    document.addEventListener('keydown', function (e) {
      if (lb && !lb.hidden) {
        if (e.key === 'Escape') fecharLb();
        else if (e.key === 'ArrowRight') { ir(atual + 1); pintarLb(); }
        else if (e.key === 'ArrowLeft') { ir(atual - 1); pintarLb(); }
        else if (e.key === 'Tab') {
          var f = $$('button', lb), a = f[0], z = f[f.length - 1];
          if (e.shiftKey && document.activeElement === a) { e.preventDefault(); z.focus(); }
          else if (!e.shiftKey && document.activeElement === z) { e.preventDefault(); a.focus(); }
        }
      } else if (gal.contains(document.activeElement) && (e.key === 'ArrowRight' || e.key === 'ArrowLeft')) {
        ir(atual + (e.key === 'ArrowRight' ? 1 : -1));
      }
    });
  }

  /* ---------- simulador (tabela Price) ---------- */
  var sim = $('.simulador');
  if (sim) {
    var preco = parseFloat(sim.getAttribute('data-preco')) || 0;
    var entrada = $('#sim-entrada'), faixa = $('[data-sim-faixa]'), prazo = $('#sim-prazo'), taxa = $('#sim-taxa');
    var saida = $('[data-sim-parcela]'), totalEl = $('[data-sim-total]');
    var reais = function (v) { return 'R$ ' + Math.round(v).toLocaleString('pt-BR'); };
    var numero = function (s) { return parseFloat(String(s).replace(/\./g, '').replace(',', '.')) || 0; };
    var calcular = function () {
      var e = Math.min(numero(entrada.value), preco);
      var n = parseInt(prazo.value, 10) || 36;
      var i = numero(taxa.value) / 100;
      var financiado = Math.max(preco - e, 0);
      if (financiado <= 0) { saida.textContent = 'À vista'; totalEl.textContent = 'A entrada cobre o valor do carro.'; return; }
      var parcela = i > 0 ? financiado * i / (1 - Math.pow(1 + i, -n)) : financiado / n;
      saida.textContent = n + 'x de ' + reais(parcela);
      totalEl.textContent = 'Valor financiado: ' + reais(financiado) + '. Total pago com a entrada: ' + reais(parcela * n + e) + '.';
    };
    entrada.addEventListener('input', function () {
      var d = entrada.value.replace(/\D/g, '').replace(/^0+/, '').slice(0, 9);
      entrada.value = d.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
      faixa.value = Math.min(numero(entrada.value), preco);
      calcular();
    });
    faixa.addEventListener('input', function () {
      entrada.value = Math.round(+faixa.value).toLocaleString('pt-BR');
      calcular();
    });
    prazo.addEventListener('change', calcular);
    taxa.addEventListener('input', function () { taxa.value = taxa.value.replace(/[^\d,]/g, '').slice(0, 5); calcular(); });
    calcular();
  }

  /* ---------- copiar link ---------- */
  $$('[data-copiar]').forEach(function (b) {
    b.addEventListener('click', function () {
      var url = new URL(b.getAttribute('data-copiar'), location.href).href;
      var ok = function () { toast('Link copiado. Agora é só colar onde quiser.'); };
      if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(url).then(ok, function () { prompt('Copie o link:', url); });
      else prompt('Copie o link:', url);
    });
  });

  /* ---------- "Tenho interesse" sem recarregar ---------- */
  var form = $('form[data-interesse]');
  var chat = $('[data-chat]');
  if (form && window.fetch) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = form.querySelector('button[type=submit]');
      btn.classList.add('carregando');
      var dados = new FormData(form);
      dados.append('ajax', '1');
      fetch(form.action, { method: 'POST', body: dados, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json().then(function (j) { return { status: r.status, j: j }; }, function () { return { status: r.status, j: {} }; }); })
        .then(function (res) {
          if (res.j.login && res.j.url) { location.href = res.j.url; return; }
          if (!res.j.ok) { toast(res.j.erro || 'Não foi possível registrar seu interesse.', 'erro'); btn.classList.remove('carregando'); return; }
          var acao = form.closest('[data-acao]');
          acao.innerHTML = '<button type="button" class="btn btn-escuro btn-lg btn-bloco" data-chat-abrir>' +
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v8a2.5 2.5 0 0 1-2.5 2.5H10l-4.5 3.5V17A2.5 2.5 0 0 1 4 14.5z"/><path d="M8.5 9.5h7M8.5 12.5h4"/></svg>' +
            'Conversar com o vendedor</button><p class="vei-nota">Interesse registrado. Mande sua primeira pergunta para o vendedor.</p>';
          acao.classList.add('trocou');
          toast(res.j.mensagem);
          if (window.ocChat && chat) window.ocChat.ativar(res.j.id, true);
          var novo = acao.querySelector('[data-chat-abrir]');
          novo && novo.focus();
        })
        .catch(function () { toast('Sem conexão. Confira sua internet e tente de novo.', 'erro'); btn.classList.remove('carregando'); });
    });
  }
})();
