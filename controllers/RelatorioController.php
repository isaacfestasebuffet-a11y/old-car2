<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/venda.php';
require_once __DIR__ . '/../models/produto.php';

// Painel: vendas de um período e estoque disponível (com opção de imprimir).
class RelatorioController
{
    public function index(): void
    {
        Auth::requireAdmin();
        $data = fn(string $k, string $padrao) => (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET[$k] ?? '')) && strtotime($_GET[$k])) ? $_GET[$k] : $padrao;
        $data_inicio = $data('data_inicio', date('Y-m-01'));
        $data_fim = $data('data_fim', date('Y-m-t'));
        if ($data_fim < $data_inicio) {
            [$data_inicio, $data_fim] = [$data_fim, $data_inicio];
        }

        $vendaModel = new Venda();
        $vendasPeriodo = $vendaModel->buscarVendasPorPeriodo($data_inicio, $data_fim);
        $totalPeriodo = array_sum(array_map('floatval', array_column($vendasPeriodo, 'valor')));
        $produtoModel = new Produto();
        $estoqueDisponivel = $produtoModel->listarDisponiveis();
        $valorDisponivel = array_sum(array_map('floatval', array_column($estoqueDisponivel, 'preco')));
        $porCategoria = [];
        foreach ($estoqueDisponivel as $p) {
            $nome = $p['categoria_nome'] ?? 'Sem categoria';
            $porCategoria[$nome] = ($porCategoria[$nome] ?? 0) + 1;
        }
        require __DIR__ . '/../views/relatorios.php';
    }
}
