<?php
require_once BASE_PATH . '/app/core/Model.php';
require_once BASE_PATH . '/app/helpers/DocumentoBimonetario.php';

class ConciliacionBancaria extends Model{

    public function getAll(int $cuentaId): array{
        $stmt = $this->db->prepare("
            SELECT cb.*, u.nombre AS usuario_nombre
            FROM conciliaciones_bancarias cb
            LEFT JOIN users u ON u.id = cb.usuario_id
            WHERE cb.caja_banco_id = :cuenta_id
            ORDER BY cb.fecha_conciliacion DESC
        ");
        $stmt->execute([':cuenta_id' => $cuentaId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array{
        $stmt = $this->db->prepare("
            SELECT cb.*, u.nombre AS usuario_nombre
            FROM conciliaciones_bancarias cb
            LEFT JOIN users u ON u.id = cb.usuario_id
            WHERE cb.id = :id
        ");
        $stmt->execute([':id' => $id]);
        $conciliacion = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$conciliacion) return null;

        $stmt2 = $this->db->prepare("
            SELECT cd.*, tm.descripcion AS mov_descripcion, tm.fecha AS mov_fecha, tm.tipo AS mov_tipo
            FROM conciliaciones_detalle cd
            LEFT JOIN tesoreria_movimientos tm ON tm.id = cd.movimiento_caja_id
            WHERE cd.conciliacion_id = :conciliacion_id
            ORDER BY cd.fecha_movimiento
        ");
        $stmt2->execute([':conciliacion_id' => $id]);
        $conciliacion['detalle'] = $stmt2->fetchAll(PDO::FETCH_ASSOC);

        return $conciliacion;
    }

    /**
     * Crear conciliación con sus movimientos.
     * $movimientos = [['movimiento_caja_id' => N, 'conciliado' => 1, 'numero_transaccion' => '...'], ...]
     */
    public function create(array $data, array $movimientos): int{
        $cuentaId = (int)($data['caja_banco_id'] ?? 0);
        $fecha = trim((string)($data['fecha_conciliacion'] ?? ''));
        if ($cuentaId <= 0) {
            throw new Exception('Cuenta de tesorería no válida.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            throw new Exception('La fecha de conciliación no es válida.');
        }

        $this->db->beginTransaction();
        try {
            $stmtCuenta = $this->db->prepare("SELECT * FROM tesoreria_cuentas WHERE id = :id FOR UPDATE");
            $stmtCuenta->execute([':id' => $cuentaId]);
            $cuenta = $stmtCuenta->fetch(PDO::FETCH_ASSOC);
            if (!$cuenta) {
                throw new Exception('Caja/Banco no encontrado.');
            }

            $moneda = strtoupper((string)($cuenta['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
            $cot = (float)(DocumentoBimonetario::cotizacion()['valor'] ?? 0);
            if ($cot <= 0) { $cot = 1; }

            $saldoSistema = $this->calcularSaldoSegunSistema($cuentaId, $fecha);
            $saldoBanco = round((float)($data['saldo_segun_banco'] ?? 0), 2);
            $diferencia = round($saldoBanco - $saldoSistema, 2);

            $bancoArs = $moneda === 'USD' ? round($saldoBanco * $cot, 2) : $saldoBanco;
            $bancoUsd = $moneda === 'USD' ? $saldoBanco : round($saldoBanco / $cot, 2);
            $sistemaArs = $moneda === 'USD' ? round($saldoSistema * $cot, 2) : $saldoSistema;
            $sistemaUsd = $moneda === 'USD' ? $saldoSistema : round($saldoSistema / $cot, 2);

            $stmt = $this->db->prepare("
                INSERT INTO conciliaciones_bancarias
                (caja_banco_id, fecha_conciliacion, saldo_segun_banco, saldo_segun_sistema, diferencia, observaciones, estado, usuario_id,
                 moneda_codigo, cotizacion, saldo_segun_banco_ars, saldo_segun_banco_usd,
                 saldo_segun_sistema_ars, saldo_segun_sistema_usd)
                VALUES (:cuenta_id, :fecha_conciliacion, :saldo_segun_banco, :saldo_segun_sistema, :diferencia, :observaciones, :estado, :usuario_id,
                 :moneda, :cot, :banco_ars, :banco_usd, :sistema_ars, :sistema_usd)
            ");
            $stmt->execute([
                ':cuenta_id'           => $cuentaId,
                ':fecha_conciliacion'  => $fecha,
                ':saldo_segun_banco'   => $saldoBanco,
                ':saldo_segun_sistema' => $saldoSistema,
                ':diferencia'          => $diferencia,
                ':observaciones'       => $data['observaciones'] ?? null,
                ':estado'              => abs($diferencia) < 0.01 ? 'CONCILIADA' : 'PENDIENTE',
                ':usuario_id'          => (int)($data['usuario_id'] ?? 0),
                ':moneda'              => $moneda,
                ':cot'                 => $cot,
                ':banco_ars'           => $bancoArs,
                ':banco_usd'           => $bancoUsd,
                ':sistema_ars'         => $sistemaArs,
                ':sistema_usd'         => $sistemaUsd,
            ]);
            $conciliacionId = (int)$this->db->lastInsertId();

            $stmt2 = $this->db->prepare("
                INSERT INTO conciliaciones_detalle
                (conciliacion_id, movimiento_caja_id, fecha_movimiento, descripcion, monto, conciliado, numero_transaccion,
                 moneda_codigo, cotizacion, monto_ars, monto_usd)
                VALUES (:conciliacion_id, :movimiento_caja_id, :fecha_movimiento, :descripcion, :monto, :conciliado, :numero_transaccion,
                 :moneda, :cot, :monto_ars, :monto_usd)
            ");
            $stmtMov = $this->db->prepare("SELECT id, cuenta_id FROM tesoreria_movimientos WHERE id = :id");

            foreach ($movimientos as $mov) {
                $movId = !empty($mov['movimiento_caja_id']) ? (int)$mov['movimiento_caja_id'] : null;
                if ($movId !== null) {
                    $stmtMov->execute([':id' => $movId]);
                    $filaMov = $stmtMov->fetch(PDO::FETCH_ASSOC);
                    if (!$filaMov || (int)$filaMov['cuenta_id'] !== $cuentaId) {
                        throw new Exception('Uno de los movimientos seleccionados no pertenece a la cuenta conciliada.');
                    }
                }

                $montoDet = round((float)($mov['monto'] ?? 0), 2);
                $montoArs = $moneda === 'USD' ? round($montoDet * $cot, 2) : $montoDet;
                $montoUsd = $moneda === 'USD' ? $montoDet : round($montoDet / $cot, 2);

                $stmt2->execute([
                    ':conciliacion_id'      => $conciliacionId,
                    ':movimiento_caja_id'   => $movId,
                    ':fecha_movimiento'     => $mov['fecha_movimiento'],
                    ':descripcion'          => $mov['descripcion'],
                    ':monto'                => $montoDet,
                    ':conciliado'           => !empty($mov['conciliado']) ? 1 : 0,
                    ':numero_transaccion'   => $mov['numero_transaccion'] ?? null,
                    ':moneda'               => $moneda,
                    ':cot'                  => $cot,
                    ':monto_ars'            => $montoArs,
                    ':monto_usd'            => $montoUsd,
                ]);
            }

            $this->db->commit();
            return $conciliacionId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Obtener movimientos no conciliados de una caja/banco.
     */
    public function getMovimientosNoConciliados(int $cuentaId): array{
        $stmt = $this->db->prepare("
            SELECT tm.*
            FROM tesoreria_movimientos tm
            WHERE tm.cuenta_id = :cuenta_id
              AND tm.id NOT IN (
                  SELECT cd.movimiento_caja_id
                  FROM conciliaciones_detalle cd
                  WHERE cd.movimiento_caja_id IS NOT NULL
                    AND cd.conciliado = 1
              )
            ORDER BY tm.fecha ASC, tm.id ASC
        ");
        $stmt->execute([':cuenta_id' => $cuentaId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener movimientos del día de una caja (para control de caja diario).
     */
    public function getMovimientosDelDia(int $cuentaId, string $fecha): array{
        $stmt = $this->db->prepare("
            SELECT tm.*
            FROM tesoreria_movimientos tm
            WHERE tm.cuenta_id = :cuenta_id
              AND tm.fecha = :fecha
            ORDER BY tm.tipo ASC, tm.id ASC
        ");
        $stmt->execute([':cuenta_id' => $cuentaId, ':fecha' => $fecha]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function saldoConMovimientosHasta(int $cuentaId, string $fecha, bool $inclusive): float{
        $stmtCuenta = $this->db->prepare("SELECT saldo_inicial FROM tesoreria_cuentas WHERE id = :id");
        $stmtCuenta->execute([':id' => $cuentaId]);
        $saldoInicial = (float)$stmtCuenta->fetchColumn();

        $operador = $inclusive ? '<=' : '<';
        $stmt = $this->db->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN tm.tipo = 'INGRESO' THEN tm.monto ELSE 0 END), 0) -
                COALESCE(SUM(CASE WHEN tm.tipo = 'EGRESO' THEN tm.monto ELSE 0 END), 0) AS saldo_movimientos
            FROM tesoreria_movimientos tm
            WHERE tm.cuenta_id = :cuenta_id
              AND tm.fecha {$operador} :fecha
        ");
        $stmt->execute([':cuenta_id' => $cuentaId, ':fecha' => $fecha]);
        $saldoMovimientos = (float)$stmt->fetchColumn();

        return round($saldoInicial + $saldoMovimientos, 2);
    }

    /**
     * Calcular saldo del sistema: saldo_inicial + todos los movimientos hasta la fecha.
     * No depende del estado de conciliación: refleja el saldo real de la cuenta.
     */
    public function calcularSaldoSegunSistema(int $cuentaId, string $fecha): float{
        return $this->saldoConMovimientosHasta($cuentaId, $fecha, true);
    }

    /**
     * Calcular resumen de movimientos del día (para control de caja).
     * Retorna [saldo_apertura, ingresos, egresos, saldo_calculado]
     */
    public function getResumenDelDia(int $cuentaId, string $fecha): array{
        $saldoApertura = $this->saldoConMovimientosHasta($cuentaId, $fecha, false);

        $stmt = $this->db->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END), 0) AS ingresos,
                COALESCE(SUM(CASE WHEN tipo = 'EGRESO' THEN monto ELSE 0 END), 0) AS egresos
            FROM tesoreria_movimientos
            WHERE cuenta_id = :cuenta_id AND fecha = :fecha
        ");
        $stmt->execute([':cuenta_id' => $cuentaId, ':fecha' => $fecha]);
        $totals = $stmt->fetch(PDO::FETCH_ASSOC);

        $ingresos = (float)$totals['ingresos'];
        $egresos = (float)$totals['egresos'];

        return [
            'saldo_apertura'  => $saldoApertura,
            'ingresos'        => $ingresos,
            'egresos'         => $egresos,
            'saldo_calculado' => round($saldoApertura + $ingresos - $egresos, 2),
        ];
    }
}
