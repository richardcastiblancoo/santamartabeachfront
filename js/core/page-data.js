// Datos que PHP entrega a la página sin escribir JavaScript en el HTML.
//
// En PHP:  <script type="application/json" data-global="__APT__"><?= json_encode($datos, JSON_HEX_TAG | ...) ?></script>
//          <script src="/js/core/page-data.js"></script>
// Resultado: window.__APT__ = $datos, disponible para los scripts que vienen después.
//
// Un <script type="application/json"> nunca se ejecuta, así que la Content-Security-Policy lo permite.
(function () {
    document.querySelectorAll('script[type="application/json"][data-global]').forEach(function (el) {
        if (el.dataset.loaded) return;
        try {
            window[el.dataset.global] = JSON.parse(el.textContent || "null");
            el.dataset.loaded = "1";
        } catch (e) {
            console.error("Datos de página no válidos:", el.dataset.global, e);
        }
    });
})();
