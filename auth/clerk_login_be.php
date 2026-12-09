<?php
// Recibe el token de sesión de Clerk (después de entrar con Google o Apple),
// lo verifica, busca o crea el usuario en la tabla usuarios e inicia la sesión PHP.
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/clerk_config.php';
include __DIR__ . '/conexion_be.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function salir(string $codigo, int $http = 400, array $extra = []): void
{
    if ($codigo !== 'ok') {
        // Queda en el error.log de Apache para poder ver por qué falló un intento
        error_log('[clerk] inicio de sesión fallido: ' . $codigo);
    }
    http_response_code($http);
    echo json_encode(['ok' => $codigo === 'ok', 'codigo' => $codigo] + $extra);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    salir('metodo', 405);
}
if (!clerk_configurado()) {
    salir('sin_configurar', 503);
}

$entrada = json_decode((string) file_get_contents('php://input'), true);
$token = is_array($entrada) ? (string) ($entrada['token'] ?? '') : '';
if (!preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/', $token)) {
    salir('token_invalido', 401);
}

// ---------- Utilidades ----------
function b64url_decode(string $s): string
{
    return (string) base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4));
}

// GET por HTTPS con streams de PHP (el PHP de Apache en XAMPP no trae cURL cargado)
function http_get(string $url, array $cabeceras = [], int $max = 5242880): array
{
    $ctx = stream_context_create([
        'http' => ['method' => 'GET', 'header' => implode("\r\n", $cabeceras), 'timeout' => 10, 'ignore_errors' => true, 'follow_location' => 1, 'max_redirects' => 3],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $cuerpo = @file_get_contents($url, false, $ctx, 0, $max);
    $codigo = 0;
    foreach (($http_response_header ?? []) as $linea) {
        if (preg_match('~^HTTP/\S+\s+(\d{3})~', $linea, $m)) {
            $codigo = (int) $m[1]; // el último gana (tras redirecciones)
        }
    }
    return [$codigo, $cuerpo === false ? '' : $cuerpo];
}

function clerk_api(string $ruta): ?array
{
    [$codigo, $resp] = http_get('https://api.clerk.com/v1' . $ruta, ['Authorization: Bearer ' . clerk_secret_key(), 'Accept: application/json']);
    if ($codigo !== 200) {
        return null;
    }
    $json = json_decode($resp, true);
    return is_array($json) ? $json : null;
}

// Convierte una clave RSA en formato JWK (n, e) a PEM para openssl_verify
function jwk_a_pem(array $jwk): ?string
{
    if (($jwk['kty'] ?? '') !== 'RSA' || empty($jwk['n']) || empty($jwk['e'])) {
        return null;
    }
    $largo = static function (int $n): string {
        if ($n < 0x80) {
            return chr($n);
        }
        $b = ltrim(pack('N', $n), "\0");
        return chr(0x80 | strlen($b)) . $b;
    };
    $entero = static function (string $bytes) use ($largo): string {
        if (ord($bytes[0]) & 0x80) {
            $bytes = "\0" . $bytes;
        }
        return "\x02" . $largo(strlen($bytes)) . $bytes;
    };
    $rsa = $entero(b64url_decode($jwk['n'])) . $entero(b64url_decode($jwk['e']));
    $rsa = "\x30" . $largo(strlen($rsa)) . $rsa;
    $bits = "\x03" . $largo(strlen($rsa) + 1) . "\0" . $rsa;
    $alg = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
    $der = "\x30" . $largo(strlen($alg . $bits)) . $alg . $bits;
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

// Claves públicas de Clerk (se guardan 1 hora en caché; se renuevan si llega un kid desconocido)
function clerk_jwks(bool $forzar = false): array
{
    $cache = STORAGE_DIR . '/cache/clerk_jwks_' . md5(clerk_secret_key()) . '.json';
    if (!$forzar && is_file($cache) && filemtime($cache) > time() - 3600) {
        $datos = json_decode((string) file_get_contents($cache), true);
        if (is_array($datos)) {
            return $datos;
        }
    }
    $jwks = clerk_api('/jwks');
    $claves = [];
    foreach (($jwks['keys'] ?? []) as $k) {
        if (!empty($k['kid']) && ($pem = jwk_a_pem($k))) {
            $claves[$k['kid']] = $pem;
        }
    }
    if ($claves) {
        @file_put_contents($cache, json_encode($claves), LOCK_EX);
    }
    return $claves;
}

// ---------- 1. Verificar el token ----------
[$h64, $p64, $s64] = explode('.', $token);
$cabecera = json_decode(b64url_decode($h64), true);
$claims = json_decode(b64url_decode($p64), true);
if (!is_array($cabecera) || !is_array($claims) || ($cabecera['alg'] ?? '') !== 'RS256' || empty($cabecera['kid'])) {
    salir('token_invalido', 401);
}

$claves = clerk_jwks();
if (!isset($claves[$cabecera['kid']])) {
    $claves = clerk_jwks(true);
}
if (!isset($claves[$cabecera['kid']])) {
    salir('clerk_no_disponible', 502);
}
if (openssl_verify($h64 . '.' . $p64, b64url_decode($s64), $claves[$cabecera['kid']], OPENSSL_ALGO_SHA256) !== 1) {
    salir('token_invalido', 401);
}

$ahora = time();
$margen = 10;
if (($claims['exp'] ?? 0) < $ahora - $margen || ($claims['nbf'] ?? 0) > $ahora + $margen) {
    salir('token_vencido', 401);
}
if (($claims['iss'] ?? '') !== 'https://' . clerk_frontend_api()) {
    salir('token_invalido', 401);
}
// El token debe haberse emitido para este sitio (azp = origen de la página)
$esquema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$origenes = array_filter(array_map('trim', explode(',', clerk_env('CLERK_AUTHORIZED_PARTIES'))));
$origenes[] = $esquema . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
if (!empty($claims['azp']) && !in_array($claims['azp'], $origenes, true)) {
    salir('token_invalido', 401);
}
$clerk_id = (string) ($claims['sub'] ?? '');
if (!preg_match('/^user_[A-Za-z0-9]+$/', $clerk_id)) {
    salir('token_invalido', 401);
}

// ---------- 2. Datos del usuario en Clerk ----------
$cu = clerk_api('/users/' . $clerk_id);
if (!$cu) {
    salir('clerk_no_disponible', 502);
}
$email = '';
foreach (($cu['email_addresses'] ?? []) as $e) {
    if (($e['id'] ?? '') === ($cu['primary_email_address_id'] ?? null) && ($e['verification']['status'] ?? '') === 'verified') {
        $email = strtolower(trim((string) $e['email_address']));
    }
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    salir('sin_email', 400);
}
if (strlen($email) > 50) {
    salir('email_largo', 400);
}
$nombre = trim((string) ($cu['first_name'] ?? '')) ?: ucfirst(strtok($email, '@'));
$apellido = trim((string) ($cu['last_name'] ?? ''));
$nombre = mb_substr($nombre, 0, 50);
$apellido = mb_substr($apellido, 0, 50);
$foto_url = !empty($cu['has_image']) ? (string) ($cu['image_url'] ?? '') : '';

// Descarga la foto del proveedor a assets/img/usuarios (así se ve igual que las demás)
function guardar_foto(string $url, int $id): ?string
{
    if (!preg_match('~^https://~', $url)) {
        return null;
    }
    [$codigo, $bin] = http_get($url);
    if ($codigo !== 200 || $bin === '' || strlen($bin) >= 5 * 1024 * 1024) {
        return null;
    }
    $info = @getimagesizefromstring($bin);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$info['mime'] ?? ''] ?? null;
    if (!$ext) {
        return null;
    }
    $dir = __DIR__ . '/../assets/img/usuarios/';
    $nombre = 'user_' . $id . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    // Misma forma que usa el panel de huésped: assets/img/usuarios/archivo.jpg
    return file_put_contents($dir . $nombre, $bin) ? 'assets/img/usuarios/' . $nombre : null;
}

// ---------- 3. Buscar o crear el usuario local ----------
$stmt = $conn->prepare("SELECT * FROM usuarios WHERE clerk_id = ? LIMIT 1");
$stmt->bind_param('s', $clerk_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    // Cuenta que ya existía con el mismo correo (verificado por Google o Apple): se vincula
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE email = ? LIMIT 1");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        // Si la cuenta local nunca verificó su correo, pudo crearla otra persona con este correo:
        // se cambia su contraseña por una aleatoria para que solo el dueño real (que entra con Google/Apple) tenga acceso.
        if ((int) ($row['is_verified'] ?? 0) !== 1) {
            $nuevaClave = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE usuarios SET password = ?, reset_token_hash = NULL, token = NULL WHERE id = ?");
            $stmt->bind_param('si', $nuevaClave, $row['id']);
            $stmt->execute();
            $stmt->close();
        }
        $stmt = $conn->prepare("UPDATE usuarios SET clerk_id = ?, is_verified = 1 WHERE id = ?");
        $stmt->bind_param('si', $clerk_id, $row['id']);
        $stmt->execute();
        $stmt->close();
    } else {
        // Usuario nuevo: huésped, ya verificado, con un nombre de usuario único
        $base = preg_replace('/[^a-z0-9._-]/', '', strtolower(strtok($email, '@'))) ?: 'huesped';
        $base = substr($base, 0, 40);
        $usuario = $base;
        $stmt = $conn->prepare("SELECT 1 FROM usuarios WHERE usuario = ?");
        for ($i = 1; ; $i++) {
            $stmt->bind_param('s', $usuario);
            $stmt->execute();
            if ($stmt->get_result()->num_rows === 0) {
                break;
            }
            $usuario = $base . $i;
        }
        $stmt->close();

        $password = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT); // no se usa: entra con Google o Apple
        $rol = 'Huésped';
        $stmt = $conn->prepare("INSERT INTO usuarios (nombre, apellido, usuario, email, password, rol, clerk_id, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->bind_param('sssssss', $nombre, $apellido, $usuario, $email, $password, $rol, $clerk_id);
        if (!$stmt->execute()) {
            salir('error', 500);
        }
        $nuevo_id = $stmt->insert_id;
        $stmt->close();

        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmt->bind_param('i', $nuevo_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

// Si no tiene foto, usar la de Google o Apple
if (empty($row['imagen']) && $foto_url !== '' && ($foto = guardar_foto($foto_url, (int) $row['id']))) {
    $stmt = $conn->prepare("UPDATE usuarios SET imagen = ? WHERE id = ?");
    $stmt->bind_param('si', $foto, $row['id']);
    $stmt->execute();
    $stmt->close();
    $row['imagen'] = $foto;
}

// ---------- 4. Iniciar la sesión PHP (igual que el login normal) ----------
App\Core\Auth::login($row);
$_SESSION['auth_clerk'] = true;

$destino = App\Core\Auth::homeFor($row['rol'] ?? null);
salir('ok', 200, ['redirect' => $destino]);
