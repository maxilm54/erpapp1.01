<?php
/**
 * Menu dinamico: recorre app/config/permisos.php y muestra solo los grupos
 * e items para los que el rol efectivo tiene "modulo.ver".
 *
 * Ocultar el menu es solo cosmetico: el Router valida cada ruta con
 * Access::permitidoParaRuta().
 *
 * Se ejecuta dentro de una funcion anonima para no pisar variables del
 * controlador/vista (por ejemplo $items, $item o $grupo) por compartir el
 * mismo scope al hacer require desde el layout.
 */
(function () {
if (!Auth::check() || !Auth::hasTenant() || Auth::isSuperAdmin()) {
    return;
}

$catalogo = Access::catalogo();

foreach ($catalogo['menu'] as $grupo) {
    $items = [];

    foreach ($grupo['items'] as $item) {
        if (!empty($item['divider'])) {
            $ultimo = $items ? $items[count($items) - 1] : null;
            if ($ultimo && empty($ultimo['divider'])) {
                $items[] = $item;
            }
            continue;
        }

        if (!empty($item['permiso']) && Access::puede($item['permiso'])) {
            $items[] = $item;
        }
    }

    while ($items && !empty($items[count($items) - 1]['divider'])) {
        array_pop($items);
    }

    if (!array_filter($items, fn($i) => empty($i['divider']))) {
        continue;
    }
    ?>
    <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#"><?= e($grupo['label']) ?></a>
        <ul class="dropdown-menu">
            <?php foreach ($items as $item): ?>
                <?php if (!empty($item['divider'])): ?>
                    <li><hr class="dropdown-divider"></li>
                <?php else: ?>
                    <li>
                        <a class="dropdown-item" href="<?= BASE_URL . $item['url'] ?>">
                            <?php if (!empty($item['icon'])): ?><i class="<?= e($item['icon']) ?>"></i> <?php endif; ?>
                            <?= e($item['label']) ?>
                        </a>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    </li>
    <?php
}
})();
