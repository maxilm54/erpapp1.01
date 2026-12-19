<?php
$cliente = $cliente ?? [];
$condicionesIva = $condicionesIva ?? [];
$tiposDocumento = $tiposDocumento ?? [];
$jurisdicciones = $jurisdicciones ?? [];

$condActual = (int)($cliente['condicion_iva_id'] ?? 5);
$tipoDocActual = (int)($cliente['tipo_documento'] ?? 0);
if ($tipoDocActual <= 0) {
    $tipoDocActual = (array_key_exists('id', $cliente) && empty($cliente['cuit'])) ? 99 : 80;
}
$numeroActual = $cliente['numero_documento'] ?? ($cliente['cuit'] ?? '');
$jurActual = (int)($cliente['jurisdiccion_iibb'] ?? 0);
?>
<h4 class="mb-3"><?= e($title) ?></h4>
<form method="POST" class="card p-4 col-md-8 mx-auto shadow">
    <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">

    <h6 class="text-primary border-bottom pb-2 mb-3"><i class="bi bi-person-badge"></i> Datos generales</h6>
    <div class="row g-2 mb-2">
        <div class="col-md-8">
            <label class="form-label">Razón Social *</label>
            <input class="form-control" id="razon_social" name="razon_social"
                   value="<?= e($cliente['razon_social'] ?? '') ?>" required
                   placeholder="Razón Social" maxlength="150">
        </div>
        <div class="col-md-4">
            <label class="form-label">Email</label>
            <input class="form-control" name="email" type="email"
                   value="<?= e($cliente['email'] ?? '') ?>"
                   placeholder="Email">
        </div>
        <div class="col-md-4">
            <label class="form-label">Teléfono</label>
            <input class="form-control" name="telefono"
                   value="<?= e($cliente['telefono'] ?? '') ?>"
                   placeholder="Teléfono">
        </div>
        <div class="col-md-4">
            <label class="form-label">Localidad</label>
            <input class="form-control" name="localidad"
                   value="<?= e($cliente['localidad'] ?? '') ?>"
                   placeholder="Localidad">
        </div>
        <div class="col-md-4">
            <label class="form-label">Dirección</label>
            <input class="form-control" name="direccion"
                   value="<?= e($cliente['direccion'] ?? '') ?>"
                   placeholder="Dirección">
        </div>
        <div class="col-md-4">
            <label class="form-label">Contacto</label>
            <input class="form-control" name="contacto"
                   value="<?= e($cliente['contacto'] ?? '') ?>"
                   placeholder="Contacto">
        </div>
        <div class="col-md-4">
            <label class="form-label">Condición comercial</label>
            <select class="form-select" name="es_distribuidor">
                <option value="Si" <?= (($cliente['es_distribuidor'] ?? '') === 'Si') ? 'selected' : '' ?>>Es Distribuidor</option>
                <option value="No" <?= (($cliente['es_distribuidor'] ?? 'No') === 'No') ? 'selected' : '' ?>>No Es Distribuidor</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Nomenclador</label>
            <input class="form-control" name="nomenclador" maxlength="20"
                   value="<?= e($cliente['nomenclador'] ?? '') ?>"
                   placeholder="Sufijo de código, ej: PIST">
        </div>
    </div>

    <h6 class="text-primary border-bottom pb-2 mb-3 mt-3"><i class="bi bi-receipt"></i> Datos fiscales (ARCA)</h6>
    <div class="row g-2 mb-2">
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
            <div class="form-text">Define si corresponde Factura A, B o C y si lleva leyenda de monotributo.</div>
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
            <button type="button" class="btn btn-sm btn-outline-primary mt-1 w-100" id="btnConsultarCuit">
                <i class="bi bi-search"></i> Consultar CUIT (IDFiscal)
            </button>
        </div>
        <div class="col-md-4">
            <label class="form-label">Ingresos Brutos</label>
            <input class="form-control" name="ingresos_brutos"
                   value="<?= e($cliente['ingresos_brutos'] ?? '') ?>"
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
                    <input class="form-check-input" type="checkbox" name="agente_percepcion" value="1" id="agentePercepcion"
                           <?= !empty($cliente['agente_percepcion']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="agentePercepcion">Agente de percepción</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="agente_retencion" value="1" id="agenteRetencion"
                           <?= !empty($cliente['agente_retencion']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="agenteRetencion">Agente de retención</label>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div id="consultaCuitMsg" class="small"></div>
        </div>
    </div>

    <h6 class="text-primary border-bottom pb-2 mb-3 mt-3"><i class="bi bi-journal-text"></i> Observaciones</h6>
    <textarea name="observaciones_gral" class="form-control mb-2" placeholder="Observaciones Generales del cliente"><?= e($cliente['observaciones_gral'] ?? '') ?></textarea>
    <textarea name="obs_financieras" class="form-control mb-3" placeholder="Observaciones Financieras del cliente"><?= e($cliente['obs_financieras'] ?? '') ?></textarea>

    <div class="d-flex justify-content-end">
        <a class="btn btn-secondary me-2" href="<?= BASE_URL ?>/clientes">Volver</a>
        <button class="btn btn-success"><i class="bi bi-save"></i> Guardar</button>
    </div>
</form>
<script>
(function () {
    const btn = document.getElementById('btnConsultarCuit');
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
            const r = await fetch(`<?= BASE_URL ?>/clientes/consultar-cuit?cuit=${encodeURIComponent(cuit)}`, {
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
