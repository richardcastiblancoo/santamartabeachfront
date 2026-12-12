/*
 * Añade el token CSRF de la sesión a todo lo que envía datos al servidor:
 *  - formularios POST (campo oculto csrf_token)
 *  - fetch() y XMLHttpRequest al mismo origen (cabecera X-CSRF-Token)
 * El servidor (app/Core/Csrf.php) rechaza cualquier POST sin el token.
 */
(function () {
  "use strict";
  var meta = document.querySelector('meta[name="csrf-token"]');
  if (!meta) return;
  var TOKEN = meta.getAttribute("content");

  function mismoOrigen(url) {
    try {
      return new URL(url, location.href).origin === location.origin;
    } catch (e) {
      return false;
    }
  }

  // ---- fetch ----
  if (window.fetch) {
    var fetchOriginal = window.fetch;
    window.fetch = function (input, init) {
      init = init || {};
      var url = typeof input === "string" ? input : input instanceof URL ? input.href : input && input.url;
      var metodo = (init.method || (input && input.method) || "GET").toUpperCase();
      if (metodo !== "GET" && metodo !== "HEAD" && mismoOrigen(url)) {
        var cabeceras = new Headers(init.headers || (input instanceof Request ? input.headers : undefined));
        cabeceras.set("X-CSRF-Token", TOKEN);
        init.headers = cabeceras;
        if (!init.credentials) init.credentials = "same-origin";
      }
      return fetchOriginal.call(this, input, init);
    };
  }

  // ---- XMLHttpRequest ----
  var abrir = XMLHttpRequest.prototype.open;
  var enviar = XMLHttpRequest.prototype.send;
  XMLHttpRequest.prototype.open = function (metodo, url) {
    this._csrf = String(metodo).toUpperCase() !== "GET" && mismoOrigen(url);
    return abrir.apply(this, arguments);
  };
  XMLHttpRequest.prototype.send = function () {
    if (this._csrf) this.setRequestHeader("X-CSRF-Token", TOKEN);
    return enviar.apply(this, arguments);
  };

  // ---- formularios ----
  function prepararFormulario(form) {
    if (!(form instanceof HTMLFormElement)) return;
    if ((form.getAttribute("method") || "get").toLowerCase() !== "post") return;
    if (!mismoOrigen(form.getAttribute("action") || location.href)) return;
    var campo = form.querySelector('input[name="csrf_token"]');
    if (!campo) {
      campo = document.createElement("input");
      campo.type = "hidden";
      campo.name = "csrf_token";
      form.appendChild(campo);
    }
    campo.value = TOKEN;
  }

  // FormData construido desde un formulario también lleva el token
  document.addEventListener("submit", function (ev) { prepararFormulario(ev.target); }, true);
  document.addEventListener("formdata", function (ev) {
    if (!ev.formData.has("csrf_token")) ev.formData.append("csrf_token", TOKEN);
  }, true);
  var submitOriginal = HTMLFormElement.prototype.submit;
  HTMLFormElement.prototype.submit = function () {
    prepararFormulario(this);
    return submitOriginal.call(this);
  };
  function prepararTodos() {
    document.querySelectorAll("form").forEach(prepararFormulario);
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", prepararTodos);
  else prepararTodos();
  new MutationObserver(function (cambios) {
    cambios.forEach(function (c) {
      c.addedNodes.forEach(function (n) {
        if (n.nodeType !== 1) return;
        if (n.tagName === "FORM") prepararFormulario(n);
        else if (n.querySelectorAll) n.querySelectorAll("form").forEach(prepararFormulario);
      });
    });
  }).observe(document.documentElement, { childList: true, subtree: true });
})();
