<?php
require_once BASE_PATH . '/app/core/Model.php';
require_once BASE_PATH . '/app/helpers/DocumentoBimonetario.php';
require_once BASE_PATH . '/app/models/CuentaContable.php';
require_once BASE_PATH . '/app/models/AsientoContable.php';

/**
 * Cuentas y movimientos de Tesoreria.
 *
 * Tablas propias:
 *  - tesoreria_cuentas: cajas, bancos y fondos (con saldo nativo y equivalencias)
 *  - tesoreria_movimientos: libro de ingresos/egresos por cuenta
 *  - tesoreria_transferencias: cabecera de transferencias entre cuentas
 *
 * Los movimientos de transferencia generan dos filas en tesoreria_movimientos
 * (egreso en origen e ingreso en destino) vinculadas por transferencia_id.
 * Las anulaciones no borran filas: generan movimientos y asientos inversos.
 */
class CajaBanco extends Model{

    public function getAll(): array{
        $stmt = $this->db->query("
            SELECT tc.*, cc.codigo AS cuenta_codigo, cc.nombre AS cuenta_nombre
            FROM tesoreria_cuentas tc
            LEFT JOIN cuentas_contables cc ON cc.id = tc.cuenta_contable_id
            ORDER BY tc.tipo, tc.nombre
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActivas(): array{
        $stmt = $this->db->query("
            SELECT tc.*, cc.codigo AS cuenta_codigo, cc.nombre AS cuenta_nombre
            FROM tesoreria_cuentas tc
            LEFT JOIN cuentas_contables cc ON cc.id = tc.cuenta_contable_id
            WHERE tc.activa = 1
            ORDER BY tc.tipo, tc.nombre
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array{
        $stmt = $this->db->prepare("
            SELECT tc.*, cc.codigo AS cuenta_codigo, cc.nombre AS cuenta_nombre
            FROM tesoreria_cuentas tc
            LEFT JOIN cuentas_contables cc ON cc.id = tc.cuenta_contable_id
            WHERE tc.id = :id
        ");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * Crea una cuenta de tesoreria. Si tiene saldo inicial distinto de cero
     * genera el asiento contable de apertura (DEBE/HABER cuenta de tesoreria
     * contra la cuenta de apertura indicada o 3100 Capital Social).
     */
    public function create(array $data): int{
        $nombre = trim((string)($data['nombre'] ?? ''));
        $tipo = strtoupper(trim((string)($data['tipo'] ?? '')));
        if ($nombre === '') {
            throw new Exception('El nombre de la caja/banco es obligatorio.');
        }
        if (!in_array($tipo, ['CAJA', 'BANCO', 'FONDO'], true)) {
            throw new Exception('Tipo de caja/banco inválido.');
        }

        $cot = DocumentoBimonetario::cotizacion($data['cotizacion'] ?? null);
        $cotRef = (float)$cot['valor'];
        if ($cotRef <= 0) { $cotRef = 1; }
        $moneda = strtoupper(trim((string)($data['moneda_codigo'] ?? $data['moneda'] ?? 'ARS'))) === 'USD' ? 'USD' : 'ARS';
        $saldoInicial = round((float)($data['saldo_inicial'] ?? 0), 2);
        $saldoInicialArs = $moneda === 'USD' ? round($saldoInicial * $cotRef, 2) : round($saldoInicial, 2);
        $saldoInicialUsd = $moneda === 'USD' ? round($saldoInicial, 2) : round($saldoInicial / $cotRef, 2);
        $cuentaContableId = !empty($data['cuenta_contable_id']) ? (int)$data['cuenta_contable_id'] : null;
        $usuarioId = (int)($data['usuario_id'] ?? ($_SESSION['user_id'] ?? 0));

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                INSERT INTO tesoreria_cuentas
                    (nombre, tipo, banco, numero_cuenta, cbu, saldo_inicial, saldo_actual,
                     cuenta_contable_id, activa, moneda_codigo, cotizacion_ultima,
                     saldo_inicial_ars, saldo_inicial_usd, saldo_actual_ars, saldo_actual_usd)
                VALUES (:nombre, :tipo, :banco, :numero_cuenta, :cbu, :saldo_inicial, :saldo_actual,
                        :cuenta_contable_id, 1, :moneda_codigo, :cotizacion,
                        :saldo_inicial_ars, :saldo_inicial_usd, :saldo_actual_ars, :saldo_actual_usd)
            ");
            $stmt->execute([
                ':nombre'             => $nombre,
                ':tipo'               => $tipo,
                ':banco'              => trim((string)($data['banco'] ?? '')) ?: null,
                ':numero_cuenta'      => trim((string)($data['numero_cuenta'] ?? '')) ?: null,
                ':cbu'                => trim((string)($data['cbu'] ?? '')) ?: null,
                ':saldo_inicial'      => $saldoInicial,
                ':saldo_actual'       => $saldoInicial,
                ':cuenta_contable_id' => $cuentaContableId,
                ':moneda_codigo'      => $moneda,
                ':cotizacion'         => $cotRef,
                ':saldo_inicial_ars'  => $saldoInicialArs,
                ':saldo_inicial_usd'  => $saldoInicialUsd,
                ':saldo_actual_ars'   => $saldoInicialArs,
                ':saldo_actual_usd'   => $saldoInicialUsd,
            ]);
            $cuentaId = (int)$this->db->lastInsertId();

            if ($saldoInicial != 0) {
                if ($usuarioId <= 0) {
                    throw new Exception('Se requiere un usuario para registrar el asiento de apertura.');
                }
                if (!$cuentaContableId) {
                    throw new Exception('Asocie una cuenta contable a la caja/banco para registrar el saldo inicial.');
                }
                $cuentaTesoreria = (new CuentaContable())->findById($cuentaContableId);
                if (!$cuentaTesoreria || (int)($cuentaTesoreria['acepta_movimiento'] ?? 0) !== 1) {
                    throw new Exception('La cuenta contable asociada a la caja/banco no acepta movimientos.');
                }

                $cuentaApertura = null;
                if (!empty($data['cuenta_apertura_id'])) {
                    $cuentaApertura = (new CuentaContable())->findById((int)$data['cuenta_apertura_id']);
                }
                if (!$cuentaApertura) {
                    $cuentaApertura = (new CuentaContable())->findByCodigo('3100');
                }
                if (!$cuentaApertura) {
                    throw new Exception('No se encontró la cuenta contable de apertura (3100 Capital Social).');
                }

                $montoAsiento = round(abs($saldoInicialArs), 2);
                if ($montoAsiento <= 0) {
                    throw new Exception('El saldo inicial no tiene un importe contable válido.');
                }

                $lineas = [];
                if ($saldoInicialArs >= 0) {
                    $lineas[] = ['cuenta_contable_id' => $cuentaContableId, 'debe' => $montoAsiento, 'haber' => 0];
                    $lineas[] = ['cuenta_contable_id' => $cuentaApertura['id'], 'debe' => 0, 'haber' => $montoAsiento];
                } else {
                    $lineas[] = ['cuenta_contable_id' => $cuentaApertura['id'], 'debe' => $montoAsiento, 'haber' => 0];
                    $lineas[] = ['cuenta_contable_id' => $cuentaContableId, 'debe' => 0, 'haber' => $montoAsiento];
                }

                (new AsientoContable())->create([
                    'fecha'         => date('Y-m-d'),
                    'descripcion'   => "Saldo inicial {$nombre}",
                    'tipo'          => 'OPERACION',
                    'origen_modulo' => 'TESORERIA',
                    'origen_tipo'   => 'APERTURA',
                    'origen_id'     => $cuentaId,
                    'usuario_id'    => $usuarioId,
                    'observaciones' => 'Asiento automático de apertura de cuenta de tesorería.',
                    'cotizacion'    => $cotRef,
                ], $lineas);
            }

            $this->db->commit();
            return $cuentaId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): bool{
        $actual = $this->findById($id);
        if (!$actual) {
            throw new Exception('Caja/banco no encontrado.');
        }
        if (array_key_exists('moneda_codigo', $data) || array_key_exists('moneda', $data)) {
            $nuevaMoneda = strtoupper(trim((string)($data['moneda_codigo'] ?? $data['moneda'] ?? ''))) === 'USD' ? 'USD' : 'ARS';
            if ($nuevaMoneda !== ($actual['moneda_codigo'] ?? 'ARS')) {
                throw new Exception('No se puede cambiar la moneda de una cuenta con movimientos.');
            }
        }

        $stmt = $this->db->prepare("
            UPDATE tesoreria_cuentas SET
                nombre = :nombre, tipo = :tipo, banco = :banco,
                numero_cuenta = :numero_cuenta, cbu = :cbu,
                cuenta_contable_id = :cuenta_contable_id, activa = :activa
            WHERE id = :id
        ");
        return $stmt->execute([
            ':id'                 => $id,
            ':nombre'             => $data['nombre'],
            ':tipo'               => $data['tipo'],
            ':banco'              => $data['banco'] ?? null,
            ':numero_cuenta'      => $data['numero_cuenta'] ?? null,
            ':cbu'                => $data['cbu'] ?? null,
            ':cuenta_contable_id' => $data['cuenta_contable_id'] ?? null,
            ':activa'             => $data['activa'] ?? 1,
        ]);
    }

    private function resolverCotizacion($override = null): float{
        $cot = (float)($override ?? 0);
        if ($cot <= 0) {
            $cot = (float)(DocumentoBimonetario::cotizacion()['valor'] ?? 0);
        }
        return $cot > 0 ? $cot : 1.0;
    }

    /**
     * Registra un movimiento simple (ingreso o egreso) en una cuenta de tesoreria.
     * Compatible con la API historica: acepta caja_banco_id o cuenta_id.
     */
    public function registrarMovimiento(array $data): int{
        $owner = !$this->db->inTransaction();
        if ($owner) {
            $this->db->beginTransaction();
        }
        try {
            $id = $this->insertarMovimientoInterno($data, !empty($data['validar_saldo']));
            if ($owner) {
                $this->db->commit();
            }
            return $id;
        } catch (Throwable $e) {
            if ($owner && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Inserta el movimiento y actualiza el saldo de la cuenta. Debe ejecutarse
     * dentro de una transaccion para que el bloqueo FOR UPDATE proteja el saldo.
     */
    private function insertarMovimientoInterno(array $data, bool $validarSaldo = false): int{
        $cuentaId = (int)($data['cuenta_id'] ?? $data['caja_banco_id'] ?? 0);
        if ($cuentaId <= 0) {
            throw new Exception('Cuenta de tesorería no válida.');
        }

        $stmt = $this->db->prepare("SELECT * FROM tesoreria_cuentas WHERE id = :id FOR UPDATE");
        $stmt->execute([':id' => $cuentaId]);
        $cuenta = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$cuenta) {
            throw new Exception('Caja/Banco no encontrado.');
        }
        if (empty($cuenta['activa'])) {
            throw new Exception('La cuenta de tesorería está inactiva.');
        }

        $tipo = strtoupper(trim((string)($data['tipo'] ?? '')));
        if (!in_array($tipo, ['INGRESO', 'EGRESO'], true)) {
            throw new Exception('Tipo de movimiento de tesorería inválido.');
        }

        $monto = round((float)($data['monto'] ?? 0), 2);
        if ($monto <= 0) {
            throw new Exception('El monto del movimiento debe ser mayor a cero.');
        }

        $fecha = trim((string)($data['fecha'] ?? ''));
        if ($fecha === '') {
            $fecha = date('Y-m-d');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            throw new Exception('La fecha del movimiento no es válida.');
        }

        $usuarioId = (int)($data['usuario_id'] ?? 0);
        if ($usuarioId <= 0) {
            throw new Exception('Usuario no válido para registrar el movimiento.');
        }

        $descripcion = trim((string)($data['descripcion'] ?? ''));
        if (strlen($descripcion) > 255) {
            throw new Exception('La descripción del movimiento no puede superar los 255 caracteres.');
        }

        $saldoAnterior = round((float)$cuenta['saldo_actual'], 2);
        if ($validarSaldo && $tipo === 'EGRESO' && ($saldoAnterior + 0.005) < $monto) {
            throw new Exception('Saldo insuficiente en ' . $cuenta['nombre'] . '. Disponible: ' . number_format($saldoAnterior, 2, ',', '.') . '.');
        }
        $saldoPosterior = $tipo === 'INGRESO' ? $saldoAnterior + $monto : $saldoAnterior - $monto;
        $saldoPosterior = round($saldoPosterior, 2);

        $moneda = strtoupper((string)($cuenta['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
        $cotizacion = $this->resolverCotizacion($data['cotizacion'] ?? null);

        $montoArs = $moneda === 'USD' ? round($monto * $cotizacion, 2) : round($monto, 2);
        $montoUsd = $moneda === 'USD' ? round($monto, 2) : round($monto / $cotizacion, 2);
        $saldoAntArs = $moneda === 'USD' ? round($saldoAnterior * $cotizacion, 2) : round($saldoAnterior, 2);
        $saldoAntUsd = $moneda === 'USD' ? round($saldoAnterior, 2) : round($saldoAnterior / $cotizacion, 2);
        $saldoPostArs = $moneda === 'USD' ? round($saldoPosterior * $cotizacion, 2) : round($saldoPosterior, 2);
        $saldoPostUsd = $moneda === 'USD' ? round($saldoPosterior, 2) : round($saldoPosterior / $cotizacion, 2);

        $stmt = $this->db->prepare("
            INSERT INTO tesoreria_movimientos
                (cuenta_id, fecha, tipo, monto, saldo_anterior, saldo_posterior, descripcion,
                 asiento_contable_id, referencia_modulo, referencia_tipo, referencia_id, usuario_id,
                 moneda_codigo, cotizacion, monto_ars, monto_usd,
                 saldo_anterior_ars, saldo_anterior_usd, saldo_posterior_ars, saldo_posterior_usd,
                 transferencia_id, contraparte_cuenta_id, reverso_de_id)
            VALUES
                (:cuenta_id, :fecha, :tipo, :monto, :saldo_anterior, :saldo_posterior, :descripcion,
                 :asiento_contable_id, :referencia_modulo, :referencia_tipo, :referencia_id, :usuario_id,
                 :moneda_codigo, :cotizacion, :monto_ars, :monto_usd,
                 :saldo_anterior_ars, :saldo_anterior_usd, :saldo_posterior_ars, :saldo_posterior_usd,
                 :transferencia_id, :contraparte_cuenta_id, :reverso_de_id)
        ");
        $stmt->execute([
            ':cuenta_id'             => $cuentaId,
            ':fecha'                 => $fecha,
            ':tipo'                  => $tipo,
            ':monto'                 => $monto,
            ':saldo_anterior'        => $saldoAnterior,
            ':saldo_posterior'       => $saldoPosterior,
            ':descripcion'           => $descripcion !== '' ? $descripcion : null,
            ':asiento_contable_id'   => !empty($data['asiento_contable_id']) ? (int)$data['asiento_contable_id'] : null,
            ':referencia_modulo'     => !empty($data['referencia_modulo']) ? (string)$data['referencia_modulo'] : null,
            ':referencia_tipo'       => !empty($data['referencia_tipo']) ? (string)$data['referencia_tipo'] : null,
            ':referencia_id'         => !empty($data['referencia_id']) ? (int)$data['referencia_id'] : null,
            ':usuario_id'            => $usuarioId,
            ':moneda_codigo'         => $moneda,
            ':cotizacion'            => $cotizacion,
            ':monto_ars'             => $montoArs,
            ':monto_usd'             => $montoUsd,
            ':saldo_anterior_ars'    => $saldoAntArs,
            ':saldo_anterior_usd'    => $saldoAntUsd,
            ':saldo_posterior_ars'   => $saldoPostArs,
            ':saldo_posterior_usd'   => $saldoPostUsd,
            ':transferencia_id'      => !empty($data['transferencia_id']) ? (int)$data['transferencia_id'] : null,
            ':contraparte_cuenta_id' => !empty($data['contraparte_cuenta_id']) ? (int)$data['contraparte_cuenta_id'] : null,
            ':reverso_de_id'         => !empty($data['reverso_de_id']) ? (int)$data['reverso_de_id'] : null,
        ]);
        $movimientoId = (int)$this->db->lastInsertId();

        $stmt2 = $this->db->prepare("
            UPDATE tesoreria_cuentas
            SET saldo_actual = :saldo,
                saldo_actual_ars = :saldo_ars,
                saldo_actual_usd = :saldo_usd,
                cotizacion_ultima = :cot,
                moneda_codigo = :moneda
            WHERE id = :id
        ");
        $stmt2->execute([
            ':saldo'     => $saldoPosterior,
            ':saldo_ars' => $saldoPostArs,
            ':saldo_usd' => $saldoPostUsd,
            ':cot'       => $cotizacion,
            ':moneda'    => $moneda,
            ':id'        => $cuentaId,
        ]);

        return $movimientoId;
    }

    /**
     * Registra un ingreso o egreso manual con asiento contable automatico.
     *
     * $data: cuenta_id (o caja_banco_id), tipo INGRESO/EGRESO, fecha, monto,
     * descripcion, contrapartida_cuenta_id, usuario_id, cotizacion opcional.
     *
     * @return array{movimiento_id:int,asiento_id:int}
     */
    public function registrarMovimientoManual(array $data): array{
        $cuentaId = (int)($data['cuenta_id'] ?? $data['caja_banco_id'] ?? 0);
        $tipo = strtoupper(trim((string)($data['tipo'] ?? '')));
        $monto = round((float)($data['monto'] ?? 0), 2);
        $fecha = trim((string)($data['fecha'] ?? '')) ?: date('Y-m-d');
        $descripcion = trim((string)($data['descripcion'] ?? ''));
        $contrapartidaId = (int)($data['contrapartida_cuenta_id'] ?? 0);
        $usuarioId = (int)($data['usuario_id'] ?? 0);

        if ($cuentaId <= 0) {
            throw new Exception('Seleccione la caja o banco.');
        }
        if (!in_array($tipo, ['INGRESO', 'EGRESO'], true)) {
            throw new Exception('Seleccione si es ingreso o egreso.');
        }
        if ($monto <= 0) {
            throw new Exception('El monto debe ser mayor a cero.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            throw new Exception('La fecha no es válida.');
        }
        if ($descripcion === '') {
            throw new Exception('Ingrese la descripción del movimiento.');
        }
        if (strlen($descripcion) > 255) {
            throw new Exception('La descripción no puede superar los 255 caracteres.');
        }
        if ($contrapartidaId <= 0) {
            throw new Exception('Seleccione la cuenta contable de contrapartida.');
        }
        if ($usuarioId <= 0) {
            throw new Exception('Usuario no válido.');
        }

        $cuenta = $this->findById($cuentaId);
        if (!$cuenta || empty($cuenta['activa'])) {
            throw new Exception('Caja/Banco no encontrado o inactivo.');
        }
        $cuentaContableId = (int)($cuenta['cuenta_contable_id'] ?? 0);
        if ($cuentaContableId <= 0) {
            throw new Exception('La cuenta de tesorería no tiene cuenta contable asociada.');
        }

        $cuentaModel = new CuentaContable();
        $cuentaTesoreria = $cuentaModel->findById($cuentaContableId);
        if (!$cuentaTesoreria || (int)($cuentaTesoreria['acepta_movimiento'] ?? 0) !== 1 || empty($cuentaTesoreria['activa'])) {
            throw new Exception('La cuenta contable de tesorería no está activa o no acepta movimientos.');
        }
        $contrapartida = $cuentaModel->findById($contrapartidaId);
        if (!$contrapartida || (int)($contrapartida['acepta_movimiento'] ?? 0) !== 1 || empty($contrapartida['activa'])) {
            throw new Exception('La cuenta contable de contrapartida no está activa o no acepta movimientos.');
        }
        if ((int)$contrapartida['id'] === $cuentaContableId) {
            throw new Exception('La contrapartida no puede ser la misma cuenta contable de tesorería.');
        }

        $moneda = strtoupper((string)($cuenta['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
        $cotizacion = $this->resolverCotizacion($data['cotizacion'] ?? null);
        $montoArs = $moneda === 'USD' ? round($monto * $cotizacion, 2) : round($monto, 2);
        if ($montoArs <= 0) {
            throw new Exception('El importe contable del movimiento debe ser mayor a cero.');
        }

        $lineas = [];
        if ($tipo === 'INGRESO') {
            $lineas[] = ['cuenta_contable_id' => $cuentaContableId, 'debe' => $montoArs, 'haber' => 0];
            $lineas[] = ['cuenta_contable_id' => $contrapartidaId, 'debe' => 0, 'haber' => $montoArs];
        } else {
            $lineas[] = ['cuenta_contable_id' => $contrapartidaId, 'debe' => $montoArs, 'haber' => 0];
            $lineas[] = ['cuenta_contable_id' => $cuentaContableId, 'debe' => 0, 'haber' => $montoArs];
        }

        $owner = !$this->db->inTransaction();
        if ($owner) {
            $this->db->beginTransaction();
        }
        try {
            $movimientoId = $this->insertarMovimientoInterno([
                'cuenta_id'         => $cuentaId,
                'fecha'             => $fecha,
                'tipo'              => $tipo,
                'monto'             => $monto,
                'descripcion'       => $descripcion,
                'usuario_id'        => $usuarioId,
                'cotizacion'        => $cotizacion,
                'referencia_modulo' => 'TESORERIA',
                'referencia_tipo'   => 'MANUAL',
                'asiento_contable_id' => null,
            ], true);

            $asientoId = (new AsientoContable())->create([
                'fecha'         => $fecha,
                'descripcion'   => $descripcion,
                'tipo'          => 'OPERACION',
                'origen_modulo' => 'TESORERIA',
                'origen_tipo'   => 'MANUAL',
                'origen_id'     => $movimientoId,
                'usuario_id'    => $usuarioId,
                'observaciones' => ($tipo === 'INGRESO' ? 'Ingreso' : 'Egreso') . ' manual de tesorería.',
                'cotizacion'    => $cotizacion,
            ], $lineas);

            $this->db->prepare("
                UPDATE tesoreria_movimientos
                SET asiento_contable_id = :asiento_id, referencia_id = :referencia_id
                WHERE id = :id
            ")->execute([
                ':asiento_id'    => $asientoId,
                ':referencia_id' => $movimientoId,
                ':id'            => $movimientoId,
            ]);

            if ($owner) {
                $this->db->commit();
            }
            return ['movimiento_id' => $movimientoId, 'asiento_id' => $asientoId];
        } catch (Throwable $e) {
            if ($owner && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Anula un movimiento manual generando movimiento y asiento inversos.
     *
     * @return array{movimiento_id:int,asiento_id:int}
     */
    public function anularMovimientoManual(int $movimientoId, int $usuarioId, string $motivo): array{
        $motivo = trim($motivo);
        if ($motivo === '') {
            throw new Exception('Indique el motivo de anulación.');
        }
        if (strlen($motivo) > 255) {
            throw new Exception('El motivo no puede superar los 255 caracteres.');
        }

        $owner = !$this->db->inTransaction();
        if ($owner) {
            $this->db->beginTransaction();
        }
        try {
            $stmt = $this->db->prepare("SELECT * FROM tesoreria_movimientos WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $movimientoId]);
            $mov = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$mov) {
                throw new Exception('Movimiento no encontrado.');
            }
            if (($mov['referencia_modulo'] ?? '') !== 'TESORERIA' || ($mov['referencia_tipo'] ?? '') !== 'MANUAL') {
                throw new Exception('Solo se pueden anular movimientos manuales de tesorería desde aquí.');
            }
            if (!empty($mov['reverso_de_id'])) {
                throw new Exception('No se puede anular un movimiento de reverso.');
            }
            $stmtRev = $this->db->prepare("SELECT id FROM tesoreria_movimientos WHERE reverso_de_id = :id LIMIT 1");
            $stmtRev->execute([':id' => $movimientoId]);
            if ($stmtRev->fetchColumn() !== false) {
                throw new Exception('El movimiento ya fue anulado.');
            }
            $asientoId = (int)($mov['asiento_contable_id'] ?? 0);
            if ($asientoId <= 0) {
                throw new Exception('El movimiento no tiene asiento contable asociado.');
            }

            $asientoReversoId = (new AsientoContable())->anular($asientoId, $usuarioId);
            $tipoReverso = ($mov['tipo'] === 'INGRESO') ? 'EGRESO' : 'INGRESO';
            $descripcion = 'Anulación movimiento #' . $movimientoId . ': ' . $motivo;
            if (strlen($descripcion) > 255) {
                $descripcion = substr($descripcion, 0, 252) . '...';
            }

            $reversoId = $this->insertarMovimientoInterno([
                'cuenta_id'           => (int)$mov['cuenta_id'],
                'fecha'               => date('Y-m-d'),
                'tipo'                => $tipoReverso,
                'monto'               => (float)$mov['monto'],
                'descripcion'         => $descripcion,
                'asiento_contable_id' => $asientoReversoId,
                'referencia_modulo'   => 'TESORERIA',
                'referencia_tipo'     => 'REVERSO',
                'referencia_id'       => $movimientoId,
                'usuario_id'          => $usuarioId,
                'cotizacion'          => (float)$mov['cotizacion'],
                'reverso_de_id'       => $movimientoId,
            ], false);

            if ($owner) {
                $this->db->commit();
            }
            return ['movimiento_id' => $reversoId, 'asiento_id' => $asientoReversoId];
        } catch (Throwable $e) {
            if ($owner && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Registra una transferencia entre dos cuentas de tesoreria.
     * Genera un movimiento de egreso en origen, uno de ingreso en destino y un
     * asiento contable. Si las monedas difieren se usa la cotizacion y la
     * diferencia se imputa a diferencia de cambio (4900 ganancia / 5900 perdida).
     *
     * $data: cuenta_origen_id, cuenta_destino_id, fecha, monto, monto_destino
     * opcional, cotizacion opcional, descripcion, usuario_id.
     *
     * @return array{transferencia_id:int,asiento_id:int,movimiento_origen_id:int,movimiento_destino_id:int}
     */
    public function registrarTransferencia(array $data): array{
        $origenId = (int)($data['cuenta_origen_id'] ?? 0);
        $destinoId = (int)($data['cuenta_destino_id'] ?? 0);
        $fecha = trim((string)($data['fecha'] ?? '')) ?: date('Y-m-d');
        $montoOrigen = round((float)($data['monto'] ?? 0), 2);
        $montoDestinoInput = round((float)($data['monto_destino'] ?? 0), 2);
        $descripcion = trim((string)($data['descripcion'] ?? ''));
        $usuarioId = (int)($data['usuario_id'] ?? 0);

        if ($origenId <= 0 || $destinoId <= 0) {
            throw new Exception('Seleccione las cuentas de origen y destino.');
        }
        if ($origenId === $destinoId) {
            throw new Exception('La cuenta de origen y destino deben ser distintas.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            throw new Exception('La fecha no es válida.');
        }
        if ($montoOrigen <= 0) {
            throw new Exception('El monto a transferir debe ser mayor a cero.');
        }
        if (strlen($descripcion) > 255) {
            throw new Exception('La descripción no puede superar los 255 caracteres.');
        }
        if ($usuarioId <= 0) {
            throw new Exception('Usuario no válido.');
        }

        $cotizacion = $this->resolverCotizacion($data['cotizacion'] ?? null);
        $owner = !$this->db->inTransaction();
        if ($owner) {
            $this->db->beginTransaction();
        }
        try {
            // Bloquear ambas cuentas en orden estable para evitar deadlocks.
            $ids = [$origenId, $destinoId];
            sort($ids, SORT_NUMERIC);
            $cuentas = [];
            $stmtCuenta = $this->db->prepare("SELECT * FROM tesoreria_cuentas WHERE id = :id FOR UPDATE");
            foreach ($ids as $id) {
                $stmtCuenta->execute([':id' => $id]);
                $row = $stmtCuenta->fetch(PDO::FETCH_ASSOC);
                if (!$row) {
                    throw new Exception('Cuenta de tesorería no encontrada.');
                }
                if (empty($row['activa'])) {
                    throw new Exception('La cuenta "' . $row['nombre'] . '" está inactiva.');
                }
                $cuentas[(int)$row['id']] = $row;
            }
            $origen = $cuentas[$origenId];
            $destino = $cuentas[$destinoId];

            if (empty($origen['cuenta_contable_id']) || empty($destino['cuenta_contable_id'])) {
                throw new Exception('Ambas cuentas de tesorería deben tener cuenta contable asociada.');
            }
            $cuentaModel = new CuentaContable();
            $ccOrigen = $cuentaModel->findById((int)$origen['cuenta_contable_id']);
            $ccDestino = $cuentaModel->findById((int)$destino['cuenta_contable_id']);
            if (!$ccOrigen || !$ccDestino || (int)($ccOrigen['acepta_movimiento'] ?? 0) !== 1 || (int)($ccDestino['acepta_movimiento'] ?? 0) !== 1) {
                throw new Exception('Las cuentas contables de tesorería deben estar activas y aceptar movimientos.');
            }

            $saldoOrigen = round((float)$origen['saldo_actual'], 2);
            if (($saldoOrigen + 0.005) < $montoOrigen) {
                throw new Exception('Saldo insuficiente en ' . $origen['nombre'] . '. Disponible: ' . number_format($saldoOrigen, 2, ',', '.') . '.');
            }

            $monedaOrigen = strtoupper((string)($origen['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
            $monedaDestino = strtoupper((string)($destino['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';

            if ($monedaOrigen === $monedaDestino) {
                $montoDestino = $montoOrigen;
            } elseif ($montoDestinoInput > 0) {
                $montoDestino = $montoDestinoInput;
            } elseif ($monedaOrigen === 'USD' && $monedaDestino === 'ARS') {
                $montoDestino = round($montoOrigen * $cotizacion, 2);
            } else {
                $montoDestino = round($montoOrigen / $cotizacion, 2);
            }
            if ($montoDestino <= 0) {
                throw new Exception('El monto a acreditar en la cuenta destino debe ser mayor a cero.');
            }

            $origenArs = $monedaOrigen === 'USD' ? round($montoOrigen * $cotizacion, 2) : round($montoOrigen, 2);
            $destinoArs = $monedaDestino === 'USD' ? round($montoDestino * $cotizacion, 2) : round($montoDestino, 2);
            $diferenciaArs = round($destinoArs - $origenArs, 2);

            $lineas = [
                ['cuenta_contable_id' => (int)$destino['cuenta_contable_id'], 'debe' => $destinoArs, 'haber' => 0],
                ['cuenta_contable_id' => (int)$origen['cuenta_contable_id'], 'debe' => 0, 'haber' => $origenArs],
            ];
            if ($diferenciaArs > 0) {
                $cuentaGanancia = $cuentaModel->findByCodigo('4900');
                if (!$cuentaGanancia) {
                    throw new Exception('No existe la cuenta contable 4900 (Diferencia de Cambio Ganancia).');
                }
                $lineas[] = ['cuenta_contable_id' => (int)$cuentaGanancia['id'], 'debe' => 0, 'haber' => abs($diferenciaArs)];
            } elseif ($diferenciaArs < 0) {
                $cuentaPerdida = $cuentaModel->findByCodigo('5900');
                if (!$cuentaPerdida) {
                    throw new Exception('No existe la cuenta contable 5900 (Diferencia de Cambio Perdida).');
                }
                $lineas[] = ['cuenta_contable_id' => (int)$cuentaPerdida['id'], 'debe' => abs($diferenciaArs), 'haber' => 0];
            }

            $descripcionBase = $descripcion !== ''
                ? $descripcion
                : ("Transferencia de {$origen['nombre']} a {$destino['nombre']}");
            if (strlen($descripcionBase) > 255) {
                throw new Exception('La descripción no puede superar los 255 caracteres.');
            }

            $stmtTransf = $this->db->prepare("
                INSERT INTO tesoreria_transferencias
                    (fecha, cuenta_origen_id, cuenta_destino_id, monto_origen, moneda_origen,
                     monto_destino, moneda_destino, cotizacion, monto_ars, monto_usd,
                     descripcion, asiento_contable_id, usuario_id)
                VALUES
                    (:fecha, :cuenta_origen_id, :cuenta_destino_id, :monto_origen, :moneda_origen,
                     :monto_destino, :moneda_destino, :cotizacion, :monto_ars, :monto_usd,
                     :descripcion, NULL, :usuario_id)
            ");
            $stmtTransf->execute([
                ':fecha'            => $fecha,
                ':cuenta_origen_id' => $origenId,
                ':cuenta_destino_id'=> $destinoId,
                ':monto_origen'     => $montoOrigen,
                ':moneda_origen'    => $monedaOrigen,
                ':monto_destino'    => $montoDestino,
                ':moneda_destino'   => $monedaDestino,
                ':cotizacion'       => $cotizacion,
                ':monto_ars'        => $origenArs,
                ':monto_usd'        => $monedaOrigen === 'USD' ? $montoOrigen : round($origenArs / $cotizacion, 2),
                ':descripcion'      => $descripcionBase,
                ':usuario_id'       => $usuarioId,
            ]);
            $transferenciaId = (int)$this->db->lastInsertId();

            $asientoId = (new AsientoContable())->create([
                'fecha'         => $fecha,
                'descripcion'   => $descripcionBase,
                'tipo'          => 'OPERACION',
                'origen_modulo' => 'TESORERIA',
                'origen_tipo'   => 'TRANSFERENCIA',
                'origen_id'     => $transferenciaId,
                'usuario_id'    => $usuarioId,
                'observaciones' => 'Transferencia interna entre cuentas de tesorería.',
                'cotizacion'    => $cotizacion,
            ], $lineas);

            $this->db->prepare("UPDATE tesoreria_transferencias SET asiento_contable_id = :aid WHERE id = :id")
                ->execute([':aid' => $asientoId, ':id' => $transferenciaId]);

            $descSalida = "Transferencia a {$destino['nombre']}: {$descripcionBase}";
            $descEntrada = "Transferencia desde {$origen['nombre']}: {$descripcionBase}";
            $descSalida = strlen($descSalida) > 255 ? substr($descSalida, 0, 252) . '...' : $descSalida;
            $descEntrada = strlen($descEntrada) > 255 ? substr($descEntrada, 0, 252) . '...' : $descEntrada;

            $movOrigenId = $this->insertarMovimientoInterno([
                'cuenta_id'             => $origenId,
                'fecha'                 => $fecha,
                'tipo'                  => 'EGRESO',
                'monto'                 => $montoOrigen,
                'descripcion'           => $descSalida,
                'asiento_contable_id'   => $asientoId,
                'referencia_modulo'     => 'TESORERIA',
                'referencia_tipo'       => 'TRANSFERENCIA',
                'referencia_id'         => $transferenciaId,
                'usuario_id'            => $usuarioId,
                'cotizacion'            => $cotizacion,
                'transferencia_id'      => $transferenciaId,
                'contraparte_cuenta_id' => $destinoId,
            ], false);

            $movDestinoId = $this->insertarMovimientoInterno([
                'cuenta_id'             => $destinoId,
                'fecha'                 => $fecha,
                'tipo'                  => 'INGRESO',
                'monto'                 => $montoDestino,
                'descripcion'           => $descEntrada,
                'asiento_contable_id'   => $asientoId,
                'referencia_modulo'     => 'TESORERIA',
                'referencia_tipo'       => 'TRANSFERENCIA',
                'referencia_id'         => $transferenciaId,
                'usuario_id'            => $usuarioId,
                'cotizacion'            => $cotizacion,
                'transferencia_id'      => $transferenciaId,
                'contraparte_cuenta_id' => $origenId,
            ], false);

            if ($owner) {
                $this->db->commit();
            }
            return [
                'transferencia_id'    => $transferenciaId,
                'asiento_id'          => $asientoId,
                'movimiento_origen_id'   => $movOrigenId,
                'movimiento_destino_id'  => $movDestinoId,
            ];
        } catch (Throwable $e) {
            if ($owner && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function findTransferencia(int $id): ?array{
        $stmt = $this->db->prepare("
            SELECT t.*, o.nombre AS origen_nombre, d.nombre AS destino_nombre,
                   o.moneda_codigo AS origen_moneda, d.moneda_codigo AS destino_moneda
            FROM tesoreria_transferencias t
            INNER JOIN tesoreria_cuentas o ON o.id = t.cuenta_origen_id
            INNER JOIN tesoreria_cuentas d ON d.id = t.cuenta_destino_id
            WHERE t.id = :id
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Anula una transferencia generando una transferencia inversa y el asiento inverso.
     *
     * @return array{transferencia_id:int,asiento_id:int}
     */
    public function anularTransferencia(int $transferenciaId, int $usuarioId, string $motivo): array{
        $motivo = trim($motivo);
        if ($motivo === '') {
            throw new Exception('Indique el motivo de anulación.');
        }
        if (strlen($motivo) > 255) {
            throw new Exception('El motivo no puede superar los 255 caracteres.');
        }

        $owner = !$this->db->inTransaction();
        if ($owner) {
            $this->db->beginTransaction();
        }
        try {
            $stmt = $this->db->prepare("SELECT * FROM tesoreria_transferencias WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $transferenciaId]);
            $transf = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$transf) {
                throw new Exception('Transferencia no encontrada.');
            }
            if (!empty($transf['reverso_de_id'])) {
                throw new Exception('No se puede anular un reverso de transferencia.');
            }
            $stmtRev = $this->db->prepare("SELECT id FROM tesoreria_transferencias WHERE reverso_de_id = :id LIMIT 1");
            $stmtRev->execute([':id' => $transferenciaId]);
            if ($stmtRev->fetchColumn() !== false) {
                throw new Exception('La transferencia ya fue anulada.');
            }
            $asientoId = (int)($transf['asiento_contable_id'] ?? 0);
            if ($asientoId <= 0) {
                throw new Exception('La transferencia no tiene asiento contable asociado.');
            }

            $stmtMovs = $this->db->prepare("SELECT * FROM tesoreria_movimientos WHERE transferencia_id = :id ORDER BY id");
            $stmtMovs->execute([':id' => $transferenciaId]);
            $movs = $stmtMovs->fetchAll(PDO::FETCH_ASSOC);
            $originalEgreso = null;
            $originalIngreso = null;
            foreach ($movs as $m) {
                if ($m['tipo'] === 'EGRESO' && (int)$m['cuenta_id'] === (int)$transf['cuenta_origen_id']) {
                    $originalEgreso = $m;
                } elseif ($m['tipo'] === 'INGRESO' && (int)$m['cuenta_id'] === (int)$transf['cuenta_destino_id']) {
                    $originalIngreso = $m;
                }
            }

            $asientoReversoId = (new AsientoContable())->anular($asientoId, $usuarioId);

            $descripcion = 'Anulación transferencia #' . $transferenciaId . ': ' . $motivo;
            if (strlen($descripcion) > 255) {
                $descripcion = substr($descripcion, 0, 252) . '...';
            }

            $stmtHeader = $this->db->prepare("
                INSERT INTO tesoreria_transferencias
                    (fecha, cuenta_origen_id, cuenta_destino_id, monto_origen, moneda_origen,
                     monto_destino, moneda_destino, cotizacion, monto_ars, monto_usd,
                     descripcion, asiento_contable_id, reverso_de_id, usuario_id)
                VALUES
                    (:fecha, :cuenta_origen_id, :cuenta_destino_id, :monto_origen, :moneda_origen,
                     :monto_destino, :moneda_destino, :cotizacion, :monto_ars, :monto_usd,
                     :descripcion, :asiento_id, :reverso_de_id, :usuario_id)
            ");
            $stmtHeader->execute([
                ':fecha'             => date('Y-m-d'),
                ':cuenta_origen_id'  => (int)$transf['cuenta_destino_id'],
                ':cuenta_destino_id' => (int)$transf['cuenta_origen_id'],
                ':monto_origen'      => (float)$transf['monto_destino'],
                ':moneda_origen'     => $transf['moneda_destino'],
                ':monto_destino'     => (float)$transf['monto_origen'],
                ':moneda_destino'    => $transf['moneda_origen'],
                ':cotizacion'        => (float)$transf['cotizacion'],
                ':monto_ars'         => (float)$transf['monto_ars'],
                ':monto_usd'         => (float)$transf['monto_usd'],
                ':descripcion'       => $descripcion,
                ':asiento_id'        => $asientoReversoId,
                ':reverso_de_id'     => $transferenciaId,
                ':usuario_id'        => $usuarioId,
            ]);
            $reversaId = (int)$this->db->lastInsertId();

            $movReversaSalida = $this->insertarMovimientoInterno([
                'cuenta_id'             => (int)$transf['cuenta_destino_id'],
                'fecha'                 => date('Y-m-d'),
                'tipo'                  => 'EGRESO',
                'monto'                 => (float)$transf['monto_destino'],
                'descripcion'           => $descripcion,
                'asiento_contable_id'   => $asientoReversoId,
                'referencia_modulo'     => 'TESORERIA',
                'referencia_tipo'       => 'REVERSO_TRANSFERENCIA',
                'referencia_id'         => $transferenciaId,
                'usuario_id'            => $usuarioId,
                'cotizacion'            => (float)$transf['cotizacion'],
                'transferencia_id'      => $reversaId,
                'contraparte_cuenta_id' => (int)$transf['cuenta_origen_id'],
                'reverso_de_id'         => $originalIngreso ? (int)$originalIngreso['id'] : null,
            ], false);

            $movReversaEntrada = $this->insertarMovimientoInterno([
                'cuenta_id'             => (int)$transf['cuenta_origen_id'],
                'fecha'                 => date('Y-m-d'),
                'tipo'                  => 'INGRESO',
                'monto'                 => (float)$transf['monto_origen'],
                'descripcion'           => $descripcion,
                'asiento_contable_id'   => $asientoReversoId,
                'referencia_modulo'     => 'TESORERIA',
                'referencia_tipo'       => 'REVERSO_TRANSFERENCIA',
                'referencia_id'         => $transferenciaId,
                'usuario_id'            => $usuarioId,
                'cotizacion'            => (float)$transf['cotizacion'],
                'transferencia_id'      => $reversaId,
                'contraparte_cuenta_id' => (int)$transf['cuenta_destino_id'],
                'reverso_de_id'         => $originalEgreso ? (int)$originalEgreso['id'] : null,
            ], false);

            if ($owner) {
                $this->db->commit();
            }
            return [
                'transferencia_id' => $reversaId,
                'asiento_id'       => $asientoReversoId,
                'movimiento_salida_id' => $movReversaSalida,
                'movimiento_entrada_id' => $movReversaEntrada,
            ];
        } catch (Throwable $e) {
            if ($owner && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Buscar un movimiento de tesoreria por ID.
     */
    public function findMovimiento(int $id): ?array{
        $stmt = $this->db->prepare("
            SELECT tm.*, tm.cuenta_id AS caja_banco_id, u.nombre AS usuario_nombre,
                   cp.nombre AS contraparte_nombre
            FROM tesoreria_movimientos tm
            LEFT JOIN users u ON u.id = tm.usuario_id
            LEFT JOIN tesoreria_cuentas cp ON cp.id = tm.contraparte_cuenta_id
            WHERE tm.id = ?
        ");
        $stmt->execute([$id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function getMovimientos(int $cuentaId, array $filters = []): array{
        $sql = "
            SELECT tm.*, tm.cuenta_id AS caja_banco_id, u.nombre AS usuario_nombre,
                   cp.nombre AS contraparte_nombre, cp.tipo AS contraparte_tipo,
                   tr.id AS transferencia_reverso_id,
                   rev.id AS reverso_movimiento_id
            FROM tesoreria_movimientos tm
            LEFT JOIN users u ON u.id = tm.usuario_id
            LEFT JOIN tesoreria_cuentas cp ON cp.id = tm.contraparte_cuenta_id
            LEFT JOIN tesoreria_transferencias tr ON tr.reverso_de_id = tm.transferencia_id
            LEFT JOIN tesoreria_movimientos rev ON rev.reverso_de_id = tm.id
            WHERE tm.cuenta_id = :cuenta_id
        ";
        $params = [':cuenta_id' => $cuentaId];

        if (!empty($filters['fecha_desde'])) {
            $sql .= " AND tm.fecha >= :fecha_desde";
            $params[':fecha_desde'] = $filters['fecha_desde'];
        }
        if (!empty($filters['fecha_hasta'])) {
            $sql .= " AND tm.fecha <= :fecha_hasta";
            $params[':fecha_hasta'] = $filters['fecha_hasta'];
        }

        $sql .= " ORDER BY tm.fecha DESC, tm.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Resumen de saldos agrupado por tipo y moneda.
     */
    public function getResumenSaldos(): array{
        $stmt = $this->db->query("
            SELECT tipo, moneda_codigo, COUNT(*) AS cuentas,
                   SUM(saldo_actual) AS total, SUM(saldo_actual_ars) AS total_ars
            FROM tesoreria_cuentas
            WHERE activa = 1
            GROUP BY tipo, moneda_codigo
            ORDER BY tipo, moneda_codigo
        ");
        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $result[] = [
                'tipo'          => $row['tipo'],
                'moneda_codigo' => $row['moneda_codigo'],
                'cuentas'       => (int)$row['cuentas'],
                'total'         => (float)$row['total'],
                'total_ars'     => (float)$row['total_ars'],
            ];
        }
        return $result;
    }

    /**
     * Busca el ultimo movimiento por referencia (modulo, tipo, id).
     */
    public function getMovimientosByReferencia(string $modulo, string $tipo, int $id): ?array{
        $stmt = $this->db->prepare("
            SELECT tm.*, tm.cuenta_id AS caja_banco_id
            FROM tesoreria_movimientos tm
            WHERE tm.referencia_modulo = :modulo
              AND tm.referencia_tipo = :tipo
              AND tm.referencia_id = :id
            ORDER BY tm.id DESC LIMIT 1
        ");
        $stmt->execute([':modulo' => $modulo, ':tipo' => $tipo, ':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }
}
