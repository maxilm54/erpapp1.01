<?php
$comprobantes = $comprobantes ?? [];
$filtros = $filtros ?? [];
$estados = ['PENDIENTE' => 'Pendiente CAE', 'EMITIDO' => 'Emitido', 'RECHAZADO' => 'Rechazado', 'ANULADO' => 'Anulado', 'BORRADOR' => 'Borrador'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="mb-0"><i class="bi bi-receipt-cutoff"></i> Comprobantes fiscales</h4>
        <small class="text-muted">Facturas y notas de crédito/débito ARCA. Solo los EMITIDOS (con CAE) integran el Libro IVA.</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= BASE_URL ?>/fiscal/create" class="btn btn-success btn-sm"><i class="bi bi-plus-lg"></i> Emitir comprobante</a>
        <a href="<?= BASE_URL ?>/fiscal/libro-ventas" class="btn btn-outline-primary btn-sm"><i class="bi bi-journal-check"></i> Libro IVA Ventas</a>
        <a href="<?= BASE_URL ?>/fiscal/libro-compras" class="btn btn-outline-primary btn-sm"><i class="bi bi-journal-arrow-down"></i> Libro IVA Compras</a>
        <a href="<?= BASE_URL ?>/fiscal/configuracion" class="btn btn-outline-secondary btn-sm"><i class="bi bi-gear"></i> Configuración fiscal</a>
    </div>
</div>

<form method="GET" action="<?= BASE_URL ?>/fiscal" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label">Estado</label>
            <select name="estado" class="form-select form-select-sm">
                <option value="">Todos</option>
                <?php foreach ($estados as $k => $v): ?>
                    <option value="<?= e($k) ?>" <?= strtoupper((string)($filtros['estado'] ?? '')) === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Clase</label>
            <select name="clase" class="form-select form-select-sm">
                <option value="">Todas</option>
                <?php foreach (['FACTURA' => 'Factura', 'NOTA_CREDITO' => 'Nota de crédito', 'NOTA_DEBITO' => 'Nota de débito'] as $k => $v): ?>
                    <option value="<?= e($k) ?>" <?= strtoupper((string)($filtros['clase'] ?? '')) === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Letra</label>
            <select name="letra" class="form-select form-select-sm">
                <option value="">Todas</option>
                <?php foreach (['A','B','C','M','E'] as $l): ?>
                    <option value="<?= e($l) ?>" <?= strtoupper((string)($filtros['letra'] ?? '')) === $l ? 'selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Desde</label>
            <input type="date" name="desde" class="form-control form-control-sm" value="<?= e($filtros['desde'] ?? '') ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Hasta</label>
            <input type="date" name="hasta" class="form-control form-control-sm" value="<?= e($filtros['hasta'] ?? '') ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Buscar</label>
            <input type="text" name="texto" class="form-control form-control-sm" value="<?= e($filtros['texto'] ?? '') ?>" placeholder="Cliente, número, CAE">
        </div>
        <div class="col-12">
            <button class="btn btn-primary btn-sm">Filtrar</button>
            <a href="<?= BASE_URL ?>/fiscal" class="btn btn-outline-secondary btn-sm">Limpiar</a>
        </div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Fecha</th>
                    <th>Tipo</th>
                    <th>Punto venta - Número</th>
                    <th>Cliente</th>
                    <th>CUIT / Doc</th>
                    <th>CAE</th>
                    <th class="text-end">Total ARS</th>
                    <th>Estado</th>
                    <th>Origen</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($comprobantes)): ?>
                <tr><td colspan="10" class="text-center text-muted py-3">No hay comprobantes fiscales con este filtro.</td></tr>
            <?php else: ?>
                <?php foreach ($comprobantes as $c): ?>
                    <tr>
                        <td><?= e($c['fecha']) ?></td>
                        <td>
                            <span class="badge bg-<?= ($c['clase'] ?? '') === 'FACTURA' ? 'primary' : (($c['clase'] ?? '') === 'NOTA_CREDITO' ? 'warning text-dark' : 'info text-dark') ?>">
                                <?= e($c['tipo_nombre'] ?: (($c['clase'] ?? '') . ' ' . ($c['letra'] ?? ''))) ?>
                            </span>
                        </td>
                        <td><?= e(str_pad((string)($c['punto_venta'] ?? 0), 4, '0', STR_PAD_LEFT) . '-' . str_pad((string)($c['numero'] ?? 0), 8, '0', STR_PAD_LEFT)) ?></td>
                        <td><?= e($c['cliente'] ?? '-') ?></td>
                        <td><?= e($c['doc_numero_receptor'] ?? '-') ?></td>
                        <td><?= e($c['cae'] ?: '-') ?></td>
                        <td class="text-end"><?= money($c['total_ars'] ?? 0, 'ARS') ?></td>
                        <td>
                            <?php
                            $badge = match ((string)($c['estado'] ?? '')) {
                                'EMITIDO' => 'success',
                                'PENDIENTE' => 'warning text-dark',
                                'RECHAZADO' => 'danger',
                                'ANULADO' => 'secondary',
                                default => 'secondary',
                            };
                            ?>
                            <span class="badge bg-<?= e($badge) ?>"><?= e($estados[$c['estado'] ?? ''] ?? ($c['estado'] ?? '')) ?></span>
                        </td>
                        <td>
                            <?php if (!empty($c['origen_modulo'])): ?>
                                <?= e($c['origen_modulo']) ?> #<?= (int)($c['origen_id'] ?? 0) ?>
                            <?php else: ?>
                                <span class="text-muted">Manual</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <a href="<?= BASE_URL ?>/fiscal/show/<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                            <a href="<?= BASE_URL ?>/fiscal/pdf/<?= (int)$c['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-file-pdf"></i></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
