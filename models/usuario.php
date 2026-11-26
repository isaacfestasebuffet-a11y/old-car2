<?php
require_once __DIR__ . '/../config/db.php';

class Usuario
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    public function buscarPorEmail(string $email)
    {
        $stmt = $this->conn->prepare("SELECT * FROM usuario WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch();
    }

    // O perfil padrão é sempre 'usuario'. O cadastro público nunca cria admin.
    // Retorna o ID do novo usuário (para já logar em seguida sem nova consulta).
    public function cadastrar(string $nome, string $email, string $senha_hash, string $perfil = 'usuario', int $ativo = 1): int
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO usuario (nome, email, senha, perfil, ativo)
             VALUES (:nome, :email, :senha, :perfil, :ativo)"
        );
        $stmt->execute([
            ':nome'   => $nome,
            ':email'  => $email,
            ':senha'  => $senha_hash,
            ':perfil' => $perfil,
            ':ativo'  => $ativo
        ]);
        return (int)$this->conn->lastInsertId();
    }
}
