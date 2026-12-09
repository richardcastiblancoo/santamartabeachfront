// Eventos delegados: reemplaza los onclick="..." escritos en el HTML.
//
// En el HTML:   <button data-action="abrirModal" data-args='[3, "Hola"]'>
//               <input  data-on="change" data-action="previewFoto" data-args='["$el"]'>
// En el módulo: import { expose } from "/js/core/actions.js";  expose({ abrirModal, previewFoto });
//
// - data-on: evento que dispara la acción (click por defecto; también change, input, keydown, submit...).
//   Varios eventos con acciones distintas: data-on="click keydown" data-action="abrir cardKey".
// - data-args: JSON. "$el" se reemplaza por el elemento y "$event" por el evento.
// - Si la acción devuelve false se cancela la acción por defecto (como "return confirm(...)").
//
// Así la Content-Security-Policy puede prohibir todo JavaScript escrito dentro del HTML.

const registry = Object.create(null);

/** Registra funciones como acciones y las deja también en window para los scripts antiguos. */
export function expose(fns) {
    for (const [name, fn] of Object.entries(fns)) {
        registry[name] = fn;
        window[name] = fn;
    }
}

function resolve(name) {
    const fn = registry[name] ?? window[name];
    return typeof fn === "function" ? fn : null;
}

function parseArgs(el, event) {
    // data-args-<evento> permite argumentos distintos por evento (p. ej. data-args-keydown)
    const raw = el.getAttribute(`data-args-${event.type}`) ?? el.getAttribute("data-args");
    if (!raw) return [];
    let args;
    try {
        args = JSON.parse(raw);
    } catch {
        console.error("data-args no es JSON válido:", raw, el);
        return [];
    }
    return (Array.isArray(args) ? args : [args]).map((a) => (a === "$el" ? el : a === "$event" ? event : a));
}

function handle(event) {
    const el = event.target instanceof Element ? event.target.closest("[data-action]") : null;
    if (!el) return;
    const events = (el.getAttribute("data-on") || "click").split(/\s+/);
    const idx = events.indexOf(event.type);
    if (idx === -1) return;
    const actions = el.getAttribute("data-action").split(/\s+/);
    const name = actions[Math.min(idx, actions.length - 1)];
    const fn = resolve(name);
    if (!fn) {
        console.error(`Acción "${name}" no registrada`, el);
        return;
    }
    if (fn.apply(el, parseArgs(el, event)) === false) event.preventDefault();
}

for (const type of ["click", "change", "input", "keydown", "submit", "dblclick", "focusin", "focusout", "mouseover", "mouseout"]) {
    document.addEventListener(type, handle, type === "focusin" || type === "focusout" ? undefined : { capture: false });
}

// Hojas de estilo no bloqueantes: <link rel="stylesheet" media="print" data-async-css>
// (reemplaza onload="this.media='all'")
function activarCss(link) {
    const on = () => { link.media = "all"; };
    if (link.sheet) on();
    else link.addEventListener("load", on, { once: true });
}
document.querySelectorAll("link[data-async-css]").forEach(activarCss);
