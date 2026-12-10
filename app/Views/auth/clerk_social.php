<?php
// Botones "Continuar con Google / Apple" (Clerk). Se incluye en login.php y registro.php.
if (basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    http_response_code(404);
    exit;
}
require_once APP_DIR . '/Config/clerk.php';
if (!clerk_configurado()) {
    return; // Sin claves de Clerk en .env no se muestran los botones
}
?>
<div class="flex flex-col gap-4" data-clerk-social>
    <div class="flex items-center gap-3" aria-hidden="true">
        <span class="h-px flex-1 bg-[#2d2920]"></span>
        <span data-key="social-divider" class="text-xs font-semibold uppercase tracking-widest text-neutral-500">o continúa con</span>
        <span class="h-px flex-1 bg-[#2d2920]"></span>
    </div>
    <div class="grid grid-cols-2 gap-3">
        <button type="button" data-clerk-provider="oauth_google" class="clerk-btn group flex h-12 items-center justify-center gap-2.5 rounded-xl border border-[#2d2920] bg-[#1b1a17] text-sm font-bold text-white transition-all hover:-translate-y-0.5 hover:border-gold-400 hover:bg-[#211f1a] disabled:cursor-wait disabled:opacity-60" aria-label="Continuar con Google">
            <svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>
            <span>Google</span>
        </button>
        <button type="button" data-clerk-provider="oauth_apple" class="clerk-btn group flex h-12 items-center justify-center gap-2.5 rounded-xl border border-[#2d2920] bg-[#1b1a17] text-sm font-bold text-white transition-all hover:-translate-y-0.5 hover:border-gold-400 hover:bg-[#211f1a] disabled:cursor-wait disabled:opacity-60" aria-label="Continuar con Apple">
            <svg width="18" height="20" viewBox="0 0 384 512" fill="#fff" aria-hidden="true"><path d="M318.7 268.7c-.2-36.7 16.4-64.4 50-84.8-18.8-26.9-47.2-41.7-84.7-44.6-35.5-2.8-74.3 20.7-88.5 20.7-15 0-49.4-19.7-76.4-19.7C63.3 141.2 4 184.8 4 273.5q0 39.3 14.4 81.2c12.8 36.7 59 126.7 107.2 125.2 25.2-.6 43-17.9 75.8-17.9 31.8 0 48.3 17.9 76.4 17.9 48.6-.7 90.4-82.5 102.6-119.3-65.2-30.7-61.7-90-61.7-91.9zm-56.6-164.2c27.3-32.4 24.8-61.9 24-72.5-24.1 1.4-52 16.4-67.9 34.9-17.5 19.8-27.8 44.3-25.6 71.9 26.1 2 49.9-11.4 69.5-34.3z"/></svg>
            <span>Apple</span>
        </button>
    </div>
    <p id="clerk-msg" class="hidden rounded-lg border border-red-500/30 bg-red-500/10 px-3 py-2 text-center text-xs font-semibold text-red-300" role="alert"></p>
</div>
<?php echo clerk_script_tag(); ?>
<script src="/js/clerk-auth.js?v=<?= @filemtime(APP_ROOT . '/js/clerk-auth.js') ?: 1 ?>" defer></script>
