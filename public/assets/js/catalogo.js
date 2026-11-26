/* OLD CAR — busca: gaveta de filtros no celular, ordenação automática, preço com pontos e "só favoritos". */
(function () {
  'use strict';
  var form = document.getElementById('filtros');
  var painel = document.getElementById('filtros-painel');
  var fundo = document.querySelector('.filtros-fundo');
  var abrir = document.querySelector('.filtros-abrir');
  var celular = window.matchMedia('(max-width: 960px)');

  /* gaveta de filtros */
  function abrirFiltros() {
    painel.classList.add('aberto');
    fundo.hidden = false;
    abrir.setAttribute('aria-expanded', 'true');
    document.body.classList.add('sem-rolar');
    painel.setAttribute('role', 'dialog');
    painel.setAttribute('aria-modal', 'true');
    var primeiro = painel.querySelector('input, select, button');
    primeiro && primeiro.focus();
  }
  function fecharFiltros() {
    if (!painel.classList.contains('aberto')) return;
    painel.classList.remove('aberto');
    fundo.hidden = true;
    abrir.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('sem-rolar');
    painel.removeAttribute('role');
    painel.removeAttribute('aria-modal');
    abrir.focus();
  }
  if (abrir && painel) {
    abrir.addEventListener('click', abrirFiltros);
    Array.prototype.forEach.call(document.querySelectorAll('[data-fecha-filtros]'), function (b) { b.addEventListener('click', fecharFiltros); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fecharFiltros(); });
    celular.addEventListener('change', function (m) { if (!m.matches) fecharFiltros(); });
  }

  /* no computador, escolher uma opção já aplica o filtro; no celular espera o botão "Ver resultados" */
  if (form) {
    form.addEventListener('change', function (e) {
      var alvo = e.target;
      if (celular.matches && !alvo.hasAttribute('data-auto-envio')) return;
      if (alvo.matches('select, input[type=radio], input[type=checkbox]')) form.requestSubmit ? form.requestSubmit() : form.submit();
    });
    document.querySelectorAll('[data-auto-envio]').forEach(function (s) {
      s.addEventListener('change', function () { form.requestSubmit ? form.requestSubmit() : form.submit(); });
    });
  }

  /* preço digitado com separador de milhar */
  document.querySelectorAll('[data-moeda]').forEach(function (inp) {
    inp.addEventListener('input', function () {
      var d = inp.value.replace(/\D/g, '').replace(/^0+/, '').slice(0, 9);
      inp.value = d.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    });
  });

  /* mostrar só os favoritos guardados neste navegador */
  var botaoFav = document.querySelector('.so-favoritos');
  var vazioFav = document.querySelector('.vazio-fav');
  var cards = Array.prototype.slice.call(document.querySelectorAll('.grade-res .carta'));
  var total = document.querySelector('.res-total');
  var totalOriginal = total ? total.innerHTML : '';
  function aplicarFav() {
    var ligado = botaoFav && botaoFav.getAttribute('aria-pressed') === 'true';
    var favs = window.ocFavoritos ? window.ocFavoritos() : [];
    var visiveis = 0;
    cards.forEach(function (c) {
      var mostra = !ligado || favs.indexOf(String(c.getAttribute('data-id'))) !== -1;
      c.classList.toggle('fora-fav', !mostra);
      if (mostra) visiveis++;
    });
    if (vazioFav) vazioFav.hidden = !(ligado && visiveis === 0);
    if (total) {
      total.innerHTML = ligado ? '<span class="num">' + visiveis + '</span> ' + (visiveis === 1 ? 'favorito' : 'favoritos') : totalOriginal;
    }
  }
  if (botaoFav) {
    botaoFav.addEventListener('click', function () {
      botaoFav.setAttribute('aria-pressed', botaoFav.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
      aplicarFav();
    });
    document.addEventListener('oc:favoritos', aplicarFav);
  }
})();
