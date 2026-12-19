<div class="d-flex justify-content-between mb-3">
    <h3><i class="bi bi-building"></i> Editar Empresa</h3>
    <a href="<?= BASE_URL ?>/empresa" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-building"></i> Datos de la Empresa</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/empresa/update" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

                    <div class="mb-3">
                        <label for="nombre" class="form-label">Nombre de la Empresa</label>
                        <input type="text" class="form-control" id="nombre"
                               value="<?= htmlspecialchars($tenant['nombre']) ?>" disabled>
                        <small class="text-muted">El nombre no se puede editar desde aqui.</small>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="cuit" class="form-label">CUIT</label>
                            <input type="text" class="form-control" id="cuit" name="cuit"
                                   value="<?= e($empresaConfig['cuit'] ?? '') ?>"
                                   placeholder="20123456789" maxlength="13">
                            <div class="form-text">11 dígitos. Se valida el dígito verificador.</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="responsable" class="form-label">Responsable</label>
                            <input type="text" class="form-control" id="responsable" name="responsable"
                                   value="<?= htmlspecialchars($empresaConfig['responsable'] ?? '') ?>"
                                   placeholder="Nombre del responsable">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= htmlspecialchars($empresaConfig['email'] ?? '') ?>"
                                   placeholder="empresa@ejemplo.com">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="telefono" class="form-label">Telefono</label>
                            <input type="text" class="form-control" id="telefono" name="telefono"
                                   value="<?= htmlspecialchars($empresaConfig['telefono'] ?? '') ?>"
                                   placeholder="011-1234-5678">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="direccion" class="form-label">Direccion</label>
                        <input type="text" class="form-control" id="direccion" name="direccion"
                               value="<?= htmlspecialchars($empresaConfig['direccion'] ?? '') ?>"
                               placeholder="Calle 123, Ciudad, Provincia">
                    </div>

                    <hr>
                    <h6 class="text-primary"><i class="bi bi-receipt"></i> Datos fiscales (ARCA)</h6>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="condicion_iva_id" class="form-label">Condicion frente al IVA</label>
                            <select class="form-select" id="condicion_iva_id" name="condicion_iva_id">
                                <option value="">Sin definir</option>
                                <?php foreach (($condicionesIva ?? []) as $c): ?>
                                    <option value="<?= (int)$c['id'] ?>"
                                        <?= (int)($empresaConfig['condicion_iva_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>>
                                        <?= e($c['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="ingresos_brutos" class="form-label">Ingresos Brutos</label>
                            <input type="text" class="form-control" id="ingresos_brutos" name="ingresos_brutos"
                                   value="<?= e($empresaConfig['ingresos_brutos'] ?? '') ?>"
                                   placeholder="Numero de IIBB">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="inicio_actividades" class="form-label">Inicio de actividades</label>
                            <input type="date" class="form-control" id="inicio_actividades" name="inicio_actividades"
                                   value="<?= e($empresaConfig['inicio_actividades'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="provincia_id" class="form-label">Provincia</label>
                            <select class="form-select" id="provincia_id" name="provincia_id">
                                <option value="">Sin definir</option>
                                <?php foreach (($provincias ?? []) as $p): ?>
                                    <option value="<?= (int)$p['id'] ?>"
                                        <?= (int)($empresaConfig['provincia_id'] ?? -1) === (int)$p['id'] ? 'selected' : '' ?>>
                                        <?= e($p['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="codigo_postal" class="form-label">Codigo postal</label>
                            <input type="text" class="form-control" id="codigo_postal" name="codigo_postal"
                                   value="<?= e($empresaConfig['codigo_postal'] ?? '') ?>" maxlength="10">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="domicilio_fiscal" class="form-label">Domicilio fiscal</label>
                            <input type="text" class="form-control" id="domicilio_fiscal" name="domicilio_fiscal"
                                   value="<?= e($empresaConfig['domicilio_fiscal'] ?? '') ?>"
                                   placeholder="Calle, numero, localidad">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="ambiente_arca" class="form-label">Ambiente ARCA</label>
                            <select class="form-select" id="ambiente_arca" name="ambiente_arca">
                                <option value="HOMOLOGACION" <?= ($empresaConfig['ambiente_arca'] ?? 'HOMOLOGACION') === 'HOMOLOGACION' ? 'selected' : '' ?>>
                                    Homologacion
                                </option>
                                <option value="PRODUCCION" <?= ($empresaConfig['ambiente_arca'] ?? '') === 'PRODUCCION' ? 'selected' : '' ?>>
                                    Produccion
                                </option>
                            </select>
                        </div>
                    </div>


                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <label class="form-label mb-1">Impuestos de venta por defecto</label>
                            <a href="<?= BASE_URL ?>/contabilidad/impuestos" class="small">Administrar catálogo de impuestos</a>
                        </div>
                        <div class="border rounded p-3 bg-light">
                            <input type="hidden" name="impuestos_venta_default_present" value="1">
                            <?php if (empty($impuestosVenta)): ?>
                                <div class="text-muted small">No hay impuestos adicionales activos para ventas. Cree IIBB, tasas municipales, percepciones u otros en el catálogo de impuestos.</div>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($impuestosVenta as $imp): ?>
                                        <?php $impId = (int)$imp['id']; ?>
                                        <div class="col-md-6 mb-2">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox"
                                                       id="imp_default_<?= (int)$impId ?>"
                                                       name="impuestos_venta_default[]"
                                                       value="<?= (int)$impId ?>"
                                                       <?= in_array($impId, array_map('intval', $impuestosVentaDefault ?? []), true) ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="imp_default_<?= (int)$impId ?>">
                                                    <?= e($imp['nombre']) ?>
                                                    <span class="text-muted small">
                                                        (<?= e($imp['tipo'] ?? 'OTRO') ?> · <?= e($imp['ambito'] ?? 'NACIONAL') ?> · <?= number_format((float)$imp['porcentaje'], 2, ',', '.') ?>% · <?= e($imp['modo'] ?? 'AGREGAR') ?>)
                                                    </span>
                                                </label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <small class="text-muted d-block mt-1">
                                Se preseleccionan al crear Presupuestos, Notas de Pedido y Remitos manuales. Si el emisor no discrimina IVA (Monotributo/Exento), las líneas no liquidan IVA. Los documentos históricos conservan los impuestos con los que fueron emitidos.
                            </small>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="logo" class="form-label">Logo de la Empresa</label>
                        <input type="file" class="form-control" id="logo" name="logo"
                               accept="image/jpeg,image/png,image/gif,image/webp">
                        <?php if (!empty($empresaConfig['logo'])): ?>
                            <small class="text-muted">Actual: <?= htmlspecialchars($empresaConfig['logo']) ?></small>
                        <?php endif; ?>
                        <small class="text-muted">Formatos: JPG, PNG, GIF, WebP. Tamano recomendado: 200x200px</small>
                    </div>

                    <hr>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Guardar Cambios
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informacion</h5>
            </div>
            <div class="card-body">
                <p><strong>Base de Datos:</strong> <code><?= htmlspecialchars($tenant['dbname']) ?></code></p>
                <p><strong>Estado:</strong>
                    <?php if ($tenant['activo']): ?>
                        <span class="badge bg-success">Activo</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">Inactivo</span>
                    <?php endif; ?>
                </p>
                <p><strong>Creado:</strong> <?= e($tenant['created_at']) ?></p>

                <?php if (!empty($empresaConfig['logo_file'])): ?>
                    <hr>
                    <p><strong>Logo Actual:</strong></p>
                    <img src="<?= empresaUploadUrl('img_config') ?>/<?= htmlspecialchars($empresaConfig['logo_file']) ?>"
                         alt="Logo" class="img-fluid rounded" style="max-height: 150px;">
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
