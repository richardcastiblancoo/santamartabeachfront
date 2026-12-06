<?php
// Menú lateral compartido del panel de administrador (negro y dorado).
// Antes de incluirlo, cada página define $adminActivo con el nombre de su sección.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
if (!isset($conn)) {
    include __DIR__ . '/../../auth/conexion_be.php';
}
$adminActivo = $adminActivo ?? '';
$__cuenta = static function ($conn, string $sql): int {
    $r = $conn->query($sql);
    return $r ? (int) ($r->fetch_row()[0] ?? 0) : 0;
};
$__resPend = $__cuenta($conn, "SELECT COUNT(*) FROM reservas WHERE estado = 'pendiente'");
$__pqrPend = $__cuenta($conn, "SELECT COUNT(*) FROM pqr WHERE estado = 'Pendiente'");

$__foto = trim((string) ($_SESSION['imagen'] ?? ''));
if ($__foto !== '' && !preg_match('#^https?://#i', $__foto)) {
    $__foto = '/assets/img/usuarios/' . rawurlencode(basename($__foto));
}
$__ini = mb_strtoupper(mb_substr(trim((string) ($_SESSION['nombre'] ?? 'A')), 0, 1) . mb_substr(trim((string) ($_SESSION['apellido'] ?? '')), 0, 1));
$__h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$__menu = [
    ['dashboard', '/php/dashboard-admin/dashboard.php', 'dashboard', 'Dashboard', 0, ''],
    ['apartamentos', '/php/dashboard-admin/apartamentos.php', 'apartment', 'Apartamentos', 0, ''],
    ['reservas', '/php/dashboard-admin/reservas.php', 'calendar_month', 'Reservas', $__resPend, 'bg-gold-400 text-black'],
    ['usuarios', '/php/dashboard-admin/usuarios.php', 'group', 'Usuarios', 0, ''],
    ['pqr', '/php/dashboard-admin/pqr.php', 'mail', 'PQR', $__pqrPend, 'bg-red-600 text-white'],
    ['sugerencia', '/php/dashboard-admin/sugerencia.php', 'lightbulb', 'Sugerencias', 0, ''],
];
$__link = static function (array $it) use ($adminActivo, $__h): string {
    [$id, $href, $icon, $txt, $badge, $badgeCls] = $it;
    $on = $id === $adminActivo;
    $cls = $on ? 'bg-gold-400/10 text-gold-300' : 'text-neutral-400 hover:text-white hover:bg-[#1b1a17]';
    $html = '<a class="nav-link flex items-center gap-3 px-4 py-3 rounded-lg ' . $cls . '"' . ($on ? ' aria-current="page"' : '') . ' href="' . $href . '">';
    $html .= '<span class="material-symbols-outlined' . ($on ? ' fill-1' : '') . '" aria-hidden="true">' . $icon . '</span>';
    $html .= '<span class="text-sm ' . ($on ? 'font-semibold' : 'font-medium') . ' flex-1">' . $txt . '</span>';
    if ($badge > 0) {
        $html .= '<span class="text-[10px] font-bold rounded-full px-2 py-0.5 ' . $badgeCls . '">' . $badge . '</span>';
    }
    return $html . '</a>';
};
?>
<!-- Fondo oscuro del menú en móvil -->
<div id="admin-overlay" onclick="adminMenu(false)" class="fixed inset-0 bg-black/70 backdrop-blur-sm z-40 hidden md:hidden opacity-0 transition-opacity duration-300"></div>

<aside id="sidebar" class="w-72 bg-[#101010] border-r border-[#2d2920] flex flex-col h-full fixed inset-y-0 left-0 -translate-x-full md:relative md:translate-x-0 transition-transform duration-300 ease-out z-50 shrink-0" aria-label="Menú principal">
    <div class="p-6 flex items-center justify-between gap-3">
        <a href="/php/dashboard-admin/dashboard.php" class="flex items-center gap-3 group">
            <span class="size-14 rounded-xl bg-gold-400/10 ring-1 ring-gold-400/25 flex items-center justify-center transition-transform duration-500 group-hover:rotate-[-6deg] group-hover:scale-105">
                <img src="/public/img/logo-def-Photoroom-104.webp" alt="" width="44" height="44" class="w-11 h-11 object-contain">
            </span>
            <span>
                <span class="block font-serif text-lg font-bold text-white leading-none">Santamarta</span>
                <span class="block text-[11px] uppercase tracking-[0.2em] text-gold-400 mt-1.5">Beachfront Admin</span>
            </span>
        </a>
        <button type="button" onclick="adminMenu(false)" class="md:hidden text-neutral-400 hover:text-gold-400 transition-colors" aria-label="Cerrar menú">
            <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto thin-scroll px-4 py-2 space-y-1">
        <?php foreach ($__menu as $__it) echo $__link($__it); ?>

        <div class="pt-4 mt-4 border-t border-[#2d2920]">
            <p class="px-4 text-[11px] font-bold text-neutral-400 uppercase tracking-[0.2em] mb-2">Sistema</p>
            <?= $__link(['configuracion', '/php/dashboard-admin/configuracion.php', 'settings', 'Configuración', 0, '']) ?>
            <a class="flex items-center gap-3 px-4 py-3 rounded-lg text-neutral-400 hover:bg-red-600/10 hover:text-red-400 transition-colors" href="/auth/cerrar_sesion.php">
                <span class="material-symbols-outlined" aria-hidden="true">logout</span>
                <span class="text-sm font-medium">Cerrar sesión</span>
            </a>
        </div>
    </nav>

    <div class="p-4 border-t border-[#2d2920]">
        <div class="flex items-center gap-3 bg-[#161512] border border-[#2d2920] p-3 rounded-xl">
            <?php if ($__foto !== ''): ?>
                <img src="<?= $__h($__foto) ?>" alt="" width="40" height="40" class="size-10 rounded-full object-cover ring-2 ring-gold-400/60 shrink-0" referrerpolicy="no-referrer">
            <?php else: ?>
                <span class="size-10 rounded-full bg-gold-400 text-black font-extrabold text-sm flex items-center justify-center shrink-0" aria-hidden="true"><?= $__h($__ini ?: 'A') ?></span>
            <?php endif; ?>
            <div class="flex flex-col overflow-hidden">
                <span class="text-sm font-bold truncate text-white"><?= $__h(trim(($_SESSION['nombre'] ?? '') . ' ' . ($_SESSION['apellido'] ?? ''))) ?></span>
                <span class="text-xs text-neutral-400 truncate"><?= $__h($_SESSION['email'] ?? '') ?></span>
            </div>
        </div>
    </div>
</aside>

<script>
    // Abre/cierra el menú lateral en móvil
    function adminMenu(abrir) {
        const sb = document.getElementById('sidebar');
        const ov = document.getElementById('admin-overlay');
        if (typeof abrir !== 'boolean') abrir = sb.classList.contains('-translate-x-full');
        sb.classList.toggle('-translate-x-full', !abrir);
        document.querySelectorAll('[data-admin-menu]').forEach(b => b.setAttribute('aria-expanded', abrir ? 'true' : 'false'));
        if (abrir) {
            ov.classList.remove('hidden');
            requestAnimationFrame(() => ov.classList.replace('opacity-0', 'opacity-100'));
        } else {
            ov.classList.replace('opacity-100', 'opacity-0');
            setTimeout(() => ov.classList.add('hidden'), 300);
        }
    }
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && innerWidth < 768 && !document.getElementById('sidebar').classList.contains('-translate-x-full')) adminMenu(false);
    });
</script>
