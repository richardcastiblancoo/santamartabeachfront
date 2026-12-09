<?php
require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireAdmin();
include '../../auth/conexion_be.php';

if (!isset($_SESSION['usuario'], $_SESSION['id'])) {
    header("location: ../../auth/login.php");
    exit;
}

// Vuelve a configuración con un código que muestra la alerta animada
function volver(string $codigo): void
{
    header('Location: configuracion.php?aviso=' . $codigo);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: configuracion.php');
    exit;
}

$id_usuario = (int) $_SESSION['id'];
$dir_fotos = __DIR__ . '/../../assets/img/usuarios/';

// Borra la foto anterior del usuario (la BD guarda "x.jpg" o "assets/img/usuarios/x.jpg")
$borrarFotoVieja = static function () use ($dir_fotos): void {
    $vieja = basename((string) ($_SESSION['imagen'] ?? ''));
    if ($vieja !== '' && is_file($dir_fotos . $vieja)) {
        @unlink($dir_fotos . $vieja);
    }
};

// ---------- Perfil (datos y foto) ----------
if (isset($_POST['update_profile'])) {
    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $apellido = trim((string) ($_POST['apellido'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));

    if ($nombre === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        volver('perfil_datos');
    }

    $stmt = $conn->prepare("SELECT 1 FROM usuarios WHERE email = ? AND id != ?");
    $stmt->bind_param('si', $email, $id_usuario);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        volver('email_dup');
    }
    $stmt->close();

    $codigo = 'perfil_ok';

    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['imagen'];
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > 5 * 1024 * 1024) {
            volver('foto_grande');
        }
        if ($f['error'] !== UPLOAD_ERR_OK) {
            volver('error');
        }
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $info = @getimagesize($f['tmp_name']);
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) || !$info) {
            volver('foto_tipo');
        }
        if (!is_dir($dir_fotos)) {
            mkdir($dir_fotos, 0755, true);
        }
        $nueva = 'user_' . $id_usuario . '_' . time() . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $dir_fotos . $nueva)) {
            volver('error');
        }
        $borrarFotoVieja();
        $stmt = $conn->prepare("UPDATE usuarios SET imagen = ? WHERE id = ?");
        $stmt->bind_param('si', $nueva, $id_usuario);
        $stmt->execute();
        $stmt->close();
        $_SESSION['imagen'] = $nueva;
        $codigo = 'foto_ok';
    } elseif (($_POST['borrar_imagen'] ?? '') === '1') {
        $borrarFotoVieja();
        $stmt = $conn->prepare("UPDATE usuarios SET imagen = NULL WHERE id = ?");
        $stmt->bind_param('i', $id_usuario);
        $stmt->execute();
        $stmt->close();
        $_SESSION['imagen'] = null;
        $codigo = 'foto_borrada';
    }

    $stmt = $conn->prepare("UPDATE usuarios SET nombre = ?, apellido = ?, email = ? WHERE id = ?");
    $stmt->bind_param('sssi', $nombre, $apellido, $email, $id_usuario);
    if (!$stmt->execute()) {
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

    $stmt = $conn->prepare("SELECT 1 FROM usuarios WHERE usuario = ? AND id != ?");
    $stmt->bind_param('si', $new_username, $id_usuario);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        volver('user_dup');
    }
    $stmt->close();

    $stmt = $conn->prepare("UPDATE usuarios SET usuario = ? WHERE id = ?");
    $stmt->bind_param('si', $new_username, $id_usuario);
    if (!$stmt->execute()) {
        volver('error');
    }
    $_SESSION['usuario'] = $new_username;
    volver('user_ok');
}

// ---------- Tema (ya no se usa en el diseño negro y dorado, se conserva por compatibilidad) ----------
if (isset($_POST['update_theme'])) {
    $theme_color = (string) ($_POST['theme_color'] ?? '');
    if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $theme_color)) {
        $stmt = $conn->prepare("UPDATE usuarios SET tema = ? WHERE id = ?");
        $stmt->bind_param('si', $theme_color, $id_usuario);
        $stmt->execute();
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

    $stmt = $conn->prepare("SELECT password FROM usuarios WHERE id = ?");
    $stmt->bind_param('i', $id_usuario);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row || !password_verify($current_pass, $row['password'])) {
        volver('pass_actual');
    }

    $hash = password_hash($new_pass, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
    $stmt->bind_param('si', $hash, $id_usuario);
    volver($stmt->execute() ? 'pass_ok' : 'error');
}

header('Location: configuracion.php');
exit;
