<?php
require_once BASE_PATH . '/app/core/Model.php';
require_once BASE_PATH . '/app/models/CajaBanco.php';
require_once BASE_PATH . '/app/models/Cuentacorrientecliente.php';
require_once BASE_PATH . '/app/models/Cheque.php';
require_once BASE_PATH . '/app/helpers/AsientoAutomatico.php';
require_once BASE_PATH . '/app/services/PdfService.php';
require_once BASE_PATH . '/app/services/MailService.php';
require_once BASE_PATH . '/app/helpers/DocumentoBimonetario.php';

class Cobro extends Model
{
    /**
     * Listar todos los cobros con datos del cliente y caja/banco.
     */
    public function all(): array
    {
        return $this->db->query("
            SELECT p.*, 
                   COALESCE(p.cliente_nombre, c.razon_social) AS nombre_cliente,
                   cb.nombre AS caja_nombre,
                   ch.id AS cheque_id,
                   ch.numero AS cheque_numero,
                   ch.estado AS cheque_estado,
                   ch.fecha_vencimiento AS cheque_vencimiento
            FROM pagos p
            LEFT JOIN clientes c ON c.id = p.cliente_id
            LEFT JOIN tesoreria_cuentas cb ON cb.id = p.caja_banco_id
            LEFT JOIN cheques ch ON ch.pago_id = p.id
            ORDER BY p.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Buscar un cobro por ID con datos completos.
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT p.*, 
                   COALESCE(p.cliente_nombre, c.razon_social) AS nombre_cliente,
                   c.cuit, c.email, cb.nombre AS caja_nombre
            FROM pagos p
            LEFT JOIN clientes c ON c.id = p.cliente_id
            LEFT JOIN tesoreria_cuentas cb ON cb.id = p.caja_banco_id
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * Registrar un cobro completo: pago + ctacte + caja + asiento + PDF + mail.
     */
    public function registrar(array $data, bool $permitirExceso = false): int
    {
        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $clienteId = (int)$data['cliente_id'];
            $monto = (float)$data['monto'];
            $usuarioId = (int)$data['usuario_id'];
            $medioPago = $data['medio_pago'] ?? null;
            $observaciones = $data['observaciones'] ?? null;
            $cajaBancoId = !empty($data['caja_banco_id']) ? (int)$data['caja_banco_id'] : null;
            $clienteNombre = $data['cliente_nombre'] ?? null;
            $remitoId = !empty($data['remito_id']) ? (int)$data['remito_id'] : null;
            $cobranzaId = !empty($data['cobranza_id']) ? (int)$data['cobranza_id'] : null;

            $moneda = strtoupper((string)($data['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
            $cotizacion = (float)($data['cotizacion'] ?? 0);
            if ($cotizacion <= 0) {
                $cot = DocumentoBimonetario::cotizacion();
                $cotizacion = (float)$cot['valor'];
            }
            if ($cotizacion <= 0) { $cotizacion = 1; }
            $montoArs = $moneda === 'USD' ? round($monto * $cotizacion, 2) : round($monto, 2);
            $montoUsd = $moneda === 'USD' ? round($monto, 2) : round($monto / $cotizacion, 2);

            // Validar que no se pague de más en la moneda del cobro
            $ccModel = new CuentaCorrienteCliente();
            if ($moneda === 'USD') {
                $saldoActual = $ccModel->saldoClienteUsd($clienteId);
            } elseif ($clienteId == 9999 && !empty($clienteNombre)) {
                $saldoData = $ccModel->saldoPorNombreOcasional($clienteNombre);
                $saldoActual = (float)($saldoData['saldo'] ?? 0);
            } else {
                $saldoData = $ccModel->deudasActualCliente($clienteId);
                $saldoActual = (float)($saldoData[0]['saldo'] ?? 0);
            }
            if ($saldoActual <= 0 && !$permitirExceso) {
                throw new Exception('Este cliente no tiene deuda pendiente en ' . $moneda . '.');
            }
            if ($monto > $saldoActual && !$permitirExceso) {
                throw new Exception('El monto (' . money($monto, $moneda) . ') excede la deuda (' . money($saldoActual, $moneda) . ').');
            }

            // 1️⃣ Insertar pago
            $stmt = $this->db->prepare("
                INSERT INTO pagos
                    (cliente_id, cliente_nombre, usuario_id, monto, medio_pago, observaciones,
                     caja_banco_id, remito_id, cobranza_id, moneda_codigo, cotizacion, monto_ars, monto_usd, saldo_moneda)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $clienteId, $clienteNombre, $usuarioId, $monto, $medioPago, $observaciones,
                $cajaBancoId, $remitoId, $cobranzaId, $moneda, $cotizacion, $montoArs, $montoUsd, $saldoActual - $monto,
            ]);
            $pagoId = (int)$this->db->lastInsertId();

            // 1.b️⃣ Si el cobro es con cheque, guardar todos sus datos
            $chequeData = $data['cheque'] ?? null;
            if (!empty($chequeData)) {
                $chequeData['cliente_id'] = $clienteId;
                $chequeData['cliente_nombre'] = $clienteNombre !== '' ? $clienteNombre : null;
                $chequeData['monto'] = $monto;
                $chequeData['moneda_codigo'] = $moneda;
                $chequeData['cotizacion'] = $cotizacion;
                $chequeData['monto_ars'] = $montoArs;
                $chequeData['monto_usd'] = $montoUsd;
                $chequeData['usuario_id'] = $usuarioId;
                $chequeData['caja_banco_id'] = $cajaBancoId;
                $chequeModel = new Cheque();
                $chequeModel->crearParaPago($pagoId, $chequeData);
            }

            // 2️⃣ Registrar crédito en cuenta corriente
            $ccModel->registrarCredito(
                $clienteId,
                $monto,
                'PAGO',
                $pagoId,
                $usuarioId,
                $observaciones ?: "Cobro #{$pagoId}",
                $clienteNombre,
                $moneda,
                $cotizacion,
                $montoUsd
            );

            // 3️⃣ Impacto financiero. Con cheque NO se toca caja/banco: el
            // cheque queda como activo en cartera y se acredita recién cuando
            // el usuario lo marca como COBRADO.
            $asientoId = null;
            if (empty($chequeData) && $cajaBancoId) {
                $asientoAuto = new AsientoAutomatico();
                $asientoId = $asientoAuto->ventaCredito($clienteId, $montoArs, 'PAGO', $pagoId, $usuarioId, $cajaBancoId, $clienteNombre);
            }

            // 4️⃣ Generar PDF del recibo (no bloquea el cobro si falla)
            try {
                $pdfService = new PdfService();
                $pdfPath = $pdfService->generarReciboPago($pagoId);
                $this->db->prepare("UPDATE pagos SET pdf_path = ? WHERE id = ?")->execute([$pdfPath, $pagoId]);
            } catch (Throwable $e) {
                empresaLog("Error generando PDF de cobro #{$pagoId}: " . $e->getMessage(), 'ERROR');
            }

            // 5️⃣ Enviar mail
            try {
                $mail = new MailService();
                $mail->enviarPago($pagoId);
            } catch (Exception $e) {
                empresaLog("Error enviando mail de cobro #{$pagoId}: " . $e->getMessage(), 'ERROR');
            }

            if (!$inTransaction) {
                $this->db->commit();
            }
            return $pagoId;

        } catch (Exception $e) {
            if (!$inTransaction) {
                $this->db->rollBack();
            }
            empresaLog('Error al registrar cobro: ' . $e->getMessage(), 'ERROR');
            throw new Exception('Error al registrar cobro: ' . $e->getMessage());
        }
    }

    /**
     * Anular un cobro: revertir ctacte + caja + marcar pago como anulado.
     */
    public function anular(int $pagoId, int $usuarioId): void
    {
        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $pago = $this->find($pagoId);
            if (!$pago) throw new Exception('Cobro no encontrado');
            if (!empty($pago['anulado'])) throw new Exception('El cobro ya está anulado');

            // 1️⃣ Revertir crédito en ctacte (registrar un DEBITO por el mismo monto).
            // Si el cheque ya fue rechazado, el rechazo ya volvió a debitar al
            // cliente, así que no hay que debitar dos veces.
            $chequeModel = new Cheque();
            $cheque = $chequeModel->porPago($pagoId);
            $creditoYaRevertido = false;
            if ($cheque && strtoupper((string)$cheque['estado']) === 'RECHAZADO') {
                // El rechazo nuevo ya debitó al cliente. Verificamos el
                // movimiento para no duplicar el débito con datos viejos.
                $stmtRev = $this->db->prepare("
                    SELECT COUNT(*) FROM cuentas_corriente_clientes
                    WHERE origen = 'CHEQUE_RECHAZADO' AND referencia_id = ? AND tipo = 'DEBITO'
                ");
                $stmtRev->execute([(int)$cheque['id']]);
                $creditoYaRevertido = (int)$stmtRev->fetchColumn() > 0;
            }

            if (!$creditoYaRevertido) {
                $ccModel = new CuentaCorrienteCliente();
                $ccModel->registrarDebito(
                    $pago['cliente_id'],
                    (float)$pago['monto'],
                    'ANULACION_PAGO',
                    $pagoId,
                    $usuarioId,
                    'Anulación de cobro #' . $pagoId,
                    $pago['cliente_nombre'] ?? null,
                    (string)($pago['moneda_codigo'] ?? 'ARS'),
                    (float)($pago['cotizacion'] ?? 1),
                    (float)($pago['monto_usd'] ?? 0)
                );
            }

            // 2️⃣ Revertir el impacto financiero. Si el cobro fue con cheque,
            // el cheque maneja su propia reversión (banco, cartera o endoso).
            if ($cheque) {
                $chequeModel->anularCobro($pagoId, $usuarioId);
            } elseif (!empty($pago['caja_banco_id'])) {
                $cajaModel = new CajaBanco();
                $cajaModel->registrarMovimiento([
                    'caja_banco_id' => $pago['caja_banco_id'],
                    'fecha' => date('Y-m-d'),
                    'tipo' => 'EGRESO',
                    'monto' => (float)$pago['monto'],
                    'descripcion' => 'Anulación de cobro #' . $pagoId,
                    'referencia_modulo' => 'COBROS',
                    'referencia_tipo' => 'ANULACION',
                    'referencia_id' => $pagoId,
                    'usuario_id' => $usuarioId,
                    'cotizacion' => (float)($pago['cotizacion'] ?? 1),
                ]);
            }

            // 3️⃣ Marcar pago como anulado
            $this->db->prepare("UPDATE pagos SET anulado = 1 WHERE id = ?")->execute([$pagoId]);

            if (!$inTransaction) {
                $this->db->commit();
            }

        } catch (Exception $e) {
            if (!$inTransaction) {
                $this->db->rollBack();
            }
            empresaLog('Error al anular cobro: ' . $e->getMessage(), 'ERROR');
            throw new Exception('Error al anular cobro: ' . $e->getMessage());
        }
    }
}
