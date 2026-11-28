<form class="card p-4 col-md-6 mx-auto shadow">
       <h4 class="mb-3"><?= e($title) ?></h4>

       <input class="form-control mb-2" value="<?= e($cliente['razon_social'] ?? '') ?>" readonly>
       <input class="form-control mb-2" value="<?= e($cliente['cuit'] ?? '') ?>" readonly>
       <input class="form-control mb-2" value="<?= e($cliente['email'] ?? '') ?>" readonly>
       <input class="form-control mb-2" value="<?= e($cliente['telefono'] ?? '') ?>" readonly>
       <input class="form-control mb-3" value="<?= e($cliente['localidad'] ?? '') ?>" readonly>
       <input class="form-control mb-3" value="<?= e($cliente['direccion'] ?? '') ?>" readonly>
       <input class="form-control mb-3" value="<?= e($cliente['contacto'] ?? '') ?>" readonly>
       <input class="form-control mb-3" type="text" value="Es Distribuidor: <?= e($cliente['es_distribuidor'] ?? '') ?>" readonly>
       <textarea  class="form-control mb-3" readonly><?= e($cliente['observaciones_gral'] ?? '-') ?></textarea>
       <textarea  class="form-control mb-3" readonly><?= e($cliente['obs_financieras'] ?? '-') ?></textarea>
    <div class="col d-flex justify-content-end">
        <a class="btn btn-secondary me-2" href="<?= BASE_URL ?>/clientes">Volver</a>
    </div>
</form>
