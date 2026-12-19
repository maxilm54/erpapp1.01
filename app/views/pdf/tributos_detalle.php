<?php if (!empty($fiscalTributosPdf)): ?>
<div class="observaciones">
    <div class="seccion-titulo">Impuestos y tributos</div>
    <table class="productos-tabla" style="margin-bottom:0;">
        <thead>
            <tr>
                <th>Impuesto / tributo</th>
                <th>Tipo</th>
                <th>Ámbito</th>
                <th class="num-col">Base imponible</th>
                <th class="num-col">Alícuota</th>
                <th>Modo</th>
                <th class="num-col">Importe ARS</th>
                <th class="num-col">Importe USD</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($fiscalTributosPdf as $t): ?>
            <?php $modo = strtoupper((string)($t['modo'] ?? 'AGREGAR')); ?>
            <tr>
                <td><?= htmlspecialchars((string)($t['descripcion'] ?? '')) ?></td>
                <td><?= htmlspecialchars((string)($t['tipo'] ?? '')) ?></td>
                <td><?= htmlspecialchars((string)($t['ambito'] ?? '')) ?></td>
                <td class="num-col"><?= money($t['base_imponible'] ?? 0, 'ARS') ?></td>
                <td class="num-col"><?= number_format((float)($t['alicuota'] ?? 0), 2, ',', '.') ?>%</td>
                <td><?= $modo === 'INCLUIDO' ? 'Incluido en el precio (informativo)' : 'Agregado al total' ?></td>
                <td class="num-col"><?= money($t['importe_ars'] ?? 0, 'ARS') ?></td>
                <td class="num-col"><?= money($t['importe_usd'] ?? 0, 'USD') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
