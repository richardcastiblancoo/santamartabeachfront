<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';

use App\Core\Http;
use App\Core\RateLimiter;
use App\Core\Session;

RateLimiter::throttle('verificar:' . Http::clientIp(), 30, 3600);

$token = (string) ($_GET['token'] ?? '');
if (!preg_match('/^[a-f0-9]{64,128}$/', $token)) {
    Session::flash('login_error', 'El enlace de verificación no es válido.');
    Http::redirect('login.php');
}

// Los tokens nuevos se guardan como hash SHA-256; los antiguos (100 caracteres) en texto plano.
$st = pdo()->prepare('SELECT id, is_verified FROM usuarios WHERE token = ? OR token = ? LIMIT 1');
$st->execute([hash('sha256', $token), $token]);
$user = $st->fetch();

if (!$user) {
    Session::flash('login_error', 'El enlace de verificación no es válido o ya se usó.');
    Http::redirect('login.php');
}

// Token de un solo uso
pdo()->prepare('UPDATE usuarios SET is_verified = 1, token = NULL WHERE id = ?')->execute([(int) $user['id']]);
unset($_SESSION['show_verify_alert']);

Session::flash('login_ok', '¡Cuenta verificada! Ya puedes iniciar sesión.');
Http::redirect('login.php');
