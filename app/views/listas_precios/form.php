<div class="container-fluid">
    <h3 class="mb-3"><i class="bi bi-tags"></i> <?= htmlspecialchars($title) ?></h3>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="<?= BASE_URL ?>/listasprecios/store">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Nombre de la lista</label>
                        <input type="text" name="nombre" class="form-control" maxlength="100" required
                               placeholder="Ej: Lista Mayorista, Lista Revendedores...">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Ajuste inicial (%)</label>
                        <input type="number" name="porcentaje" class="form-control" step="0.01"
                               min="-100" max="9999.99" value="0">
                    </div>
                </div>

                <div class="alert alert-light border small mt-3 mb-3">
                    Al crearla se copia el <strong>precio de venta actual</strong> de todos los productos activos.
                    Si indicás un ajuste, se aplica a esos precios:
                    <ul class="mb-0 mt-1">
                        <li><strong>15</strong> = 15% de aumento sobre el precio base.</li>
                        <li><strong>-15</strong> = 15% de descuento (ej. lista distribuidor).</li>
                        <li><strong>0</strong> = copia exacta del precio base.</li>
                    </ul>
                    Después se puede editar cada precio a mano o importarlos masivamente desde Excel.
                </div>

                <button class="btn btn-success"><i class="bi bi-save"></i> Crear lista</button>
                <a href="<?= BASE_URL ?>/listasprecios" class="btn btn-secondary">Cancelar</a>
            </form>
        </div>
    </div>
</div>
