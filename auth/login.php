<?php
require_once __DIR__ . '/../app/bootstrap.php';
?>
<!DOCTYPE html>
<html class="dark" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Santamartabeachfront - Login</title>
    <meta name="description" content="Inicia sesión en Santamartabeachfront para gestionar tus reservas de apartamentos frente al mar en Santa Marta.">
    <meta name="theme-color" content="#0b0b0b">
    <link rel="shortcut icon" href="/public/img/logo-def-Photoroom.png" type="image/x-icon">
    <link rel="preload" href="/assets/fonts/plus-jakarta-sans-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/assets/fonts/playfair-display-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preconnect" href="https://challenges.cloudflare.com">
    <style>
        @font-face { font-family: "Plus Jakarta Sans"; font-style: normal; font-weight: 200 800; font-display: optional; src: url(/assets/fonts/plus-jakarta-sans-latin.woff2) format("woff2"); }
        <?php readfile(__DIR__ . '/../css/auth-tailwind.min.css'); ?>
    </style>
    <style>
        html { color-scheme: dark; scrollbar-color: #d4af37 #0b0b0b; }
        .material-symbols-outlined { font-family: "Material Symbols Outlined"; font-weight: normal; font-style: normal; font-size: 24px; line-height: 1; letter-spacing: normal; text-transform: none; display: inline-block; white-space: nowrap; word-wrap: normal; direction: ltr; font-feature-settings: "liga"; -webkit-font-smoothing: antialiased; width: 1em; overflow: hidden; }
        html:not(.ms-ok) .material-symbols-outlined { color: transparent !important; }
        .lang-transition { transition: all .3s cubic-bezier(.4, 0, .2, 1); }
        /* El recuadro de Cloudflare reserva su alto para no mover el formulario al aparecer */
        .cf-turnstile { min-height: 65px; }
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
    <!-- Cloudflare Turnstile: se carga UNA sola vez (antes estaba repetido y salía el aviso en consola) -->
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
</head>

<body class="bg-[#0b0b0b] text-white min-h-screen flex flex-col font-display antialiased overflow-x-hidden">
    <header class="fixed top-0 left-0 w-full z-50 flex items-center justify-end px-6 py-4 md:px-10 pointer-events-none">
        <!-- Menú Escritorio -->
        <div class="hidden md:block relative pointer-events-auto">
            <button
                type="button"
                onclick="toggleLangHeaderDesktop(event)"
                id="langBtnDesktop"
                aria-haspopup="true"
                class="flex items-center gap-2 bg-black/60 backdrop-blur-md px-3 py-2 rounded-xl border border-[#2d2920] text-white text-xs font-bold hover:border-gold-400 transition-colors">
                <svg class="w-4 h-4 rounded-full object-cover flex-shrink-0" viewBox="0 0 900 600" aria-hidden="true">
                    <rect width="900" height="300" fill="#FCD116" />
                    <rect width="900" height="150" y="300" fill="#003893" />
                    <rect width="900" height="150" y="450" fill="#CE1126" />
                </svg>
                <span class="sr-only">Idioma:</span>
                <span id="currentLangDesktopText">ES</span>
                <span class="material-symbols-outlined text-sm text-gold-400" aria-hidden="true">expand_more</span>
            </button>
            <ul
                id="langMenuDesktop"
                class="hidden absolute right-0 mt-2 w-40 bg-[#131313] border border-[#2d2920] rounded-xl py-2 shadow-2xl shadow-black/60 z-50">
                <li>
                    <button type="button" onclick="selectLanguage('es')" class="flex items-center gap-2.5 w-full text-left px-4 py-2 text-[11px] text-white font-bold hover:bg-gold-400 hover:text-black transition-colors">
                        <svg class="w-4 h-4 rounded-full object-cover flex-shrink-0" viewBox="0 0 900 600" aria-hidden="true">
                            <rect width="900" height="300" fill="#FCD116" />
                            <rect width="900" height="150" y="300" fill="#003893" />
                            <rect width="900" height="150" y="450" fill="#CE1126" />
                        </svg>
                        <span>ESPAÑOL</span>
                    </button>
                </li>
                <li>
                    <button type="button" onclick="selectLanguage('en')" class="flex items-center gap-2.5 w-full text-left px-4 py-2 text-[11px] text-white font-bold hover:bg-gold-400 hover:text-black transition-colors">
                        <svg class="w-4 h-4 rounded-full object-cover flex-shrink-0" viewBox="0 0 741 390" aria-hidden="true">
                            <rect width="741" height="390" fill="#b22234" />
                            <path d="M0 30h741M0 90h741M0 150h741M0 210h741M0 270h741M0 330h741" stroke="#fff" stroke-width="30" />
                            <rect width="296.4" height="210" fill="#3c3b6e" />
                        </svg>
                        <span>ENGLISH</span>
                    </button>
                </li>
                <li>
                    <button type="button" onclick="selectLanguage('fr')" class="flex items-center gap-2.5 w-full text-left px-4 py-2 text-[11px] text-white font-bold hover:bg-gold-400 hover:text-black transition-colors">
                        <svg class="w-4 h-4 rounded-full object-cover flex-shrink-0" viewBox="0 0 3 2" aria-hidden="true">
                            <rect width="1" height="2" fill="#002395" />
                            <rect width="1" height="2" x="1" fill="#fff" />
                            <rect width="1" height="2" x="2" fill="#ed2939" />
                        </svg>
                        <span>FRANÇAIS</span>
                    </button>
                </li>
                <li>
                    <button type="button" onclick="selectLanguage('it')" class="flex items-center gap-2.5 w-full text-left px-4 py-2 text-[11px] text-white font-bold hover:bg-gold-400 hover:text-black transition-colors">
                        <svg class="w-4 h-4 rounded-full object-cover flex-shrink-0" viewBox="0 0 3 2" aria-hidden="true">
                            <rect width="1" height="2" fill="#009246" />
                            <rect width="1" height="2" x="1" fill="#fff" />
                            <rect width="1" height="2" x="2" fill="#ce2b37" />
                        </svg>
                        <span>ITALIANO</span>
                    </button>
                </li>
                <li>
                    <button type="button" onclick="selectLanguage('pt')" class="flex items-center gap-2.5 w-full text-left px-4 py-2 text-[11px] text-white font-bold hover:bg-gold-400 hover:text-black transition-colors">
                        <svg class="w-4 h-4 rounded-full object-cover flex-shrink-0" viewBox="0 0 600 400" aria-hidden="true">
                            <rect width="240" height="400" fill="#046A38" />
                            <rect width="360" height="400" x="240" fill="#DA291C" />
                            <circle cx="240" cy="200" r="70" fill="#F2C94C" />
                            <rect width="50" height="60" x="215" y="170" fill="#FFFFFF" rx="3" />
                            <path d="M215 210 Q240 240 265 210 Z" fill="#FFFFFF" />
                            <rect width="50" height="60" x="215" y="170" fill="none" stroke="#DA291C" stroke-width="8" rx="3" />
                        </svg>
                        <span>PORTUGUÊS</span>
                    </button>
                </li>
            </ul>
        </div>

        <button
            type="button"
            id="menuBtn"
            onclick="toggleMenu()"
            class="md:hidden p-2 text-gold-400 bg-[#131313] border border-[#2d2920] rounded-lg shadow-md z-[60] pointer-events-auto">
            <span class="sr-only">Menú</span>
            <span id="menuIcon" class="material-symbols-outlined text-2xl" aria-hidden="true">menu</span>
        </button>
    </header>

    <!-- Menú Móvil -->
    <div
        id="mobileMenu"
        class="fixed inset-0 bg-black/95 z-50 hidden flex flex-col items-center justify-center gap-8 text-white md:hidden backdrop-blur-lg">
        <a href="/" data-key="nav-home" class="font-serif text-3xl font-bold hover:text-gold-400 transition">
            Inicio
        </a>
        <div class="flex flex-col items-center gap-4 w-full px-10">
            <hr class="w-full border-[#2d2920] mb-2">
            <p class="text-xs font-bold tracking-[0.25em] text-gold-400 uppercase">
                Seleccionar Idioma
            </p>
            <div class="relative w-full max-w-[200px]">
                <button
                    type="button"
                    onclick="toggleLangHeaderMobile(event)"
                    id="langBtnMobileHeader"
                    class="flex items-center justify-between w-full bg-[#131313] border border-[#2d2920] px-4 py-3 rounded-2xl text-white font-bold text-sm">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 rounded-full object-cover flex-shrink-0" viewBox="0 0 900 600" aria-hidden="true">
                            <rect width="900" height="300" fill="#FCD116" />
                            <rect width="900" height="150" y="300" fill="#003893" />
                            <rect width="900" height="150" y="450" fill="#CE1126" />
                        </svg>
                        <span>ESPAÑOL</span>
                    </div>
                    <span class="material-symbols-outlined text-gold-400" aria-hidden="true">expand_more</span>
                </button>
                <ul
                    id="langMenuMobileHeader"
                    class="hidden absolute left-0 right-0 mt-2 bg-[#131313] border border-[#2d2920] rounded-2xl py-2 shadow-2xl z-50">
                    <li>
                        <button type="button" onclick="selectLanguage('es')" class="flex items-center gap-2.5 w-full text-left px-4 py-2.5 text-xs text-white font-bold hover:bg-gold-400 hover:text-black transition-colors">
                            <svg class="w-5 h-5 rounded-full object-cover flex-shrink-0" viewBox="0 0 900 600" aria-hidden="true">
                                <rect width="900" height="300" fill="#FCD116" />
                                <rect width="900" height="150" y="300" fill="#003893" />
                                <rect width="900" height="150" y="450" fill="#CE1126" />
                            </svg>
                            <span>ESPAÑOL</span>
                        </button>
                    </li>
                    <li>
                        <button type="button" onclick="selectLanguage('en')" class="flex items-center gap-2.5 w-full text-left px-4 py-2.5 text-xs text-white font-bold hover:bg-gold-400 hover:text-black transition-colors">
                            <svg class="w-5 h-5 rounded-full object-cover flex-shrink-0" viewBox="0 0 741 390" aria-hidden="true">
                                <rect width="741" height="390" fill="#b22234" />
                                <path d="M0 30h741M0 90h741M0 150h741M0 210h741M0 270h741M0 330h741" stroke="#fff" stroke-width="30" />
                                <rect width="296.4" height="210" fill="#3c3b6e" />
                            </svg>
                            <span>ENGLISH</span>
                        </button>
                    </li>
                    <li>
                        <button type="button" onclick="selectLanguage('fr')" class="flex items-center gap-2.5 w-full text-left px-4 py-2.5 text-xs text-white font-bold hover:bg-gold-400 hover:text-black transition-colors">
                            <svg class="w-5 h-5 rounded-full object-cover flex-shrink-0" viewBox="0 0 3 2" aria-hidden="true">
                                <rect width="1" height="2" fill="#002395" />
                                <rect width="1" height="2" x="1" fill="#fff" />
                                <rect width="1" height="2" x="2" fill="#ed2939" />
                            </svg>
                            <span>FRANÇAIS</span>
                        </button>
                    </li>
                    <li>
                        <button type="button" onclick="selectLanguage('it')" class="flex items-center gap-2.5 w-full text-left px-4 py-2.5 text-xs text-white font-bold hover:bg-gold-400 hover:text-black transition-colors">
                            <svg class="w-5 h-5 rounded-full object-cover flex-shrink-0" viewBox="0 0 3 2" aria-hidden="true">
                                <rect width="1" height="2" fill="#009246" />
                                <rect width="1" height="2" x="1" fill="#fff" />
                                <rect width="1" height="2" x="2" fill="#ce2b37" />
                            </svg>
                            <span>ITALIANO</span>
                        </button>
                    </li>
                    <li>
                        <button type="button" onclick="selectLanguage('pt')" class="flex items-center gap-2.5 w-full text-left px-4 py-2.5 text-xs text-white font-bold hover:bg-gold-400 hover:text-black transition-colors">
                            <svg class="w-5 h-5 rounded-full object-cover flex-shrink-0" viewBox="0 0 600 400" aria-hidden="true">
                                <rect width="240" height="400" fill="#046A38" />
                                <rect width="360" height="400" x="240" fill="#DA291C" />
                                <circle cx="240" cy="200" r="70" fill="#F2C94C" />
                                <rect width="50" height="60" x="215" y="170" fill="#FFFFFF" rx="3" />
                                <path d="M215 210 Q240 240 265 210 Z" fill="#FFFFFF" />
                                <rect width="50" height="60" x="215" y="170" fill="none" stroke="#DA291C" stroke-width="8" rx="3" />
                            </svg>
                            <span>PORTUGUÊS</span>
                        </button>
                    </li>
                </ul>
            </div>
        </div>
        <button
            type="button"
            onclick="toggleMenu()"
            class="mt-4 px-8 py-2 border border-gold-400/60 text-gold-300 rounded-full text-sm font-bold hover:bg-gold-400 hover:text-black transition-all">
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
                    <p data-key="hero-title" class="font-serif text-white text-5xl font-bold leading-tight mb-4">
                        Bienvenido al paraíso
                    </p>
                    <span class="block w-16 h-0.5 bg-gold-400 mb-5" aria-hidden="true"></span>
                    <p data-key="hero-desc" class="text-neutral-200 text-lg font-medium leading-relaxed max-w-md">
                        Gestiona tus reservas, planifica tus vacaciones o administra tus propiedades frente al mar en Santa Marta de forma segura.
                    </p>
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

        <!-- Columna derecha: formulario -->
        <main class="flex w-full lg:w-1/2 flex-col justify-center items-center p-6 pt-24 sm:p-12 lg:p-24 bg-[#0b0b0b]">
            <div class="w-full max-w-[480px] flex flex-col gap-8">
                <a href="/" class="lg:hidden flex items-center gap-2 self-start">
                    <img src="/public/img/logo-def-Photoroom-104.webp" alt="" width="40" height="40" class="h-10 w-auto">
                    <span class="text-white text-base font-black tracking-tight uppercase">Santamarta<span class="text-gold-400">beachfront</span></span>
                </a>
                <div class="flex flex-col gap-2">
                    <h1 data-key="form-title" class="font-serif text-3xl sm:text-4xl font-bold tracking-tight text-white">
                        Acceso a la plataforma de Huéspedes
                    </h1>
                    <span class="block w-12 h-0.5 bg-gold-400 my-2" aria-hidden="true"></span>
                    <p data-key="form-subtitle" class="text-neutral-400">
                        Ingresa tus datos para continuar explorando.
                    </p>
                </div>
                <nav class="flex border-b border-[#2d2920] w-full" aria-label="Acceso">
                    <a aria-current="page" class="flex flex-1 items-center justify-center border-b-[3px] border-b-gold-400 text-white pb-3 pt-2">
                        <span data-key="tab-login" class="text-sm font-bold leading-normal">Iniciar Sesión</span>
                    </a>
                    <a href="/auth/registro.php" class="flex flex-1 items-center justify-center border-b-[3px] border-b-transparent text-neutral-400 pb-3 pt-2 hover:text-gold-300 transition-colors">
                        <span data-key="tab-register" class="text-sm font-bold leading-normal">Registrarse</span>
                    </a>
                </nav>
                <?= flash_alert('login_error', 'login_ok') ?>
                <form action="login_usuario_be.php" method="POST" class="flex flex-col gap-5">
                    <?= csrf_field() ?>
                    <label class="flex flex-col gap-2">
                        <span data-key="label-user" class="text-sm font-bold text-white">Usuario</span>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gold-400 material-symbols-outlined" aria-hidden="true">person</span>
                            <input
                                name="usuario"
                                data-key="placeholder-user"
                                autocomplete="username"
                                class="form-input w-full rounded-xl border-[#2d2920] bg-[#1b1a17] text-white placeholder:text-neutral-500 h-12 pl-11 focus:border-gold-400 focus:ring-gold-400"
                                placeholder="Ej: JuanPerez"
                                type="text"
                                required />
                        </div>
                    </label>
                    <label class="flex flex-col gap-2">
                        <span data-key="label-pass" class="text-sm font-bold text-white">Contraseña</span>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gold-400 material-symbols-outlined" aria-hidden="true">lock</span>
                            <input
                                id="passwordInput"
                                name="password"
                                data-key="placeholder-pass"
                                autocomplete="current-password"
                                class="form-input w-full rounded-xl border-[#2d2920] bg-[#1b1a17] text-white placeholder:text-neutral-500 h-12 pl-11 pr-12 focus:border-gold-400 focus:ring-gold-400"
                                placeholder="••••••••"
                                type="password"
                                required />
                            <button
                                type="button"
                                onclick="togglePassword()"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-neutral-400 hover:text-gold-400 transition-colors"
                                aria-label="Mostrar contraseña">
                                <span id="passwordIcon" class="material-symbols-outlined" aria-hidden="true">visibility</span>
                            </button>
                        </div>
                    </label>

                    <!-- Widget de Cloudflare Turnstile dentro del formulario -->
                    <div class="cf-turnstile" data-sitekey="<?= e(\App\Services\Turnstile::siteKey() ?: '0x4AAAAAADOhGMjKIxGqA8YD') ?>" data-theme="dark"></div>

                    <button
                        type="submit"
                        class="w-full rounded-xl h-12 bg-gold-400 text-black font-extrabold tracking-wide shadow-lg shadow-black/40 hover:bg-gold-300 transition-colors">
                        <span data-key="btn-enter">Entrar</span>
                    </button>
                </form>

                <?php include APP_DIR . '/Views/auth/clerk_social.php'; ?>

                <p class="text-center text-sm text-neutral-400">
                    <span data-key="no-account">¿No tienes una cuenta?</span>
                    <a data-key="link-register" class="text-gold-400 font-bold hover:text-gold-300 hover:underline" href="/auth/registro.php">Regístrate aquí</a>
                </p>
            </div>
        </main>
    </div>

    <script src="/js/login.js"></script>

    <script>
        function toggleLangHeaderDesktop(e) {
            e.stopPropagation();
            document.getElementById('langMenuDesktop').classList.toggle('hidden');
        }

        function toggleLangHeaderMobile(e) {
            e.stopPropagation();
            document.getElementById('langMenuMobileHeader').classList.toggle('hidden');
        }

        function selectLanguage(lang) {
            document.getElementById('langMenuDesktop')?.classList.add('hidden');
            document.getElementById('langMenuMobileHeader')?.classList.add('hidden');
            if (typeof changeLanguage === 'function') {
                changeLanguage(lang);
            }
        }
        window.addEventListener('click', () => {
            document.getElementById('langMenuDesktop')?.classList.add('hidden');
            document.getElementById('langMenuMobileHeader')?.classList.add('hidden');
        });

        function togglePassword() {
            const passwordInput = document.getElementById('passwordInput');
            const passwordIcon = document.getElementById('passwordIcon');
            const show = passwordInput.type === 'password';
            passwordInput.type = show ? 'text' : 'password';
            passwordIcon.textContent = show ? 'visibility_off' : 'visibility';
            passwordIcon.parentElement.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
        }
    </script>
</body>

</html>
