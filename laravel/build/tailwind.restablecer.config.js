// CSS de Tailwind de auth/restablecer_password.php (antes se generaba en el navegador con cdn.tailwindcss.com).
// Configuración copiada tal cual de la página. Para regenerar: cd build && npm run build:css:restablecer
module.exports = {
  "darkMode": "class",
  "theme": {
    "extend": {
      "colors": {
        "primary": "#13a4ec",
        "background-light": "#f6f7f8",
        "background-dark": "#101c22"
      },
      "fontFamily": {
        "display": [
          "Plus Jakarta Sans",
          "sans-serif"
        ]
      }
    }
  },
  content: ["../resources/views/auth/restablecer_password.blade.php"],
  plugins: [require("@tailwindcss/forms"), require("@tailwindcss/container-queries")],
};
