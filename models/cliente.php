<?php
require_once __DIR__ . '/../config/db.php';

class Cliente
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    public function listarTodos(): array
    {
        $sql = "SELECT cl.*, c.marca, c.modelo
                FROM clientes cl
                LEFT JOIN carros c ON c.id_carro = cl.id_carro_interesse
                ORDER BY cl.data_cadastro DESC";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conn->prepare("SELECT * FROM clientes WHERE id_cliente = :id");
        $stmt->execute(['id' => $id]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    public function registrar(
        string $nome,
        ?string $cpf,
        ?string $endereco,
        ?string $celular,
        ?string $email,
        ?int $idCarroInteresse,
        string $status
    ): bool {
        $sql = "INSERT INTO clientes (nome, cpf, endereco, celular, email, id_carro_interesse, status)
                VALUES (:nome, :cpf, :endereco, :celular, :email, :carro, :status)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            'nome'     => $nome,
            'cpf'      => $cpf,
            'endereco' => $endereco,
            'celular'  => $celular,
            'email'    => $email,
            'carro'    => $idCarroInteresse,
            'status'   => $status
        ]);
    }

    public function atualizar(
        int $id,
        string $nome,
        ?string $endereco,
        ?string $celular,
        ?string $email,
        ?int $idCarroInteresse,
        string $status
    ): bool {
        $sql = "UPDATE clientes SET
                    nome = :nome,
                    endereco = :endereco,
                    celular = :celular,
                    email = :email,
                    id_carro_interesse = :carro,
                    status = :status
                WHERE id_cliente = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            'id'       => $id,
            'nome'     => $nome,
            'endereco' => $endereco,
            'celular'  => $celular,
            'email'    => $email,
            'carro'    => $idCarroInteresse,
            'status'   => $status
        ]);
    }

    public function buscarPorEmail(string $email): ?array
    {
        $stmt = $this->conn->prepare("SELECT * FROM clientes WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    // "Tenho interesse": cria (ou atualiza) o cliente ligado ao e-mail do usuário logado
    public function registrarInteresse(string $nome, string $email, int $idCarro): void
    {
        $existente = $this->buscarPorEmail($email);
        if ($existente) {
            $novoStatus = ($existente['status'] === 'perdido') ? 'novo' : $existente['status'];
            $stmt = $this->conn->prepare(
                "UPDATE clientes SET id_carro_interesse = :carro, status = :status WHERE id_cliente = :id"
            );
            $stmt->execute(['carro' => $idCarro, 'status' => $novoStatus, 'id' => $existente['id_cliente']]);
            return;
        }
        $this->registrar($nome, null, null, null, $email, $idCarro, 'novo');
    }

    // Venda concluída: o cliente passa a constar como "comprou"
    public function marcarComprou(int $id): bool
    {
        $stmt = $this->conn->prepare("UPDATE clientes SET status = 'comprou' WHERE id_cliente = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function deletar(int $id): bool
    {
        $stmt = $this->conn->prepare("DELETE FROM clientes WHERE id_cliente = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function total(): int
    {
        return (int)$this->conn->query("SELECT COUNT(*) FROM clientes")->fetchColumn();
    }
}
