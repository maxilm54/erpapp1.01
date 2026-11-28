<h4 class="mb-3"><?= e($title) ?></h4>
<form method="POST" class="card p-4 col-md-6 mx-auto shadow">
       <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
       <input class="form-control mb-2" name="razon_social"
              value="<?= e($cliente['razon_social'] ?? '') ?>" required
              placeholder="Razón Social">
       <input class="form-control mb-2" name="cuit"
              value="<?= e($cliente['cuit'] ?? '') ?>" required
              placeholder="CUIT">
       <input class="form-control mb-2" name="email" type="email"
              value="<?= e($cliente['email'] ?? '') ?>"
              placeholder="Email" required>
       <input class="form-control mb-2" name="telefono"
              value="<?= e($cliente['telefono'] ?? '') ?>"
              placeholder="Teléfono" required>
       <input class="form-control mb-3" name="localidad"
           value="<?= e($cliente['localidad'] ?? '') ?>"
           placeholder="Localidad" required>
       <input class="form-control mb-3" name="direccion"
           value="<?= e($cliente['direccion'] ?? '') ?>"
           placeholder="Dirección" required>
       <input class="form-control mb-3" name="contacto"
           value="<?= e($cliente['contacto'] ?? '') ?>"
           placeholder="Contacto" required>
       <select class="form-control mb-3" name="es_distribuidor">
              <option value="Si" <?= (($cliente['es_distribuidor'] ?? '') === 'Si') ? 'selected' : '' ?>>Es Distribuidor</option>
              <option value="No" <?= (($cliente['es_distribuidor'] ?? 'No') === 'No') ? 'selected' : '' ?>>No Es Distribuidor</option>
       </select>
       <input class="form-control mb-3" name="nomenclador" maxlength="20"
              value="<?= e($cliente['nomenclador'] ?? '') ?>"
              placeholder="Nomenclador (sufijo de código, ej: PIST)">
       <textarea name="observaciones_gral" class="form-control mb-3" placeholder="Observaciones Generales del cliente"><?= e($cliente['observaciones_gral'] ?? '') ?></textarea>
       <textarea name="obs_financieras" class="form-control mb-3" placeholder="Observaciones Financieras del cliente"><?= e($cliente['obs_financieras'] ?? '') ?></textarea>
       <div class="col d-flex justify-content-end">
              <a class="btn btn-secondary me-2" href="<?= BASE_URL ?>/clientes">Volver</a>
              <button class="btn btn-success me-2">Guardar</button>
       </div>
</form>
