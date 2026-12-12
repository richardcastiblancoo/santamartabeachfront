<?php
/**
 * Fila de la tabla de usuarios del panel admin.
 * La usan usuarios.php (carga inicial) y buscar_usuarios_be.php (búsqueda en vivo).
 * Espera $row con las columnas de Usuario::PUBLIC_COLUMNS (nunca la contraseña).
 * @var array $row
 */
$imagenUrl = !empty($row['imagen'])
    ? '/' . ltrim(str_starts_with((string) $row['imagen'], 'assets/') ? (string) $row['imagen'] : 'assets/img/usuarios/' . basename((string) $row['imagen']), '/')
    : '/php/avatar.php?name=' . urlencode($row['nombre'] . ' ' . $row['apellido']) . '&background=random';
$esAdmin = strcasecmp((string) $row['rol'], 'Admin') === 0;
$rolClass = $esAdmin ? 'bg-gold-400/10 text-gold-300' : 'bg-[#2d2920]/50 text-neutral-300';
$json = e(json_encode($row, JSON_UNESCAPED_UNICODE));
?>
<tr class="group hover:bg-[#1b1a17] transition-colors">
    <td class="px-6 py-4 text-neutral-400">#<?= (int) $row['id'] ?></td>
    <td class="px-6 py-4">
        <div class="flex items-center gap-3">
            <img src="<?= e($imagenUrl) ?>" alt="" loading="lazy" class="size-11 rounded-full object-cover shrink-0 border border-[#2d2920] shadow-sm">
            <span class="font-bold text-white"><?= e($row['nombre'] . ' ' . $row['apellido']) ?></span>
        </div>
    </td>
    <td class="px-6 py-4 text-neutral-300"><?= e($row['email']) ?></td>
    <td class="px-6 py-4 text-center">
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold <?= $rolClass ?> uppercase"><?= e($row['rol']) ?></span>
    </td>
    <td class="px-6 py-4 text-neutral-400"><?= e(date('d M Y', strtotime((string) $row['reg_date']))) ?></td>
    <td class="px-6 py-4">
        <span class="inline-flex items-center gap-1.5 py-1 px-2 rounded-full text-xs font-medium bg-green-900/20 text-green-400">
            <span class="size-1.5 rounded-full bg-green-600"></span>
            Activo
        </span>
    </td>
    <td class="px-6 py-4 text-right">
        <div class="flex justify-end gap-1">
            <button data-action="openPreviewModal" data-args="[<?= $json ?>]" type="button" class="p-2 hover:bg-primary/10 text-text-secondary hover:text-primary rounded-lg transition-colors" title="Ver perfil">
                <span class="material-symbols-outlined text-lg">visibility</span>
            </button>
            <button data-action="openEditModal" data-args="[<?= $json ?>]" type="button" class="p-2 hover:bg-primary/10 text-text-secondary hover:text-primary rounded-lg transition-colors" title="Editar">
                <span class="material-symbols-outlined text-lg">edit</span>
            </button>
            <button data-action="openDeleteModal" data-args="[<?= (int) $row['id'] ?>]" type="button" class="p-2 hover:bg-red-500/10 text-text-secondary hover:text-red-400 rounded-lg transition-colors" title="Dar de baja">
                <span class="material-symbols-outlined text-lg">person_remove</span>
            </button>
        </div>
    </td>
</tr>
