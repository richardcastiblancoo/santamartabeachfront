// Extraído de php/politica-terminos/politica-privacidad.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
// Si el visitante eligió otro idioma en otra página del sitio, mostrar ese.
(function () {
    var cur = window.__POLITICA__.lang, langs = window.__POLITICA__.langs, saved = null;
    try { saved = (localStorage.getItem("preferredLang") || "").toLowerCase(); } catch (e) {}
    if (!/[?&]lang=/.test(location.search) && saved && saved !== cur && langs.indexOf(saved) > -1) {
        location.replace("?lang=" + saved + location.hash);
        return;
    }
    try { localStorage.setItem("preferredLang", cur); } catch (e) {}
    document.cookie = "lang=" + cur + "; path=/; max-age=31536000; SameSite=Lax";
})();

