// CSS de Tailwind de php/bienvenidosantamarta.php (antes se generaba en el navegador con cdn.tailwindcss.com).
// Configuración copiada tal cual de la página. Para regenerar: cd build && npm run build:css:galeria
module.exports = {
  "darkMode": "class",
  "theme": {
    "extend": {
      "colors": {
        "primary": "#d4af37",
        "primary-600": "#e6c766",
        "surface": "#131313",
        "surface-2": "#1b1a17",
        "line": "#2d2920",
        "muted": "#a9a191",
        "background-light": "#f8f6f1",
        "background-dark": "#0a0a0a"
      },
      "fontFamily": {
        "display": [
          "Plus Jakarta Sans",
          "sans-serif"
        ]
      },
      "borderRadius": {
        "premium": "1.25rem"
      }
    }
  },
  content: ["../resources/views/paginas/bienvenidosantamarta.blade.php","../public/js/galeria.js"],
  plugins: [require("@tailwindcss/forms"), require("@tailwindcss/container-queries")],
};
