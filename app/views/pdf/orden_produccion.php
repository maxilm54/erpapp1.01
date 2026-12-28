<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 11mm 13mm 15mm 13mm; size: A4; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #222; line-height: 1.35; }

        .header { width: 100%; border-bottom: 2px solid #1a3a5c; padding-bottom: 6px; margin-bottom: 8px; }
        .header-tabla { width: 100%; border-collapse: collapse; }
        .header-tabla td { vertical-align: top; padding: 0; }
        .hdr-izq { width: 33%; padding-right: 10px; }
        .hdr-izq img { height: 52px; display: block; margin-bottom: 3px; }
        .empresa-nombre { font-size: 12px; font-weight: bold; color: #1a3a5c; margin-bottom: 2px; }
        .empresa-datos { font-size: 7.5px; color: #555; line-height: 1.4; }
        .hdr-centro { width: 34%; text-align: center; padding-top: 4px; }
        .doc-badge { display: inline-block; background: #1a3a5c; color: #fff; font-size: 13px; font-weight: bold; padding: 4px 9px; border-radius: 4px; margin-bottom: 3px; }
        .doc-titulo { font-size: 12px; font-weight: bold; color: #1a3a5c; text-transform: uppercase; letter-spacing: 0.6px; }
        .doc-estado { margin-top: 3px; }
        .doc-estado span { display: inline-block; padding: 1px 8px; border-radius: 3px; font-weight: bold; font-size: 8px; color: #fff; }
        .estado-borrador { background: #343a40; }
        .estado-pendiente { background: #f0ad4e; color: #222 !important; }
        .estado-produccion { background: #0d6efd; }
        .estado-finalizada { background: #198754; }
        .estado-cancelada { background: #dc3545; }
        .hdr-der { width: 33%; text-align: right; padding-top: 6px; }
        .doc-numero { font-size: 11px; font-weight: bold; color: #1a3a5c; }
        .doc-fecha { font-size: 8px; color: #555; margin-top: 2px; }

        .seccion-titulo { background: #1a3a5c; color: #fff; padding: 3px 7px; font-size: 8.5px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; margin-top: 8px; }
        .seccion-body { border: 1px solid #c0c8d0; border-top: none; padding: 5px 7px; margin-bottom: 5px; }
        .dato-label { font-weight: bold; color: #1a3a5c; font-size: 7.5px; text-transform: uppercase; }
        .dato-valor { font-size: 9px; color: #222; }

        .tabla { width: 100%; border-collapse: collapse; margin-bottom: 5px; }
        .tabla thead th { background: #1a3a5c; color: #fff; padding: 4px 5px; font-size: 7.8px; text-transform: uppercase; text-align: left; letter-spacing: 0.2px; }
        .tabla tbody td { padding: 4px 5px; border-bottom: 1px solid #ddd; font-size: 8.4px; vertical-align: top; }
        .tabla tbody tr:nth-child(even) { background: #f5f7fa; }
        .tabla tfoot td { padding: 4px 5px; font-size: 8.5px; font-weight: bold; background: #e9eef5; border-top: 1px solid #1a3a5c; }
        .num { text-align: right !important; }
        .center { text-align: center !important; }
        .vacio { text-align: center; color: #777; padding: 6px; }

        .obs-box { border: 1px solid #ddd; padding: 5px 7px; background: #fafbfc; font-size: 8.5px; white-space: pre-wrap; margin-bottom: 5px; }
        .footer-fixed { position: fixed; bottom: 0; left: 0; right: 0; padding: 5px 13mm; border-top: 1px solid #1a3a5c; font-size: 7px; color: #777; text-align: center; line-height: 1.4; background: #fff; }
        .footer-fixed strong { color: #1a3a5c; }
    </style>
</head>
<body>

<?php
$cantidadOrden = (float)($orden['cantidad'] ?? 0);
$estado = (string)($orden['estado'] ?? '');
$estadoClase = match ($estado) {
    'BORRADOR' => 'estado-borrador',
    'PENDIENTE' => 'estado-pendiente',
    'EN_PRODUCCION' => 'estado-produccion',
    'FINALIZADA' => 'estado-finalizada',
    'CANCELADA' => 'estado-cancelada',
    default => 'estado-borrador',
};
$numeroDoc = $orden['numero_comprobante'] ?? numero_comprobante('ORDEN_PRODUCCION', (int)($orden['numero'] ?? $orden['id']));
$fechaCrea = !empty($orden['created_at']) ? date('d/m/Y H:i', strtotime($orden['created_at'])) : '—';
$fechaEntrega = !empty($orden['fecha_entrega']) ? date('d/m/Y H:i', strtotime($orden['fecha_entrega'])) : '—';
$inicioProd = !empty($orden['produccion_inicio_at']) ? date('d/m/Y H:i', strtotime($orden['produccion_inicio_at'])) : '—';
$finProd = !empty($orden['finalizada_at']) ? date('d/m/Y H:i', strtotime($orden['finalizada_at'])) : '—';
?>

<div class="header">
    <table class="header-tabla">
        <tr>
            <td class="hdr-izq">
                <?php if (!empty($logo)): ?>
                    <img src="<?= htmlspecialchars((string)$logo, ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
                <div class="empresa-nombre"><?= htmlspecialchars((string)($empresa['nombre'] ?? '')) ?></div>
                <div class="empresa-datos">
                    <?= htmlspecialchars((string)($empresa['direccion'] ?? '')) ?><br>
                    CUIT: <?= htmlspecialchars((string)($empresa['cuit'] ?? '')) ?><br>
                    <?= htmlspecialchars((string)($empresa['telefono'] ?? '')) ?> · <?= htmlspecialchars((string)($empresa['email'] ?? '')) ?>
                </div>
            </td>
            <td class="hdr-centro">
                <div class="doc-badge">OP</div>
                <div class="doc-titulo">Orden de Producción</div>
                <div class="doc-estado">
                    <span class="<?= htmlspecialchars($estadoClase, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </td>
            <td class="hdr-der">
                <div class="doc-numero">N° <?= htmlspecialchars((string)$numeroDoc, ENT_QUOTES, 'UTF-8') ?></div>
                <div class="doc-fecha">Emisión: <?= htmlspecialchars($fechaCrea, ENT_QUOTES, 'UTF-8') ?></div>
                <div class="doc-fecha">Entrega: <?= htmlspecialchars($fechaEntrega, ENT_QUOTES, 'UTF-8') ?></div>
                <div class="doc-fecha">ID interno: #<?= (int)$orden['id'] ?></div>
            </td>
        </tr>
    </table>
</div>

<div class="seccion-titulo">Datos de la Orden de Producción</div>
<div class="seccion-body">
    <table style="width:100%; border-collapse:collapse;">
        <tr>
            <td style="width:55%; vertical-align:top; padding:0 8px 0 0;">
                <div class="dato-label">Producto / Ítem producido</div>
                <div class="dato-valor">
                    <?= htmlspecialchars((string)($orden['producto'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    <?php if (empty($orden['producto_id'])): ?>
                        (ítem libre — no genera stock de producto)
                    <?php endif; ?>
                </div>
            </td>
            <td style="width:45%; vertical-align:top; padding:0;">
                <div class="dato-label">Cantidad a producir</div>
                <div class="dato-valor"><strong><?= number_format($cantidadOrden, 3, ',', '.') ?></strong></div>
            </td>
        </tr>
        <tr>
            <td style="padding:4px 8px 0 0;">
                <div class="dato-label">Receta</div>
                <div class="dato-valor">
                    <?= htmlspecialchars((string)($receta['nombre'] ?? $orden['receta'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    (ID #<?= (int)($orden['receta_id'] ?? 0) ?>)
                    <?php if (!empty($receta['producto']) && !empty($orden['producto_id']) && mb_strtolower((string)$receta['producto']) !== mb_strtolower((string)$orden['producto'])): ?>
                        — receta del producto <?= htmlspecialchars((string)$receta['producto'], ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                </div>
            </td>
            <td style="padding:4px 0 0 0;">
                <div class="dato-label">Estado</div>
                <div class="dato-valor"><strong><?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?></strong></div>
            </td>
        </tr>
        <tr>
            <td style="padding:4px 8px 0 0;">
                <div class="dato-label">Creado por</div>
                <div class="dato-valor"><?= htmlspecialchars((string)($orden['nombre_user'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></div>
            </td>
            <td style="padding:4px 0 0 0;">
                <div class="dato-label">Origen</div>
                <div class="dato-valor">
                    <?php if (!empty($orden['nota_pedido_id'])): ?>
                        Nota de Pedido #<?= (int)$orden['nota_pedido_id'] ?>
                    <?php else: ?>
                        Alta manual
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding:4px 8px 0 0;">
                <div class="dato-label">Inicio producción</div>
                <div class="dato-valor"><?= htmlspecialchars($inicioProd, ENT_QUOTES, 'UTF-8') ?></div>
            </td>
            <td style="padding:4px 0 0 0;">
                <div class="dato-label">Fin producción</div>
                <div class="dato-valor"><?= htmlspecialchars($finProd, ENT_QUOTES, 'UTF-8') ?></div>
            </td>
        </tr>
        <tr>
            <td style="padding:4px 8px 0 0;">
                <div class="dato-label">Piezas finalizadas</div>
                <div class="dato-valor"><strong><?= number_format((float)$totalFinalizado, 3, ',', '.') ?></strong></div>
            </td>
            <td style="padding:4px 0 0 0;">
                <div class="dato-label">En procesos / pendientes de cargar</div>
                <div class="dato-valor">
                    <?= number_format((float)$totalEnProceso, 3, ',', '.') ?> en proceso ·
                    <?= number_format((float)$pendienteCargar, 3, ',', '.') ?> pendientes
                </div>
            </td>
        </tr>
    </table>
</div>

<div class="seccion-titulo">Receta — Materias Primas e Insumos</div>
<table class="tabla">
    <thead>
        <tr>
            <th style="width:4%;">#</th>
            <th>Insumo</th>
            <th>SKU</th>
            <th class="num" style="width:13%;">Cantidad por pieza</th>
            <th class="num" style="width:14%;">Cantidad total OP</th>
            <th style="width:9%;">Unidad</th>
            <th style="width:14%;">Trazabilidad</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($materiasPrimas)): ?>
        <tr><td colspan="7" class="vacio">La receta no tiene materias primas cargadas.</td></tr>
    <?php else: ?>
        <?php $i = 1; foreach ($materiasPrimas as $mp): ?>
        <tr>
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars((string)($mp['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)($mp['sku'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
            <td class="num"><?= number_format((float)($mp['cantidad'] ?? 0), 3, ',', '.') ?></td>
            <td class="num"><?= number_format((float)($mp['cantidad'] ?? 0) * $cantidadOrden, 3, ',', '.') ?></td>
            <td><?= htmlspecialchars((string)($mp['unidad_medida'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td>
                <?php
                $traza = [];
                if (!empty($mp['usa_lote'])) $traza[] = 'Lote';
                if (!empty($mp['usa_serie'])) $traza[] = 'Serie';
                echo htmlspecialchars($traza ? implode(' / ', $traza) : '—', ENT_QUOTES, 'UTF-8');
                ?>
            </td>
        </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

<?php if (!empty($productosComponentes)): ?>
<div class="seccion-titulo">Receta — Productos Componentes</div>
<table class="tabla">
    <thead>
        <tr>
            <th style="width:4%;">#</th>
            <th>Producto</th>
            <th>SKU</th>
            <th class="num" style="width:13%;">Cantidad por pieza</th>
            <th class="num" style="width:14%;">Cantidad total OP</th>
            <th style="width:9%;">Unidad</th>
            <th style="width:14%;">Trazabilidad</th>
        </tr>
    </thead>
    <tbody>
        <?php $i = 1; foreach ($productosComponentes as $prod): ?>
        <tr>
            <td><?= $i++ ?></td>
            <td><?= htmlspecialchars((string)($prod['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)($prod['sku'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
            <td class="num"><?= number_format((float)($prod['cantidad'] ?? 0), 3, ',', '.') ?></td>
            <td class="num"><?= number_format((float)($prod['cantidad'] ?? 0) * $cantidadOrden, 3, ',', '.') ?></td>
            <td><?= htmlspecialchars((string)($prod['unidad_medida'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td>
                <?php
                $traza = [];
                if (!empty($prod['usa_lote'])) $traza[] = 'Lote';
                if (!empty($prod['usa_serie'])) $traza[] = 'Serie';
                echo htmlspecialchars($traza ? implode(' / ', $traza) : '—', ENT_QUOTES, 'UTF-8');
                ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<div class="seccion-titulo">Procesos de Fabricación</div>
<table class="tabla">
    <thead>
        <tr>
            <th style="width:5%;">#</th>
            <th>Proceso</th>
            <th class="num" style="width:15%;">Minutos por pieza</th>
            <th class="num" style="width:15%;">Costo fijo</th>
            <th class="num" style="width:15%;">Piezas en proceso</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($procesos)): ?>
        <tr><td colspan="5" class="vacio">La orden no tiene procesos cargados.</td></tr>
    <?php else: ?>
        <?php foreach ($procesos as $idx => $proceso): ?>
        <tr>
            <td><?= (int)($proceso['secuencia'] ?? ($idx + 1)) ?></td>
            <td><?= htmlspecialchars((string)($proceso['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td class="num"><?= number_format((float)($proceso['minutos_por_unidad'] ?? 0), 2, ',', '.') ?> min</td>
            <td class="num">$ <?= number_format((float)($proceso['costo'] ?? 0), 2, ',', '.') ?></td>
            <td class="num"><?= number_format((float)($proceso['cantidad_en_proceso'] ?? 0), 3, ',', '.') ?></td>
        </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

<?php if (!empty($reservas)): ?>
<div class="seccion-titulo">Materias Primas Reservadas Vigentes</div>
<table class="tabla">
    <thead>
        <tr>
            <th>Materia Prima</th>
            <th>Depósito</th>
            <th class="num" style="width:15%;">Cantidad</th>
            <th style="width:10%;">Unidad</th>
            <th class="num" style="width:16%;">Precio unit.</th>
            <th class="num" style="width:16%;">Subtotal</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($reservas as $r): ?>
        <tr>
            <td><?= htmlspecialchars((string)($r['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)($r['deposito_nombre'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
            <td class="num"><?= number_format((float)($r['cantidad'] ?? 0), 3, ',', '.') ?></td>
            <td><?= htmlspecialchars((string)($r['unidad_medida'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td class="num">$ <?= number_format((float)($r['precio_unitario'] ?? 0), 2, ',', '.') ?></td>
            <td class="num">$ <?= number_format((float)($r['cantidad'] ?? 0) * (float)($r['precio_unitario'] ?? 0), 2, ',', '.') ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<?php if (!empty($avances)): ?>
<div class="seccion-titulo">Registros de Producción</div>
<table class="tabla">
    <thead>
        <tr>
            <th style="width:18%;">Fecha</th>
            <th class="num" style="width:12%;">Cantidad</th>
            <th style="width:14%;">Confirmado</th>
            <th style="width:20%;">Usuario</th>
            <th>Observaciones</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($avances as $av): ?>
        <tr>
            <td><?= !empty($av['registred_at']) ? htmlspecialchars(date('d/m/Y H:i', strtotime($av['registred_at'])), ENT_QUOTES, 'UTF-8') : '—' ?></td>
            <td class="num"><?= number_format((float)($av['cantidad_producida'] ?? 0), 3, ',', '.') ?></td>
            <td><?= !empty($av['confirma_produccion']) ? 'Sí' : 'Pendiente' ?></td>
            <td><?= htmlspecialchars((string)($av['nombre_user'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)($av['observaciones'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<?php if (!empty(trim((string)($receta['proceso_fabrica'] ?? '')))): ?>
<div class="seccion-titulo">Procedimiento de la Receta</div>
<div class="obs-box"><?= nl2br(htmlspecialchars((string)$receta['proceso_fabrica'], ENT_QUOTES, 'UTF-8')) ?></div>
<?php endif; ?>

<?php if (!empty(trim((string)($orden['observaciones'] ?? '')))): ?>
<div class="seccion-titulo">Observaciones de la Orden</div>
<div class="obs-box"><?= nl2br(htmlspecialchars((string)$orden['observaciones'], ENT_QUOTES, 'UTF-8')) ?></div>
<?php endif; ?>

<div class="footer-fixed">
    <strong><?= htmlspecialchars((string)($empresa['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
    · <?= htmlspecialchars((string)($empresa['direccion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
    · CUIT <?= htmlspecialchars((string)($empresa['cuit'] ?? ''), ENT_QUOTES, 'UTF-8') ?><br>
    <?= htmlspecialchars((string)($empresa['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string)($empresa['telefono'] ?? ''), ENT_QUOTES, 'UTF-8') ?><br>
    Documento interno de producción — <?= htmlspecialchars((string)$numeroDoc, ENT_QUOTES, 'UTF-8') ?>
</div>

</body>
</html>
