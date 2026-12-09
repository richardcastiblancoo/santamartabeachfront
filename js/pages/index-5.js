// Extraído de index.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
(function() {
    const qrContainer = document.getElementById("qrcode-footer");
    if (!qrContainer) return;
    let started = false;
    function loadQr() {
        if (started) return;
        started = true;
        const s = document.createElement("script");
        s.src = "https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js";
        s.onload = drawQr;
        document.head.appendChild(s);
    }
    if ("IntersectionObserver" in window) {
        const io = new IntersectionObserver((entries) => {
            if (entries.some((e) => e.isIntersecting)) {
                io.disconnect();
                loadQr();
            }
        }, { rootMargin: "600px" });
        io.observe(qrContainer);
    } else {
        window.addEventListener("load", loadQr);
    }

    function drawQr() {
    if (typeof QRCode !== "undefined") {
        new QRCode(qrContainer, {
            text: "https://share.google/7p47kpoNR6FN3WJRe",
            width: 150,
            height: 150,
            colorDark: "#0a0a0a",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.H
        });
        // La imagen que crea la librería es decorativa (el contenedor ya tiene su descripción)
        // (No tocar width/height del <canvas>: cambiarlos borra el código QR dibujado)
        qrContainer.querySelectorAll("img, canvas").forEach(function(el) {
            if (el.tagName === "IMG") {
                el.setAttribute("width", "150");
                el.setAttribute("height", "150");
                el.setAttribute("alt", "");
            }
            el.setAttribute("aria-hidden", "true");
            el.removeAttribute("title");
        });
        qrContainer.removeAttribute("title");
    }
    }
})();

