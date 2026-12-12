<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';

use App\Core\Http;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Models\Usuario;
use App\Services\Mailer;

Http::requireMethod('POST');

$email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    Session::flash('recuperar_error', 'Escribe un correo electrónico válido.');
    Http::redirect('recuperar_password.php');
}

// Máximo 5 solicitudes por IP y 3 por correo cada hora (evita spam de correos)
RateLimiter::throttle('reset-ip:' . Http::clientIp(), 5, 3600);
RateLimiter::throttle('reset-email:' . $email, 3, 3600);

$user = Usuario::findByEmail($email);
if ($user) {
    $token = bin2hex(random_bytes(32));
    pdo()->prepare('UPDATE usuarios SET reset_token_hash = ?, reset_token_expires_at = ? WHERE id = ?')
        ->execute([hash('sha256', $token), date('Y-m-d H:i:s', time() + 3600), (int) $user['id']]);

    // El enlace usa APP_URL (no la cabecera Host, que el cliente puede falsificar)
    $link = Mailer::url('auth/restablecer_password.php?' . http_build_query(['token' => $token, 'email' => $email]));
    Mailer::send(
        $email,
        'Recuperación de contraseña - Santamartabeachfront',
        '<p>Hola ' . e($user['nombre'] ?: $user['usuario']) . ',</p>'
        . '<p>Recibimos una solicitud para restablecer tu contraseña. Haz clic en el enlace (vence en 1 hora):</p>'
        . '<p><a href="' . e($link) . '">Restablecer mi contraseña</a></p>'
        . '<p>Si no lo pediste, ignora este correo: tu contraseña no cambiará.</p>'
    );
}

// Misma respuesta exista o no el correo (no revela qué correos están registrados)
Session::flash('recuperar_ok', 'Si el correo está registrado, te enviamos un enlace para restablecer la contraseña. Revisa también la carpeta de spam.');
Http::redirect('recuperar_password.php');
