// Extraído de app/Views/auth/video_lateral.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
// Solo si la columna se ve (pantalla grande), sin "reducir movimiento" ni ahorro de datos
(function () {
    const frente = document.getElementById('auth-video');
    const fondo = frente.previousElementSibling;
    const c = navigator.connection;
    if (!matchMedia('(min-width: 1024px)').matches || matchMedia('(prefers-reduced-motion: reduce)').matches || (c && c.saveData)) return;
    frente.addEventListener('playing', () => frente.parentElement.classList.add('av-listo'), { once: true });
    // El fondo sigue al video principal
    frente.addEventListener('timeupdate', () => {
        if (Math.abs(fondo.currentTime - frente.currentTime) > 0.4) fondo.currentTime = frente.currentTime;
    });
    frente.src = frente.dataset.src;
    fondo.src = fondo.dataset.src;
    frente.play().catch(() => {});
    fondo.play().catch(() => {});
})();
