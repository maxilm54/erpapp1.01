<?php
require_once BASE_PATH . '/app/helpers/FiscalVenta.php';
$fiscalModulo = $fiscalModulo ?? 'DOCUMENTO';
$fiscalDocId = (int)($fiscalDocId ?? 0);
$fiscalOrigenModulo = $fiscalOrigenModulo ?? null;
$fiscalOrigenId = (int)($fiscalOrigenId ?? 0);
$fiscalSoloLectura = !empty($fiscalSoloLectura);
$ctxFiscal = FiscalVenta::contextoEmisor();
$impuestosFiscales = FiscalVenta::impuestosDisponibles(true);
if (!isset($fiscalSeleccionados)) {
    if ($fiscalOrigenModulo && $fiscalOrigenId > 0) {
        $fiscalSeleccionados = FiscalVenta::idsSeleccionados($fiscalOrigenModulo, $fiscalOrigenId);
    } elseif ($fiscalDocId > 0) {
        $fiscalSeleccionados = FiscalVenta::idsSeleccionados($fiscalModulo, $fiscalDocId);
    } else {
        $fiscalSeleccionados = FiscalVenta::idsDefaultVenta();
    }
}
$fiscalSeleccionados = array_map('intval', (array)($fiscalSeleccionados ?? []));
?>
<div id="fiscal_venta_selector"
     class="border rounded bg-light p-3 mb-3"
     data-discrimina-iva="<?= !empty($ctxFiscal['discrimina_iva']) ? '1' : '0' ?>">
    <input type="hidden" name="impuestos_venta_present" value="1">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <strong><i class="bi bi-receipt-cutoff"></i> Impuestos de venta</strong>
        <span class="badge <?= !empty($ctxFiscal['discrimina_iva']) ? 'bg-primary' : 'bg-warning text-dark' ?>">
            <?= !empty($ctxFiscal['discrimina_iva']) ? 'Discrimina IVA' : 'No discrimina IVA' ?>
        </span>
    </div>
    <?php if (empty($ctxFiscal['discrimina_iva'])): ?>
        <div class="alert alert-warning py-2 small mb-2">
            Condición del emisor: <strong><?= e($ctxFiscal['condicion_iva_nombre'] ?? 'No responsable / Monotributo / Exento') ?></strong>.
            Las líneas no liquidan IVA; los precios se muestran por su importe total.
        </div>
    <?php endif; ?>
    <?php if (!empty($fiscalSoloLectura)): ?>
        <div class="alert alert-info py-2 small mb-2">
            Los impuestos se heredan del documento de origen y quedan bloqueados en el snapshot histórico.
        </div>
    <?php endif; ?>
    <?php if (empty($impuestosFiscales)): ?>
        <div class="text-muted small mb-1">
            No hay impuestos adicionales activos para ventas. Configure IIBB, tasas municipales, percepciones u otros en
            <a href="<?= BASE_URL ?>/contabilidad/impuestos">Impuestos</a>.
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($impuestosFiscales as $imp): ?>
                <?php
                    $impId = (int)$imp['id'];
                    $checked = in_array($impId, $fiscalSeleccionados, true);
                    $modo = strtoupper((string)($imp['modo'] ?? 'AGREGAR'));
                    $sobre = strtoupper((string)($imp['sobre'] ?? 'NETO'));
                    $ambito = strtoupper((string)($imp['ambito'] ?? 'NACIONAL'));
                ?>
                <div class="col-md-6 mb-1">
                    <div class="form-check">
                        <input class="form-check-input fiscal-impuesto-check"
                               type="checkbox"
                               id="fiscal_imp_<?= e($fiscalModulo) ?>_<?= (int)$impId ?>"
                               name="impuestos_venta[]"
                               value="<?= (int)$impId ?>"
                               data-porcentaje="<?= e((string)$imp['porcentaje']) ?>"
                               data-sobre="<?= e($sobre) ?>"
                               data-modo="<?= e($modo) ?>"
                               data-ambito="<?= e($ambito) ?>"
                               data-base-minima="<?= e((string)($imp['base_minima'] ?? '0')) ?>"
                               <?= $checked ? 'checked' : '' ?>
                               <?= $fiscalSoloLectura ? 'disabled' : '' ?>>
                        <label class="form-check-label small" for="fiscal_imp_<?= e($fiscalModulo) ?>_<?= (int)$impId ?>">
                            <?= e($imp['nombre']) ?>
                            <span class="text-muted">
                                (<?= e($imp['tipo'] ?? 'OTRO') ?>, <?= e($ambito) ?>, <?= number_format((float)$imp['porcentaje'], 2, ',', '.') ?>%,
                                <?= e($sobre) ?>, <?= $modo === 'INCLUIDO' ? 'incluido' : 'agregar' ?>)
                            </span>
                        </label>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <small class="text-muted d-block mt-1">
        Los impuestos marcados se guardan como snapshot en el documento y no cambian al modificar el catálogo o las preferencias.
    </small>
</div>
