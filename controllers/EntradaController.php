<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/estoque.php';
require_once __DIR__ . '/../models/produto.php';

// Painel: histórico de entradas e saídas do estoque e registro de uma nova entrada (compra).
class EntradaController
{
    public function index(): void
    {
        Auth::requireAdmin();
        $entradas = (new Estoque())->listarTodas();
        $carros = (new Produto())->listarTodos();
        $erro = Auth::flash('flash_erro');
        $ok = Auth::flash('flash_ok');
        require __DIR__ . '/../views/entradas.php';
    }

    public function store(): void
    {
        Auth::requireAdmin();
        $idCarro = (int)($_POST['id_carro'] ?? 0);
        $precoCompra = numero_br($_POST['preco_compra'] ?? 0);
        $model = new Estoque();

        if ($idCarro <= 0 || $precoCompra <= 0) {
            $_SESSION['flash_erro'] = 'Escolha um veículo e informe o valor de compra.';
        } elseif ($model->temDisponivel($idCarro)) {
            $_SESSION['flash_erro'] = 'Este veículo já está no estoque como disponível.';
        } elseif ($model->registrarEntrada($idCarro, $precoCompra, date('Y-m-d'))) {
            $_SESSION['flash_ok'] = 'Entrada registrada. O veículo voltou a aparecer no site como disponível.';
        } else {
            $_SESSION['flash_erro'] = 'Não foi possível registrar a entrada.';
        }
        header("Location: " . rota('entrada', 'index'));
        exit;
    }
}
