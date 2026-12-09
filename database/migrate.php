<?php
declare(strict_types=1);

/*
 * Instalación de la base de datos (solo por consola, nunca desde el navegador).
 *
 *   php database/migrate.php                 Crea las tablas que falten (database/schema.sql)
 *   php database/migrate.php --admin usuario correo@dominio.com
 *                                            Crea un administrador; pide la contraseña por consola
 *
 * Los datos de conexión salen del archivo .env (DB_HOST, DB_NAME, DB_USER, DB_PASS).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/bootstrap.php';

use App\Models\Usuario;

$pdo = pdo();

// 1. Tablas (CREATE TABLE IF NOT EXISTS: se puede ejecutar varias veces sin perder datos)
$sql = (string) file_get_contents(__DIR__ . '/schema.sql');
$sql = preg_replace('~/\*M?!.*?\*/;?~s', '', $sql) ?? $sql;   // comentarios propios de mysqldump
$creadas = 0;
foreach (array_filter(array_map('trim', explode(";\n", str_replace("\r\n", "\n", $sql)))) as $sentencia) {
    if (stripos($sentencia, 'CREATE TABLE') !== false) {
        $pdo->exec($sentencia);
        $creadas++;
    }
}
echo "Tablas revisadas: $creadas\n";

// 1b. Columnas añadidas después (para bases de datos ya existentes)
$columnas = [
    ['usuarios', 'reset_token_hash', 'CHAR(64) NULL DEFAULT NULL'],
    ['usuarios', 'reset_token_expires_at', 'DATETIME NULL DEFAULT NULL'],
];
$existe = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
foreach ($columnas as [$tabla, $col, $def]) {
    $existe->execute([$tabla, $col]);
    if (!(int) $existe->fetchColumn()) {
        $pdo->exec("ALTER TABLE `$tabla` ADD COLUMN `$col` $def");
        echo "Columna añadida: $tabla.$col\n";
    }
}

// 2. Administrador opcional
$i = array_search('--admin', $argv, true);
if ($i !== false) {
    $usuario = (string) ($argv[$i + 1] ?? '');
    $email = (string) ($argv[$i + 2] ?? '');
    echo 'Contraseña para el administrador (8+ caracteres, letras y números): ';
    $password = trim((string) fgets(STDIN));

    $error = Usuario::validate([
        'nombre' => 'Administrador', 'apellido' => '-', 'usuario' => $usuario,
        'email' => $email, 'password' => $password,
    ], true);
    if ($error !== null) {
        fwrite(STDERR, "No se creó el administrador: $error\n");
        exit(1);
    }
    if (Usuario::existsUsuarioOrEmail($usuario, $email)) {
        fwrite(STDERR, "Ya existe un usuario con ese nombre o correo.\n");
        exit(1);
    }
    $pdo->prepare("INSERT INTO usuarios (nombre, apellido, usuario, email, password, rol, is_verified) VALUES ('Administrador', '', ?, ?, ?, 'Admin', 1)")
        ->execute([$usuario, mb_strtolower($email), password_hash($password, PASSWORD_DEFAULT)]);
    echo "Administrador «{$usuario}» creado.\n";
}
