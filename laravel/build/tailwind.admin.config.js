// CSS de Tailwind del panel de administrador (php/dashboard-admin/*.php y sus JS).
// Antes se generaba en el navegador con cdn.tailwindcss.com (lento y bloqueante).
// Usa la configuración del index (negro y dorado) y traduce los nombres de color
// que ya usaban estas páginas (primary, card-dark, text-secondary...) a la paleta nueva.
// Para regenerarlo:  cd build && npm run build:css:admin
const base = require("./tailwind.config.js");
const ext = (base.theme && base.theme.extend) || {};

module.exports = {
  ...base,
  darkMode: "class",
  content: [
    "../resources/views/admin/*.blade.php",
    "../public/js/usuario.js",
    "../public/js/pqr.js",
    "../public/js/configuracion.js",
    "../public/js/apartamento-noche.js",
  ],
  theme: {
    ...base.theme,
    extend: {
      ...ext,
      colors: {
        ...(ext.colors || {}),
        primary: "#d4af37",
        "primary-hover": "#e6c766",
        "background-light": "#1b1a17",
        "background-dark": "#0b0b0b",
        "card-light": "#131313",
        "card-dark": "#131313",
        "text-main": "#f5f5f5",
        "text-secondary": "#a3a3a3",
      },
      fontFamily: {
        ...(ext.fontFamily || {}),
        display: ["Plus Jakarta Sans", "system-ui", "sans-serif"],
      },
    },
  },
};
