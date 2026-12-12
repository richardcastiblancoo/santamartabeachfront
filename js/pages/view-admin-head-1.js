// Extraído de app/Views/admin/head.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
(function () {
    var ok = function () { document.documentElement.classList.add("ms-ok"); };
    if (document.fonts && document.fonts.load) {
        document.fonts.load('24px "Material Symbols Outlined"', "dashboard").then(ok, ok);
        setTimeout(ok, 3000);
    } else { ok(); }
})();

