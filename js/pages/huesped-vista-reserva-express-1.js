// Extraído de php/dashboard-huesped/vista_reserva_express.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
(function () {
    var ok = function () { document.documentElement.classList.add("ms-ok"); };
    if (document.fonts && document.fonts.load) {
        document.fonts.load('24px "Material Symbols Outlined"', "info").then(ok, ok);
        setTimeout(ok, 3000);
    } else { ok(); }
})();

