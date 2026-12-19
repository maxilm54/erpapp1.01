<a href="<?= BASE_URL ?>/proveedores/create"
   class="btn btn-primary mb-3">Nuevo proveedor</a>
<div class="table-scroll mt-3">
    <table class="table table-hover">
        <thead class="table-dark">
            <tr>
                <th>Razón Social</th>
                <th>CUIT / Doc</th>
                <th>Condición IVA</th>
                <th>Email</th>
                <th>Editar</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($items as $p): ?>
            <tr>
                <td><?= e($p['razon_social']) ?></td>
                <td><?= e($p['cuit']) ?></td>
                <td><?= e(Fiscal::nombreCondicion((int)($p['condicion_iva_id'] ?? 0))) ?></td>
                <td><?= e($p['email']) ?></td>
                <td>
                    <a href="<?= BASE_URL ?>/proveedores/edit/<?= e($p['id']) ?>"
                    class="btn btn-sm btn-warning">
                    Editar
                    </a>
                </td>
            </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</div>
