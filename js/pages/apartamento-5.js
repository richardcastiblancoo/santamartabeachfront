// Extraído de php/reserva-apartamento/apartamento.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
(function() {
    const qrContainer = document.getElementById("qrcode-footer");
    if (!qrContainer) return;

    function drawQr() {
        loadScript("https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js").then(function() {
            new QRCode(qrContainer, {
                text: "https://share.google/7p47kpoNR6FN3WJRe",
                width: 150,
                height: 150,
                colorDark: "#0a0a0a",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.H
            });
            const img = qrContainer.querySelector("img");
            if (img) img.alt = "QR Google";
        }).catch(console.error);
    }

    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver(function(entries) {
            if (entries.some(e => e.isIntersecting)) {
                io.disconnect();
                drawQr();
            }
        }, {
            rootMargin: '300px 0px'
        });
        io.observe(qrContainer);
    } else {
        window.addEventListener('load', drawQr);
    }
})();

