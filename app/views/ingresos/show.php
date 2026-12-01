<h2>Ingreso de Mercadería</h2>

<div class="card mb-3">
    <div class="card-body">
        <p><strong>Proveedor:</strong> <?= e($ingreso['proveedor']) ?></p>
        <p><strong>Remito:</strong> <?= e($ingreso['remito']) ?></p>
        <p><strong>Fecha:</strong> <?= date('d/m/Y', strtotime($ingreso['fecha'])) ?></p>
        <p><strong>Orden:</strong> OC-<?= (int)$ingreso['orden_compra_id'] ?></p>
        <p><strong>Ingreso:</strong> #-<?= e($ingreso['ing_num_indicador']) ?></p>
    </div>
</div>
<div class="table-scroll mt-3">
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Materia Prima</th>
                <th>Unidad</th>
                <th>Pedida</th>
                <th>Ingresado</th>
                <th>Ingreso OC-<?= (int)$ingreso['orden_compra_id'] ?> Ing #-<?= e($ingreso['ing_num_indicador']) ?></th>
                <th>Faltante</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $i=0;
            foreach ($ingreso['detalle'] as $d): ?>
            <tr>
                <td><?= e($d['nombre']) ?></td>
                <td><?= htmlspecialchars($d['nombre_medida'] ?? '') ?></td>
                <td><?= number_format($d['pedida'],2,',','.') ?></td>
                <td><?= number_format(($faltante[$i]['total_cantidad'] ?? '0.000'),3,',','.') ?></td>
                <td><?= number_format($d['ingresada'],2,',','.') ?></td>
                <td>
                    <?php if (($d['pedida'] - (($faltante[$i]['total_cantidad'] ?? 0) + $d['ingresada'])) > 0):
                        $faltante = (float)($d['pedida'] - (($faltante[$i]['total_cantidad'] ?? 0) + $d['ingresada']));
                    ?>
                        <span class="badge bg-warning">
                            <?= number_format($faltante,3,',','.') ?>
                        </span>
                    <?php else: ?>
                        <span class="badge bg-success">OK</span>
                    <?php endif ?>
                </td>
            </tr>
            <?php
            $i++;
                    endforeach;
            $i=0;
            ?>
        </tbody>
    </table>
</div>
<div class="mt-4 d-flex gap-2">
    <a href="<?= BASE_URL ?>/ingresosmercaderia" class="btn btn-secondary">Volver</a>
</div>