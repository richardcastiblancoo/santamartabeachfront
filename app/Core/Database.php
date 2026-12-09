<?php
declare(strict_types=1);

namespace App\Core;

use mysqli;
use PDO;

/**
 * Conexiones a MySQL (una de cada tipo por petición).
 * Ya NO crea tablas ni columnas en cada petición: eso está en database/migrations
 * y se ejecuta una sola vez con:  php database/migrate.php
 */
final class Database
{
    private static ?mysqli $mysqli = null;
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

    public static function mysqli(): mysqli
    {
        if (self::$mysqli === null) {
            $c = self::config();
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            self::$mysqli = new mysqli($c['host'], $c['user'], $c['pass'], $c['name'], $c['port']);
            self::$mysqli->set_charset('utf8mb4');
        }
        return self::$mysqli;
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
