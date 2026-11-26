<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/cliente.php';
require_once __DIR__ . '/../models/produto.php';
require_once __DIR__ . '/../models/alerta.php';

// Painel: cadastro de clientes e lista de alertas de chegada pedidos no site.
class ClienteController
{
    private const STATUS = ['novo', 'em_negociacao', 'comprou', 'perdido'];

    public function index(?string $erro = null, ?array $editarPost = null): void
    {
        Auth::requireAdmin();
        $clienteModel = new Cliente();
        $clientes = $clienteModel->listarTodos();
        $carros = (new Produto())->listarTodos();
        $alertas = (new Alerta())->listarTodos();

        $editar = $editarPost;
        if ($editar === null && isset($_GET['id'])) {
            $editar = $clienteModel->buscarPorId((int)$_GET['id']);
        }
        $erro = $erro ?? Auth::flash('flash_erro');
        $ok = Auth::flash('flash_ok');
        require __DIR__ . '/../views/clientes.php';
    }

    public function salvar(): void
    {
        Auth::requireAdmin();
        $id = (int)($_POST['id'] ?? 0);
        $txt = fn(string $k, int $max) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
        $d = [
            'id_cliente' => $id, 'nome' => $txt('nome', 100), 'cpf' => $txt('cpf', 14), 'endereco' => $txt('endereco', 150),
            'celular' => $txt('celular', 20), 'email' => strtolower($txt('email', 120)),
            'id_carro_interesse' => (int)($_POST['id_carro_interesse'] ?? 0) ?: null,
            'status' => in_array($_POST['status'] ?? '', self::STATUS, true) ? $_POST['status'] : 'novo',
        ];

        $erro = null;
        if (mb_strlen($d['nome']) < 2) {
            $erro = 'Informe o nome do cliente.';
        } elseif ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $erro = 'Informe um e-mail válido.';
        } elseif ($d['cpf'] !== '' && !preg_match('/^\d{3}\.?\d{3}\.?\d{3}-?\d{2}$/', $d['cpf'])) {
            $erro = 'Informe o CPF com 11 números (ex.: 123.456.789-09).';
        }
        if ($erro !== null) {
            $this->index($erro, $d);
            return;
        }

        $m = new Cliente();
        try {
            if ($id > 0) {
                $m->atualizar($id, $d['nome'], $d['endereco'] ?: null, $d['celular'] ?: null, $d['email'] ?: null, $d['id_carro_interesse'], $d['status']);
            } else {
                $m->registrar($d['nome'], $d['cpf'] ?: null, $d['endereco'] ?: null, $d['celular'] ?: null, $d['email'] ?: null, $d['id_carro_interesse'], $d['status']);
            }
        } catch (PDOException $e) {
            $this->index($e->getCode() === '23000' ? 'Já existe um cliente com este CPF.' : 'Não foi possível salvar o cliente.', $d);
            return;
        }
        $_SESSION['flash_ok'] = $id > 0 ? 'Cliente atualizado.' : 'Cliente cadastrado.';
        header("Location: " . rota('cliente', 'index'));
        exit;
    }

    public function deletar(): void
    {
        Auth::requireAdmin();
        $id = (int)($_POST['id'] ?? 0);
        try {
            if ($id > 0 && (new Cliente())->deletar($id)) {
                $_SESSION['flash_ok'] = 'Cliente excluído.';
            }
        } catch (PDOException $e) {
            $_SESSION['flash_erro'] = 'Este cliente tem vendas registradas e não pode ser excluído.';
        }
        header("Location: " . rota('cliente', 'index'));
        exit;
    }

    public function alerta_excluir(): void
    {
        Auth::requireAdmin();
        $ok = (new Alerta())->excluir((int)($_POST['id'] ?? 0));
        $_SESSION[$ok ? 'flash_ok' : 'flash_erro'] = $ok ? 'Alerta removido.' : 'Alerta não encontrado.';
        header("Location: " . rota('cliente', 'index') . '#alertas');
        exit;
    }
}
