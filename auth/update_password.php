<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';

use App\Core\Http;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Models\Usuario;

Http::requireMethod('POST');
RateLimiter::throttle('update-pass:' . Http::clientIp(), 10, 3600);

$token = (string) ($_POST['token'] ?? '');
$email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
$confirm = (string) ($_POST['confirm_password'] ?? '');
$volver = 'restablecer_password.php?' . http_build_query(['token' => $token, 'email' => $email]);

if (!preg_match('/^[a-f0-9]{64}$/', $token) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    Session::flash('login_error', 'El enlace de recuperación es inválido o ha expirado.');
    Http::redirect('login.php');
}
if ($password !== $confirm) {
    Session::flash('restablecer_error', 'Las contraseñas no coinciden.');
    Http::redirect($volver);
}
if ($err = Usuario::passwordError($password)) {
    Session::flash('restablecer_error', $err);
    Http::redirect($volver);
}

$st = pdo()->prepare('SELECT id FROM usuarios WHERE email = ? AND reset_token_hash = ? AND reset_token_expires_at > NOW() LIMIT 1');
$st->execute([$email, hash('sha256', $token)]);
$id = $st->fetchColumn();

if (!$id) {
    Session::flash('login_error', 'El enlace de recuperación es inválido o ha expirado.');
    Http::redirect('login.php');
}

// Cambia la contraseña y anula el token (un solo uso)
Usuario::updatePassword((int) $id, $password);

Session::flash('login_ok', 'Tu contraseña se actualizó. Ya puedes iniciar sesión.');
Http::redirect('login.php');
