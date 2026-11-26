<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/venda.php';
require_once __DIR__ . '/../models/produto.php';
require_once __DIR__ . '/../models/cliente.php';
require_once __DIR__ . '/../models/estoque.php';
require_once __DIR__ . '/../models/interesse.php';

// Área administrativa de vendas: registrar, acompanhar status e gerir interesses.
class VendaController
{
    public function index(): void
    {
        Auth::requireAdmin();

        $model = new Venda();
        $vendas = $model->listarTodas();

        $clienteModel = new Cliente();
        $clientes = $clienteModel->listarTodos();

        $produtosDisponiveis = (new Produto())->listarDisponiveis();
        $interesses = (new Interesse())->listarTodos();

        // Pré-seleção vinda de um interesse: ?carro=ID&email=...
        $preCarro = (int)($_GET['carro'] ?? 0);
        $preCliente = 0;
        $preEmail = strtolower(trim((string)($_GET['email'] ?? '')));
        if ($preEmail !== '') {
            $cl = $clienteModel->buscarPorEmail($preEmail);
            $preCliente = (int)($cl['id_cliente'] ?? 0);
        }

        $ok = Auth::flash('flash_ok');
        $erro = Auth::flash('flash_erro');

        require __DIR__ . '/../views/vendas.php';
    }

    public function store(): void
    {
        Auth::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->voltar();
        }

        $id_cliente = (int)($_POST['id_cliente'] ?? 0);
        $id_carro = (int)($_POST['id_carro'] ?? 0);
        $valor_venda = numero_br($_POST['valor_venda'] ?? 0);
        $data_venda = date('Y-m-d');
        $id_usuario = (int)($_SESSION['usuario_id'] ?? 0);

        if ($id_cliente <= 0 || $id_carro <= 0 || $valor_venda <= 0) {
            $this->voltar('Informe cliente, veículo e um valor maior que zero.', true);
        }

        $clienteModel = new Cliente();
        $cliente = $clienteModel->buscarPorId($id_cliente);
        if (!$cliente) {
            $this->voltar('Cliente não encontrado.', true);
        }

        $estoqueModel = new Estoque();
        if (!$estoqueModel->temDisponivel($id_carro)) {
            $this->voltar('Este veículo não está disponível para venda.', true);
        }

        $pdo = Database::getConnection();
        try {
            $pdo->beginTransaction();

            // Atualiza o estoque atomicamente antes de gravar a venda.
            if (!$estoqueModel->marcarComoVendido($id_carro, $valor_venda)) {
                $pdo->rollBack();
                $this->voltar('Este veículo acabou de ser vendido ou não está mais disponível.', true);
            }
            (new Venda())->registrar($id_usuario, $id_cliente, $id_carro, $valor_venda, $data_venda);
            $clienteModel->marcarComprou($id_cliente);
            (new Interesse())->fecharPorVenda($id_carro, $cliente['email'] ?? null);

            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->voltar('Erro ao registrar a venda. Tente novamente.', true);
        }

        $this->voltar('Venda registrada com sucesso!');
    }

    // Atualiza o status de uma venda (concluída / cancelada)
    public function status(): void
    {
        Auth::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->voltar();
        }

        $id = (int)($_POST['id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');

        switch ((new Venda())->atualizarStatus($id, $status)) {
            case 'ok':
                $this->voltar('Status da venda atualizado.');
                break;
            case 'igual':
                $this->voltar('A venda já estava com este status.');
                break;
            case 'indisponivel':
                $this->voltar('Não é possível reativar: o veículo não está mais disponível em estoque.', true);
                break;
            default:
                $this->voltar('Não foi possível atualizar o status da venda.', true);
        }
    }

    // Atualiza o status de um interesse (interesse / negociação / vendido / cancelado)
    public function interesse_status(): void
    {
        Auth::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->voltar();
        }

        $id = (int)($_POST['id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');

        try {
            $ok = $id > 0 && (new Interesse())->atualizarStatus($id, $status);
        } catch (PDOException $e) {
            $ok = false;
        }

        if (($_POST['voltar'] ?? '') === 'chat') {
            $_SESSION[$ok ? 'flash_ok' : 'flash_erro'] = $ok ? 'Andamento do interesse atualizado.' : 'Não foi possível atualizar o interesse.';
            header("Location: " . rota('chat', 'admin', ['id' => $id]));
            exit;
        }
        $this->voltar($ok ? 'Status do interesse atualizado.' : 'Não foi possível atualizar o interesse.', !$ok, '#interesses');
    }

    // Exclusão somente por POST (evita exclusão acidental via link)
    public function excluir(): void
    {
        Auth::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->voltar();
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            $this->voltar('ID inválido.', true);
        }

        if ((new Venda())->deletar($id)) {
            $this->voltar('Venda excluída.');
        }
        $this->voltar('Não foi possível excluir esta venda agora. Tente de novo.', true);
    }

    // Guarda a mensagem na sessão e volta para a lista de vendas
    private function voltar(?string $mensagem = null, bool $erro = false, string $ancora = ''): void
    {
        if ($mensagem !== null) {
            $_SESSION[$erro ? 'flash_erro' : 'flash_ok'] = $mensagem;
        }
        header("Location: index.php?controller=venda&action=index" . $ancora);
        exit;
    }
}
