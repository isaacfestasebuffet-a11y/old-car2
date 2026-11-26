/* OLD CAR — cadastro de veículo: prévia das fotos (link ou arquivo), limpar posição e preço com pontos. */
(function () {
  'use strict';
  var vazio = 'public/assets/img/placeholder-carro.svg';
  Array.prototype.forEach.call(document.querySelectorAll('[data-slot]'), function (slot) {
    var prev = slot.querySelector('[data-prev]');
    var url = slot.querySelector('[data-url]');
    var arq = slot.querySelector('[data-arquivo]');
    var limpar = slot.querySelector('[data-limpar]');
    url.addEventListener('change', function () {
      var v = url.value.trim();
      prev.src = /^https:\/\//i.test(v) || /^uploads\//.test(v) ? v : vazio;
    });
    prev.addEventListener('error', function () { if (prev.getAttribute('src') !== vazio) prev.src = vazio; });
    arq.addEventListener('change', function () {
      var f = arq.files && arq.files[0];
      if (!f) return;
      if (f.size > 4 * 1024 * 1024) { window.ocToast && window.ocToast('Arquivo maior que 4 MB. Escolha uma imagem menor.', 'erro'); arq.value = ''; return; }
      prev.src = URL.createObjectURL(f);
    });
    limpar.addEventListener('click', function () {
      Array.prototype.forEach.call(slot.querySelectorAll('input'), function (i) { i.value = ''; });
      prev.src = vazio;
    });
  });
  Array.prototype.forEach.call(document.querySelectorAll('[data-moeda]'), function (inp) {
    inp.addEventListener('input', function () {
      var d = inp.value.replace(/\D/g, '').replace(/^0+/, '').slice(0, 10);
      inp.value = d.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    });
  });
})();
