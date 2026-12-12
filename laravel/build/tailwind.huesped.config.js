// CSS de Tailwind del panel del huésped (php/dashboard-huesped/huesped.php y vista_reserva_express.php).
// Antes se generaba en el navegador con cdn.tailwindcss.com (lento y bloqueante).
// Usa la misma configuración que el index (negro y dorado). Para regenerarlo:
//   cd build && npm run build:css:huesped
const base = require("./tailwind.config.js");

module.exports = {
  ...base,
  content: [
    "../resources/views/huesped/huesped.blade.php",
    "../resources/views/huesped/vista_reserva_express.blade.php",
    "../app/Support/reserva_campos.php",
    "../app/Support/vistas.php", // colores de los estados de reserva (ESTADOS_RESERVA)
  ],
};
