<?php
$c = $comprobante ?? [];
$detalle = $c['detalle'] ?? [];
$tributos = $c['tributos'] ?? [];
$letra = strtoupper((string)($c['letra'] ?? 'X'));
$codigo = $c['codigo_afip'] ?? '';
$codigo = $codigo !== '' && $codigo !== null ? $codigo : ($c['tipo_codigo_afip'] ?? '');
$esB = $letra === 'B';
$esC = $letra === 'C';
$totalIva = (float)($c['iva_21'] ?? 0) + (float)($c['iva_105'] ?? 0) + (float)($c['iva_27'] ?? 0)
    + (float)($c['iva_5'] ?? 0) + (float)($c['iva_25'] ?? 0);
$percepciones = (float)($c['percepciones'] ?? 0);
$total = (float)($c['total'] ?? 0);
$moneda = (string)($c['moneda_codigo'] ?? 'ARS');
$condReceptor = (int)($c['condicion_iva_receptor_id'] ?? 0);
$condEmisor = (int)($c['condicion_iva_emisor_id'] ?? 0);
$leyendas = class_exists('Fiscal') ? Fiscal::leyendas($letra, $condReceptor, $condEmisor) : [];
$tipoNombre = $c['tipo_nombre'] ?? (class_exists('Fiscal') ? Fiscal::nombreTipoComprobante((string)($c['clase'] ?? 'FACTURA'), $letra) : 'Comprobante');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 12mm 14mm; }
    * { box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #222; }
    .header { width: 100%; border: 2px solid #1a3a5c; margin-bottom: 8px; }
    .header table { width: 100%; border-collapse: collapse; }
    .header td { border: 1px solid #1a3a5c; padding: 6px 8px; vertical-align: top; }
    .empresa { font-size: 14px; font-weight: bold; color: #1a3a5c; }
    .empresa-datos { font-size: 8px; color: #555; line-height: 1.5; }
    .letra { text-align: center; font-size: 28px; font-weight: bold; color: #1a3a5c; }
    .letra small { display: block; font-size: 8px; font-weight: normal; color: #555; }
    .titulo { text-align: center; font-size: 11px; font-weight: bold; text-transform: uppercase; color: #1a3a5c; }
    .seccion { background: #1a3a5c; color: #fff; font-size: 9px; font-weight: bold; padding: 4px 8px; text-transform: uppercase; margin-top: 8px; }
    .caja { border: 1px solid #c0c8d0; border-top: none; padding: 6px 8px; margin-bottom: 6px; }
    .label { color: #1a3a5c; font-weight: bold; text-transform: uppercase; font-size: 7.5px; }
    .tabla { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    .tabla th { background: #1a3a5c; color: #fff; font-size: 8px; padding: 4px 5px; text-align: left; }
    .tabla td { border-bottom: 1px solid #ddd; padding: 4px 5px; font-size: 8.5px; }
    .tabla .num { text-align: right; }
    .totales td { font-size: 9px; padding: 3px 5px; }
    .total-final { background: #1a3a5c; color: #fff; font-weight: bold; }
    .footer { position: fixed; bottom: 0; left: 0; right: 0; border-top: 1px solid #c0c8d0; padding-top: 4px; font-size: 7px; color: #777; text-align: center; }
    .leyenda { border: 1px solid #1a3a5c; padding: 5px 7px; margin-top: 6px; font-size: 8px; }
</style>
</head>
<body>

<div class="header">
    <table>
        <tr>
            <td style="width:35%;">
                <?php if (!empty($logo)): ?><img src="<?= htmlspecialchars((string)$logo) ?>" style="height:55px;"><br><?php endif; ?>
                <div class="empresa"><?= e($c['razon_social_emisor'] ?? ($empresa['nombre'] ?? '')) ?></div>
                <div class="empresa-datos">
                    <?= e($c['domicilio_emisor'] ?? ($empresa['domicilio_fiscal'] ?? $empresa['direccion'] ?? '')) ?><br>
                    CUIT: <?= e($c['cuit_emisor'] ?? ($empresa['cuit'] ?? '')) ?><br>
                    IIBB: <?= e($empresa['ingresos_brutos'] ?? '') ?><br>
                    Inicio actividades: <?= e($empresa['inicio_actividades'] ?? '') ?><br>
                    Condición IVA: <?= e(class_exists('Fiscal') ? Fiscal::nombreCondicion($condEmisor) : '') ?>
                </div>
            </td>
            <td style="width:20%; text-align:center;">
                <div class="letra"><?= e($letra) ?><small>Cód. <?= e((string)$codigo) ?></small></div>
            </td>
            <td style="width:45%;">
                <div class="titulo"><?= e($tipoNombre) ?></div>
                <div style="text-align:center; margin-top:3px;">
                    N° <?= e(str_pad((string)($c['punto_venta'] ?? 0), 4, '0', STR_PAD_LEFT) . '-' . str_pad((string)($c['numero'] ?? 0), 8, '0', STR_PAD_LEFT)) ?>
                </div>
                <div style="text-align:center;">Fecha: <?= e($c['fecha'] ?? '') ?></div>
                <div style="text-align:center; margin-top:4px;">
                    CAE: <?= !empty($c['cae']) ? e((string)$c['cae']) : '<strong>Pendiente</strong>' ?>
                    <?php if (!empty($c['cae_vencimiento'])): ?> — Vto: <?= e((string)$c['cae_vencimiento']) ?><?php endif; ?>
                </div>
                <div style="text-align:center; margin-top:3px;">
                    <?php if (($c['estado'] ?? '') !== 'EMITIDO'): ?><strong>COMPROBANTE NO AUTORIZADO</strong><?php endif; ?>
                </div>
            </td>
        </tr>
    </table>
</div>

<div class="seccion">Datos del receptor</div>
<div class="caja">
    <table style="width:100%;">
        <tr>
            <td style="width:55%;"><span class="label">Razón social</span><br><?= e($c['razon_social_receptor'] ?? $c['cliente'] ?? '') ?></td>
            <td style="width:25%;"><span class="label"><?= e(class_exists('Fiscal') ? Fiscal::nombreTipoDocumento((int)($c['doc_tipo_receptor'] ?? 0)) : 'Doc') ?></span><br><?= e(($c['doc_numero_receptor'] ?? '') ?: '0') ?></td>
            <td style="width:20%;"><span class="label">Condición IVA</span><br><?= e(class_exists('Fiscal') ? Fiscal::nombreCondicion($condReceptor) : '') ?></td>
        </tr>
        <tr>
            <td colspan="2"><span class="label">Domicilio</span><br><?= e(($c['domicilio_receptor'] ?? $c['cliente_direccion'] ?? '') ?: '-') ?></td>
            <td><span class="label">Jurisdicción</span><br><?= e(($c['jurisdiccion_nombre'] ?? '') ?: '-') ?></td>
        </tr>
    </table>
</div>

<?php if (!empty($c['comprobante_asociado_id'])): ?>
    <div class="caja">
        <span class="label">Comprobante asociado</span><br>
        <?= e(($c['asociado_letra'] ?? '') . ' ' . str_pad((string)($c['asociado_pv'] ?? 0), 4, '0', STR_PAD_LEFT) . '-' . str_pad((string)($c['asociado_numero'] ?? 0), 8, '0', STR_PAD_LEFT)) ?>
        <?php if (!empty($c['motivo'])): ?> — Motivo: <?= e($c['motivo']) ?><?php endif; ?>
    </div>
<?php endif; ?>

<div class="seccion">Detalle</div>
<table class="tabla">
    <thead>
        <tr>
            <th>Descripción</th><th class="num">Cantidad</th><th class="num">P. Unitario</th>
            <th class="num">Alíc. IVA</th><th class="num">Neto</th><th class="num">IVA</th><th class="num">Total</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($detalle)): ?>
        <tr><td colspan="7">Sin detalle cargado.</td></tr>
    <?php else: ?>
        <?php foreach ($detalle as $d): ?>
            <tr>
                <td><?= e($d['descripcion'] ?? '') ?></td>
                <td class="num"><?= number_format((float)($d['cantidad'] ?? 0), 2, ',', '.') ?></td>
                <td class="num"><?= money($d['precio_unitario'] ?? 0, $moneda) ?></td>
                <td class="num"><?= number_format((float)($d['alicuota_iva'] ?? 0), 2, ',', '.') ?>%</td>
                <td class="num"><?= money($d['neto_ars'] ?? 0, 'ARS') ?></td>
                <td class="num"><?= money($d['iva_ars'] ?? 0, 'ARS') ?></td>
                <td class="num"><?= money($d['total_ars'] ?? 0, 'ARS') ?></td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

<div class="seccion">Resumen impositivo</div>
<div class="caja">
    <table class="tabla totales">
        <tr><td>Neto gravado</td><td class="num"><?= money($c['neto_gravado'] ?? 0, $moneda) ?></td></tr>
        <tr><td>No gravado</td><td class="num"><?= money($c['neto_no_gravado'] ?? 0, $moneda) ?></td></tr>
        <tr><td>Exento</td><td class="num"><?= money($c['exento'] ?? 0, $moneda) ?></td></tr>
        <?php if ((float)($c['iva_21'] ?? 0) != 0): ?><tr><td>IVA 21%</td><td class="num"><?= money($c['iva_21'], $moneda) ?></td></tr><?php endif; ?>
        <?php if ((float)($c['iva_105'] ?? 0) != 0): ?><tr><td>IVA 10,5%</td><td class="num"><?= money($c['iva_105'], $moneda) ?></td></tr><?php endif; ?>
        <?php if ((float)($c['iva_27'] ?? 0) != 0): ?><tr><td>IVA 27%</td><td class="num"><?= money($c['iva_27'], $moneda) ?></td></tr><?php endif; ?>
        <?php if ((float)($c['iva_5'] ?? 0) != 0): ?><tr><td>IVA 5%</td><td class="num"><?= money($c['iva_5'], $moneda) ?></td></tr><?php endif; ?>
        <?php if ((float)($c['iva_25'] ?? 0) != 0): ?><tr><td>IVA 2,5%</td><td class="num"><?= money($c['iva_25'], $moneda) ?></td></tr><?php endif; ?>
        <tr><td>Otros tributos / percepciones</td><td class="num"><?= money($percepciones, $moneda) ?></td></tr>
        <tr class="total-final"><td>TOTAL <?= e($moneda) ?></td><td class="num"><?= money($total, $moneda) ?></td></tr>
        <?php if ($moneda !== 'ARS'): ?>
            <tr><td>Total ARS (cot. <?= e((string)($c['cotizacion'] ?? 1)) ?>)</td><td class="num"><?= money($c['total_ars'] ?? 0, 'ARS') ?></td></tr>
        <?php endif; ?>
    </table>
</div>

<?php if (!empty($tributos)): ?>
    <div class="seccion">Percepciones / tributos</div>
    <table class="tabla">
        <thead><tr><th>Tributo</th><th>Jurisdicción</th><th class="num">Base</th><th class="num">Alíc.</th><th class="num">Importe</th></tr></thead>
        <tbody>
        <?php foreach ($tributos as $t): ?>
            <tr>
                <td><?= e($t['tributo_nombre'] ?? $t['descripcion'] ?? '') ?></td>
                <td><?= e(($t['jurisdiccion_nombre'] ?? '') ?: '-') ?></td>
                <td class="num"><?= money($t['base_imponible'] ?? 0, $moneda) ?></td>
                <td class="num"><?= number_format((float)($t['alicuota'] ?? 0), 2, ',', '.') ?>%</td>
                <td class="num"><?= money($t['importe'] ?? $t['importe_ars'] ?? 0, $moneda) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php if ($esB && $totalIva > 0): ?>
    <div class="leyenda">
        <strong>IVA Contenido:</strong> <?= money($totalIva, $moneda) ?>
    </div>
<?php endif; ?>

<?php if ($esC): ?>
    <div class="leyenda">Comprobante C: no discrimina IVA (monotributista / sujeto exento).</div>
<?php endif; ?>

<?php foreach ($leyendas as $leyenda): ?>
    <?php if ($esB && str_contains($leyenda, 'IVA Contenido')) { continue; } ?>
    <div class="leyenda"><?= e($leyenda) ?></div>
<?php endforeach; ?>

<div class="footer">
    <?php if (!empty($c['cae'])): ?>
        Comprobante autorizado por ARCA. CAE <?= e((string)$c['cae']) ?> — vence <?= e((string)($c['cae_vencimiento'] ?? '')) ?>.
    <?php else: ?>
        Comprobante pendiente de autorización CAE ante ARCA. No válido como factura autorizada.
    <?php endif; ?>
</div>

</body>
</html>
