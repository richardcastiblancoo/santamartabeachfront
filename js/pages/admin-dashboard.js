// Extraído de php/dashboard-admin/dashboard.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
// ---------- Ventanas emergentes ----------
let ultimoFoco = null;
function openModal(id) {
    ultimoFoco = document.activeElement;
    const m = document.getElementById(id);
    m.classList.add('open');
    const f = m.querySelector('textarea') || m.querySelector('button');
    setTimeout(() => f && f.focus({ preventScroll: true }), 50);
}
function closeModal(id) {
    document.getElementById(id).classList.remove('open');
    if (ultimoFoco) ultimoFoco.focus({ preventScroll: true });
}
document.querySelectorAll('.modal').forEach(m => m.addEventListener('click', e => { if (e.target === m) closeModal(m.id); }));
document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    document.querySelectorAll('.modal.open').forEach(m => closeModal(m.id));
});

const precioCOP = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 });
document.querySelectorAll('.js-ver').forEach(btn => btn.addEventListener('click', async () => {
    document.getElementById('view_img').src = btn.dataset.img;
    ['view_titulo', 'view_ubicacion', 'view_descripcion', 'view_precio'].forEach(id => document.getElementById(id).textContent = '…');
    openModal('viewModal');
    try {
        const r = await fetch('get_apartamento.php?id=' + encodeURIComponent(btn.dataset.id));
        const d = await r.json();
        if (d.error) throw new Error(d.error);
        document.getElementById('view_titulo').textContent = d.titulo;
        document.getElementById('view_ubicacion').textContent = d.ubicacion;
        document.getElementById('view_descripcion').textContent = d.descripcion;
        document.getElementById('view_precio').textContent = precioCOP.format(+d.precio || 0) + ' / noche';
    } catch (err) {
        document.getElementById('view_titulo').textContent = 'No se pudo cargar el apartamento';
        ['view_ubicacion', 'view_descripcion', 'view_precio'].forEach(id => document.getElementById(id).textContent = '');
    }
}));

document.querySelectorAll('.js-responder').forEach(btn => btn.addEventListener('click', () => {
    document.getElementById('modal_pqr_id').value = btn.dataset.id;
    document.getElementById('modal_user_name').textContent = btn.dataset.nombre;
    document.getElementById('modal_asunto').textContent = btn.dataset.asunto;
    openModal('responseModal');
}));

// ---------- Saludo según la hora ----------
(function () {
    const h = new Date().getHours();
    document.getElementById('saludo').textContent = h < 12 ? 'Buenos días' : (h < 19 ? 'Buenas tardes' : 'Buenas noches');
})();

// ---------- Entrada de los bloques y conteo de los números ----------
(function () {
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const contar = el => {
        const fin = +el.dataset.count || 0;
        if (reduce || fin === 0) return;
        const dur = 1100, t0 = performance.now();
        const paso = t => {
            const p = Math.min(1, (t - t0) / dur);
            el.textContent = Math.round(fin * (1 - Math.pow(1 - p, 3)));
            if (p < 1) requestAnimationFrame(paso);
        };
        el.textContent = '0';
        requestAnimationFrame(paso);
    };
    const mostrar = el => {
        el.classList.add('in');
        el.querySelectorAll('[data-count]').forEach(contar);
    };
    const els = document.querySelectorAll('.reveal');
    if (!('IntersectionObserver' in window)) { els.forEach(mostrar); return; }
    const io = new IntersectionObserver(entries => entries.forEach(en => {
        if (en.isIntersecting) { mostrar(en.target); io.unobserve(en.target); }
    }), { root: document.getElementById('main'), threshold: 0.12 });
    els.forEach(el => io.observe(el));
})();

// ---------- Tutorial: la librería se descarga solo al abrirlo ----------
let tourLib = null;
function loadTourLib() {
    if (tourLib) return tourLib;
    tourLib = new Promise((resolve, reject) => {
        const css = document.createElement('link');
        css.rel = 'stylesheet';
        css.href = 'https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.css';
        document.head.prepend(css);
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.js.iife.js';
        s.onload = resolve;
        s.onerror = () => { tourLib = null; reject(); };
        document.head.appendChild(s);
    });
    return tourLib;
}
document.getElementById('start-tour').addEventListener('click', async () => {
    try { await loadTourLib(); } catch (e) { return; }
    if (innerWidth < 768) adminMenu(false);
    window.driver.js.driver({
        showProgress: true,
        nextBtnText: 'Siguiente',
        prevBtnText: 'Anterior',
        doneBtnText: 'Listo',
        progressText: '{{current}} de {{total}}',
        steps: [
            { element: '#dashboard-section', popover: { title: 'Resumen', description: 'Los indicadores principales. Toca una tarjeta para ir a esa sección.', side: 'bottom', align: 'start' } },
            { element: '#arrivals-section', popover: { title: 'Próximas llegadas', description: 'Los huéspedes que llegan pronto y si su reserva ya está confirmada.', side: 'top', align: 'start' } },
            { element: '#pqr-section', popover: { title: 'Bandeja de PQR', description: 'Responde preguntas, quejas y reclamos directamente desde aquí.', side: 'top', align: 'start' } },
            { element: '#apartments-section', popover: { title: 'Apartamentos', description: 'Vista rápida de tus apartamentos, su precio y su estado.', side: 'top', align: 'start' } },
            { element: '#sidebar', popover: { title: 'Menú', description: 'Desde aquí llegas a reservas, usuarios, PQR, sugerencias y configuración.', side: 'right', align: 'start' } }
        ]
    }).drive();
});

