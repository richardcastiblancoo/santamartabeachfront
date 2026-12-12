<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';

use App\Core\Auth;
use App\Core\Http;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Models\Usuario;
use App\Services\Turnstile;

Http::requireMethod('POST');

$usuario = trim((string) ($_POST['usuario'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

$volver = static function (string $mensaje): never {
    Session::flash('login_error', $mensaje);
    Http::redirect('login.php');
};

if ($usuario === '' || $password === '' || mb_strlen($usuario) > 100 || strlen($password) > 1024) {
    $volver('Usuario o contraseña incorrectos.');
}

// Máximo 5 intentos fallidos por usuario+IP y 20 por IP cada 15 minutos (frena la fuerza bruta)
$claveUsuario = 'login:' . mb_strtolower($usuario) . '|' . Http::clientIp();
$claveIp = 'login-ip:' . Http::clientIp();
if (RateLimiter::tooManyAttempts($claveUsuario, 5, 900) || RateLimiter::tooManyAttempts($claveIp, 20, 900)) {
    $min = (int) ceil(max(RateLimiter::availableIn($claveUsuario, 900), 60) / 60);
    $volver("Demasiados intentos fallidos. Espera $min minuto(s) e inténtalo de nuevo.");
}

if (!Turnstile::verify($_POST['cf-turnstile-response'] ?? null)) {
    $volver('Confirma que no eres un robot e inténtalo de nuevo.');
}

$row = Usuario::findByLogin($usuario);

// password_verify se ejecuta siempre (con un hash ficticio si no existe el usuario)
// para que el tiempo de respuesta no revele qué usuarios existen.
$hash = $row['password'] ?? '$2y$12$JbedulqZoSZLwti/5eB1C.8R.zHuNwLhZK19QXDIITu5hjNrGm.We';
$ok = password_verify($password, (string) $hash) && $row !== null;

if (!$ok) {
    RateLimiter::hit($claveUsuario, 900);
    RateLimiter::hit($claveIp, 900);
    $volver('Usuario o contraseña incorrectos.');
}

RateLimiter::clear($claveUsuario);

// Actualizar el hash si PHP recomienda un algoritmo/coste más nuevo
if (password_needs_rehash((string) $row['password'], PASSWORD_DEFAULT)) {
    Usuario::updatePassword((int) $row['id'], $password);
}

if (empty($row['google_id']) && empty($row['clerk_id']) && (int) ($row['is_verified'] ?? 0) === 0) {
    $_SESSION['show_verify_alert'] = true;
}

Auth::login($row);
Http::redirect(Auth::homeFor($row['rol'] ?? null));
