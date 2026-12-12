/**
 * Cambio de idioma del index SIN recargar la página.
 *
 * - La página llega ya traducida desde PHP (app/Lang/i18n.php).
 * - Al elegir otro idioma se piden sus frases a /lang/i18n.php?l=xx (una sola
 *   vez, quedan en caché) y se reemplazan los textos en el sitio.
 * - La URL cambia a /?lang=xx con history.replaceState (sin recargar), así el
 *   enlace se puede compartir y Google indexa cada idioma.
 * - Se guarda la elección (cookie para PHP + localStorage para las demás páginas).
 *
 * Atributos que entiende:
 *   data-i18n="clave"        → textContent
 *   data-i18n-html="clave"   → innerHTML (solo claves *_html)
 *   data-i18n-ph="clave"     → placeholder
 *   data-i18n-aria="clave"   → aria-label
 *   data-i18n-alt="clave"    → alt
 *   data-set-lang="xx"       → enlace/botón que cambia el idioma
 */
(function () {
  "use strict";

  const LANGS = ["es", "en", "fr", "it", "pt"];
  const DEFAULT = "es";
  // Mismas banderas que usan la galería y gastronomía
  const FLAGS = { es: "co", en: "us", fr: "fr", it: "it", pt: "pt" };
  const LOCALES = { es: "es_CO", en: "en_US", fr: "fr_FR", it: "it_IT", pt: "pt_BR" };

  const boot = window.__I18N__ || { lang: DEFAULT, dict: {} };
  const cache = { [boot.lang]: boot.dict };
  let current = boot.lang;
  const listeners = [];

  function t(key) {
    const d = cache[current] || {};
    return d[key] !== undefined ? d[key] : (cache[DEFAULT] && cache[DEFAULT][key]) || key;
  }

  function fetchDict(lang) {
    if (cache[lang]) return Promise.resolve(cache[lang]);
    return fetch("/lang/i18n.php?l=" + encodeURIComponent(lang), { credentials: "same-origin" })
      .then((r) => {
        if (!r.ok) throw new Error("HTTP " + r.status);
        return r.json();
      })
      .then((dict) => (cache[lang] = dict));
  }

  function setMeta(selector, value) {
    const el = document.querySelector(selector);
    if (el && value) el.setAttribute("content", value);
  }

  function apply(lang) {
    const dict = cache[lang];
    if (!dict) return;
    current = lang;

    const get = (k) => dict[k];

    document.querySelectorAll("[data-i18n]").forEach((el) => {
      const v = get(el.getAttribute("data-i18n"));
      if (v !== undefined) el.textContent = v;
    });
    document.querySelectorAll("[data-i18n-html]").forEach((el) => {
      const v = get(el.getAttribute("data-i18n-html"));
      if (v !== undefined) el.innerHTML = v;
    });
    document.querySelectorAll("[data-i18n-ph]").forEach((el) => {
      const v = get(el.getAttribute("data-i18n-ph"));
      if (v !== undefined) el.setAttribute("placeholder", v);
    });
    document.querySelectorAll("[data-i18n-aria]").forEach((el) => {
      const v = get(el.getAttribute("data-i18n-aria"));
      if (v !== undefined) el.setAttribute("aria-label", v);
    });
    document.querySelectorAll("[data-i18n-alt]").forEach((el) => {
      const v = get(el.getAttribute("data-i18n-alt"));
      if (v !== undefined) el.setAttribute("alt", el.dataset.altSuffix ? v + " " + el.dataset.altSuffix : v);
    });

    // SEO / pestaña
    document.documentElement.lang = lang;
    if (dict.meta_title) document.title = dict.meta_title;
    setMeta('meta[name="description"]', dict.meta_desc);
    setMeta('meta[property="og:title"]', dict.og_title);
    setMeta('meta[property="og:description"]', dict.og_desc);
    setMeta('meta[property="og:locale"]', LOCALES[lang]);
    setMeta('meta[property="twitter:title"]', dict.og_title);
    setMeta('meta[property="twitter:description"]', dict.og_desc);

    // Botones del selector (bandera + código)
    document.querySelectorAll("[data-lang-code]").forEach((el) => (el.textContent = lang.toUpperCase()));
    document.querySelectorAll("img[data-lang-flag]").forEach((img) => {
      img.src = "https://flagcdn.com/w40/" + FLAGS[lang] + ".png";
      img.alt = dict.lang_label ? dict.lang_label + ": " + lang.toUpperCase() : lang.toUpperCase();
    });
    document.querySelectorAll("[data-set-lang]").forEach((el) => {
      const active = el.getAttribute("data-set-lang") === lang;
      el.setAttribute("aria-current", active ? "true" : "false");
    });

    listeners.forEach((fn) => {
      try {
        fn(lang);
      } catch (e) {
        console.error(e);
      }
    });
    document.dispatchEvent(new CustomEvent("i18n:change", { detail: { lang } }));
  }

  function remember(lang) {
    document.cookie = "lang=" + lang + "; path=/; max-age=31536000; SameSite=Lax";
    try {
      localStorage.setItem("preferredLang", lang);
    } catch (_) {}
  }

  function updateUrl(lang) {
    const url = new URL(window.location.href);
    if (lang === DEFAULT) url.searchParams.delete("lang");
    else url.searchParams.set("lang", lang);
    history.replaceState(history.state, "", url.pathname + url.search + url.hash);
  }

  function set(lang, opts) {
    if (!LANGS.includes(lang)) lang = DEFAULT;
    const options = opts || {};
    remember(lang);
    if (options.updateUrl !== false) updateUrl(lang);
    if (lang === current) return Promise.resolve();
    document.documentElement.classList.add("i18n-loading");
    return fetchDict(lang)
      .then(() => apply(lang))
      .catch(() => {
        // Sin conexión con el diccionario: como último recurso se carga la URL del idioma
        window.location.href = "/?lang=" + lang;
      })
      .finally(() => document.documentElement.classList.remove("i18n-loading"));
  }

  // Enlaces del selector: cambian el idioma sin navegar
  document.addEventListener("click", (e) => {
    const link = e.target.closest("[data-set-lang]");
    if (!link) return;
    e.preventDefault();
    set(link.getAttribute("data-set-lang"));
    // Cerrar menús de idioma y menú móvil
    document.querySelectorAll(".lang-dropdown.active").forEach((m) => m.classList.remove("active"));
    if (typeof window.toggleMobileMenu === "function" && link.closest("#mobile-menu")) {
      window.toggleMobileMenu(false);
    }
  });

  window.I18N = {
    get lang() {
      return current;
    },
    t,
    set,
    onChange(fn) {
      listeners.push(fn);
    },
  };

  // Primera visita: respetar el idioma elegido en otras páginas del sitio
  // (galería y gastronomía lo guardan en localStorage).
  const urlHasLang = new URLSearchParams(window.location.search).has("lang");
  let stored = null;
  try {
    stored = localStorage.getItem("preferredLang");
  } catch (_) {}
  if (!urlHasLang && stored && LANGS.includes(stored) && stored !== current) {
    set(stored);
  } else {
    remember(current);
  }
})();
