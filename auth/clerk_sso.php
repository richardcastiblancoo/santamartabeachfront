<?php
require_once __DIR__ . '/../app/bootstrap.php';
// Página a la que vuelve Clerk después de Google / Apple: termina el inicio de sesión
require_once APP_DIR . '/Config/clerk.php';
if (!clerk_configurado()) {
    header('Location: /auth/login.php');
    exit;
}
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Iniciando sesión… | Santamartabeachfront</title>
    <style>
        *{box-sizing:border-box;margin:0}
        body{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1.5rem;background:#0b0b0b;color:#f5f5f5;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}
        .card{width:100%;max-width:24rem;background:#131313;border:1px solid #2d2920;border-radius:1.5rem;padding:2.5rem 1.75rem;text-align:center;position:relative;overflow:hidden;box-shadow:0 25px 60px rgba(0,0,0,.7);animation:in .5s cubic-bezier(.2,1.3,.4,1) both}
        .card::before{content:"";position:absolute;inset:0 0 auto;height:3px;background:var(--c,#d4af37)}
        .spin{width:64px;height:64px;margin:0 auto 1.5rem;border-radius:9999px;border:3px solid #2d2920;border-top-color:#d4af37;animation:spin .9s linear infinite}
        .x{width:64px;height:64px;margin:0 auto 1.5rem;border-radius:9999px;background:#dc2626;display:none;align-items:center;justify-content:center;animation:pop .5s cubic-bezier(.2,1.5,.4,1)}
        h1{font-family:'Playfair Display',Georgia,serif;font-size:1.4rem;margin-bottom:.5rem}
        p{color:#a3a3a3;font-size:.9rem;line-height:1.5}
        a{display:none;margin-top:1.5rem;padding:.75rem;border-radius:.75rem;background:#d4af37;color:#0b0b0b;font-weight:800;font-size:.85rem;text-decoration:none}
        .error{--c:#dc2626}.error .spin{display:none}.error .x{display:flex}.error a{display:block}
        @keyframes spin{to{transform:rotate(360deg)}}
        @keyframes in{from{opacity:0;transform:translateY(20px) scale(.95)}}
        @keyframes pop{from{transform:scale(0)}}
        @media (prefers-reduced-motion:reduce){.card,.x{animation:none}.spin{animation-duration:3s}}
    </style>
    <?php echo clerk_script_tag(); ?>
</head>

<body>
    <main class="card" id="card" role="status" aria-live="polite">
        <div class="spin" aria-hidden="true"></div>
        <div class="x" aria-hidden="true"><svg width="30" height="30" viewBox="0 0 24 24" fill="none"><path d="M7 7l10 10M17 7L7 17" stroke="#fff" stroke-width="3" stroke-linecap="round"/></svg></div>
        <h1 id="titulo">Iniciando sesión…</h1>
        <p id="texto">Estamos confirmando tu cuenta, un momento.</p>
        <a href="/auth/login.php">Volver al inicio de sesión</a>
    </main>

    <script src="/js/pages/auth-clerk-sso.js?v=<?= @filemtime(APP_ROOT . '/js/pages/auth-clerk-sso.js') ?: 1 ?>"></script>
</body>

</html>
