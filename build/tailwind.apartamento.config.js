// CSS de Tailwind de la página del apartamento (php/reserva-apartamento/apartamento.php).
// Antes se generaba en el navegador con cdn.tailwindcss.com (lento y bloqueante).
// Usa la misma configuración que el index. Para regenerarlo:
//   cd build && npm run build:css:apartamento
const base = require("./tailwind.config.js");

module.exports = {
  ...base,
  content: [
    "../php/reserva-apartamento/apartamento.php",
    "../js/apartamento-main.js",
  ],
};
