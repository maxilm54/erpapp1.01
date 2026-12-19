<?php
$ventas = $ventas ?? [];
$resumen = $resumen ?? [];
$periodo = $periodo ?? date('Y-m');
$desde = $desde ?? '';
$hasta = $hasta ?? '';
$estadoPeriodo = $estadoPeriodo ?? 'ABIERTO';
$cierres = $cierres ?? [];
$csrf = $csrf ?? Csrf::generate();
$rv = $resumen['ventas'] ?? [];
$rc = $resumen['compras'] ?? [];
$bases = $rv['bases_por_alicuota'] ?? [];
$ivas = $rv['iva_por_alicuota'] ?? [];
ksort($bases);
ksort($ivas);
$totalIva = (float)($rv['iva_total'] ?? 0);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="mb-0"><i class="bi bi-journal-check"></i> Libro IVA Ventas</h4>
        <small class="text-muted">Comprobantes EMITIDOS del período, en ARS. Notas de crédito en negativo. Período <?= e($periodo) ?>: <?= e($estadoPeriodo) ?>.</small>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/fiscal/exportar-libro?tipo=ventas&periodo=<?= e($periodo) ?>" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-spreadsheet"></i> Exportar CSV</a>
        <a href="<?= BASE_URL ?>/fiscal/libro-compras?periodo=<?= e($periodo) ?>" class="btn btn-outline-primary btn-sm">Libro IVA Compras</a>
        <a href="<?= BASE_URL ?>/fiscal" class="btn btn-secondary btn-sm">Volver</a>
    </div>
</div>

<form method="GET" action="<?= BASE_URL ?>/fiscal/libro-ventas" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Período (YYYY-MM) *</label>
            <input type="month" name="periodo" class="form-control" value="<?= e($periodo) ?>" required>
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary w-100">Consultar</button>
        </div>
        <div class="col-md-7 text-md-end">
            <?php if ($estadoPeriodo === 'ABIERTO'): ?>
                <form method="POST" action="<?= BASE_URL ?>/fiscal/cerrarPeriodo" class="d-inline-flex gap-2 align-items-end">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="periodo" value="<?= e($periodo) ?>">
                    <input type="hidden" name="volver" value="ventas">
                    <div>
                        <label class="form-label small mb-0">Observaciones cierre</label>
                        <input type="text" name="observaciones" class="form-control form-control-sm" placeholder="Opcional">
                    </div>
                    <button class="btn btn-warning btn-sm" onclick="return confirm('¿Cerrar el período <?= e($periodo) ?>? Quedará bloqueada la carga de comprobantes de ese mes hasta reabrirlo.')">
                        <i class="bi bi-lock"></i> Cerrar período
                    </button>
                </form>
            <?php else: ?>
                <form method="POST" action="<?= BASE_URL ?>/fiscal/reabrirPeriodo" class="d-inline-flex gap-2 align-items-end">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="periodo" value="<?= e($periodo) ?>">
                    <input type="hidden" name="volver" value="ventas">
                    <div>
                        <label class="form-label small mb-0">Motivo reapertura *</label>
                        <input type="text" name="motivo" class="form-control form-control-sm" required placeholder="Motivo de la rectificativa">
                    </div>
                    <button class="btn btn-outline-danger btn-sm" onclick="return confirm('¿Reabrir el período <?= e($periodo) ?> para rectificar?')">
                        <i class="bi bi-unlock"></i> Reabrir período
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-md-3">
        <div class="card card-body h-100">
            <div class="small text-muted">Débito fiscal (IVA ventas)</div>
            <div class="fs-4 fw-bold text-primary"><?= money($totalIva, 'ARS') ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-body h-100">
            <div class="small text-muted">Crédito fiscal (IVA compras)</div>
            <div class="fs-4 fw-bold"><?= money($rc['iva_total'] ?? 0, 'ARS') ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-body h-100">
            <div class="small text-muted">Saldo IVA del período</div>
            <div class="fs-4 fw-bold <?= (float)($resumen['saldo_iva'] ?? 0) >= 0 ? 'text-danger' : 'text-success' ?>">
                <?= money($resumen['saldo_iva'] ?? 0, 'ARS') ?>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-body h-100">
            <div class="small text-muted">Comprobantes</div>
            <div class="fs-4 fw-bold"><?= (int)($rv['comprobantes'] ?? 0) ?></div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-header bg-white fw-bold">Resumen por alícuota</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead class="table-light"><tr><th>Alícuota</th><th class="text-end">Base imponible</th><th class="text-end">Débito fiscal</th></tr></thead>
            <tbody>
            <?php $alicuotasUnidas = array_unique(array_merge(array_keys($bases), array_keys($ivas))); sort($alicuotasUnidas); ?>
            <?php if (empty($alicuotasUnidas)): ?>
                <tr><td colspan="3" class="text-center text-muted py-2">Sin movimientos.</td></tr>
            <?php else: ?>
                <?php foreach ($alicuotasUnidas as $ali): ?>
                    <tr>
                        <td><?= e($ali) ?>%</td>
                        <td class="text-end"><?= money($bases[$ali] ?? 0, 'ARS') ?></td>
                        <td class="text-end"><?= money($ivas[$ali] ?? 0, 'ARS') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="fw-bold table-light">
                    <td class="text-end">Totales</td>
                    <td class="text-end"><?= money($rv['neto_gravado'] ?? 0, 'ARS') ?></td>
                    <td class="text-end"><?= money($totalIva, 'ARS') ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-header bg-white fw-bold">Detalle de comprobantes</div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Fecha</th><th>Tipo</th><th>PtoVta-Nro</th><th>CAE</th><th>Doc</th>
                    <th>Razón social</th><th>Cond. IVA</th><th>Mon.</th>
                    <th class="text-end">Neto grav.</th><th class="text-end">No grav.</th><th class="text-end">Exento</th>
                    <th class="text-end">IVA</th><th class="text-end">Percep.</th><th class="text-end">Total ARS</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($ventas)): ?>
                <tr><td colspan="14" class="text-center text-muted py-3">Sin comprobantes EMITIDOS en el período.</td></tr>
            <?php else: ?>
                <?php foreach ($ventas as $v): ?>
                    <tr>
                        <td><?= e($v['fecha']) ?></td>
                        <td>
                            <a href="<?= BASE_URL ?>/fiscal/show/<?= (int)$v['id'] ?>">
                                <?= e(($v['clase'] ?? '') === 'NOTA_CREDITO' ? 'NC' : (($v['clase'] ?? '') === 'NOTA_DEBITO' ? 'ND' : 'FA')) ?> <?= e($v['letra'] ?? '') ?>
                            </a>
                        </td>
                        <td><?= e(str_pad((string)$v['punto_venta'], 4, '0', STR_PAD_LEFT) . '-' . str_pad((string)$v['numero'], 8, '0', STR_PAD_LEFT)) ?></td>
                        <td><?= e($v['cae'] ?? '-') ?></td>
                        <td><?= e(($v['doc_tipo_receptor'] ?? '') . ' ' . ($v['doc_numero_receptor'] ?? '')) ?></td>
                        <td><?= e($v['razon_social'] ?? '') ?></td>
                        <td><?= e(Fiscal::nombreCondicion((int)($v['condicion_iva_receptor_id'] ?? 0))) ?></td>
                        <td><?= e($v['moneda_codigo'] ?? 'ARS') ?></td>
                        <td class="text-end"><?= money($v['neto_gravado'] ?? 0, 'ARS') ?></td>
                        <td class="text-end"><?= money($v['neto_no_gravado'] ?? 0, 'ARS') ?></td>
                        <td class="text-end"><?= money($v['exento'] ?? 0, 'ARS') ?></td>
                        <td class="text-end"><?= money($v['iva_total'] ?? 0, 'ARS') ?></td>
                        <td class="text-end"><?= money($v['percepciones'] ?? 0, 'ARS') ?></td>
                        <td class="text-end fw-bold"><?= money($v['total_ars'] ?? 0, 'ARS') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="fw-bold table-light">
                    <td colspan="8" class="text-end">Totales del período</td>
                    <td class="text-end"><?= money($rv['neto_gravado'] ?? 0, 'ARS') ?></td>
                    <td class="text-end"><?= money($rv['neto_no_gravado'] ?? 0, 'ARS') ?></td>
                    <td class="text-end"><?= money($rv['exento'] ?? 0, 'ARS') ?></td>
                    <td class="text-end"><?= money($rv['iva_total'] ?? 0, 'ARS') ?></td>
                    <td class="text-end"><?= money($rv['percepciones'] ?? 0, 'ARS') ?></td>
                    <td class="text-end"><?= money($rv['total_ars'] ?? 0, 'ARS') ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php if (!empty($cierres)): ?>
    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">Historial de cierres / rectificativas</div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead class="table-light"><tr><th>Versión</th><th>Fecha cierre</th><th>Usuario</th><th>Hash</th><th>Observaciones</th></tr></thead>
                <tbody>
                <?php foreach ($cierres as $c): ?>
                    <tr>
                        <td><?= (int)$c['version'] ?></td>
                        <td><?= e($c['fecha_cierre']) ?></td>
                        <td><?= (int)$c['usuario_id'] ?></td>
                        <td><code class="small"><?= e(substr((string)$c['hash'], 0, 16)) ?>…</code></td>
                        <td><?= e($c['observaciones'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
