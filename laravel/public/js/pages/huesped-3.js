// Extraído de php/dashboard-huesped/huesped.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
function toggleMobileMenu() {
    const menu = document.getElementById('mobile-menu');
    const icon = document.getElementById('menu-icon');

    if (menu.classList.contains('hidden')) {
        // Abrir menú
        menu.classList.remove('hidden');
        icon.textContent = 'close'; // Cambia ícono a X
        document.getElementById('menu-btn').setAttribute('aria-expanded', 'true');
        // Bloquear scroll del body si quieres que no se mueva el fondo
        // document.body.style.overflow = 'hidden';
    } else {
        // Cerrar menú
        menu.classList.add('hidden');
        icon.textContent = 'menu'; // Cambia ícono a hamburguesa
        document.getElementById('menu-btn').setAttribute('aria-expanded', 'false');
        // document.body.style.overflow = 'auto';
    }
}

// Cerrar el menú si la pantalla cambia de tamaño (rotación de móvil a tablet, etc)
window.addEventListener('resize', () => {
    if (window.innerWidth >= 768) {
        document.getElementById('mobile-menu').classList.add('hidden');
        document.getElementById('menu-icon').textContent = 'menu';
    }
});

