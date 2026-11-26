/* OLD CAR — ajudas gerais do painel: salvar status ao trocar a opção e preencher o valor da venda. */
(function () {
  'use strict';
  Array.prototype.forEach.call(document.querySelectorAll('form[data-auto-envio-form]'), function (f) {
    var b = f.querySelector('.sem-js');
    if (b) b.hidden = true;
    var s = f.querySelector('select');
    s && s.addEventListener('change', function () { f.requestSubmit ? f.requestSubmit() : f.submit(); });
  });
  Array.prototype.forEach.call(document.querySelectorAll('select[data-preco-destino]'), function (s) {
    var alvo = document.getElementById(s.getAttribute('data-preco-destino'));
    var preencher = function () {
      var o = s.options[s.selectedIndex];
      var p = o && o.getAttribute('data-preco');
      if (alvo && p && !alvo.dataset.mexeu) alvo.value = Number(p).toLocaleString('pt-BR');
    };
    alvo && alvo.addEventListener('input', function () { alvo.dataset.mexeu = '1'; });
    s.addEventListener('change', preencher);
    preencher();
  });
})();
