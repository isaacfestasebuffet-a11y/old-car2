/* OLD CAR — caixa de entrada: filtrar conversas e inserir respostas rápidas. */
(function () {
  'use strict';
  var filtro = document.getElementById('inbox-filtro');
  var itens = Array.prototype.slice.call(document.querySelectorAll('.inbox-itens li'));
  var nada = document.querySelector('.inbox-nada');
  if (filtro) {
    filtro.addEventListener('input', function () {
      var t = filtro.value.trim().toLowerCase();
      var vis = 0;
      itens.forEach(function (li) { var ok = !t || li.getAttribute('data-busca').indexOf(t) !== -1; li.hidden = !ok; if (ok) vis++; });
      if (nada) nada.hidden = vis > 0;
    });
  }
  var campo = document.getElementById('chat-texto');
  Array.prototype.forEach.call(document.querySelectorAll('[data-resposta]'), function (b) {
    b.addEventListener('click', function () {
      if (!campo) return;
      campo.value = b.getAttribute('data-resposta');
      campo.dispatchEvent(new Event('input'));
      campo.focus();
    });
  });
})();
