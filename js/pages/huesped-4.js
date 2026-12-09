// Extraído de php/dashboard-huesped/huesped.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
function toggleSugerenciaModal() {
    const modal = document.getElementById('modalSugerencia');
    const backdrop = document.getElementById('modalBackdrop');
    const content = document.getElementById('modalContent');

    if (modal.classList.contains('hidden')) {
        // 1. Mostrar el contenedor (está invisible pero ocupa espacio)
        modal.classList.remove('hidden');
        modal.classList.add('flex');

        // Evitar scroll en el fondo
        document.body.style.overflow = 'hidden';

        // 2. Pequeña pausa para activar la animación de entrada
        setTimeout(() => {
            backdrop.classList.replace('opacity-0', 'opacity-100');
            content.classList.replace('opacity-0', 'opacity-100');
            content.classList.replace('scale-95', 'scale-100');
        }, 10);
    } else {
        // 1. Iniciar animación de salida
        backdrop.classList.replace('opacity-100', 'opacity-0');
        content.classList.replace('opacity-100', 'opacity-0');
        content.classList.replace('scale-100', 'scale-95');

        // 2. Esperar a que termine la animación (300ms) antes de ocultar
        setTimeout(() => {
            modal.classList.replace('flex', 'hidden');
            document.body.style.overflow = 'auto';
        }, 300);
    }
}

