// Misma configuración que tenía el index con cdn.tailwindcss.com (Tailwind 3.4.17,
// plugins forms 0.5.10 y container-queries 0.1.1). Para regenerar el CSS:
//   cd build && npm install && npm run build:css
module.exports = {
  darkMode: "class",
  content: [
    "../index.php",
    "../include/**/*.php",
    "../js/main.js",
    "../js/i18n.js",
  ],
  theme: {
    extend: {
      colors: {
        "primary": "#13a4ec",
        "background-light": "#f6f7f8",
        "background-dark": "#101c22",
      },
      fontFamily: {
        "display": ["Plus Jakarta Sans", "sans-serif"]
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
