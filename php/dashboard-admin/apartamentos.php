<?php
require_once __DIR__ . '/../../app/bootstrap.php';
App\Core\Auth::requireAdmin();

if (!isset($_SESSION['usuario']) || $_SESSION['rol'] != 'Admin') {
    echo '<script>alert("Acceso denegado."); window.location = "../../auth/login.php";</script>';
    die();
}

// Foto de un apartamento: versión WebP liviana si existe (las originales pesan varios MB)
$imgApt = static function (?string $file): string {
    $file = basename((string) $file);
    $base = pathinfo($file, PATHINFO_FILENAME);
    foreach (["$base-640.webp", "$base.webp"] as $opt) {
        if ($base !== '' && is_file(__DIR__ . '/../../assets/img/apartamentos/opt/' . $opt)) {
            return '/assets/img/apartamentos/opt/' . rawurlencode($opt);
        }
    }
    return '/assets/img/apartamentos/' . rawurlencode($file);
};
?>



<!DOCTYPE html>
<html class="dark" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Santamartabeachfront - Panel de Administrador</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0b0b0b">
    <?php include APP_DIR . '/Views/admin/head.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.14.0/Sortable.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css" />
    <script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
    <style>
        #apartment-modal { display: none; } #apartment-modal:target { display: flex; }
    </style>
</head>

<body class="bg-[#0b0b0b] text-neutral-100 antialiased overflow-hidden">
    <div class="flex h-screen w-full">
        <?php $adminActivo = 'apartamentos'; include APP_DIR . '/Views/admin/sidebar.php'; ?>
        <div class="flex flex-col flex-1 min-w-0 relative">
            <header class="h-16 bg-card-dark border-b border-[#2d2920] flex items-center justify-between px-6 sticky top-0 z-10">
                <div class="flex items-center gap-4">
                    <button onclick="adminMenu(true)" data-admin-menu aria-label="Abrir menú" class="md:hidden text-text-secondary hover:text-primary">
                        <span class="material-symbols-outlined">menu</span>
                    </button>
                    <h2 class="text-lg font-bold text-white hidden sm:block">Apartamentos</h2>
                </div>
                <div class="flex items-center gap-4">
                    <button id="start-tour" class="group flex items-center justify-center gap-2 h-10 px-4 rounded-full border border-gold-400/60 text-gold-300 hover:bg-gold-400 hover:text-black transition-colors text-sm font-semibold">
                        <span class="material-symbols-outlined text-[20px]">help</span>
                        <span>Guía del Panel</span>
                    </button>
                </div>
            </header>
            <main class="flex-1 overflow-y-auto p-4 md:p-8 space-y-8 scroll-smooth">
                <?= flash_alert('admin_error', 'admin_ok') ?>
                <section class="space-y-6" id="apartments-section">
                    <div id="inventory-header" class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                        <div>
                            <h2 class="text-2xl font-bold text-white">Inventario de Propiedades</h2>
                            <p class="text-text-secondary text-sm mt-1">Gestiona los detalles, precios, multimedia y disponibilidad.</p>
                        </div>
                        <div class="flex gap-3">

                            <a class="flex items-center justify-center gap-2 bg-primary hover:bg-primary-hover text-black px-5 py-2.5 rounded-lg font-semibold transition-all shadow-lg shadow-primary/30" href="#apartment-modal" onclick="limpiarFormulario()">
                                <span class="material-symbols-outlined text-xl">add</span>
                                <span>Añadir Nuevo</span>
                            </a>

                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-4">
                        <?php
                        $sql = "SELECT * FROM apartamentos ORDER BY fecha_creacion DESC";
                        $rows = pdo()->query($sql)->fetchAll();
                        $isFirst = true;

                        if (count($rows) > 0) {
                            foreach ($rows as $row) {
                                // Como antes con mysqli->query(): todos los valores como texto en el JSON que recibe el JS
                                $row_json = htmlspecialchars(json_encode(array_map(static fn($v) => $v === null ? null : (string) $v, $row)), ENT_QUOTES, 'UTF-8');
                        ?>
                                <div class="apartment-card bg-card-dark rounded-xl border border-[#2d2920] shadow-sm p-4 hover:shadow-md transition-shadow">
                                    <div class="flex flex-col md:flex-row gap-4">
                                        <div class="w-full md:w-48 h-32 rounded-lg bg-cover bg-center shrink-0 relative" style='background-image: url("<?php echo htmlspecialchars($imgApt($row["imagen_principal"])); ?>");'>
                                            <div class="m-2 absolute bottom-0 left-0 bg-black/50 backdrop-blur-sm text-white text-xs font-bold px-2 py-1 rounded">
                                                $<?php echo number_format($row['precio'], 0, ',', '.'); ?> / noche
                                            </div>
                                        </div>
                                        <div class="flex-1 flex flex-col justify-between">
                                            <div class="flex justify-between items-start">
                                                <div>
                                                    <div class="flex items-center gap-2 mb-1">
                                                        <h3 class="text-lg font-bold text-white"><?php echo htmlspecialchars($row['titulo']); ?></h3>
                                                        <span class="bg-green-900/30 text-green-400 text-xs px-2 py-0.5 rounded-full font-bold border border-green-900">Publicado</span>
                                                    </div>
                                                    <div class="flex items-center gap-1 text-text-secondary text-sm mb-2">
                                                        <span class="material-symbols-outlined text-sm">location_on</span>
                                                        <?= e($row['ubicacion']) ?>
                                                    </div>
                                                    <div class="flex items-center gap-4 text-sm text-text-secondary">
                                                        <span class="flex items-center gap-1 bg-[#1b1a17] px-2 py-1 rounded"><span class="material-symbols-outlined text-sm">bed</span> <?= (int) $row['habitaciones'] ?> Hab</span>
                                                        <span class="flex items-center gap-1 bg-[#1b1a17] px-2 py-1 rounded"><span class="material-symbols-outlined text-sm">shower</span> <?= (int) $row['banos'] ?> Baños</span>
                                                        <span class="flex items-center gap-1 bg-[#1b1a17] px-2 py-1 rounded"><span class="material-symbols-outlined text-sm">group</span> <?= e($row['capacidad']) ?> Pax</span>
                                                    </div>
                                                </div>
                                                <div <?php echo $isFirst ? 'id="apartment-actions"' : ''; ?> class="flex items-center gap-2">
                                                    <a class="p-2 text-text-secondary hover:text-primary hover:bg-primary/10 rounded-lg transition-colors cursor-pointer" onclick='verApartamento(<?php echo $row_json; ?>)' title="Vista Previa">
                                                        <span class="material-symbols-outlined">visibility</span>
                                                    </a>
                                                    <a class="p-2 text-text-secondary hover:text-primary hover:bg-primary/10 rounded-lg transition-colors cursor-pointer" onclick='editarApartamento(<?php echo $row_json; ?>)' href="#apartment-modal" title="Editar">
                                                        <span class="material-symbols-outlined">edit</span>
                                                    </a>
                                                    <a class="p-2 text-text-secondary hover:text-red-400 hover:bg-red-900/20 rounded-lg transition-colors cursor-pointer" onclick="eliminarApartamento(<?= (int) $row['id'] ?>)" title="Eliminar">
                                                        <span class="material-symbols-outlined">delete</span>
                                                    </a>
                                                </div>
                                            </div>
                                            <div class="mt-4 pt-4 border-t border-[#2d2920] flex justify-between items-center">
                                                <div class="text-xs text-text-secondary">
                                                    Publicado: <span class="font-medium text-white"><?php echo date('d/m/Y', strtotime($row['fecha_creacion'])); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                        <?php
                                $isFirst = false;
                            }
                        } else {
                            echo '<p class="text-center text-text-secondary">No hay apartamentos registrados aún.</p>';
                        }
                        ?>
                    </div>
                </section>
            </main>

            <div class="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm justify-end transition-opacity" id="apartment-modal">
                <div class="w-full max-w-2xl h-full bg-card-dark shadow-2xl overflow-y-auto border-l border-[#2d2920] flex flex-col">
                    <form action="guardar_apartamento_be.php" method="POST" enctype="multipart/form-data" class="flex flex-col h-full" id="form-apartamento">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" id="apartamento_id">
                        <div class="px-6 py-4 border-b border-[#2d2920] flex justify-between items-center bg-card-dark sticky top-0 z-10">
                            <div>
                                <h3 class="text-xl font-bold text-white" id="modal-title">Gestionar Apartamento</h3>
                                <p class="text-xs text-text-secondary">Configura detalles y archivos multimedia.</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <a class="p-2 hover:bg-[#1b1a17] rounded-full transition-colors text-text-secondary" href="#">
                                    <span class="material-symbols-outlined">close</span>
                                </a>
                            </div>
                        </div>
                        <div class="p-6 space-y-8 flex-1">
                            <section class="space-y-4">
                                <h4 class="text-sm font-bold text-white uppercase tracking-wider">Imagen Principal</h4>
                                <div class="border-2 border-dashed border-[#2d2920] rounded-xl p-6 flex flex-col items-center justify-center text-center cursor-pointer hover:bg-[#1b1a17] transition-colors group">
                                    <input type="file" name="imagen" id="imagen_input" required class="block w-full text-sm text-neutral-400 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20" />
                                </div>
                            </section>

                            <section class="space-y-4">
                                <h4 class="text-sm font-bold text-white uppercase tracking-wider">Galería de Imágenes (Opcional)</h4>
                                <div class="border-2 border-dashed border-[#2d2920] rounded-xl p-6 flex flex-col items-center justify-center text-center cursor-pointer hover:bg-[#1b1a17] transition-colors group">
                                    <input type="file" name="imagenes_galeria[]" multiple accept="image/*" class="block w-full text-sm text-neutral-400 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20" />
                                    <p class="mt-2 text-xs text-text-secondary">Selecciona varias imágenes para agregar a la galería.</p>
                                </div>
                                <div id="galeria-imagenes-existentes" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4 mt-4">
                                    <!-- Las imágenes existentes se cargarán aquí -->
                                </div>
                            </section>

                            <section class="space-y-4">
                                <h4 class="text-sm font-bold text-white uppercase tracking-wider">Videos (Opcional)</h4>
                                <div class="border-2 border-dashed border-[#2d2920] rounded-xl p-6 flex flex-col items-center justify-center text-center cursor-pointer hover:bg-[#1b1a17] transition-colors group">
                                    <input type="file" name="videos_galeria[]" multiple accept="video/*" class="block w-full text-sm text-neutral-400 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20" />
                                    <p class="mt-2 text-xs text-text-secondary">Selecciona videos para cargar (mp4, webm, ogg).</p>
                                </div>
                                <div id="galeria-videos-existentes" class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                                    <!-- Los videos existentes se cargarán aquí -->
                                </div>
                            </section>

                            <section class="space-y-4">
                                <h4 class="text-sm font-bold text-white uppercase tracking-wider">Documentos (Opcional)</h4>
                                <div class="border-2 border-dashed border-[#2d2920] rounded-xl p-6 flex flex-col items-center justify-center text-center cursor-pointer hover:bg-[#1b1a17] transition-colors group">
                                    <input type="file" name="pdf" accept=".pdf" class="block w-full text-sm text-neutral-400 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20" />
                                    <p class="mt-2 text-xs text-text-secondary">Selecciona un archivo PDF.</p>
                                </div>
                                <div id="pdf-existente" class="mt-2 text-sm text-white">
                                    <!-- El PDF existente se mostrará aquí -->
                                </div>
                            </section>

                            <section class="space-y-4">
                                <h4 class="text-sm font-bold text-white uppercase tracking-wider">Detalles Generales</h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="space-y-2">
                                        <label class="text-xs font-semibold text-text-secondary">Nombre de la Propiedad</label>
                                        <input class="w-full bg-[#1b1a17] border-none rounded-lg h-10 px-3 text-sm focus:ring-2 focus:ring-primary/50 text-white" placeholder="Ej: Suite Panorámica" type="text" name="titulo" required />
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-xs font-semibold text-text-secondary">Precio por Noche</label>
                                        <input class="w-full bg-[#1b1a17] border-none rounded-lg h-10 px-3 text-sm focus:ring-2 focus:ring-primary/50 text-white" placeholder="Ej: 450000" type="number" name="precio" required />
                                    </div>

                                    <div class="space-y-2 md:col-span-2">
                                        <label class="text-xs font-semibold text-text-secondary">Ubicación</label>
                                        <div class="relative">
                                            <span class="material-symbols-outlined absolute left-3 top-2.5 text-text-secondary text-sm">location_on</span>
                                            <input class="w-full bg-[#1b1a17] border-none rounded-lg h-10 pl-9 pr-3 text-sm focus:ring-2 focus:ring-primary/50 text-white" placeholder="Ej: Edificio Rodadero Real, Piso 12" type="text" name="ubicacion" required />
                                        </div>
                                    </div>

                                    <div class="space-y-2 md:col-span-2">
                                        <label class="text-xs font-semibold text-text-secondary">Descripción</label>
                                        <textarea class="w-full bg-[#1b1a17] border-none rounded-lg p-3 text-sm focus:ring-2 focus:ring-primary/50 text-white h-24 resize-none" placeholder="Describe las características principales..." name="descripcion" required></textarea>
                                    </div>

                                    <div class="space-y-2 md:col-span-2">
                                        <label class="text-xs font-semibold text-text-secondary">Servicios y Amenidades</label>
                                        <div class="grid grid-cols-2 md:grid-cols-3 gap-3 bg-[#1b1a17] p-4 rounded-lg h-64 overflow-y-auto">
                                            <?php
                                            $lista_servicios = [
                                                "Acomodación y dormitorios" => "bed",
                                                "Entretenimiento" => "theater_comedy",
                                                "Aire acondicionado" => "ac_unit",
                                                "Vistas panorámicas" => "panorama",
                                                "Agua caliente" => "water_drop",
                                                "Amenities" => "soap",
                                                "Lavadora y Secadora" => "local_laundry_service",
                                                "Atención 24/7" => "support_agent",
                                                "Seguridad 24/7" => "local_police",
                                                "Coworking" => "work",
                                                "Wifi" => "wifi",
                                                "Televisión" => "tv",
                                                "Gimnasio" => "fitness_center",
                                                "Piscinas" => "pool",
                                                "Vista a la bahía" => "water",
                                                "Vista a la playa" => "beach_access",
                                                "Vista a las montañas" => "landscape",
                                                "Vista al mar" => "sailing",
                                                "Beneficios para huéspedes" => "loyalty",
                                                "Admitimos mascotas" => "pets",
                                                "Estadías largas" => "calendar_month",
                                                "Limpieza (cargo adicional)" => "cleaning_services",
                                                "Estacionamiento gratuito" => "local_parking",
                                                "Cafe · Bar Piso 1" => "coffee",
                                                "Cafetería Piso 18" => "coffee_maker",
                                                "Servicio de restaurantes" => "restaurant",
                                                "Check in 15:00 - 18:00 Hr" => "login",
                                                "Check out 11:00 Hr" => "logout",
                                                "Horas de silencio 23:00 - 7:00 Hr" => "volume_off"
                                            ];
                                            foreach ($lista_servicios as $servicio => $icono) {
                                                echo '<label class="flex items-center gap-2 cursor-pointer group">';
                                                echo '<input type="checkbox" name="servicios[]" value="' . $servicio . '" class="rounded text-primary focus:ring-primary/50 bg-[#2d2920] border-[#2d2920]">';
                                                echo '<span class="material-symbols-outlined text-text-secondary group-hover:text-primary text-lg">' . $icono . '</span>';
                                                echo '<span class="text-xs text-neutral-300 group-hover:text-primary transition-colors">' . $servicio . '</span>';
                                                echo '</label>';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <section class="space-y-4">
                                <h4 class="text-sm font-bold text-white uppercase tracking-wider">Características</h4>
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                    <div class="space-y-2">
                                        <label class="text-xs font-semibold text-text-secondary">Habitaciones</label>
                                        <div class="relative">
                                            <span class="material-symbols-outlined absolute left-3 top-2.5 text-text-secondary text-sm">bed</span>
                                            <input class="w-full bg-[#1b1a17] border-none rounded-lg h-10 pl-9 pr-3 text-sm focus:ring-2 focus:ring-primary/50 text-white" type="number" name="habitaciones" required />
                                        </div>
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-xs font-semibold text-text-secondary">Baños</label>
                                        <div class="relative">
                                            <span class="material-symbols-outlined absolute left-3 top-2.5 text-text-secondary text-sm">shower</span>
                                            <input class="w-full bg-[#1b1a17] border-none rounded-lg h-10 pl-9 pr-3 text-sm focus:ring-2 focus:ring-primary/50 text-white" type="number" name="banos" required />
                                        </div>
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-xs font-semibold text-text-secondary">Capacidad (Pax)</label>
                                        <div class="relative">
                                            <span class="material-symbols-outlined absolute left-3 top-2.5 text-text-secondary text-sm">group</span>
                                            <input class="w-full bg-[#1b1a17] border-none rounded-lg h-10 pl-9 pr-3 text-sm focus:ring-2 focus:ring-primary/50 text-white" type="text" name="capacidad" required />
                                        </div>
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-xs font-semibold text-text-secondary">Camas</label>
                                        <div class="relative">
                                            <span class="material-symbols-outlined absolute left-3 top-2.5 text-text-secondary text-sm">bed</span>
                                            <input class="w-full bg-[#1b1a17] border-none rounded-lg h-10 pl-9 pr-3 text-sm focus:ring-2 focus:ring-primary/50 text-white" type="number" name="cama" required />
                                        </div>
                                    </div>
                                </div>
                            </section>
                        </div>
                        <div class="p-6 border-t border-[#2d2920] bg-card-dark sticky bottom-0 z-10 flex justify-end gap-3">
                            <a class="px-4 py-2 text-sm font-bold text-text-secondary hover:bg-[#1b1a17] rounded-lg transition-colors" href="#">Cancelar</a>
                            <button type="submit" class="px-6 py-2 text-sm font-bold text-black bg-primary hover:bg-primary-hover rounded-lg shadow-lg shadow-primary/30 transition-all">Guardar Cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Vista Previa -->
    <div class="hidden fixed inset-0 z-50 bg-black/50 backdrop-blur-sm justify-center items-center transition-opacity p-4" id="preview-modal">
        <div class="w-full max-w-4xl bg-card-dark rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="relative h-64 md:h-80 shrink-0">
                <img id="preview-image" src="" alt="Vista previa" class="w-full h-full object-cover">
                <button onclick="cerrarPreview()" class="absolute top-4 right-4 bg-black/50 hover:bg-black/70 text-white rounded-full p-2 transition-colors backdrop-blur-sm">
                    <span class="material-symbols-outlined">close</span>
                </button>
                <div class="absolute bottom-4 left-4 right-4 flex justify-between items-end">
                    <div class="bg-black/50 backdrop-blur-sm p-4 rounded-xl text-white">
                        <h3 class="text-2xl font-bold" id="preview-title"></h3>
                        <div class="flex items-center gap-1 text-neutral-300 text-sm mt-1">
                            <span class="material-symbols-outlined text-sm">location_on</span>
                            <span id="preview-location"></span>
                        </div>
                    </div>
                    <div class="bg-primary text-black px-4 py-2 rounded-xl font-bold text-lg shadow-lg" id="preview-price">
                    </div>
                </div>
            </div>

            <div class="p-6 md:p-8 overflow-y-auto">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-8">
                    <div class="bg-[#1b1a17] p-4 rounded-xl flex flex-col items-center justify-center text-center gap-2">
                        <span class="material-symbols-outlined text-primary text-3xl">bed</span>
                        <span class="font-bold text-white" id="preview-habitaciones"></span>
                    </div>
                    <div class="bg-[#1b1a17] p-4 rounded-xl flex flex-col items-center justify-center text-center gap-2">
                        <span class="material-symbols-outlined text-primary text-3xl">shower</span>
                        <span class="font-bold text-white" id="preview-banos"></span>
                    </div>
                    <div class="bg-[#1b1a17] p-4 rounded-xl flex flex-col items-center justify-center text-center gap-2">
                        <span class="material-symbols-outlined text-primary text-3xl">group</span>
                        <span class="font-bold text-white" id="preview-capacidad"></span>
                    </div>
                    <div class="bg-[#1b1a17] p-4 rounded-xl flex flex-col items-center justify-center text-center gap-2">
                        <span class="material-symbols-outlined text-primary text-3xl">single_bed</span>
                        <span class="font-bold text-white" id="preview-cama"></span>
                    </div>
                </div>

                <!-- Galería en Vista Previa -->
                <div class="mb-8 hidden" id="preview-gallery-container">
                    <h4 class="text-lg font-bold text-white mb-3">Galería</h4>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4" id="preview-gallery-grid">
                        <!-- Se llena dinámicamente -->
                    </div>
                </div>

                <div>
                    <h4 class="text-lg font-bold text-white mb-3">Descripción</h4>
                    <p class="text-text-secondary leading-relaxed whitespace-pre-line" id="preview-description"></p>
                </div>

                <div id="preview-services-container" class="mt-8 hidden">
                    <h4 class="text-lg font-bold text-white mb-3">Servicios y Amenidades</h4>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3" id="preview-services-grid">
                        <!-- Servicios se cargarán aquí -->
                    </div>
                </div>
            </div>

            <div class="p-4 border-t border-[#2d2920] flex justify-end bg-card-dark">
                <button onclick="cerrarPreview()" class="px-6 py-2 bg-[#1b1a17] text-white font-bold rounded-lg hover:bg-[#2d2920] transition-colors">
                    Cerrar
                </button>
            </div>
        </div>
    </div>

    <script src="/js/apartamento-noche.js"></script>
    <script>
        const driver = window.driver.js.driver;

        const driverObj = driver({
            showProgress: true,
            animate: true,
            doneBtnText: 'Finalizar',
            nextBtnText: 'Siguiente',
            prevBtnText: 'Anterior',
            progressText: 'Paso {{current}} de {{total}}',
            steps: [{
                    element: '#start-tour',
                    popover: {
                        title: '¡Bienvenido!',
                        description: 'Esta guía te ayudará a conocer las funciones del panel de apartamentos.',
                        side: "bottom",
                        align: 'start'
                    }
                },
                {
                    element: '#sidebar',
                    popover: {
                        title: 'Menú de Navegación',
                        description: 'Desde aquí puedes acceder a las diferentes secciones del administrador.',
                        side: "right",
                        align: 'start'
                    }
                },
                {
                    element: '#inventory-header',
                    popover: {
                        title: 'Inventario',
                        description: 'Aquí puedes ver un resumen de todas tus propiedades registradas.',
                        side: "bottom",
                        align: 'start'
                    }
                },
                {
                    element: '.apartment-card',
                    popover: {
                        title: 'Tarjeta de Propiedad',
                        description: 'Muestra información clave como precio, ubicación y características del apartamento.',
                        side: "top",
                        align: 'start'
                    }
                },
                {
                    element: '#apartment-actions',
                    popover: {
                        title: 'Acciones Rápidas',
                        description: 'Puedes ver una vista previa del apartamento o editar sus detalles directamente.',
                        side: "left",
                        align: 'center'
                    }
                },
                {
                    element: '#start-tour',
                    popover: {
                        title: '¿Necesitas ayuda?',
                        description: 'Puedes volver a iniciar esta guía en cualquier momento haciendo clic aquí.',
                        side: "bottom",
                        align: 'end'
                    }
                },
            ]
        });

        document.getElementById('start-tour').addEventListener('click', () => {
            driverObj.drive();
        });

        function toggleSidebar() {
            const sidebar = document.querySelector('aside');
            const overlay = document.getElementById('sidebar-overlay');

            // Si el sidebar tiene la clase 'hidden', lo mostramos
            if (sidebar.classList.contains('hidden')) {
                sidebar.classList.remove('hidden');
                sidebar.classList.add('fixed', 'inset-y-0', 'left-0', 'z-50');

                overlay.classList.remove('hidden');
                setTimeout(() => {
                    overlay.classList.remove('opacity-0');
                    overlay.classList.add('opacity-100');
                }, 10);
            } else {
                // Si ya está visible, lo ocultamos
                sidebar.classList.add('hidden');
                sidebar.classList.remove('fixed', 'inset-y-0', 'left-0', 'z-50');

                overlay.classList.add('opacity-0');
                overlay.classList.remove('opacity-100');
                setTimeout(() => {
                    overlay.classList.add('hidden');
                }, 300);
            }
        }
    </script>
</body>

</html>