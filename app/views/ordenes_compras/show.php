<div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Orden de Compra #<?= e($orden['id']) ?></h3>

    <span class="badge bg-<?= 
        $orden['estado'] === 'PENDIENTE' ? 'warning' :
        ($orden['estado'] === 'APROBADA' ? 'secondary' : ($orden['estado'] === 'ANULADA' ? 'danger' : 'success'))
    ?>">
        <?= e($orden['estado']) ?>
    </span>
</div>

<div class="card mb-4">
    <div class="card-body">
        <p><strong>Proveedor:</strong> <?= htmlspecialchars($orden['razon_social']) ?></p>
        <p><strong>Fecha:</strong> <?= date('d/m/Y', strtotime($orden['created_at'])) ?></p>
        <?php if (!empty($orden['fecha_entrega'])): ?>
            <p><strong>Entrega comprometida:</strong> <?= date('d/m/Y', strtotime($orden['fecha_entrega'])) ?></p>
        <?php endif; ?>
        <?php if (!empty($orden['aprobada_at'])): ?>
            <p class="mb-1"><strong>Aprobada:</strong> <?= date('d/m/Y H:i', strtotime($orden['aprobada_at'])) ?>
                por <?= htmlspecialchars($orden['aprobado_por_nombre'] ?? 'N/D') ?></p>
        <?php endif; ?>
        <?php if (!empty($orden['observaciones'])): ?>
            <p><strong>Observaciones:</strong></p>
            <p class="mb-0"><?= nl2br(htmlspecialchars($orden['observaciones'])) ?></p>
        <?php endif; ?>
    </div>
</div>

<div class="d-flex gap-2 align-items-end flex-wrap mb-3">
    <a href="<?= BASE_URL ?>/ordenescompra/pdf/<?= (int)$orden['id'] ?>" target="_blank" class="btn btn-outline-danger">
        <i class="bi bi-file-pdf"></i> Descargar PDF
    </a>

    <form method="POST" action="<?= BASE_URL ?>/ordenescompra/enviar/<?= (int)$orden['id'] ?>" class="d-flex gap-2 align-items-end">
        <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
        <div>
            <label class="form-label mb-0 small">Enviar por mail a</label>
            <input type="email" name="email" class="form-control form-control-sm"
                   value="<?= e($orden['proveedor_email'] ?? '') ?>"
                   placeholder="proveedor@email.com" required>
        </div>
        <button type="submit" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-envelope"></i> Enviar OC
        </button>
    </form>
</div>

<?php $adjModulo = 'ORDEN_COMPRA'; $adjDocId = (int)$orden['id'];
      require BASE_PATH . '/app/views/adjuntos/panel.php'; ?>

<?php $cpModulo = 'ORDEN_COMPRA'; $cpDocId = (int)$orden['id'];
      require BASE_PATH . '/app/views/campos_personalizados/panel.php'; ?>

<h5>Detalle</h5>
<div class="table-scroll mt-3">
    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>Tipo</th>
                <th>Nombre</th>
                <th>Pedida</th>
                <th>Recibida</th>
                <th>Faltante</th>
                <th>Unidad</th>
                <th>Precio Unitario</th>
                <th>Subtotal</th>
                <th>IVA</th>
                <th>Moneda</th>
            </tr>
        </thead>
        <tbody>
        <?php
            $total = 0; // inicializacion: sin esto el total queda indefinido si no hay detalle
            $lineasResumen = [];
        ?>
        <?php foreach ($orden['detalle'] as $d): ?>
        <?php
            $tipoLabel = ($d['tipo'] ?? 'materia_prima') === 'producto' ? 'Producto' : 'Materia Prima';
            $tipoClass = ($d['tipo'] ?? 'materia_prima') === 'producto' ? 'info' : 'warning';
        ?>
        <tr>
            <td><span class="badge bg-<?= e($tipoClass) ?>"><?= e($tipoLabel) ?></span></td>
            <td><?= htmlspecialchars($d['nombre']) ?></td>
            <td><?= number_format($d['pedida'], 3,',','.') ?></td>
            <td><?= number_format($d['recibida'], 3,',','.') ?></td>
            <td><?= number_format($d['faltante'], 3,',','.') ?></td>
            <td>
                <?= htmlspecialchars($d['nombre_medida'] ?? $d['id_unidadmedida'] ?? '') ?>
                <?php if (!empty($d['id_unidadcompra']) && !empty($d['nombre_medida_stock']) && (float)($d['factor_conversion'] ?? 0) > 0): ?>
                    <br><small class="text-muted">
                        1 <?= htmlspecialchars($d['nombre_medida'] ?? '') ?> =
                        <?= number_format((float)$d['factor_conversion'], 4, ',', '.') ?>
                        <?= htmlspecialchars($d['nombre_medida_stock']) ?>
                    </small>
                <?php endif; ?>
            </td>
            <td><?= number_format($d['precio_unitario'], 3,',','.') ?></td>
            <?php
                // Subtotal de lo PEDIDO (independiente de lo recibido): siempre visible
                $Subtotal = (float)$d['pedida'] * (float)$d['precio_unitario'];
                $moneda = (string)($d['moneda'] ?? '');
                $alicuotaIva = (float)($d['alicuota_iva'] ?? 0);
                $ivaLinea = round($Subtotal * $alicuotaIva / 100, 2);
                $lineasResumen[] = [
                    'cantidad' => $d['pedida'] ?? 0,
                    'precio' => $d['precio_unitario'] ?? 0,
                    'moneda_codigo' => $d['moneda_codigo'] ?? 'ARS',
                    'alicuota_iva' => $alicuotaIva,
                    'descuento_pct' => $d['descuento_pct'] ?? 0,
                ];
            ?>
            <td class="fw-semibold"><?= number_format($Subtotal, 2,',','.') ?></td>
            <td><?= number_format($ivaLinea, 2,',','.') ?> <small class="text-muted">(<?= number_format($alicuotaIva, 2, ',', '.') ?>%)</small></td>
            <td><?= htmlspecialchars($moneda) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php
            $resumenMonedas = Totalizador::resumenPorMoneda($lineasResumen);
            $mostrarArs = !empty($resumenMonedas['ARS']['presente']);
            $mostrarUsd = !empty($resumenMonedas['USD']['presente']);
            if (!$mostrarArs && !$mostrarUsd) { $mostrarArs = true; }
        ?>
        <?php if ($mostrarArs): ?>
            <tr>
                <th colspan="9" class="text-end">Subtotal ARS:</th>
                <th><?= number_format((float)($resumenMonedas['ARS']['subtotal'] ?? 0), 2, ',', '.') ?></th>
            </tr>
            <tr>
                <th colspan="9" class="text-end">IVA ARS:</th>
                <th><?= number_format((float)($resumenMonedas['ARS']['iva'] ?? 0), 2, ',', '.') ?></th>
            </tr>
            <tr class="table-light">
                <th colspan="9" class="text-end">Total ARS:</th>
                <th class="fw-bold"><?= number_format((float)($resumenMonedas['ARS']['total'] ?? 0), 2, ',', '.') ?></th>
            </tr>
        <?php endif; ?>
        <?php if ($mostrarUsd): ?>
            <tr>
                <th colspan="9" class="text-end">Subtotal USD:</th>
                <th><?= number_format((float)($resumenMonedas['USD']['subtotal'] ?? 0), 2, ',', '.') ?></th>
            </tr>
            <tr>
                <th colspan="9" class="text-end">IVA USD:</th>
                <th><?= number_format((float)($resumenMonedas['USD']['iva'] ?? 0), 2, ',', '.') ?></th>
            </tr>
            <tr class="table-light">
                <th colspan="9" class="text-end">Total USD:</th>
                <th class="fw-bold"><?= number_format((float)($resumenMonedas['USD']['total'] ?? 0), 2, ',', '.') ?></th>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<div class="mt-4 d-flex gap-2">
    <a href="<?= BASE_URL ?>/ordenescompra"
       class="btn btn-secondary">
       Volver
    </a>

    <?php if ($orden['estado'] === 'PENDIENTE'): ?>
        <a href="<?= BASE_URL ?>/ordenescompra/edit/<?= e($orden['id']) ?>"
           class="btn btn-warning">
           Editar
        </a>

        <form method="POST" action="<?= BASE_URL ?>/ordenescompra/aprobar/<?= e($orden['id']) ?>" class="d-inline">
            <input type="hidden" name="csrf_token" value="<?= Csrf::generate() ?>">
            <button type="submit" class="btn btn-success"
                    onclick="return confirm('¿Aprobar esta orden?');">
                Aprobar
            </button>
        </form>
        <form method="POST" action="<?= BASE_URL ?>/ordenescompra/anular/<?= e($orden['id']) ?>" class="d-inline">
            <input type="hidden" name="csrf_token" value="<?= Csrf::generate() ?>">
            <button type="submit" class="btn btn-danger"
                    onclick="return confirm('¿Anular esta orden?');">
                Anular
            </button>
        </form>
    <?php endif; ?>

    <?php if (in_array($orden['estado'], ['APROBADA', 'PARCIAL', 'RECIBIDA'], true)): ?>
        <?php
            // Facturado activo sobre esta OC (por la tabla de relacion)
            $facturadoOc = 0.0;
            foreach ($facturas as $fc) {
                if (($fc['estado'] ?? '') === 'REGISTRADA') {
                    $facturadoOc += (float)($fc['monto_asignado'] ?? $fc['monto_total'] ?? 0);
                }
            }
            $totalOcMostrar = 0.0;
            foreach ($orden['detalle'] as $d) {
                $base = (float)$d['pedida'] * (float)$d['precio_unitario'];
                $totalOcMostrar += $base * (1 + ((float)($d['alicuota_iva'] ?? 0) / 100));
            }
            $ocCubierta = $totalOcMostrar > 0 && $facturadoOc >= $totalOcMostrar - 0.02;
        ?>
        <?php if (!$ocCubierta): ?>
            <a href="<?= BASE_URL ?>/facturascompra/create?oc=<?= e($orden['id']) ?>"
               class="btn btn-outline-primary">
               <i class="bi bi-receipt"></i> Registrar factura
            </a>
        <?php else: ?>
            <span class="badge bg-success align-self-center" title="La OC ya está cubierta por facturas registradas">
                <i class="bi bi-check2-circle"></i> Facturada
            </span>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Facturas de compra de esta OC -->
<?php if (!empty($facturas)): ?>
<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-receipt"></i> Facturas de compra</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-striped align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Factura</th>
                        <th>Fecha</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Saldo</th>
                        <th>Estado</th>
                        <th class="text-center">Acción</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($facturas as $fc): ?>
                    <?php
                        $badgeFc = ($fc['estado'] ?? '') === 'ANULADA' ? 'bg-secondary' : 'bg-success';
                    ?>
                    <tr>
                        <td><?= htmlspecialchars(($fc['tipo_fiscal'] ?? '') !== '' ? $fc['tipo_fiscal'] . ' ' : '') ?><?= htmlspecialchars($fc['numero']) ?></td>
                        <td><?= date('d/m/Y', strtotime($fc['fecha_factura'])) ?></td>
                        <td class="text-end">$ <?= number_format((float)$fc['monto_total'], 2, ',', '.') ?></td>
                        <td class="text-end">$ <?= number_format((float)$fc['saldo'], 2, ',', '.') ?></td>
                        <td><span class="badge <?= e($badgeFc) ?>"><?= htmlspecialchars(FacturaCompra::ESTADOS[$fc['estado']] ?? $fc['estado']) ?></span></td>
                        <td class="text-center">
                            <a href="<?= BASE_URL ?>/facturascompra/show/<?= (int)$fc['id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>