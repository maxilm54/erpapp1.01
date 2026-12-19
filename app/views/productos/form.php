<div class="card p-4 shadow col-md-8 mx-auto">
    <h4><?= e($title) ?></h4>
    <form method="POST" enctype="multipart/form-data">    
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
        <input class="form-control mb-2" name="nombre" placeholder="Nombre" required>
        <input class="form-control mb-2" name="sku" placeholder="SKU" required>
        <textarea class="form-control mb-2" name="descripcion" placeholder="Descripción"></textarea>
        <div class="row g-2 mb-2">
            <div class="col-md-4">
                <label class="form-label">Moneda del precio</label>
                <select class="form-select" name="moneda_venta_codigo">
                    <option value="ARS" selected>$ ARS</option>
                    <option value="USD">US$ USD</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Precio de venta</label>
                <input class="form-control" name="precio_venta" type="number" step="0.01" required placeholder="Precio de Venta">
            </div>
            <div class="col-md-4">
                <label class="form-label">IVA</label>
                <select class="form-select" name="alicuota_iva">
                    <option value="21" selected>21%</option>
                    <option value="10.5">10,5%</option>
                    <option value="27">27%</option>
                    <option value="5">5%</option>
                    <option value="2.5">2,5%</option>
                    <option value="0">0%</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Tratamiento IVA</label>
                <select class="form-select" name="tratamiento_iva">
                    <option value="GRAVADO" selected>Gravado</option>
                    <option value="EXENTO">Exento</option>
                    <option value="NO_GRAVADO">No gravado</option>
                    <option value="EXPORTACION">Exportación</option>
                </select>
            </div>
        </div>
        <div class="form-text mb-3">
            El precio se guarda en la moneda elegida y el sistema calcula el equivalente ARS/USD con la cotización del día.
        </div>

        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="usa_serie" value="1" id="usaSerie">
            <label class="form-check-label" for="usaSerie">
                <strong>Controla N° de Serie</strong> — cada unidad se recepciona y remite individualmente con su número de serie propio.
            </label>
        </div>

        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="usa_lote" value="1" id="usaLote">
            <label class="form-check-label" for="usaLote">
                <strong>Controla Lote</strong> — el stock se maneja por lote y se solicita el lote en compras, producción, ajustes y remitos.
            </label>
        </div>

        <select class="form-control mb-2" name="unidad_medida" required>
            <option value="">Seleccionar Unidad de Medida</option>
            <?php foreach ($umedida as $um): ?>
                <option value="<?= htmlspecialchars($um['id_medida']) ?>"><?= htmlspecialchars($um['nombre']) . " - " . htmlspecialchars($um['detalle']) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="imagen">Imagen:</label>
        <div class="row align-items-center mb-3">
            <div class="col-md-3 text-center">
                <img id="preview-imagen" src="<?= empresaUploadUrl('productos') ?>/sin-imagen.jpg"
                     class="img-fluid rounded border" style="max-height: 120px;" alt="Preview">
            </div>
            <div class="col-md-9">
                <input class="form-control" type="file" name="imagen" accept="image/*"
                       onchange="document.getElementById('preview-imagen').src = window.URL.createObjectURL(this.files[0])">
                <small class="text-muted">JPG, PNG o WebP. Max 5MB.</small>
            </div>
        </div>

        <label for="archivos">Archivos adjuntos (fichas, tablas nutricionales, planos, medidas):</label>
        <div class="mb-3">
            <input class="form-control" type="file" name="archivos[]" multiple
                   accept=".pdf,.jpg,.jpeg,.png">
            <small class="text-muted">PDF, JPG, JPEG o PNG. Hasta 10 MB por archivo.</small>
        </div>

        <h5>Códigos de Barra</h5>

        <div id="codigos">
            <div class="row mb-2">
                <div class="col">
                    <input class="form-control" name="codigos[]" placeholder="Código">
                </div>
                <div class="col">
                    <input class="form-control" name="tipos[]" placeholder="Tipo (EAN, Interno)">
                </div>
            </div>
        </div>

        <button type="button" class="btn btn-secondary w-50 mb-3" onclick="agregarCodigo()">Agregar código</button>

        <button class="btn btn-success w-50 mb-3">Guardar</button>
    </form>
<a href="<?= BASE_URL ?>/productos" class="btn btn-primary mb-3 w-50">Volver</a>
</div>
<script>
function agregarCodigo() {
    document.getElementById('codigos').insertAdjacentHTML(
        'beforeend',
        `<div class="row mb-2">
            <div class="col">
                <input class="form-control" name="codigos[]" placeholder="Código">
            </div>
            <div class="col">
                <input class="form-control" name="tipos[]" placeholder="Tipo">
            </div>
        </div>`
    );
}
</script>
