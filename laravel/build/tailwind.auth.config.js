// CSS de Tailwind de las páginas de acceso (auth/login.php y auth/registro.php).
// Antes se generaba en el navegador con cdn.tailwindcss.com (lento y bloqueante).
// Usa la misma configuración que el index (negro y dorado). Para regenerarlo:
//   cd build && npm run build:css:auth
const base = require("./tailwind.config.js");

module.exports = {
  ...base,
  content: [
    "../resources/views/auth/login.blade.php",
    "../resources/views/auth/registro.blade.php",
    "../resources/views/auth/partials/*.blade.php",
    "../public/js/login.js",
    "../public/js/registro.js",
  ],
};
