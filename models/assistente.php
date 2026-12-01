<?php
require_once __DIR__ . '/produto.php';
require_once __DIR__ . '/categoria.php';
require_once __DIR__ . '/../config/env.php';

/* Central de Atendimento: o bot responde com base nas informações do próprio site (as "fontes").
   - Com ANTHROPIC_API_KEY no .env, quem responde é a IA do Claude: ela usa as fontes para falar da loja
     e o conhecimento geral para qualquer outra dúvida.
   - Sem a chave (ou se a IA falhar), o bot procura a resposta nas fontes por palavras-chave.
   A resposta sai em frases, cada uma com os ids das fontes que ela usa, para a página mostrar as citações. */
class Assistente
{
    private const API_URL = 'https://api.anthropic.com/v1/messages';
    private const API_VERSAO = '2026-10-21';
    private const MODELO_PADRAO = 'claude-opus-5-5';
    private const MAX_PERGUNTAS_CONVERSA = 12;

    private array $fontes = [];

    public function iaConfigurada(): bool
    {
        return app_env('ANTHROPIC_API_KEY') !== '';
    }

    /* ---------- fontes ---------- */

    /** Tudo o que o bot pode citar: id => [titulo, tipo, url, texto, palavras] (anúncios também têm 'carro') */
    public function fontes(): array
    {
        if ($this->fontes) {
            return $this->fontes;
        }
        $f = [];
        $f['como-comprar'] = [
            'titulo' => 'Como comprar um carro na OLD CAR',
            'tipo' => 'Como funciona',
            'url' => 'index.php#como-funciona',
            'texto' => 'A compra tem quatro passos. Primeiro, encontre o carro no catálogo, filtrando por categoria, marca, ano, preço, câmbio e cor. '
                . 'Depois, na página do carro, clique em “Tenho interesse”: é preciso entrar na sua conta (criar uma leva um minuto) e o vendedor recebe o aviso na hora. '
                . 'O bate-papo abre na própria página do carro, onde você pergunta sobre documentação, pede mais detalhes e combina a visita. '
                . 'Por fim, acompanhe cada conversa e o andamento da negociação em “Meus interesses”. Não há formulário longo nem ligação de telemarketing.',
            'palavras' => 'comprar compra comprando tenho interesse passo passos negociar negociacao negocio fechar reservar',
        ];
        $f['financiamento'] = [
            'titulo' => 'Simulador de parcelas',
            'tipo' => 'Página do veículo',
            'url' => rota('catalogo'),
            'texto' => 'Cada página de veículo tem o simulador “Simule as parcelas”. A taxa de juros é fixa em 1,49% ao mês, e o cliente não altera. '
                . 'Você escolhe a entrada (a página já sugere 30% do preço) e o prazo de 12, 24, 36, 48 ou 60 meses. '
                . 'O cálculo usa a tabela Price e mostra a parcela estimada, o valor financiado e o total pago com a entrada; se a entrada cobrir o preço, aparece “À vista”. '
                . 'É uma estimativa: os detalhes do pagamento você combina com o vendedor pelo chat do anúncio.',
            'palavras' => 'financiamento financiar financiado parcela parcelas parcelar juros taxa entrada prazo simulador simular simulacao pagamento pagar prestacao mensal meses vista price',
        ];
        $f['conta'] = [
            'titulo' => 'Criar conta e entrar',
            'tipo' => 'Sua conta',
            'url' => rota('usuario', 'create'),
            'texto' => 'Para demonstrar interesse e conversar com o vendedor é preciso ter uma conta. '
                . 'A conta é criada com a sua conta Google, em “Criar conta com o Google”: assim todo cliente tem um e-mail que existe de verdade e não precisa criar outra senha. '
                . 'Para voltar depois, é só clicar em “Entrar”, no topo do site, e escolher “Entrar com o Google”.',
            'palavras' => 'conta cadastro cadastrar criar registrar registro login logar entrar senha email google acessar acesso usuario',
        ];
        $f['meus-interesses'] = [
            'titulo' => 'Meus interesses e o chat com o vendedor',
            'tipo' => 'Sua conta',
            'url' => rota('catalogo', 'meus_interesses'),
            'texto' => 'Em “Meus interesses” ficam os carros em que você clicou em “Tenho interesse”, cada um com o bate-papo do vendedor e o andamento: novo interesse, em negociação, vendido ou cancelado. '
                . 'As respostas do vendedor aparecem ali e na página do veículo, e o topo do site mostra quantas mensagens novas chegaram. '
                . 'Você pode cancelar um interesse quando quiser.',
            'palavras' => 'interesses meus mensagem mensagens chat conversa conversar bate papo vendedor resposta responder cancelar andamento status',
        ];
        $f['alertas'] = [
            'titulo' => 'Avisos de chegada',
            'tipo' => 'Página inicial',
            'url' => 'index.php#alertas',
            'texto' => 'Procurando um modelo que ainda não está no site? Na página inicial, em “Avisos de chegada”, deixe seu e-mail e escolha uma categoria (ou qualquer categoria). '
                . 'A OLD CAR avisa quando chegar um clássico novo daquela categoria.',
            'palavras' => 'alerta alertas avisar aviso avise chegar chegada novidade novidades procurando encontrar falta',
        ];
        $f['favoritos'] = [
            'titulo' => 'Favoritos',
            'tipo' => 'Catálogo',
            'url' => rota('catalogo'),
            'texto' => 'Toque no coração de um anúncio para salvar o carro nos favoritos. Os favoritos ficam guardados neste navegador, e no catálogo o botão “Favoritos” mostra só eles.',
            'palavras' => 'favorito favoritos salvar guardar coracao curtir lista',
        ];
        $f['anuncios'] = [
            'titulo' => 'O que cada anúncio mostra',
            'tipo' => 'Página do veículo',
            'url' => rota('catalogo'),
            'texto' => 'Cada anúncio traz até três fotos, que abrem em tela cheia, e a ficha técnica: marca, modelo, ano, cor, combustível, câmbio, quilometragem, motor, potência, portas e origem, além da história do modelo. '
                . 'As fotos vêm do Wikimedia Commons, com autor e licença em cada anúncio.',
            'palavras' => 'foto fotos imagem imagens ficha tecnica detalhes motor potencia quilometragem informacoes anuncio anuncios historia credito licenca',
        ];
        $f['loja'] = [
            'titulo' => 'Onde estamos e como falar com a loja',
            'tipo' => 'Contato',
            'url' => 'index.php',
            'texto' => 'A OLD CAR fica em Nova Iguaçu, no Rio de Janeiro. O atendimento é feito pelo chat de cada anúncio: clique em “Tenho interesse” no carro e fale direto com o vendedor. '
                . 'A visita para ver o carro de perto também é combinada por esse chat.',
            'palavras' => 'endereco local localizacao fica cidade nova iguacu rio janeiro contato telefone whatsapp atendimento atendente falar vendedor visita visitar pessoalmente horario',
        ];

        // Catálogo e anúncios à venda (disponíveis e reservados), direto do banco
        try {
            $produto = new Produto();
            $carros = $produto->buscarCatalogo(['ordem' => 'preco_asc', 'limite' => 200]);
            $contagem = $produto->contarAtivosPorCategoria();
            $categorias = (new Categoria())->listarAtivas();
        } catch (Throwable $e) {
            error_log('OLD CAR atendimento: ' . $e->getMessage());
            $carros = $contagem = $categorias = [];
        }

        if ($carros) {
            $cats = [];
            foreach ($categorias as $cat) {
                $n = (int)($contagem[(int)$cat['id']] ?? 0);
                if ($n > 0) {
                    $cats[] = $cat['nome'] . ' (' . $n . ')';
                }
            }
            $marcas = array_values(array_unique(array_map(fn($c) => (string)$c['marca'], $carros)));
            $anos = array_map(fn($c) => (int)$c['ano'], $carros);
            $precos = array_map(fn($c) => (float)$c['preco'], $carros);
            $f['catalogo'] = [
                'titulo' => 'Catálogo de veículos',
                'tipo' => 'Catálogo',
                'url' => rota('catalogo'),
                'texto' => 'O catálogo tem ' . plural(count($carros), 'veículo à venda', 'veículos à venda') . ' agora'
                    . ($cats ? ', nas categorias ' . $this->lista($cats) : '') . '. '
                    . 'As marcas são ' . $this->lista($marcas) . '. '
                    . 'Os anos vão de ' . min($anos) . ' a ' . max($anos) . ' e os preços de ' . moeda(min($precos)) . ' a ' . moeda(max($precos)) . '. '
                    . 'A busca filtra por categoria, marca, ano, preço, câmbio, cor e combustível, e dá para ordenar os resultados.',
                'palavras' => 'catalogo estoque carros carro veiculos veiculo disponiveis disponivel venda vendendo categorias categoria marcas marca quantos opcoes modelos',
            ];
        }

        foreach ($carros as $c) {
            $rotulo = ($c['status_veiculo'] ?? '') === 'reservado' ? 'reservado' : 'disponível';
            $ficha = array_filter([
                $c['categoria_nome'] ? 'categoria ' . $c['categoria_nome'] : '',
                $c['cor'] ? 'cor ' . mb_strtolower((string)$c['cor']) : '',
                $c['cambio'] ? 'câmbio ' . mb_strtolower((string)$c['cambio']) : '',
                $c['combustivel'] ? 'combustível ' . mb_strtolower((string)$c['combustivel']) : '',
                $c['km'] !== null ? km($c['km']) : '',
                $c['motor'] ? 'motor ' . $c['motor'] : '',
                $c['potencia_cv'] ? (int)$c['potencia_cv'] . ' cv' : '',
                $c['portas'] ? (int)$c['portas'] . ' portas' : '',
                $c['origem'] ? mb_strtolower((string)$c['origem']) : '',
            ]);
            $descricao = trim(preg_replace('/\s+/', ' ', strip_tags((string)$c['descricao'])));
            if (mb_strlen($descricao) > 260) {
                $descricao = rtrim(mb_substr($descricao, 0, 260)) . '…';
            }
            $f['carro-' . (int)$c['id_carro']] = [
                'titulo' => $c['nome'] . ' ' . (int)$c['ano'],
                'tipo' => 'Anúncio',
                'url' => rota('catalogo', 'detalhe', ['id' => (int)$c['id_carro']]),
                'texto' => $c['nome'] . ' (' . $c['marca'] . ' ' . $c['modelo'] . ', ' . (int)$c['ano'] . '), ' . $rotulo
                    . ', por ' . moeda($c['preco']) . '. ' . ($ficha ? $this->maiuscula(implode(', ', $ficha)) . '. ' : '') . $descricao,
                'palavras' => implode(' ', [$c['nome'], $c['marca'], $c['modelo'], $c['ano'], $c['categoria_nome'], $c['cor'], $c['cambio'], $c['combustivel']]),
                'carro' => ['preco' => (float)$c['preco'], 'ano' => (int)$c['ano'], 'nome' => (string)$c['nome'], 'rotulo' => $rotulo],
            ];
        }
        return $this->fontes = $f;
    }

    /** O que a página mostra de cada fonte citada (sem o texto inteiro) */
    public function fontesParaTela(array $ids): array
    {
        $todas = $this->fontes();
        $saida = [];
        foreach ($ids as $id) {
            if (isset($todas[$id])) {
                $saida[] = ['id' => $id, 'titulo' => $todas[$id]['titulo'], 'tipo' => $todas[$id]['tipo'], 'url' => $todas[$id]['url']];
            }
        }
        return $saida;
    }

    /* ---------- responder ---------- */

    /** Responde e devolve ['frases' => [['texto', 'fontes']], 'fontes' => [...], 'modo' => 'ia'|'local', 'aviso' => ?string] */
    public function responder(string $pergunta): array
    {
        $aviso = null;
        if ($this->iaConfigurada()) {
            try {
                return $this->montar($this->responderComIa($pergunta), 'ia', null);
            } catch (Throwable $e) {
                error_log('OLD CAR atendimento (IA): ' . $e->getMessage());
                $aviso = 'A IA não respondeu agora, então busquei a resposta nas páginas do site.';
            }
        }
        return $this->montar($this->responderLocal($pergunta), 'local', $aviso);
    }

    public function novaConversa(): void
    {
        unset($_SESSION['atendimento']);
    }

    /** Perguntas e respostas da conversa atual, para a página mostrar de novo ao recarregar */
    public function historico(): array
    {
        return $_SESSION['atendimento']['exibir'] ?? [];
    }

    public function guardarExibicao(string $pergunta, array $resposta): void
    {
        $lista = $_SESSION['atendimento']['exibir'] ?? [];
        $lista[] = ['pergunta' => $pergunta] + $resposta;
        $_SESSION['atendimento']['exibir'] = array_slice($lista, -self::MAX_PERGUNTAS_CONVERSA);
    }

    private function montar(array $frases, string $modo, ?string $aviso): array
    {
        $todas = $this->fontes();
        $ids = [];
        $limpas = [];
        foreach ($frases as $fr) {
            $texto = trim((string)($fr['texto'] ?? ''));
            if ($texto === '') {
                continue;
            }
            $cita = [];
            foreach ((array)($fr['fontes'] ?? []) as $id) {
                $id = (string)$id;
                if (isset($todas[$id]) && !in_array($id, $cita, true)) {
                    $cita[] = $id;
                    if (!in_array($id, $ids, true)) {
                        $ids[] = $id;
                    }
                }
            }
            $limpas[] = ['texto' => $texto, 'fontes' => $cita];
        }
        if (!$limpas) {
            $limpas[] = ['texto' => 'Não consegui montar uma resposta agora. Pode perguntar de outro jeito?', 'fontes' => []];
        }
        // Frases seguidas com as mesmas fontes: o número aparece só no fim da sequência
        for ($i = 0; $i < count($limpas) - 1; $i++) {
            if ($limpas[$i]['fontes'] && $limpas[$i]['fontes'] === $limpas[$i + 1]['fontes']) {
                $limpas[$i]['fontes'] = [];
            }
        }
        return ['frases' => $limpas, 'fontes' => $this->fontesParaTela($ids), 'modo' => $modo, 'aviso' => $aviso];
    }

    /* ---------- IA do Claude (API da Anthropic, chamada direta por HTTP com cURL) ---------- */

    private function responderComIa(string $pergunta): array
    {
        $conv = $_SESSION['atendimento']['ia'] ?? null;
        // Conversa nova (ou longa demais): fotografa as fontes uma vez e usa o mesmo texto até o fim da conversa,
        // para o começo do pedido ficar sempre igual (aproveita o cache e mantém válido o raciocínio das respostas anteriores).
        if (!$conv || count($conv['mensagens']) >= self::MAX_PERGUNTAS_CONVERSA * 2) {
            $conv = ['sistema' => $this->promptSistema(), 'mensagens' => []];
        }
        $mensagens = $conv['mensagens'];
        $mensagens[] = ['role' => 'user', 'content' => $pergunta];

        $corpo = [
            'model' => app_env('ANTHROPIC_MODEL') ?: self::MODELO_PADRAO,
            'max_tokens' => 8000,
            'system' => [['type' => 'text', 'text' => $conv['sistema'], 'cache_control' => ['type' => 'ephemeral']]],
            'messages' => $mensagens,
            'output_config' => [
                'effort' => 'low',
                'format' => ['type' => 'json_schema', 'schema' => [
                    'type' => 'object',
                    'additionalProperties' => false,
                    'required' => ['frases'],
                    'properties' => ['frases' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'additionalProperties' => false,
                            'required' => ['texto', 'fontes'],
                            'properties' => [
                                'texto' => ['type' => 'string'],
                                'fontes' => ['type' => 'array', 'items' => ['type' => 'string']],
                            ],
                        ],
                    ]],
                ]],
            ],
            // Se o filtro de segurança recusar por engano, a própria API tenta de novo em outro modelo
            'fallbacks' => 'default',
        ];

        try {
            $resposta = $this->chamarApi($corpo);
        } catch (RuntimeException $e) {
            // A API recusou o pedido (400) e havia conversa anterior: recomeça a conversa sem o histórico e tenta uma vez
            if ($e->getCode() !== 400 || !$conv['mensagens']) {
                throw $e;
            }
            error_log('OLD CAR atendimento: histórico recusado, conversa reiniciada: ' . $e->getMessage());
            $conv = ['sistema' => $this->promptSistema(), 'mensagens' => []];
            $mensagens = [['role' => 'user', 'content' => $pergunta]];
            $corpo['system'][0]['text'] = $conv['sistema'];
            $corpo['messages'] = $mensagens;
            $resposta = $this->chamarApi($corpo);
        }

        if (($resposta->stop_reason ?? '') === 'refusal') {
            return [['texto' => 'Desculpe, não posso ajudar com esse pedido. Posso tirar dúvidas sobre os carros, a compra, o financiamento ou sua conta.', 'fontes' => []]];
        }
        if (($resposta->stop_reason ?? '') === 'max_tokens') {
            throw new RuntimeException('resposta cortada (max_tokens)');
        }
        $json = '';
        foreach ($resposta->content ?? [] as $bloco) {
            if (($bloco->type ?? '') === 'text') {
                $json .= $bloco->text;
            }
        }
        $dados = json_decode($json, true);
        if (!is_array($dados) || !isset($dados['frases']) || !is_array($dados['frases'])) {
            throw new RuntimeException('resposta fora do formato');
        }

        // Guarda a resposta inteira (com os blocos de raciocínio, sem mexer) para a próxima pergunta
        $mensagens[] = ['role' => 'assistant', 'content' => $resposta->content];
        $_SESSION['atendimento']['ia'] = ['sistema' => $conv['sistema'], 'mensagens' => $mensagens];
        return $dados['frases'];
    }

    private function chamarApi(array $corpo): object
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('extensão cURL indisponível');
        }
        $ch = curl_init(self::API_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 45,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-api-key: ' . app_env('ANTHROPIC_API_KEY'),
                'anthropic-version: ' . self::API_VERSAO,
                'anthropic-beta: server-side-fallback-2026-07-01',
            ],
            CURLOPT_POSTFIELDS => json_encode($corpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        $bruto = curl_exec($ch);
        $codigo = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $erroCurl = curl_error($ch);
        curl_close($ch);

        if ($bruto === false) {
            throw new RuntimeException('falha de conexão: ' . $erroCurl);
        }
        $resposta = json_decode((string)$bruto);
        if ($codigo !== 200 || !is_object($resposta)) {
            $tipo = is_object($resposta) && isset($resposta->error->type) ? $resposta->error->type : 'desconhecido';
            $msg = is_object($resposta) && isset($resposta->error->message) ? $resposta->error->message : substr((string)$bruto, 0, 200);
            throw new RuntimeException("HTTP $codigo ($tipo): $msg", $codigo);
        }
        return $resposta;
    }

    private function promptSistema(): string
    {
        $fontes = '';
        foreach ($this->fontes() as $id => $fonte) {
            $fontes .= '<fonte id="' . $id . '" titulo="' . htmlspecialchars($fonte['titulo'], ENT_QUOTES, 'UTF-8') . '">'
                . $fonte['texto'] . "</fonte>\n";
        }
        return <<<TXT
Você é o assistente virtual da OLD CAR, uma loja on-line de carros antigos e clássicos de Nova Iguaçu (RJ). Você atende os visitantes na Central de Atendimento do site.

Responda sempre em português do Brasil, com frases curtas, claras e simpáticas: no máximo 5 frases, ou até 8 quando a pessoa pedir uma lista de carros.

As informações da loja estão nas fontes abaixo, cada uma com um id. Para perguntas sobre a OLD CAR (carros à venda, preços, como comprar, financiamento, conta, chat com o vendedor, localização), use somente o que está nas fontes e coloque em cada frase os ids das fontes que ela usa. Nunca invente carro, preço, prazo, endereço, telefone ou regra que não esteja nas fontes. Se a resposta não estiver nas fontes, diga que não tem essa informação e sugira falar com o vendedor pelo chat do anúncio (fonte "loja").

Para dúvidas que não são sobre a loja (história de um modelo, mecânica e manutenção de carros antigos, documentação de veículos, curiosidades ou qualquer outro assunto), responda com seu conhecimento geral, sem citar fontes. Quando falar de leis, documentos ou valores fora do site, avise que podem mudar e indique conferir em um órgão oficial.

Devolva a resposta como uma lista de frases, cada uma com a lista de ids das fontes que ela usa (lista vazia quando não usa nenhuma).

<fontes>
{$fontes}</fontes>
TXT;
    }

    /* ---------- resposta sem IA: busca por palavras nas fontes ---------- */

    private function responderLocal(string $pergunta): array
    {
        $fontes = $this->fontes();
        $p = $this->normalizar($pergunta);
        $palavras = $this->palavras($p);

        if (!$palavras && preg_match('/\b(oi|ola|bom dia|boa tarde|boa noite|e ai|opa|hello|hi)\b/', $p)) {
            return [
                ['texto' => 'Olá! Sou o assistente da OLD CAR.', 'fontes' => []],
                ['texto' => 'Posso explicar como comprar, o financiamento, sua conta e mostrar os carros do catálogo.', 'fontes' => ['como-comprar', 'catalogo']],
            ];
        }
        if (preg_match('/\b(obrigad[oa]|valeu|agradeco)\b/', $p)) {
            return [['texto' => 'De nada! Se surgir outra dúvida, é só perguntar.', 'fontes' => []]];
        }

        // Carros: pergunta de preço (mais barato, mais caro, até X mil) ou nome, marca, modelo, ano, cor
        $carros = array_filter($fontes, fn($f) => isset($f['carro']));
        $achados = [];
        if (preg_match('/mais barat|menor preco|mais em conta|economic/', $p)) {
            uasort($carros, fn($a, $b) => $a['carro']['preco'] <=> $b['carro']['preco']);
            $achados = array_slice($carros, 0, 3, true);
        } elseif (preg_match('/mais car[oa]|maior preco|mais valios/', $p)) {
            uasort($carros, fn($a, $b) => $b['carro']['preco'] <=> $a['carro']['preco']);
            $achados = array_slice($carros, 0, 3, true);
        } elseif (preg_match('/(ate|abaixo de|menos de|no maximo)\s*r?\$?\s*([\d][\d.,]*)\s*(mil|k)?/', $p, $m)) {
            $valor = numero_br($m[2]);
            $teto = (!empty($m[3]) || $valor < 1000) ? $valor * 1000 : $valor;
            $baratos = array_filter($carros, fn($f) => $f['carro']['preco'] <= $teto);
            uasort($baratos, fn($a, $b) => $b['carro']['preco'] <=> $a['carro']['preco']);
            $achados = array_slice($baratos, 0, 4, true);
            if (!$achados) {
                return [
                    ['texto' => 'Não há carros à venda até ' . moeda($teto) . ' no momento.', 'fontes' => isset($fontes['catalogo']) ? ['catalogo'] : []],
                    ['texto' => 'Você pode criar um aviso de chegada para saber quando entrar um modelo novo.', 'fontes' => ['alertas']],
                ];
            }
        } else {
            $pontos = [];
            foreach ($carros as $id => $f) {
                $alvo = $this->palavras($this->normalizar($f['palavras']));
                $n = 0;
                foreach ($palavras as $w) {
                    if (in_array($w, $alvo, true)) {
                        $n += ctype_digit($w) ? 1 : 2;
                    }
                }
                if ($n >= 2) {
                    $pontos[$id] = $n;
                }
            }
            arsort($pontos);
            $melhor = $pontos ? reset($pontos) : 0;
            foreach ($pontos as $id => $n) {
                if ($n >= $melhor - 1 && count($achados) < 4) {
                    $achados[$id] = $carros[$id];
                }
            }
        }

        // Assuntos do site
        $notas = [];
        foreach ($fontes as $id => $f) {
            if (isset($f['carro'])) {
                continue;
            }
            $chaves = $this->palavras($this->normalizar($f['palavras']));
            $n = 0;
            foreach ($palavras as $w) {
                foreach ($chaves as $k) {
                    // mesma palavra, ou mesmo começo em palavras longas (financiamento/financiar, cadastro/cadastrar)
                    if ($w === $k || (strlen($w) >= 6 && strlen($k) >= 6 && substr($w, 0, 6) === substr($k, 0, 6))) {
                        $n++;
                        break;
                    }
                }
            }
            if ($n > 0) {
                $notas[$id] = $n;
            }
        }
        arsort($notas);

        if ($achados) {
            $frases = [['texto' => count($achados) === 1 ? 'Encontrei este carro no catálogo:' : 'Encontrei estes carros no catálogo:', 'fontes' => []]];
            foreach ($achados as $id => $f) {
                $c = $f['carro'];
                $frases[] = ['texto' => $c['nome'] . ' ' . $c['ano'] . ', ' . $c['rotulo'] . ', por ' . moeda($c['preco']) . '.', 'fontes' => [$id]];
            }
            if (isset($notas['financiamento'])) {
                $frases[] = ['texto' => 'Na página de cada um, o simulador calcula as parcelas com juros fixos de 1,49% ao mês.', 'fontes' => ['financiamento']];
            }
            return $frases;
        }

        if ($notas) {
            $ids = array_keys($notas);
            $principal = $ids[0];
            $frases = [];
            foreach (array_slice($this->sentencas($fontes[$principal]['texto']), 0, 4) as $s) {
                $frases[] = ['texto' => $s, 'fontes' => [$principal]];
            }
            if (isset($ids[1]) && $notas[$principal] >= 2 && $notas[$ids[1]] >= $notas[$principal]) {
                foreach (array_slice($this->sentencas($fontes[$ids[1]]['texto']), 0, 2) as $s) {
                    $frases[] = ['texto' => $s, 'fontes' => [$ids[1]]];
                }
            }
            return $frases;
        }

        return [
            ['texto' => 'Não encontrei essa informação nas páginas do site.', 'fontes' => []],
            ['texto' => 'Tente perguntar de outro jeito, por exemplo sobre um carro, o financiamento ou a sua conta.', 'fontes' => []],
            ['texto' => 'Para outras dúvidas, fale com o vendedor pelo chat de qualquer anúncio.', 'fontes' => ['loja']],
        ];
    }

    private function sentencas(string $texto): array
    {
        $partes = preg_split('/(?<=[.!?…])\s+(?=[A-ZÀ-Ú“"(0-9])/u', $texto) ?: [];
        return array_values(array_filter(array_map('trim', $partes)));
    }

    private function normalizar(string $s): string
    {
        $s = mb_strtolower($s, 'UTF-8');
        $s = strtr($s, [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'ê' => 'e', 'è' => 'e', 'ë' => 'e',
            'í' => 'i', 'î' => 'i', 'ì' => 'i', 'ï' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ò' => 'o', 'ö' => 'o',
            'ú' => 'u', 'û' => 'u', 'ù' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n',
        ]);
        return trim(preg_replace('/[^a-z0-9$.,]+/', ' ', $s));
    }

    private function palavras(string $normalizado): array
    {
        static $vazias = ['que', 'qual', 'quais', 'como', 'para', 'por', 'com', 'uma', 'uns', 'umas', 'dos', 'das', 'nos', 'nas', 'mais',
            'tem', 'ter', 'voce', 'voces', 'vcs', 'meu', 'minha', 'sobre', 'esse', 'essa', 'este', 'esta', 'isso', 'aqui', 'pode', 'posso',
            'gostaria', 'queria', 'saber', 'quero', 'sao', 'ser', 'site', 'old', 'car', 'loja', 'favor', 'quanto', 'quanta', 'onde',
            'quando', 'tudo', 'bem', 'ola', 'dia', 'boa', 'tarde', 'noite', 'algum', 'alguma', 'tambem', 'muito', 'pra', 'pro', 'nao', 'sim',
            'funciona', 'funcionam', 'funcionar', 'fazer', 'faco', 'preciso', 'consigo', 'existe', 'estao', 'esta'];
        $lista = preg_split('/[\s.,$]+/', $normalizado) ?: [];
        return array_values(array_filter($lista, fn($w) => $w !== '' && strlen($w) >= 3 && !in_array($w, $vazias, true)));
    }

    private function lista(array $itens): string
    {
        if (count($itens) <= 1) {
            return (string)($itens[0] ?? '');
        }
        $ultimo = array_pop($itens);
        return implode(', ', $itens) . ' e ' . $ultimo;
    }

    private function maiuscula(string $s): string
    {
        return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);
    }
}
