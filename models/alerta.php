<?php
require_once __DIR__ . '/../config/db.php';

/**
 * Alertas de chegada: o visitante deixa o e-mail para saber quando entrar
 * um clássico de uma categoria (ou de qualquer categoria, se id_categoria for nulo).
 */
class Alerta
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    // Retorna 'ok' (novo) ou 'existe' (o mesmo e-mail já pediu esta categoria)
    public function cadastrar(string $email, ?int $idCategoria): string
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM alertas WHERE email = :e AND " . ($idCategoria ? "id_categoria = :c" : "id_categoria IS NULL")
        );
        $stmt->execute($idCategoria ? ['e' => $email, 'c' => $idCategoria] : ['e' => $email]);
        if ((int)$stmt->fetchColumn() > 0) {
            return 'existe';
        }
        $this->conn->prepare("INSERT INTO alertas (email, id_categoria) VALUES (:e, :c)")
            ->execute(['e' => $email, 'c' => $idCategoria]);
        return 'ok';
    }

    public function listarTodos(): array
    {
        return $this->conn->query(
            "SELECT a.*, COALESCE(c.nome, 'Todas as categorias') AS categoria_nome
             FROM alertas a LEFT JOIN categoria c ON c.id = a.id_categoria
             ORDER BY a.data_cadastro DESC, a.id_alerta DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function excluir(int $id): bool
    {
        $stmt = $this->conn->prepare("DELETE FROM alertas WHERE id_alerta = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function total(): int
    {
        return (int)$this->conn->query("SELECT COUNT(*) FROM alertas")->fetchColumn();
    }
}
