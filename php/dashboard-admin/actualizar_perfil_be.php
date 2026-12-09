<?php
declare(strict_types=1);
require_once __DIR__ . '/../../app/bootstrap.php';

use App\Core\Session;
use App\Core\Upload;
use App\Models\Usuario;

App\Core\Auth::requireAdmin();
$pdo = pdo();

if (!isset($_SESSION['usuario'], $_SESSION['id'])) {
    header("location: ../../auth/login.php");
    exit;
}

// Vuelve a configuración con un código que muestra la alerta animada
function volver(string $codigo): never
{
    header('Location: configuracion.php?aviso=' . $codigo);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: configuracion.php');
    exit;
}

$id_usuario = (int) $_SESSION['id'];
$dir_fotos = APP_ROOT . '/assets/img/usuarios/';

// Borra la foto anterior del usuario (la BD guarda "x.jpg" o "assets/img/usuarios/x.jpg")
$borrarFotoVieja = static function () use ($dir_fotos): void {
    $vieja = basename((string) ($_SESSION['imagen'] ?? ''));
    if ($vieja !== '' && is_file($dir_fotos . $vieja)) {
        @unlink($dir_fotos . $vieja);
    }
};

// Correo y hash actuales del usuario (para exigir la contraseña actual en cambios sensibles)
$datosActuales = static function () use ($pdo, $id_usuario): ?array {
    $stmt = $pdo->prepare("SELECT email, password, google_id, clerk_id FROM usuarios WHERE id = ?");
    $stmt->execute([$id_usuario]);
    return $stmt->fetch() ?: null;
};

// ---------- Perfil (datos y foto) ----------
if (isset($_POST['update_profile'])) {
    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $apellido = trim((string) ($_POST['apellido'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));

    if ($nombre === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        volver('perfil_datos');
    }

    $actual = $datosActuales();
    if (!$actual) {
        volver('error');
    }
    // Cuentas de Google/Apple: el correo lo administra el proveedor y no se cambia aquí
    if (!empty($actual['google_id']) || !empty($actual['clerk_id'])) {
        $email = (string) $actual['email'];
    }
    // Cambiar el correo exige la contraseña actual (igual que cambiar la contraseña)
    if (strcasecmp($email, (string) $actual['email']) !== 0
        && !password_verify((string) ($_POST['current_password'] ?? ''), (string) $actual['password'])) {
        volver('pass_actual');
    }

    $stmt = $pdo->prepare("SELECT 1 FROM usuarios WHERE email = ? AND id != ?");
    $stmt->execute([$email, $id_usuario]);
    if ($stmt->fetchColumn() !== false) {
        volver('email_dup');
    }

    $codigo = 'perfil_ok';

    $fotos = Upload::files('imagen');
    if ($fotos !== []) {
        $f = $fotos[0];
        $err = (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE || (int) ($f['size'] ?? 0) > 5 * 1024 * 1024) {
            volver('foto_grande');
        }
        try {
            $nueva = Upload::store($f, APP_ROOT . '/assets/img/usuarios', Upload::IMAGES, 5 * 1024 * 1024, 'user');
        } catch (RuntimeException $e) {
            $msg = $e->getMessage();
            if (str_starts_with($msg, 'Tipo de archivo') || str_starts_with($msg, 'La imagen')) {
                volver('foto_tipo');
            }
            volver(str_contains($msg, 'tamaño') || str_contains($msg, 'demasiado grande') ? 'foto_grande' : 'error');
        }
        $borrarFotoVieja();
        $stmt = $pdo->prepare("UPDATE usuarios SET imagen = ? WHERE id = ?");
        $stmt->execute([$nueva, $id_usuario]);
        $_SESSION['imagen'] = $nueva;
        $codigo = 'foto_ok';
    } elseif (($_POST['borrar_imagen'] ?? '') === '1') {
        $borrarFotoVieja();
        $stmt = $pdo->prepare("UPDATE usuarios SET imagen = NULL WHERE id = ?");
        $stmt->execute([$id_usuario]);
        $_SESSION['imagen'] = null;
        $codigo = 'foto_borrada';
    }

    $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, apellido = ?, email = ? WHERE id = ?");
    if (!$stmt->execute([$nombre, $apellido, $email, $id_usuario])) {
        volver('error');
    }
    $_SESSION['nombre'] = $nombre;
    $_SESSION['apellido'] = $apellido;
    $_SESSION['email'] = $email;
    volver($codigo);
}

// ---------- Nombre de usuario ----------
if (isset($_POST['update_username'])) {
    $new_username = trim((string) ($_POST['new_username'] ?? ''));
    if ($new_username === '') {
        volver('user_vacio');
    }

    $stmt = $pdo->prepare("SELECT 1 FROM usuarios WHERE usuario = ? AND id != ?");
    $stmt->execute([$new_username, $id_usuario]);
    if ($stmt->fetchColumn() !== false) {
        volver('user_dup');
    }

    $stmt = $pdo->prepare("UPDATE usuarios SET usuario = ? WHERE id = ?");
    if (!$stmt->execute([$new_username, $id_usuario])) {
        volver('error');
    }
    $_SESSION['usuario'] = $new_username;
    volver('user_ok');
}

// ---------- Tema (ya no se usa en el diseño negro y dorado, se conserva por compatibilidad) ----------
if (isset($_POST['update_theme'])) {
    $theme_color = (string) ($_POST['theme_color'] ?? '');
    if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $theme_color)) {
        $stmt = $pdo->prepare("UPDATE usuarios SET tema = ? WHERE id = ?");
        $stmt->execute([$theme_color, $id_usuario]);
        $_SESSION['tema'] = $theme_color;
    }
    volver('perfil_ok');
}

// ---------- Contraseña ----------
if (isset($_POST['update_password'])) {
    $current_pass = (string) ($_POST['current_password'] ?? '');
    $new_pass = (string) ($_POST['new_password'] ?? '');
    $confirm_pass = (string) ($_POST['confirm_password'] ?? '');

    if ($new_pass !== $confirm_pass) {
        volver('pass_no_coincide');
    }
    if (strlen($new_pass) < 8) {
        volver('pass_corta');
    }
    if (Usuario::passwordError($new_pass) !== null) {
        volver('pass_debil');
    }

    $row = $datosActuales();
    if (!$row || !password_verify($current_pass, (string) $row['password'])) {
        volver('pass_actual');
    }

    Usuario::updatePassword($id_usuario, $new_pass); // también invalida enlaces de recuperación pendientes
    Session::regenerate(); // nuevo ID de sesión tras cambiar la contraseña
    volver('pass_ok');
}

header('Location: configuracion.php');
exit;
