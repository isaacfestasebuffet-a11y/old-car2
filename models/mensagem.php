<?php
require_once __DIR__ . '/../config/db.php';

/**
 * Bate-papo entre o cliente e a equipe. Cada conversa pertence a um interesse
 * (cliente + veículo). Uma mensagem fica "não lida" até o outro lado abrir a conversa.
 */
class Mensagem
{
    public const MAX_TEXTO = 1000;

    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    // Dados do interesse + cliente + veículo (cabeçalho da conversa). Null se não existir.
    public function conversa(int $idInteresse): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT i.id_interesse, i.id_usuario, i.status,
                    u.nome AS nome_usuario, u.email AS email_usuario,
                    c.id_carro, c.nome AS nome_carro, c.marca, c.modelo, c.ano, c.preco, c.imagem
             FROM interesses i
             JOIN usuario u ON u.id = i.id_usuario
             JOIN carros c ON c.id_carro = i.id_carro
             WHERE i.id_interesse = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $idInteresse]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    // Mensagens da conversa com id maior que $apos (0 = todas), da mais antiga para a mais nova
    public function listar(int $idInteresse, int $apos = 0): array
    {
        $stmt = $this->conn->prepare(
            "SELECT id_mensagem, remetente, texto, data_envio
             FROM mensagens
             WHERE id_interesse = :i AND id_mensagem > :a
             ORDER BY id_mensagem ASC"
        );
        $stmt->execute([':i' => $idInteresse, ':a' => $apos]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Grava a mensagem e devolve a linha criada (ou null se o texto for inválido)
    public function enviar(int $idInteresse, string $remetente, int $idAutor, string $texto): ?array
    {
        $texto = trim($texto);
        if ($texto === '' || !in_array($remetente, ['usuario', 'admin'], true)) {
            return null;
        }
        if (mb_strlen($texto) > self::MAX_TEXTO) {
            $texto = mb_substr($texto, 0, self::MAX_TEXTO);
        }
        $stmt = $this->conn->prepare(
            "INSERT INTO mensagens (id_interesse, remetente, id_autor, texto) VALUES (:i, :r, :a, :t)"
        );
        $stmt->execute([':i' => $idInteresse, ':r' => $remetente, ':a' => $idAutor, ':t' => $texto]);
        $id = (int)$this->conn->lastInsertId();

        $sel = $this->conn->prepare("SELECT id_mensagem, remetente, texto, data_envio FROM mensagens WHERE id_mensagem = :id");
        $sel->execute([':id' => $id]);
        $row = $sel->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    // Marca como lidas as mensagens que o OUTRO lado enviou.
    // $leitor = 'admin' lê as do cliente; $leitor = 'usuario' lê as da equipe.
    public function marcarLidas(int $idInteresse, string $leitor): void
    {
        $doOutro = $leitor === 'admin' ? 'usuario' : 'admin';
        $this->conn->prepare(
            "UPDATE mensagens SET lida = 1 WHERE id_interesse = :i AND remetente = :r AND lida = 0"
        )->execute([':i' => $idInteresse, ':r' => $doOutro]);
    }

    // Respostas da equipe ainda não lidas por um cliente (total, para o selo no menu do site)
    public function naoLidasUsuario(int $idUsuario): int
    {
        return array_sum($this->naoLidasPorInteresse($idUsuario));
    }

    // Mensagens de clientes ainda não lidas pela equipe (total)
    public function contarNaoLidasAdmin(): int
    {
        return (int)$this->conn->query(
            "SELECT COUNT(*) FROM mensagens WHERE remetente = 'usuario' AND lida = 0"
        )->fetchColumn();
    }

    // Respostas da equipe ainda não lidas, por interesse de um cliente: [id_interesse => quantidade]
    public function naoLidasPorInteresse(int $idUsuario): array
    {
        $stmt = $this->conn->prepare(
            "SELECT m.id_interesse, COUNT(*) AS qtd
             FROM mensagens m
             JOIN interesses i ON i.id_interesse = m.id_interesse
             WHERE i.id_usuario = :u AND m.remetente = 'admin' AND m.lida = 0
             GROUP BY m.id_interesse"
        );
        $stmt->execute([':u' => $idUsuario]);
        $mapa = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $mapa[(int)$r['id_interesse']] = (int)$r['qtd'];
        }
        return $mapa;
    }

    // Conversas (só as que têm mensagens) para a equipe: com não lidas primeiro, depois as mais recentes
    public function conversasAdmin(int $limite = 100): array
    {
        $limite = max(1, min(500, $limite));
        $sql = "SELECT i.id_interesse, i.status,
                       u.nome AS nome_usuario, u.email AS email_usuario,
                       c.nome AS nome_carro, c.imagem,
                       m.texto AS ultima_texto, m.data_envio AS ultima_data, m.remetente AS ultima_remetente,
                       (SELECT COUNT(*) FROM mensagens x
                         WHERE x.id_interesse = i.id_interesse AND x.remetente = 'usuario' AND x.lida = 0) AS nao_lidas
                FROM interesses i
                JOIN usuario u ON u.id = i.id_usuario
                JOIN carros c ON c.id_carro = i.id_carro
                JOIN mensagens m ON m.id_mensagem = (SELECT MAX(y.id_mensagem) FROM mensagens y WHERE y.id_interesse = i.id_interesse)
                ORDER BY (CASE WHEN (SELECT COUNT(*) FROM mensagens z
                                      WHERE z.id_interesse = i.id_interesse AND z.remetente = 'usuario' AND z.lida = 0) > 0
                               THEN 0 ELSE 1 END) ASC,
                         m.data_envio DESC, m.id_mensagem DESC
                LIMIT " . $limite;
        $linhas = $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($linhas as &$l) {
            $l['ultima_texto'] = mensagem_resumo($l['ultima_texto']);   // proposta de compra não mostra o marcador
        }
        unset($l);
        return $linhas;
    }

    // Resumo para o sino de notificações da equipe: total de não lidas + últimas conversas
    public function resumoAdmin(int $limite = 5): array
    {
        $itens = [];
        foreach ($this->conversasAdmin($limite) as $c) {
            $t = trim((string)$c['ultima_texto']);
            if (mb_strlen($t) > 70) {
                $t = mb_substr($t, 0, 70) . '...';
            }
            $itens[] = [
                'id'       => (int)$c['id_interesse'],
                'nome'     => (string)$c['nome_usuario'],
                'carro'    => (string)$c['nome_carro'],
                'texto'    => $t,
                'quando'   => dataBr($c['ultima_data'], true),
                'naoLidas' => (int)$c['nao_lidas'],
                'deMim'    => $c['ultima_remetente'] === 'admin',
            ];
        }
        return ['naoLidas' => $this->contarNaoLidasAdmin(), 'itens' => $itens];
    }
}
