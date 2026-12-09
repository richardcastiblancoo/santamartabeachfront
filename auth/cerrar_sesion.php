<?php
require_once __DIR__ . '/../app/bootstrap.php';
$con_clerk = !empty($_SESSION['auth_clerk']);
App\Core\Auth::logout();

require_once __DIR__ . '/clerk_config.php';
if (!$con_clerk || !clerk_configurado()) {
    header("location: login.php");
    exit;
}
// Entró con Google / Apple: cerrar también la sesión de Clerk en este navegador
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Cerrando sesión… | Santamartabeachfront</title>
    <style>
        body{margin:0;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1rem;background:#0b0b0b;color:#a3a3a3;font-family:system-ui,sans-serif;font-size:.9rem}
        .spin{width:48px;height:48px;border-radius:9999px;border:3px solid #2d2920;border-top-color:#d4af37;animation:spin .9s linear infinite}
        @keyframes spin{to{transform:rotate(360deg)}}
    </style>
    <?php echo clerk_script_tag(); ?>
</head>

<body>
    <div class="spin" aria-hidden="true"></div>
    <p role="status">Cerrando sesión…</p>
    <script>
        (function () {
            let listo = false;
            const ir = () => { if (!listo) { listo = true; location.replace('login.php'); } };
            setTimeout(ir, 6000); // por si Clerk no responde
            (function mirar(n) {
                if (window.Clerk) {
                    return window.Clerk.load().then(() => window.Clerk.signOut(() => {})).catch(() => {}).finally(ir);
                }
                if (n > 50) return ir();
                setTimeout(() => mirar(n + 1), 100);
            })(0);
        })();
    </script>
    <noscript><meta http-equiv="refresh" content="0;url=login.php"></noscript>
</body>

</html>
