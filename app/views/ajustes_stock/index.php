<h1>Historial de Movimientos de Stock</h1>
<div class="table-scroll mt-3">
    <table class="table table-striped table-bordered mt-3 table-hover">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Origen</th>
                <th>Tipo</th>
                <th>Referencia</th>
                <th>Item</th>
                <th>Cantidad</th>
                <th>Depósito</th>
                <th>Lote</th>
                <th>Vencimiento</th>
                <th>Usuario</th>
                <th>Motivo</th>
                <th>Obs</th>
            </tr>
        </thead>
        <tbody class="table-group-divider">
            <?php foreach ($ajustes as $a): ?>
            <tr>
                <td><?= date('d/m/Y H:i', strtotime($a['created_at'])) ?></td>
                <td><?= e($a['origen']) ?></td>
                <td><?= e($a['tipo']) ?></td>
                <td><?= (int)$a['referencia_id'] ?></td>
                <td><?= e($a['producto'] ?? $a['materia_prima']) ?></td>
                <td><?= number_format($a['cantidad'],2,',','.') ?></td>
                <td><?= htmlspecialchars($a['deposito'] ?? '') ?></td>
                <td><?= htmlspecialchars($a['codigo_lote'] ?? '') ?></td>
                <td><?= !empty($a['fecha_vencimiento']) ? e($a['fecha_vencimiento']) : '' ?></td>
                <td><?= htmlspecialchars($a['usuario']) ?></td>
                <td><?= htmlspecialchars($a['motivo']) ?></td>
                <td><?= htmlspecialchars($a['observaciones'] ?? '') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>