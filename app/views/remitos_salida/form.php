<?php
$reservasNp = $reservasNp ?? [];
$depositoReservadoNp = $depositoReservadoNp ?? null;
$produccionNp = $produccionNp ?? null;
$producidoLibre = (float)($producidoLibre ?? 0);
$producidoTotalNp = (float)($producidoTotalNp ?? 0);
$tieneLineaLibre = false;
foreach (($np['detalle'] ?? []) as $lineaNpForm) {
    if (empty($lineaNpForm['producto_id']) && empty($lineaNpForm['materia_prima_id'])) {
        $tieneLineaLibre = true;
        break;
    }
}
?>
<h1>Nuevo Remito</h1>

<p><strong>Cliente:</strong> <?= htmlspecialchars($np['cliente_nombre']) ?></p>

<form method="post">
<input type="hidden" name="csrf_token" value="<?= e($csrf ?? Csrf::generate()) ?>">
<div class="mb-3">
    <label class="form-label">Depósito de origen</label>
    <select name="deposito_id" id="deposito_origen" class="form-select" required>
        <option value="">Seleccionar depósito...</option>
        <?php foreach ($depositos as $d): ?>
        <option value="<?= (int)$d['id'] ?>" data-nombre="<?= htmlspecialchars($d['nombre']) ?>"><?= htmlspecialchars($d['nombre']) ?></option>
        <?php endforeach; ?>
    </select>
    <?php if (!empty($reservasNp) && !empty($depositoReservadoNp)): ?>
        <div class="alert alert-warning py-2 mt-2 mb-0 small">
            <i class="bi bi-bookmark-check"></i>
            Esta NP tiene productos reservados en
            <strong><?= htmlspecialchars($depositoReservadoNp['nombre']) ?></strong>.
            Se usan primero; si la cantidad pedida supera lo reservado, el resto sale del depósito seleccionado.
        </div>
    <?php endif; ?>
    <div id="alertaDeposito" class="alert alert-warning mt-2 d-none">
        <i class="bi bi-arrow-left-right"></i> Some de los productos tienen stock repartido entre varios depósitos.
        Puede <a href="javascript:void(0)" onclick="irATransferencias(event)">realizar una transferencia</a> para concentrar el stock en el depósito seleccionado y poder remitar.
    </div>
</div>
<div class="table-scroll mt-3">
    <table class="table" id="tablaRemito">
        <thead>
            <tr>
                <th>Producto</th>
                <th>Pedida</th>
                <th>Precio U</th>
                <th>Precio Subtotal</th>
                <th>Remitida</th>
                <th>Pendiente</th>
                <th>Disponible</th>
                <th>Disponible en Depósito</th>
                <th width="140">Remitir ahora</th>
            </tr>
        </thead>
        <tbody>
            <?php $indice=0; foreach ($np['detalle'] as $item): ?>
                <?php if ($item['pendiente'] <= 0) continue; ?>
                <?php if (empty($item['producto_id']) && empty($item['materia_prima_id'])): ?>
                    <!-- Línea libre: no tiene producto ni descuenta stock -->
                    <?php
                    $producidoLinea = $produccionNp ? min((float)$item['pendiente'], $producidoLibre) : (float)$item['pendiente'];
                    $maxRemitirLinea = $produccionNp ? $producidoLinea : (float)$item['pendiente'];
                    ?>
                    <tr data-libre="1">
                        <td>
                            <?= htmlspecialchars($item['nombre']) ?>
                            <span class="badge bg-info">Libre</span>
                            <?php if ($produccionNp): ?>
                                <span class="badge bg-success">Producido: <?= number_format($producidoTotalNp, 3, ',', '.') ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= number_format($item['pedida'], 3, ',', '.') ?></td>
                        <td>$ <?= number_format($item['precio'], 2, ',', '.') ?></td>
                        <td>$ <?= number_format($item['total_linea'], 2, ',', '.') ?></td>
                        <td><?= number_format($item['remitida'], 3, ',', '.') ?></td>
                        <td><?= number_format($item['pendiente'], 3, ',', '.') ?></td>
                        <td class="text-muted">
                            <?= $produccionNp ? number_format($producidoLibre, 3, ',', '.') : '—' ?>
                        </td>
                        <td class="text-muted">No descuenta stock</td>
                        <td>
                            <input type="number"
                                   step="0.01"
                                   min="0"
                                   max="<?= number_format($maxRemitirLinea, 3, '.', '') ?>"
                                   name="items_manual[<?= (int)$item['detalle_id'] ?>]"
                                   class="form-control"
                                   value="<?= number_format($producidoLinea, 3, '.', '') ?>">
                            <?php if ($produccionNp && $producidoLibre <= 0): ?>
                                <div class="small text-warning mt-1">No hay piezas producidas pendientes de remitir.</div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php continue; ?>
                <?php endif; ?>
<?php
                    $u = strtoupper($item['unidad_nombre'] ?? '');
                    $esUnidadEntera = in_array($u, ['U','UN','UNIDAD','UNIDADES']);
                    $step = $esUnidadEntera ? '1' : '0.01';
                    $esSerie = !empty($item['usa_serie']);
                    $esLote = !empty($item['usa_lote']);
                    $esMp = !empty($item['materia_prima_id']);
                    $itemId = $esMp ? (int)$item['materia_prima_id'] : (int)$item['producto_id'];
                    $prefijoItem = $esMp ? 'items_mp' : 'items';
                    $reservadoNp = $esMp ? 0.0 : (float)($reservasNp[$item['producto_id']]['disponible'] ?? 0);
                ?>
                <tr data-producto="<?= (int)$itemId ?>" data-mp="<?= e($esMp ? '1' : '0') ?>"
                    data-serie="<?= e($esSerie ? '1' : '0') ?>"
                    data-lote="<?= e($esLote ? '1' : '0') ?>"
                    data-reservado="<?= e($reservadoNp) ?>" data-pendiente="<?= (float)$item['pendiente'] ?>">
                    <td>
                        <?= htmlspecialchars($item['nombre']) ?> <small class="text-muted">(<?= e($u) ?>)</small>
                        <?php if ($esMp): ?><span class="badge bg-info text-dark">Materia prima</span><?php endif; ?>
                        <?php if ($esSerie): ?><span class="badge bg-danger">SERIE</span><?php endif; ?>
                        <?php if ($esLote): ?><span class="badge bg-info text-dark">LOTE</span><?php endif; ?>
                        <?php if ($reservadoNp > 0): ?>
                            <span class="badge bg-warning text-dark">Reservado NP: <?= number_format($reservadoNp, 3, ',', '.') ?></span>
                            <?php if ($esSerie): ?>
                                <div class="small text-danger">Tiene reservas NP: libere la reserva para remitir con series.</div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td><?= number_format($item['pedida'], 3, ',', '.') ?></td>
                    <td>$ <?= number_format($item['precio'], 2, ',', '.') ?></td>
                    <td>$ <?= number_format($item['total_linea'], 2, ',', '.') ?></td>
                    <td><?= number_format($item['remitida'], 3, ',', '.') ?></td>
                    <td><?= number_format($item['pendiente'], 3, ',', '.') ?></td>
                    <td class="stock-total"><?= number_format($item['stock_disponible'] ?? 0, 3, ',', '.') ?></td>
                    <td class="stock-deposito">—</td>
                    <td>
                        <?php if ($esSerie): ?>
                        <!-- Producto con serie: selector múltiple de series disponibles -->
                        <select name="<?= e($prefijoItem) ?>[<?= (int)$itemId ?>][series][]"
                                class="form-select form-select-sm series-select"
                                multiple size="3"
                                data-producto="<?= (int)$itemId ?>" data-mp="<?= e($esMp ? '1' : '0') ?>"
                                data-pendiente="<?= (int)$item['pendiente'] ?>"></select>
                        <small class="text-muted series-info">Seleccione el depósito para cargar series</small>
                        <input type="hidden" name="<?= e($prefijoItem) ?>[<?= (int)$itemId ?>][cantidad]" value="0" class="qty-serie-hidden">
                        <?php elseif ($esLote): ?>
                        <select name="<?= e($prefijoItem) ?>[<?= (int)$itemId ?>][lote_id]"
                                class="form-select form-select-sm lote-select"
                                data-producto="<?= (int)$itemId ?>" data-mp="<?= e($esMp ? '1' : '0') ?>">
                            <option value="">Seleccione lote</option>
                        </select>
                        <input type="number"
                            step="<?= e($step) ?>"
                            min="0"
                            max="<?= (float)$item['pendiente'] ?>"
                            name="<?= e($prefijoItem) ?>[<?= (int)$itemId ?>][cantidad]"
                            class="form-control qty-input mt-1" required>
                        <small class="text-muted lote-info">Seleccione el depósito para cargar lotes</small>
                        <?php else: ?>
                        <input type="number"
                            step="<?= e($step) ?>"
                            min="0"
                            max="<?= (float)$item['pendiente'] ?>"
                            name="<?= e($prefijoItem) ?>[<?= (int)$itemId ?>][cantidad]"
                            class="form-control qty-input" required>
                        <?php endif; ?>
                        <input type="hidden" name="<?= e($prefijoItem) ?>[<?= (int)$itemId ?>][<?= $esMp ? 'materia_prima_id' : 'producto_id' ?>]" value="<?= (int)$itemId ?>">
                        <input type="hidden" name="<?= e($prefijoItem) ?>[<?= (int)$itemId ?>][precio]" value="<?= (float)$item['precio'] ?>">
                        <input type="hidden" name="<?= e($prefijoItem) ?>[<?= (int)$itemId ?>][deposito_id]" value="" class="deposito-item">
                    </td>
                </tr>
            <?php $indice++; endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($produccionNp && $tieneLineaLibre): ?>
    <div class="alert alert-info py-2 small">
        <i class="bi bi-gear"></i>
        La OP #<?= (int)$produccionNp['id'] ?> lleva producidas
        <strong><?= number_format($producidoTotalNp, 3, ',', '.') ?></strong> piezas.
        Pendientes de remitir: <strong><?= number_format($producidoLibre, 3, ',', '.') ?></strong>.
        En la línea libre se sugiere remitir esa cantidad; podés ajustarla antes de confirmar.
    </div>
<?php endif; ?>

<div class="mb-3">
    <label>Observaciones</label>
    <textarea name="observaciones" class="form-control"></textarea>
</div>

<?php
    $fiscalModulo = 'REMITO_SALIDA';
    $fiscalDocId = 0;
    $fiscalOrigenModulo = 'NOTA_PEDIDO';
    $fiscalOrigenId = (int)($np['id'] ?? 0);
    $fiscalSoloLectura = true;
    require BASE_PATH . '/app/views/fiscal/impuestos_form.php';
?>

<?php $cpCampos = $cpCampos ?? []; $cpValores = $cpValores ?? [];
      require BASE_PATH . '/app/views/campos_personalizados/inputs.php'; ?>

<button class="btn btn-success">Confirmar Remito</button>
<a href="<?= BASE_URL ?>/notaspedido/show/<?= (int)$np['id'] ?>" class="btn btn-secondary">Ver NP</a>

</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const depSelect = document.getElementById('deposito_origen');
    const itemDepInputs = document.querySelectorAll('.deposito-item');
    const alertaDeposito = document.getElementById('alertaDeposito');
    const rows = document.querySelectorAll('#tablaRemito tbody tr[data-producto]');

    // Si la NP solo tiene lineas libres, no hace falta elegir deposito
    if (rows.length === 0) {
        depSelect.required = false;
    }

    function obtenerStockDeposito(itemId, depositoId, esMp) {
        const param = esMp ? 'materia_prima_id=' : 'producto_id=';
        return fetch('<?= BASE_URL ?>/remitossalida/stock-deposito?' + param + itemId + '&deposito_id=' + (depositoId || 0))
            .then(r => r.json())
            .catch(() => ({ stock: 0 }));
    }

    function cargarSeries(row, depositoId) {
        const itemId = row.dataset.producto;
        const esMp = row.dataset.mp === '1';
        const select = row.querySelector('.series-select');
        const info = row.querySelector('.series-info');
        if (!select) return;
        select.innerHTML = '';
        if (!depositoId) {
            info.textContent = 'Seleccione el depósito para cargar series';
            return;
        }
        const param = esMp ? 'materia_prima_id=' : 'producto_id=';
        fetch('<?= BASE_URL ?>/remitossalida/seriesDisponibles?' + param + itemId + '&deposito_id=' + depositoId)
            .then(r => r.json())
            .then(series => {
                if (!series.length) {
                    info.textContent = 'No hay series disponibles en este depósito';
                    return;
                }
                info.textContent = series.length + ' serie(s) disponible(s) — seleccione las que remitirá';
                series.forEach(s => {
                    const opt = document.createElement('option');
                    opt.value = s.id;
                    opt.textContent = s.numero_serie + (s.codigo_lote ? ' (Lote: ' + s.codigo_lote + ')' : '');
                    select.appendChild(opt);
                });
            })
            .catch(() => { info.textContent = 'Error cargando series'; });
    }

    function cargarLotes(row, depositoId) {
        const itemId = row.dataset.producto;
        const esMp = row.dataset.mp === '1';
        const select = row.querySelector('.lote-select');
        const info = row.querySelector('.lote-info');
        if (!select) return;

        select.innerHTML = '<option value="">Seleccione lote</option>';
        if (!depositoId) {
            if (info) info.textContent = 'Seleccione el depósito para cargar lotes';
            return;
        }

        const param = esMp ? 'materia_prima_id=' : 'producto_id=';
        fetch('<?= BASE_URL ?>/remitossalida/lotesDisponibles?' + param + itemId + '&deposito_id=' + depositoId)
            .then(r => r.json())
            .then(lotes => {
                if (!lotes.length) {
                    if (info) info.textContent = 'No hay lotes con stock en este depósito';
                    return;
                }
                if (info) info.textContent = lotes.length + ' lote(s) con stock disponible';
                lotes.forEach(l => {
                    const opt = document.createElement('option');
                    opt.value = l.id;
                    opt.textContent = l.codigo_lote
                        + (l.fecha_vencimiento ? ' - Venc. ' + l.fecha_vencimiento : '')
                        + ' (Stock: ' + l.stock_actual + ')';
                    select.appendChild(opt);
                });
            })
            .catch(() => { if (info) info.textContent = 'Error cargando lotes'; });
    }

    // Actualizar cantidad hidden según series seleccionadas
    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('series-select')) {
            const row = e.target.closest('tr');
            const cantidad = e.target.selectedOptions.length;
            row.querySelector('.qty-serie-hidden').value = cantidad;
        }
    });

    async function actualizarStocks() {
        const depositoId = depSelect.value;
        itemDepInputs.forEach(inp => inp.value = depositoId);

        let hayParcial = false;

        for (const row of rows) {
            const productoId = row.dataset.producto;
            const esMp = row.dataset.mp === '1';
            const esSerie = row.dataset.serie === '1';
            const reservado = parseFloat(row.dataset.reservado || 0);
            const stockDepCell = row.querySelector('.stock-deposito');

            if (esSerie) {
                // Fila con serie: cargar series del depósito
                cargarSeries(row, depositoId);
                stockDepCell.textContent = depositoId ? '—' : '—';
                continue;
            }

            if (row.dataset.lote === '1') {
                cargarLotes(row, depositoId);
            }

            const qtyInput = row.querySelector('.qty-input');
            const pendiente = parseFloat(row.dataset.pendiente || qtyInput.max) || 0;

            if (!depositoId && reservado <= 0) {
                stockDepCell.textContent = '—';
                qtyInput.max = pendiente;
                continue;
            }

            const data = depositoId
                ? await obtenerStockDeposito(productoId, depositoId, esMp)
                : { stock: 0 };
            const stockEnDeposito = data.stock;
            const disponible = stockEnDeposito + reservado;

            if (reservado > 0) {
                stockDepCell.innerHTML = numberFormat(stockEnDeposito) + ' en depósito'
                    + '<br><span class="badge bg-warning text-dark">+' + numberFormat(reservado) + ' reservado</span>';
            } else {
                stockDepCell.textContent = numberFormat(stockEnDeposito);
            }

            const maxRemitir = Math.min(pendiente, disponible);
            qtyInput.max = maxRemitir;
            if (parseFloat(qtyInput.value || 0) > maxRemitir) {
                qtyInput.value = maxRemitir > 0 ? maxRemitir : '';
            }

            if (disponible < pendiente) {
                hayParcial = true;
            }
        }

        if (hayParcial) {
            alertaDeposito.classList.remove('d-none');
        } else {
            alertaDeposito.classList.add('d-none');
        }
    }

    depSelect.addEventListener('change', actualizarStocks);

    function numberFormat(val) {
        return Number(val).toLocaleString('es-AR', { maximumFractionDigits: 3 });
    }

    window.irATransferencias = function(e) {
        e.preventDefault();
        const depositoId = depSelect.value;
        const url = '<?= BASE_URL ?>/transferencias/create' + (depositoId ? '?origen=' + depositoId : '');
        Swal.fire({
            title: '¿Realizar transferencia?',
            text: 'Para remitar desde este depósito, los productos deben tener stock suficiente. Lo redirigimos al módulo de transferencias.',
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: 'Ir a Transferencias'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    };

    // Las series se validan en el servidor: si una fila no tiene series
    // seleccionadas, simplemente no se remite en este remito.
});
</script>