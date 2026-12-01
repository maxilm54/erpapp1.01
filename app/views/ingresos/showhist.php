<h2>Historico Ingreso de Mercadería</h2>
<div class="table-scroll mt-3">
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Remito</th>
                <th>Usuario</th>
                <th>Materia Prima</th>
                <th>Cantidad</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            foreach ($historico as $d): ?>
            <tr>
                <td><?= e($d['fecha']) ?></td>
                <td><?= e($d['remito']) ?></td>
                <td><?= e($d['usuario']) ?></td>
                <td><?= e($d['materia_prima']) ?></td>
                <td><?= number_format((float)$d['cantidad'], 3, ',', '.') ?></td>
            </tr>
            <?php endforeach;?>
        </tbody>
    </table>
</div>
<div class="mt-4 d-flex gap-2">
    <a href="<?= BASE_URL ?>/ingresosmercaderia" class="btn btn-secondary">Volver</a>
</div>