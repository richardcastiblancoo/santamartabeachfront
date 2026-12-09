<?php
require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireAdmin();

if (!isset($_SESSION['usuario']) || $_SESSION['rol'] != 'Admin') {
    echo '<script>alert("Acceso denegado. Por favor, inicia sesión como administrador."); window.location = "../../auth/login.php";</script>';
    exit;
}
?>
<!DOCTYPE html>
<html class="dark" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Santamartabeachfront - Panel de Administrador</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0b0b0b">
    <?php include APP_DIR . '/Views/admin/head.php'; ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.css" />
    <script src="https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.js.iife.js"></script>
    <style>
        .color-swatch-active { box-shadow: 0 0 0 2px #131313, 0 0 0 4px #d4af37; }
    </style>
</head>

<body class="bg-[#0b0b0b] text-neutral-100 antialiased overflow-hidden">

    <div class="flex h-screen w-full">
        <?php $adminActivo = 'configuracion'; include APP_DIR . '/Views/admin/sidebar.php'; ?>

        <div class="flex flex-col flex-1 min-w-0">
            <header class="h-16 bg-card-dark border-b border-[#2d2920] flex items-center justify-between px-6 sticky top-0 z-10">
                <div class="flex items-center gap-4">
                    <button onclick="adminMenu(true)" data-admin-menu aria-label="Abrir menú" class="md:hidden text-text-secondary hover:text-primary">
                        <span class="material-symbols-outlined">menu</span>
                    </button>
                    <h2 class="text-lg font-bold text-white hidden sm:block">Ajustes de Cuenta</h2>
                </div>
                <div class="flex items-center gap-4 flex-1 justify-end">
                    <button id="start-tour-btn" class="group flex items-center justify-center gap-2 h-10 px-4 rounded-full border border-gold-400/60 text-gold-300 hover:bg-gold-400 hover:text-black transition-colors text-sm font-semibold">
                        <span class="material-symbols-outlined text-lg">help</span>
                        <span class="hidden sm:inline">Guía del Panel</span>
                    </button>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto p-4 md:p-8 space-y-8 scroll-smooth bg-background-dark">
                <div class="flex flex-col lg:flex-row gap-8">
                    <div class="w-full lg:w-64 shrink-0 space-y-1">
                        <h3 class="px-4 py-2 text-xs font-semibold text-text-secondary uppercase tracking-wider mb-2">Administración</h3>
                        <button class="w-full flex items-center gap-3 px-4 py-3 rounded-lg bg-card-dark text-primary border-l-4 border-primary shadow-sm" id="btn-profile" onclick="showTab('profile')">
                            <span class="material-symbols-outlined">person</span>
                            <span class="text-sm font-semibold">Perfil Personal</span>
                        </button>
                        <button class="w-full flex items-center gap-3 px-4 py-3 rounded-lg text-text-secondary hover:bg-card-dark hover:text-white transition-colors group" id="btn-security" onclick="showTab('security')">
                            <span class="material-symbols-outlined group-hover:text-white transition-colors">lock</span>
                            <span class="text-sm font-medium">Seguridad</span>
                        </button>
                    </div>

                    <div class="flex-1">
                        <div class="space-y-6" id="profile-settings">
                            <div class="bg-card-dark rounded-xl border border-[#2d2920] shadow-sm p-6">
                                <div class="mb-8 pb-4 border-b border-[#2d2920]">
                                    <h2 class="text-xl font-bold text-white">Perfil Personal</h2>
                                    <p class="text-sm text-text-secondary mt-1">Actualiza tu información pública y datos de contacto.</p>
                                </div>
                                <form action="actualizar_perfil_be.php" method="POST" enctype="multipart/form-data" class="flex flex-col md:flex-row gap-8">
                                    <input type="hidden" name="update_profile" value="1">
                                    <div class="flex flex-col items-center gap-4">
                                        <div class="relative group">
                                            <div class="size-32 rounded-full overflow-hidden bg-[#1b1a17] border-2 border-[#2d2920]">
                                                <img id="cfg-foto" alt="Foto de perfil" width="128" height="128" class="w-full h-full object-cover transition-transform duration-500" src="<?php echo !empty($_SESSION['imagen']) ? '/assets/img/usuarios/' . rawurlencode(basename($_SESSION['imagen'])) : '/php/avatar.php?name=' . rawurlencode(trim(($_SESSION['nombre'] ?? '') . ' ' . ($_SESSION['apellido'] ?? ''))); ?>" />
                                            </div>
                                            <label for="file-upload" title="Cambiar foto" class="absolute bottom-0 right-0 bg-primary hover:bg-primary-hover text-black p-2 rounded-full shadow-lg border-2 border-[#2d2920] transition-all scale-90 group-hover:scale-100 cursor-pointer">
                                                <span class="material-symbols-outlined text-sm" aria-hidden="true">photo_camera</span><span class="sr-only">Cambiar foto</span>
                                            </label>
                                            <input id="file-upload" name="imagen" type="file" class="hidden" accept="image/jpeg,image/png,image/gif,image/webp" onchange="previewFoto(this)">
                                        </div>
                                        <div class="text-center">
                                            <p class="text-xs text-text-secondary">Sube una imagen de al menos 400x400px</p>
                                            <button type="submit" name="borrar_imagen" value="1" onclick="return confirmarBorrarFoto(this)" class="mt-2 text-xs font-bold text-primary hover:underline">Eliminar foto</button>
                                        </div>
                                    </div>
                                    <div class="flex-1 space-y-5">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <div class="space-y-2">
                                                <label for="cfg-nombre" class="block text-sm font-medium text-white">Nombre</label>
                                                <input id="cfg-nombre" name="nombre" class="w-full bg-[#1b1a17] border-none rounded-lg h-10 px-4 text-sm focus:ring-2 focus:ring-primary/50 text-white" type="text" value="<?php echo htmlspecialchars((string) ($_SESSION['nombre'] ?? '')); ?>" />
                                            </div>
                                            <div class="space-y-2">
                                                <label for="cfg-apellido" class="block text-sm font-medium text-white">Apellido</label>
                                                <input id="cfg-apellido" name="apellido" class="w-full bg-[#1b1a17] border-none rounded-lg h-10 px-4 text-sm focus:ring-2 focus:ring-primary/50 text-white" type="text" value="<?php echo htmlspecialchars((string) ($_SESSION['apellido'] ?? '')); ?>" />
                                            </div>
                                            <div class="space-y-2 md:col-span-2">
                                                <label for="cfg-email" class="block text-sm font-medium text-white">Correo Electrónico</label>
                                                <input id="cfg-email" name="email" class="w-full bg-[#1b1a17] border-none rounded-lg h-10 px-4 text-sm focus:ring-2 focus:ring-primary/50 text-white" type="email" value="<?php echo htmlspecialchars((string) ($_SESSION['email'] ?? '')); ?>" />
                                            </div>
                                            <div class="space-y-2 md:col-span-2">
                                                <label for="cfg-pass-actual" class="block text-sm font-medium text-white">Contraseña actual <span class="font-normal text-text-secondary">(solo si cambias el correo)</span></label>
                                                <input id="cfg-pass-actual" name="current_password" autocomplete="current-password" class="w-full bg-[#1b1a17] border-none rounded-lg h-10 px-4 text-sm focus:ring-2 focus:ring-primary/50 text-white" type="password" placeholder="••••••••" />
                                            </div>
                                        </div>
                                        <div class="flex items-center justify-end pt-4">
                                            <button class="bg-primary hover:bg-primary-hover text-black px-6 py-2 rounded-lg font-semibold transition-colors" type="submit">Guardar Cambios</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="space-y-6 hidden" id="security-settings">
                            <div class="bg-card-dark rounded-xl border border-[#2d2920] shadow-sm p-6">
                                <div class="mb-6 pb-4 border-b border-[#2d2920]">
                                    <h2 class="text-xl font-bold text-white">Cambio de Usuario</h2>
                                    <p class="text-sm text-text-secondary mt-1">Actualiza tu nombre de usuario.</p>
                                </div>
                                <form action="actualizar_perfil_be.php" method="POST" class="space-y-4 max-w-lg">
                                    <input type="hidden" name="update_username" value="1">
                                    <div class="space-y-2">
                                        <label for="new_username" class="block text-sm font-medium text-white">Usuario</label>
                                        <div class="relative">
                                            <input id="new_username" name="new_username" class="w-full bg-[#1b1a17] border-none rounded-lg h-10 pl-4 pr-10 text-sm focus:ring-2 focus:ring-primary/50 text-white" placeholder="Nombre de usuario" type="password" required value="<?php echo htmlspecialchars((string) ($_SESSION['usuario'] ?? '')); ?>" />
                                            <button type="button" onclick="togglePassword('new_username')" class="absolute right-3 top-1/2 -translate-y-1/2 text-text-secondary hover:text-text-main">
                                                <span class="material-symbols-outlined text-lg">visibility</span>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="pt-2">
                                        <button class="bg-primary hover:bg-primary-hover text-black px-6 py-2 rounded-lg font-semibold transition-colors" type="submit">Actualizar Usuario</button>
                                    </div>
                                </form>
                            </div>

                            <div class="bg-card-dark rounded-xl border border-[#2d2920] shadow-sm p-6">
                                <div class="mb-6 pb-4 border-b border-[#2d2920]">
                                    <h2 class="text-xl font-bold text-white">Cambio de Contraseña</h2>
                                    <p class="text-sm text-text-secondary mt-1">Asegúrate de usar una contraseña segura para proteger tu cuenta.</p>
                                </div>
                                <form action="actualizar_perfil_be.php" method="POST" class="space-y-4 max-w-lg">
                                    <input type="hidden" name="update_password" value="1">
                                    <input type="hidden" data-pass-form>
                                    <div class="space-y-2">
                                        <label for="current_password" class="block text-sm font-medium text-white">Contraseña Actual</label>
                                        <div class="relative">
                                            <input id="current_password" name="current_password" class="w-full bg-[#1b1a17] border-none rounded-lg h-10 pl-4 pr-10 text-sm focus:ring-2 focus:ring-primary/50 text-white" placeholder="••••••••" type="password" autocomplete="current-password" required />
                                            <button type="button" onclick="togglePassword('current_password')" class="absolute right-3 top-1/2 -translate-y-1/2 text-text-secondary hover:text-text-main">
                                                <span class="material-symbols-outlined text-lg">visibility</span>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="space-y-2">
                                        <label for="new_password" class="block text-sm font-medium text-white">Nueva Contraseña</label>
                                        <div class="relative">
                                            <input id="new_password" name="new_password" class="w-full bg-[#1b1a17] border-none rounded-lg h-10 pl-4 pr-10 text-sm focus:ring-2 focus:ring-primary/50 text-white" placeholder="Mínimo 8 caracteres" type="password" minlength="8" autocomplete="new-password" required />
                                            <button type="button" onclick="togglePassword('new_password')" class="absolute right-3 top-1/2 -translate-y-1/2 text-text-secondary hover:text-text-main">
                                                <span class="material-symbols-outlined text-lg">visibility</span>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="space-y-2">
                                        <label for="confirm_password" class="block text-sm font-medium text-white">Confirmar Nueva Contraseña</label>
                                        <div class="relative">
                                            <input id="confirm_password" name="confirm_password" class="w-full bg-[#1b1a17] border-none rounded-lg h-10 pl-4 pr-10 text-sm focus:ring-2 focus:ring-primary/50 text-white" placeholder="Repite la contraseña" type="password" minlength="8" autocomplete="new-password" required />
                                            <button type="button" onclick="togglePassword('confirm_password')" class="absolute right-3 top-1/2 -translate-y-1/2 text-text-secondary hover:text-text-main">
                                                <span class="material-symbols-outlined text-lg">visibility</span>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="pt-2">
                                        <button class="bg-primary hover:bg-primary-hover text-black px-6 py-2 rounded-lg font-semibold transition-colors" type="submit">Actualizar Contraseña</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="/js/configuracion.js"></script>

    <style>
        /* ---------- Alerta animada ---------- */
        .pa-wrap{position:fixed;inset:0;z-index:100;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(0,0,0,.65);backdrop-filter:blur(4px);opacity:0;transition:opacity .3s}
        .pa-wrap.show{opacity:1}
        .pa-card{position:relative;width:100%;max-width:23rem;background:#131313;border:1px solid #2d2920;border-radius:1.5rem;padding:2.25rem 1.75rem 1.75rem;text-align:center;box-shadow:0 25px 60px rgba(0,0,0,.7);overflow:hidden;transform:translateY(24px) scale(.9);transition:transform .45s cubic-bezier(.2,1.4,.4,1)}
        .pa-wrap.show .pa-card{transform:none}
        .pa-card::before{content:"";position:absolute;top:0;left:0;right:0;height:3px;background:var(--pa,#d4af37)}
        .pa-avatar{position:relative;width:104px;height:104px;margin:0 auto 1.25rem}
        .pa-avatar img,.pa-avatar .pa-ini{width:104px;height:104px;border-radius:9999px;object-fit:cover;border:3px solid var(--pa,#d4af37);animation:pa-pop .6s .15s both cubic-bezier(.2,1.5,.4,1)}
        .pa-avatar .pa-ini{display:flex;align-items:center;justify-content:center;background:#1b1a17;color:#d4af37;font-weight:800;font-size:2rem}
        .pa-ring{position:absolute;inset:-9px;border-radius:9999px;border:2px solid var(--pa,#d4af37);opacity:0;animation:pa-ring 1.6s .3s ease-out 2}
        .pa-badge{position:absolute;right:-2px;bottom:-2px;width:36px;height:36px;border-radius:9999px;background:var(--pa,#d4af37);display:flex;align-items:center;justify-content:center;border:3px solid #131313;animation:pa-pop .5s .5s both cubic-bezier(.2,1.6,.4,1)}
        .pa-icon{width:84px;height:84px;margin:0 auto 1.25rem;border-radius:9999px;background:var(--pa,#d4af37);display:flex;align-items:center;justify-content:center;animation:pa-pop .55s .1s both cubic-bezier(.2,1.5,.4,1);box-shadow:0 0 0 10px color-mix(in srgb,var(--pa,#d4af37) 15%,transparent)}
        .pa-svg path{stroke-dasharray:40;stroke-dashoffset:40;animation:pa-draw .45s .55s forwards ease-out}
        .pa-title{font-family:'Playfair Display',Georgia,serif;font-size:1.5rem;font-weight:700;color:#fff;margin-bottom:.4rem;animation:pa-up .5s .35s both}
        .pa-line{display:block;width:3rem;height:2px;background:var(--pa,#d4af37);margin:0 auto .9rem;animation:pa-grow .5s .45s both}
        .pa-msg{font-size:.9rem;color:#a3a3a3;line-height:1.5;animation:pa-up .5s .5s both}
        .pa-btn{margin-top:1.5rem;width:100%;padding:.75rem;border:0;border-radius:.75rem;background:var(--pa,#d4af37);color:#0b0b0b;font-weight:800;font-size:.85rem;cursor:pointer;transition:filter .2s;animation:pa-up .5s .6s both}
        .pa-btn.pa-sec{background:#1b1a17;color:#e6c766;border:1px solid #2d2920;margin-top:.6rem}
        .pa-btn:hover{filter:brightness(1.12)}
        .pa-btn:focus-visible{outline:2px solid #fff;outline-offset:3px}
        .pa-bar{position:absolute;left:0;bottom:0;height:3px;background:var(--pa,#d4af37);opacity:.6;animation:pa-bar linear forwards}
        .pa-spark{position:absolute;width:6px;height:6px;border-radius:9999px;background:#e6c766;top:50%;left:50%;opacity:0;animation:pa-spark 1s .45s ease-out forwards}
        .pa-lock .shackle{transform-origin:16px 11px;animation:pa-lock .7s .5s both cubic-bezier(.3,1.6,.5,1)}
        .pa-user{animation:pa-wave .9s .5s ease-in-out}
        .pa-toast{position:fixed;left:50%;bottom:1.5rem;z-index:100;display:flex;align-items:center;gap:.6rem;background:#131313;border:1px solid #2d2920;border-left:3px solid #d4af37;color:#e5e5e5;font-size:.8rem;font-weight:600;padding:.75rem 1rem;border-radius:.75rem;box-shadow:0 12px 30px rgba(0,0,0,.6);transform:translate(-50%,160%);transition:transform .45s cubic-bezier(.2,1.4,.4,1)}
        .pa-toast.show{transform:translate(-50%,0)}
        .pa-bump{animation:pa-pop .5s cubic-bezier(.2,1.5,.4,1)}
        .pa-shake{animation:pa-shake .45s}
        @keyframes pa-pop{0%{transform:scale(0)}100%{transform:scale(1)}}
        @keyframes pa-ring{0%{transform:scale(.85);opacity:.9}100%{transform:scale(1.35);opacity:0}}
        @keyframes pa-draw{to{stroke-dashoffset:0}}
        @keyframes pa-up{0%{opacity:0;transform:translateY(10px)}100%{opacity:1;transform:none}}
        @keyframes pa-grow{0%{transform:scaleX(0)}100%{transform:scaleX(1)}}
        @keyframes pa-bar{from{width:100%}to{width:0}}
        @keyframes pa-spark{0%{opacity:1;transform:translate(-50%,-50%) rotate(var(--r)) translateY(0)}100%{opacity:0;transform:translate(-50%,-50%) rotate(var(--r)) translateY(-84px) scale(.3)}}
        @keyframes pa-lock{0%{transform:translateY(-5px)}100%{transform:none}}
        @keyframes pa-wave{0%,100%{transform:none}30%{transform:rotate(-10deg)}60%{transform:rotate(8deg)}}
        @keyframes pa-shake{0%,100%{transform:none}20%,60%{transform:translateX(-6px)}40%,80%{transform:translateX(6px)}}
        @media (prefers-reduced-motion:reduce){.pa-wrap *,.pa-card,.pa-toast{animation:none!important;transition:none!important}.pa-svg path{stroke-dashoffset:0}}
    </style>
    <script>
        // ---------- Alertas animadas de configuración ----------
        const AVISOS = {
            foto_ok:          ['ok', 'foto', '¡Foto actualizada!', 'Tu nueva foto de perfil ya está guardada. ¡Se ve genial!'],
            foto_borrada:     ['ok', 'check', 'Foto eliminada', 'Quitamos tu foto de perfil. Puedes subir otra cuando quieras.'],
            perfil_ok:        ['ok', 'check', '¡Cambios guardados!', 'Tu nombre y tu correo quedaron actualizados.'],
            user_ok:          ['ok', 'user', '¡Usuario actualizado!', 'Desde ahora inicias sesión con tu nuevo nombre de usuario.'],
            pass_ok:          ['ok', 'lock', '¡Contraseña actualizada!', 'Tu cuenta quedó protegida con la nueva contraseña.'],
            email_dup:        ['err', 'x', 'Correo en uso', 'Ese correo ya pertenece a otra cuenta. Usa uno diferente.'],
            perfil_datos:     ['err', 'x', 'Revisa tus datos', 'El nombre no puede quedar vacío y el correo debe ser válido.'],
            foto_tipo:        ['err', 'x', 'Formato no válido', 'Usa una imagen JPG, PNG, WEBP o GIF.'],
            foto_grande:      ['err', 'x', 'Foto muy pesada', 'La imagen supera los 5 MB. Elige una más liviana.'],
            user_dup:         ['err', 'x', 'Usuario en uso', 'Ese nombre de usuario ya lo tiene otra cuenta. Prueba con otro.'],
            user_vacio:       ['err', 'x', 'Falta el usuario', 'Escribe un nombre de usuario antes de guardar.'],
            pass_no_coincide: ['err', 'x', 'No coinciden', 'La nueva contraseña y su confirmación deben ser iguales.'],
            pass_corta:       ['err', 'x', 'Contraseña muy corta', 'Usa al menos 8 caracteres.'],
            pass_debil:       ['err', 'x', 'Contraseña débil', 'Combina letras y números (máximo 128 caracteres).'],
            pass_actual:      ['err', 'x', 'Contraseña actual incorrecta', 'La contraseña actual que escribiste no es correcta.'],
            error:            ['err', 'x', 'Algo salió mal', 'No pudimos guardar los cambios. Inténtalo de nuevo.']
        };

        function mostrarAviso(code, opciones) {
            const a = AVISOS[code];
            if (!a) return;
            const [tipo, icono, titulo, texto] = a;
            const exito = tipo === 'ok';
            const wrap = document.createElement('div');
            wrap.className = 'pa-wrap';
            wrap.style.setProperty('--pa', exito ? '#d4af37' : '#dc2626');
            wrap.setAttribute('role', 'alertdialog');
            wrap.setAttribute('aria-modal', 'true');
            wrap.setAttribute('aria-labelledby', 'pa-title');

            const check = '<svg class="pa-svg" width="40" height="40" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" stroke="#0b0b0b" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>';
            let top;
            if (icono === 'foto') {
                const img = document.getElementById('cfg-foto');
                const sparks = Array.from({ length: 12 }, (_, i) => '<span class="pa-spark" style="--r:' + (i * 30) + 'deg"></span>').join('');
                top = '<div class="pa-avatar">' + sparks + '<span class="pa-ring"></span><img alt="" src="' + (img ? img.src.replace(/"/g, '&quot;') : '') + '"><span class="pa-badge"><svg class="pa-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" stroke="#0b0b0b" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span></div>';
            } else if (icono === 'lock') {
                top = '<div class="pa-icon"><svg class="pa-lock" width="40" height="40" viewBox="0 0 32 32" fill="none" aria-hidden="true"><path class="shackle" d="M10 14v-4a6 6 0 0 1 12 0v4" stroke="#0b0b0b" stroke-width="3" stroke-linecap="round"/><rect x="6.5" y="14" width="19" height="14" rx="3" fill="#0b0b0b"/><circle cx="16" cy="20.5" r="2" fill="#d4af37"/><path d="M16 22v2.5" stroke="#d4af37" stroke-width="2" stroke-linecap="round"/></svg></div>';
            } else if (icono === 'user') {
                top = '<div class="pa-icon"><svg class="pa-user" width="42" height="42" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="4" fill="#0b0b0b"/><path d="M4 20c0-4 3.6-6.5 8-6.5s8 2.5 8 6.5" fill="#0b0b0b"/></svg></div>';
            } else if (exito) {
                top = '<div class="pa-icon">' + check + '</div>';
            } else {
                top = '<div class="pa-icon"><svg class="pa-svg" width="36" height="36" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17" stroke="#fff" stroke-width="3" stroke-linecap="round"/></svg></div>';
            }

            const dur = 4500;
            const conConfirmar = opciones && opciones.confirmar;
            wrap.innerHTML = '<div class="pa-card">' + top + '<h2 class="pa-title" id="pa-title"></h2><span class="pa-line"></span><p class="pa-msg"></p>' +
                '<button type="button" class="pa-btn"></button>' + (conConfirmar ? '<button type="button" class="pa-btn pa-sec">Cancelar</button>' : '') +
                (exito && !conConfirmar ? '<span class="pa-bar" style="animation-duration:' + dur + 'ms"></span>' : '') + '</div>';
            wrap.querySelector('.pa-title').textContent = (opciones && opciones.titulo) || titulo;
            wrap.querySelector('.pa-msg').textContent = (opciones && opciones.texto) || texto;
            const btn = wrap.querySelector('.pa-btn');
            btn.textContent = (opciones && opciones.boton) || 'Entendido';

            let timer;
            const onKey = e => { if (e.key === 'Escape') cerrar(); };
            const cerrar = () => {
                clearTimeout(timer);
                document.removeEventListener('keydown', onKey);
                wrap.classList.remove('show');
                setTimeout(() => wrap.remove(), 300);
            };
            btn.addEventListener('click', () => { cerrar(); if (conConfirmar) opciones.confirmar(); });
            const sec = wrap.querySelector('.pa-sec');
            if (sec) sec.addEventListener('click', cerrar);
            wrap.addEventListener('click', e => { if (e.target === wrap) cerrar(); });
            document.addEventListener('keydown', onKey);
            document.body.appendChild(wrap);
            requestAnimationFrame(() => requestAnimationFrame(() => wrap.classList.add('show')));
            btn.focus({ preventScroll: true });
            if (exito && !conConfirmar) timer = setTimeout(cerrar, dur);
        }

        function mostrarToast(texto) {
            document.querySelectorAll('.pa-toast').forEach(t => t.remove());
            const t = document.createElement('div');
            t.className = 'pa-toast';
            t.setAttribute('role', 'status');
            t.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="#d4af37" stroke-width="2"/><path d="M8 12.5l2.5 2.5L16 9.5" stroke="#d4af37" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg><span></span>';
            t.querySelector('span').textContent = texto;
            document.body.appendChild(t);
            requestAnimationFrame(() => requestAnimationFrame(() => t.classList.add('show')));
            setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 450); }, 4000);
        }

        // Elegir foto: vista previa y aviso; se guarda con "Guardar Cambios"
        function previewFoto(input) {
            const file = input.files && input.files[0];
            if (!file) return;
            const okTipo = /^image\/(jpe?g|png|gif|webp)$/i.test(file.type);
            if (!okTipo || file.size > 5 * 1024 * 1024) {
                input.value = '';
                mostrarAviso(okTipo ? 'foto_grande' : 'foto_tipo');
                return;
            }
            const reader = new FileReader();
            reader.onload = e => {
                const img = document.getElementById('cfg-foto');
                img.src = e.target.result;
                const box = img.parentElement;
                box.classList.remove('pa-bump'); void box.offsetWidth; box.classList.add('pa-bump');
                box.style.borderColor = '#d4af37';
                mostrarToast('Foto lista — pulsa «Guardar Cambios» para aplicarla');
                const guardar = [...input.form.querySelectorAll('button[type=submit]')].find(b => !b.name);
                if (guardar) { guardar.classList.remove('pa-bump'); void guardar.offsetWidth; guardar.classList.add('pa-bump'); }
            };
            reader.readAsDataURL(file);
        }

        // Eliminar foto: confirmación con la misma alerta
        function confirmarBorrarFoto(btn) {
            if (btn.dataset.ok) return true;
            mostrarAviso('foto_borrada', {
                titulo: '¿Eliminar tu foto?',
                texto: 'Tu perfil quedará sin foto hasta que subas otra.',
                boton: 'Sí, eliminar',
                confirmar: () => { btn.dataset.ok = '1'; btn.click(); }
            });
            return false;
        }

        document.addEventListener('DOMContentLoaded', () => {
            // Validar la contraseña antes de enviarla
            const marca = document.querySelector('[data-pass-form]');
            if (marca) {
                marca.form.addEventListener('submit', e => {
                    const n = document.getElementById('new_password').value;
                    const c = document.getElementById('confirm_password').value;
                    let code = '';
                    if (n.length < 8) code = 'pass_corta';
                    else if (n !== c) code = 'pass_no_coincide';
                    if (code) {
                        e.preventDefault();
                        mostrarAviso(code);
                        marca.form.querySelector('.pa-shake, button[type=submit]').classList.add('pa-shake');
                        setTimeout(() => marca.form.querySelectorAll('.pa-shake').forEach(b => b.classList.remove('pa-shake')), 500);
                    }
                });
            }

            // Mostrar la alerta que dejó actualizar_perfil_be.php
            const params = new URLSearchParams(location.search);
            const code = params.get('aviso');
            if (!code) return;
            params.delete('aviso');
            history.replaceState(null, '', location.pathname + (params.toString() ? '?' + params : '') + location.hash);
            if (/^(user_|pass_)/.test(code) && typeof showTab === 'function') showTab('security');
            setTimeout(() => mostrarAviso(code), 200);
        });
    </script>
</body>

</html>