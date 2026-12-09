// Extraído de php/politica-terminos/politica-privacidad.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
(function () {
    var progress = document.getElementById("progress"),
        toTop = document.getElementById("toTop"),
        toc = document.getElementById("toc"),
        links = toc.querySelectorAll("nav a"),
        lang = document.querySelector(".lang"),
        desktop = matchMedia("(min-width: 1024px)"),
        ticking = false;

    // En móvil el índice empieza cerrado; en escritorio siempre abierto
    function syncToc() { toc.open = desktop.matches; }
    syncToc();
    desktop.addEventListener("change", syncToc);

    // Barra de progreso + botón "volver arriba" (un solo cálculo por frame)
    function onScroll() {
        var h = document.documentElement, max = h.scrollHeight - h.clientHeight;
        progress.style.transform = "scaleX(" + (max > 0 ? h.scrollTop / max : 0) + ")";
        toTop.classList.toggle("show", h.scrollTop > 600);
        ticking = false;
    }
    addEventListener("scroll", function () {
        if (!ticking) { ticking = true; requestAnimationFrame(onScroll); }
    }, { passive: true });
    requestAnimationFrame(onScroll);
    toTop.addEventListener("click", function () { scrollTo({ top: 0 }); });

    // Resaltar la sección visible en el índice
    var byId = {};
    links.forEach(function (a) { byId[a.hash.slice(1)] = a; });
    if ("IntersectionObserver" in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (!en.isIntersecting) return;
                links.forEach(function (a) { a.classList.remove("active"); a.removeAttribute("aria-current"); });
                var a = byId[en.target.id];
                if (a) { a.classList.add("active"); a.setAttribute("aria-current", "location"); }
            });
        }, { rootMargin: "-20% 0px -70% 0px" });
        document.querySelectorAll(".sec").forEach(function (s) { io.observe(s); });
    }

    // En móvil cerrar el índice al elegir una sección
    links.forEach(function (a) {
        a.addEventListener("click", function () { if (!desktop.matches) toc.open = false; });
    });

    // Menú hamburguesa (móvil/tablet): Inicio + idiomas
    var menuBtn = document.getElementById("menuBtn"),
        mnav = document.getElementById("mnav"),
        backdrop = document.getElementById("mnavBackdrop");
    function setMenu(open) {
        mnav.classList.toggle("open", open);
        menuBtn.setAttribute("aria-expanded", open ? "true" : "false");
        document.body.classList.toggle("menu-open", open);
    }
    menuBtn.addEventListener("click", function () { setMenu(!mnav.classList.contains("open")); });
    backdrop.addEventListener("click", function () { setMenu(false); });
    matchMedia("(min-width: 769px)").addEventListener("change", function (m) { if (m.matches) setMenu(false); });
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape" && mnav.classList.contains("open")) { setMenu(false); menuBtn.focus(); }
    });

    // Cerrar el menú de idioma al hacer clic fuera o con Escape
    document.addEventListener("click", function (e) { if (lang.open && !lang.contains(e.target)) lang.open = false; });
    document.addEventListener("keydown", function (e) { if (e.key === "Escape") lang.open = false; });
})();

