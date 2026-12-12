// Extraído de php/dashboard-admin/apartamentos.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
const driver = window.driver.js.driver;

const driverObj = driver({
    showProgress: true,
    animate: true,
    doneBtnText: 'Finalizar',
    nextBtnText: 'Siguiente',
    prevBtnText: 'Anterior',
    progressText: 'Paso {{current}} de {{total}}',
    steps: [{
            element: '#start-tour',
            popover: {
                title: '¡Bienvenido!',
                description: 'Esta guía te ayudará a conocer las funciones del panel de apartamentos.',
                side: "bottom",
                align: 'start'
            }
        },
        {
            element: '#sidebar',
            popover: {
                title: 'Menú de Navegación',
                description: 'Desde aquí puedes acceder a las diferentes secciones del administrador.',
                side: "right",
                align: 'start'
            }
        },
        {
            element: '#inventory-header',
            popover: {
                title: 'Inventario',
                description: 'Aquí puedes ver un resumen de todas tus propiedades registradas.',
                side: "bottom",
                align: 'start'
            }
        },
        {
            element: '.apartment-card',
            popover: {
                title: 'Tarjeta de Propiedad',
                description: 'Muestra información clave como precio, ubicación y características del apartamento.',
                side: "top",
                align: 'start'
            }
        },
        {
            element: '#apartment-actions',
            popover: {
                title: 'Acciones Rápidas',
                description: 'Puedes ver una vista previa del apartamento o editar sus detalles directamente.',
                side: "left",
                align: 'center'
            }
        },
        {
            element: '#start-tour',
            popover: {
                title: '¿Necesitas ayuda?',
                description: 'Puedes volver a iniciar esta guía en cualquier momento haciendo clic aquí.',
                side: "bottom",
                align: 'end'
            }
        },
    ]
});

document.getElementById('start-tour').addEventListener('click', () => {
    driverObj.drive();
});

function toggleSidebar() {
    const sidebar = document.querySelector('aside');
    const overlay = document.getElementById('sidebar-overlay');

    // Si el sidebar tiene la clase 'hidden', lo mostramos
    if (sidebar.classList.contains('hidden')) {
        sidebar.classList.remove('hidden');
        sidebar.classList.add('fixed', 'inset-y-0', 'left-0', 'z-50');

        overlay.classList.remove('hidden');
        setTimeout(() => {
            overlay.classList.remove('opacity-0');
            overlay.classList.add('opacity-100');
        }, 10);
    } else {
        // Si ya está visible, lo ocultamos
        sidebar.classList.add('hidden');
        sidebar.classList.remove('fixed', 'inset-y-0', 'left-0', 'z-50');

        overlay.classList.add('opacity-0');
        overlay.classList.remove('opacity-100');
        setTimeout(() => {
            overlay.classList.add('hidden');
        }, 300);
    }
}

