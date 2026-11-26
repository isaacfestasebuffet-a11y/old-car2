<?php
require_once __DIR__ . '/../config/db.php';

class Categoria
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    public function listarTodas(): array
    {
        return $this->conn->query(
            "SELECT cat.id, cat.nome, cat.slug, cat.descricao, cat.ativo,
                    (SELECT COUNT(*) FROM carros c WHERE c.id_categoria = cat.id) AS total_carros
             FROM categoria cat ORDER BY cat.id"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarAtivas(): array
    {
        return $this->conn->query("SELECT id, nome, slug, descricao FROM categoria WHERE ativo = 1 ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conn->prepare("SELECT id, nome, slug, descricao, ativo FROM categoria WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function inserir(string $nome, ?string $descricao): int
    {
        $stmt = $this->conn->prepare("INSERT INTO categoria (nome, slug, descricao, ativo) VALUES (:n, :s, :d, 1)");
        $stmt->execute(['n' => $nome, 's' => $this->slugUnico($nome), 'd' => $descricao]);
        return (int)$this->conn->lastInsertId();
    }

    public function atualizar(int $id, string $nome, ?string $descricao): void
    {
        $stmt = $this->conn->prepare("UPDATE categoria SET nome = :n, descricao = :d WHERE id = :id");
        $stmt->execute(['id' => $id, 'n' => $nome, 'd' => $descricao]);
    }

    public function setAtivo(int $id, bool $ativo): void
    {
        $stmt = $this->conn->prepare("UPDATE categoria SET ativo = :a WHERE id = :id");
        $stmt->execute(['id' => $id, 'a' => $ativo ? 1 : 0]);
    }

    private function slugUnico(string $nome): string
    {
        $base = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nome) ?: $nome), '-')) ?: 'categoria';
        $slug = $base;
        $n = 2;
        $chk = $this->conn->prepare("SELECT COUNT(*) FROM categoria WHERE slug = :s");
        while (true) {
            $chk->execute(['s' => $slug]);
            if ((int)$chk->fetchColumn() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $n++;
        }
    }
}
