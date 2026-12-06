<?php
session_start();
include '../../auth/conexion_be.php';

if (!isset($_SESSION['id'])) {
    header("location: ../../auth/login.php");
    exit;
}

// Vuelve al panel con un código que muestra la alerta animada
function volver($codigo) {
    header('Location: huesped.php?perfil=' . $codigo);
    exit;
}

$foto_nueva = false;
$id = $_SESSION['id'];
$nombre = mysqli_real_escape_string($conn, $_POST['nombre']);
$apellido = mysqli_real_escape_string($conn, $_POST['apellido']);
$usuario = mysqli_real_escape_string($conn, $_POST['usuario']);
$email = mysqli_real_escape_string($conn, $_POST['email']);
$password = isset($_POST['password']) ? $_POST['password'] : '';

// Verificar si el usuario o email ya existen (excluyendo el actual)
$check_query = "SELECT * FROM usuarios WHERE (usuario = '$usuario' OR email = '$email') AND id != '$id'";
$check_result = mysqli_query($conn, $check_query);

if (mysqli_num_rows($check_result) > 0) {
    volver('dup');
    exit;
}

$update_query = "UPDATE usuarios SET nombre = '$nombre', apellido = '$apellido', usuario = '$usuario', email = '$email'";

// Manejo de contraseña
if (!empty($password)) {
    $password_hashed = password_hash($password, PASSWORD_BCRYPT);
    $update_query .= ", password = '$password_hashed'";
}

// Manejo de imagen
if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
    $img_name = $_FILES['imagen']['name'];
    $img_tmp_name = $_FILES['imagen']['tmp_name'];
    $img_size = $_FILES['imagen']['size'];
    $img_error = $_FILES['imagen']['error'];
    
    // Extensiones permitidas
    $allowed_exs = array("jpg", "jpeg", "png", "gif", "webp");
    $img_ex = strtolower(pathinfo($img_name, PATHINFO_EXTENSION));
    
    if (in_array($img_ex, $allowed_exs)) {
        if ($img_size <= 5 * 1024 * 1024) { // 5MB limit
            $new_img_name = uniqid("IMG-", true) . '.' . $img_ex;
            $img_upload_path = '../../assets/img/usuarios/' . $new_img_name;
            $db_img_path = 'assets/img/usuarios/' . $new_img_name;
            
            // Crear directorio si no existe
            if (!file_exists('../../assets/img/usuarios/')) {
                mkdir('../../assets/img/usuarios/', 0777, true);
            }
            
            if (!move_uploaded_file($img_tmp_name, $img_upload_path)) {
                volver('error');
            }
            $foto_nueva = true;
            
            $update_query .= ", imagen = '$db_img_path'";
            $_SESSION['imagen'] = $db_img_path; // Actualizar sesión
        } else {
             volver('grande');
        }
    } else {
        volver('tipo');
    }
}

$update_query .= " WHERE id = '$id'";

if (mysqli_query($conn, $update_query)) {
    // Actualizar variables de sesión
    $_SESSION['nombre'] = $nombre;
    $_SESSION['apellido'] = $apellido;
    $_SESSION['usuario'] = $usuario;
    $_SESSION['email'] = $email;
    
    volver($foto_nueva ? 'foto' : 'ok');
} else {
    volver('error');
}
?>