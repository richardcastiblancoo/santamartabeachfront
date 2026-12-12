// Extraído de php/dashboard-admin/reservas.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
    // 1. TOUR CON DRIVER.JS
    const driver = window.driver.js.driver;
    const driverObj = driver({
        showProgress: true,
        nextBtnText: 'Siguiente',
        prevBtnText: 'Anterior',
        doneBtnText: 'Finalizar',
        steps: [{
                element: '#tour-logo',
                popover: {
                    title: 'Panel de Control',
                    description: 'Bienvenido al administrador de Santamarta Beachfront.'
                }
            },
            {
                element: '#tour-menu',
                popover: {
                    title: 'Navegación',
                    description: 'Aquí puedes moverte entre apartamentos, usuarios y PQRs.'
                }
            },
            {
                element: '#tour-search',
                popover: {
                    title: 'Buscador Inteligente',
                    description: 'Busca cualquier reserva por nombre del huésped, ID de reserva o apartamento.'
                }
            },
            {
                element: '#tour-notif',
                popover: {
                    title: 'Notificaciones',
                    description: 'Aquí verás las reservas que están pendientes por confirmar.'
                }
            },
            {
                element: '#tour-stats',
                popover: {
                    title: 'Estadísticas Rápidas',
                    description: 'Resumen en tiempo real de todos los estados de reserva.'
                }
            },
            {
                element: '#tour-table',
                popover: {
                    title: 'Listado Detallado',
                    description: 'Aquí gestionas cada reserva, ves detalles y cambias estados.'
                }
            },
        ]
    });

    function startTour() {
        driverObj.drive();
    }

    // Iniciar tour automáticamente la primera vez (opcional)
    if (!localStorage.getItem('tour_visto')) {
        startTour();
        localStorage.setItem('tour_visto', 'true');
    }

    // 2. BUSCADOR EN TIEMPO REAL
    // Al llegar desde la paginación, mostrar la tabla
    if (new URLSearchParams(location.search).has('p')) {
        document.addEventListener('DOMContentLoaded', () => document.getElementById('tour-table')?.scrollIntoView({ block: 'start' }));
    }

    function filterTable() {
        const input = document.getElementById('searchInput');
        const filter = input.value.toLowerCase();
        const rows = document.querySelectorAll('.reserva-row');

        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        });
    }

    // 3. FUNCIONES DE LÓGICA EXISTENTES
    function esc(v) {
        return String(v ?? '').replace(/[&<>"'`]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;', '`': '&#96;' }[c]));
    }

    function verDetalle(reserva) {
        const modal = document.getElementById('modalReserva');
        const contenido = document.getElementById('m-contenido');
        const codigo = document.getElementById('m-codigo');

        const opciones = {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        };
        const fIn = new Date(reserva.fecha_checkin).toLocaleDateString('es-ES', opciones);
        const fOut = new Date(reserva.fecha_checkout).toLocaleDateString('es-ES', opciones);
        const precio = new Intl.NumberFormat('es-CO', {
            style: 'currency',
            currency: 'COP',
            maximumFractionDigits: 0
        }).format(reserva.precio_total);

        codigo.innerText = `Reserva #RS-${reserva.id.toString().padStart(4, '0')}`;

        // Documentos de identidad: se ven solo a través de ver_documento.php (exige sesión de admin)
        const docs = String(reserva.documento_ruta || '').split(',').map(d => d.trim()).filter(Boolean);
        const linkDocumento = docs.length ?
            docs.map((d, i) => `<a href="ver_documento.php?f=${encodeURIComponent(d)}" target="_blank" rel="noopener" class="flex items-center gap-2 p-3 bg-gold-400/10 text-gold-300 rounded-xl border border-gold-400/30 hover:scale-[1.02] transition-transform">
        <span class="material-symbols-outlined">visibility</span>
        <span class="text-xs font-bold uppercase">Ver documento ${docs.length > 1 ? (i + 1) : 'ID'}</span>
       </a>`).join('') :
            `<div class="p-3 bg-[#1b1a17] text-neutral-400 rounded-xl text-center text-xs font-bold italic">Sin documento cargado</div>`;

        contenido.innerHTML = `
<div class="space-y-5 max-h-[70vh] overflow-y-auto pr-2">
    <div class="flex items-center gap-4 p-4 bg-primary/5 rounded-xl border border-primary/10">
        <div class="size-12 rounded-lg bg-primary/20 flex items-center justify-center text-primary">
            <span class="material-symbols-outlined">apartment</span>
        </div>
        <div>
            <p class="text-[10px] uppercase font-bold text-primary tracking-widest">Alojamiento</p>
            <p class="font-bold text-white leading-tight">${esc(reserva.apto_nombre || 'No asignado')}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="p-4 bg-[#1b1a17]/40 rounded-xl">
            <p class="text-[10px] uppercase font-bold text-text-secondary mb-1 tracking-tighter">Contacto Principal</p>
            <p class="font-bold text-sm">${esc(reserva.nombre_cliente)} ${esc(reserva.apellido_cliente)}</p>
            <p class="text-[11px] text-text-secondary font-medium">${esc(reserva.email_cliente)}</p>
            <p class="text-[11px] text-primary font-bold mt-1">${esc(reserva.telefono || 'Sin teléfono')}</p>
        </div>
        <div class="p-4 bg-[#1b1a17]/40 rounded-xl">
            <p class="text-[10px] uppercase font-bold text-text-secondary mb-1 tracking-tighter">Devolución de Depósito</p>
            <p class="text-xs font-bold text-neutral-300">${esc(reserva.cuenta_devolucion || 'No proporcionada')}</p>
        </div>
    </div>

    <div class="space-y-3">
        <p class="text-[10px] uppercase font-black text-text-secondary tracking-widest">Verificación y Huéspedes</p>
        ${linkDocumento}

        <div class="p-4 bg-[#0f0f0f] border border-[#2d2920] rounded-xl">
            <div class="flex items-center gap-2 mb-2 text-primary">
                <span class="material-symbols-outlined text-sm">groups</span>
                <span class="text-[10px] font-black uppercase">Lista de Acompañantes</span>
            </div>
            <p class="text-xs leading-relaxed text-neutral-400 italic">
                ${esc(reserva.huespedes_nombres || 'Solo el titular registrado.')}
            </p>
        </div>
    </div>

    <div class="grid grid-cols-2 divide-x divide-[#2d2920] bg-[#0f0f0f] border border-[#2d2920] rounded-2xl overflow-hidden">
        <div class="p-4 text-center">
            <p class="text-[10px] uppercase font-black text-text-secondary mb-1">Entrada</p>
            <p class="text-xs font-bold text-primary capitalize">${fIn}</p>
        </div>
        <div class="p-4 text-center">
            <p class="text-[10px] uppercase font-black text-text-secondary mb-1">Salida</p>
            <p class="text-xs font-bold text-red-400 capitalize">${fOut}</p>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        <span class="px-3 py-1 bg-[#1b1a17] rounded-full text-[10px] font-bold">${parseInt(reserva.adultos, 10) || 0} Adultos</span>
        <span class="px-3 py-1 bg-[#1b1a17] rounded-full text-[10px] font-bold">${parseInt(reserva.ninos, 10) || 0} Niños</span>
        ${reserva.bebes > 0 ? `<span class="px-3 py-1 bg-gold-400/10 text-gold-300 rounded-full text-[10px] font-bold">${parseInt(reserva.bebes, 10) || 0} Bebés</span>` : ''}
        ${reserva.perro_guia == 1 ? `<span class="px-3 py-1 bg-gold-400/10 text-gold-300 rounded-full text-[10px] font-bold">🐶 Perro Guía</span>` : ''}
    </div>

    <div class="pt-4 border-t border-[#2d2920]">
        <p class="text-[10px] uppercase font-bold text-text-secondary mb-3 text-center tracking-widest">Cambiar estado de reserva</p>
        <div class="grid grid-cols-4 gap-2">
            <button data-action="actualizarEstado" data-args='[${parseInt(reserva.id, 10)}, "pendiente"]' class="flex flex-col items-center gap-1 p-2 rounded-xl border border-[#2d2920] hover:bg-gold-400 hover:text-black transition-all group">
                <span class="material-symbols-outlined text-gold-300 group-hover:text-white text-sm">pending_actions</span>
                <span class="text-[8px] font-bold uppercase">Espera</span>
            </button>
            <button data-action="actualizarEstado" data-args='[${parseInt(reserva.id, 10)}, "confirmada"]' class="flex flex-col items-center gap-1 p-2 rounded-xl border border-[#2d2920] hover:bg-green-600 hover:text-white transition-all group">
                <span class="material-symbols-outlined text-green-400 group-hover:text-white text-sm">check_circle</span>
                <span class="text-[8px] font-bold uppercase">Aceptar</span>
            </button>
            <button data-action="actualizarEstado" data-args='[${parseInt(reserva.id, 10)}, "cancelada"]' class="flex flex-col items-center gap-1 p-2 rounded-xl border border-[#2d2920] hover:bg-red-600 hover:text-white transition-all group">
                <span class="material-symbols-outlined text-red-400 group-hover:text-white text-sm">cancel</span>
                <span class="text-[8px] font-bold uppercase">Anular</span>
            </button>
            <button data-action="actualizarEstado" data-args='[${parseInt(reserva.id, 10)}, "finalizada"]' class="flex flex-col items-center gap-1 p-2 rounded-xl border border-[#2d2920] hover:bg-gold-400 hover:text-black transition-all group">
                <span class="material-symbols-outlined text-gold-300 group-hover:text-white text-sm">task_alt</span>
                <span class="text-[8px] font-bold uppercase">Cerrar</span>
            </button>
        </div>
    </div>

    <div class="flex justify-between items-center p-4 bg-primary text-black rounded-2xl shadow-lg shadow-primary/20">
        <p class="text-[10px] uppercase font-bold opacity-80 italic tracking-widest">Monto Total Recaudado</p>
        <p class="text-2xl font-black">${precio}</p>
    </div>
</div>
`;
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function actualizarEstado(id, nuevoEstado) {
        if (confirm(`¿Cambiar estado a ${nuevoEstado.toUpperCase()}?`)) {
            const formData = new URLSearchParams();
            formData.append('id', id);
            formData.append('estado', nuevoEstado);
            fetch('actualizar_estado_reserva.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: formData.toString()
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Error de conexión.');
                });
        }
    }

    function cerrarModal() {
        document.getElementById('modalReserva').classList.add('hidden');
        document.body.style.overflow = 'auto';
    }

    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        sidebar.classList.toggle('-translate-x-full');
        overlay.classList.toggle('hidden');
        if (!overlay.classList.contains('hidden')) {
            overlay.classList.add('opacity-100');
        }
    }

