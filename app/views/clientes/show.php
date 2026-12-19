<form class="card p-4 col-md-8 mx-auto shadow">
    <h4 class="mb-3"><?= e($title) ?></h4>

    <div class="row g-2 mb-3">
        <div class="col-md-8">
            <label class="form-label small text-muted mb-0">Razón social</label>
            <input class="form-control" value="<?= e($cliente['razon_social'] ?? '') ?>" readonly>
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted mb-0">Condición frente al IVA</label>
            <input class="form-control" value="<?= e(Fiscal::nombreCondicion((int)($cliente['condicion_iva_id'] ?? 0))) ?>" readonly>
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted mb-0"><?= e(Fiscal::nombreTipoDocumento((int)($cliente['tipo_documento'] ?? 0))) ?></label>
            <input class="form-control" value="<?= e($cliente['numero_documento'] ?? $cliente['cuit'] ?? '') ?>" readonly>
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted mb-0">Email</label>
            <input class="form-control" value="<?= e($cliente['email'] ?? '') ?>" readonly>
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted mb-0">Teléfono</label>
            <input class="form-control" value="<?= e($cliente['telefono'] ?? '') ?>" readonly>
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted mb-0">Localidad</label>
            <input class="form-control" value="<?= e($cliente['localidad'] ?? '') ?>" readonly>
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted mb-0">Dirección</label>
            <input class="form-control" value="<?= e($cliente['direccion'] ?? '') ?>" readonly>
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted mb-0">Contacto</label>
            <input class="form-control" value="<?= e($cliente['contacto'] ?? '') ?>" readonly>
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted mb-0">Ingresos Brutos</label>
            <input class="form-control" value="<?= e($cliente['ingresos_brutos'] ?? '') ?>" readonly>
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted mb-0">Jurisdicción IIBB</label>
            <input class="form-control" value="<?= (int)($cliente['jurisdiccion_iibb'] ?? 0) ?>" readonly>
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted mb-0">Es distribuidor</label>
            <input class="form-control" value="<?= e($cliente['es_distribuidor'] ?? '') ?>" readonly>
        </div>
        <div class="col-md-4">
            <label class="form-label small text-muted mb-0">Agente percepción / retención</label>
            <input class="form-control" value="<?= !empty($cliente['agente_percepcion']) ? 'Percepción' : '' ?><?= !empty($cliente['agente_percepcion']) && !empty($cliente['agente_retencion']) ? ' / ' : '' ?><?= !empty($cliente['agente_retencion']) ? 'Retención' : '' ?>" readonly>
        </div>
    </div>

    <label class="form-label small text-muted mb-0">Observaciones generales</label>
    <textarea class="form-control mb-2" readonly><?= e($cliente['observaciones_gral'] ?? '-') ?></textarea>
    <label class="form-label small text-muted mb-0">Observaciones financieras</label>
    <textarea class="form-control mb-3" readonly><?= e($cliente['obs_financieras'] ?? '-') ?></textarea>

    <div class="d-flex justify-content-end">
        <a class="btn btn-secondary me-2" href="<?= BASE_URL ?>/clientes">Volver</a>
    </div>
</form>
