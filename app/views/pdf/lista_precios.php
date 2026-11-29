<?php
$ajuste = (float)($lista['ajuste_porcentaje'] ?? 0);
$esBase = (int)($lista['es_base'] ?? 0) === 1;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 28px 32px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #222; }
        h1 { font-size: 18px; margin: 0 0 4px 0; }
        .subtitulo { color: #555; margin-bottom: 14px; }
        .meta { margin-bottom: 14px; }
        .meta strong { color: #111; }
        table { width: 100%; border-collapse: collapse; }
        thead th { background: #343a40; color: #fff; text-align: left; padding: 6px 8px; }
        tbody td { border-bottom: 1px solid #ddd; padding: 5px 8px; }
        tbody tr:nth-child(even) td { background: #f5f5f5; }
        .text-end { text-align: right; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 3px; background: #343a40; color: #fff; font-size: 8px; }
        .footer { margin-top: 16px; font-size: 8px; color: #777; text-align: right; }
    </style>
</head>
<body>
    <h1>Lista de precios: <?= htmlspecialchars($lista['nombre']) ?></h1>
    <div class="subtitulo">
        <?php if ($esBase): ?>
            Lista Base (precio de venta del producto)
        <?php elseif ($ajuste != 0): ?>
            Ajuste inicial sobre precio base: <?= ($ajuste > 0 ? '+' : '') . number_format($ajuste, 2, ',', '.') ?>%
        <?php else: ?>
            Lista de precios
        <?php endif; ?>
    </div>

    <div class="meta">
        <strong>Empresa:</strong> <?= htmlspecialchars((string)$empresaNombre) ?><br>
        <strong>Generado:</strong> <?= htmlspecialchars($fecha) ?><br>
        <strong>Productos:</strong> <?= count($productos) ?>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 22%;">SKU</th>
                <th>Producto</th>
                <th class="text-end" style="width: 22%;">Precio</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($productos as $producto): ?>
                <tr>
                    <td><?= htmlspecialchars($producto['sku']) ?></td>
                    <td><?= htmlspecialchars($producto['nombre']) ?></td>
                    <td class="text-end">$ <?= number_format((float)$producto['precio'], 2, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($productos)): ?>
                <tr>
                    <td colspan="3">No hay productos activos.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">Lista de precios generada desde el sistema</div>
</body>
</html>
