// Extraído de app/Views/partials/header.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
// Animación del título de portada: la primera línea se borra letra por letra y se vuelve
// a escribir, sin fin. Las letras ocultas siguen ocupando su espacio (no mueve el diseño).
(function () {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var h1 = document.querySelector('h1.hero-title'), timer = null;
    if (!h1) return;

    function split(parent, out) {
        var nodes = Array.prototype.slice.call(parent.childNodes);
        for (var i = 0; i < nodes.length; i++) {
            var n = nodes[i];
            if (n.nodeName === 'BR') return true;            // solo la primera línea
            if (n.nodeType === 3) {
                var frag = document.createDocumentFragment();
                Array.from(n.textContent).forEach(function (ch) {
                    var sp = document.createElement('span');
                    sp.className = 'tw-c';
                    sp.textContent = ch;
                    frag.appendChild(sp);
                    out.push(sp);
                });
                parent.replaceChild(frag, n);
            } else if (n.nodeType === 1 && split(n, out)) {
                return true;
            }
        }
        return false;
    }

    function start() {
        clearTimeout(timer);
        var copy = h1.cloneNode(true);
        copy.querySelectorAll('br').forEach(function (br) { br.replaceWith(' '); });
        h1.setAttribute('aria-label', copy.textContent.replace(/\s+/g, ' ').trim());
        var chars = [];
        split(h1, chars);
        if (!chars.length) return;
        var shown = chars.length, dir = -1;

        function paint() {
            chars.forEach(function (c, i) {
                c.classList.toggle('off', i >= shown);
                c.classList.remove('caret');
            });
            chars[Math.max(shown - 1, 0)].classList.add('caret');
        }
        function step() {
            shown += dir;
            paint();
            var wait = dir < 0 ? 45 : 85;                    // borrar rápido, escribir pausado
            if (shown <= 0) { dir = 1; wait = 700; }          // pausa con todo borrado
            else if (shown >= chars.length) { dir = -1; wait = 2600; } // pausa con la frase completa
            timer = setTimeout(step, wait);
        }
        paint();
        timer = setTimeout(step, 2600);                       // primero se lee completa
    }

    start();
    document.addEventListener('i18n:change', start);         // al cambiar de idioma
})();
