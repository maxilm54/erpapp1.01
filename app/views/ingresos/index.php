<h1>Ingresos de Mercadería</h1>
<div class="table-scroll mt-3">
    <table class="table table-striped">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Proveedor</th>
                <th>Remito</th>
                <th>Orden</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ingresos as $i): ?>
            <tr>
                <td><?= date('d/m/Y', strtotime($i['fecha'])) ?></td>
                <td><?= e($i['proveedor']) ?></td>
                <td><?= e($i['remito']) ?></td>
                <td>#<?= (int)$i['orden_compra_id'] ?></td>
                <td>
                    <a href="<?= BASE_URL ?>/ingresosmercaderia/show/<?= (int)$i['id'] ?>"
                    class="btn btn-sm btn-secondary">Ver
                    </a>
                </td>
            </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</div>