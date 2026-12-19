<?php
$c = $cobranza ?? [];
$pagos = $c['pagos'] ?? [];
$aplicaciones = $c['aplicaciones'] ?? [];
$retenciones = $retenciones ?? [];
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
    .titulo .badge { display: inline-block; background: #1a3a5c; color: #fff; font-size: 18px; font-weight: bold; padding: 6px 12px; border-radius: 4px; }
    .titulo h1 { font-size: 13px; color: #1a3a5c; margin: 4px 0 0 0; text-transform: uppercase; }
    .titulo .numero { font-size: 10px; color: #333; }
    .seccion { background: #1a3a5c; color: #fff; font-size: 9px; font-weight: bold; padding: 4px 8px; text-transform: uppercase; margin-top: 8px; }
    .caja { border: 1px solid #c0c8d0; border-top: none; padding: 6px 8px; margin-bottom: 6px; }
    .caja table { width: 100%; border-collapse: collapse; }
    .caja td { padding: 2px 4px; vertical-align: top; }
    .label { color: #1a3a5c; font-weight: bold; text-transform: uppercase; font-size: 7.5px; }
    .tabla { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    .tabla th { background: #1a3a5c; color: #fff; font-size: 8px; padding: 4px 5px; text-align: left; }
    .tabla td { border-bottom: 1px solid #ddd; padding: 4px 5px; font-size: 8.5px; }
    .tabla .num { text-align: right; }
    .total { background: #eef2f6; font-weight: bold; }
    .favor { color: #198754; font-weight: bold; }
    .footer { position: fixed; bottom: 0; left: 0; right: 0; border-top: 1px solid #c0c8d0; padding-top: 4px; font-size: 7px; color: #777; text-align: center; }
</style>
</head>
<body>

<div class="header">
    <table>
        <tr>
            <td style="width:35%;">
                <?php if (!empty($logo)): ?><img src="<?= htmlspecialchars((string)$logo) ?>" style="height:55px;"><br><?php endif; ?>
                <div class="empresa"><?= htmlspecialchars((string)($empresa['nombre'] ?? '')) ?></div>
                <div class="empresa-datos">
                    <?= htmlspecialchars((string)($empresa['direccion'] ?? '')) ?><br>
                    CUIT: <?= htmlspecialchars((string)($empresa['cuit'] ?? '')) ?><br>
                    <?= htmlspecialchars((string)($empresa['telefono'] ?? '')) ?> · <?= htmlspecialchars((string)($empresa['email'] ?? '')) ?>
                </div>
            </td>
            <td style="width:30%;" class="titulo">
                <span class="badge">C</span>
                <h1>Recibo de Cobranza</h1>
                <div class="numero">N° <?= e($c['numero_formateado'] ?? numero_comprobante('COBRANZA', (int)($c['numero'] ?? 0), (int)($c['punto_venta'] ?? 0))) ?></div>
                <div class="numero">Fecha: <?= htmlspecialchars((string)($c['fecha'] ?? '')) ?></div>
            </td>
            <td style="width:35%;">
                <div class="label">Cliente</div>
                <div><?= htmlspecialchars((string)($c['cliente'] ?? '')) ?></div>
                <div class="label" style="margin-top:4px;">Estado</div>
                <div><?= htmlspecialchars((string)($c['estado'] ?? '')) ?></div>
                <div class="label" style="margin-top:4px;">Cotización</div>
                <div><?= number_format((float)($c['cotizacion'] ?? 1), 2, ',', '.') ?> ARS/USD</div>
            </td>
        </tr>
    </table>
</div>

<div class="seccion">Pagos y cheques</div>
<div class="caja" style="padding:0; border:none;">
    <table class="tabla">
        <thead>
            <tr>
                <th>#</th><th>Medio</th><th>Moneda</th><th class="num">Monto</th>
                <th>Cheque / Banco</th><th>Vencimiento</th><th>Estado</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($pagos)): ?>
            <tr><td colspan="7">Sin pagos.</td></tr>
        <?php else: ?>
            <?php foreach ($pagos as $p): ?>
                <tr>
                    <td><?= (int)$p['id'] ?></td>
                    <td><?= htmlspecialchars((string)$p['medio_pago']) ?></td>
                    <td><?= htmlspecialchars((string)($p['moneda_codigo'] ?? 'ARS')) ?></td>
                    <td class="num"><?= money($p['monto'], $p['moneda_codigo'] ?? 'ARS') ?></td>
                    <td>
                        <?php if (!empty($p['cheque_numero'])): ?>
                            <?= htmlspecialchars((string)($p['cheque_banco'] ?? '')) ?> N° <?= htmlspecialchars((string)$p['cheque_numero']) ?>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars((string)($p['cheque_vencimiento'] ?? '-')) ?></td>
                    <td><?= htmlspecialchars((string)($p['cheque_estado'] ?? '-')) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="seccion">Aplicación a deudas</div>
<div class="caja" style="padding:0; border:none;">
    <table class="tabla">
        <thead>
            <tr><th>Tipo</th><th>Remito</th><th>Moneda</th><th class="num">Monto aplicado</th></tr>
        </thead>
        <tbody>
        <?php if (empty($aplicaciones)): ?>
            <tr><td colspan="4">Sin aplicaciones.</td></tr>
        <?php else: ?>
            <?php foreach ($aplicaciones as $a): ?>
                <tr>
                    <td><?= htmlspecialchars((string)$a['tipo']) ?></td>
                    <td><?= !empty($a['remito_id']) ? '#' . (int)$a['remito_id'] : '-' ?></td>
                    <td><?= htmlspecialchars((string)$a['moneda_codigo']) ?></td>
                    <td class="num"><?= money($a['monto'], $a['moneda_codigo']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="seccion">Resumen</div>
<div class="caja">
    <table>
        <tr>
            <td style="width:50%;">
                <div class="label">Cobrado</div>
                <div><?= money($c['total_ars'] ?? 0, 'ARS') ?> / <?= money($c['total_usd'] ?? 0, 'USD') ?></div>
                <div class="label" style="margin-top:4px;">Aplicado</div>
                <div><?= money($c['total_aplicado_ars'] ?? 0, 'ARS') ?> / <?= money($c['total_aplicado_usd'] ?? 0, 'USD') ?></div>
            </td>
            <td style="width:50%;" class="favor">
                <div class="label">Saldo a favor</div>
                <div><?= money($c['saldo_favor_ars'] ?? 0, 'ARS') ?> / <?= money($c['saldo_favor_usd'] ?? 0, 'USD') ?></div>
            </td>
        </tr>
    </table>
</div>

<div class="seccion">Retenciones / Impuestos</div>
<div class="caja" style="padding:0; border:none;">
    <table class="tabla">
        <thead>
            <tr><th>Régimen</th><th>Jurisdicción</th><th class="num">Base</th><th class="num">Alícuota</th><th class="num">Importe</th></tr>
        </thead>
        <tbody>
        <?php if (empty($retenciones)): ?>
            <tr><td colspan="5">Sin retenciones ni impuestos informados.</td></tr>
        <?php else: ?>
            <?php foreach ($retenciones as $r): ?>
                <tr>
                    <td><?= htmlspecialchars((string)($r['regimen_nombre'] ?? $r['regimen_id'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string)($r['jurisdiccion_nombre'] ?? '-')) ?></td>
                    <td class="num"><?= money($r['base_imponible'] ?? 0, $r['moneda_codigo'] ?? 'ARS') ?></td>
                    <td class="num"><?= number_format((float)($r['alicuota'] ?? 0), 2, ',', '.') ?>%</td>
                    <td class="num"><?= money($r['importe'] ?? 0, $r['moneda_codigo'] ?? 'ARS') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if (!empty($c['observaciones'])): ?>
    <div class="seccion">Observaciones</div>
    <div class="caja"><?= nl2br(htmlspecialchars((string)$c['observaciones'])) ?></div>
<?php endif; ?>

<div class="footer">
    Comprobante interno de cobranza. No válido como factura. Generado el <?= date('d/m/Y H:i') ?>.
</div>

</body>
</html>