// CSS de Tailwind del formulario de reserva (php/reserva-apartamento/reservar.php y reserva_exitosa.php).
// Antes se generaba en el navegador con cdn.tailwindcss.com (lento y bloqueante).
// Usa la misma configuración que el index (negro y dorado). Para regenerarlo:
//   cd build && npm run build:css:reserva
const base = require("./tailwind.config.js");

module.exports = {
  ...base,
  content: [
    "../php/reserva-apartamento/reservar.php",
    "../php/reserva-apartamento/reserva_exitosa.php",
    "../php/reserva-apartamento/campos_reserva.php",
  ],
};
