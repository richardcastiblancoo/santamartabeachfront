<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Conexión PDO a MySQL (una por petición).
 * Ya NO crea tablas ni columnas en cada petición: eso está en database/schema.sql
 * y se ejecuta una sola vez con:  php database/migrate.php
 */
final class Database
{
    private static ?PDO $pdo = null;

    private static function config(): array
    {
        return [
            'host' => Env::get('DB_HOST', 'localhost'),
            'user' => Env::get('DB_USER', 'root'),
            'pass' => Env::get('DB_PASS', ''),
            'name' => Env::get('DB_NAME', 'santamarta_db'),
            'port' => (int) Env::get('DB_PORT', '3306'),
        ];
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c = self::config();
            self::$pdo = new PDO(
                "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4",
                $c['user'],
                $c['pass'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        }
        return self::$pdo;
    }
}
