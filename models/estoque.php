<?php
require_once __DIR__ . '/../config/db.php';

/**
 * Model de estoque. Uma "entrada" no sistema é o registro da compra de um
 * carro, que passa a existir como um item disponível na tabela `estoque`.
 * Quando o carro é vendido, o mesmo registro é atualizado (não é apagado),
 * preservando o histórico de compra e venda daquele item.
 */
class Estoque
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    public function registrarEntrada(int $id_carro, float $preco_compra, string $data): bool
    {
        $sql = "INSERT INTO estoque (id_carro, status_veiculo, preco_compra, data_entrada)
                VALUES (:carro, 'disponivel', :preco_compra, :data)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            'carro'        => $id_carro,
            'preco_compra' => $preco_compra,
            'data'         => $data
        ]);
    }

    public function listarTodas(): array
    {
        $sql = "SELECT e.*, c.nome, c.sku, c.marca, c.modelo, c.ano, c.n_chassi, c.imagem, c.preco
                FROM estoque e
                JOIN carros c ON e.id_carro = c.id_carro
                ORDER BY e.data_entrada DESC, e.id_estoque DESC";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Marca como vendido o registro de estoque mais antigo ainda disponível para o carro informado
    public function marcarComoVendido(int $id_carro, float $preco_venda): bool
    {
        $sql = "UPDATE estoque
                SET status_veiculo = 'vendido', preco_venda = :preco_venda, data_saida = CURDATE()
                WHERE id_carro = :carro AND status_veiculo = 'disponivel'
                ORDER BY data_entrada ASC
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            'carro'       => $id_carro,
            'preco_venda' => $preco_venda
        ]) && $stmt->rowCount() > 0;
    }

    // Cancelamento de venda: o carro volta a ficar disponível
    public function reabrirVenda(int $id_carro): bool
    {
        $sql = "UPDATE estoque
                SET status_veiculo = 'disponivel', preco_venda = NULL, data_saida = NULL
                WHERE id_carro = :carro AND status_veiculo = 'vendido'
                ORDER BY id_estoque DESC
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['carro' => $id_carro]);
        return $stmt->rowCount() > 0;
    }

    // Existe algum registro disponível para este carro?
    public function temDisponivel(int $id_carro): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM estoque WHERE id_carro = :carro AND status_veiculo = 'disponivel'"
        );
        $stmt->execute(['carro' => $id_carro]);
        return (int)$stmt->fetchColumn() > 0;
    }

    // Quantidade de veículos por status (gráfico do dashboard)
    public function contarPorStatus(): array
    {
        $rows = $this->conn->query(
            "SELECT status_veiculo, COUNT(*) AS qtd FROM estoque GROUP BY status_veiculo"
        )->fetchAll(PDO::FETCH_KEY_PAIR);
        return [
            'disponivel' => (int)($rows['disponivel'] ?? 0),
            'reservado'  => (int)($rows['reservado'] ?? 0),
            'vendido'    => (int)($rows['vendido'] ?? 0),
        ];
    }

    public function contarDisponiveis(): int
    {
        return (int)$this->conn->query(
            "SELECT COUNT(*) FROM estoque WHERE status_veiculo = 'disponivel'"
        )->fetchColumn();
    }

    // 🔹 Total de veículos já vendidos (para o card "Veículos Vendidos")
    public function contarVendidos(): int
    {
        return (int)$this->conn->query(
            "SELECT COUNT(*) FROM estoque WHERE status_veiculo = 'vendido'"
        )->fetchColumn();
    }

    public function contarEntradasMes(int $mes, int $ano): int
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) FROM estoque WHERE MONTH(data_entrada) = :mes AND YEAR(data_entrada) = :ano"
        );
        $stmt->execute(['mes' => $mes, 'ano' => $ano]);
        return (int)$stmt->fetchColumn();
    }

    // Quantidade de entradas por mês nos últimos $meses meses (para o gráfico do dashboard)
    public function entradasPorMesUltimos(int $meses = 6): array
    {
        $meses = max(1, (int)$meses);
        $sql = "SELECT DATE_FORMAT(data_entrada, '%Y-%m') as mes, COUNT(*) as qtd
                FROM estoque
                WHERE data_entrada >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL " . ($meses - 1) . " MONTH), '%Y-%m-01')
                GROUP BY mes
                ORDER BY mes ASC";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
}
