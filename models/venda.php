<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/estoque.php';

/**
 * Vendas. Cada venda tem status:
 *  - concluida: conta no faturamento e o veículo fica como "vendido"
 *  - cancelada: não conta no faturamento e o veículo volta a ficar disponível
 */
class Venda
{
    public const STATUS = ['concluida', 'cancelada'];

    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    public function registrar(int $id_usuario, int $id_cliente, int $id_carro, float $valor, string $data): bool
    {
        $sql = "INSERT INTO vendas (id_usuario, id_cliente, id_carro, valor, data_venda, status)
                VALUES (:usuario, :cliente, :carro, :valor, :data, 'concluida')";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            'usuario' => $id_usuario,
            'cliente' => $id_cliente,
            'carro'   => $id_carro,
            'valor'   => $valor,
            'data'    => $data
        ]);
    }

    // Todas as vendas (com cliente, veículo e vendedor)
    public function listarTodas(): array
    {
        $sql = "SELECT v.*, c.nome AS nome_cliente, c.email AS email_cliente,
                       car.nome AS nome_carro, car.marca, car.modelo, car.sku, u.nome AS nome_vendedor
                FROM vendas v
                JOIN clientes c ON v.id_cliente = c.id_cliente
                JOIN carros car ON v.id_carro = car.id_carro
                LEFT JOIN usuario u ON v.id_usuario = u.id
                ORDER BY v.data_venda DESC, v.id_venda DESC";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Vendas concluídas em um período (relatório)
    public function buscarVendasPorPeriodo(string $inicio, string $fim): array
    {
        $sql = "SELECT v.*, c.nome AS nome_cliente, car.marca, car.modelo
                FROM vendas v
                JOIN clientes c ON v.id_cliente = c.id_cliente
                JOIN carros car ON v.id_carro = car.id_carro
                WHERE v.status = 'concluida' AND v.data_venda BETWEEN :inicio AND :fim
                ORDER BY v.data_venda DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['inicio' => $inicio, 'fim' => $fim]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function calcularTotalMensal(int $mes, int $ano): float
    {
        $sql = "SELECT SUM(valor) as total FROM vendas
                WHERE status = 'concluida' AND MONTH(data_venda) = :mes AND YEAR(data_venda) = :ano";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['mes' => $mes, 'ano' => $ano]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return (float)($res['total'] ?? 0);
    }

    public function contarMensal(int $mes, int $ano): int
    {
        $sql = "SELECT COUNT(*) FROM vendas
                WHERE status = 'concluida' AND MONTH(data_venda) = :mes AND YEAR(data_venda) = :ano";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['mes' => $mes, 'ano' => $ano]);
        return (int)$stmt->fetchColumn();
    }

    // Faturamento e quantidade por mês nos últimos $meses meses, incluindo o mês atual
    // (gráficos do dashboard)
    public function vendasPorMesUltimos(int $meses = 6): array
    {
        $meses = max(1, (int)$meses);
        $sql = "SELECT DATE_FORMAT(data_venda, '%Y-%m') as mes, SUM(valor) as total, COUNT(*) as qtd
                FROM vendas
                WHERE status = 'concluida'
                  AND data_venda >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL " . ($meses - 1) . " MONTH), '%Y-%m-01')
                GROUP BY mes
                ORDER BY mes ASC";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->conn->prepare("SELECT * FROM vendas WHERE id_venda = :id");
        $stmt->execute(['id' => $id]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    // Atualiza o status e mantém o estoque coerente.
    // Retorna: 'ok' | 'igual' | 'invalido' | 'inexistente' | 'indisponivel' | 'erro'
    public function atualizarStatus(int $id, string $status): string
    {
        if (!in_array($status, self::STATUS, true)) {
            return 'invalido';
        }
        $venda = $this->buscarPorId($id);
        if (!$venda) {
            return 'inexistente';
        }
        if ($venda['status'] === $status) {
            return 'igual';
        }

        $estoque = new Estoque();
        $idCarro = (int)$venda['id_carro'];

        try {
            $this->conn->beginTransaction();

            if ($status === 'cancelada') {
                if (!$estoque->reabrirVenda($idCarro)) {
                    $this->conn->rollBack();
                    return 'erro';
                }
            } elseif (!$estoque->marcarComoVendido($idCarro, (float)$venda['valor'])) {
                // Reativar venda só é possível se o estoque aceitar a alteração na transação.
                $this->conn->rollBack();
                return 'indisponivel';
            }

            $up = $this->conn->prepare("UPDATE vendas SET status = :s WHERE id_venda = :id");
            $up->execute(['s' => $status, 'id' => $id]);

            $this->conn->commit();
            return 'ok';
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            return 'erro';
        }
    }

    // Exclui a venda; se estava concluída, o veículo volta ao estoque.
    public function deletar(int $id): bool
    {
        $venda = $this->buscarPorId($id);
        if (!$venda) {
            return false;
        }

        try {
            $this->conn->beginTransaction();
            $stmt = $this->conn->prepare("DELETE FROM vendas WHERE id_venda = :id");
            $stmt->execute(['id' => $id]);
            if ($venda['status'] === 'concluida') {
                (new Estoque())->reabrirVenda((int)$venda['id_carro']);
            }
            $this->conn->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            return false;
        }
    }

    // Quantidade de vendas concluídas
    public function total(): int
    {
        return (int)$this->conn->query("SELECT COUNT(*) FROM vendas WHERE status = 'concluida'")->fetchColumn();
    }

    // Faturamento total histórico (vendas concluídas)
    public function somaTotalHistorico(): float
    {
        $valor = $this->conn->query("SELECT SUM(valor) FROM vendas WHERE status = 'concluida'")->fetchColumn();
        return (float)($valor ?? 0);
    }
}
