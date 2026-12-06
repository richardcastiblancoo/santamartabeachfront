// CSS de Tailwind de las páginas de acceso (auth/login.php y auth/registro.php).
// Antes se generaba en el navegador con cdn.tailwindcss.com (lento y bloqueante).
// Usa la misma configuración que el index (negro y dorado). Para regenerarlo:
//   cd build && npm run build:css:auth
const base = require("./tailwind.config.js");

module.exports = {
  ...base,
  content: [
    "../auth/login.php",
    "../auth/registro.php",
    "../auth/_clerk_social.php",
    "../js/login.js",
    "../js/registro.js",
  ],
};
