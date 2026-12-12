/**
 * ==========================================
 * MAIN JAVASCRIPT
 * ==========================================
 */

/**
 * Controla la apertura y cierre del menú móvil.
 * Compatible con index.php (usa clases CSS 'active' y onclick inline).
 */
function toggleMobileMenu(open) {
  const menu = document.getElementById("mobile-menu");
  if (!menu) return; // Null check

  if (open) {
    menu.classList.add("active");
    document.body.style.overflow = "hidden";
  } else {
    menu.classList.remove("active");
    document.body.style.overflow = "auto";
  }
}
// Exponer a window para que funcione con onclick="..."
window.toggleMobileMenu = toggleMobileMenu;

/**
 * ==========================================
 * TESTIMONIOS
 * ==========================================
 */

// El mapa de la sección Ubicación vive en js/pages/index-4.js (globo 3D con MapLibre).

// Testimonios: las 2 copias ya vienen en el HTML (app/Views/partials/testimonios.php); antes se
// duplicaban aquí con JS, lo que costaba ~100 ms en móviles.

/**
 * ==========================================
 * INICIALIZACIÓN Y EVENTOS
 * ==========================================
 */

document.addEventListener("DOMContentLoaded", () => {
  // Listener para el menú desplegable de idiomas
  const langBtn = document.getElementById("langBtn");
  if (langBtn) {
    langBtn.addEventListener("click", (e) => {
      e.stopPropagation();
      document.getElementById("langMenu")?.classList.toggle("hidden");
    });
  }

  // Cerrar menús al hacer click fuera
  document.addEventListener("click", () =>
    document.getElementById("langMenu")?.classList.add("hidden"),
  );

  // Efecto visual del Header al hacer scroll
  const header = document.getElementById("main-header");
  if (header) {
    window.addEventListener("scroll", () => {
      if (window.scrollY > 40) {
        header.classList.add(
          "bg-neutral-950/90",
          "backdrop-blur-md",
          "py-4",
          "shadow-2xl",
        );
        header.classList.remove("py-6");
      } else {
        header.classList.remove(
          "bg-neutral-950/90",
          "backdrop-blur-md",
          "py-4",
          "shadow-2xl",
        );
        header.classList.add("py-6");
      }
    });
  }

  // --- ANIMACIÓN TYPEWRITER ---
  const textElement = document.getElementById("typewriter");
  if (textElement) {
    const text = "Vive y disfruta la experiencia en";
    let index = 0;
    let isDeleting = false;
    let speed = 100;

    function type() {
      if (!textElement) return;

      const currentText = text.substring(0, index);
      textElement.textContent = currentText;

      if (!isDeleting && index < text.length) {
        index++;
        speed = 100;
      } else if (isDeleting && index > 0) {
        index--;
        speed = 50;
      } else {
        isDeleting = !isDeleting;
        speed = isDeleting ? 2500 : 700; // Pausa larga al terminar de escribir
      }
      setTimeout(type, speed);
    }
    type();
  }
});
//----------------------------

//-----------------------
//*** calendario */
let currentDate = new Date();

function renderCalendars() {
  const month1Name = document.getElementById("month1-name");
  const month2Name = document.getElementById("month2-name");
  const gridMonth1 = document.getElementById("grid-month1");
  const gridMonth2 = document.getElementById("grid-month2");

  // Limpiar grids
  gridMonth1.innerHTML = "";
  gridMonth2.innerHTML = "";

  // Configurar fechas para ambos meses
  const date1 = new Date(currentDate.getFullYear(), currentDate.getMonth(), 1);
  const date2 = new Date(
    currentDate.getFullYear(),
    currentDate.getMonth() + 1,
    1,
  );

  // Nombres de los meses en el idioma actual (Intl, sin listas fijas)
  const lang = window.I18N ? window.I18N.lang : document.documentElement.lang || "es";
  const fmtMonth = (d) => {
    const name = new Intl.DateTimeFormat(lang, { month: "long" }).format(d);
    return name.charAt(0).toUpperCase() + name.slice(1) + " " + d.getFullYear();
  };

  // Actualizar Títulos
  month1Name.innerText = fmtMonth(date1);
  month2Name.innerText = fmtMonth(date2);

  // Renderizar cada mes
  renderMonth(date1, gridMonth1);
  renderMonth(date2, gridMonth2);
}

function renderMonth(date, container) {
  // Días de la semana (lunes a domingo) en el idioma actual
  const lang = window.I18N ? window.I18N.lang : document.documentElement.lang || "es";
  const fmtDay = new Intl.DateTimeFormat(lang, { weekday: "short" });
  const daysOfWeek = [];
  for (let d = 0; d < 7; d++) {
    // 2024-01-01 fue lunes
    const label = fmtDay.format(new Date(2024, 0, 1 + d)).replace(".", "");
    daysOfWeek.push(label.charAt(0).toUpperCase() + label.slice(1, 2));
  }

  // Crear encabezados de días
  daysOfWeek.forEach((day) => {
    const dayEl = document.createElement("div");
    dayEl.className = "text-neutral-400 text-xs font-bold py-2";
    dayEl.innerText = day;
    container.appendChild(dayEl);
  });

  const year = date.getFullYear();
  const month = date.getMonth();

  // El primer día del mes (0 es domingo en JS, ajustamos a lunes = 0)
  let firstDayIndex = new Date(year, month, 1).getDay() - 1;
  if (firstDayIndex === -1) firstDayIndex = 6; // Ajuste para Domingo

  const daysInMonth = new Date(year, month + 1, 0).getDate();

  // Espacios vacíos antes del primer día
  for (let x = 0; x < firstDayIndex; x++) {
    const emptyDiv = document.createElement("div");
    container.appendChild(emptyDiv);
  }

  // Días del mes
  for (let i = 1; i <= daysInMonth; i++) {
    const dayEl = document.createElement("div");
    dayEl.className = "py-2 text-sm relative";

    // Simulación de disponibilidad (Aquí podrías conectar con una API)
    // Ejemplo: días pares disponibles, impares no disponibles
    const isAvailable = i % 2 === 0;

    const statusClass = isAvailable
      ? "text-white hover:bg-gold-400/20 cursor-pointer rounded-full"
      : "text-neutral-400 line-through";

    const dotClass = isAvailable ? "bg-gold-400" : "bg-neutral-700";

    dayEl.innerHTML = `
            <div class="flex flex-col items-center gap-1 ${statusClass}">
                <span>${i}</span>
                <div class="size-1 rounded-full ${dotClass}"></div>
            </div>
        `;
    container.appendChild(dayEl);
  }
}

function prevMonth() {
  currentDate.setMonth(currentDate.getMonth() - 1);
  renderCalendars();
}

function nextMonth() {
  currentDate.setMonth(currentDate.getMonth() + 1);
  renderCalendars();
}

// Botones del calendario (index.php llama a changeMonth(-1) / changeMonth(1))
function changeMonth(step) {
  currentDate = new Date(currentDate.getFullYear(), currentDate.getMonth() + step, 1);
  renderCalendars();
}
window.changeMonth = changeMonth;

// Inicializar al cargar la página y volver a pintar al cambiar de idioma
document.addEventListener("DOMContentLoaded", () => {
  if (!document.getElementById("grid-month1")) return;
  renderCalendars();
  if (window.I18N) window.I18N.onChange(renderCalendars);
});

//-----------------------

// año actual en el footer

const yearElement = document.getElementById("current-year");
if (yearElement) {
  const currentYear = new Date().getFullYear();
  yearElement.textContent = currentYear;
  yearElement.setAttribute("datetime", currentYear);
}
//-----------------------