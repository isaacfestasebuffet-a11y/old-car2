# OLD CAR — Design System “Gulf Garage”

Fonte da verdade visual do site e do painel. Implementado em `public/assets/css/oc-core.css`;
cada tela nova começa por esse arquivo e usa só tokens (`var(--…)`).

## Ideia
Pátio de clássicos visto de perto: corpo branco e limpo para as fotos dos carros respirarem, asfalto escuro
nas faixas de topo, rodapé, destaque e painel, e o par azul-claro + laranja das pinturas de corrida dos anos 60/70
usado com parcimônia: azul para detalhes e informação, laranja só para a ação principal.
O elemento memorável é a abertura com o carro que se aproxima conforme a página rola.

## Cores
| Papel | Token | Valor |
|---|---|---|
| Asfalto (fundos escuros, texto) | `--asfalto` | `#101820` |
| Azul Gulf (detalhe sobre escuro) | `--gulf` | `#9FD0E8` |
| Azul forte (links, ícones sobre branco) | `--gulf-forte` | `#2E7DA6` |
| Laranja (só ação principal, texto escuro por cima) | `--laranja` | `#EF6C1A` |
| Branco / névoa / linha | `--branco` `--nevoa` `--linha` | `#FFFFFF` `#F1F4F6` `#DDE3E8` |
| Texto secundário / apoio | `--texto-2` `--texto-3` | `#45525E` `#5E6B77` |
| Estados | `--ok` `--alerta` `--erro` `--info` | `#1D7A4C` `#8F5600` `#B8261E` `#2E7DA6` |

Botão laranja usa texto asfalto (contraste ≥ 6:1). Estados sempre com texto + ponto (nunca só cor).

## Tipografia
Uma família só: **Archivo** variável (peso 100–900, largura 62–125%).
- Títulos: peso 800–900, largura 118–125% (letreiro de concessionária antiga).
- Texto: 16 px, entrelinha 1,6, largura normal. Campos com 16 px (sem zoom no iOS).
- Preços e números: `font-variant-numeric: tabular-nums`.

## Forma, espaço e movimento
- Espaços na escala de 4 px (`--s-1` … `--s-10`); raios 4 · 8 · 14 · 22 px e pílula.
- Faixa da marca (`.faixa`): duas listras finas azul + laranja, usada no topo das seções e do destaque.
- Movimento: 160 / 280 / 520 ms, só `transform` e `opacity`; parallax e revelação desligam com
  “reduzir movimento”; a abertura vira imagem fixa nesse caso (e sem JavaScript).

## Componentes
Botões (`.btn-acao`, `.btn-escuro`, `.btn-contorno`, `.btn-claro`, `.btn-fantasma`, `.btn-perigo`), campos com rótulo
sempre visível, `.tag` (ok · warn · off · info · erro), `.aviso`, `.toast`, `.vazio`, card de veículo (`.carta`),
abas com indicador, gaveta do celular, janela de bate-papo (`.chat`), e no painel `.cartao`, `.kpi`, `.tabela`.

## Antes de entregar uma tela
- [ ] Só tokens; nenhuma cor solta.
- [ ] 375 · 768 · 1024 · 1440 px sem rolagem horizontal.
- [ ] Todo campo com rótulo; botões só com ícone têm `aria-label`; foco visível.
- [ ] Estados vazio, erro e carregando; alvos de toque ≥ 44 px.
- [ ] Funciona com “reduzir movimento”.
