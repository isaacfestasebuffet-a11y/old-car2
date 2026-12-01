<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/usuario.php';

class UsuarioController
{
    // Exibe o formulário de cadastro
    public function create(): void
    {
        if (Auth::isLoggedIn()) {
            header("Location: " . Auth::homeUrl($_SESSION['perfil'] ?? 'usuario'));
            exit;
        }
        $erro = Auth::flash('flash_erro');
        $email = mb_substr(trim((string)($_GET['email'] ?? '')), 0, 100);
        $emailExistente = false;
        $nome = '';
        $vitrine = fotosVitrine(4);
        require __DIR__ . '/../views/cadastro.php';
    }

    // Processa o cadastro
    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=usuario&action=create");
            exit;
        }

        $nome = trim($_POST['nome'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $senha = $_POST['senha'] ?? '';
        $confirma = $_POST['confirma_senha'] ?? '';

        $erro = null;
        $emailExistente = false;

        if ($nome === '' || $email === '' || $senha === '' || $confirma === '') {
            $erro = 'Preencha todos os campos.';
        } elseif (mb_strlen($nome) < 2 || mb_strlen($nome) > 100) {
            $erro = 'Informe um nome válido (2 a 100 caracteres).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $erro = 'Informe um e-mail válido.';
        } elseif (strlen($senha) < 6) {
            $erro = 'A senha deve ter pelo menos 6 caracteres.';
        } elseif ($senha !== $confirma) {
            $erro = 'A confirmação de senha não confere.';
        }

        $usuarioModel = new Usuario();

        if ($erro === null && $usuarioModel->buscarPorEmail($email)) {
            $erro = 'Já existe uma conta cadastrada com este e-mail.';
            $emailExistente = true;
        }

        $novoId = 0;
        if ($erro === null) {
            try {
                // O perfil é fixado no servidor: cadastro público = usuário normal.
                $novoId = $usuarioModel->cadastrar($nome, $email, password_hash($senha, PASSWORD_DEFAULT), 'usuario', 1);
            } catch (PDOException $e) {
                // 23000 = violação de UNIQUE (e-mail cadastrado em paralelo)
                if ($e->getCode() === '23000') {
                    $erro = 'Já existe uma conta cadastrada com este e-mail.';
                    $emailExistente = true;
                } else {
                    $erro = 'Não foi possível concluir o cadastro. Tente novamente.';
                }
            }
        }

        if ($erro !== null || $novoId <= 0) {
            if ($erro === null) {
                $erro = 'Não foi possível concluir o cadastro. Tente novamente.';
            }
            $vitrine = fotosVitrine(4);
            require __DIR__ . '/../views/cadastro.php';
            return;
        }

        // Cadastro concluído: loga automaticamente e já leva para a busca de carros
        // (renova o ID da sessão para evitar session fixation, igual ao login)
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = $novoId;
        $_SESSION['perfil'] = 'usuario';
        $_SESSION['nome'] = $nome;
        $_SESSION['email'] = $email;
        $_SESSION['flash_ok'] = 'Cadastro realizado com sucesso! Já buscando os clássicos disponíveis para você.';

        // Se veio de "Tenho interesse" em um veículo, volta para lá; senão, para a busca
        $retorno = $_SESSION['retorno'] ?? null;
        unset($_SESSION['retorno']);
        if ($retorno && preg_match('/^index\.php\?controller=(catalogo|compra)&/', $retorno)) {
            header("Location: " . $retorno);
            exit;
        }

        header("Location: " . Auth::homeUrl('usuario'));
        exit;
    }
}
