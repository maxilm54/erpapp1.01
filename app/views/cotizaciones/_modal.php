<?php $recientes = $cotizacionesRecientes ?? []; ?>
<div class="modal fade" id="modalCotizacionesRecientes" tabindex="-1" aria-labelledby="modalCotizacionesRecientesLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalCotizacionesRecientesLabel">
                    <i class="bi bi-currency-dollar"></i> Últimas cotizaciones
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle mb-0">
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
                        <?php if (empty($recientes)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-3">Sin cotizaciones registradas.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recientes as $h): ?>
                                <?php $origen = strtoupper((string)($h['origen_dato'] ?? '')); ?>
                                <tr>
                                    <td><?= e($h['fecha'] ?? '') ?></td>
                                    <td><?= e($h['hora'] ?? '') ?></td>
                                    <td><span class="badge bg-secondary"><?= e($h['fuente'] ?? '') ?></span></td>
                                    <td><?= e($h['lado'] ?? '') ?></td>
                                    <td class="text-end"><?= ($h['compra'] ?? null) !== null ? number_format((float)$h['compra'], 2, ',', '.') : '-' ?></td>
                                    <td class="text-end"><?= ($h['venta'] ?? null) !== null ? number_format((float)$h['venta'], 2, ',', '.') : '-' ?></td>
                                    <td class="text-end fw-bold"><?= number_format((float)($h['valor_usado'] ?? 0), 2, ',', '.') ?></td>
                                    <td>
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
                <div class="small text-muted mt-2">
                    La cotización por defecto para los comprobantes se configura en
                    <a href="<?= BASE_URL ?>/cotizaciones">Cotizaciones / Dólar</a>.
                    En cada comprobante el valor se puede editar manualmente.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
