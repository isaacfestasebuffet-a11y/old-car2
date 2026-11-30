/* OLD CAR — Central de Atendimento: conversa com o assistente que cita as fontes do site.
   Cada pergunta: "Procurando nas fontes do site" → as fontes entram uma a uma com a barra de leitura →
   a lista recolhe em bolinhas → a resposta aparece frase a frase, com o número da fonte em cada frase.
   Passar o mouse (ou o foco) num número destaca a fonte; clicar abre a página dela em outra aba. */
(function () {
  'use strict';
  var app = document.querySelector('[data-atendimento]');
  if (!app) return;

  var conversa = app.querySelector('[data-transcript]');
  var vazio = app.querySelector('[data-vazio]');
  var form = app.querySelector('[data-composer]');
  var campo = form.querySelector('textarea');
  var btnEnviar = form.querySelector('[data-send]');
  var btnParar = form.querySelector('[data-stop]');
  var btnNova = app.querySelector('[data-nova]');
  var anuncio = app.querySelector('[data-anuncio]');
  var movimento = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };
  var seq = 0;
  var atual = null; // pergunta em andamento: { t, pergunta, timers, controle, dados }

  var SVG = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
  var ICONE = {
    livro: '<svg ' + SVG + '><path d="M12 7v14"/><path d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z"/></svg>',
    seta: '<svg class="fontes-seta" width="14" height="14" ' + SVG + '><path d="m9 18 6-6-6-6"/></svg>',
    externo: '<svg class="fonte-ext" ' + SVG + '><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>'
  };

  function reduzido() { return movimento.matches; }
  function tom(i) { return String((i % 5) + 1); }
  function plural(n, um, varios) { return n + ' ' + (n === 1 ? um : varios); }
  function rolar() { conversa.scrollTop = conversa.scrollHeight; }

  function el(tag, classe, texto) {
    var n = document.createElement(tag);
    if (classe) n.className = classe;
    if (texto != null) n.textContent = texto;
    return n;
  }

  function atualizarBotoes() {
    var ocupado = !!atual;
    btnEnviar.hidden = ocupado;
    btnParar.hidden = !ocupado;
    btnEnviar.disabled = ocupado || !campo.value.trim();
    app.setAttribute('data-state', ocupado ? 'ocupado' : 'pronto');
  }

  function ajustarAltura() {
    campo.style.height = 'auto';
    campo.style.height = Math.min(campo.scrollHeight, 160) + 'px';
  }

  /* ---------- peças de uma troca (pergunta + resposta) ---------- */

  function novaTroca(pergunta) {
    vazio.hidden = true;
    btnNova.hidden = false;
    var troca = el('div', 'troca');
    var bolha = el('div', 'troca-pergunta');
    bolha.appendChild(el('p', null, pergunta));
    var resposta = el('div', 'troca-resposta');
    troca.appendChild(bolha);
    troca.appendChild(resposta);
    conversa.appendChild(troca);
    rolar();
    return { troca: troca, resposta: resposta, id: 'atend-' + (++seq) };
  }

  function cabecalhoFontes(t) {
    var botao = el('button', 'fontes-botao');
    botao.type = 'button';
    botao.setAttribute('aria-controls', t.id + '-fontes');
    botao.innerHTML = ICONE.livro;
    var rotulo = el('span', 'fontes-rotulo');
    var pontos = el('span', 'fontes-pontos');
    pontos.setAttribute('aria-hidden', 'true');
    botao.appendChild(rotulo);
    botao.appendChild(pontos);
    botao.insertAdjacentHTML('beforeend', ICONE.seta);
    var lista = el('ul', 'fontes-lista');
    lista.id = t.id + '-fontes';
    botao.addEventListener('click', function () {
      abrirFontes(t, botao.getAttribute('aria-expanded') !== 'true');
    });
    t.resposta.appendChild(botao);
    t.resposta.appendChild(lista);
    t.botao = botao; t.rotulo = rotulo; t.pontos = pontos; t.lista = lista;
    abrirFontes(t, true);
  }

  function abrirFontes(t, aberto) {
    t.botao.setAttribute('aria-expanded', aberto ? 'true' : 'false');
    t.lista.hidden = !aberto;
    t.pontos.hidden = aberto;
  }

  function linhaFonte(t, f, i, progresso) {
    var li = el('li', 'fonte-linha');
    li.id = t.id + '-' + f.id;
    li.setAttribute('data-source', f.id);
    li.setAttribute('data-tom', tom(i));
    var a = el('a', 'fonte');
    a.href = f.url;
    a.target = '_blank';
    a.rel = 'noopener';
    a.setAttribute('aria-label', 'Fonte ' + (i + 1) + ': ' + f.titulo + ' (abre em outra aba)');
    var n = el('span', 'fonte-n', String(i + 1));
    n.setAttribute('aria-hidden', 'true');
    var corpo = el('span', 'fonte-corpo');
    var meta = el('span', 'fonte-meta');
    var barra = el('span', 'fonte-barra');
    barra.setAttribute('aria-hidden', 'true');
    var cheio = el('b');
    var pct = el('span', 'fonte-pct');
    barra.appendChild(cheio);
    meta.appendChild(el('span', 'fonte-tipo', f.tipo));
    meta.appendChild(barra);
    meta.appendChild(pct);
    corpo.appendChild(el('span', 'fonte-titulo', f.titulo));
    corpo.appendChild(meta);
    a.appendChild(n);
    a.appendChild(corpo);
    a.insertAdjacentHTML('beforeend', ICONE.externo);
    li.appendChild(a);
    ligarDestaque(t, a, f.id);
    t.lista.appendChild(li);

    var ponto = el('span', 'fonte-ponto');
    ponto.setAttribute('data-dot', f.id);
    ponto.setAttribute('data-tom', tom(i));
    t.pontos.appendChild(ponto);

    li.progresso = function (p) {
      cheio.style.width = Math.round(p * 100) + '%';
      pct.textContent = p < 1 ? Math.round(p * 100) + '%' : 'lida';
    };
    li.progresso(progresso);
    return li;
  }

  function ligarDestaque(t, alvo, id) {
    var liga = function () { destacar(t, id); };
    var desliga = function () { destacar(t, null); };
    alvo.addEventListener('mouseenter', liga);
    alvo.addEventListener('mouseleave', desliga);
    alvo.addEventListener('focus', liga);
    alvo.addEventListener('blur', desliga);
  }

  function destacar(t, id) {
    var itens = t.troca.querySelectorAll('[data-source],[data-dot],[data-cite]');
    for (var i = 0; i < itens.length; i++) {
      var k = itens[i].getAttribute('data-source') || itens[i].getAttribute('data-dot') || itens[i].getAttribute('data-cite');
      itens[i].classList.toggle('ativo', id !== null && k === id);
    }
  }

  function indice(fontes, id) {
    for (var i = 0; i < fontes.length; i++) { if (fontes[i].id === id) return i; }
    return -1;
  }

  function numeroCitacao(t, fontes, id) {
    var i = indice(fontes, id);
    if (i < 0) return null;
    var f = fontes[i];
    var b = el('button', 'cita', String(i + 1));
    b.type = 'button';
    b.setAttribute('data-cite', id);
    b.setAttribute('data-tom', tom(i));
    b.setAttribute('aria-label', 'Fonte ' + (i + 1) + ': ' + f.titulo);
    b.setAttribute('aria-describedby', t.id + '-' + id);
    ligarDestaque(t, b, id);
    b.addEventListener('click', function () { window.open(f.url, '_blank', 'noopener'); });
    return b;
  }

  function caixaResposta(t) {
    var caixa = el('div', 'resposta');
    caixa.setAttribute('role', 'region');
    caixa.setAttribute('aria-label', 'Resposta');
    var p = el('p', 'resposta-texto');
    caixa.appendChild(p);
    t.resposta.appendChild(caixa);
    t.caixa = caixa;
    t.texto = p;
  }

  function adicionarFrase(t, dados, i) {
    var fr = dados.frases[i];
    if (i > 0) t.texto.appendChild(document.createTextNode(' '));
    t.texto.appendChild(document.createTextNode(fr.texto));
    (fr.fontes || []).forEach(function (id) {
      var c = numeroCitacao(t, dados.fontes || [], id);
      if (c) t.texto.appendChild(c);
    });
  }

  function notas(t, dados) {
    if (dados.aviso) t.caixa.appendChild(el('p', 'resposta-nota resposta-nota--aviso', dados.aviso));
    t.caixa.appendChild(el('p', 'resposta-nota', dados.modo === 'ia'
      ? 'Resposta gerada por IA a partir das páginas do site. Confira os detalhes no anúncio.'
      : 'Resposta automática a partir das páginas do site.'));
  }

  function textoCompleto(dados) {
    return dados.frases.map(function (f) { return f.texto; }).join(' ');
  }

  /* resposta inteira de uma vez (histórico, movimento reduzido e o botão parar) */
  function mostrarPronta(t, dados) {
    t.resposta.innerHTML = '';
    var fontes = dados.fontes || [];
    if (fontes.length) {
      cabecalhoFontes(t);
      t.rotulo.textContent = plural(fontes.length, 'fonte', 'fontes');
      fontes.forEach(function (f, i) { linhaFonte(t, f, i, 1); });
      abrirFontes(t, false);
    }
    caixaResposta(t);
    dados.frases.forEach(function (_, i) { adicionarFrase(t, dados, i); });
    notas(t, dados);
  }

  /* ---------- perguntar ---------- */

  function perguntar(pergunta) {
    pergunta = (pergunta || '').trim();
    if (atual || !pergunta) return;
    var t = novaTroca(pergunta);
    cabecalhoFontes(t);
    t.botao.disabled = true;
    t.botao.classList.add('lendo');
    t.rotulo.textContent = 'Procurando nas fontes do site';
    var estado = { t: t, pergunta: pergunta, timers: [], controle: null, dados: null };
    atual = estado;
    campo.value = '';
    ajustarAltura();
    atualizarBotoes();
    anuncio.textContent = 'Procurando a resposta.';

    var corpo = new FormData();
    corpo.append('_csrf', app.getAttribute('data-csrf'));
    corpo.append('ajax', '1');
    corpo.append('pergunta', pergunta);
    estado.controle = window.AbortController ? new AbortController() : null;

    fetch(app.getAttribute('data-url'), {
      method: 'POST',
      body: corpo,
      credentials: 'same-origin',
      headers: { Accept: 'application/json' },
      signal: estado.controle ? estado.controle.signal : undefined
    })
      .then(function (r) {
        return r.json().catch(function () {
          return { erro: 'O servidor respondeu de um jeito inesperado. Recarregue a página e tente de novo.' };
        });
      })
      .then(function (dados) {
        if (atual !== estado) return;
        estado.controle = null;
        if (!dados || dados.erro || !dados.frases) {
          falhar(estado, (dados && dados.erro) || 'Não consegui responder agora. Tente de novo.');
          return;
        }
        estado.dados = dados;
        animar(estado);
      })
      .catch(function (e) {
        if (atual !== estado || (e && e.name === 'AbortError')) return;
        falhar(estado, 'Sem conexão com o site. Confira a internet e tente de novo.');
      });
  }

  function falhar(estado, msg) {
    var t = estado.t;
    t.resposta.innerHTML = '';
    var p = el('p', 'resposta-erro', msg);
    p.setAttribute('role', 'alert');
    t.resposta.appendChild(p);
    if (!campo.value) { campo.value = estado.pergunta; ajustarAltura(); }
    terminar();
  }

  function terminar() {
    if (atual) atual.timers.forEach(clearTimeout);
    atual = null;
    atualizarBotoes();
    rolar();
  }

  function concluir(estado) {
    var t = estado.t;
    var fontes = estado.dados.fontes || [];
    anuncio.textContent = textoCompleto(estado.dados);
    terminar();
    if (fontes.length && !reduzido()) {
      setTimeout(function () { destacar(t, fontes[0].id); }, 300);
      setTimeout(function () { destacar(t, null); }, 1300);
    }
  }

  function animar(estado) {
    var t = estado.t;
    var dados = estado.dados;
    if (reduzido()) {
      mostrarPronta(t, dados);
      concluir(estado);
      return;
    }
    var depois = function (ms, fn) { estado.timers.push(setTimeout(fn, ms)); };
    var fontes = dados.fontes || [];
    var inicio;

    if (fontes.length) {
      t.rotulo.textContent = 'Lendo ' + plural(fontes.length, 'fonte', 'fontes');
      fontes.forEach(function (f, i) {
        depois(250 + i * 420, function () {
          var li = linhaFonte(t, f, i, 0.1);
          li.classList.add('entra');
          rolar();
          [0.45, 0.8, 1].forEach(function (p, passo) {
            depois(170 * (passo + 1), function () { li.progresso(p); });
          });
        });
      });
      inicio = 250 + fontes.length * 420 + 400;
    } else {
      // resposta de conhecimento geral, sem fontes do site: o cabeçalho sai
      inicio = 200;
    }

    depois(inicio, function () {
      if (fontes.length) {
        t.botao.classList.remove('lendo');
        t.botao.disabled = false;
        t.rotulo.textContent = plural(fontes.length, 'fonte', 'fontes');
        abrirFontes(t, false);
      } else {
        t.resposta.innerHTML = '';
      }
      caixaResposta(t);
      t.cursor = el('span', 'cursor');
      t.cursor.setAttribute('aria-hidden', 'true');
      t.texto.appendChild(t.cursor);
      rolar();
    });

    var passo = dados.frases.length > 5 ? 380 : 600;
    dados.frases.forEach(function (_, i) {
      depois(inicio + 150 + i * passo, function () {
        t.cursor.remove();
        adicionarFrase(t, dados, i);
        t.texto.appendChild(t.cursor);
        rolar();
      });
    });
    depois(inicio + 150 + dados.frases.length * passo + 100, function () {
      t.cursor.remove();
      notas(t, dados);
      concluir(estado);
    });
  }

  /* ---------- eventos ---------- */

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    perguntar(campo.value);
  });

  campo.addEventListener('keydown', function (ev) {
    if (ev.key === 'Enter' && !ev.shiftKey && !ev.isComposing) {
      ev.preventDefault();
      perguntar(campo.value);
    }
  });

  campo.addEventListener('input', function () {
    atualizarBotoes();
    ajustarAltura();
  });

  btnParar.addEventListener('click', function () {
    if (!atual) return;
    var estado = atual;
    if (!estado.dados) {
      // ainda esperando a resposta: cancela e devolve a pergunta para o campo
      if (estado.controle) estado.controle.abort();
      estado.t.troca.remove();
      campo.value = estado.pergunta;
      ajustarAltura();
      terminar();
      if (!conversa.querySelector('.troca')) { vazio.hidden = false; btnNova.hidden = true; }
      campo.focus();
    } else {
      // a resposta já chegou: mostra tudo de uma vez
      estado.timers.forEach(clearTimeout);
      mostrarPronta(estado.t, estado.dados);
      concluir(estado);
    }
  });

  app.querySelectorAll('[data-sugestao]').forEach(function (b) {
    b.addEventListener('click', function () { perguntar(b.textContent); });
  });

  btnNova.addEventListener('click', function () {
    if (atual) return;
    var corpo = new FormData();
    corpo.append('_csrf', app.getAttribute('data-csrf'));
    corpo.append('ajax', '1');
    var limpar = function () {
      conversa.querySelectorAll('.troca').forEach(function (n) { n.remove(); });
      vazio.hidden = false;
      btnNova.hidden = true;
      anuncio.textContent = 'Nova conversa iniciada.';
      campo.focus();
    };
    fetch(app.getAttribute('data-url-nova'), { method: 'POST', body: corpo, credentials: 'same-origin' }).then(limpar, limpar);
  });

  /* conversa anterior (ao recarregar a página) */
  var historico = [];
  try {
    historico = JSON.parse((document.getElementById('atend-historico') || {}).textContent || '[]') || [];
  } catch (e) {
    historico = [];
  }
  historico.forEach(function (item) {
    if (!item || !item.pergunta || !item.frases) return;
    mostrarPronta(novaTroca(item.pergunta), item);
  });
  rolar();
  atualizarBotoes();
})();
