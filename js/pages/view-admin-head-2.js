// Extraído de app/Views/admin/head.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
// Entrada escalonada de los bloques principales
document.addEventListener('DOMContentLoaded', function () {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var main = document.querySelector('main');
    if (!main || main.querySelector('.reveal')) return;
    var hijos = Array.prototype.filter.call(main.children, function (el) { return el.tagName !== 'SCRIPT' && el.tagName !== 'HEADER'; });
    if (hijos.length === 1 && hijos[0].children.length > 1) hijos = Array.prototype.slice.call(hijos[0].children);
    hijos.slice(0, 8).forEach(function (el, i) { el.style.setProperty('--d', (i * 0.07) + 's'); el.classList.add('admin-in'); });
});

