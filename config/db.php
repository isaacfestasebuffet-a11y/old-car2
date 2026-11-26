<?php
require_once __DIR__ . '/env.php';

class Database
{
    private static $conn = null;
    public static function getConnection()
    {
        if (self::$conn === null) {
            try {
                self::$conn = new PDO(
                    'mysql:host=' . app_env('DB_HOST', 'localhost') . ';dbname=' . app_env('DB_NAME', 'old-car') . ';charset=utf8mb4',
                    app_env('DB_USER', 'root'),
                    app_env('DB_PASS', ''),
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                    ]
                );
                // datas gravadas pelo banco (NOW, current_timestamp) no mesmo fuso do PHP
                self::$conn->exec("SET time_zone = '" . date('P') . "'");
            } catch (PDOException $e) {
                error_log('OLD CAR - conexão com o banco: ' . $e->getMessage());
                http_response_code(503);
                die('Não foi possível conectar ao banco de dados. Confira se o MySQL do XAMPP está ligado e se o banco "old-car" foi importado (arquivo oldcar_db.sql).');
            }
        }
        return self::$conn;
    }
}
