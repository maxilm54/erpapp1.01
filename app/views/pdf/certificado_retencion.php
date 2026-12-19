<?php
$empresa = $empresa ?? [];
$certificado = $certificado ?? [];
$logo = $logo ?? '';
$esPercepcion = strtoupper((string)($certificado['tipo'] ?? '')) === 'PERCEPCION';
$anulado = strtoupper((string)($certificado['estado'] ?? 'EMITIDO')) === 'ANULADO'
    || strtoupper((string)($certificado['ret_estado'] ?? 'EMITIDA')) === 'ANULADA';
$tipoLabel = $esPercepcion ? 'PERCEPCION' : 'RETENCION';
$moneda = strtoupper((string)($certificado['moneda_codigo'] ?? 'ARS'));
$importe = (float)($certificado['importe'] ?? 0);
$base = (float)($certificado['base_imponible'] ?? 0);
$alicuota = (float)($certificado['alicuota'] ?? 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 14mm 16mm; }
    * { box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
    .header { width: 100%; border: 2px solid #1a3a5c; margin-bottom: 10px; }
    .header table { width: 100%; border-collapse: collapse; }
    .header td { border: 1px solid #1a3a5c; padding: 8px; vertical-align: top; }
    .empresa { font-size: 15px; font-weight: bold; color: #1a3a5c; }
    .titulo { text-align: center; font-size: 14px; font-weight: bold; color: #1a3a5c; margin: 12px 0; text-transform: uppercase; }
    .numero { text-align: center; font-size: 12px; margin-bottom: 12px; }
    .caja { border: 1px solid #c0c8d0; padding: 8px; margin-bottom: 10px; }
    .label { color: #1a3a5c; font-weight: bold; text-transform: uppercase; font-size: 7.5px; }
    table.datos { width: 100%; border-collapse: collapse; }
    table.datos td { border: 1px solid #d0d7de; padding: 6px 8px; font-size: 10px; }
    table.datos th { background: #1a3a5c; color: #fff; text-align: left; padding: 6px 8px; font-size: 9px; }
    .num { text-align: right; }
    .total { background: #1a3a5c; color: #fff; font-weight: bold; }
    .firma { margin-top: 55px; width: 100%; }
    .firma td { width: 50%; text-align: center; border-top: 1px solid #333; padding-top: 5px; font-size: 9px; }
    .anulado { color: #b00020; border: 2px solid #b00020; padding: 8px; text-align: center; font-weight: bold; font-size: 13px; margin: 10px 0; }
    .footer { position: fixed; bottom: 0; left: 0; right: 0; border-top: 1px solid #c0c8d0; padding-top: 4px; font-size: 7px; color: #777; text-align: center; }
</style>
</head>
<body>
<?php if ($anulado): ?>
    <div class="anulado">CERTIFICADO ANULADO</div>
<?php endif; ?>

<div class="header">
    <table>
        <tr>
            <td style="width:60%;">
                <?php if (!empty($logo)): ?><img src="<?= e($logo) ?>" style="height:50px;"><br><?php endif; ?>
                <div class="empresa"><?= e($empresa['nombre'] ?? '') ?></div>
                <div style="font-size:8px; color:#555; line-height:1.5;">
                    CUIT: <?= e($empresa['cuit'] ?? '') ?><br>
                    Domicilio: <?= e($empresa['domicilio_fiscal'] ?? $empresa['direccion'] ?? '') ?><br>
                    IIBB: <?= e($empresa['ingresos_brutos'] ?? '') ?>
                </div>
            </td>
            <td style="width:40%;">
                <div class="label">Certificado N°</div>
                <div style="font-size:16px; font-weight:bold; color:#1a3a5c;"><?= e($certificado['numero_formateado'] ?? '') ?></div>
                <div style="margin-top:6px;"><strong>Fecha:</strong> <?= e($certificado['fecha'] ?? '') ?></div>
                <div><strong>Tipo:</strong> <?= e($tipoLabel) ?></div>
            </td>
        </tr>
    </table>
</div>

<div class="titulo">
    Certificado de <?= e($esPercepcion ? 'Percepción Practicada' : 'Retención Practicada') ?>
</div>

<div class="caja">
    <table style="width:100%; border-collapse:collapse;">
        <tr>
            <td style="width:55%;">
                <span class="label">Sujeto retenido / percibido</span><br>
                <strong><?= e($certificado['proveedor_nombre'] ?? '') ?></strong><br>
                CUIT: <?= e($certificado['proveedor_cuit'] ?? $certificado['proveedor_numero_documento'] ?? '') ?><br>
                <?= e($certificado['proveedor_direccion'] ?? '') ?><?= !empty($certificado['proveedor_localidad']) ? ' - ' . e($certificado['proveedor_localidad']) : '' ?>
            </td>
            <td style="width:45%;">
                <span class="label">Comprobante de pago</span><br>
                Orden de pago N° <?= e(numero_comprobante('ORDEN_PAGO', (int)($certificado['orden_numero'] ?? 0))) ?><br>
                Fecha de pago: <?= e($certificado['fecha'] ?? '') ?><br>
                <?php if (!empty($certificado['factura_numero'])): ?>
                    Factura: <?= e(($certificado['factura_tipo'] ?? '') . ' ' . $certificado['factura_numero']) ?>
                <?php endif; ?>
            </td>
        </tr>
    </table>
</div>

<table class="datos">
    <thead>
        <tr>
            <th>Régimen</th>
            <th>Código</th>
            <th>Jurisdicción</th>
            <th class="num">Base imponible</th>
            <th class="num">Alícuota</th>
            <th class="num">Importe</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><?= e($certificado['regimen_nombre'] ?? $certificado['regimen_nombre_actual'] ?? '') ?></td>
            <td><?= e($certificado['regimen_codigo'] ?? $certificado['regimen_codigo_actual'] ?? '') ?></td>
            <td><?= e($certificado['jurisdiccion_nombre'] ?? '-') ?></td>
            <td class="num"><?= money($base, $moneda) ?></td>
            <td class="num"><?= number_format($alicuota, 2, ',', '.') ?>%</td>
            <td class="num"><strong><?= money($importe, $moneda) ?></strong></td>
        </tr>
        <tr class="total">
            <td colspan="5" class="num">TOTAL <?= e($tipoLabel) ?></td>
            <td class="num"><?= money($importe, $moneda) ?></td>
        </tr>
        <?php if ($moneda !== 'ARS'): ?>
        <tr>
            <td colspan="5" class="num">Equivalente ARS (cotización <?= e((string)($certificado['cotizacion'] ?? 1)) ?>)</td>
            <td class="num"><?= money($certificado['importe_ars'] ?? 0, 'ARS') ?></td>
        </tr>
        <?php endif; ?>
    </tbody>
</table>

<?php if (!empty($certificado['ret_observaciones'])): ?>
<div class="caja"><span class="label">Observaciones</span><br><?= nl2br(e($certificado['ret_observaciones'])) ?></div>
<?php endif; ?>

<p style="font-size:9px; color:#444; margin-top:10px;">
    Se extiende el presente certificado en los términos de la normativa vigente del régimen aplicado.
    El importe retenido/percibido reviste el carácter de pago a cuenta o ingreso a depositar según corresponda.
</p>

<table class="firma">
    <tr>
        <td>Firma y aclaración del agente de retención / percepción</td>
        <td>Firma y aclaración del sujeto retenido / percibido</td>
    </tr>
</table>

<div class="footer">
    Certificado generado por el ERP — <?= e($empresa['nombre'] ?? '') ?> — CUIT <?= e($empresa['cuit'] ?? '') ?>
</div>
</body>
</html>
