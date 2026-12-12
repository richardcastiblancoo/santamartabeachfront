// Extraído de index.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
(function(w, d, s, l, i) {
    w[l] = w[l] || [];
    w[l].push({
        'gtm.start': new Date().getTime(),
        event: 'gtm.js'
    });
    var loaded = false;
    function load() {
        if (loaded) return;
        loaded = true;
        var j = d.createElement(s),
            dl = l != 'dataLayer' ? '&l=' + l : '';
        j.async = true;
        j.src = 'https://www.googletagmanager.com/gtm.js?id=' + i + dl;
        d.head.appendChild(j);
    }
    ['scroll', 'pointerdown', 'keydown', 'touchstart'].forEach(function(e) {
        w.addEventListener(e, load, { once: true, passive: true });
    });
    w.addEventListener('load', function() { setTimeout(load, 3500); });
})(window, document, 'script', 'dataLayer', 'GTM-WWFXJJRB');

