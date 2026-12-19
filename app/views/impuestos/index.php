<div class="d-flex justify-content-between align-items-center mb-3">
    <h3><i class="bi bi-receipt"></i> <?= e($title) ?></h3>
    <button class="btn btn-primary" onclick="abrirModal()">
        <i class="bi bi-plus-lg"></i> Nuevo Impuesto
    </button>
</div>

<!-- Tabla de impuestos -->
<div class="table-responsive">
<table class="table table-striped table-hover">
    <thead class="table-dark">
        <tr>
            <th>#</th>
            <th>Nombre</th>
            <th>Código</th>
            <th>Tipo</th>
            <th>Ámbito</th>
            <th>Modo</th>
            <th>%</th>
            <th>Aplica</th>
            <th>Orden</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($impuestos as $imp): ?>
        <tr>
            <td><?= (int)$imp['id'] ?></td>
            <td><?= e($imp['nombre']) ?></td>
            <td><code><?= e($imp['codigo']) ?></code></td>
            <td><span class="badge bg-info text-dark"><?= e($imp['tipo'] ?? 'IVA') ?></span></td>
            <td><?= e($imp['ambito'] ?? 'NACIONAL') ?></td>
            <td><?= e($imp['modo'] ?? 'AGREGAR') ?></td>
            <td class="fw-bold"><?= number_format((float)$imp['porcentaje'], 2, ',', '.') ?>%</td>
            <td>
                <?php if ((int)($imp['aplica_venta'] ?? 0) === 1): ?><span class="badge bg-success">V</span><?php endif; ?>
                <?php if ((int)($imp['aplica_compra'] ?? 0) === 1): ?><span class="badge bg-primary">C</span><?php endif; ?>
            </td>
            <td><?= (int)($imp['orden'] ?? 0) ?></td>
            <td>
                <span class="badge <?= $imp['activo'] ? 'bg-success' : 'bg-secondary' ?>">
                    <?= $imp['activo'] ? 'Activo' : 'Inactivo' ?>
                </span>
            </td>
            <td>
                <button class="btn btn-sm btn-outline-primary" onclick="editar(<?= js($imp) ?>)">
                    <i class="bi bi-pencil"></i>
                </button>
                <form method="POST" action="<?= BASE_URL ?>/contabilidad/impuestos/toggle/<?= (int)$imp['id'] ?>" class="d-inline"
                      onsubmit="return confirm('¿Cambiar estado?')">
                    <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
                    <button type="submit" class="btn btn-sm btn-outline-<?= $imp['activo'] ? 'warning' : 'success' ?>">
                        <i class="bi bi-<?= $imp['activo'] ? 'pause' : 'play' ?>"></i>
                    </button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($impuestos)): ?>
        <tr>
            <td colspan="11" class="text-center text-muted py-4">
                No hay impuestos configurados.
            </td>
        </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

<!-- Info -->
<div class="card bg-light mt-3">
    <div class="card-body py-2">
        <small class="text-muted">
            <i class="bi bi-info-circle"></i>
            Los impuestos de tipo IVA se usan para el catálogo de alícuotas. Los demás tipos (IIBB, municipal, percepciones, internos u otros) pueden seleccionarse por documento en Presupuestos, Notas de Pedido y Remitos según la condición fiscal del emisor.
            Modo <strong>AGREGAR</strong> suma el impuesto al total; <strong>INCLUIDO</strong> solo lo informa porque ya está incluido en el precio.
        </small>
    </div>
</div>

<!-- Modal ABM -->
<div class="modal fade" id="modalImpuesto" tabindex="-1">
<div class="modal-dialog modal-lg">
<div class="modal-content">
    <form method="POST" action="<?= BASE_URL ?>/contabilidad/impuestos/save" id="formImpuesto">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" id="imp_id" name="id" value="">

        <div class="modal-header">
            <h5 class="modal-title" id="modalTitle">Nuevo Impuesto</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="imp_nombre" class="form-label">Nombre *</label>
                    <input type="text" id="imp_nombre" name="nombre" class="form-control" required
                           placeholder="Ej: IVA 21%, Exento, IIBB Córdoba, Tasa municipal">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="imp_codigo" class="form-label">Código *</label>
                    <input type="text" id="imp_codigo" name="codigo" class="form-control" required
                           placeholder="Ej: IVA21" style="text-transform: uppercase;">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="imp_porcentaje" class="form-label">Porcentaje (%) *</label>
                    <input type="number" id="imp_porcentaje" name="porcentaje" class="form-control"
                           step="0.001" min="0" max="100" required value="0">
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="imp_tipo" class="form-label">Tipo *</label>
                    <select id="imp_tipo" name="tipo" class="form-select">
                        <option value="IVA">IVA</option>
                        <option value="PERCEPCION_IVA">Percepción IVA</option>
                        <option value="PERCEPCION_IIBB">Percepción IIBB</option>
                        <option value="IIBB">IIBB</option>
                        <option value="IMPUESTO_INTERNO">Impuesto interno</option>
                        <option value="MUNICIPAL">Municipal</option>
                        <option value="OTRO">Otro</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="imp_ambito" class="form-label">Ámbito *</label>
                    <select id="imp_ambito" name="ambito" class="form-select">
                        <option value="NACIONAL">Nacional</option>
                        <option value="PROVINCIAL">Provincial</option>
                        <option value="MUNICIPAL">Municipal</option>
                        <option value="OTRO">Otro</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="imp_modo" class="form-label">Modo de aplicación *</label>
                    <select id="imp_modo" name="modo" class="form-select">
                        <option value="AGREGAR">Agregar al total</option>
                        <option value="INCLUIDO">Incluido en el precio (informativo)</option>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="imp_sobre" class="form-label">Base de cálculo</label>
                    <select id="imp_sobre" name="sobre" class="form-select">
                        <option value="NETO">Neto (subtotal)</option>
                        <option value="TOTAL">Total (neto + IVA)</option>
                        <option value="GRAVADO">Total gravado</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="imp_codigo_afip" class="form-label">Código tributo ARCA/AFIP</label>
                    <input type="number" id="imp_codigo_afip" name="codigo_afip" class="form-control" min="0" step="1"
                           placeholder="Opcional">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="imp_codigo_afip_iva" class="form-label">Código IVA ARCA/AFIP</label>
                    <input type="number" id="imp_codigo_afip_iva" name="codigo_afip_iva" class="form-control" min="0" step="1"
                           placeholder="Opcional">
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="imp_jurisdiccion_id" class="form-label">Jurisdicción IIBB (ID)</label>
                    <input type="number" id="imp_jurisdiccion_id" name="jurisdiccion_id" class="form-control" min="0" step="1"
                           placeholder="Opcional">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="imp_base_minima" class="form-label">Base mínima (ARS)</label>
                    <input type="number" id="imp_base_minima" name="base_minima" class="form-control" min="0" step="0.01" value="0">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="imp_orden" class="form-label">Orden</label>
                    <input type="number" id="imp_orden" name="orden" class="form-control" step="1" value="0">
                </div>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" id="imp_aplica_venta" name="aplica_venta" value="1" checked>
                <label class="form-check-label" for="imp_aplica_venta">Aplica en ventas</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" id="imp_aplica_compra" name="aplica_compra" value="1" checked>
                <label class="form-check-label" for="imp_aplica_compra">Aplica en compras</label>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg"></i> Guardar
            </button>
        </div>
    </form>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function abrirModal() {
    document.getElementById('imp_id').value = '';
    document.getElementById('imp_nombre').value = '';
    document.getElementById('imp_codigo').value = '';
    document.getElementById('imp_porcentaje').value = '0';
    document.getElementById('imp_tipo').value = 'IVA';
    document.getElementById('imp_ambito').value = 'NACIONAL';
    document.getElementById('imp_modo').value = 'AGREGAR';
    document.getElementById('imp_sobre').value = 'NETO';
    document.getElementById('imp_codigo_afip').value = '';
    document.getElementById('imp_codigo_afip_iva').value = '';
    document.getElementById('imp_jurisdiccion_id').value = '';
    document.getElementById('imp_base_minima').value = '0';
    document.getElementById('imp_orden').value = '0';
    document.getElementById('imp_aplica_venta').checked = true;
    document.getElementById('imp_aplica_compra').checked = true;
    document.getElementById('modalTitle').textContent = 'Nuevo Impuesto';
    new bootstrap.Modal(document.getElementById('modalImpuesto')).show();
}

function editar(imp) {
    document.getElementById('imp_id').value = imp.id;
    document.getElementById('imp_nombre').value = imp.nombre;
    document.getElementById('imp_codigo').value = imp.codigo;
    document.getElementById('imp_porcentaje').value = imp.porcentaje;
    document.getElementById('imp_tipo').value = imp.tipo || 'IVA';
    document.getElementById('imp_ambito').value = imp.ambito || 'NACIONAL';
    document.getElementById('imp_modo').value = imp.modo || 'AGREGAR';
    document.getElementById('imp_sobre').value = imp.sobre || 'NETO';
    document.getElementById('imp_codigo_afip').value = imp.codigo_afip || '';
    document.getElementById('imp_codigo_afip_iva').value = imp.codigo_afip_iva || '';
    document.getElementById('imp_jurisdiccion_id').value = imp.jurisdiccion_id || '';
    document.getElementById('imp_base_minima').value = imp.base_minima || '0';
    document.getElementById('imp_orden').value = imp.orden || '0';
    document.getElementById('imp_aplica_venta').checked = String(imp.aplica_venta) === '1';
    document.getElementById('imp_aplica_compra').checked = String(imp.aplica_compra) === '1';
    document.getElementById('modalTitle').textContent = 'Editar Impuesto #' + imp.id;
    new bootstrap.Modal(document.getElementById('modalImpuesto')).show();
}
</script>
