<?php
session_start();

// Comprimir la respuesta (el servidor local no tiene mod_deflate)
if (!ini_get('zlib.output_compression') && extension_loaded('zlib')) {
    ob_start('ob_gzhandler');
}
if (!isset($_SESSION['usuario']) || $_SESSION['rol'] != 'Admin') {
    echo '<script>alert("Acceso denegado. Por favor, inicia sesión como administrador."); window.location = "../../auth/login.php";</script>';
    die();
}

include '../../auth/conexion_be.php';

// --- LÓGICA DE PAGINACIÓN ---
$sugerencias_por_pagina = 20;
$pagina_actual = isset($_GET['p']) ? (int)$_GET['p'] : 1;
if ($pagina_actual < 1) $pagina_actual = 1;
$offset = ($pagina_actual - 1) * $sugerencias_por_pagina;

// Contar total de sugerencias para calcular páginas
$total_sugerencias_query = $conn->query("SELECT COUNT(*) as total FROM sugerencias");
$total_sugerencias = $total_sugerencias_query->fetch_assoc()['total'];
$total_paginas = ceil($total_sugerencias / $sugerencias_por_pagina);

// Consultas de contadores (Información valiosa conservada)
$total_reservas = $conn->query("SELECT COUNT(*) as count FROM reservas")->fetch_assoc()['count'];
$total_pqr = $conn->query("SELECT COUNT(*) as count FROM pqr")->fetch_assoc()['count'];
$pqr_pendientes = $conn->query("SELECT COUNT(*) as count FROM pqr WHERE estado = 'Pendiente'")->fetch_assoc()['count'];
$total_usuarios = $conn->query("SELECT COUNT(*) as count FROM usuarios WHERE rol != 'Admin'")->fetch_assoc()['count'];

// Obtener sugerencias con LIMIT para paginación
$sugerencias_query = "SELECT s.*, u.nombre, u.apellido, u.imagen as usuario_imagen 
                      FROM sugerencias s 
                      JOIN usuarios u ON s.usuario_id = u.id 
                      ORDER BY s.fecha_creacion DESC 
                      LIMIT $offset, $sugerencias_por_pagina";
$sugerencias_res = $conn->query($sugerencias_query);
?>
<!DOCTYPE html>
<html class="dark" lang="es-CO">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Santamartabeachfront - Sugerencias</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0b0b0b">
    <?php include __DIR__ . '/_admin_head.php'; ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.css" />
    <script src="https://cdn.jsdelivr.net/npm/driver.js@1.0.1/dist/driver.js.iife.js"></script>
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; } .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; } body { scrollbar-gutter: stable; }
    </style>
</head>

<body class="bg-[#0b0b0b] text-neutral-100 antialiased overflow-hidden">
    <div class="flex h-screen overflow-hidden">

        <?php $adminActivo = 'sugerencia'; include __DIR__ . '/_admin_sidebar.php'; ?>

        <main class="flex-1 flex flex-col bg-background-dark overflow-hidden">

            <header class="h-16 bg-card-dark border-b border-[#2d2920] flex items-center justify-between px-4 md:px-8 shrink-0">
                <div class="flex items-center gap-4">
                    <button onclick="adminMenu(true)" data-admin-menu aria-label="Abrir menú" class="md:hidden text-white p-2 hover:bg-[#1b1a17] rounded-lg">
                        <span class="material-symbols-outlined">menu</span>
                    </button>
                    <h1 class="text-lg font-bold text-white hidden sm:block">Sugerencias de huéspedes</h1>
                </div>

                <button id="btn-guide" class="group flex items-center justify-center gap-2 h-10 px-4 rounded-full border border-gold-400/60 text-gold-300 hover:bg-gold-400 hover:text-black transition-colors text-sm font-semibold">
                    <span class="material-symbols-outlined text-[16px]">help</span>
                    Guía del Panel
                </button>
            </header>

            <div class="flex-1 overflow-y-auto p-4 md:p-8">

                <div id="table-container" class="bg-card-dark rounded-2xl border border-[#2d2920] shadow-2xl overflow-hidden">
                    <div class="p-5 border-b border-[#2d2920] bg-[#1b1a17]/20 flex flex-col md:flex-row gap-4 items-center justify-between">

                        <div id="filter-container" class="flex gap-2 w-full md:w-auto">
                            <button id="filter-all" class="flex-1 md:flex-none px-4 py-2 bg-primary text-black rounded-lg text-sm font-bold transition-colors">Todas</button>
                            <button id="filter-new" class="flex-1 md:flex-none px-4 py-2 text-neutral-400 hover:text-white text-sm font-semibold transition-colors">Nuevas</button>
                        </div>

                        <div class="relative w-full max-w-md">
                            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400">search</span>
                            <input id="realTimeSearch" class="w-full pl-10 pr-4 py-2.5 bg-background-dark border border-[#2d2920] rounded-xl text-sm text-white focus:ring-2 focus:ring-primary outline-none transition-all" placeholder="Buscar por nombre o mensaje..." type="text" />
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table id="sugerenciasTable" class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-[#0f0f0f]/50 text-neutral-400 text-[11px] uppercase tracking-widest font-black">
                                    <th class="px-6 py-4">Huésped</th>
                                    <th class="px-6 py-4">Fecha</th>
                                    <th class="px-6 py-4">Sugerencia</th>
                                    <th class="px-6 py-4 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#2d2920]">
                                <?php if ($sugerencias_res && $sugerencias_res->num_rows > 0): ?>
                                    <?php while ($sug = $sugerencias_res->fetch_assoc()):
                                        $img = !empty($sug['usuario_imagen']) ? '/assets/img/usuarios/' . rawurlencode(basename($sug['usuario_imagen'])) : 'https://ui-avatars.com/api/?background=d4af37&color=0b0b0b&name=' . urlencode($sug['nombre']);
                                        $jsArgs = htmlspecialchars(implode(', ', array_map('json_encode', [$sug['nombre'] . ' ' . $sug['apellido'], (string) $sug['fecha_creacion'], (string) $sug['mensaje'], $img])), ENT_QUOTES, 'UTF-8');
                                    ?>
                                        <tr class="suggestion-row group hover:bg-primary/5 transition-all">
                                            <td class="px-6 py-4">
                                                <div class="flex items-center gap-3">
                                                    <img class="w-9 h-9 rounded-full object-cover border border-[#2d2920]" src="<?php echo htmlspecialchars($img); ?>" alt="" width="36" height="36" loading="lazy">
                                                    <span class="text-sm font-bold text-neutral-300 user-name"><?php echo htmlspecialchars($sug['nombre'] . ' ' . $sug['apellido']); ?></span>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-xs text-neutral-400 date-col"><?php echo date('d/m/Y', strtotime($sug['fecha_creacion'])); ?></td>
                                            <td class="px-6 py-4">
                                                <p class="text-sm text-neutral-400 truncate max-w-xs sug-text"><?php echo htmlspecialchars($sug['mensaje']); ?></p>
                                            </td>
                                            <td class="px-6 py-4 text-right">
                                                <button onclick="openModal(<?php echo $jsArgs; ?>)" aria-label="Ver sugerencia" class="p-2 hover:bg-primary/20 rounded-lg text-primary transition-colors action-btn">
                                                    <span class="material-symbols-outlined">visibility</span>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="px-6 py-10 text-center text-neutral-400">No se encontraron sugerencias.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($total_paginas > 1): ?>
                        <div class="p-5 border-t border-[#2d2920] bg-[#0f0f0f]/20 flex justify-center items-center gap-2">
                            <?php if ($pagina_actual > 1): ?>
                                <a href="?p=<?php echo $pagina_actual - 1; ?>" class="px-3 py-2 bg-[#1b1a17] text-neutral-400 rounded-lg hover:text-white transition-colors">
                                    <span class="material-symbols-outlined text-sm">chevron_left</span>
                                </a>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                                <a href="?p=<?php echo $i; ?>"
                                    class="px-4 py-2 rounded-lg text-sm font-bold transition-all <?php echo ($i == $pagina_actual) ? 'bg-primary text-white scale-110 shadow-lg' : 'bg-[#1b1a17] text-neutral-400 hover:bg-[#2d2920]'; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($pagina_actual < $total_paginas): ?>
                                <a href="?p=<?php echo $pagina_actual + 1; ?>" class="px-3 py-2 bg-[#1b1a17] text-neutral-400 rounded-lg hover:text-white transition-colors">
                                    <span class="material-symbols-outlined text-sm">chevron_right</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <div id="suggestionModal" class="fixed inset-0 z-[100] hidden flex items-center justify-center p-4">
        <div id="modalBackdrop" class="absolute inset-0 bg-black/80 backdrop-blur-sm transition-opacity opacity-0"></div>

        <div id="modalContent" class="relative bg-card-dark border border-[#2d2920] w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden scale-95 opacity-0 translate-y-4 transition-all duration-300">
            <div class="p-6 border-b border-[#2d2920] flex justify-between items-center bg-[#1b1a17]/20">
                <h2 class="font-bold text-white flex items-center gap-2"><span class="material-symbols-outlined text-primary">chat</span> Detalle</h2>
                <button onclick="closeModal()" class="text-neutral-400 hover:text-white"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-4">
                    <img id="modalImg" class="w-14 h-14 rounded-full object-cover border border-[#2d2920]" alt="Perfil">
                    <div>
                        <h3 id="modalName" class="font-bold text-white text-lg"></h3>
                        <p id="modalDate" class="text-xs text-primary font-medium"></p>
                    </div>
                </div>
                <div class="bg-background-dark p-4 rounded-xl border border-[#2d2920]">
                    <p id="modalText" class="text-neutral-300 text-sm leading-relaxed whitespace-pre-line"></p>
                </div>
            </div>
        </div>
    </div>

    <script>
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
    </script>
</body>

</html>