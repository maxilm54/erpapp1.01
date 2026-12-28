<h1>Órdenes de Producción</h1>

<a href="<?= BASE_URL ?>/ordenproduccion/create" class="btn btn-success mb-3">
    Nueva Orden
</a>
<a href="<?= BASE_URL ?>/ordenproduccion/np-pendientes" class="btn btn-warning mb-3">
    <i class="bi bi-clipboard-check"></i> NP pendientes de producir
</a>
<div class="table-scroll mt-3">
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>#</th>
                <th>Producto</th>
                <th>Cantidad</th>
                <th>Estado</th>
                <th>Inicio</th>
                <th>Fin</th>
                <th>Horas</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ordenes as $o): ?>
            <tr>
                <td>
                    <?php if (!empty($o['numero_comprobante'])): ?>
                        <strong><?= e($o['numero_comprobante']) ?></strong><br>
                        <small class="text-muted">#<?= (int)$o['id'] ?></small>
                    <?php else: ?>
                        #<?= (int)$o['id'] ?>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($o['producto']) ?></td>
                <td><?= number_format($o['cantidad'], 2) ?></td>
                <td><?php
                    if($o['estado']==='FINALIZADA') { ?>
                        <span class="badge bg-success"><?= e($o['estado']) ?></span>
                    <?php
                    }elseif($o['estado']==='CANCELADA'){?>
                        <span class="badge bg-danger"><?= e($o['estado']) ?></span>
                    <?php }elseif($o['estado']==='BORRADOR'){?>
                        <span class="badge bg-dark"><?= e($o['estado']) ?></span>
                    <?php }else{ ?>
                        <span class="badge bg-secondary"><?= e($o['estado']) ?></span>
                    <?php } ?>
                </td>
                <?php
                $inicioProd = $o['produccion_inicio_at'] ?? null;
                $finProd = $o['finalizada_at'] ?? null;
                $horasProd = null;
                if ($inicioProd && $finProd) {
                    $horasProd = (strtotime($finProd) - strtotime($inicioProd)) / 3600;
                }
                ?>
                <td><?= $inicioProd ? date('d/m/Y H:i', strtotime($inicioProd)) : '—' ?></td>
                <td><?= $finProd ? date('d/m/Y H:i', strtotime($finProd)) : '—' ?></td>
                <td><?= $horasProd !== null ? number_format($horasProd, 2, ',', '.') . ' h' : '—' ?></td>
                <td>
                    <a href="<?= BASE_URL ?>/ordenproduccion/show/<?= (int)$o['id'] ?>"
                    class="btn btn-primary btn-sm">
                    Ver
                    </a>
                    <a href="<?= BASE_URL ?>/ordenproduccion/pdf/<?= (int)$o['id'] ?>" target="_blank"
                       class="btn btn-outline-danger btn-sm" title="Descargar PDF">
                        <i class="bi bi-file-pdf"></i> PDF
                    </a>
                    <?php
                        if(!empty($o['tiene_procesos']) && $o['estado'] !== 'BORRADOR'):?>
                        <a href="<?= BASE_URL ?>/ordenproduccion/procesos/<?= (int)$o['id'] ?>" class="btn btn-primary btn-sm">
                            Procesos
                        </a>
                    <?php elseif($o['estado']==='EN_PRODUCCION' || $o['estado']==='FINALIZADA'):?>
                        <a href="<?= BASE_URL ?>/ordenproduccion/avance/<?= (int)$o['id'] ?>" class="btn btn-primary btn-sm">
                            Avances
                        </a>
                    <?php endif ?>
                    <?php
                        if($o['estado']==='EN_PRODUCCION'):?>
                            <button class="btn btn-danger btn-sm"
                                onclick="confirmarAnulacionNP(<?= (int)$o['id'] ?>)">
                                Anular
                            </button>
                    <?php endif ?>
                </td>
            </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</div>
<script>
function confirmarAnulacionNP(id) {
    Swal.fire({
        title: '¿Dese cancelar el faltante de produccion?',
        text: 'Se devolvera a stock disponible la materia prima no utilizada.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, cancelar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '<?= BASE_URL ?>/ordenproduccion/cancelarproduccion/' + id;
            const token = document.createElement('input');
            token.type = 'hidden';
            token.name = 'csrf_token';
            token.value = '<?= Csrf::generate() ?>';
            form.appendChild(token);
            document.body.appendChild(form);
            form.submit();
        }
    });
}
</script>