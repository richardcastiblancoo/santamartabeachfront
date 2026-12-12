<?php require_once __DIR__ . '/../app/bootstrap.php'; ?>
<!DOCTYPE html>
<html class="dark" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>¡Gracias por tu reserva!</title>
    <link rel="stylesheet" href="/css/gracias-tailwind.min.css?v=<?= @filemtime(__DIR__ . '/../css/gracias-tailwind.min.css') ?: 1 ?>">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;700&display=swap" rel="stylesheet" />
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
</head>

<body class="bg-[#101c22] text-white flex items-center justify-center min-h-screen p-4">
    <div class="max-w-md w-full text-center bg-slate-900 p-10 rounded-3xl border border-slate-800 shadow-2xl">
        <div class="size-20 bg-green-500/10 text-green-500 rounded-full flex items-center justify-center mx-auto mb-6">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
            </svg>
        </div>
        <h1 class="text-3xl font-extrabold mb-4">¡Solicitud Enviada!</h1>
        <p class="text-slate-400 mb-8">
            Hemos recibido tu solicitud para <strong>Santamarta Beachfront</strong>.
            Te hemos enviado un correo con los detalles y nos pondremos en contacto contigo pronto.
        </p>
        <a href="/" class="inline-block w-full py-4 bg-[#13a4ec] text-white rounded-xl font-bold hover:bg-sky-500 transition-all">
            Volver al inicio
        </a>
    </div>
</body>

</html>