<form method="POST" enctype="multipart/form-data"
      class="card p-4 shadow col-md-8 mx-auto">

    <h4><?= e($title) ?></h4>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
    <input class="form-control mb-2" name="nombre" placeholder="Nombre" required value="<?= htmlspecialchars($producto['nombre']) ?>">
    <input class="form-control mb-2" name="sku" placeholder="SKU" required value="<?= htmlspecialchars($producto['sku']) ?>">
    <textarea class="form-control mb-2" name="descripcion"><?= htmlspecialchars($producto['descripcion']) ?></textarea>
    <?php $monedaProd = strtoupper((string)($producto['moneda_venta_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS'; ?>
    <?php $alicuotaProd = (float)($producto['alicuota_iva'] ?? 21); ?>
    <div class="row g-2 mb-2">
        <div class="col-md-4">
            <label class="form-label">Moneda del precio</label>
            <select class="form-select" name="moneda_venta_codigo">
                <option value="ARS" <?= $monedaProd !== 'USD' ? 'selected' : '' ?>>$ ARS</option>
                <option value="USD" <?= $monedaProd === 'USD' ? 'selected' : '' ?>>US$ USD</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Precio de venta</label>
            <input class="form-control" name="precio_venta" type="number" step="0.01" required placeholder="Precio de Venta" value="<?= (float)$producto['precio_venta'] ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">IVA</label>
            <select class="form-select" name="alicuota_iva">
                <?php foreach ([21 => '21%', 10.5 => '10,5%', 27 => '27%', 5 => '5%', 2.5 => '2,5%', 0 => '0%'] as $ali => $label): ?>
                    <option value="<?= e((string)$ali) ?>" <?= abs($alicuotaProd - (float)$ali) < 0.001 ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <?php $tratProd = strtoupper((string)($producto['tratamiento_iva'] ?? 'GRAVADO')); ?>
            <label class="form-label">Tratamiento IVA</label>
            <select class="form-select" name="tratamiento_iva">
                <?php foreach (['GRAVADO' => 'Gravado', 'EXENTO' => 'Exento', 'NO_GRAVADO' => 'No gravado', 'EXPORTACION' => 'Exportación'] as $clave => $label): ?>
                    <option value="<?= e($clave) ?>" <?= $tratProd === $clave ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="form-text mb-3">
        Equivalente actual: <?= money($producto['precio_venta_ars'] ?? 0, 'ARS') ?> / <?= money($producto['precio_venta_usd'] ?? 0, 'USD') ?>.
    </div>

    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="usa_serie" value="1" id="usaSerie"
               <?= !empty($producto['usa_serie']) ? 'checked' : '' ?>>
        <label class="form-check-label" for="usaSerie">
            <strong>Controla N° de Serie</strong> — cada unidad se recepciona y remite individualmente con su número de serie propio.
        </label>
    </div>

    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="usa_lote" value="1" id="usaLote"
               <?= !empty($producto['usa_lote']) ? 'checked' : '' ?>>
        <label class="form-check-label" for="usaLote">
            <strong>Controla Lote</strong> — el stock se maneja por lote y se solicita el lote en compras, producción, ajustes y remitos.
        </label>
    </div>

    <select class="form-control mb-2" name="unidad_medida">
        <option value="">Seleccionar Unidad de Medida</option>
        <?php foreach ($umedida as $um): ?>
            <option value="<?= (int)$um['id_medida'] ?>" <?= $producto['unidad_medida'] == $um['id_medida'] ? 'selected' : '' ?>>
                <?= e($um['nombre'] . ' - ' . $um['detalle']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Imagen:</label>
    <div class="row align-items-center mb-3">
        <div class="col-md-3 text-center">
            <?php
            $imagenActual = $producto['imagen'] ?? null;
            $rutaImagen = empresaUploadPath('productos') . '/' . $imagenActual;
            if ($imagenActual && file_exists($rutaImagen)):
            ?>
                <img id="preview-imagen" src="<?= empresaUploadUrl('productos') ?>/<?= htmlspecialchars($imagenActual) ?>"
                     class="img-fluid rounded border" style="max-height: 120px;" alt="Preview">
            <?php else: ?>
                <img id="preview-imagen" src="<?= empresaUploadUrl('productos') ?>/sin-imagen.jpg"
                     class="img-fluid rounded border" style="max-height: 120px;" alt="Preview">
            <?php endif; ?>
        </div>
        <div class="col-md-9">
            <input class="form-control" type="file" name="imagen" accept="image/*"
                   onchange="document.getElementById('preview-imagen').src = window.URL.createObjectURL(this.files[0])">
            <small class="text-muted">JPG, PNG o WebP. Max 5MB. Dejar vacio para mantener actual.</small>
        </div>
    </div>

    <h5>Códigos de Barra</h5>
<?php foreach ($barcodes as $codigo): ?>
    <div id="codigos">
        <div class="row mb-2">
            <div class="col">
                <input class="form-control" name="codigos[]" placeholder="Código" value="<?= htmlspecialchars($codigo['codigo']) ?>" readonly>
            </div>
            <div class="col">
                <input class="form-control" name="tipos[]" placeholder="Tipo (EAN, Interno)" value="<?= htmlspecialchars($codigo['tipo']) ?>" readonly>
            </div>
        </div>
    </div>
<?php endforeach; ?>
    <div class="col d-flex justify-content-end">
        <a class="btn btn-secondary me-2" href="<?= BASE_URL ?>/productos">Volver</a>
        <button class="btn btn-success me-2">Guardar</button>
        <?php if (!empty($barcodes)): ?>
        <a class="btn btn-warning" href="<?= BASE_URL ?>/productos/newbarcode/<?= (int)$barcodes[0]['producto_id'] ?>">Nuevo Codigo</a>
        <?php endif; ?>
    </div>
</form>

<?php
$adjModulo = 'PRODUCTO';
$adjDocId = (int)($producto['id'] ?? 0);
$adjTitulo = 'Archivos del producto';
require BASE_PATH . '/app/views/adjuntos/panel.php';
?>
