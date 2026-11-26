<?php
require_once __DIR__ . '/../config/db.php';

/**
 * Interesses dos usuários em veículos.
 * Status: interesse -> negociacao -> vendido | cancelado
 */
class Interesse
{
    public const STATUS = ['interesse', 'negociacao', 'vendido', 'cancelado'];

    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    // Registra o interesse. Devolve ['status' => 'ok'|'existe', 'id' => id_interesse]
    public function registrar(int $idUsuario, int $idCarro): array
    {
        $aberto = $this->abertoDoUsuario($idUsuario, $idCarro);
        if ($aberto) {
            return ['status' => 'existe', 'id' => (int)$aberto['id_interesse']];
        }

        $ins = $this->conn->prepare(
            "INSERT INTO interesses (id_usuario, id_carro, status) VALUES (:u, :c, 'interesse')"
        );
        $ins->execute([':u' => $idUsuario, ':c' => $idCarro]);
        return ['status' => 'ok', 'id' => (int)$this->conn->lastInsertId()];
    }

    // O usuário já tem um interesse em aberto neste veículo?
    public function temAberto(int $idUsuario, int $idCarro): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM interesses
             WHERE id_usuario = :u AND id_carro = :c AND status IN ('interesse','negociacao')"
        );
        $stmt->execute([':u' => $idUsuario, ':c' => $idCarro]);
        return (int)$stmt->fetchColumn() > 0;
    }

    // Interesse em aberto do usuário neste veículo (para mostrar o bate-papo na página do carro)
    public function abertoDoUsuario(int $idUsuario, int $idCarro): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT id_interesse, status, data_interesse FROM interesses
             WHERE id_usuario = :u AND id_carro = :c AND status IN ('interesse','negociacao')
             ORDER BY id_interesse DESC LIMIT 1"
        );
        $stmt->execute([':u' => $idUsuario, ':c' => $idCarro]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    // Interesses de um usuário (área "Meus interesses")
    public function listarPorUsuario(int $idUsuario): array
    {
        $stmt = $this->conn->prepare(
            "SELECT i.*, c.nome, c.marca, c.modelo, c.ano, c.preco, c.imagem, c.sku,
                    (SELECT COUNT(*) FROM mensagens m WHERE m.id_interesse = i.id_interesse) AS total_mensagens
             FROM interesses i
             JOIN carros c ON c.id_carro = i.id_carro
             WHERE i.id_usuario = :u
             ORDER BY i.data_interesse DESC, i.id_interesse DESC"
        );
        $stmt->execute([':u' => $idUsuario]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Todos os interesses (área administrativa), os em aberto primeiro
    public function listarTodos(): array
    {
        $sql = "SELECT i.*, u.nome AS nome_usuario, u.email AS email_usuario,
                       c.nome AS nome_carro, c.marca, c.modelo, c.ano, c.preco, c.sku, c.imagem,
                       (SELECT COUNT(*) FROM mensagens m WHERE m.id_interesse = i.id_interesse AND m.remetente = 'usuario' AND m.lida = 0) AS nao_lidas
                FROM interesses i
                JOIN usuario u ON u.id = i.id_usuario
                JOIN carros c ON c.id_carro = i.id_carro
                ORDER BY (i.status IN ('interesse','negociacao')) DESC, i.data_interesse DESC, i.id_interesse DESC";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function atualizarStatus(int $id, string $status): bool
    {
        if (!in_array($status, self::STATUS, true)) {
            return false;
        }
        $stmt = $this->conn->prepare("UPDATE interesses SET status = :s WHERE id_interesse = :id");
        return $stmt->execute([':s' => $status, ':id' => $id]);
    }

    // O próprio usuário pode cancelar um interesse em aberto
    public function cancelarDoUsuario(int $id, int $idUsuario): bool
    {
        $stmt = $this->conn->prepare(
            "UPDATE interesses SET status = 'cancelado'
             WHERE id_interesse = :id AND id_usuario = :u AND status IN ('interesse','negociacao')"
        );
        $stmt->execute([':id' => $id, ':u' => $idUsuario]);
        return $stmt->rowCount() > 0;
    }

    // Quando o carro é vendido: o interesse do comprador vira "vendido" e os demais "cancelado"
    public function fecharPorVenda(int $idCarro, ?string $emailComprador): void
    {
        if ($emailComprador) {
            $u = $this->conn->prepare("SELECT id FROM usuario WHERE email = :e LIMIT 1");
            $u->execute([':e' => $emailComprador]);
            $idUsuario = $u->fetchColumn();
            if ($idUsuario) {
                $this->conn->prepare(
                    "UPDATE interesses SET status = 'vendido'
                     WHERE id_carro = :c AND id_usuario = :u AND status IN ('interesse','negociacao')"
                )->execute([':c' => $idCarro, ':u' => (int)$idUsuario]);
            }
        }
        $this->conn->prepare(
            "UPDATE interesses SET status = 'cancelado'
             WHERE id_carro = :c AND status IN ('interesse','negociacao')"
        )->execute([':c' => $idCarro]);
    }

    // Últimos interesses (cartão do dashboard)
    public function recentes(int $limite = 6): array
    {
        return array_slice($this->listarTodos(), 0, max(1, $limite));
    }

    // Interesses em aberto (badge de notificação no topo do painel)
    public function contarAbertos(): int
    {
        return (int)$this->conn->query(
            "SELECT COUNT(*) FROM interesses WHERE status IN ('interesse','negociacao')"
        )->fetchColumn();
    }
}
