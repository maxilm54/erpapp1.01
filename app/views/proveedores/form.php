<?php
$proveedor = $proveedor ?? [];
$condicionesIva = $condicionesIva ?? [];
$tiposDocumento = $tiposDocumento ?? [];
$jurisdicciones = $jurisdicciones ?? [];

$condActual = (int)($proveedor['condicion_iva_id'] ?? 1);
$tipoDocActual = (int)($proveedor['tipo_documento'] ?? 0);
if ($tipoDocActual <= 0) {
    $tipoDocActual = (array_key_exists('id', $proveedor) && empty($proveedor['cuit'])) ? 99 : 80;
}
$numeroActual = $proveedor['numero_documento'] ?? ($proveedor['cuit'] ?? '');
$jurActual = (int)($proveedor['jurisdiccion_iibb'] ?? 0);
$rubroActual = trim((string)($proveedor['rubro'] ?? ''));
$rubros = ['Mani', 'Envases', 'Etiquetas', 'Maquinas', 'Suplementos', 'Limpieza', 'Servicios', 'Otros'];
if ($rubroActual !== '' && !in_array($rubroActual, $rubros, true)) {
    $rubros[] = $rubroActual;
}
?>
<h3 class="mb-3"><?= e($title) ?></h3>

<form method="POST" class="card p-4 col-lg-8 mx-auto">
    <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">

    <h6 class="text-primary border-bottom pb-2 mb-3"><i class="bi bi-person-badge"></i> Datos generales</h6>
    <div class="row g-2 mb-2">
        <div class="col-md-8">
            <label class="form-label">Razón Social *</label>
            <input type="text" name="razon_social" id="razon_social" class="form-control" required maxlength="150"
                   value="<?= e($proveedor['razon_social'] ?? '') ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">Rubro</label>
            <select name="rubro" class="form-select">
                <?php foreach ($rubros as $rubro): ?>
                    <option value="<?= e($rubro) ?>" <?= $rubroActual === $rubro ? 'selected' : '' ?>><?= e($rubro) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control"
                   value="<?= e($proveedor['email'] ?? '') ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">Teléfono</label>
            <input type="text" name="telefono" class="form-control"
                   value="<?= e($proveedor['telefono'] ?? '') ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">Contacto</label>
            <input type="text" name="contacto" class="form-control"
                   value="<?= e($proveedor['contacto'] ?? '') ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label">Localidad</label>
            <input type="text" name="localidad" class="form-control"
                   value="<?= e($proveedor['localidad'] ?? '') ?>">
        </div>
        <div class="col-md-8">
            <label class="form-label">Dirección</label>
            <input type="text" name="direccion" class="form-control"
                   value="<?= e($proveedor['direccion'] ?? '') ?>">
        </div>
        <div class="col-md-12">
            <label class="form-label">Observaciones</label>
            <textarea name="observaciones_gral" class="form-control" rows="2"><?= e($proveedor['observaciones_gral'] ?? '') ?></textarea>
        </div>
    </div>

    <h6 class="text-primary border-bottom pb-2 mb-3 mt-3"><i class="bi bi-receipt"></i> Datos fiscales (ARCA)</h6>
    <div class="row g-2 mb-3">
        <div class="col-md-6">
            <label class="form-label">Condición frente al IVA *</label>
            <select class="form-select" id="condicion_iva_id" name="condicion_iva_id" required>
                <option value="">Seleccione...</option>
                <?php foreach ($condicionesIva as $id => $nombre): ?>
                    <option value="<?= (int)$id ?>" <?= $condActual === (int)$id ? 'selected' : '' ?>>
                        <?= e($nombre) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-text">Se usa para validar la letra de las facturas de compra recibidas.</div>
        </div>
        <div class="col-md-3">
            <label class="form-label">Tipo de documento *</label>
            <select class="form-select" id="tipo_documento" name="tipo_documento" required>
                <?php foreach ($tiposDocumento as $id => $nombre): ?>
                    <option value="<?= (int)$id ?>" <?= $tipoDocActual === (int)$id ? 'selected' : '' ?>>
                        <?= e($nombre) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Número de documento *</label>
            <input class="form-control" id="numero_documento" name="numero_documento"
                   value="<?= e($numeroActual) ?>"
                   placeholder="CUIT/CUIL/DNI sin guiones" maxlength="20">
            <button type="button" class="btn btn-sm btn-outline-primary mt-1 w-100" id="btnConsultarCuitProv">
                <i class="bi bi-search"></i> Consultar CUIT (IDFiscal)
            </button>
        </div>
        <div class="col-md-4">
            <label class="form-label">Ingresos Brutos</label>
            <input class="form-control" name="ingresos_brutos"
                   value="<?= e($proveedor['ingresos_brutos'] ?? '') ?>"
                   placeholder="Número de IIBB" maxlength="30">
        </div>
        <div class="col-md-4">
            <label class="form-label">Jurisdicción IIBB</label>
            <select class="form-select" name="jurisdiccion_iibb">
                <option value="">Sin definir</option>
                <?php foreach ($jurisdicciones as $id => $nombre): ?>
                    <option value="<?= (int)$id ?>" <?= $jurActual === (int)$id ? 'selected' : '' ?>>
                        <?= e($nombre) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 d-flex align-items-end">
            <div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="agente_percepcion" value="1" id="provAgentePercepcion"
                           <?= !empty($proveedor['agente_percepcion']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="provAgentePercepcion">Agente de percepción</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="agente_retencion" value="1" id="provAgenteRetencion"
                           <?= !empty($proveedor['agente_retencion']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="provAgenteRetencion">Agente de retención</label>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div id="consultaCuitMsg" class="small"></div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
        <a href="<?= BASE_URL ?>/proveedores" class="btn btn-secondary">Volver</a>
        <button class="btn btn-success"><i class="bi bi-save"></i> Guardar</button>
    </div>
</form>
<script>
(function () {
    const btn = document.getElementById('btnConsultarCuitProv');
    const input = document.getElementById('numero_documento');
    const msg = document.getElementById('consultaCuitMsg');
    if (!btn || !input) return;
    btn.addEventListener('click', async function () {
        const cuit = (input.value || '').replace(/\D+/g, '');
        if (cuit.length !== 11) {
            msg.className = 'small text-danger';
            msg.textContent = 'Ingrese un CUIT/CUIL de 11 dígitos para consultar.';
            return;
        }
        btn.disabled = true;
        msg.className = 'small text-muted';
        msg.textContent = 'Consultando padrón...';
        try {
            const r = await fetch(`<?= BASE_URL ?>/proveedores/consultar-cuit?cuit=${encodeURIComponent(cuit)}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await r.json();
            if (!data.ok) {
                msg.className = 'small text-danger';
                msg.textContent = data.error || 'No se pudo consultar el CUIT.';
                return;
            }
            const d = data.data;
            const razon = document.getElementById('razon_social');
            if (razon && d.denominacion) razon.value = d.denominacion;
            const cond = document.getElementById('condicion_iva_id');
            if (cond && d.condicion_iva_id) {
                cond.value = String(d.condicion_iva_id);
                cond.dispatchEvent(new Event('change'));
            }
            const tipoDoc = document.getElementById('tipo_documento');
            if (tipoDoc && d.tipo_documento) tipoDoc.value = String(d.tipo_documento);
            input.value = d.cuit || cuit;
            msg.className = 'small text-success';
            msg.textContent = `Datos cargados: ${d.denominacion || ''} — ${d.condicion_iva_nombre || ''}`
                + (d.tipo_persona ? ` (${d.tipo_persona})` : '')
                + (data.cache ? ' [caché]' : '') + '.';
        } catch (e) {
            msg.className = 'small text-danger';
            msg.textContent = 'Error consultando el padrón: ' + e.message;
        } finally {
            btn.disabled = false;
        }
    });
})();
</script>
