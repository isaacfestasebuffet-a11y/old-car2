<?php

class Auth
{
    public static function isLoggedIn(): bool
    {
        return isset($_SESSION['usuario_id']);
    }

    public static function isAdmin(): bool
    {
        return self::isLoggedIn() && ($_SESSION['perfil'] ?? '') === 'admin';
    }

    // Exige usuário logado; senão manda para o login (guardando para onde voltar)
    public static function requireLogin(): void
    {
        if (!self::isLoggedIn()) {
            $_SESSION['flash_erro'] = 'Faça login para continuar.';
            header("Location: index.php?controller=auth&action=form");
            exit;
        }
    }

    // Exige administrador: visitante -> login; usuário normal -> catálogo
    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            header("Location: index.php?controller=catalogo&action=index");
            exit;
        }
    }

    // Destino após o login de acordo com o perfil
    public static function homeUrl(string $perfil): string
    {
        return $perfil === 'admin'
            ? "index.php?controller=auth&action=dashboard"
            : "index.php?controller=catalogo&action=index";
    }

    // Mensagem única (flash) guardada na sessão
    public static function flash(string $chave): ?string
    {
        $v = $_SESSION[$chave] ?? null;
        unset($_SESSION[$chave]);
        return $v;
    }
}
