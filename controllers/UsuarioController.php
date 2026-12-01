<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../models/usuario.php';

class UsuarioController
{
    // Tela de cadastro. A conta é criada só com o Google (AuthController::google), que garante
    // que o e-mail existe e foi confirmado; quem já tem conta com e-mail e senha continua entrando por "Entrar".
    public function create(): void
    {
        if (Auth::isLoggedIn()) {
            header("Location: " . Auth::homeUrl($_SESSION['perfil'] ?? 'usuario'));
            exit;
        }
        $erro = Auth::flash('flash_erro');
        $vitrine = fotosVitrine(4);
        require __DIR__ . '/../views/cadastro.php';
    }

    // O cadastro com e-mail e senha foi desligado: qualquer envio antigo volta para a tela de cadastro com o aviso.
    public function store(): void
    {
        $_SESSION['flash_erro'] = 'O cadastro agora é feito com a sua conta Google. Clique em “Criar conta com o Google”.';
        header("Location: index.php?controller=usuario&action=create");
        exit;
    }
}
