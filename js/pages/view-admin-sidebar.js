// Extraído de app/Views/admin/sidebar.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
// Abre/cierra el menú lateral en móvil
function adminMenu(abrir) {
    const sb = document.getElementById('sidebar');
    const ov = document.getElementById('admin-overlay');
    if (typeof abrir !== 'boolean') abrir = sb.classList.contains('-translate-x-full');
    sb.classList.toggle('-translate-x-full', !abrir);
    document.querySelectorAll('[data-admin-menu]').forEach(b => b.setAttribute('aria-expanded', abrir ? 'true' : 'false'));
    if (abrir) {
        ov.classList.remove('hidden');
        requestAnimationFrame(() => ov.classList.replace('opacity-0', 'opacity-100'));
    } else {
        ov.classList.replace('opacity-100', 'opacity-0');
        setTimeout(() => ov.classList.add('hidden'), 300);
    }
}
document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && innerWidth < 768 && !document.getElementById('sidebar').classList.contains('-translate-x-full')) adminMenu(false);
});
