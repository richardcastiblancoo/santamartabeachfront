// Escapa texto antes de insertarlo como HTML (evita que un mensaje inyecte código)
function escHtml(v) {
  return String(v == null ? "" : v).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", "\"": "&quot;", "'": "&#39;" })[c]);
}

let currentPqrId = null;
let currentPqr = null;
const estadosActualizados = {};

let lastNotificationCount = 0;
let currentNotifications = [];

function requestNotificationPermission() {
  if ("Notification" in window && Notification.permission !== "granted") {
    Notification.requestPermission();
  }
}

function checkNotifications() {
  fetch("check_notifications.php")
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        const badge = document.getElementById("notification-badge");
        const list = document.getElementById("notification-list");

        // Actualizar badge
        if (!badge) {
          // la campana está desactivada en la página
        } else if (data.count > 0) {
          badge.classList.remove("hidden");
          badge.textContent = "";
        } else {
          badge.classList.add("hidden");
        }

        // Alerta y Notificación del sistema
        if (data.count > lastNotificationCount) {
          // Reproducir sonido si es posible
          try {
            const audio = new Audio("../../assets/sounds/notification.mp3");
            audio.play().catch((e) => console.log("Audio autoplay blocked"));
          } catch (e) {}

          // Mostrar notificación del navegador
          if (
            "Notification" in window &&
            Notification.permission === "granted"
          ) {
            const newPqr = data.notifications[0];
            if (newPqr) {
              let imagenUsuario =
                "/php/avatar.php?name=" +
                encodeURIComponent(newPqr.nombre + " " + newPqr.apellido) +
                "&background=random";
              if (newPqr.imagen) {
                imagenUsuario = newPqr.imagen.startsWith("assets/")
                  ? "../../" + newPqr.imagen
                  : "../../assets/img/usuarios/" + newPqr.imagen;
              }

              // Para notificaciones nativas, la imagen debe ser una URL absoluta o relativa válida accesible
              // Nota: Las notificaciones del sistema a veces no muestran imágenes grandes dependiendo del OS
              new Notification("Nueva PQR Recibida", {
                body: `${newPqr.nombre} ${newPqr.apellido}: ${newPqr.asunto}`,
                icon: imagenUsuario, // Intentar mostrar la foto del usuario en la notificación
                image: imagenUsuario, // Algunos navegadores soportan esto para imagen grande
              });
            }
          }
        }
        lastNotificationCount = data.count;

        // Guardar notificaciones actuales
        currentNotifications = data.notifications;

        // Actualizar lista
        if (data.notifications.length > 0) {
          let html = "";
          data.notifications.forEach((notif, index) => {
            let imagenUsuario =
              "/php/avatar.php?name=" +
              encodeURIComponent(notif.nombre + " " + notif.apellido) +
              "&background=random";
            if (notif.imagen) {
              imagenUsuario = notif.imagen.startsWith("assets/")
                ? "../../" + notif.imagen
                : "../../assets/img/usuarios/" + notif.imagen;
            }
            const time = new Date(notif.fecha_creacion).toLocaleTimeString(
              "es-ES",
              { hour: "2-digit", minute: "2-digit" },
            );

            html += `
                                    <div class="p-3 border-b border-[#2d2920] hover:bg-[#2d2920]/50 cursor-pointer transition-colors" data-action="abrirNotificacion" data-args="[${index}]">
                                        <div class="flex gap-3">
                                            <div class="w-10 h-10 rounded-full bg-cover bg-center shrink-0" style="background-image: url('${escHtml(imagenUsuario).replace(/[()']/g, "")}');"></div>
                                            <div class="flex-1 overflow-hidden">
                                                <div class="flex justify-between items-start">
                                                    <p class="text-sm font-bold text-white truncate">${escHtml(notif.nombre)} ${escHtml(notif.apellido)}</p>
                                                    <span class="text-[10px] text-text-secondary">${time}</span>
                                                </div>
                                                <p class="text-xs text-primary font-medium mb-0.5">Nueva PQR #${parseInt(notif.id, 10)}</p>
                                                <p class="text-xs text-text-secondary truncate">${escHtml(notif.asunto)}</p>
                                            </div>
                                        </div>
                                    </div>
                                `;
          });
          list.innerHTML = html;
        } else {
          list.innerHTML =
            '<div class="p-4 text-center text-xs text-text-secondary">No tienes nuevas notificaciones</div>';
        }
      }
    })
    .catch((err) => console.error("Error checking notifications:", err));
}

function abrirNotificacion(index) {
  const notif = currentNotifications[index];
  if (notif) {
    verDetallePQR(notif);
    toggleNotifications();
  }
}

function toggleNotifications() {
  const dropdown = document.getElementById("notification-dropdown");
  dropdown.classList.toggle("hidden");
}

function markAllRead() {
  document.getElementById("notification-badge").classList.add("hidden");
}

// Solicitar permiso al cargar
document.addEventListener("DOMContentLoaded", requestNotificationPermission);

// Iniciar polling
setInterval(checkNotifications, 10000);
checkNotifications();

function filterPQR(status, btn) {
  // Actualizar estado activo de los botones
  document.querySelectorAll(".filter-tab").forEach((tab) => {
    tab.classList.remove("bg-primary", "text-white");
    tab.classList.add(
      "bg-[#1b1a17]",
      "text-text-secondary",
      "hover:bg-[#1b1a17]",
      "dark:bg-[#1b1a17]",
      "dark:hover:bg-[#2d2920]",
    );
  });

  // Si btn no está definido (carga inicial o llamada externa), buscar el botón correspondiente
  if (!btn) {
    // Lógica opcional si se necesitara persistir el filtro
    return;
  }

  btn.classList.remove(
    "bg-[#1b1a17]",
    "text-text-secondary",
    "hover:bg-[#1b1a17]",
    "dark:bg-[#1b1a17]",
    "dark:hover:bg-[#2d2920]",
  );
  btn.classList.add("bg-primary", "text-white");

  // Filtrar items
  const items = document.querySelectorAll(".pqr-item");
  let visibleCount = 0;
  items.forEach((item) => {
    if (status === "all" || item.dataset.status === status) {
      item.classList.remove("hidden");
      visibleCount++;
    } else {
      item.classList.add("hidden");
    }
  });
}

// Función cambiarEstadoHeader eliminada

function verDetallePQR(pqr) {
  // Si ya se respondió en esta visita, usar el estado nuevo
  if (estadosActualizados[pqr.id]) pqr.estado = estadosActualizados[pqr.id];
  currentPqr = pqr;
  currentPqrId = pqr.id;
  const placeholder = document.getElementById("detalle-pqr-placeholder");
  const conversacionContainer = document.getElementById(
    "conversacion-container",
  );
  const mensajeInicialContainer = document.getElementById(
    "mensaje-inicial-container",
  );
  const respuestasList = document.getElementById("respuestas-list");
  const respuestaContainer = document.getElementById("respuesta-pqr-container");

  // Ocultar placeholder y mostrar conversación
  placeholder.style.display = "none";
  conversacionContainer.style.display = "block";
  respuestaContainer.classList.remove("hidden");

  // Asignar ID al formulario de respuesta
  document.getElementById("respuesta-pqr-id").value = pqr.id;

  // Establecer estado actual en el select
  const selectEstado = document.getElementById("respuesta-estado");
  for (let i = 0; i < selectEstado.options.length; i++) {
    if (selectEstado.options[i].value === pqr.estado) {
      selectEstado.selectedIndex = i;
      break;
    }
  }

  // Imagen del usuario
  let imagenUsuario =
    "/php/avatar.php?name=" +
    encodeURIComponent(pqr.nombre + " " + pqr.apellido) +
    "&background=random";
  if (pqr.imagen) {
    imagenUsuario = pqr.imagen.startsWith("assets/")
      ? "../../" + pqr.imagen
      : "../../assets/img/usuarios/" + pqr.imagen;
  }

  // Estado y color
  let estadoColor = "text-red-400 dark:text-red-400";
  let estadoBg = "bg-red-500/10 dark:bg-red-900/30";

  if (pqr.estado === "En Progreso") {
    estadoColor = "text-gold-300 dark:text-gold-300";
    estadoBg = "bg-gold-400/10 dark:bg-gold-400/10";
  } else if (pqr.estado === "Resuelto") {
    estadoColor = "text-green-400 dark:text-green-400";
    estadoBg = "bg-green-500/10 dark:bg-green-900/30";
  }

  const fecha = new Date(pqr.fecha_creacion);
  const fechaFormateada =
    fecha.toLocaleDateString("es-ES", {
      day: "numeric",
      month: "long",
      year: "numeric",
    }) +
    " a las " +
    fecha.toLocaleTimeString("es-ES", { hour: "2-digit", minute: "2-digit" });

  // Renderizar mensaje inicial
  mensajeInicialContainer.innerHTML = `
                <div class="bg-[#1b1a17] p-4 rounded-lg flex items-center gap-4 border border-[#2d2920] mb-6">
                    <div class="w-12 h-12 rounded-full bg-cover bg-center shrink-0 border-2 border-[#2d2920] shadow-sm" style="background-image: url('${escHtml(imagenUsuario).replace(/[()']/g, "")}');"></div>
                    <div class="flex-1">
                        <h4 class="font-bold text-white">${escHtml(pqr.nombre)} ${escHtml(pqr.apellido)}</h4>
                        <p class="text-sm text-text-secondary">${escHtml(pqr.email)}</p>
                    </div>
                    <div class="flex flex-col items-end gap-1">
                        <div class="${estadoBg} ${estadoColor} text-xs px-2 py-0.5 rounded-full font-bold uppercase tracking-wider">${escHtml(pqr.estado)}</div>
                        <span class="text-xs text-text-secondary">ID: #${parseInt(pqr.id, 10)}</span>
                        <span class="text-[10px] font-medium bg-[#2d2920] text-neutral-300 px-1.5 py-0.5 rounded border border-[#2d2920] uppercase tracking-wider mt-1">${escHtml(pqr.tipo || "Petición")}</span>
                    </div>
                </div>
                
                <div class="flex gap-4">
                    <div class="w-10 h-10 rounded-full bg-cover bg-center shrink-0 mt-1" style="background-image: url('${escHtml(imagenUsuario).replace(/[()']/g, "")}');"></div>
                    <div class="flex-1 space-y-2">
                        <div class="flex items-baseline justify-between">
                            <span class="font-bold text-white">${escHtml(pqr.nombre)} ${escHtml(pqr.apellido)}</span>
                            <span class="text-xs text-text-secondary">${fechaFormateada}</span>
                        </div>
                        <div class="bg-gold-400/10 p-4 rounded-r-xl rounded-bl-xl text-neutral-300 text-sm leading-relaxed border border-gold-400/30">
                            <p class="mb-2 font-bold text-primary">Asunto: ${escHtml(pqr.asunto)}</p>
                            <p>${escHtml(pqr.mensaje)}</p>
                        </div>
                    </div>
                </div>
            `;

  // Cargar respuestas
  respuestasList.innerHTML =
    '<div class="flex justify-center p-4"><div class="animate-spin rounded-full h-6 w-6 border-b-2 border-primary"></div></div>';

  fetch(`obtener_respuestas_pqr.php?pqr_id=${pqr.id}`)
    .then((response) => response.json())
    .then((respuestas) => {
      respuestasList.innerHTML = "";

      if (respuestas.length === 0) {
        respuestasList.innerHTML =
          '<p class="text-center text-xs text-text-secondary py-4 italic">No hay respuestas aún. Sé el primero en responder.</p>';
        return;
      }

      respuestas.forEach((resp) => {
        const fechaResp = new Date(resp.fecha_respuesta);
        const fechaRespFormateada =
          fechaResp.toLocaleDateString("es-ES", {
            day: "numeric",
            month: "long",
            year: "numeric",
          }) +
          " a las " +
          fechaResp.toLocaleTimeString("es-ES", {
            hour: "2-digit",
            minute: "2-digit",
          });

        // Determinar si es respuesta de admin (siempre lo es por ahora en respuestas_pqr, pero preparamos por si acaso)
        // Como respuestas_pqr tiene admin_id, asumimos que es el admin actual o cualquier admin
        const esAdmin = true;

        let archivoHtml = "";
        if (resp.archivo) {
          const nombreArchivo = resp.archivo.split("/").pop();
          const extension = nombreArchivo.split(".").pop().toLowerCase();
          const esImagen = ["jpg", "jpeg", "png", "gif"].includes(extension);

          if (esImagen) {
            archivoHtml = `
                                    <div class="mt-3">
                                        <a href="/${encodeURI(String(resp.archivo || "").replace(/^\/+/, "").replace(/\.\.\//g, ""))}" target="_blank" class="block max-w-xs rounded-lg overflow-hidden border border-[#2d2920] hover:opacity-90 transition-opacity">
                                            <img src="/${encodeURI(String(resp.archivo || "").replace(/^\/+/, "").replace(/\.\.\//g, ""))}" alt="Adjunto" class="w-full h-auto object-cover">
                                        </a>
                                    </div>
                                `;
          } else {
            archivoHtml = `
                                    <div class="mt-3">
                                        <a href="/${encodeURI(String(resp.archivo || "").replace(/^\/+/, "").replace(/\.\.\//g, ""))}" target="_blank" class="inline-flex items-center gap-2 px-3 py-2 bg-[#1b1a17] rounded-lg border border-[#2d2920] hover:bg-[#2d2920] transition-colors group">
                                            <div class="p-1.5 bg-primary/10 rounded-md group-hover:bg-primary/20 transition-colors">
                                                <span class="material-symbols-outlined text-primary text-sm">description</span>
                                            </div>
                                            <span class="text-sm text-neutral-300 font-medium">${escHtml(nombreArchivo)}</span>
                                            <span class="material-symbols-outlined text-text-secondary text-sm">open_in_new</span>
                                        </a>
                                    </div>
                                `;
          }
        }

        // Admin avatar (usar el del admin que respondió o uno genérico si no se encuentra)
        // Asegurar que usamos la imagen del admin devuelta por el backend
        let adminImg =
          "/php/avatar.php?name=" +
          encodeURIComponent(resp.nombre || "Admin") +
          "&background=13a4ec&color=fff";
        if (resp.imagen && resp.imagen.trim() !== "") {
          adminImg = resp.imagen.startsWith("assets/")
            ? "../../" + resp.imagen
            : "../../assets/img/usuarios/" + resp.imagen;
        }

        const html = `
                             <div class="flex gap-4 flex-row-reverse">
                                 <div class="w-10 h-10 rounded-full bg-cover bg-center shrink-0 mt-1 ring-2 ring-primary/20" style="background-image: url('${escHtml(adminImg).replace(/[()']/g, "")}');" title="${escHtml(resp.nombre)} ${escHtml(resp.apellido)}"></div>
                                 <div class="flex-1 space-y-2 flex flex-col items-end">
                                     <div class="flex items-baseline justify-between w-full flex-row-reverse">
                                         <span class="font-bold text-white">${escHtml(resp.nombre)} ${escHtml(resp.apellido)} <span class="text-xs font-normal text-primary ml-1">(Admin)</span></span>
                                         <span class="text-xs text-text-secondary">${fechaRespFormateada}</span>
                                     </div>
                                     <div class="bg-[#1b1a17] p-4 rounded-l-xl rounded-br-xl text-neutral-300 text-sm leading-relaxed border border-[#2d2920] shadow-sm w-full">
                                         <p class="whitespace-pre-wrap">${escHtml(resp.mensaje)}</p>
                                         ${archivoHtml}
                                     </div>
                                 </div>
                             </div>
                         `;

        respuestasList.insertAdjacentHTML("beforeend", html);
      });

      // Scroll al fondo
      conversacionContainer.scrollTop = conversacionContainer.scrollHeight;
    })
    .catch((err) => {
      console.error("Error cargando respuestas:", err);
      respuestasList.innerHTML =
        '<p class="text-center text-xs text-red-400 py-4">Error al cargar la conversación.</p>';
    });
}

// Driver.js Tour
document.addEventListener("DOMContentLoaded", function () {
  const driver = window.driver.js.driver;

  const driverObj = driver({
    showProgress: true,
    nextBtnText: "Siguiente",
    prevBtnText: "Anterior",
    doneBtnText: "Finalizar",
    steps: [
      {
        element: "header h2",
        popover: {
          title: "Gestión de PQR",
          description:
            "Bienvenido al panel de control de Peticiones, Quejas y Reclamos. Aquí podrás gestionar toda la comunicación con los usuarios.",
        },
      },
      {
        element: "#notification-btn",
        popover: {
          title: "Notificaciones",
          description:
            "Recibe alertas en tiempo real cuando lleguen nuevas solicitudes.",
        },
      },
      {
        element: 'button[onclick="location.reload()"]',
        popover: {
          title: "Actualizar Lista",
          description:
            "Pulsa aquí para refrescar la lista y buscar nuevas solicitudes manualmente.",
        },
      },
      {
        element: ".flex.gap-2.mb-4.overflow-x-auto",
        popover: {
          title: "Filtros de Estado",
          description:
            "Navega rápidamente entre solicitudes Pendientes, En Progreso o Resueltas.",
        },
      },
      {
        element: "select",
        popover: {
          title: "Filtro por Tipo",
          description:
            "Filtra específicamente por Peticiones, Quejas o Reclamos según necesites.",
        },
      },
      {
        element: ".divide-y",
        popover: {
          title: "Bandeja de Entrada",
          description:
            "Aquí encontrarás todas las solicitudes. Haz clic en cualquier tarjeta para ver el detalle completo.",
        },
      },
      {
        element: ".lg\\:w-2\\/5 + div",
        popover: {
          title: "Panel de Respuesta",
          description:
            "En esta área verás el historial de la conversación y podrás responder al usuario, adjuntar archivos y cambiar el estado de la solicitud.",
        },
      },
    ],
  });

  document.getElementById("start-tour-btn").addEventListener("click", () => {
    driverObj.drive();
  });
});

//----------------menu

function toggleSidebar() {
  const sidebar = document.querySelector("aside");
  const overlay = document.getElementById("sidebar-overlay");

  // Si el sidebar tiene la clase 'hidden', lo mostramos
  if (sidebar.classList.contains("hidden")) {
    sidebar.classList.remove("hidden");
    sidebar.classList.add("fixed", "inset-y-0", "left-0", "z-50");

    overlay.classList.remove("hidden");
    setTimeout(() => {
      overlay.classList.remove("opacity-0");
      overlay.classList.add("opacity-100");
    }, 10);
  } else {
    // Si ya está visible, lo ocultamos
    sidebar.classList.add("hidden");
    sidebar.classList.remove("fixed", "inset-y-0", "left-0", "z-50");

    overlay.classList.add("opacity-0");
    overlay.classList.remove("opacity-100");
    setTimeout(() => {
      overlay.classList.add("hidden");
    }, 300);
  }
}

// ---------- Alerta animada al enviar una respuesta ----------
const AVISOS_PQR = {
  resp_ok: ["¡Respuesta enviada!", "El huésped ya puede ver tu respuesta en su panel."],
  resp_vacia: ["Falta la respuesta", "Escribe un mensaje antes de enviarlo."],
  adjunto_tipo: ["Archivo no permitido", "Solo puedes adjuntar archivos PDF, JPG o PNG."],
  adjunto_grande: ["Archivo muy pesado", "El adjunto no puede superar los 5 MB."],
  adjunto_error: ["No se pudo subir el archivo", "Inténtalo de nuevo o envía la respuesta sin adjunto."],
  pqr_no_existe: ["Solicitud no encontrada", "Esta PQR ya no existe. Recarga la página."],
  sesion: ["Tu sesión terminó", "Vuelve a iniciar sesión para responder."],
  error: ["No se pudo enviar", "Ocurrió un error al guardar la respuesta. Inténtalo de nuevo."],
};

function mostrarAvisoPQR(code, opciones) {
  const [titulo, texto] = AVISOS_PQR[code] || AVISOS_PQR.error;
  const exito = code === "resp_ok";
  const dur = 4500;
  document.querySelectorAll(".pa-wrap").forEach((w) => w.remove());

  const wrap = document.createElement("div");
  wrap.className = "pa-wrap";
  wrap.setAttribute("role", exito ? "status" : "alertdialog");
  wrap.setAttribute("aria-modal", "true");
  wrap.setAttribute("aria-labelledby", "pa-title");
  if (!exito) wrap.style.setProperty("--pa", "#dc2626");

  let top;
  if (exito) {
    const sparks = Array.from({ length: 12 }, (_, i) => '<span class="pa-spark" style="--r:' + i * 30 + 'deg"></span>').join("");
    top =
      '<div class="pa-icon" style="position:relative">' + sparks +
      '<span class="pa-trail" style="width:34px;left:6px;top:46px"></span><span class="pa-trail" style="width:24px;left:12px;top:56px;animation-delay:.65s"></span>' +
      '<svg class="pa-plane" width="42" height="42" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 11.2 20.4 3.6c.6-.3 1.2.3.9.9L13.8 21c-.3.6-1.1.5-1.3-.1l-2-6.4-6.4-2c-.6-.2-.7-1-.1-1.3Z" fill="#0b0b0b"/><path d="m10.5 14.5 4.2-4.2" stroke="#d4af37" stroke-width="1.8" stroke-linecap="round"/></svg></div>';
  } else {
    top = '<div class="pa-icon"><svg class="pa-svg" width="36" height="36" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17" stroke="#fff" stroke-width="3" stroke-linecap="round"/></svg></div>';
  }

  wrap.innerHTML =
    '<div class="pa-card">' + top +
    '<h2 class="pa-title" id="pa-title"></h2><span class="pa-line"></span><p class="pa-msg"></p>' +
    '<button type="button" class="pa-btn"></button>' +
    (exito ? '<span class="pa-bar" style="animation-duration:' + dur + 'ms"></span>' : "") +
    "</div>";
  wrap.querySelector(".pa-title").textContent = (opciones && opciones.titulo) || titulo;
  wrap.querySelector(".pa-msg").textContent = (opciones && opciones.texto) || texto;
  const btn = wrap.querySelector(".pa-btn");
  btn.textContent = exito ? "Perfecto" : "Entendido";

  let timer;
  const cerrar = () => {
    clearTimeout(timer);
    document.removeEventListener("keydown", onKey);
    wrap.classList.remove("show");
    setTimeout(() => wrap.remove(), 300);
  };
  const onKey = (e) => { if (e.key === "Escape") cerrar(); };
  btn.addEventListener("click", cerrar);
  wrap.addEventListener("click", (e) => { if (e.target === wrap) cerrar(); });
  document.addEventListener("keydown", onKey);
  document.body.appendChild(wrap);
  requestAnimationFrame(() => wrap.classList.add("show"));
  btn.focus({ preventScroll: true });
  if (exito) timer = setTimeout(cerrar, dur);
}

// Actualiza el punto, el color y el filtro de la fila en la lista sin recargar
function actualizarFilaPQR(id, estado) {
  const fila = document.querySelector('.pqr-item[data-id="' + id + '"]');
  if (!fila) return;
  const colores = {
    Pendiente: ["text-red-400", "bg-red-500"],
    "En Progreso": ["text-gold-300", "bg-gold-400"],
    Resuelto: ["text-green-400", "bg-green-500"],
  };
  const [texto, punto] = colores[estado] || colores.Pendiente;
  fila.dataset.status = estado;
  fila.classList.toggle("opacity-60", estado === "Resuelto");
  const dot = fila.querySelector("span.rounded-full");
  if (dot) dot.className = "w-2 h-2 rounded-full " + punto;
  const etiqueta = dot && dot.nextElementSibling;
  if (etiqueta) etiqueta.className = "text-xs font-bold uppercase " + texto;
  fila.classList.remove("pa-bump");
  void fila.offsetWidth;
  fila.classList.add("pa-bump");
}

document.addEventListener("DOMContentLoaded", function () {
  const form = document.getElementById("form-respuesta");
  if (form) {
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      const textarea = form.querySelector('textarea[name="mensaje"]');
      const btn = document.getElementById("btn-enviar-respuesta");
      if (!textarea.value.trim()) {
        mostrarAvisoPQR("resp_vacia");
        textarea.focus();
        return;
      }
      const adjunto = form.querySelector('input[name="adjunto"]').files[0];
      if (adjunto) {
        if (!/\.(pdf|jpe?g|png)$/i.test(adjunto.name)) return mostrarAvisoPQR("adjunto_tipo");
        if (adjunto.size > 5 * 1024 * 1024) return mostrarAvisoPQR("adjunto_grande");
      }

      const htmlBtn = btn.innerHTML;
      btn.disabled = true;
      btn.classList.add("pa-sending");
      btn.innerHTML = '<span class="material-symbols-outlined text-sm">send</span> Enviando…';

      fetch(form.action, {
        method: "POST",
        body: new FormData(form),
        headers: { "X-Requested-With": "fetch" },
      })
        .then((r) => r.json())
        .then((data) => {
          if (!data.ok) return mostrarAvisoPQR(data.codigo);
          estadosActualizados[data.pqr_id] = data.estado;
          actualizarFilaPQR(data.pqr_id, data.estado);
          form.reset();
          document.getElementById("file-name").textContent = "";
          const nombre = currentPqr ? (currentPqr.nombre + " " + (currentPqr.apellido || "")).trim() : "el huésped";
          mostrarAvisoPQR("resp_ok", {
            texto: "Tu respuesta a la PQR #" + data.pqr_id + " llegó a " + nombre + ". Estado: " + data.estado + ".",
          });
          if (currentPqr && String(currentPqr.id) === String(data.pqr_id)) verDetallePQR(currentPqr);
        })
        .catch(() => mostrarAvisoPQR("error"))
        .finally(() => {
          btn.disabled = false;
          btn.classList.remove("pa-sending");
          btn.innerHTML = htmlBtn;
        });
    });
  }

  // Aviso que llega por la URL (envío sin JavaScript)
  const params = new URLSearchParams(location.search);
  const aviso = params.get("aviso");
  if (aviso) {
    params.delete("aviso");
    history.replaceState(null, "", location.pathname + (params.toString() ? "?" + params : "") + location.hash);
    setTimeout(() => mostrarAvisoPQR(aviso), 200);
  }
});
