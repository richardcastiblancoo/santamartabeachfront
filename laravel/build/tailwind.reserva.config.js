// CSS de Tailwind del formulario de reserva (php/reserva-apartamento/reservar.php y reserva_exitosa.php).
// Antes se generaba en el navegador con cdn.tailwindcss.com (lento y bloqueante).
// Usa la misma configuración que el index (negro y dorado). Para regenerarlo:
//   cd build && npm run build:css:reserva
const base = require("./tailwind.config.js");

module.exports = {
  ...base,
  content: [
    "../resources/views/reserva/reservar.blade.php",
    "../resources/views/reserva/reserva_exitosa.blade.php",
    "../app/Support/reserva_campos.php",
  ],
};
