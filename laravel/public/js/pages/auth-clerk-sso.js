// Extraído de auth/clerk_sso.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
(async function () {
    const LOGIN = '/auth/login.php';
    const AQUI = location.origin + '/auth/clerk_sso.php';
    const ERRORES = {
        sin_email: ['Falta tu correo', 'Tu cuenta de Google o Apple no compartió un correo verificado. Inténtalo con otra cuenta.'],
        email_largo: ['Correo demasiado largo', 'Tu correo supera los 50 caracteres permitidos. Regístrate con usuario y contraseña.'],
        clerk_no_disponible: ['Servicio no disponible', 'No pudimos confirmar tu cuenta en este momento. Inténtalo de nuevo en unos minutos.'],
        token_vencido: ['La sesión expiró', 'Tardó demasiado en completarse. Vuelve a intentarlo.'],
    };

    function fallo(codigo) {
        const [titulo, texto] = ERRORES[codigo] || ['No pudimos iniciar sesión', 'Algo salió mal al confirmar tu cuenta. Vuelve a intentarlo.'];
        document.getElementById('titulo').textContent = titulo;
        document.getElementById('texto').textContent = texto;
        const card = document.getElementById('card');
        card.classList.add('error');
        card.setAttribute('role', 'alert');
    }

    function esperarClerk(ms) {
        return new Promise((ok, no) => {
            const t0 = Date.now();
            (function mirar() {
                if (window.Clerk) return ok(window.Clerk);
                if (Date.now() - t0 > ms) return no(new Error('timeout'));
                setTimeout(mirar, 100);
            })();
        });
    }

    try {
        const clerk = await esperarClerk(15000);
        await clerk.load();
        const fin = new URLSearchParams(location.search).has('fin');

        // 1) Vuelta desde Google / Apple: Clerk completa el inicio o el registro
        if (!clerk.session && !fin) {
            await clerk.handleRedirectCallback({
                signInForceRedirectUrl: AQUI + '?fin=1',
                signUpForceRedirectUrl: AQUI + '?fin=1',
                signInUrl: LOGIN + '?clerk=cancelado',
                signUpUrl: LOGIN + '?clerk=cancelado',
                firstFactorUrl: LOGIN + '?clerk=error',
                secondFactorUrl: LOGIN + '?clerk=error',
                continueSignUpUrl: LOGIN + '?clerk=error',
            });
            return;
        }

        // 2) Solo se termina si el flujo empezó en este navegador desde los botones (máx. 15 min)
        const inicio = Number(sessionStorage.getItem('clerkFlujo') || 0);
        sessionStorage.removeItem('clerkFlujo');
        if (!clerk.session || !inicio || Date.now() - inicio > 15 * 60 * 1000) {
            if (clerk.session) await clerk.signOut(() => {});
            return location.replace(LOGIN + '?clerk=error');
        }

        // 3) El servidor verifica el token y abre la sesión del sitio
        const token = await clerk.session.getToken();
        const r = await fetch('/auth/clerk_login_be.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ token }),
            credentials: 'same-origin',
        });
        const data = await r.json().catch(() => ({}));
        if (data.ok && data.redirect) {
            document.getElementById('titulo').textContent = '¡Bienvenido!';
            document.getElementById('texto').textContent = 'Te llevamos a tu panel…';
            return location.replace(data.redirect);
        }
        await clerk.signOut(() => {}).catch(() => {});
        fallo(data.codigo);
    } catch (e) {
        console.error('Clerk:', e);
        fallo('');
    }
})();

