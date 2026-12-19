<?php
$empresa = $empresa ?? [];
$faltantes = $faltantes ?? [];
$puntosVenta = $puntosVenta ?? [];
$credenciales = $credenciales ?? null;
$regimenes = $regimenes ?? [];
$jurisdicciones = $jurisdicciones ?? [];
$csrf = $csrf ?? Csrf::generate();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0"><i class="bi bi-gear"></i> Configuración fiscal ARCA</h4>
        <small class="text-muted">Datos de la empresa, puntos de venta y credenciales WSAA/WSFEv1.</small>
    </div>
    <a href="<?= BASE_URL ?>/fiscal" class="btn btn-secondary btn-sm">Volver</a>
</div>

<div class="card mb-3">
    <div class="card-header bg-primary text-white"><h6 class="mb-0">Datos fiscales de la empresa</h6></div>
    <div class="card-body">
        <?php if (!empty($faltantes)): ?>
            <div class="alert alert-warning mb-3">
                Faltan: <strong><?= e(implode(', ', $faltantes)) ?></strong>.
                <a href="<?= BASE_URL ?>/empresa/edit" class="alert-link">Editar Mi Empresa</a>.
            </div>
        <?php else: ?>
            <div class="alert alert-success mb-3">Datos fiscales completos para facturar.</div>
        <?php endif; ?>
        <table class="table table-sm mb-0">
            <tr><th style="width:220px;">Razón social</th><td><?= e($empresa['nombre'] ?? '') ?></td></tr>
            <tr><th>CUIT</th><td><?= e($empresa['cuit'] ?? '') ?></td></tr>
            <tr><th>Condición frente al IVA</th><td><?= e(Fiscal::nombreCondicion((int)($empresa['condicion_iva_id'] ?? 0))) ?></td></tr>
            <tr><th>Domicilio fiscal</th><td><?= e($empresa['domicilio_fiscal'] ?? '') ?></td></tr>
            <tr><th>Ingresos Brutos</th><td><?= e($empresa['ingresos_brutos'] ?? '') ?></td></tr>
            <tr><th>Inicio de actividades</th><td><?= e($empresa['inicio_actividades'] ?? '') ?></td></tr>
            <tr><th>Ambiente ARCA</th><td><?= e($empresa['ambiente_arca'] ?? 'HOMOLOGACION') ?></td></tr>
        </table>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><h6 class="mb-0">Puntos de venta</h6></div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light"><tr><th>Número</th><th>Descripción</th><th>Tipo</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody>
            <?php if (empty($puntosVenta)): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">No hay puntos de venta.</td></tr>
            <?php else: ?>
                <?php foreach ($puntosVenta as $pv): ?>
                    <tr>
                        <td><strong><?= e(str_pad((string)$pv['numero'], 4, '0', STR_PAD_LEFT)) ?></strong></td>
                        <td><?= e($pv['descripcion'] ?? '') ?></td>
                        <td><?= e($pv['tipo'] ?? '') ?></td>
                        <td>
                            <span class="badge bg-<?= !empty($pv['activo']) ? 'success' : 'secondary' ?>"><?= !empty($pv['activo']) ? 'Activo' : 'Inactivo' ?></span>
                        </td>
                        <td>
                            <form method="POST" action="<?= BASE_URL ?>/fiscal/puntoVentaToggle/<?= (int)$pv['id'] ?>" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <button class="btn btn-sm btn-outline-secondary"><?= !empty($pv['activo']) ? 'Desactivar' : 'Activar' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top">
        <h6>Nuevo punto de venta</h6>
        <form method="POST" action="<?= BASE_URL ?>/fiscal/puntoVentaSave" class="row g-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <div class="col-md-2">
                <label class="form-label">Número *</label>
                <input type="number" name="numero" class="form-control" min="1" max="99999" required placeholder="0001">
            </div>
            <div class="col-md-6">
                <label class="form-label">Descripción</label>
                <input type="text" name="descripcion" class="form-control" maxlength="100" placeholder="Casa central / Web service">
            </div>
            <div class="col-md-2">
                <label class="form-label">Tipo</label>
                <select name="tipo" class="form-select">
                    <option value="ELECTRONICO">Electrónico (WS)</option>
                    <option value="WEB">Web</option>
                    <option value="CONTROLADOR_FISCAL">Controlador fiscal</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-success w-100"><i class="bi bi-plus-lg"></i> Agregar</button>
            </div>
            <div class="col-12 form-text">El número debe coincidir exactamente con el punto de venta habilitado en ARCA para el CUIT de la empresa.</div>
        </form>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Régimenes de retención y percepción</h6>
        <span class="small text-muted">Alícuotas y mínimos usados al pagar órdenes de pago</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light"><tr><th>Código</th><th>Nombre</th><th>Tipo</th><th>Jurisdicción</th><th class="text-end">Alícuota %</th><th class="text-end">Mínimo</th><th>Base</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php if (empty($regimenes)): ?>
                <tr><td colspan="9" class="text-center text-muted py-3">No hay regímenes cargados.</td></tr>
            <?php else: ?>
                <?php foreach ($regimenes as $r): ?>
                    <tr>
                        <td><code><?= e($r['codigo']) ?></code></td>
                        <td><?= e($r['nombre']) ?></td>
                        <td><?= e($r['tipo']) ?></td>
                        <td><?= e($r['jurisdiccion_nombre'] ?? '-') ?></td>
                        <td class="text-end"><?= number_format((float)$r['alicuota'], 3, ',', '.') ?></td>
                        <td class="text-end"><?= number_format((float)$r['minimo_no_imponible'], 2, ',', '.') ?></td>
                        <td><?= e($r['base_calculo'] ?? '') ?></td>
                        <td><span class="badge bg-<?= !empty($r['activo']) ? 'success' : 'secondary' ?>"><?= !empty($r['activo']) ? 'Activo' : 'Inactivo' ?></span></td>
                        <td>
                            <form method="POST" action="<?= BASE_URL ?>/fiscal/regimenToggle/<?= (int)$r['id'] ?>" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <button class="btn btn-sm btn-outline-secondary"><?= !empty($r['activo']) ? 'Desactivar' : 'Activar' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body border-top">
        <h6>Nuevo régimen</h6>
        <form method="POST" action="<?= BASE_URL ?>/fiscal/regimenSave" class="row g-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <div class="col-md-2">
                <label class="form-label small">Código *</label>
                <input type="text" name="codigo" class="form-control form-control-sm" required maxlength="30" placeholder="IIBB_CABA">
            </div>
            <div class="col-md-3">
                <label class="form-label small">Nombre *</label>
                <input type="text" name="nombre" class="form-control form-control-sm" required maxlength="150" placeholder="Retención IIBB CABA">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Tipo *</label>
                <select name="tipo" class="form-select form-select-sm">
                    <option value="GANANCIAS">Ganancias</option>
                    <option value="IVA">IVA</option>
                    <option value="IIBB">IIBB</option>
                    <option value="SUSS">SUSS</option>
                    <option value="PERCEPCION">Percepción</option>
                    <option value="OTRO">Otro</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Jurisdicción</label>
                <select name="jurisdiccion_id" class="form-select form-select-sm">
                    <option value="">Sin definir</option>
                    <?php foreach ($jurisdicciones as $jid => $jnombre): ?>
                        <option value="<?= (int)$jid ?>"><?= e($jnombre) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label small">Alíc. %</label>
                <input type="number" step="0.001" min="0" max="100" name="alicuota" class="form-control form-control-sm" value="0">
            </div>
            <div class="col-md-1">
                <label class="form-label small">Mínimo</label>
                <input type="number" step="0.01" min="0" name="minimo_no_imponible" class="form-control form-control-sm" value="0">
            </div>
            <div class="col-md-1">
                <button class="btn btn-success btn-sm w-100"><i class="bi bi-plus-lg"></i></button>
            </div>
        </form>
        <div class="form-text mt-1">El importe de cada retención se calcula sobre la base menos el mínimo no imponible, y puede ajustarse manualmente al pagar la orden.</div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><h6 class="mb-0">Credenciales ARCA (WSAA / WSFEv1)</h6></div>
    <div class="card-body">
        <div class="alert alert-light border">
            <strong>Estado:</strong>
            <?php if ($credenciales && !empty($credenciales['activo'])): ?>
                <span class="badge bg-success">Configurado</span>
                Ambiente <strong><?= e($credenciales['ambiente'] ?? '') ?></strong>, CUIT <strong><?= e($credenciales['cuit'] ?? '') ?></strong>.
                Certificado: <code><?= e(basename((string)($credenciales['certificado_path'] ?? ''))) ?></code>,
                Clave: <code><?= e(basename((string)($credenciales['clave_path'] ?? ''))) ?></code>.
            <?php else: ?>
                <span class="badge bg-secondary">No configurado</span>
                Los comprobantes quedan PENDIENTES de CAE hasta configurar o registrar el CAE manualmente.
            <?php endif; ?>
        </div>
        <form method="POST" action="<?= BASE_URL ?>/fiscal/arcaSave" enctype="multipart/form-data" class="row g-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <div class="col-md-3">
                <label class="form-label">Ambiente *</label>
                <select name="ambiente" class="form-select">
                    <option value="HOMOLOGACION" <?= ($credenciales['ambiente'] ?? '') === 'HOMOLOGACION' ? 'selected' : '' ?>>Homologación</option>
                    <option value="PRODUCCION" <?= ($credenciales['ambiente'] ?? '') === 'PRODUCCION' ? 'selected' : '' ?>>Producción</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">CUIT *</label>
                <input type="text" name="cuit" class="form-control" maxlength="13" required
                       value="<?= e($credenciales['cuit'] ?? ($empresa['cuit'] ?? '')) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Certificado (.crt/.pem)</label>
                <input type="file" name="certificado" class="form-control" accept=".crt,.pem,.cer">
            </div>
            <div class="col-md-3">
                <label class="form-label">Clave privada (.key/.pem)</label>
                <input type="file" name="clave" class="form-control" accept=".key,.pem">
            </div>
            <div class="col-md-3">
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="activo" value="1" id="arcaActivo"
                           <?= ($credenciales && !empty($credenciales['activo'])) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="arcaActivo">Habilitar emisión electrónica</label>
                </div>
            </div>
            <div class="col-md-3">
                <button class="btn btn-primary w-100"><i class="bi bi-save"></i> Guardar credenciales</button>
            </div>
            <div class="col-12 form-text">
                Los archivos se guardan en <code>storage/empresa_{tenant}/arca/</code> (fuera del webroot y bloqueado por <code>storage/.htaccess</code>). Nunca se muestran ni registran en logs.
            </div>
        </form>
    </div>
</div>
