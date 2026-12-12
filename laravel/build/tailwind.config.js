// Misma configuración que tenía el index con cdn.tailwindcss.com (Tailwind 3.4.17,
// plugins forms 0.5.10 y container-queries 0.1.1). Para regenerar el CSS:
//   cd build && npm install && npm run build:css
module.exports = {
  darkMode: "class",
  content: [
    "../resources/views/inicio.blade.php",
    "../resources/views/partials/header.blade.php",
    "../resources/views/partials/servicios_ofrecidos.blade.php",
    "../resources/views/partials/testimonios.blade.php",
    "../public/js/main.js",
    "../public/js/i18n.js",
  ],
  theme: {
    extend: {
      colors: {
        "primary": "#d4af37",
        "background-light": "#f8f6f1",
        "background-dark": "#0a0a0a",
        // Paleta dorada (negro y dorado del sitio)
        "gold": {
          50: "#fbf7ec", 100: "#f6edd3", 200: "#ecdba6", 300: "#e6c766", 400: "#d4af37",
          500: "#b8952c", 600: "#8a6d24", 700: "#6b5419", 800: "#4f3e13", 900: "#33280c",
        },
      },
      fontFamily: {
        "display": ["Plus Jakarta Sans", "sans-serif"],
        "serif": ["Playfair Display", "Georgia", "serif"]
      },
      borderRadius: {
        "DEFAULT": "0.25rem",
        "lg": "0.5rem",
        "xl": "0.75rem",
        "2xl": "1rem",
        "full": "9999px"
      },
    },
  },
  plugins: [
    require("@tailwindcss/forms"),
    require("@tailwindcss/container-queries"),
  ],
};
