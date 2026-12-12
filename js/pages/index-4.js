// Sección "Ubicación" del index: globo 3D con un recorrido animado
//   Planeta Tierra → Latinoamérica → Colombia → Santa Marta → Reserva del Mar 1
//
// - MapLibre GL (globo WebGL) se descarga solo al acercarse a la sección, con verificación de integridad (SRI).
// - Mapa vectorial de OpenFreeMap (datos de OpenStreetMap): gratis, sin clave de API. Estilo propio negro y dorado.
// - El recorrido empieza cuando la sección está a la vista, se hace una sola vez y se puede repetir.
// - Con "reducir movimiento" activado en el sistema, la cámara salta entre etapas en lugar de volar.
(function () {
    'use strict';

    const panel = document.getElementById('globo');
    const mapEl = document.getElementById('map-ubicacion');
    if (!panel || !mapEl) return;

    const MAPLIBRE = {
        js: 'https://cdn.jsdelivr.net/npm/maplibre-gl@5.24.1/dist/maplibre-gl.js',
        jsSri: 'sha256-qcniqjbU1bY7Ex8nwScvGiiIPu7MDt3R4Nv65AM7x8k=',
        css: 'https://cdn.jsdelivr.net/npm/maplibre-gl@5.24.1/dist/maplibre-gl.css',
        cssSri: 'sha256-qx5w1Z7EBGW65+cDDaLzzPKBM/1QLmK9WY7vut/XpzI=',
    };
    const TILES = 'https://tiles.openfreemap.org/planet';

    const DESTINO = [-74.23102, 11.19142]; // Reserva del Mar 1, Playa Salguero (lng, lat)
    const SANTA_MARTA = [-74.211, 11.242]; // centro histórico
    const COLOMBIA = [-73.4, 3.6];
    const GOLD = '#d4af37';
    const PASOS = ['map_1', 'map_2', 'map_3', 'map_4', 'map_5'];

    // Contornos de países (Natural Earth 1:110m, dominio público) para iluminar Latinoamérica y Colombia.
    // Las fronteras de los mosaicos no sirven a zoom bajo: no dicen de qué país son (adm0_l / adm0_r llegan desde el zoom 6).
    const PAISES = {
        url: 'https://cdn.jsdelivr.net/npm/world-atlas@2.0.2/countries-110m.json',
        sri: 'sha256-JRbJFYZ8e68Y3exyeuxGwxVUGgfPs9eaZVmwXV6U7ug=',
    };
    const CAJA_LATAM = { oeste: -118, sur: -56, este: -34, norte: 33 };
    const RESALTES = {
        ninguno: { 'latam-relleno': 0, 'latam-borde': 0, 'colombia-relleno': 0, 'colombia-brillo': 0 },
        latam: { 'latam-relleno': 0.1, 'latam-borde': 0.6, 'colombia-relleno': 0, 'colombia-brillo': 0 },
        colombia: { 'latam-relleno': 0.04, 'latam-borde': 0, 'colombia-relleno': 0.12, 'colombia-brillo': 0.4 },
    };
    const SIN_RELLENO = { top: 0, right: 0, bottom: 0, left: 0 };

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const tr = (k) => (window.I18N ? window.I18N.t(k) : k);
    // js/i18n.js carga con defer (después de este archivo): el idioma se lee de <html lang> y los cambios
    // llegan por el evento i18n:change
    const idioma = () => document.documentElement.lang || 'es';

    const ui = {
        status: document.getElementById('map-status'),
        num: document.getElementById('map-step-num'),
        sep: document.getElementById('map-step-sep'),
        coords: document.getElementById('map-coords'),
        card: document.getElementById('map-card'),
        cardCoords: document.getElementById('map-card-coords'),
        replay: document.getElementById('map-replay'),
        progress: document.getElementById('map-progress'),
        steps: Array.from(document.querySelectorAll('#map-steps .globo-step')),
        fallback: document.getElementById('map-fallback'),
    };

    // ---------- Utilidades ----------

    function loadCss(href, integrity) {
        const l = document.createElement('link');
        l.rel = 'stylesheet';
        l.href = href;
        l.integrity = integrity;
        l.crossOrigin = 'anonymous';
        document.head.appendChild(l);
    }

    function loadScript(src, integrity) {
        return new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = src;
            s.integrity = integrity;
            s.crossOrigin = 'anonymous';
            s.onload = resolve;
            s.onerror = reject;
            document.head.appendChild(s);
        });
    }

    function webglDisponible() {
        try {
            const c = document.createElement('canvas');
            return !!(c.getContext('webgl2') || c.getContext('webgl'));
        } catch (_) {
            return false;
        }
    }

    const wait = (ms) => new Promise((r) => setTimeout(r, ms));
    const easeInOutSine = (t) => -(Math.cos(Math.PI * t) - 1) / 2;

    // Letras de los puntos cardinales según el idioma (O = Oeste, L = Leste)
    const CARDINALES = { es: 'NSEO', en: 'NSEW', fr: 'NSEO', it: 'NSEO', pt: 'NSLO' };
    function formatoCoords(lng, lat) {
        const c = CARDINALES[idioma()] || CARDINALES.es;
        return Math.abs(lat).toFixed(4) + '° ' + (lat >= 0 ? c[0] : c[1]) + ' · '
            + Math.abs(lng).toFixed(4) + '° ' + (lng >= 0 ? c[2] : c[3]);
    }

    // Retícula de meridianos y paralelos cada 20°
    function reticula() {
        const features = [];
        for (let lng = -180; lng < 180; lng += 20) {
            const line = [];
            for (let lat = -80; lat <= 80; lat += 2) line.push([lng, lat]);
            features.push({ type: 'Feature', properties: {}, geometry: { type: 'LineString', coordinates: line } });
        }
        for (let lat = -60; lat <= 60; lat += 20) {
            const line = [];
            for (let lng = -180; lng <= 180; lng += 2) line.push([lng, lat]);
            features.push({ type: 'Feature', properties: {}, geometry: { type: 'LineString', coordinates: line } });
        }
        return { type: 'FeatureCollection', features };
    }

    // Círculo (polígono) de radio en metros alrededor de un punto: base del haz de luz del destino
    function circulo([lng, lat], metros, lados = 40) {
        const dLat = metros / 111320;
        const dLng = metros / (111320 * Math.cos((lat * Math.PI) / 180));
        const ring = [];
        for (let i = 0; i <= lados; i++) {
            const a = (i / lados) * 2 * Math.PI;
            ring.push([lng + dLng * Math.cos(a), lat + dLat * Math.sin(a)]);
        }
        return { type: 'Feature', properties: {}, geometry: { type: 'Polygon', coordinates: [ring] } };
    }

    // Natural Earth (TopoJSON) → GeoJSON con los países de Latinoamérica; Colombia lleva colombia: true
    function paisesGeojson(topo) {
        const [sx, sy] = topo.transform.scale;
        const [tx, ty] = topo.transform.translate;
        const arcos = topo.arcs.map((arco) => {
            let x = 0;
            let y = 0;
            return arco.map(([dx, dy]) => [(x += dx) * sx + tx, (y += dy) * sy + ty]);
        });
        const anillo = (indices) => indices.flatMap((i, n) => {
            const a = i < 0 ? arcos[~i].slice().reverse() : arcos[i];
            return n ? a.slice(1) : a;
        });
        const enLatam = ([lng, lat]) => lng > CAJA_LATAM.oeste && lng < CAJA_LATAM.este
            && lat > CAJA_LATAM.sur && lat < CAJA_LATAM.norte;
        const features = [];
        topo.objects.countries.geometries.forEach((g) => {
            if (!g.arcs) return;
            const colombia = g.properties.name === 'Colombia';
            (g.type === 'Polygon' ? [g.arcs] : g.arcs).forEach((p) => {
                const anillos = p.map(anillo);
                // Se decide por el centro de cada polígono: entra la Guayana Francesa, no la Francia europea
                const xs = anillos[0].map((c) => c[0]);
                const ys = anillos[0].map((c) => c[1]);
                const centro = [(Math.min(...xs) + Math.max(...xs)) / 2, (Math.min(...ys) + Math.max(...ys)) / 2];
                if (!enLatam(centro)) return;
                features.push({ type: 'Feature', properties: { colombia }, geometry: { type: 'Polygon', coordinates: anillos } });
            });
        });
        return { type: 'FeatureCollection', features };
    }

    function cargarPaises() {
        return fetch(PAISES.url, { integrity: PAISES.sri, credentials: 'omit' })
            .then((r) => (r.ok ? r.json() : null))
            .then((topo) => (topo ? paisesGeojson(topo) : null))
            .catch(() => null);
    }

    // ---------- Estilo del mapa: negro y dorado, minimalista ----------

    function estilo() {
        const fronteras = ['all', ['==', ['get', 'admin_level'], 2], ['!=', ['get', 'maritime'], 1]];
        return {
            version: 8,
            projection: { type: 'globe' },
            sky: {
                'sky-color': '#060606',
                'horizon-color': '#1f1a0f',
                'fog-color': '#0a0a0a',
                'sky-horizon-blend': 0.7,
                'horizon-fog-blend': 0.8,
                'fog-ground-blend': 0.85,
                'atmosphere-blend': ['interpolate', ['linear'], ['zoom'], 0, 0.25, 4, 0.12, 6, 0],
            },
            sources: {
                omt: { type: 'vector', url: TILES },
                reticula: { type: 'geojson', data: reticula() },
                haz: { type: 'geojson', data: circulo(DESTINO, 7) },
                halo: { type: 'geojson', data: circulo(DESTINO, 20) },
                paises: { type: 'geojson', data: { type: 'FeatureCollection', features: [] } },
            },
            layers: [
                { id: 'tierra', type: 'background', paint: { 'background-color': '#1b1914' } },
                {
                    id: 'agua', type: 'fill', source: 'omt', 'source-layer': 'water',
                    filter: ['!=', ['get', 'brunnel'], 'tunnel'],
                    paint: { 'fill-color': '#0b0c0f' },
                },
                {
                    id: 'reticula', type: 'line', source: 'reticula', maxzoom: 5,
                    paint: {
                        'line-color': GOLD, 'line-width': 0.6,
                        'line-opacity': ['interpolate', ['linear'], ['zoom'], 0, 0.14, 3, 0.07, 4.5, 0],
                    },
                },
                {
                    id: 'latam-relleno', type: 'fill', source: 'paises',
                    paint: { 'fill-color': GOLD, 'fill-opacity': 0, 'fill-opacity-transition': { duration: 1400 } },
                },
                {
                    id: 'colombia-relleno', type: 'fill', source: 'paises', filter: ['get', 'colombia'],
                    paint: { 'fill-color': GOLD, 'fill-opacity': 0, 'fill-opacity-transition': { duration: 1400 } },
                },
                {
                    id: 'costa', type: 'line', source: 'omt', 'source-layer': 'water',
                    filter: ['==', ['get', 'class'], 'ocean'],
                    paint: {
                        'line-color': GOLD,
                        'line-width': ['interpolate', ['linear'], ['zoom'], 0, 0.6, 6, 0.9, 12, 1.4],
                        'line-opacity': ['interpolate', ['linear'], ['zoom'], 0, 0.6, 8, 0.4, 13, 0.25],
                    },
                },
                {
                    id: 'vias', type: 'line', source: 'omt', 'source-layer': 'transportation', minzoom: 8,
                    filter: ['match', ['get', 'class'], ['motorway', 'trunk', 'primary', 'secondary', 'tertiary', 'minor', 'service'], true, false],
                    layout: { 'line-cap': 'round', 'line-join': 'round' },
                    paint: {
                        'line-color': ['match', ['get', 'class'], ['motorway', 'trunk', 'primary'], '#4a4233', '#2c2820'],
                        'line-width': ['interpolate', ['exponential', 1.6], ['zoom'],
                            8, 0.3,
                            12, ['match', ['get', 'class'], ['motorway', 'trunk', 'primary'], 1.4, 0.5],
                            17, ['match', ['get', 'class'], ['motorway', 'trunk', 'primary'], 9, ['minor', 'service'], 3, 5]],
                        'line-opacity': ['interpolate', ['linear'], ['zoom'], 8, 0, 9, 1],
                    },
                },
                {
                    id: 'fronteras', type: 'line', source: 'omt', 'source-layer': 'boundary', filter: fronteras,
                    paint: {
                        'line-color': '#6b5d3a', 'line-opacity': 0.55,
                        'line-width': ['interpolate', ['linear'], ['zoom'], 0, 0.4, 5, 0.9],
                    },
                },
                {
                    id: 'latam-borde', type: 'line', source: 'paises', layout: { 'line-join': 'round' },
                    paint: { 'line-color': GOLD, 'line-width': 0.8, 'line-opacity': 0, 'line-opacity-transition': { duration: 1400 } },
                },
                {
                    // Resplandor difuso: el contorno 1:110m es aproximado y el desenfoque lo disimula
                    id: 'colombia-brillo', type: 'line', source: 'paises', filter: ['get', 'colombia'],
                    layout: { 'line-join': 'round' },
                    paint: {
                        'line-color': '#f3d98a', 'line-width': 12, 'line-blur': 12,
                        'line-opacity': 0, 'line-opacity-transition': { duration: 1400 },
                    },
                },
                {
                    id: 'edificios', type: 'fill-extrusion', source: 'omt', 'source-layer': 'building', minzoom: 14,
                    filter: ['!=', ['get', 'hide_3d'], true],
                    paint: {
                        'fill-extrusion-color': '#2a261e',
                        'fill-extrusion-height': ['interpolate', ['linear'], ['zoom'], 14, 0, 15.5, ['coalesce', ['get', 'render_height'], 6]],
                        'fill-extrusion-base': ['coalesce', ['get', 'render_min_height'], 0],
                        'fill-extrusion-opacity': 0.92,
                        'fill-extrusion-vertical-gradient': true,
                    },
                },
                // El haz va antes que su halo translúcido para que se vea a través de él
                {
                    id: 'haz', type: 'fill-extrusion', source: 'haz',
                    paint: {
                        'fill-extrusion-color': '#f3d98a', 'fill-extrusion-opacity': 0.95,
                        'fill-extrusion-height': 0, 'fill-extrusion-height-transition': { duration: 1800 },
                    },
                },
                {
                    id: 'halo', type: 'fill-extrusion', source: 'halo',
                    paint: {
                        'fill-extrusion-color': GOLD, 'fill-extrusion-opacity': 0.22,
                        'fill-extrusion-height': 0, 'fill-extrusion-height-transition': { duration: 1800 },
                    },
                },
            ],
        };
    }

    // ---------- Mapa y recorrido ----------

    let map = null;
    let marcadores = {};
    let paso = -1;
    let corrida = 0; // cada recorrido nuevo invalida al anterior (botón "Repetir")

    function tamano() {
        const r = mapEl.getBoundingClientRect();
        return { w: Math.max(r.width, 280), h: Math.max(r.height, 280) };
    }

    // Zoom para que el globo ocupe ~62 % del lado menor del panel
    function zoomGlobo() {
        const { w, h } = tamano();
        return Math.log2((Math.min(w, h) * 0.62 * Math.PI) / 512);
    }

    // Zoom para que una zona (en grados) llene ~75 % del panel
    function zoomZona(spanLat, spanLng, latCentro) {
        const { w, h } = tamano();
        const kmAlto = spanLat * 111.2;
        const kmAncho = spanLng * 111.2 * Math.cos((latCentro * Math.PI) / 180);
        const pxPorKm = Math.min((0.75 * h) / kmAlto, (0.75 * w) / kmAncho);
        return Math.log2((pxPorKm * 40030) / 512);
    }

    function zoomFinal() {
        const { w, h } = tamano();
        return Math.min(w, h) < 520 ? 16.3 : 16.8;
    }

    // Si el panel es bajo (móvil), sube el destino para que la tarjeta no lo tape
    function rellenoFinal() {
        const { h } = tamano();
        const abajo = h - 2 * (ui.card.offsetTop - 40);
        return { ...SIN_RELLENO, bottom: Math.max(0, Math.round(abajo)) };
    }

    function textoPaso() {
        if (paso < 0) return;
        ui.status.textContent = tr(PASOS[paso]);
    }

    function marcarPaso(i) {
        paso = i;
        textoPaso();
        ui.num.textContent = String(i + 1).padStart(2, '0') + ' / 05';
        ui.num.classList.remove('hidden');
        ui.sep.classList.remove('hidden');
        ui.progress.style.width = i * 20 + '%';
        ui.steps.forEach((li, n) => {
            li.classList.toggle('is-active', n === i);
            li.classList.toggle('is-done', n < i);
        });
    }

    function pin(clave, variante, lngLat, alineadoAlSuelo) {
        const el = document.createElement('div');
        el.className = 'globo-pin' + (variante ? ' globo-pin--' + variante : '');
        el.innerHTML = '<div class="globo-pin-inner"><span class="globo-pin-ring"></span><span class="globo-pin-ring"></span>'
            + '<span class="globo-pin-dot"></span><span class="globo-pin-tag"></span></div>';
        const tag = el.querySelector('.globo-pin-tag');
        const opts = { element: el };
        if (alineadoAlSuelo) {
            opts.pitchAlignment = 'map';
            opts.rotationAlignment = 'map';
        }
        const marker = new window.maplibregl.Marker(opts).setLngLat(lngLat).addTo(map);
        return { el, tag, clave, marker };
    }

    function textosMarcadores() {
        Object.values(marcadores).forEach((m) => {
            m.tag.textContent = m.clave ? tr(m.clave) : '';
        });
    }

    const mostrar = (m, si) => m.el.classList.toggle('is-visible', si);

    function resaltar(estado) {
        Object.entries(RESALTES[estado]).forEach(([capa, valor]) => {
            map.setPaintProperty(capa, capa.endsWith('relleno') ? 'fill-opacity' : 'line-opacity', valor);
        });
    }

    function haz(alto) {
        map.setPaintProperty('haz', 'fill-extrusion-height', alto);
        map.setPaintProperty('halo', 'fill-extrusion-height', alto * 0.82);
    }

    // Mueve la cámara y espera a que termine (o salta, si el usuario pidió reducir el movimiento)
    function mover(metodo, opciones) {
        return new Promise((resolve) => {
            if (reduceMotion) {
                const { duration, easing, curve, ...camara } = opciones;
                map.jumpTo(camara);
                resolve();
                return;
            }
            map.once('moveend', () => resolve());
            map[metodo]({ ...opciones, essential: true });
        });
    }

    function reiniciarEscena() {
        map.stop();
        ui.card.classList.remove('is-visible');
        Object.values(marcadores).forEach((m) => mostrar(m, false));
        resaltar('ninguno');
        haz(0);
    }

    async function recorrido() {
        const id = ++corrida;
        const sigue = () => id === corrida;
        const pausa = (ms) => wait(reduceMotion ? Math.max(ms, 2600) : ms);
        reiniciarEscena();

        // 1. Planeta Tierra: el globo gira hacia América
        marcarPaso(0);
        map.jumpTo({ center: [18, 14], zoom: zoomGlobo(), pitch: 0, bearing: 0, padding: SIN_RELLENO });
        await mover('easeTo', { center: [-62, 6], zoom: zoomGlobo(), duration: 6000, easing: easeInOutSine });
        if (!sigue()) return;

        // 2. Latinoamérica: se encienden sus fronteras
        marcarPaso(1);
        resaltar('latam');
        await mover('flyTo', { center: [-64, -13], zoom: zoomZona(88, 84, -12), pitch: 0, bearing: 0, duration: 3600, curve: 1.2 });
        await pausa(1800);
        if (!sigue()) return;

        // 3. Colombia
        marcarPaso(2);
        resaltar('colombia');
        mostrar(marcadores.colombia, true);
        await mover('flyTo', { center: [-73.3, 4.2], zoom: zoomZona(17, 12.3, 4.2), duration: 3600, curve: 1.2 });
        await pausa(2000);
        if (!sigue()) return;

        // 4. Santa Marta
        marcarPaso(3);
        mostrar(marcadores.colombia, false);
        mostrar(marcadores.santaMarta, true);
        resaltar('ninguno');
        await mover('flyTo', { center: [-74.207, 11.214], zoom: Math.min(12, zoomZona(0.14, 0.16, 11.2)), pitch: 35, bearing: 12, duration: 5000, curve: 1.5 });
        await pausa(2000);
        if (!sigue()) return;

        // 5. Reserva del Mar 1: vista 3D, haz de luz dorado y tarjeta del destino
        marcarPaso(4);
        mostrar(marcadores.santaMarta, false);
        await mover('flyTo', { center: DESTINO, zoom: zoomFinal(), pitch: 62, bearing: 100, padding: rellenoFinal(), duration: 5000, curve: 1.4 });
        if (!sigue()) return;
        mostrar(marcadores.destino, true);
        haz(230);
        await wait(reduceMotion ? 0 : 900);
        if (!sigue()) return;
        ui.card.classList.add('is-visible');

        // Giro lento alrededor del edificio
        if (!reduceMotion) map.easeTo({ bearing: 170, duration: 40000, easing: (t) => t, essential: true });
    }

    function iniciarMapa() {
        const maplibregl = window.maplibregl;
        map = new maplibregl.Map({
            container: mapEl,
            style: estilo(),
            center: [18, 14],
            zoom: zoomGlobo(),
            interactive: false,
            attributionControl: false,
            maxPitch: 70,
            pixelRatio: Math.min(window.devicePixelRatio || 1, 2),
            canvasContextAttributes: { antialias: true },
        });
        map.addControl(new maplibregl.AttributionControl({ compact: true }), 'top-right');

        marcadores = {
            colombia: pin('map_3', 'pais', COLOMBIA, false),
            santaMarta: pin('map_4', '', SANTA_MARTA, false),
            destino: pin('', 'destino', DESTINO, true),
        };
        textosMarcadores();

        // Coordenadas del centro, en vivo (una actualización por cuadro)
        let pendiente = false;
        const pintarCoords = () => {
            pendiente = false;
            const c = map.getCenter().wrap();
            ui.coords.textContent = formatoCoords(c.lng, c.lat);
        };
        map.on('move', () => {
            if (!pendiente) {
                pendiente = true;
                requestAnimationFrame(pintarCoords);
            }
        });
        pintarCoords();
        ui.cardCoords.textContent = formatoCoords(DESTINO[0], DESTINO[1]);

        map.on('error', (e) => console.warn('Mapa:', e && e.error ? e.error.message : e));

        return new Promise((resolve) => {
            map.once('load', () => {
                mapEl.classList.add('is-ready');
                // La atribución compacta empieza cerrada (botón "i")
                const attrib = panel.querySelector('.maplibregl-ctrl-attrib');
                if (attrib) attrib.classList.remove('maplibregl-compact-show');
                resolve();
            });
        });
    }

    function sinMapa() {
        ui.fallback.classList.remove('hidden');
        ui.status.textContent = 'Santa Marta, Colombia';
        ui.replay.classList.add('hidden');
        ui.cardCoords.textContent = formatoCoords(DESTINO[0], DESTINO[1]);
        ui.card.classList.add('is-visible');
    }

    // ---------- Arranque: cargar al acercarse, recorrer al estar a la vista ----------

    let visibleResolver;
    const visible = new Promise((r) => (visibleResolver = r));
    let cargando = false;

    async function cargar() {
        if (cargando) return;
        cargando = true;
        if (!webglDisponible()) {
            sinMapa();
            return;
        }
        const paises = cargarPaises(); // en paralelo; si falla, el recorrido sigue sin iluminar países
        try {
            loadCss(MAPLIBRE.css, MAPLIBRE.cssSri);
            await loadScript(MAPLIBRE.js, MAPLIBRE.jsSri);
            await iniciarMapa();
        } catch (e) {
            console.warn('No se pudo cargar el mapa 3D', e);
            sinMapa();
            return;
        }
        paises.then((geo) => {
            if (geo) map.getSource('paises').setData(geo);
        });
        await visible;
        recorrido();
    }

    ui.replay.addEventListener('click', () => {
        if (map) recorrido();
    });

    document.addEventListener('i18n:change', () => {
        textoPaso();
        if (map) {
            textosMarcadores();
            const c = map.getCenter().wrap();
            ui.coords.textContent = formatoCoords(c.lng, c.lat);
        }
        ui.cardCoords.textContent = formatoCoords(DESTINO[0], DESTINO[1]);
    });

    if ('IntersectionObserver' in window) {
        new IntersectionObserver((entries, io) => {
            if (entries.some((e) => e.isIntersecting)) {
                io.disconnect();
                cargar();
            }
        }, { rootMargin: '600px 0px' }).observe(panel);

        new IntersectionObserver((entries, io) => {
            if (entries.some((e) => e.isIntersecting)) {
                io.disconnect();
                visibleResolver();
            }
        }, { threshold: 0.35 }).observe(panel);
    } else {
        visibleResolver();
        window.addEventListener('load', cargar);
    }
})();
