<?php
// Video de la columna izquierda de login.php y registro.php.
// El video es vertical (480x848): se muestra en su proporción real en el centro, para que no
// se estire y pierda calidad, y a los lados va el mismo video desenfocado como fondo.
if (basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    http_response_code(404);
    exit;
}
$video_lateral = '/public/video/video-reserva-del-mar.mp4';
?>
<style>
    .av-fondo, .av-frente { position: absolute; opacity: 0; transition: opacity 1s ease; pointer-events: none; }
    .av-fondo { inset: 0; width: 100%; height: 100%; object-fit: cover; filter: blur(28px) brightness(.55) saturate(1.2); transform: scale(1.15); }
    .av-frente { top: 0; left: 50%; height: 100%; width: auto; aspect-ratio: 480 / 848; max-width: 100%; object-fit: cover; transform: translateX(-50%);
        box-shadow: 0 0 90px rgba(0, 0, 0, .65); border-inline: 1px solid rgba(212, 175, 55, .25); }
    .av-listo .av-fondo, .av-listo .av-frente { opacity: 1; }
    /* Con video: degradado en vez de la capa oscura pareja, para que se vea más claro y el texto siga legible */
    .av-capa { transition: background .8s ease; }
    .av-listo .av-capa { background: linear-gradient(to top, rgba(0, 0, 0, .85), rgba(0, 0, 0, .15) 55%, rgba(0, 0, 0, .35)); }
</style>
<video class="av-fondo" muted loop playsinline preload="none" aria-hidden="true" tabindex="-1" data-src="<?= $video_lateral ?>"></video>
<video id="auth-video" class="av-frente" muted loop playsinline preload="none" aria-hidden="true" tabindex="-1" data-src="<?= $video_lateral ?>"></video>
<script>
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
</script>
