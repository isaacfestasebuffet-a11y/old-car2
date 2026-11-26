/* OLD CAR - animação do carro ligada à rolagem (sequência de imagens em canvas), reaproveitada do site anterior.

   Uso: CarScroll.init(document.getElementById('cs'), { total: 96, path: n => 'frames/' + n + '.webp' })

   O que mudou nesta versão (a ideia original continua: sequência em <canvas>, suavização com
   requestAnimationFrame, carregamento progressivo, movimento reduzido):
   - a primeira imagem aparece na hora; o resto carrega por baixo, sem tela de carregamento por cima;
   - ordem de carregamento "do grosso para o fino" (quadros espaçados primeiro), então a animação
     já fica fluida mesmo antes de tudo chegar;
   - no celular o enquadramento acompanha o carro (foco) e só metade dos quadros é baixada;
   - marcadores de detalhe (.cs-pin) presos à imagem, para destacar faróis, rodas e pintura;
   - os textos têm estados "antes / ativo / depois", para entrar por baixo e sair por cima. */
(function () {
  'use strict';

  function clamp(v, a, b) { return v < a ? a : (v > b ? b : v); }
  function lerp(a, b, t) { return a + (b - a) * t; }

  function init(root, opt) {
    var canvas = root.querySelector('.cs-canvas');
    if (!canvas || !canvas.getContext) return;
    var ctx = canvas.getContext('2d');
    var palco = root.querySelector('.cs-stage');
    var steps = Array.prototype.slice.call(root.querySelectorAll('.cs-step'));
    var pinsBox = root.querySelector('.cs-pins');
    var pins = Array.prototype.slice.call(root.querySelectorAll('.cs-pin')).map(function (el) {
      var d = el.dataset;
      return {
        el: el,
        f1: +d.f1 - 1, x1: +d.x1, y1: +d.y1,
        f2: +d.f2 - 1, x2: +d.x2, y2: +d.y2
      };
    });
    var bar = root.querySelector('.cs-trilho span');
    var loader = root.querySelector('.cs-carga');
    var loaderBar = root.querySelector('.cs-carga b');
    var total = opt.total;
    var suavidade = opt.suavidade || 0.14;

    var mqMovel = window.matchMedia ? window.matchMedia('(max-width: 760px)') : { matches: false };
    var reduz = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var poucaBanda = !!(navigator.connection && navigator.connection.saveData);
    // no celular (ou economia de dados) baixa um quadro a cada dois
    var salto = (mqMovel.matches || poucaBanda) ? 2 : 1;

    var imgs = new Array(total);
    var queridos = 0, prontas = 0;
    var atual = 0, desenhado = -1, rodando = false, iniciouCarga = false, raf = null;
    var cssW = 0, cssH = 0, dpr = 1;
    var ultimo = { w: 0, h: 0, x: 0, y: 0 };

    function nome(n) { return opt.path(String(n).padStart(4, '0')); }

    // ponto da imagem (0..1) que fica no centro do quadro: no desktop o centro, no celular segue o carro
    function foco(p) {
      if (!mqMovel.matches) return [0.5, 0.5];
      var m = opt.focoMovel || [[0.42, 0.52], [0.30, 0.52]];
      return [lerp(m[0][0], m[1][0], p), lerp(m[0][1], m[1][1], p)];
    }

    function ajustar() {
      dpr = Math.min(window.devicePixelRatio || 1, 1.5);
      cssW = canvas.clientWidth; cssH = canvas.clientHeight;
      canvas.width = Math.round(cssW * dpr);
      canvas.height = Math.round(cssH * dpr);
      ctx.imageSmoothingQuality = 'high';
      desenhado = -1;
      desenhar(Math.round(atual), progressoAtual);
    }

    var progressoAtual = 0;

    function acharImagem(i) {
      // usa o quadro pedido ou o mais próximo já carregado
      for (var k = 0; k < total; k++) {
        var a = imgs[i - k], b = imgs[i + k];
        if (a && a.complete && a.naturalWidth) return a;
        if (b && b.complete && b.naturalWidth) return b;
      }
      return null;
    }

    function desenhar(i, p) {
      var img = acharImagem(i);
      if (!img || !cssW) return;
      var f = foco(p);
      var esc = Math.max(cssW / img.naturalWidth, cssH / img.naturalHeight);
      var w = img.naturalWidth * esc, h = img.naturalHeight * esc;
      var x = clamp(cssW / 2 - f[0] * w, cssW - w, 0);
      var y = clamp(cssH / 2 - f[1] * h, cssH - h, 0);
      ultimo.w = w; ultimo.h = h; ultimo.x = x; ultimo.y = y;
      ctx.drawImage(img, x * dpr, y * dpr, w * dpr, h * dpr);
    }

    // o palco fica preso logo abaixo do cabeçalho fixo: o progresso conta a partir dali
    function progresso() {
      var r = root.getBoundingClientRect();
      var topo = palco ? (parseFloat(getComputedStyle(palco).top) || 0) : 0;
      var tot = root.offsetHeight - (palco ? palco.offsetHeight : window.innerHeight);
      var p = tot > 0 ? (topo - r.top) / tot : 0;
      return clamp(p, 0, 1);
    }

    function textos(p) {
      // cada texto aparece dentro da sua faixa de progresso (data-de / data-ate)
      steps.forEach(function (s) {
        var de = parseFloat(s.getAttribute('data-de')), ate = parseFloat(s.getAttribute('data-ate'));
        var ativo = p >= de && p <= ate;
        s.classList.toggle('on', ativo);
        s.classList.toggle('past', p > ate);
      });
      if (bar) bar.style.height = (p * 100).toFixed(1) + '%';
      root.classList.toggle('cs-moved', p > 0.015);
    }

    function marcadores(p) {
      if (!pinsBox || !pins.length) return;
      var de = parseFloat(pinsBox.getAttribute('data-de')), ate = parseFloat(pinsBox.getAttribute('data-ate'));
      var ativo = p >= de && p <= ate && !mqMovel.matches;
      pinsBox.classList.toggle('on', ativo);
      if (!ativo) return;
      pins.forEach(function (m) {
        var t = clamp((atual - m.f1) / (m.f2 - m.f1), 0, 1);
        var px = ultimo.x + lerp(m.x1, m.x2, t) * ultimo.w;
        var py = ultimo.y + lerp(m.y1, m.y2, t) * ultimo.h;
        m.el.style.transform = 'translate3d(' + px.toFixed(1) + 'px,' + py.toFixed(1) + 'px,0)';
      });
    }

    function loop() {
      var p = progresso();
      progressoAtual = p;
      var alvo = p * (total - 1);
      atual += (alvo - atual) * suavidade;
      if (Math.abs(alvo - atual) < 0.01) atual = alvo;
      var i = Math.round(atual);
      if (i !== desenhado || mqMovel.matches) { desenhar(i, p); desenhado = i; }
      textos(p);
      marcadores(p);
      raf = rodando ? requestAnimationFrame(loop) : null;
    }

    function ligar() { rodando = true; if (raf === null) loop(); }

    function carregar(i, fim) {
      var img = new Image();
      img.decoding = 'async';
      img.onload = img.onerror = function () {
        prontas++;
        if (loaderBar) loaderBar.style.width = (prontas / queridos * 100) + '%';
        if (i === 0 || i === total - 1) { desenhado = -1; desenhar(Math.round(atual), progressoAtual); }
        if (prontas === queridos && loader) loader.classList.add('fim');
        fim && fim();
      };
      img.src = nome(i + 1);
      imgs[i] = img;
    }

    // ordem de carga: primeiro e último quadro, depois passadas cada vez mais finas
    function ordemDeCarga() {
      var ordem = [], visto = {};
      function add(i) {
        if (i < 0 || i >= total || visto[i]) return;
        if (i % salto !== 0 && i !== total - 1) return;
        visto[i] = true; ordem.push(i);
      }
      add(0); add(total - 1);
      [16, 8, 4, 2, 1].forEach(function (s) { for (var i = 0; i < total; i += s) add(i); });
      return ordem;
    }

    function iniciarCarga() {
      if (iniciouCarga) return; iniciouCarga = true;
      var ordem = ordemDeCarga();
      queridos = ordem.length;
      var prox = 1, ativos = 0, limite = 6;
      function pump() {
        while (ativos < limite && prox < ordem.length) {
          ativos++;
          carregar(ordem[prox++], function () { ativos--; pump(); });
        }
      }
      // o primeiro quadro vai sozinho, para aparecer o quanto antes
      carregar(ordem[0], function () { pump(); });
    }

    // Movimento reduzido (ou tela baixa): uma foto fixa de fundo, sem ligar à rolagem
    if (reduz || window.innerHeight < 480) {
      root.classList.add('cs-static');
      if (palco) palco.style.backgroundImage = 'url("' + nome(opt.quadroFixo || 30) + '")';
      steps.forEach(function (s, i) { if (i === 0) s.classList.add('on'); });
      if (loader) loader.classList.add('fim');
      return;
    }

    ajustar();
    window.addEventListener('resize', ajustar);

    // só continua a animar e a baixar quando a seção está perto da tela
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (es) {
        es.forEach(function (e) {
          if (e.isIntersecting) { iniciarCarga(); ligar(); }
          else { rodando = false; }
        });
      }, { rootMargin: '120% 0px 120% 0px' });
      io.observe(root);
    } else { iniciarCarga(); ligar(); }
  }

  window.CarScroll = { init: init };

  // inicia sozinho na abertura da home
  var alvo = document.getElementById('cs');
  if (alvo) {
    init(alvo, {
      total: 48,
      path: function (n) { return 'public/assets/anim/car-scroll/frame_' + n + '.webp'; },
      focoMovel: [[0.42, 0.55], [0.32, 0.56]]
    });
  }
})();
