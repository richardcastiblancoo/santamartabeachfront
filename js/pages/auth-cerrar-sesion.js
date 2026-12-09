// Extraído de auth/cerrar_sesion.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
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

