<div class="d-flex justify-content-between mb-3">
    <h3>Clientes</h3>
    <a href="<?= BASE_URL ?>/clientes/create" class="btn btn-primary">
        Nuevo Cliente
    </a>
</div>
<div class="table-scroll mt-3 table-responsive">
<table class="table table-striped table-hover">
    <thead class="table-dark">
        <tr>
            <th>Razón Social</th>
            <th>CUIT</th>
            <th>Email</th>
            <th>Telefono</th>
            <th>chat</th>
            <th>Acciones</th>
            <th>Estado</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($clientes as $c): ?>
        <tr>
            <td><?= e($c['razon_social']) ?></td>
            <td><?= e($c['cuit']) ?></td>
            <td><?= e($c['email']) ?></td>
            <td><?= e($c['telefono']) ?></td>
            <td>
                    <a class="whatsapp-link" 
                       href="https://wa.me/<?= urlencode((string)($c['telefono'] ?? '')) ?>?text=Hola%20<?= urlencode((string)($c['contacto'] ?? '')) ?>,%20te%20contacto%20desde%20Triba%20Alimentos%20saludables."
                       target="_blank">
                        <i class="bi bi-whatsapp"></i>
                    </a>
                </td>
            <td>
                <?php if($c['activo']): ?>
                    <a class="btn btn-sm btn-secondary"
                    href="<?= BASE_URL ?>/clientes/show/<?= e($c['id']) ?>">Ver</a>
                    <a class="btn btn-sm btn-warning"
                    href="<?= BASE_URL ?>/clientes/edit/<?= e($c['id']) ?>">Editar</a>
                    <form method="POST" action="<?= BASE_URL ?>/clientes/delete/<?= e($c['id']) ?>" class="d-inline"
                          onsubmit="return confirm('¿Inactivar cliente?')">
                        <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Inactivar</button>
                    </form>
                <?php else: ?>
                    <form method="POST" action="<?= BASE_URL ?>/clientes/activar/<?= e($c['id']) ?>" class="d-inline"
                          onsubmit="return confirm('¿Activar cliente?')">
                        <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
                        <button type="submit" class="btn btn-sm btn-success">Activar</button>
                    </form>
                <?php endif; ?>
            </td>
            <td><?= $c['activo'] ? '<i class="bi bi-check-circle-fill"></i>' : '<i class="bi bi-ban"></i>' ?></td>
            
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>