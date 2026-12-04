<?php if ($preview === null): ?>

<div class="card p-4 shadow col-md-8 mx-auto">
    <h4><i class="bi bi-upload"></i> <?= e($title) ?></h4>
    <p class="text-muted">Subí un archivo .xlsx con las materias primas a importar.</p>

    <div class="alert alert-info">
        <strong>Columnas obligatorias:</strong>
        <code>nombre</code>, <code>sku</code>, <code>unidad_medida</code>, <code>unidad_compra</code>, <code>tipo_gestion</code>.
        <br>
        <strong>Columnas opcionales:</strong>
        <code>id</code>, <code>categoria</code>, <code>barcode</code>, <code>barcode_tipo</code>, <code>factor_conversion</code>,
        <code>parametro_texto_1</code>, <code>parametro_numerico_1</code>, <code>parametro_numerico_2</code>,
        <code>presentacion</code>, <code>obs</code>, <code>usa_serie</code>, <code>usa_lote</code>.
        <br>
        <small>
            La primera fila debe ser el encabezado. La columna <strong>id</strong> define la acción:
            si el id existe, se actualiza esa materia prima; si está vacía o no existe, se crea una nueva.
            Las unidades se matchean por nombre (ej: "kg", "un", "M", "mm")
            y deben existir en ABM → Unidades de medida; si no coinciden, la fila se rechaza.
            Si <strong>unidad_compra</strong> es igual a <strong>unidad_medida</strong>, no hace falta factor.
            Si son distintas, <strong>factor_conversion</strong> indica cuántas unidades de medida entran en 1 unidad de compra
            (ej: stock en <code>mm</code> y compra en <code>M</code> → <code>1000</code>).
            El <strong>tipo_gestion</strong> es obligatorio y acepta UNIDAD, LINEAL, SUPERFICIE o GRANEL.
            La <strong>categoria</strong> se matchea por nombre (ej: "alimenticia"); si no coincide, queda vacía.
            La ficha técnica, el <strong>usa_serie</strong> y el <strong>usa_lote</strong> son opcionales: si se dejan vacíos, no se usan.
            <strong>usa_serie</strong> y <strong>usa_lote</strong> aceptan SI/NO, 1/0, true/false.
            El <strong>barcode_tipo</strong> acepta EAN, CODE39, CODE128, UPC o INTERNO.
            Para editar en masa, descargá la planilla XLSX: trae los datos actuales, el ejemplo y las listas válidas.
        </small>
    </div>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
        <div class="mb-3">
            <label for="archivo" class="form-label">Archivo Excel (.xlsx)</label>
            <input class="form-control" type="file" name="archivo" id="archivo" accept=".xlsx" required>
        </div>
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-upload"></i> Subir y Previsualizar
        </button>
        <?php if (Access::puede('materiasprimas.exportar')): ?>
        <a href="<?= BASE_URL ?>/materiasprimas/exportar" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-excel"></i> Descargar planilla XLSX
        </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/materiasprimas" class="btn btn-secondary">Volver</a>
    </form>
</div>

<?php else: ?>

<div class="card p-4 shadow">
    <h4><i class="bi bi-table"></i> Vista Previa - Importar Materias Primas</h4>
    <?php
        $validos = array_filter($preview, fn($p) => empty($p['_error']));
        $conError = array_filter($preview, fn($p) => !empty($p['_error']));
        $totalArch = count($preview);
        $nuevas = count(array_filter($validos, fn($p) => empty($p['_existente'])));
        $actualizaciones = count($validos) - $nuevas;

        $tieneFicha = static function (array $p): bool {
            foreach (['parametro_texto_1', 'parametro_numerico_1', 'parametro_numerico_2', 'presentacion', 'obs'] as $campo) {
                if (isset($p[$campo]) && trim((string)$p[$campo]) !== '') {
                    return true;
                }
            }
            return false;
        };
        $mostrar = static function (array $p, string $campo): string {
            $valor = trim((string)($p[$campo] ?? ''));
            return $valor !== '' ? $valor : '-';
        };
    ?>
    <div class="row mb-3">
        <div class="col-md-3">
            <span class="badge bg-secondary fs-6">Total filas: <?= e($totalArch) ?></span>
        </div>
        <div class="col-md-3">
            <span class="badge bg-success fs-6">Válidos: <?= count($validos) ?></span>
        </div>
        <div class="col-md-3">
            <span class="badge bg-danger fs-6">Con error: <?= count($conError) ?></span>
        </div>
        <div class="col-md-3">
            <span class="badge bg-primary fs-6">Nuevas: <?= e($nuevas) ?></span>
            <span class="badge bg-warning text-dark fs-6">Actualizar: <?= e($actualizaciones) ?></span>
        </div>
    </div>

    <?php if (!empty($conError)): ?>
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle"></i>
        Hay <?= count($conError) ?> filas con errores. Revisá los datos antes de confirmar.
        Las filas con errores serán omitidas durante la importación.
    </div>
    <?php endif; ?>

    <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
        <table class="table table-striped table-bordered table-sm">
            <thead class="table-dark sticky-top">
                <tr>
                    <th>#</th>
                    <th>ID</th>
                    <th>Acción</th>
                    <th>Nombre</th>
                    <th>SKU</th>
                    <th>Unidad medida</th>
                    <th>Unidad compra</th>
                    <th>Factor</th>
                    <th>Tipo gestión</th>
                    <th>N° serie</th>
                    <th>Lote</th>
                    <th>Ficha técnica</th>
                    <th>Categoría</th>
                    <th>Barcode</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($preview as $p): ?>
                <tr class="<?= !empty($p['_error']) ? 'table-danger' : '' ?>">
                    <td><?= e($p['_row']) ?></td>
                    <td><?= !empty($p['id_materia']) ? e($p['id_materia']) : '—' ?></td>
                    <td>
                        <?php if (!empty($p['_error'])): ?>
                            —
                        <?php elseif (!empty($p['_existente'])): ?>
                            <span class="badge bg-warning text-dark">Actualizar #<?= e($p['id_materia']) ?></span>
                        <?php elseif (!empty($p['id_materia'])): ?>
                            <span class="badge bg-primary">Crear (ID no existe)</span>
                        <?php else: ?>
                            <span class="badge bg-primary">Crear</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($p['nombre']) ?></td>
                    <td><?= e($p['sku']) ?></td>
                    <td><?= e($mostrar($p, 'unidad_medida_text')) ?></td>
                    <td><?= e($mostrar($p, 'unidad_compra_text')) ?></td>
                    <td><?= e($mostrar($p, 'factor_text')) ?></td>
                    <td><?= e($mostrar($p, 'tipo_gestion_text')) ?></td>
                    <td><?= !empty($p['usa_serie']) ? 'Sí' : 'No' ?></td>
                    <td><?= !empty($p['usa_lote']) ? 'Sí' : 'No' ?></td>
                    <td><?= $tieneFicha($p) ? 'Sí' : '—' ?></td>
                    <td><?= e($mostrar($p, 'categoria_text')) ?></td>
                    <td><?= e($mostrar($p, 'barcode')) ?></td>
                    <td>
                        <?php if (empty($p['_error'])): ?>
                            <span class="badge bg-success">OK</span>
                        <?php else: ?>
                            <span class="text-danger small">
                                <i class="bi bi-x-circle"></i> <?= e($p['_error']) ?>
                            </span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <form method="POST" class="mt-3">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
        <?php if (!empty($validos)): ?>
        <button type="submit" name="confirmar" value="1" class="btn btn-success">
            <i class="bi bi-check-lg"></i> Confirmar Importación (<?= e($nuevas) ?> <?= $nuevas === 1 ? 'nueva' : 'nuevas' ?>, <?= e($actualizaciones) ?> <?= $actualizaciones === 1 ? 'actualización' : 'actualizaciones' ?>)
        </button>
        <?php else: ?>
        <button type="submit" class="btn btn-success" disabled>
            <i class="bi bi-check-lg"></i> No hay materias primas válidas para importar
        </button>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/materiasprimas/import" class="btn btn-warning">
            <i class="bi bi-arrow-left"></i> Subir otro archivo
        </a>
        <a href="<?= BASE_URL ?>/materiasprimas" class="btn btn-secondary">Cancelar</a>
    </form>
</div>

<?php endif; ?>
