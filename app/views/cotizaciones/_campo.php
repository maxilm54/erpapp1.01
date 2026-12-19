<?php
$cotizacionInputName = $cotizacionInputName ?? 'cotizacion_documento';
$cotizacionInputId = $cotizacionInputId ?? $cotizacionInputName;
$cotizacionValor = $cotizacionActual['valor'] ?? '1';
?>
<div class="card border-primary mb-3">
    <div class="card-body py-2">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label mb-1" for="<?= e($cotizacionInputId) ?>">
                    <i class="bi bi-currency-dollar"></i> Cotización del dólar
                </label>
                <div class="input-group">
                    <input type="number" step="0.000001" min="0.000001"
                           name="<?= e($cotizacionInputName) ?>"
                           id="<?= e($cotizacionInputId) ?>"
                           class="form-control"
                           value="<?= e((string)$cotizacionValor) ?>">
                    <button type="button" class="btn btn-outline-info fw-bold"
                            data-bs-toggle="modal" data-bs-target="#modalCotizacionesRecientes"
                            title="Ver últimas cotizaciones" aria-label="Ver últimas cotizaciones">!</button>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/_modal.php'; ?>
