<form method="POST" enctype="multipart/form-data"
      class="card p-4 shadow col-md-8 mx-auto">

    <h4><?= e($title) ?></h4>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
    <label class="form-control mb-2"><?= e($producto['nombre']) ?></label>
    <label class="form-control mb-2"><?= e($producto['sku']) ?></label>
    <label class="form-control mb-2"><?= e($producto['descripcion']) ?></label>
    <label class="form-control mb-2"><?= (int)$producto['unidad_medida'] ?></label>
    <h5>Códigos de Barra</h5>
<?php foreach ($barcodes as $codigo): ?>
    <div id="codigos">
        <input type="hidden" class="form-control" name="ids[]" placeholder="id" value="<?= (int)$codigo['id'] ?>" readonly>
        <div class="row mb-2">
            <div class="col">
                <input class="form-control" name="codigos[]" placeholder="Código" value="<?= e($codigo['codigo']) ?>">
            </div>
            <div class="col">
                <input type="text" class="form-control" name="tipos[]" placeholder="Tipo (EAN, Interno)" value="<?= e($codigo['tipo']) ?>">
            </div>
        </div>
    </div>
<?php endforeach; ?>
<div class="row">
    <div class="col d-flex justify-content-end">
        <a class="btn btn-secondary me-2" href="<?= BASE_URL ?>/productos">Volver</a>
        <button class="btn btn-success me-2">Guardar</button>
        <a class="btn btn-warning" href="<?= BASE_URL ?>/productos/newbarcode/<?= (int)$producto['id'] ?>">Nuevo Codigo</a>
    </div>
    
    
</div>
</form>

