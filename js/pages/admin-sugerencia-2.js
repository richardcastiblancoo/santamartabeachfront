// Extraído de php/dashboard-admin/sugerencia.php (antes era un <script> dentro del HTML; la CSP ya no permite JavaScript en línea).
document.addEventListener("DOMContentLoaded", () => {

    /* =========================================
       1. LÓGICA DEL MODAL
       ========================================= */
    const modal = document.getElementById("suggestionModal");
    const modalBackdrop = document.getElementById("modalBackdrop");
    const modalContent = document.getElementById("modalContent");

    window.openModal = function(name, date, message, img) {
        document.getElementById("modalName").textContent = name;
        document.getElementById("modalDate").textContent = 'Enviado: ' + date;
        document.getElementById("modalText").textContent = message;
        document.getElementById("modalImg").src = img;

        modal.classList.remove("hidden");

        setTimeout(() => {
            if (modalBackdrop) modalBackdrop.classList.remove("opacity-0");
            if (modalContent) {
                modalContent.classList.remove("opacity-0", "translate-y-4", "scale-95");
                modalContent.classList.add("translate-y-0", "scale-100");
            }
        }, 10);
    };

    window.closeModal = function() {
        if (modalBackdrop) modalBackdrop.classList.add("opacity-0");
        if (modalContent) {
            modalContent.classList.remove("translate-y-0", "scale-100");
            modalContent.classList.add("opacity-0", "translate-y-4", "scale-95");
        }
        setTimeout(() => {
            modal.classList.add("hidden");
        }, 300);
    };

    if (modalBackdrop) {
        modalBackdrop.addEventListener("click", window.closeModal);
    }

    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape" && !modal.classList.contains("hidden")) {
            window.closeModal();
        }
    });

    /* =========================================
       2. MENÚ SIDEBAR (Móvil)
       ========================================= */
    window.toggleSidebar = function() {
        const sidebar = document.getElementById("sidebar");
        const overlay = document.getElementById("sidebar-overlay");

        sidebar.classList.toggle("-translate-x-full");
        overlay.classList.toggle("hidden");

        if (!overlay.classList.contains("hidden")) {
            setTimeout(() => overlay.classList.remove("opacity-0"), 10);
        } else {
            overlay.classList.add("opacity-0");
        }
    };

    /* =========================================
       3. FILTROS Y BUSCADOR
       ========================================= */
    const btnAll = document.getElementById("filter-all");
    const btnNew = document.getElementById("filter-new");

    if (btnAll && btnNew) {
        btnAll.addEventListener("click", () => {
            updateFilterStyles(btnAll, btnNew);
            filterTableByDate("todas");
        });

        btnNew.addEventListener("click", () => {
            updateFilterStyles(btnNew, btnAll);
            filterTableByDate("nuevas");
        });
    }

    function updateFilterStyles(active, inactive) {
        active.className = "flex-1 md:flex-none px-4 py-2 bg-primary text-black rounded-lg text-sm font-bold transition-colors";
        inactive.className = "flex-1 md:flex-none px-4 py-2 text-neutral-400 hover:text-white text-sm font-semibold transition-colors";
    }

    const searchInput = document.getElementById("realTimeSearch");
    if (searchInput) {
        searchInput.addEventListener("keyup", () => {
            const term = searchInput.value.toLowerCase();
            const rows = document.querySelectorAll(".suggestion-row");

            rows.forEach(row => {
                const name = row.querySelector(".user-name").textContent.toLowerCase();
                const msg = row.querySelector(".sug-text").textContent.toLowerCase();

                if (name.includes(term) || msg.includes(term)) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            });
        });
    }

    function filterTableByDate(type) {
        const rows = document.querySelectorAll(".suggestion-row");
        const today = new Date();

        rows.forEach(row => {
            if (type === "todas") {
                row.style.display = "";
                return;
            }
            const dateText = row.querySelector(".date-col").textContent.trim();
            const [day, month, year] = dateText.split("/");
            const rowDate = new Date(year, month - 1, day);

            const diffTime = Math.abs(today - rowDate);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

            if (diffDays <= 7) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        });
    }

    /* =========================================
       4. GUÍA INTERACTIVA (DRIVER.JS)
       ========================================= */
    const driver = window.driver.js.driver;

    const driverObj = driver({
        showProgress: true,
        nextBtnText: "Siguiente",
        prevBtnText: "Anterior",
        doneBtnText: "Finalizar",
        steps: [{
                element: "#sidebar",
                popover: {
                    title: "Menú Lateral",
                    description: "Navega entre las secciones del sistema."
                }
            },
            {
                element: "#table-container",
                popover: {
                    title: "Lista de Sugerencias",
                    description: "Aquí ves todos los comentarios de los usuarios."
                }
            },
            {
                element: "#filter-container",
                popover: {
                    title: "Filtros",
                    description: "Alterna entre ver todas o solo las recientes."
                }
            },
            {
                element: "#realTimeSearch",
                popover: {
                    title: "Buscador",
                    description: "Busca rápidamente por nombre o mensaje."
                }
            },
            {
                element: ".action-btn",
                popover: {
                    title: "Ver Detalle",
                    description: "Click para leer el mensaje completo."
                }
            }
        ]
    });

    const btnGuide = document.getElementById("btn-guide");
    if (btnGuide) {
        btnGuide.addEventListener("click", () => driverObj.drive());
    }
});

