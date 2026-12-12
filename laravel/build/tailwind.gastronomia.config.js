// CSS de Tailwind de php/gastronomia.php (antes se generaba en el navegador con cdn.tailwindcss.com).
// Configuración copiada tal cual de la página. Para regenerar: cd build && npm run build:css:gastronomia
module.exports = {
  "darkMode": "class",
  "theme": {
    "extend": {
      "colors": {
        "primary": "#000000",
        "accent": "#d4af37",
        "accent-600": "#e6c766",
        "surface": "#131313",
        "surface-2": "#1b1a17",
        "line": "#2d2920",
        "muted": "#a9a191",
        "background-light": "#f8f6f1",
        "background-dark": "#0a0a0a"
      },
      "fontFamily": {
        "sans": [
          "Plus Jakarta Sans",
          "sans-serif"
        ],
        "display": [
          "Cormorant Garamond",
          "serif"
        ]
      },
      "keyframes": {
        "fadeInUp": {
          "0%": {
            "opacity": "0",
            "transform": "translateY(20px)"
          },
          "100%": {
            "opacity": "1",
            "transform": "translateY(0)"
          }
        }
      },
      "animation": {
        "fadeInUp": "fadeInUp 0.6s ease-out forwards"
      }
    }
  },
  content: ["../resources/views/paginas/gastronomia.blade.php"],
  plugins: [require("@tailwindcss/forms"), require("@tailwindcss/container-queries")],
};
