// CSS de Tailwind del panel del huésped (php/dashboard-huesped/huesped.php y vista_reserva_express.php).
// Antes se generaba en el navegador con cdn.tailwindcss.com (lento y bloqueante).
// Usa la misma configuración que el index (negro y dorado). Para regenerarlo:
//   cd build && npm run build:css:huesped
const base = require("./tailwind.config.js");

module.exports = {
  ...base,
  content: [
    "../php/dashboard-huesped/huesped.php",
    "../php/dashboard-huesped/vista_reserva_express.php",
    "../php/reserva-apartamento/campos_reserva.php",
  ],
};
