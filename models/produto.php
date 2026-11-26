<?php
require_once __DIR__ . '/../config/db.php';

/**
 * Veículos. O status (disponível / reservado / vendido) fica em `estoque` e as fotos em `carro_fotos`.
 * `carros.imagem` guarda sempre a primeira foto (capa), para listas e cards.
 */
class Produto
{
    public const STATUS = ['disponivel', 'reservado', 'vendido'];
    public const MAX_FOTOS = 3;

    private const SQL_STATUS = "(SELECT e.status_veiculo FROM estoque e WHERE e.id_carro = c.id_carro ORDER BY e.id_estoque DESC LIMIT 1)";

    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getConnection();
    }

    /* ---------------- leitura ---------------- */

    // Catálogo com busca e filtros. Filtros aceitos:
    // q, categoria (id), marca, cor, cambio, combustivel, ano_de, ano_ate, preco_min, preco_max,
    // status ('ativos' = disponível + reservado | um status | '' = todos), ordem, limite
    public function buscarCatalogo(array $f = []): array
    {
        $sql = "SELECT c.*, cat.nome AS categoria_nome, cat.slug AS categoria_slug, " . self::SQL_STATUS . " AS status_veiculo
                FROM carros c
                LEFT JOIN categoria cat ON cat.id = c.id_categoria
                WHERE 1=1";
        $p = [];

        $q = trim((string)($f['q'] ?? ''));
        if ($q !== '') {
            $sql .= " AND (c.nome LIKE :q1 OR c.marca LIKE :q2 OR c.modelo LIKE :q3 OR c.sku LIKE :q4 OR CAST(c.ano AS CHAR) LIKE :q5)";
            $like = '%' . addcslashes($q, '%_\\') . '%';
            foreach (['q1', 'q2', 'q3', 'q4', 'q5'] as $k) { $p[$k] = $like; }
        }
        foreach (['marca' => 'c.marca', 'cor' => 'c.cor', 'cambio' => 'c.cambio', 'combustivel' => 'c.combustivel'] as $chave => $coluna) {
            if (!empty($f[$chave])) {
                $sql .= " AND $coluna = :$chave";
                $p[$chave] = (string)$f[$chave];
            }
        }
        if (!empty($f['categoria'])) {
            $sql .= " AND c.id_categoria = :categoria";
            $p['categoria'] = (int)$f['categoria'];
        }
        if (!empty($f['ano_de'])) {
            $sql .= " AND c.ano >= :ano_de";
            $p['ano_de'] = (int)$f['ano_de'];
        }
        if (!empty($f['ano_ate'])) {
            $sql .= " AND c.ano <= :ano_ate";
            $p['ano_ate'] = (int)$f['ano_ate'];
        }
        if (isset($f['preco_min']) && $f['preco_min'] !== '' && is_numeric($f['preco_min'])) {
            $sql .= " AND c.preco >= :pmin";
            $p['pmin'] = (float)$f['preco_min'];
        }
        if (isset($f['preco_max']) && $f['preco_max'] !== '' && is_numeric($f['preco_max'])) {
            $sql .= " AND c.preco <= :pmax";
            $p['pmax'] = (float)$f['preco_max'];
        }
        if (!empty($f['destaque'])) {
            $sql .= " AND c.destaque = 1";
        }

        $status = (string)($f['status'] ?? 'ativos');
        if ($status === 'ativos') {
            $sql .= " AND " . self::SQL_STATUS . " IN ('disponivel','reservado')";
        } elseif (in_array($status, self::STATUS, true)) {
            $sql .= " AND " . self::SQL_STATUS . " = :status";
            $p['status'] = $status;
        }

        // Ordenação: lista fixa (nunca vem direto do usuário)
        $ordens = [
            'relevancia' => "(" . self::SQL_STATUS . " = 'disponivel') DESC, c.destaque DESC, c.id_carro ASC",
            'recentes'   => 'c.data_cadastro DESC, c.id_carro DESC',
            'preco_asc'  => 'c.preco ASC, c.id_carro ASC',
            'preco_desc' => 'c.preco DESC, c.id_carro ASC',
            'ano_desc'   => 'c.ano DESC, c.id_carro ASC',
            'ano_asc'    => 'c.ano ASC, c.id_carro ASC',
            'km_asc'     => 'c.km ASC, c.id_carro ASC',
        ];
        $sql .= " ORDER BY " . ($ordens[$f['ordem'] ?? ''] ?? $ordens['relevancia']);
        if (!empty($f['limite'])) {
            $sql .= " LIMIT " . max(1, min(200, (int)$f['limite']));
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($p);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function detalhe(int $id): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT c.*, cat.nome AS categoria_nome, cat.slug AS categoria_slug, " . self::SQL_STATUS . " AS status_veiculo
             FROM carros c
             LEFT JOIN categoria cat ON cat.id = c.id_categoria
             WHERE c.id_carro = :id"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function buscarPorId(int $id): ?array
    {
        return $this->detalhe($id);
    }

    public function fotos(int $idCarro): array
    {
        $stmt = $this->conn->prepare("SELECT id_foto, url, credito, fonte_url, ordem FROM carro_fotos WHERE id_carro = :id ORDER BY ordem, id_foto");
        $stmt->execute(['id' => $idCarro]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lista administrativa (todos os status)
    public function listarTodos(): array
    {
        return $this->buscarCatalogo(['status' => '', 'ordem' => 'recentes']);
    }

    public function listarComFiltros(array $f): array
    {
        return $this->buscarCatalogo(array_merge(['status' => '', 'ordem' => 'recentes'], $f));
    }

    // Veículos que podem ser vendidos agora
    public function listarDisponiveis(): array
    {
        return $this->buscarCatalogo(['status' => 'disponivel', 'ordem' => 'recentes']);
    }

    public function recentes(int $limite = 4): array
    {
        return $this->buscarCatalogo(['status' => 'disponivel', 'ordem' => 'recentes', 'limite' => $limite]);
    }

    public function destaques(int $limite = 8): array
    {
        return $this->buscarCatalogo(['status' => 'disponivel', 'destaque' => 1, 'ordem' => 'relevancia', 'limite' => $limite]);
    }

    public function porCategoriaVitrine(int $idCategoria, int $limite = 8): array
    {
        return $this->buscarCatalogo(['categoria' => $idCategoria, 'status' => 'ativos', 'ordem' => 'relevancia', 'limite' => $limite]);
    }

    public function similares(array $veiculo, int $limite = 4): array
    {
        $lista = [];
        foreach ($this->buscarCatalogo(['categoria' => (int)$veiculo['id_categoria'], 'status' => 'disponivel']) as $s) {
            if ((int)$s['id_carro'] !== (int)$veiculo['id_carro']) {
                $lista[] = $s;
            }
            if (count($lista) === $limite) {
                break;
            }
        }
        return $lista;
    }

    private function distintos(string $coluna): array
    {
        return $this->conn->query("SELECT DISTINCT $coluna FROM carros WHERE $coluna IS NOT NULL AND $coluna <> '' ORDER BY $coluna")->fetchAll(PDO::FETCH_COLUMN);
    }

    public function marcas(): array { return $this->distintos('marca'); }
    public function cores(): array { return $this->distintos('cor'); }
    public function cambios(): array { return $this->distintos('cambio'); }
    public function combustiveis(): array { return $this->distintos('combustivel'); }

    public function anos(): array
    {
        return $this->conn->query("SELECT DISTINCT ano FROM carros ORDER BY ano DESC")->fetchAll(PDO::FETCH_COLUMN);
    }

    // Menor e maior ano/preço do estoque ativo (limites dos filtros)
    public function limites(): array
    {
        $r = $this->conn->query("SELECT MIN(ano) ano_min, MAX(ano) ano_max, MIN(preco) preco_min, MAX(preco) preco_max FROM carros")->fetch(PDO::FETCH_ASSOC);
        return [
            'ano_min' => (int)($r['ano_min'] ?? 1900), 'ano_max' => (int)($r['ano_max'] ?? date('Y')),
            'preco_min' => (float)($r['preco_min'] ?? 0), 'preco_max' => (float)($r['preco_max'] ?? 0),
        ];
    }

    // Quantos veículos ativos (disponíveis + reservados) há em cada categoria: [id => qtd]
    public function contarAtivosPorCategoria(): array
    {
        $rows = $this->conn->query(
            "SELECT c.id_categoria, COUNT(*) qtd FROM carros c
             WHERE " . self::SQL_STATUS . " IN ('disponivel','reservado') GROUP BY c.id_categoria"
        )->fetchAll(PDO::FETCH_KEY_PAIR);
        return array_map('intval', $rows);
    }

    public function porCategoria(): array
    {
        return $this->conn->query(
            "SELECT COALESCE(cat.nome, 'Sem categoria') AS nome, COUNT(*) AS qtd
             FROM carros c LEFT JOIN categoria cat ON cat.id = c.id_categoria
             GROUP BY nome ORDER BY qtd DESC, nome"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function porMarca(int $limite = 8): array
    {
        $limite = max(1, $limite);
        return $this->conn->query(
            "SELECT marca AS nome, COUNT(*) AS qtd FROM carros GROUP BY marca ORDER BY qtd DESC, marca LIMIT $limite"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function total(): int
    {
        return (int)$this->conn->query("SELECT COUNT(*) FROM carros")->fetchColumn();
    }

    public function valorEmEstoque(): float
    {
        return (float)$this->conn->query(
            "SELECT COALESCE(SUM(c.preco),0) FROM carros c WHERE " . self::SQL_STATUS . " IN ('disponivel','reservado')"
        )->fetchColumn();
    }

    public function skuExiste(string $sku, int $ignorarId = 0): bool
    {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM carros WHERE sku = :sku AND id_carro <> :id");
        $stmt->execute(['sku' => $sku, 'id' => $ignorarId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function proximoSku(): string
    {
        $n = (int)$this->conn->query("SELECT COALESCE(MAX(id_carro),0) + 1 FROM carros")->fetchColumn();
        do {
            $sku = sprintf('OC-%04d', $n++);
        } while ($this->skuExiste($sku));
        return $sku;
    }

    /* ---------------- escrita ---------------- */

    private const CAMPOS = ['nome', 'sku', 'marca', 'modelo', 'ano', 'cor', 'combustivel', 'cambio', 'km', 'motor',
        'potencia_cv', 'portas', 'origem', 'n_chassi', 'preco', 'descricao', 'destaque', 'id_categoria'];

    // $d: campos de CAMPOS + 'status'. $fotos: lista de ['url','credito','fonte_url'] (até 3), na ordem.
    public function inserir(array $d, array $fotos): int
    {
        $this->conn->beginTransaction();
        try {
            $cols = implode(', ', self::CAMPOS);
            $vals = ':' . implode(', :', self::CAMPOS);
            $stmt = $this->conn->prepare("INSERT INTO carros ($cols, imagem) VALUES ($vals, :imagem)");
            $stmt->execute($this->params($d) + ['imagem' => $fotos[0]['url'] ?? null]);
            $id = (int)$this->conn->lastInsertId();
            $this->gravarFotos($id, $fotos);
            $this->definirStatus($id, (string)($d['status'] ?? 'disponivel'), (float)$d['preco']);
            $this->conn->commit();
            return $id;
        } catch (Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    public function atualizar(int $id, array $d, array $fotos): void
    {
        $this->conn->beginTransaction();
        try {
            $sets = implode(', ', array_map(fn($c) => "$c = :$c", self::CAMPOS));
            $stmt = $this->conn->prepare("UPDATE carros SET $sets, imagem = :imagem WHERE id_carro = :id");
            $stmt->execute($this->params($d) + ['imagem' => $fotos[0]['url'] ?? null, 'id' => $id]);
            $this->gravarFotos($id, $fotos);
            $this->definirStatus($id, (string)($d['status'] ?? 'disponivel'), (float)$d['preco']);
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }

    private function params(array $d): array
    {
        $out = [];
        foreach (self::CAMPOS as $c) {
            $out[$c] = $d[$c] ?? null;
        }
        return $out;
    }

    private function gravarFotos(int $id, array $fotos): void
    {
        $this->conn->prepare("DELETE FROM carro_fotos WHERE id_carro = :id")->execute(['id' => $id]);
        $ins = $this->conn->prepare("INSERT INTO carro_fotos (id_carro, url, credito, fonte_url, ordem) VALUES (:c, :u, :cr, :f, :o)");
        foreach (array_slice(array_values($fotos), 0, self::MAX_FOTOS) as $i => $f) {
            $ins->execute(['c' => $id, 'u' => $f['url'], 'cr' => $f['credito'] ?: null, 'f' => $f['fonte_url'] ?: null, 'o' => $i + 1]);
        }
    }

    // O status fica no último registro de estoque do carro (cria um se ainda não houver)
    private function definirStatus(int $idCarro, string $status, float $preco): void
    {
        if (!in_array($status, self::STATUS, true)) {
            $status = 'disponivel';
        }
        $stmt = $this->conn->prepare("SELECT id_estoque FROM estoque WHERE id_carro = :id ORDER BY id_estoque DESC LIMIT 1");
        $stmt->execute(['id' => $idCarro]);
        $idEstoque = $stmt->fetchColumn();

        if ($idEstoque) {
            $this->conn->prepare("UPDATE estoque SET status_veiculo = :s WHERE id_estoque = :e")->execute(['s' => $status, 'e' => $idEstoque]);
        } else {
            $this->conn->prepare(
                "INSERT INTO estoque (id_carro, status_veiculo, preco_compra, data_entrada) VALUES (:c, :s, :p, CURDATE())"
            )->execute(['c' => $idCarro, 's' => $status, 'p' => $preco]);
        }
    }

    // Retorna 'ok' | 'com_vendas'. Devolve também os arquivos locais que deixaram de ser usados.
    public function deletar(int $id, array &$arquivosRemover = []): string
    {
        $v = $this->conn->prepare("SELECT COUNT(*) FROM vendas WHERE id_carro = :id");
        $v->execute(['id' => $id]);
        if ((int)$v->fetchColumn() > 0) {
            return 'com_vendas';
        }
        $arquivosRemover = array_column($this->fotos($id), 'url');

        $this->conn->beginTransaction();
        try {
            // interesses, mensagens, fotos e estoque saem junto (ON DELETE CASCADE)
            $this->conn->prepare("DELETE FROM carros WHERE id_carro = :id")->execute(['id' => $id]);
            $this->conn->commit();
        } catch (PDOException $e) {
            $this->conn->rollBack();
            throw $e;
        }
        return 'ok';
    }
}
