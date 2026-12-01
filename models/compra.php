<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/produto.php';
require_once __DIR__ . '/estoque.php';
require_once __DIR__ . '/venda.php';
require_once __DIR__ . '/cliente.php';
require_once __DIR__ . '/interesse.php';
require_once __DIR__ . '/mensagem.php';

/* "Enviar compra": a proposta que o vendedor manda no chat e o pagamento pelo Asaas (link de pagamento).
   - A proposta é uma mensagem do vendedor com o marcador [[compra:ID_DO_CARRO:VALOR]] (compra_marcador()).
   - "Ir para a compra" cria um link de pagamento no Asaas (Pix ou cartão em até 12x, uma venda só)
     e manda o cliente para a página de pagamento deles, que pede os dados do comprador.
   - O pagamento é conferido direto na API do Asaas, na volta do cliente e sempre que a página da compra abre.
     Pago e com o valor certo, a venda é registrada como no painel: estoque, venda, cliente e interesse,
     e o chat recebe um aviso.
   Não precisa de tabela nova: o Asaas guarda o pagamento, e o campo externalReference (oc-msg-N)
   liga o link e o pagamento à mensagem da proposta. */
class Compra
{
    private const PARCELAS = 12;
    private const PAGOS = ['CONFIRMED', 'RECEIVED', 'RECEIVED_IN_CASH'];
    private const EM_ANDAMENTO = ['PENDING', 'AWAITING_RISK_ANALYSIS'];

    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    public static function configurada(): bool
    {
        return app_env('ASAAS_API_KEY') !== '';
    }

    // Chave de teste do Asaas começa com $aact_hmlg_ (a de produção, com $aact_prod_)
    public static function modoTeste(): bool
    {
        return strpos(app_env('ASAAS_API_KEY'), '_prod_') === false;
    }

    // Código que liga o link e o pagamento no Asaas à mensagem da proposta
    public static function referencia(int $idMensagem): string
    {
        return 'oc-msg-' . $idMensagem;
    }

    public static function mensagemDaReferencia(string $referencia): int
    {
        return preg_match('/^oc-msg-(\d+)$/', $referencia, $m) ? (int)$m[1] : 0;
    }

    /* ---------- proposta ---------- */

    /** Proposta de compra (mensagem do vendedor com o marcador) com o carro e o comprador. Null se não for proposta. */
    public function proposta(int $idMensagem): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT m.id_mensagem, m.id_interesse, m.remetente, m.id_autor, m.texto, m.data_envio,
                    i.id_usuario, i.status AS status_interesse,
                    u.nome AS nome_comprador, u.email AS email_comprador
             FROM mensagens m
             JOIN interesses i ON i.id_interesse = m.id_interesse
             JOIN usuario u ON u.id = i.id_usuario
             WHERE m.id_mensagem = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $idMensagem]);
        $m = $stmt->fetch(PDO::FETCH_ASSOC);
        $dados = $m ? compra_ler($m['texto']) : null;
        // Só o vendedor manda proposta: um marcador digitado pelo cliente nunca vale
        if (!$m || !$dados || $m['remetente'] !== 'admin') {
            return null;
        }
        $carro = (new Produto())->detalhe($dados['id_carro']);
        if (!$carro) {
            return null;
        }
        return $m + ['id_carro' => $dados['id_carro'], 'valor' => $dados['valor'], 'carro' => $carro];
    }

    /**
     * 'concluida' (este cliente comprou o carro por esta proposta), 'encerrada' (comprou por outra proposta,
     * de outro valor), 'aberta' (dá para pagar) ou 'indisponivel'. Sem $valor, qualquer compra do cliente conta.
     */
    public function situacao(int $idCarro, string $emailComprador, ?float $valor = null): string
    {
        $venda = $this->vendaDoComprador($idCarro, $emailComprador);
        if ($venda) {
            return ($valor === null || abs((float)$venda['valor'] - $valor) <= 0.05) ? 'concluida' : 'encerrada';
        }
        return (new Estoque())->temDisponivel($idCarro) ? 'aberta' : 'indisponivel';
    }

    public function vendaDoComprador(int $idCarro, string $email): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT v.* FROM vendas v
             JOIN clientes c ON c.id_cliente = v.id_cliente
             WHERE v.id_carro = :carro AND c.email = :email AND v.status = 'concluida'
             ORDER BY v.id_venda DESC
             LIMIT 1"
        );
        $stmt->execute([':carro' => $idCarro, ':email' => $email]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    /** O que o cartão da proposta mostra no chat */
    public function cartao(int $idMensagem, array $dados, string $emailComprador): ?array
    {
        static $carros = [];
        $id = (int)$dados['id_carro'];
        if (!array_key_exists($id, $carros)) {
            $carros[$id] = (new Produto())->detalhe($id);
        }
        $carro = $carros[$id];
        if (!$carro) {
            return null;
        }
        return [
            'carro'    => $carro['nome'] . ' ' . (int)$carro['ano'],
            'foto'     => imgVeiculo($carro, 330),
            'valor'    => moeda($dados['valor']),
            'situacao' => $this->situacao($id, $emailComprador, (float)$dados['valor']),
            'url'      => rota('compra', 'pagar', ['msg' => $idMensagem]),
        ];
    }

    /* ---------- Asaas ---------- */

    /** Cria o link de pagamento da proposta (uma venda só) e devolve o endereço da página de pagamento do Asaas */
    public function criarLink(array $p): string
    {
        $carro = $p['carro'];
        $ref = self::referencia((int)$p['id_mensagem']);
        $corpo = [
            'name'              => mb_substr('OLD CAR · ' . $carro['nome'] . ' ' . (int)$carro['ano'], 0, 120),
            'description'       => 'Compra do veículo ' . $carro['nome'] . ' ' . (int)$carro['ano'] . ' na OLD CAR (proposta ' . $ref . ').',
            'value'             => round((float)$p['valor'], 2),
            'billingType'       => 'UNDEFINED',          // o comprador escolhe Pix ou cartão
            'chargeType'        => 'INSTALLMENT',        // permite parcelar no cartão
            'maxInstallmentCount' => self::PARCELAS,
            'dueDateLimitDays'  => 3,
            'endDate'           => date('Y-m-d', strtotime('+7 days')),
            'externalReference' => $ref,
            'limit'             => 1,                    // uma venda só por proposta
            'notificationEnabled' => false,
        ];
        // O Asaas volta para o site depois do pagamento aprovado (no XAMPP, localhost não serve: volte pela página da compra)
        $base = url_base();
        if (!preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?(/|$)#i', $base)) {
            $corpo['callback'] = [
                'successUrl'   => $base . '/index.php?controller=compra&action=retorno&ref=' . $ref,
                'autoRedirect' => true,
            ];
        }

        // Tentativas, da mais completa para a mais simples. O Asaas recusa (HTTP 400):
        // - a volta automática para o site, se a conta não tiver um site cadastrado em Minha Conta > Informações;
        //   sem ela, o comprador volta pelo botão da página da compra, que confere o pagamento do mesmo jeito;
        // - o parcelamento, se a conta não aceitar link parcelado; aí o link fica à vista (Pix ou cartão).
        $tentativas = [$corpo];
        if (isset($corpo['callback'])) {
            $semVolta = $corpo;
            unset($semVolta['callback']);
            $tentativas[] = $semVolta;
        }
        $aVista = end($tentativas);
        $aVista['chargeType'] = 'DETACHED';
        unset($aVista['maxInstallmentCount']);
        $tentativas[] = $aVista;

        foreach ($tentativas as $i => $tentativa) {
            try {
                $r = $this->api('POST', '/paymentLinks', $tentativa);
                break;
            } catch (RuntimeException $e) {
                if ($e->getCode() !== 400 || $i === count($tentativas) - 1) {
                    throw $e;
                }
                error_log('OLD CAR compra (link recusado, tentando de novo mais simples): ' . $e->getMessage());
            }
        }
        $url = (string)($r['url'] ?? '');
        if (!preg_match('#^https://#', $url)) {
            throw new RuntimeException('Asaas não devolveu o endereço de pagamento');
        }
        return $url;
    }

    /**
     * Pagamentos desta proposta no Asaas, agrupados: no cartão parcelado o Asaas cria uma cobrança por parcela,
     * então cada grupo (mesmo "installment") vira um pagamento só, com o valor somado.
     * Cada item: ['id', 'status' (pago/andamento/recusado), 'valor', 'tipo' (PIX/CREDIT_CARD...), 'parcelas', 'referencia']
     */
    public function pagamentos(int $idMensagem): array
    {
        $ref = self::referencia($idMensagem);
        $cobrancas = $this->api('GET', '/payments?' . http_build_query(['externalReference' => $ref, 'limit' => 100]))['data'] ?? [];

        // Se a cobrança não herdar o externalReference do link, procura pelo link da proposta
        if (!$cobrancas) {
            $links = $this->api('GET', '/paymentLinks?' . http_build_query(['limit' => 100]))['data'] ?? [];
            $ids = [];
            foreach ($links as $l) {
                if (($l['externalReference'] ?? '') === $ref) {
                    $ids[] = (string)$l['id'];
                }
            }
            if ($ids) {
                $recentes = $this->api('GET', '/payments?' . http_build_query(['limit' => 100]))['data'] ?? [];
                foreach ($recentes as $c) {
                    if (in_array((string)($c['paymentLink'] ?? ''), $ids, true)) {
                        $c['externalReference'] = $ref;
                        $cobrancas[] = $c;
                    }
                }
            }
        }
        return self::agrupar($cobrancas, $ref);
    }

    /** Junta as cobranças do Asaas em pagamentos (as parcelas do mesmo cartão viram um só, com o valor somado) */
    public static function agrupar(array $cobrancas, string $ref): array
    {
        $grupos = [];
        foreach ($cobrancas as $c) {
            if (!empty($c['deleted'])) {
                continue;
            }
            $chave = (string)($c['installment'] ?? '') ?: (string)$c['id'];
            $grupos[$chave][] = $c;
        }
        $lista = [];
        foreach ($grupos as $chave => $parcelas) {
            $status = array_map(fn($c) => (string)($c['status'] ?? ''), $parcelas);
            if (!array_diff($status, self::PAGOS)) {
                $situacao = 'pago';
            } elseif (array_intersect($status, self::EM_ANDAMENTO)) {
                $situacao = 'andamento';
            } else {
                $situacao = 'recusado';
            }
            $lista[] = [
                'id'         => $chave,
                'status'     => $situacao,
                'valor'      => round(array_sum(array_map(fn($c) => (float)($c['value'] ?? 0), $parcelas)), 2),
                'tipo'       => (string)($parcelas[0]['billingType'] ?? ''),
                'parcelas'   => count($parcelas),
                'referencia' => (string)($parcelas[0]['externalReference'] ?? $ref),
            ];
        }
        return $lista;
    }

    /**
     * Confere no Asaas os pagamentos da proposta e registra a venda se algum foi pago.
     * Devolve ['estado' => ..., 'pagamento' => ?array], com estado:
     *   'concluida' (a venda já estava registrada), 'encerrada' (o cliente comprou o carro por outra proposta),
     *   'aprovado' (registrada agora), 'pendente' (ex.: Pix aguardando),
     *   'recusado', 'sem_carro' (pago, mas o carro já tinha sido vendido) ou 'sem_pagamento'.
     * $lista serve para testar sem chamar a API.
     */
    public function conferir(array $p, ?array $lista = null): array
    {
        $ja = $this->situacao((int)$p['id_carro'], (string)$p['email_comprador'], (float)$p['valor']);
        if ($ja === 'concluida' || $ja === 'encerrada') {
            return ['estado' => $ja, 'pagamento' => null];
        }
        $lista = $lista ?? $this->pagamentos((int)$p['id_mensagem']);
        $validos = array_values(array_filter($lista, fn($pg) => is_array($pg) && $this->confere($p, $pg)));

        foreach ($validos as $pg) {
            if ($pg['status'] === 'pago') {
                return ['estado' => $this->registrarVenda($p, $pg), 'pagamento' => $pg];
            }
        }
        foreach ($validos as $pg) {
            if ($pg['status'] === 'andamento') {
                return ['estado' => 'pendente', 'pagamento' => $pg];
            }
        }
        if ($validos) {
            return ['estado' => 'recusado', 'pagamento' => $validos[0]];
        }
        return ['estado' => 'sem_pagamento', 'pagamento' => null];
    }

    /** Como o cliente pagou, em palavras: "Pix", "cartão de crédito em 12x" */
    public static function forma(array $pg): string
    {
        $parcelas = (int)($pg['parcelas'] ?? 1);
        switch ($pg['tipo'] ?? '') {
            case 'PIX':
                return 'Pix' . ($parcelas > 1 ? ' em ' . $parcelas . ' parcelas' : '');
            case 'CREDIT_CARD':
                return 'cartão de crédito' . ($parcelas > 1 ? ' em ' . $parcelas . 'x' : ' à vista');
            case 'DEBIT_CARD':
                return 'cartão de débito';
            case 'BOLETO':
                return 'boleto' . ($parcelas > 1 ? ' em ' . $parcelas . ' parcelas' : '');
        }
        return 'Asaas';
    }

    // O pagamento é desta proposta e no valor combinado?
    private function confere(array $p, array $pg): bool
    {
        return ($pg['referencia'] ?? '') === self::referencia((int)$p['id_mensagem'])
            && abs((float)($pg['valor'] ?? 0) - (float)$p['valor']) < 0.05;
    }

    // Registra a venda igual ao painel (VendaController::store): estoque, venda, cliente e interesse
    private function registrarVenda(array $p, array $pg): string
    {
        $clienteModel = new Cliente();
        $clienteModel->registrarInteresse((string)$p['nome_comprador'], (string)$p['email_comprador'], (int)$p['id_carro']);
        $cliente = $clienteModel->buscarPorEmail((string)$p['email_comprador']);
        if (!$cliente) {
            throw new RuntimeException('cliente do comprador não encontrado');
        }

        $carro = $p['carro']['nome'] . ' ' . (int)$p['carro']['ano'];
        try {
            $this->conn->beginTransaction();
            if (!(new Estoque())->marcarComoVendido((int)$p['id_carro'], (float)$p['valor'])) {
                $this->conn->rollBack();
                if ($this->vendaDoComprador((int)$p['id_carro'], (string)$p['email_comprador'])) {
                    return 'concluida';   // outra aba registrou no mesmo instante
                }
                $this->avisarUmaVez($p, $pg, 'O pagamento nº ' . $pg['id'] . ' foi aprovado, mas o ' . $carro
                    . ' já tinha sido vendido. O vendedor vai falar com você por aqui para devolver o valor.');
                return 'sem_carro';
            }
            (new Venda())->registrar((int)$p['id_autor'], (int)$cliente['id_cliente'], (int)$p['id_carro'], (float)$p['valor'], date('Y-m-d'));
            $clienteModel->marcarComprou((int)$cliente['id_cliente']);
            (new Interesse())->fecharPorVenda((int)$p['id_carro'], (string)$p['email_comprador']);
            $this->conn->commit();
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }

        $this->avisarUmaVez($p, $pg, 'Pagamento aprovado (nº ' . $pg['id'] . ', ' . self::forma($pg) . '). '
            . 'A compra do ' . $carro . ' por ' . moeda($p['valor'], true) . ' está concluída. Vamos combinar a entrega por aqui.');
        return 'aprovado';
    }

    // Aviso no chat em nome do vendedor que mandou a proposta (uma vez só por pagamento)
    private function avisarUmaVez(array $p, array $pg, string $texto): void
    {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM mensagens WHERE id_interesse = :i AND texto LIKE :t");
        $stmt->execute([':i' => (int)$p['id_interesse'], ':t' => '%nº ' . $pg['id'] . '%']);
        if ((int)$stmt->fetchColumn() === 0) {
            (new Mensagem())->enviar((int)$p['id_interesse'], 'admin', (int)$p['id_autor'], $texto);
        }
    }

    // Chamada à API do Asaas com a chave do .env. Erro HTTP vira exceção com o código.
    private function api(string $metodo, string $caminho, ?array $corpo = null): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('extensão cURL indisponível');
        }
        $base = self::modoTeste() ? 'https://api-sandbox.asaas.com/v3' : 'https://api.asaas.com/v3';
        $cabecalhos = [
            'access_token: ' . app_env('ASAAS_API_KEY'),
            'Accept: application/json',
        ];
        $opcoes = [
            CURLOPT_CUSTOMREQUEST  => $metodo,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_USERAGENT      => 'OLDCAR/1.0',
        ];
        if ($corpo !== null) {
            $cabecalhos[] = 'Content-Type: application/json';
            $opcoes[CURLOPT_POSTFIELDS] = json_encode($corpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $opcoes[CURLOPT_HTTPHEADER] = $cabecalhos;

        $ch = curl_init($base . $caminho);
        curl_setopt_array($ch, $opcoes);
        $bruto = curl_exec($ch);
        $codigo = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $erro = curl_error($ch);
        curl_close($ch);

        if ($bruto === false) {
            throw new RuntimeException('Asaas: falha de conexão: ' . $erro);
        }
        $dados = json_decode((string)$bruto, true);
        if ($codigo < 200 || $codigo >= 300 || !is_array($dados)) {
            $msg = is_array($dados) ? (string)($dados['errors'][0]['description'] ?? '') : substr((string)$bruto, 0, 200);
            throw new RuntimeException('Asaas: HTTP ' . $codigo . ' ' . $msg, $codigo);
        }
        return $dados;
    }
}
