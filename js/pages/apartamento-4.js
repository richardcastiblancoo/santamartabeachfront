// Extraído de php/reserva-apartamento/apartamento.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
// El mapa (Leaflet) se descarga solo cuando el usuario se acerca a él:
// así no retrasa la carga inicial de la página.
(function() {
    const mapEl = document.getElementById('map');
    if (!mapEl) return;
    let started = false;

    function loadCss(href) {
        const l = document.createElement('link');
        l.rel = 'stylesheet';
        l.href = href;
        document.head.appendChild(l);
    }

    function initMap() {
        if (started) return;
        started = true;
        loadCss('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');
        loadScript('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js').then(function() {
            const lat = 11.1909354;
            const lng = -74.2306332;

            // Inicializar mapa sin zoom de scroll molesto
            const map = L.map('map', {
                scrollWheelZoom: false,
                zoomControl: false
            }).setView([lat, lng], 16);

            // Capa de Google Maps (Estándar/Calles)
            L.tileLayer('https://mt1.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
                maxZoom: 20,
                attribution: '&copy; Google Maps'
            }).addTo(map);

            // Añadir control de zoom en una posición menos invasiva
            L.control.zoom({
                position: 'topright'
            }).addTo(map);

            const marker = L.marker([lat, lng]).addTo(map);
            const popupHtml = () => `<b style='font-family: sans-serif;'>Reserva del Mar 1</b><br>${t('Torre 4')}`;
            marker.bindPopup(popupHtml()).openPopup();

            // Al cambiar de idioma se actualiza el texto del marcador
            document.addEventListener('langchange', function() {
                marker.setPopupContent(popupHtml());
            });
        }).catch(function(e) {
            console.error('No se pudo cargar el mapa', e);
        });
    }

    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver(function(entries) {
            if (entries.some(e => e.isIntersecting)) {
                io.disconnect();
                initMap();
            }
        }, {
            rootMargin: '400px 0px'
        });
        io.observe(mapEl);
    } else {
        window.addEventListener('load', initMap);
    }
})();

