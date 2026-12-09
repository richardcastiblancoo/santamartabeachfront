<?php
require_once __DIR__ . '/../app/bootstrap.php';
$flag = static fn(string $c): string => '/assets/img/flags/' . $c . '-40.png';
$idiomas = ['es' => 'co', 'en' => 'us', 'fr' => 'fr', 'it' => 'it', 'pt' => 'pt'];
?>
<!DOCTYPE html>
<html class="dark" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Santamartabeachfront - Registro</title>
    <meta name="description" content="Crea tu cuenta en Santamartabeachfront y reserva apartamentos frente al mar en Santa Marta de forma rápida y segura.">
    <meta name="theme-color" content="#0b0b0b">
    <link rel="shortcut icon" href="/public/img/logo-def-Photoroom.png" type="image/x-icon">
    <link rel="preload" href="/assets/fonts/plus-jakarta-sans-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/assets/fonts/playfair-display-latin.woff2" as="font" type="font/woff2" crossorigin>
    <style>
        @font-face { font-family: "Plus Jakarta Sans"; font-style: normal; font-weight: 200 800; font-display: optional; src: url(/assets/fonts/plus-jakarta-sans-latin.woff2) format("woff2"); }
        <?php readfile(__DIR__ . '/../css/auth-tailwind.min.css'); ?>
    </style>
    <style>
        html { color-scheme: dark; scrollbar-color: #d4af37 #0b0b0b; }
        .material-symbols-outlined { font-family: "Material Symbols Outlined"; font-weight: normal; font-style: normal; font-size: 24px; line-height: 1; letter-spacing: normal; text-transform: none; display: inline-block; white-space: nowrap; word-wrap: normal; direction: ltr; font-feature-settings: "liga"; -webkit-font-smoothing: antialiased; width: 1em; overflow: hidden; }
        html:not(.ms-ok) .material-symbols-outlined { color: transparent !important; }
        .lang-transition { transition: all .3s cubic-bezier(.4, 0, .2, 1); }
    </style>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;icon_names=close,expand_more,lock,mail,menu,person,visibility,visibility_off&amp;display=block" media="print" onload="this.media='all'">
    <script>
        (function () {
            var ok = function () { document.documentElement.classList.add("ms-ok"); };
            if (document.fonts && document.fonts.load) {
                document.fonts.load('24px "Material Symbols Outlined"', "lock").then(ok, ok);
                setTimeout(ok, 3000);
            } else { ok(); }
        })();
    </script>
</head>

<body class="bg-[#0b0b0b] text-white min-h-screen flex flex-col font-display antialiased overflow-x-hidden">

    <!-- Header con selector de idioma desplegable en escritorio (solo iniciales) -->
    <header class="fixed top-0 left-0 w-full z-50 flex items-center justify-between px-6 py-4 md:px-10 pointer-events-none">
        <div></div>

        <div class="flex items-center gap-4 pointer-events-auto">
            <!-- Menú desplegable de idiomas para Escritorio (se abre al pasar el mouse o con el teclado) -->
            <div class="relative group hidden md:block">
                <button type="button" aria-haspopup="true" class="flex items-center gap-2 px-3.5 py-2 text-xs font-bold rounded-xl bg-black/60 backdrop-blur-md border border-[#2d2920] text-white hover:border-gold-400 transition-colors">
                    <img src="<?= $flag('co') ?>" width="16" height="16" class="w-4 h-4 rounded-full object-cover btn-flag-current" alt="">
                    <span class="sr-only">Idioma:</span>
                    <span class="btn-text-current uppercase">ES</span>
                    <span class="material-symbols-outlined text-sm text-gold-400 transition-transform duration-300 group-hover:rotate-180" aria-hidden="true">expand_more</span>
                </button>

                <!-- Lista desplegable -->
                <div class="absolute right-0 mt-2 w-32 py-2 bg-[#131313] border border-[#2d2920] rounded-2xl shadow-2xl shadow-black/60 opacity-0 invisible group-hover:opacity-100 group-hover:visible group-focus-within:opacity-100 group-focus-within:visible transition-all duration-300 transform origin-top scale-95 group-hover:scale-100 group-focus-within:scale-100 flex flex-col gap-1">
                    <?php foreach ($idiomas as $code => $pais): ?>
                        <button type="button" onclick="changeLanguage('<?= $code ?>')" class="btn-<?= $code ?> lang-transition flex items-center gap-3 w-full px-4 py-2.5 text-xs font-bold text-white hover:bg-gold-400 hover:text-black transition text-left">
                            <img src="<?= $flag($pais) ?>" width="16" height="16" loading="lazy" class="w-4 h-4 rounded-full object-cover" alt=""> <?= strtoupper($code) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Botón del menú móvil -->
            <button type="button" id="menuBtn" class="md:hidden p-2 text-gold-400 bg-[#131313] border border-[#2d2920] rounded-lg shadow-md z-[60] pointer-events-auto">
                <span class="sr-only">Menú</span>
                <span id="menuIcon" class="material-symbols-outlined text-2xl" aria-hidden="true">menu</span>
            </button>
        </div>
    </header>

    <!-- Menú móvil organizado -->
    <div id="mobileMenu" class="fixed inset-0 bg-black/95 z-50 hidden flex flex-col items-center justify-center gap-6 text-white md:hidden backdrop-blur-lg px-6">
        <a href="/" data-key="nav-home" class="font-serif text-3xl font-bold hover:text-gold-400 transition">Inicio</a>

        <div class="flex flex-col items-center gap-3 w-full max-w-sm">
            <hr class="w-full border-[#2d2920] mb-2">
            <p class="text-xs font-bold tracking-[0.25em] text-gold-400 uppercase">Seleccionar Idioma</p>

            <div class="grid grid-cols-2 gap-3 w-full">
                <?php foreach ($idiomas as $code => $pais): ?>
                    <button type="button" onclick="changeLanguage('<?= $code ?>')" class="btn-<?= $code ?> lang-transition <?= $code === 'pt' ? 'col-span-2 ' : '' ?>flex items-center justify-center gap-3 px-4 py-3 rounded-2xl border border-[#2d2920] bg-[#131313] hover:border-gold-400 transition">
                        <img src="<?= $flag($pais) ?>" width="24" height="24" loading="lazy" class="w-6 h-6 rounded-full object-cover" alt="">
                        <span class="text-base font-bold"><?= strtoupper($code) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <button type="button" onclick="toggleMenu()" class="mt-4 px-8 py-2.5 border border-gold-400/60 text-gold-300 rounded-full text-sm font-bold hover:bg-gold-400 hover:text-black transition">
            <span data-key="btn-close">Cerrar</span>
        </button>
    </div>

    <div class="flex flex-1 w-full min-h-screen">
        <!-- Columna izquierda: video y marca (solo en pantallas grandes) -->
        <div class="hidden lg:flex lg:w-1/2 relative overflow-hidden bg-[#131313] border-r border-[#2d2920]">
            <picture>
                <!-- En celular esta columna no se ve: no se descarga la foto -->
                <source media="(max-width: 1023px)" srcset="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==">
                <img src="/public/img/portada-reserva.webp" alt="" fetchpriority="high" decoding="async" class="absolute inset-0 w-full h-full object-cover">
            </picture>
            <?php include APP_DIR . '/Views/auth/video_lateral.php'; ?>
            <div class="av-capa absolute inset-0 bg-black/55"></div>

            <a href="/" class="absolute top-10 left-10 z-20 flex items-center gap-3">
                <img src="/public/img/logo-def-Photoroom-104.webp" alt="" width="52" height="52" class="h-[52px] w-auto">
                <span class="text-white text-xl font-black tracking-tight uppercase">
                    Santamarta<span class="text-gold-400">beachfront</span>
                </span>
            </a>

            <div class="relative z-10 flex flex-col justify-end p-16 h-full w-full max-w-[720px] mx-auto">
                <div class="mb-8">
                    <p data-key="hero-title" class="font-serif text-white text-5xl font-bold leading-tight mb-4">Bienvenido al paraíso</p>
                    <span class="block w-16 h-0.5 bg-gold-400 mb-5" aria-hidden="true"></span>
                    <p data-key="hero-desc" class="text-neutral-200 text-lg font-medium leading-relaxed max-w-md">Gestiona tus reservas, planifica tus vacaciones o administra tus propiedades frente al mar en Santa Marta de forma segura.</p>
                </div>
                <div class="flex items-center gap-4 py-4 px-6 bg-black/60 backdrop-blur-md rounded-2xl border border-gold-400/30 w-fit text-white">
                    <div class="flex -space-x-2" aria-hidden="true">
                        <div class="size-8 rounded-full bg-gold-400 text-black font-bold border-2 border-[#0b0b0b] flex items-center justify-center text-[10px]">SB</div>
                        <div class="size-8 rounded-full bg-gold-200 text-black font-bold border-2 border-[#0b0b0b] flex items-center justify-center text-[10px]">ST</div>
                    </div>
                    <span data-key="social-proof" class="text-sm font-bold">+100 Usuarios confían en nosotros</span>
                </div>
            </div>
        </div>

        <!-- Columna derecha: formulario de registro -->
        <main class="flex w-full lg:w-1/2 flex-col justify-center items-center p-6 sm:p-12 lg:p-24 bg-[#0b0b0b] pt-24 md:pt-12">
            <div class="w-full max-w-[480px] flex flex-col gap-6">
                <a href="/" class="lg:hidden flex items-center gap-2 self-start">
                    <img src="/public/img/logo-def-Photoroom-104.webp" alt="" width="40" height="40" class="h-10 w-auto">
                    <span class="text-white text-base font-black tracking-tight uppercase">Santamarta<span class="text-gold-400">beachfront</span></span>
                </a>
                <div class="flex flex-col gap-2">
                    <h1 data-key="reg-title" class="font-serif text-3xl sm:text-4xl font-bold tracking-tight text-white">Crea tu cuenta de hospedaje</h1>
                    <span class="block w-12 h-0.5 bg-gold-400 my-2" aria-hidden="true"></span>
                    <p data-key="reg-subtitle" class="text-neutral-400">Únete a nuestra comunidad para empezar.</p>
                </div>

                <nav class="flex border-b border-[#2d2920] w-full" aria-label="Acceso">
                    <a href="login.php" class="flex flex-1 items-center justify-center border-b-[3px] border-b-transparent pb-3 pt-2 text-neutral-400 hover:text-gold-300 transition-colors">
                        <span data-key="tab-login" class="text-sm font-bold leading-normal">Iniciar Sesión</span>
                    </a>
                    <a aria-current="page" class="flex flex-1 items-center justify-center border-b-[3px] border-b-gold-400 text-white pb-3 pt-2">
                        <span data-key="tab-register" class="text-sm font-bold leading-normal">Registrarse</span>
                    </a>
                </nav>

                <?= flash_alert('registro_error') ?>
                <form action="registro_usuario_be.php" method="POST" class="flex flex-col gap-4">
                    <?= csrf_field() ?>
                    <div class="flex flex-col sm:flex-row gap-4">
                        <label class="flex flex-col flex-1 gap-2">
                            <span data-key="label-name" class="text-sm font-bold text-white">Nombre</span>
                            <input name="nombre" autocomplete="given-name" class="form-input w-full rounded-xl border-[#2d2920] bg-[#1b1a17] text-white placeholder:text-neutral-500 h-12 px-4 focus:border-gold-400 focus:ring-gold-400" placeholder="Juan" type="text" required />
                        </label>
                        <label class="flex flex-col flex-1 gap-2">
                            <span data-key="label-lastname" class="text-sm font-bold text-white">Apellido</span>
                            <input name="apellido" autocomplete="family-name" class="form-input w-full rounded-xl border-[#2d2920] bg-[#1b1a17] text-white placeholder:text-neutral-500 h-12 px-4 focus:border-gold-400 focus:ring-gold-400" placeholder="Pérez" type="text" required />
                        </label>
                    </div>

                    <label class="flex flex-col gap-2">
                        <span data-key="label-username" class="text-sm font-bold text-white">Nombre de usuario</span>
                        <input name="usuario" autocomplete="username" class="form-input w-full rounded-xl border-[#2d2920] bg-[#1b1a17] text-white placeholder:text-neutral-500 h-12 px-4 focus:border-gold-400 focus:ring-gold-400" placeholder="Ej: Juan77" type="text" required />
                    </label>

                    <label class="flex flex-col gap-2">
                        <span data-key="label-email" class="text-sm font-bold text-white">Correo electrónico</span>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gold-400 material-symbols-outlined" aria-hidden="true">mail</span>
                            <input name="email" autocomplete="email" class="form-input w-full rounded-xl border-[#2d2920] bg-[#1b1a17] text-white placeholder:text-neutral-500 h-12 pl-11 focus:border-gold-400 focus:ring-gold-400" placeholder="correo@ejemplo.com" type="email" required />
                        </div>
                    </label>

                    <label class="flex flex-col gap-2">
                        <span data-key="label-pass" class="text-sm font-bold text-white">Contraseña</span>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gold-400 material-symbols-outlined" aria-hidden="true">lock</span>
                            <input name="password" minlength="8" maxlength="128" autocomplete="new-password" class="form-input w-full rounded-xl border-[#2d2920] bg-[#1b1a17] text-white placeholder:text-neutral-500 h-12 pl-11 focus:border-gold-400 focus:ring-gold-400" placeholder="••••••••" type="password" required />
                        </div>
                    </label>

                    <button type="submit" class="w-full rounded-xl h-12 bg-gold-400 text-black font-extrabold tracking-wide shadow-lg shadow-black/40 hover:bg-gold-300 transition-colors mt-4">
                        <span data-key="btn-create">Crear cuenta</span>
                    </button>
                </form>

                <?php include APP_DIR . '/Views/auth/clerk_social.php'; ?>

                <p class="text-center text-sm text-neutral-400">
                    <span data-key="have-account">¿Ya tienes una cuenta?</span> <a data-key="link-login" class="text-gold-400 font-bold hover:text-gold-300 hover:underline" href="login.php">Inicia sesión aquí</a>
                </p>
            </div>
        </main>
    </div>

    <script src="/js/registro.js"></script>

</body>

</html>
