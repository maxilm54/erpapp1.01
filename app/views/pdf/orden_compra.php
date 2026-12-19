<?php
$o = $orden ?? [];
$detalle = $o['detalle'] ?? [];
$lineasResumen = [];
foreach ($detalle as $d) {
    $lineasResumen[] = [
        'cantidad' => $d['pedida'] ?? 0,
        'precio' => $d['precio_unitario'] ?? 0,
        'moneda_codigo' => $d['moneda_codigo'] ?? 'ARS',
        'alicuota_iva' => $d['alicuota_iva'] ?? 0,
        'descuento_pct' => 0,
    ];
}
$resumenMonedas = Totalizador::resumenPorMoneda($lineasResumen);
$mostrarArs = !empty($resumenMonedas['ARS']['presente']);
$mostrarUsd = !empty($resumenMonedas['USD']['presente']);
if (!$mostrarArs && !$mostrarUsd) { $mostrarArs = true; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 12mm 14mm; }
    * { box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #222; }
    .header { width: 100%; border-bottom: 3px solid #1a3a5c; padding-bottom: 6px; margin-bottom: 8px; }
    .header table { width: 100%; border-collapse: collapse; }
    .header td { vertical-align: top; }
    .empresa { font-size: 14px; font-weight: bold; color: #1a3a5c; }
    .empresa-datos { font-size: 8px; color: #555; line-height: 1.5; }
    .titulo { text-align: center; }
    .titulo h1 { font-size: 16px; color: #1a3a5c; margin: 0; text-transform: uppercase; }
    .titulo .numero { font-size: 11px; color: #333; margin-top: 3px; }
    .titulo .estado { display: inline-block; background: #1a3a5c; color: #fff; font-size: 8px; padding: 2px 8px; border-radius: 3px; margin-top: 4px; }
    .seccion { background: #1a3a5c; color: #fff; font-size: 9px; font-weight: bold; padding: 4px 8px; text-transform: uppercase; margin-top: 8px; }
    .caja { border: 1px solid #c0c8d0; border-top: none; padding: 6px 8px; margin-bottom: 6px; }
    .caja table { width: 100%; border-collapse: collapse; }
    .caja td { padding: 2px 4px; vertical-align: top; }
    .label { color: #1a3a5c; font-weight: bold; text-transform: uppercase; font-size: 7.5px; }
    .tabla { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    .tabla th { background: #1a3a5c; color: #fff; font-size: 8px; padding: 4px 5px; text-align: left; }
    .tabla td { border-bottom: 1px solid #ddd; padding: 4px 5px; font-size: 8.5px; }
    .tabla .num { text-align: right; }
    .totales td { font-size: 9px; padding: 3px 5px; }
    .total-final { background: #1a3a5c; color: #fff; font-weight: bold; }
    .footer { position: fixed; bottom: 0; left: 0; right: 0; border-top: 1px solid #c0c8d0; padding-top: 4px; font-size: 7px; color: #777; text-align: center; }
</style>
</head>
<body>

<div class="header">
    <table>
        <tr>
            <td style="width:40%;">
                <?php if (!empty($logo)): ?><img src="<?= htmlspecialchars((string)$logo) ?>" style="height:55px;"><br><?php endif; ?>
                <div class="empresa"><?= htmlspecialchars((string)($empresa['nombre'] ?? '')) ?></div>
                <div class="empresa-datos">
                    <?= htmlspecialchars((string)($empresa['direccion'] ?? '')) ?><br>
                    CUIT: <?= htmlspecialchars((string)($empresa['cuit'] ?? '')) ?><br>
                    <?= htmlspecialchars((string)($empresa['telefono'] ?? '')) ?> · <?= htmlspecialchars((string)($empresa['email'] ?? '')) ?>
                </div>
            </td>
            <td style="width:30%;" class="titulo">
                <h1>Orden de Compra</h1>
                <div class="numero">N° <?= (int)($o['id'] ?? 0) ?></div>
                <div class="numero">Fecha: <?= htmlspecialchars((string)($o['created_at'] ?? '')) ?></div>
                <div class="estado"><?= htmlspecialchars((string)($o['estado'] ?? '')) ?></div>
            </td>
            <td style="width:30%;">
                <div class="label">Proveedor</div>
                <div><?= htmlspecialchars((string)($o['razon_social'] ?? '')) ?></div>
                <div class="label" style="margin-top:4px;">CUIT</div>
                <div><?= htmlspecialchars((string)($o['proveedor_cuit'] ?? '-')) ?></div>
                <div class="label" style="margin-top:4px;">Contacto</div>
                <div><?= htmlspecialchars((string)($o['proveedor_email'] ?? '-')) ?></div>
            </td>
        </tr>
    </table>
</div>

<div class="seccion">Datos de la orden</div>
<div class="caja">
    <table>
        <tr>
            <td style="width:33%;"><span class="label">Fecha de emisión</span><br><?= htmlspecialchars((string)($o['created_at'] ?? '-')) ?></td>
            <td style="width:33%;"><span class="label">Entrega comprometida</span><br><?= htmlspecialchars((string)($o['fecha_entrega'] ?? '-')) ?></td>
            <td style="width:34%;"><span class="label">Aprobada</span><br><?= htmlspecialchars((string)($o['aprobada_at'] ?? '-')) ?></td>
        </tr>
        <?php if (!empty($o['observaciones'])): ?>
        <tr>
            <td colspan="3"><span class="label">Observaciones</span><br><?= nl2br(htmlspecialchars((string)$o['observaciones'])) ?></td>
        </tr>
        <?php endif; ?>
    </table>
</div>

<div class="seccion">Detalle</div>
<table class="tabla">
    <thead>
        <tr>
            <th style="width:4%;">#</th>
            <th>Tipo</th>
            <th>Producto / Materia prima</th>
            <th class="num">Cantidad</th>
            <th>Unidad</th>
            <th class="num">Precio unit.</th>
            <th>Moneda</th>
            <th class="num">IVA</th>
            <th class="num">Subtotal</th>
            <th class="num">IVA $</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($detalle)): ?>
        <tr><td colspan="10">Sin detalle.</td></tr>
    <?php else: ?>
        <?php $i = 1; foreach ($detalle as $d): ?>
            <?php
            $cant = (float)($d['pedida'] ?? 0);
            $precio = (float)($d['precio_unitario'] ?? 0);
            $moneda = strtoupper((string)($d['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
            $alicuota = (float)($d['alicuota_iva'] ?? 0);
            $subtotal = round($cant * $precio, 2);
            $iva = round($subtotal * $alicuota / 100, 2);
            $tipo = ($d['tipo'] ?? 'materia_prima') === 'producto' ? 'Producto' : 'Materia prima';
            ?>
            <tr>
                <td class="num"><?= $i++ ?></td>
                <td><?= htmlspecialchars($tipo) ?></td>
                <td><?= htmlspecialchars((string)($d['nombre'] ?? '')) ?></td>
                <td class="num"><?= number_format($cant, 3, ',', '.') ?></td>
                <td><?= htmlspecialchars((string)($d['nombre_medida'] ?? '')) ?></td>
                <td class="num"><?= money($precio, $moneda) ?></td>
                <td><?= e($moneda) ?></td>
                <td class="num"><?= number_format($alicuota, 2, ',', '.') ?>%</td>
                <td class="num"><?= money($subtotal, $moneda) ?></td>
                <td class="num"><?= money($iva, $moneda) ?></td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

<div class="seccion">Resumen</div>
<div class="caja">
    <table class="tabla totales">
        <?php if ($mostrarArs): ?>
            <tr><td>Subtotal ARS</td><td class="num"><?= money($resumenMonedas['ARS']['subtotal'] ?? 0, 'ARS') ?></td></tr>
            <tr><td>IVA ARS</td><td class="num"><?= money($resumenMonedas['ARS']['iva'] ?? 0, 'ARS') ?></td></tr>
            <tr class="total-final"><td>TOTAL ARS</td><td class="num"><?= money($resumenMonedas['ARS']['total'] ?? 0, 'ARS') ?></td></tr>
        <?php endif; ?>
        <?php if ($mostrarUsd): ?>
            <tr><td>Subtotal USD</td><td class="num"><?= money($resumenMonedas['USD']['subtotal'] ?? 0, 'USD') ?></td></tr>
            <tr><td>IVA USD</td><td class="num"><?= money($resumenMonedas['USD']['iva'] ?? 0, 'USD') ?></td></tr>
            <tr class="total-final"><td>TOTAL USD</td><td class="num"><?= money($resumenMonedas['USD']['total'] ?? 0, 'USD') ?></td></tr>
        <?php endif; ?>
    </table>
</div>

<div class="footer">
    Orden de compra generada por el sistema. Documento interno.
</div>

</body>
</html>
