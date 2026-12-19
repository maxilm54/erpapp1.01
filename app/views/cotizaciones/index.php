<?php
$cfg = $config ?? [];
$actuales = $actuales ?? [];
$historial = $historial ?? [];
$fuentes = $fuentes ?? [];
$lados = $lados ?? [];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0"><i class="bi bi-currency-dollar"></i> Cotizaciones / Dolar</h4>
        <small class="text-muted">Fuente: MonedAPI. Elegí la cotización por defecto para los documentos internos; después se puede editar en cada comprobante.</small>
    </div>
    <a href="<?= BASE_URL ?>/home" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Volver
    </a>
</div>

<div class="row g-3 mb-4">
    <?php foreach (['BLUE' => 'Dolar Blue', 'OFICIAL' => 'Dolar Oficial', 'BOLSA' => 'Dolar MEP / Bolsa'] as $fuente => $label): ?>
        <?php $c = $actuales[$fuente] ?? null; ?>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-muted small text-uppercase"><?= e($label) ?></div>
                            <?php if ($c && empty($c['error'])): ?>
                                <div class="fs-3 fw-bold">$ <?= number_format((float)$c['valor'], 2, ',', '.') ?></div>
                                <div class="small text-muted">
                                    Compra: $ <?= $c['compra'] !== null ? number_format((float)$c['compra'], 2, ',', '.') : '-' ?>
                                    · Venta: $ <?= $c['venta'] !== null ? number_format((float)$c['venta'], 2, ',', '.') : '-' ?>
                                </div>
                                <div class="small text-muted mt-1">
                                    <?= e($c['fecha']) ?> <?= e($c['hora']) ?>
                                    <?php if (($c['origen_dato'] ?? '') === 'CACHE'): ?>
                                        <span class="badge bg-warning text-dark">Cache</span>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-warning py-2 px-3 mt-2 mb-0 small">
                                    <?= e($c['error'] ?? 'Sin cotizacion disponible.') ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-primary"><?= e($fuente) ?></span>
                            <?php if (strtoupper((string)($cfg['fuente_interna'] ?? '')) === $fuente): ?>
                                <span class="badge bg-success d-block mt-1">Predeterminada</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">
                <i class="bi bi-sliders"></i> Configuracion
            </div>
            <div class="card-body">
                <form method="POST" action="<?= BASE_URL ?>/cotizaciones/update">
                    <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">

                    <div class="mb-3">
                        <label class="form-label">Cotización por defecto (documentos internos)</label>
                        <select name="fuente_interna" class="form-select" required>
                            <?php foreach ($fuentes as $f): ?>
                                <option value="<?= e($f) ?>" <?= strtoupper((string)($cfg['fuente_interna'] ?? '')) === $f ? 'selected' : '' ?>>
                                    <?= e($f) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Presupuestos, NP, remitos, OC, gastos y costos.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Fuente para comprobantes fiscales</label>
                        <select name="fuente_fiscal" class="form-select" required>
                            <?php foreach ($fuentes as $f): ?>
                                <option value="<?= e($f) ?>" <?= strtoupper((string)($cfg['fuente_fiscal'] ?? '')) === $f ? 'selected' : '' ?>>
                                    <?= e($f) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Debe ser la cotizacion que acepta ARCA (normalmente Oficial/BNA).</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Lado</label>
                        <select name="lado" class="form-select" required>
                            <?php foreach ($lados as $l): ?>
                                <option value="<?= e($l) ?>" <?= strtoupper((string)($cfg['lado'] ?? '')) === $l ? 'selected' : '' ?>>
                                    <?= e($l) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Refresco (minutos)</label>
                        <input type="number" name="refresco_minutos" class="form-control" min="5" max="1440"
                               value="<?= (int)($cfg['refresco_minutos'] ?? 15) ?>">
                        <div class="form-text">Cada cuantos minutos se vuelve a consultar la API.</div>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="permitir_override" id="permitir_override"
                               value="1" <?= !empty($cfg['permitir_override']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="permitir_override">
                            Permitir que un usuario con permiso modifique la cotizacion de un documento
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Guardar
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">
                <i class="bi bi-clock-history"></i> Ultimas cotizaciones guardadas
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Fuente</th>
                            <th>Lado</th>
                            <th class="text-end">Compra</th>
                            <th class="text-end">Venta</th>
                            <th class="text-end">Usado</th>
                            <th>Origen</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($historial)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-3">Sin cotizaciones guardadas.</td></tr>
                    <?php else: ?>
                        <?php foreach ($historial as $h): ?>
                            <tr>
                                <td><?= e($h['fecha']) ?></td>
                                <td><?= e($h['hora']) ?></td>
                                <td><span class="badge bg-secondary"><?= e($h['fuente']) ?></span></td>
                                <td><?= e($h['lado']) ?></td>
                                <td class="text-end"><?= $h['compra'] !== null ? number_format((float)$h['compra'], 2, ',', '.') : '-' ?></td>
                                <td class="text-end"><?= $h['venta'] !== null ? number_format((float)$h['venta'], 2, ',', '.') : '-' ?></td>
                                <td class="text-end fw-bold"><?= number_format((float)$h['valor_usado'], 2, ',', '.') ?></td>
                                <td>
                                    <?php $origen = strtoupper((string)$h['origen_dato']); ?>
                                    <span class="badge <?= $origen === 'API' ? 'bg-success' : ($origen === 'HISTORICO' ? 'bg-info text-dark' : 'bg-warning text-dark') ?>">
                                        <?= e($origen) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="alert alert-info mt-3 small">
            <i class="bi bi-info-circle"></i>
            La API se actualiza cada 5 minutos. Si MonedAPI no responde, el sistema usa la ultima cotizacion valida (hasta 24 h) y la marca como
            <strong>Cache</strong>. Para comprobantes fiscales en dolares se exige la cotizacion oficial del dia.
        </div>
    </div>
</div>
