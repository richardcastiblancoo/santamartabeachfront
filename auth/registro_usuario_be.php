<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';

use App\Core\Http;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Models\Usuario;
use App\Services\Mailer;

Http::requireMethod('POST');

// Máximo 5 registros por IP cada hora
RateLimiter::throttle('registro:' . Http::clientIp(), 5, 3600);

$datos = [
    'nombre' => trim((string) ($_POST['nombre'] ?? '')),
    'apellido' => trim((string) ($_POST['apellido'] ?? '')),
    'usuario' => trim((string) ($_POST['usuario'] ?? '')),
    'email' => mb_strtolower(trim((string) ($_POST['email'] ?? ''))),
    'password' => (string) ($_POST['password'] ?? ''),
];

$error = Usuario::validate($datos, true);
if ($error === null && Usuario::existsUsuarioOrEmail($datos['usuario'], $datos['email'])) {
    $error = 'Ese usuario o correo no está disponible. Si ya tienes cuenta, inicia sesión o recupera tu contraseña.';
}
if ($error !== null) {
    Session::flash('registro_error', $error);
    Http::redirect('registro.php');
}

$token = bin2hex(random_bytes(32));
$st = pdo()->prepare(
    'INSERT INTO usuarios (nombre, apellido, usuario, email, password, rol, token, is_verified)
     VALUES (?, ?, ?, ?, ?, ?, ?, 0)'
);
$st->execute([
    $datos['nombre'], $datos['apellido'], $datos['usuario'], $datos['email'],
    password_hash($datos['password'], PASSWORD_DEFAULT), 'Huésped', hash('sha256', $token),
]);

$enlace = Mailer::url('auth/verificar_email.php?token=' . $token);
$nombre = e($datos['nombre']);
$enviado = Mailer::send(
    $datos['email'],
    'Verifica tu cuenta - Santamartabeachfront',
    "<p>Hola $nombre,</p><p>Gracias por registrarte en Santamartabeachfront. Para completar tu registro, verifica tu correo:</p>"
    . '<p><a href="' . e($enlace) . '">Verificar mi correo</a></p><p>Si no te registraste, ignora este mensaje.</p>'
);

Session::flash('login_ok', $enviado
    ? 'Cuenta creada. Revisa tu correo para verificarla y luego inicia sesión.'
    : 'Cuenta creada. Ya puedes iniciar sesión (no pudimos enviar el correo de verificación).');
Http::redirect('login.php');
