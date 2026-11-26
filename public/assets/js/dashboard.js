/* OLD CAR — gráfico de faturamento mensal (uma série, uma cor; dica ao passar o mouse). */
(function () {
  'use strict';
  var dados = document.getElementById('dados-mes');
  var tela = document.getElementById('graf-mes');
  if (!dados || !tela || !window.Chart) return;
  var d = JSON.parse(dados.textContent);
  var reduz = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var reais = function (v) { return 'R$ ' + Math.round(v).toLocaleString('pt-BR'); };
  Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
  Chart.defaults.color = '#5E6B77';
  new Chart(tela, {
    type: 'bar',
    data: { labels: d.rotulos, datasets: [{ label: 'Faturamento', data: d.valores, backgroundColor: '#2E7DA6', hoverBackgroundColor: '#101820', borderRadius: { topLeft: 4, topRight: 4 }, borderSkipped: 'bottom', maxBarThickness: 34 }] },
    options: {
      maintainAspectRatio: false,
      animation: reduz ? false : { duration: 700 },
      plugins: {
        legend: { display: false },
        tooltip: { backgroundColor: '#101820', padding: 10, displayColors: false, callbacks: { label: function (c) { return reais(c.parsed.y); } } }
      },
      scales: {
        x: { grid: { display: false }, border: { color: '#DDE3E8' } },
        y: { beginAtZero: true, border: { display: false }, grid: { color: '#EEF2F5' }, ticks: { maxTicksLimit: 6, callback: function (v) { return v >= 1e6 ? 'R$ ' + (v / 1e6).toLocaleString('pt-BR') + ' mi' : v >= 1e3 ? 'R$ ' + (v / 1e3).toLocaleString('pt-BR') + ' mil' : 'R$ ' + v; } } }
      }
    }
  });
})();
