/* OLD CAR — página inicial: abas da vitrine e vídeo de fundo. */
(function () {
  'use strict';
  var reduz = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- abas (padrão WAI-ARIA, setas do teclado e indicador animado) ---------- */
  var lista = document.querySelector('.abas[role=tablist]');
  if (lista) {
    var abas = Array.prototype.slice.call(lista.querySelectorAll('[role=tab]'));
    var indicador = lista.querySelector('.abas-indicador');
    var moverIndicador = function (aba) {
      if (!indicador || !aba) return;
      indicador.style.width = aba.offsetWidth + 'px';
      indicador.style.transform = 'translateX(' + aba.offsetLeft + 'px)';
    };
    var ativar = function (aba, focar) {
      abas.forEach(function (a) {
        var on = a === aba;
        a.setAttribute('aria-selected', on ? 'true' : 'false');
        a.tabIndex = on ? 0 : -1;
        var painel = document.getElementById(a.getAttribute('aria-controls'));
        if (painel) painel.hidden = !on;
      });
      moverIndicador(aba);
      if (focar) aba.focus();
      aba.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: reduz ? 'auto' : 'smooth' });
    };
    abas.forEach(function (a, i) {
      a.addEventListener('click', function () { ativar(a, false); });
      a.addEventListener('keydown', function (e) {
        var alvo = null;
        if (e.key === 'ArrowRight') alvo = abas[(i + 1) % abas.length];
        else if (e.key === 'ArrowLeft') alvo = abas[(i - 1 + abas.length) % abas.length];
        else if (e.key === 'Home') alvo = abas[0];
        else if (e.key === 'End') alvo = abas[abas.length - 1];
        if (alvo) { e.preventDefault(); ativar(alvo, true); }
      });
    });
    var atual = function () { return lista.querySelector('[aria-selected=true]'); };
    moverIndicador(atual());
    window.addEventListener('resize', function () { moverIndicador(atual()); });
    document.fonts && document.fonts.ready.then(function () { moverIndicador(atual()); });
  }

  /* ---------- vídeo: só carrega perto da tela; não toca sozinho com "reduzir movimento" ---------- */
  var video = document.querySelector('.filme-video');
  var botao = document.querySelector('[data-filme-toggle]');
  if (video) {
    var pausadoPeloUsuario = reduz;
    var carregado = false;
    var rotulo = function () {
      if (!botao) return;
      var tocando = !video.paused;
      botao.setAttribute('aria-pressed', tocando ? 'false' : 'true');
      botao.querySelector('span').textContent = tocando ? 'Pausar vídeo' : 'Tocar vídeo';
      botao.querySelector('svg').innerHTML = tocando ? '<path d="M8 5v14M16 5v14"/>' : '<path d="M8 5.5v13l11-6.5z"/>';
    };
    var carregar = function () {
      if (carregado) return;
      carregado = true;
      video.src = video.getAttribute('data-src');
    };
    var tocar = function () {
      carregar();
      var p = video.play();
      if (p && p.catch) p.catch(function () { rotulo(); });
    };
    video.addEventListener('play', rotulo);
    video.addEventListener('pause', rotulo);
    if (botao) {
      botao.addEventListener('click', function () {
        if (video.paused) { pausadoPeloUsuario = false; tocar(); }
        else { pausadoPeloUsuario = true; video.pause(); }
      });
    }
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (es) {
        es.forEach(function (en) {
          if (en.isIntersecting && !pausadoPeloUsuario) tocar();
          else if (!en.isIntersecting && !video.paused) video.pause();
        });
      }, { rootMargin: '10% 0px' }).observe(video);
    }
    rotulo();
  }
})();
