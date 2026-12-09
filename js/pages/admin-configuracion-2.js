// Extraído de php/dashboard-admin/configuracion.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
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

