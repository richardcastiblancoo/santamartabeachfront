// Extraído de index.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
// ---------- Mapa: Leaflet y las fotos satelitales solo se cargan al acercarse a la sección ----------
(function() {
    const mapEl = document.getElementById('map-ubicacion');
    if (!mapEl) return;

    function loadCss(href) {
        const l = document.createElement('link');
        l.rel = 'stylesheet';
        l.href = href;
        document.head.appendChild(l);
    }

    function loadScript(src) {
        return new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = src;
            s.onload = resolve;
            s.onerror = reject;
            document.head.appendChild(s);
        });
    }

    let started = false;

    function startMap() {
        if (started) return;
        started = true;
        loadCss('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');
        loadScript('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js').then(initMap).catch(() => {});
    }

    function initMap() {
        if (typeof L === 'undefined') return;
        const tr = (k) => (window.I18N ? I18N.t(k) : k);

        // Coordenadas verificadas de Reserva del Mar 1
        const coords = {
            planeta: [20, 0],
            colombia: [4.5709, -74.2973],
            santaMarta: [11.2404, -74.1990],
            reservaMar: [11.19142, -74.23102] // Ubicación exacta del edificio
        };

        const map = L.map('map-ubicacion', {
            zoomControl: false,
            attributionControl: false,
            scrollWheelZoom: false,
            dragging: false,
            doubleClickZoom: false
        }).setView(coords.planeta, 2);

        // Capa Satelital (ESRI)
        L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}').addTo(map);

        // Etiquetas (CartoDB) - Se ven mejor sobre el satélite
        L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager_only_labels/{z}/{x}/{y}{r}.png', {
            opacity: 0.8
        }).addTo(map);

        const status = document.getElementById('map-status');
        const markerLayer = L.layerGroup().addTo(map);
        const wait = (ms) => new Promise(r => setTimeout(r, ms));

        // Texto del paso actual (se re-traduce si cambia el idioma)
        let currentStep = 'map_init';
        const setStep = (key) => {
            currentStep = key;
            status.innerText = tr(key);
        };
        if (window.I18N) I18N.onChange(() => {
            status.innerText = tr(currentStep);
        });

        async function iniciarTour() {
            while (true) {
                // PASO 1: EL PLANETA
                setStep('map_1');
                markerLayer.clearLayers();
                map.setView(coords.planeta, 2);
                await wait(4000);

                // PASO 2: COLOMBIA
                setStep('map_2');
                map.flyTo(coords.colombia, 6, { duration: 6 });
                await wait(7000);

                // PASO 3: SANTA MARTA
                setStep('map_3');
                map.flyTo(coords.santaMarta, 13, { duration: 5 });
                await wait(6000);

                // PASO 4: RESERVA DEL MAR (ZOOM FINAL)
                setStep('map_4');
                map.flyTo(coords.reservaMar, 18, { duration: 7 });
                await wait(8000);

                // Marcador final
                L.marker(coords.reservaMar).addTo(markerLayer)
                    .bindPopup(`
                    <div style="text-align: center;">
                        <strong style="color: #e6c766;">Reserva del Mar 1</strong><br>
                        ${tr('map_popup')}<br>
                        <span style="font-size: 10px; opacity: 0.7;">Playa Salguero</span>
                    </div>
                `)
                    .openPopup();

                await wait(12000); // Pausa para ver el marcador
            }
        }

        setTimeout(() => {
            map.invalidateSize();
            iniciarTour();
        }, 500);
    }

    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            if (entries.some(e => e.isIntersecting)) {
                io.disconnect();
                startMap();
            }
        }, { rootMargin: '400px 0px' });
        io.observe(mapEl);
    } else {
        window.addEventListener('load', startMap);
    }
})();

