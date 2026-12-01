<?php

function e($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(?string $token): bool
{
    return $token !== null
        && !empty($_SESSION['_csrf_token'])
        && hash_equals((string)$_SESSION['_csrf_token'], $token);
}

// Monta um link interno: rota('catalogo', 'detalhe', ['id' => 3])
function rota(string $controller, string $action = 'index', array $params = []): string
{
    return 'index.php?' . http_build_query(array_merge(['controller' => $controller, 'action' => $action], $params));
}

// Endereço de um arquivo de public/assets com a data da última mudança: asset('js/veiculo.js').
// O "?v=" muda sempre que o arquivo muda, e o navegador baixa a versão nova em vez de usar a guardada.
function asset(string $caminho): string
{
    $arquivo = dirname(__DIR__) . '/public/assets/' . $caminho;
    $versao = is_file($arquivo) ? filemtime($arquivo) : false;
    return 'public/assets/' . $caminho . ($versao ? '?v=' . $versao : '');
}

// "Enviar compra": a proposta que o vendedor manda no chat fica gravada como uma mensagem com o marcador
// [[compra:ID_DO_CARRO:VALOR]]. A tela do chat troca o marcador por um cartão com o carro e os botões.
function compra_marcador(int $idCarro, float $valor): string
{
    return '[[compra:' . $idCarro . ':' . number_format($valor, 2, '.', '') . ']]';
}

// Lê o marcador de uma mensagem: ['id_carro' => 12, 'valor' => 65000.0], ou null se a mensagem é texto comum
function compra_ler(?string $texto): ?array
{
    if (!preg_match('/^\[\[compra:(\d+):(\d+(?:\.\d{1,2})?)\]\]$/', trim((string)$texto), $m)) {
        return null;
    }
    return ['id_carro' => (int)$m[1], 'valor' => (float)$m[2]];
}

// Texto curto de uma mensagem para listas e notificações (a proposta não mostra o marcador)
function mensagem_resumo(?string $texto): string
{
    return compra_ler($texto) ? 'Proposta de compra enviada' : (string)$texto;
}

// Endereço público do site, para links de volta de serviços de fora (o pagamento pelo Asaas).
// Use APP_URL no .env para fixar (ex.: https://old-car.free.nf); sem ela, é montado a partir do pedido.
function url_base(): string
{
    $fixa = rtrim(app_env('APP_URL'), '/');
    if ($fixa !== '') {
        return $fixa;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
        || (string)($_SERVER['SERVER_PORT'] ?? '') === '443';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

function moeda($valor, bool $centavos = false): string
{
    return 'R$ ' . number_format((float)$valor, $centavos ? 2 : 0, ',', '.');
}

// Valor resumido para números grandes em cartões: R$ 15,9 mi / R$ 520 mil
function moedaCurta($valor): string
{
    $v = (float)$valor;
    if ($v >= 1000000) {
        return 'R$ ' . number_format($v / 1000000, 1, ',', '.') . ' mi';
    }
    if ($v >= 10000) {
        return 'R$ ' . number_format($v / 1000, 0, ',', '.') . ' mil';
    }
    return moeda($v);
}

function km($valor): string
{
    return ($valor === null || $valor === '') ? '' : number_format((int)$valor, 0, ',', '.') . ' km';
}

function plural(int $n, string $um, string $varios): string
{
    return $n . ' ' . ($n === 1 ? $um : $varios);
}

function dataBr(?string $data, bool $comHora = false): string
{
    if (!$data) {
        return '-';
    }
    $t = strtotime($data);
    return $t ? date($comHora ? 'd/m/Y H:i' : 'd/m/Y', $t) : '-';
}

// Fotos da Wikimedia Commons vêm em 1280 px; para cards e miniaturas pedimos um tamanho menor
// do próprio servidor de miniaturas (larguras padrão: 330, 500, 960, 1280).
function foto(?string $url, int $largura = 960): string
{
    $url = trim((string)$url);
    if ($url === '') {
        return 'public/assets/img/placeholder-carro.svg';
    }
    if (strpos($url, 'upload.wikimedia.org/') !== false && strpos($url, '/1280px-') !== false) {
        $permitidas = [330, 500, 960, 1280];
        $w = 1280;
        foreach ($permitidas as $p) {
            if ($p >= $largura) { $w = $p; break; }
        }
        return str_replace('/1280px-', '/' . $w . 'px-', $url);
    }
    return $url;
}

function imgVeiculo(array $veiculo, int $largura = 960): string
{
    return foto($veiculo['imagem'] ?? '', $largura);
}

function rotuloStatusVeiculo(?string $status): string
{
    $mapa = ['disponivel' => 'Disponível', 'reservado' => 'Reservado', 'vendido' => 'Vendido'];
    return $mapa[$status ?? ''] ?? '-';
}

function classeStatusVeiculo(?string $status): string
{
    $mapa = ['disponivel' => 'ok', 'reservado' => 'warn', 'vendido' => 'off'];
    return $mapa[$status ?? ''] ?? 'off';
}

function rotuloStatusInteresse(?string $status): string
{
    $mapa = ['interesse' => 'Novo interesse', 'negociacao' => 'Em negociação', 'vendido' => 'Vendido', 'cancelado' => 'Cancelado'];
    return $mapa[$status ?? ''] ?? '-';
}

function classeStatusInteresse(?string $status): string
{
    $mapa = ['interesse' => 'info', 'negociacao' => 'warn', 'vendido' => 'ok', 'cancelado' => 'off'];
    return $mapa[$status ?? ''] ?? 'off';
}

function rotuloStatusVenda(?string $status): string
{
    return $status === 'cancelada' ? 'Cancelada' : 'Concluída';
}

function classeStatusVenda(?string $status): string
{
    return $status === 'cancelada' ? 'off' : 'ok';
}

function rotuloStatusCliente(?string $status): string
{
    $mapa = ['novo' => 'Novo', 'em_negociacao' => 'Em negociação', 'comprou' => 'Comprou', 'perdido' => 'Perdido'];
    return $mapa[$status ?? ''] ?? '-';
}

function classeStatusCliente(?string $status): string
{
    $mapa = ['novo' => 'info', 'em_negociacao' => 'warn', 'comprou' => 'ok', 'perdido' => 'off'];
    return $mapa[$status ?? ''] ?? 'off';
}

function chatHora(?string $data): string
{
    $t = $data ? strtotime($data) : false;
    if (!$t) {
        return '';
    }
    return date('Y-m-d', $t) === date('Y-m-d') ? date('H:i', $t) : date('d/m H:i', $t);
}

// Ícones de traço (24x24), sempre decorativos: o texto ao lado ou o aria-label do botão dá o nome.
function icone(string $nome): string
{
    static $p = [
        'seta'      => '<path d="M4 12h15M13 6l6 6-6 6"/>',
        'seta-esq'  => '<path d="M20 12H5M11 6l-6 6 6 6"/>',
        'busca'     => '<circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2"/>',
        'coracao'   => '<path d="M12 20s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.4a4.3 4.3 0 0 1 7.5 2.4C19.5 15.4 12 20 12 20z"/>',
        'chat'      => '<path d="M4 6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5v8a2.5 2.5 0 0 1-2.5 2.5H10l-4.5 3.5V17A2.5 2.5 0 0 1 4 14.5z"/><path d="M8.5 9.5h7M8.5 12.5h4"/>',
        'enviar'    => '<path d="M4 12l16-8-6 16-2.5-6.5z"/><path d="M11.5 13.5L20 4"/>',
        'fechar'    => '<path d="M6 6l12 12M18 6L6 18"/>',
        'menu'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'filtro'    => '<path d="M4 6h16M7 12h10M10 18h4"/>',
        'check'     => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'escudo'    => '<path d="M12 3l7.5 3v5.5c0 4.6-3.2 8.2-7.5 9.5-4.3-1.3-7.5-4.9-7.5-9.5V6z"/><path d="M8.8 12.2l2.3 2.3 4.3-4.6"/>',
        'calc'      => '<rect x="5" y="3" width="14" height="18" rx="2.5"/><path d="M8.5 7.5h7M8.5 12h.01M12 12h.01M15.5 12h.01M8.5 15.5h.01M12 15.5h.01M15.5 15.5h.01"/>',
        'camera'    => '<path d="M4 8.5A2.5 2.5 0 0 1 6.5 6h1.6l1.5-2h4.8l1.5 2h1.6A2.5 2.5 0 0 1 20 8.5v8a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 16.5z"/><circle cx="12" cy="12.5" r="3.5"/>',
        'lista'     => '<path d="M9 6h11M9 12h11M9 18h11M4.5 6h.01M4.5 12h.01M4.5 18h.01"/>',
        'pin'       => '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/>',
        'usuario'   => '<circle cx="12" cy="8.5" r="3.8"/><path d="M4.5 20c1.3-3.6 4.2-5.4 7.5-5.4s6.2 1.8 7.5 5.4"/>',
        'sair'      => '<path d="M14 4h3.5A2.5 2.5 0 0 1 20 6.5v11a2.5 2.5 0 0 1-2.5 2.5H14"/><path d="M10 16l-4-4 4-4M6 12h10"/>',
        'sino'      => '<path d="M6.5 16V11a5.5 5.5 0 0 1 11 0v5l1.5 2H5z"/><path d="M10 20.5a2.2 2.2 0 0 0 4 0"/>',
        'painel'    => '<rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="4.5" rx="1.5"/><rect x="13" y="10.5" width="7" height="9.5" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/>',
        'carro'     => '<path d="M3.5 16.5h17M5 16.5V13l1.8-4.2A2 2 0 0 1 8.6 7.5h6.8a2 2 0 0 1 1.8 1.3L19 13v3.5"/><circle cx="7.5" cy="16.5" r="1.8"/><circle cx="16.5" cy="16.5" r="1.8"/><path d="M5 13h14"/>',
        'pessoas'   => '<circle cx="9" cy="8.5" r="3.3"/><path d="M3 19.5c.9-3.1 3.2-4.7 6-4.7s5.1 1.6 6 4.7"/><path d="M15.5 5.6a3.3 3.3 0 0 1 0 6M17.5 14.9c1.6.6 2.8 2.1 3.5 4.6"/>',
        'caixa'     => '<path d="M4 8l8-4 8 4v8l-8 4-8-4z"/><path d="M4 8l8 4 8-4M12 12v8"/>',
        'cifrao'    => '<path d="M12 3v18M16.5 7.5c-.8-1.3-2.5-2-4.5-2-2.5 0-4.3 1.3-4.3 3.2 0 4.4 9 2.4 9 6.7 0 2-1.9 3.3-4.6 3.3-2.1 0-3.9-.8-4.6-2.2"/>',
        'grafico'   => '<path d="M4 20V4M4 20h16"/><path d="M7.5 15l3.5-4 3 2.5 5-6.5"/>',
        'tag'       => '<path d="M3.5 12.5V4.5a1 1 0 0 1 1-1h8l8 8-9 9z"/><circle cx="8.3" cy="8.3" r="1.5"/>',
        'editar'    => '<path d="M15.5 4.5l4 4L9 19H5v-4z"/><path d="M13.5 6.5l4 4"/>',
        'lixo'      => '<path d="M4.5 7h15M9.5 7V4.5h5V7M6.5 7l1 13h9l1-13"/>',
        'play'      => '<path d="M8 5.5v13l11-6.5z"/>',
        'pausa'     => '<path d="M8 5v14M16 5v14"/>',
        'link'      => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'olho'      => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/>',
        'relogio'   => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'velocimetro' => '<path d="M4.5 17.5a8.5 8.5 0 1 1 15 0"/><path d="M12 13l4-4.5"/><circle cx="12" cy="13.5" r="1.3"/>',
        'engrenagem' => '<circle cx="12" cy="12" r="3"/><path d="M12 3.5v2.3M12 18.2v2.3M3.5 12h2.3M18.2 12h2.3M6 6l1.6 1.6M16.4 16.4L18 18M6 18l1.6-1.6M16.4 7.6L18 6"/>',
        'gota'      => '<path d="M12 3.5s6 6.4 6 10.8a6 6 0 0 1-12 0C6 9.9 12 3.5 12 3.5z"/>',
        'cor'       => '<circle cx="12" cy="12" r="8.5"/><circle cx="8.5" cy="10" r="1.2"/><circle cx="12" cy="7.5" r="1.2"/><circle cx="15.5" cy="10" r="1.2"/><path d="M12 20.5c-1.5 0-2-1.2-1.5-2.3.6-1.4 2.5-1.2 3.5-2"/>',
        'calendario' => '<rect x="4" y="5.5" width="16" height="14.5" rx="2"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/>',
        'bandeira'  => '<path d="M5.5 21V4M5.5 4.5h11l-2 4 2 4h-11"/>',
        'porta'     => '<path d="M6 20.5V5.5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v15"/><path d="M4 20.5h16M14 12.5h.01"/>',
        'expandir'  => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
        'whats'     => '<path d="M5 19l1.2-3.6A7.5 7.5 0 1 1 9 18z"/>',
    ];
    $d = $p[$nome] ?? $p['seta'];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $d . '</svg>';
}

// Quatro fotos de carros disponíveis para a tela de login (decoração)
function fotosVitrine(int $n = 4): array
{
    try {
        require_once __DIR__ . '/../models/produto.php';
        $fotos = [];
        foreach ((new Produto())->destaques($n) as $v) {
            $fotos[] = ['src' => imgVeiculo($v, 500), 'nome' => $v['nome']];
        }
        return $fotos;
    } catch (Throwable $e) {
        return [];
    }
}

// Token próprio do bate-papo (enviado nas requisições ajax do chat)
function chat_csrf(): string
{
    if (empty($_SESSION['chat_csrf'])) {
        $_SESSION['chat_csrf'] = bin2hex(random_bytes(16));
    }
    return (string)$_SESSION['chat_csrf'];
}

function chat_csrf_valido(string $t): bool
{
    return !empty($_SESSION['chat_csrf']) && hash_equals((string)$_SESSION['chat_csrf'], $t);
}

// Responde JSON e encerra
function json_saida(array $dados, int $codigo = 200): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

// Converte valores digitados no formato brasileiro ("520.000", "1.250,50", "980") em número
function numero_br($valor): float
{
    $s = preg_replace('/[^\d,.\-]/', '', trim((string)$valor));
    if ($s === '' || $s === '-') {
        return 0.0;
    }
    if (strpos($s, ',') !== false) {
        $s = str_replace(['.', ','], ['', '.'], $s);
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
        $s = str_replace('.', '', $s);
    }
    return is_numeric($s) ? (float)$s : 0.0;
}
