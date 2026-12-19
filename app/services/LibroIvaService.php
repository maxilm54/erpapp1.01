<?php
require_once BASE_PATH . '/app/core/Database.php';

/**
 * Libro IVA Ventas / Compras y cierre mensual (IVA Simple / Libro IVA Digital).
 *
 * Los importes se expresan en ARS. Las notas de credito se presentan en
 * negativo (ajuste del debito/credito fiscal) y las notas de debito en
 * positivo, segun el signo del comprobante.
 *
 * Solo entran al libro los comprobantes EMITIDOS (con CAE/CAEA registrado
 * o marca de emision) y las facturas de compra REGISTRADAS.
 */
final class LibroIvaService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    public static function periodoDeFecha(string $fecha): string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            throw new InvalidArgumentException('Fecha invalida para periodo fiscal.');
        }
        return substr($fecha, 0, 7);
    }

    public static function rangoPeriodo(string $periodo): array
    {
        if (!preg_match('/^(\d{4})-(\d{2})$/', $periodo, $m)) {
            throw new InvalidArgumentException('Periodo invalido. Use formato YYYY-MM.');
        }
        $anio = (int)$m[1];
        $mes = (int)$m[2];
        if ($mes < 1 || $mes > 12) {
            throw new InvalidArgumentException('Mes invalido en el periodo.');
        }
        $inicio = sprintf('%04d-%02d-01', $anio, $mes);
        $fin = date('Y-m-t', strtotime($inicio));
        return [$inicio, $fin];
    }

    public function asegurarPeriodo(string $periodo): array
    {
        self::rangoPeriodo($periodo);
        $this->db->prepare(
            "INSERT IGNORE INTO libros_iva_periodos (periodo, estado) VALUES (?, 'ABIERTO')"
        )->execute([$periodo]);
        $stmt = $this->db->prepare("SELECT * FROM libros_iva_periodos WHERE periodo = ?");
        $stmt->execute([$periodo]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['periodo' => $periodo, 'estado' => 'ABIERTO'];
    }

    public function estadoPeriodo(string $periodo): string
    {
        $stmt = $this->db->prepare("SELECT estado FROM libros_iva_periodos WHERE periodo = ?");
        $stmt->execute([$periodo]);
        $estado = $stmt->fetchColumn();
        return $estado ? (string)$estado : 'ABIERTO';
    }

    public function verificarPeriodoAbierto(string $fecha): void
    {
        $periodo = self::periodoDeFecha($fecha);
        if ($this->estadoPeriodo($periodo) === 'CERRADO') {
            throw new RuntimeException(
                "El periodo fiscal {$periodo} esta CERRADO. Reabralo con autorizacion antes de registrar o modificar comprobantes."
            );
        }
    }

    /**
     * Ventas del periodo (en ARS). Incluye NC en negativo.
     */
    public function ventas(string $desde, string $hasta): array
    {
        $stmt = $this->db->prepare("
            SELECT cf.id, cf.fecha, cf.letra, cf.codigo_afip, cf.clase,
                   cf.punto_venta, cf.numero, cf.cae, cf.cae_vencimiento,
                   cf.doc_tipo_receptor, cf.doc_numero_receptor,
                   cf.condicion_iva_receptor_id,
                   COALESCE(cf.razon_social_receptor, cl.razon_social, cf.doc_numero_receptor, '') AS razon_social,
                   COALESCE(cf.domicilio_receptor, cl.direccion, '') AS domicilio,
                   cf.moneda_codigo, cf.cotizacion,
                   cf.neto_gravado, cf.neto_no_gravado, cf.exento,
                   cf.iva_21, cf.iva_105, cf.iva_27, cf.iva_5, cf.iva_25,
                   cf.percepciones, cf.total, cf.total_ars, cf.total_usd,
                   cf.comprobante_asociado_id, cf.estado,
                   COALESCE(tc.nombre, CONCAT(cf.clase, ' ', cf.letra)) AS tipo_nombre,
                   COALESCE(tc.clase, cf.clase) AS clase_tipo
            FROM comprobantes_fiscales cf
            LEFT JOIN tipos_comprobante tc ON tc.id = cf.tipo_comprobante_id
            LEFT JOIN clientes cl ON cl.id = cf.cliente_id
            WHERE cf.estado = 'EMITIDO'
              AND cf.fecha BETWEEN ? AND ?
            ORDER BY cf.fecha ASC, cf.punto_venta ASC, cf.numero ASC, cf.id ASC
        ");
        $stmt->execute([$desde, $hasta]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $detalle = $this->basesVentas($desde, $hasta);
        $out = [];
        foreach ($rows as $row) {
            $clase = strtoupper((string)($row['clase_tipo'] ?? $row['clase'] ?? 'FACTURA'));
            $signo = $clase === 'NOTA_CREDITO' ? -1 : 1;
            $id = (int)$row['id'];
            $row['signo'] = $signo;
            $row['bases'] = $detalle[$id]['bases'] ?? [];
            $row['iva_por_alicuota'] = $detalle[$id]['iva_por_alicuota'] ?? [];
            $row['iva_total'] = (float)$row['iva_21'] + (float)$row['iva_105'] + (float)$row['iva_27']
                + (float)$row['iva_5'] + (float)$row['iva_25'];

            $row['neto_gravado_orig'] = (float)$row['neto_gravado'];
            $row['neto_no_gravado_orig'] = (float)$row['neto_no_gravado'];
            $row['exento_orig'] = (float)$row['exento'];
            $row['iva_total_orig'] = $row['iva_total'];
            $row['percepciones_orig'] = (float)$row['percepciones'];
            $row['total_ars_orig'] = (float)$row['total_ars'];

            foreach (['neto_gravado', 'neto_no_gravado', 'exento', 'iva_21', 'iva_105', 'iva_27', 'iva_5', 'iva_25', 'percepciones', 'total_ars'] as $campo) {
                $row[$campo] = $signo * (float)$row[$campo];
            }
            $row['total_ars'] = $signo * $row['total_ars_orig'];
            $row['iva_total'] = $signo * $row['iva_total'];
            $row['neto_gravado'] = $signo * $row['neto_gravado_orig'];
            $row['neto_no_gravado'] = $signo * $row['neto_no_gravado_orig'];
            $row['exento'] = $signo * $row['exento_orig'];
            $row['percepciones'] = $signo * $row['percepciones_orig'];
            $out[] = $row;
        }
        return $out;
    }

    /**
     * Ventas del periodo en un formato "registro" cronologico (con totales por fila).
     */
    public function ventasRegistro(string $desde, string $hasta): array
    {
        return $this->ventas($desde, $hasta);
    }

    private function basesVentas(string $desde, string $hasta): array
    {
        $stmt = $this->db->prepare("
            SELECT cf.id AS comprobante_id, d.alicuota_iva, d.tratamiento_iva,
                   SUM(d.neto_ars) AS base, SUM(d.iva_ars) AS iva
            FROM comprobantes_fiscales cf
            JOIN comprobantes_fiscales_detalle d ON d.comprobante_fiscal_id = cf.id
            WHERE cf.estado = 'EMITIDO' AND cf.fecha BETWEEN ? AND ?
            GROUP BY cf.id, d.alicuota_iva, d.tratamiento_iva
        ");
        $stmt->execute([$desde, $hasta]);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $id = (int)$r['comprobante_id'];
            $trat = strtoupper((string)($r['tratamiento_iva'] ?? 'GRAVADO'));
            $ali = (float)$r['alicuota_iva'];
            $clave = number_format($ali, 2, '.', '');
            if ($trat === 'GRAVADO') {
                $out[$id]['bases'][$clave] = ($out[$id]['bases'][$clave] ?? 0) + (float)$r['base'];
                $out[$id]['iva_por_alicuota'][$clave] = ($out[$id]['iva_por_alicuota'][$clave] ?? 0) + (float)$r['iva'];
            } elseif ($trat === 'EXENTO') {
                $out[$id]['bases']['exento'] = ($out[$id]['bases']['exento'] ?? 0) + (float)$r['base'];
            } else {
                $out[$id]['bases']['no_gravado'] = ($out[$id]['bases']['no_gravado'] ?? 0) + (float)$r['base'];
            }
        }
        return $out;
    }

    /**
     * Compras del periodo (en ARS). Las NC de proveedor se presentan en negativo.
     */
    public function compras(string $desde, string $hasta): array
    {
        $stmt = $this->db->prepare("
            SELECT fc.id, fc.fecha_factura, fc.fecha_registracion,
                   fc.tipo_fiscal, fc.letra, fc.codigo_afip, fc.clase_comprobante,
                   fc.punto_venta, fc.numero, fc.numero_comprobante, fc.cae, fc.cae_vencimiento,
                   fc.condicion_iva_emisor_id, fc.doc_tipo_receptor, fc.doc_numero_receptor,
                   fc.proveedor_id,
                   COALESCE(p.razon_social, '') AS razon_social,
                   COALESCE(p.cuit, fc.numero_documento_emisor, '') AS proveedor_cuit,
                   COALESCE(fc.condicion_iva_emisor_id, p.condicion_iva_id) AS condicion_iva_emisor,
                   fc.moneda_codigo, fc.cotizacion,
                   fc.monto_base_ars, fc.neto_no_gravado_ars, fc.exento_ars,
                   fc.monto_iva_ars, fc.percepcion_iva_ars, fc.percepcion_iibb_ars,
                   fc.monto_total_ars, fc.estado, fc.observaciones,
                   COALESCE(tc.nombre, CONCAT('Factura ', COALESCE(fc.letra, ''))) AS tipo_nombre
            FROM facturas_compra fc
            LEFT JOIN proveedores p ON p.id = fc.proveedor_id
            LEFT JOIN tipos_comprobante tc ON tc.id = fc.tipo_comprobante_id
            WHERE fc.estado = 'REGISTRADA'
              AND fc.fecha_factura BETWEEN ? AND ?
            ORDER BY fc.fecha_factura ASC, fc.id ASC
        ");
        $stmt->execute([$desde, $hasta]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $detalle = $this->basesCompras($desde, $hasta);
        $out = [];
        foreach ($rows as $row) {
            $clase = strtoupper((string)($row['clase_comprobante'] ?? 'FACTURA'));
            $signo = $clase === 'NOTA_CREDITO' ? -1 : 1;
            $id = (int)$row['id'];
            $netoTotal = (float)$row['monto_base_ars'];
            $noGravado = (float)$row['neto_no_gravado_ars'];
            $exento = (float)$row['exento_ars'];
            $netoGravado = max(0, $netoTotal - $noGravado - $exento);
            $ivaTotal = (float)$row['monto_iva_ars'];
            $percepciones = (float)$row['percepcion_iva_ars'] + (float)$row['percepcion_iibb_ars'];

            $row['signo'] = $signo;
            $row['bases'] = $detalle[$id]['bases'] ?? [];
            $row['iva_por_alicuota'] = $detalle[$id]['iva_por_alicuota'] ?? [];
            $row['neto_gravado_orig'] = $netoGravado;
            $row['neto_no_gravado_orig'] = $noGravado;
            $row['exento_orig'] = $exento;
            $row['iva_total_orig'] = $ivaTotal;
            $row['percepciones_orig'] = $percepciones;
            $row['total_ars_orig'] = (float)$row['monto_total_ars'];

            $row['neto_gravado'] = $signo * $netoGravado;
            $row['neto_no_gravado'] = $signo * $noGravado;
            $row['exento'] = $signo * $exento;
            $row['iva_total'] = $signo * $ivaTotal;
            $row['percepciones'] = $signo * $percepciones;
            $row['total_ars'] = $signo * (float)$row['monto_total_ars'];
            $row['fecha'] = $row['fecha_factura'];
            $out[] = $row;
        }
        return $out;
    }

    private function basesCompras(string $desde, string $hasta): array
    {
        $stmt = $this->db->prepare("
            SELECT fc.id AS factura_id, d.alicuota_iva, d.tratamiento_iva,
                   SUM(d.neto_ars) AS base, SUM(d.iva_ars) AS iva
            FROM facturas_compra fc
            JOIN facturas_compra_detalle d ON d.factura_compra_id = fc.id
            WHERE fc.estado = 'REGISTRADA' AND fc.fecha_factura BETWEEN ? AND ?
            GROUP BY fc.id, d.alicuota_iva, d.tratamiento_iva
        ");
        $stmt->execute([$desde, $hasta]);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $id = (int)$r['factura_id'];
            $trat = strtoupper((string)($r['tratamiento_iva'] ?? 'GRAVADO'));
            $ali = (float)$r['alicuota_iva'];
            $clave = number_format($ali, 2, '.', '');
            if ($trat === 'GRAVADO') {
                $out[$id]['bases'][$clave] = ($out[$id]['bases'][$clave] ?? 0) + (float)$r['base'];
                $out[$id]['iva_por_alicuota'][$clave] = ($out[$id]['iva_por_alicuota'][$clave] ?? 0) + (float)$r['iva'];
            } elseif ($trat === 'EXENTO') {
                $out[$id]['bases']['exento'] = ($out[$id]['bases']['exento'] ?? 0) + (float)$r['base'];
            } else {
                $out[$id]['bases']['no_gravado'] = ($out[$id]['bases']['no_gravado'] ?? 0) + (float)$r['base'];
            }
        }
        return $out;
    }

    /**
     * Totales de ventas y compras para un rango de fechas.
     */
    public function resumen(string $desde, string $hasta): array
    {
        $ventas = $this->ventas($desde, $hasta);
        $compras = $this->compras($desde, $hasta);

        $res = [
            'ventas' => [
                'comprobantes' => count($ventas),
                'neto_gravado' => 0.0,
                'neto_no_gravado' => 0.0,
                'exento' => 0.0,
                'iva_total' => 0.0,
                'percepciones' => 0.0,
                'total_ars' => 0.0,
                'bases_por_alicuota' => [],
                'iva_por_alicuota' => [],
            ],
            'compras' => [
                'comprobantes' => count($compras),
                'neto_gravado' => 0.0,
                'neto_no_gravado' => 0.0,
                'exento' => 0.0,
                'iva_total' => 0.0,
                'percepciones' => 0.0,
                'total_ars' => 0.0,
                'bases_por_alicuota' => [],
                'iva_por_alicuota' => [],
            ],
        ];

        foreach ($ventas as $v) {
            $res['ventas']['neto_gravado'] += (float)$v['neto_gravado'];
            $res['ventas']['neto_no_gravado'] += (float)$v['neto_no_gravado'];
            $res['ventas']['exento'] += (float)$v['exento'];
            $res['ventas']['iva_total'] += (float)$v['iva_total'];
            $res['ventas']['percepciones'] += (float)$v['percepciones'];
            $res['ventas']['total_ars'] += (float)$v['total_ars'];
            foreach ($v['bases'] as $ali => $base) {
                if ($ali === 'exento' || $ali === 'no_gravado') continue;
                $res['ventas']['bases_por_alicuota'][$ali] = ($res['ventas']['bases_por_alicuota'][$ali] ?? 0) + (float)$v['signo'] * (float)$base;
            }
            foreach ($v['iva_por_alicuota'] as $ali => $iva) {
                $res['ventas']['iva_por_alicuota'][$ali] = ($res['ventas']['iva_por_alicuota'][$ali] ?? 0) + (float)$v['signo'] * (float)$iva;
            }
        }
        foreach ($compras as $c) {
            $res['compras']['neto_gravado'] += (float)$c['neto_gravado'];
            $res['compras']['neto_no_gravado'] += (float)$c['neto_no_gravado'];
            $res['compras']['exento'] += (float)$c['exento'];
            $res['compras']['iva_total'] += (float)$c['iva_total'];
            $res['compras']['percepciones'] += (float)$c['percepciones'];
            $res['compras']['total_ars'] += (float)$c['total_ars'];
            foreach ($c['bases'] as $ali => $base) {
                if ($ali === 'exento' || $ali === 'no_gravado') continue;
                $res['compras']['bases_por_alicuota'][$ali] = ($res['compras']['bases_por_alicuota'][$ali] ?? 0) + (float)$c['signo'] * (float)$base;
            }
            foreach ($c['iva_por_alicuota'] as $ali => $iva) {
                $res['compras']['iva_por_alicuota'][$ali] = ($res['compras']['iva_por_alicuota'][$ali] ?? 0) + (float)$c['signo'] * (float)$iva;
            }
        }

        $res['saldo_iva'] = round($res['ventas']['iva_total'] - $res['compras']['iva_total'], 2);
        return $res;
    }

    public function resumenPeriodo(string $periodo): array
    {
        [$desde, $hasta] = self::rangoPeriodo($periodo);
        return $this->resumen($desde, $hasta);
    }

    /**
     * Cierra el periodo: genera un snapshot inmutable (versionado) y bloquea
     * nuevas operaciones en el mes. Devuelve el cierre creado.
     */
    public function cerrarPeriodo(string $periodo, int $usuarioId, string $observaciones = ''): array
    {
        [$desde, $hasta] = self::rangoPeriodo($periodo);
        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) { $this->db->beginTransaction(); }
        try {
            $this->asegurarPeriodo($periodo);
            $stmt = $this->db->prepare("SELECT * FROM libros_iva_periodos WHERE periodo = ? FOR UPDATE");
            $stmt->execute([$periodo]);
            $estado = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($estado && $estado['estado'] === 'CERRADO') {
                throw new RuntimeException("El periodo {$periodo} ya esta cerrado.");
            }

            $ventas = $this->ventas($desde, $hasta);
            $compras = $this->compras($desde, $hasta);
            $resumen = $this->resumen($desde, $hasta);

            $version = (int)($estado['version_cierre'] ?? 0) + 1;
            $fechaCierre = date('Y-m-d H:i:s');
            $payload = [
                'periodo' => $periodo,
                'version' => $version,
                'fecha_cierre' => $fechaCierre,
                'desde' => $desde,
                'hasta' => $hasta,
                'sin_movimiento' => (count($ventas) === 0 && count($compras) === 0),
                'resumen' => $resumen,
                'ventas' => $ventas,
                'compras' => $compras,
            ];
            $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $hash = hash('sha256', (string)$json);

            $this->db->prepare("
                INSERT INTO libros_iva_cierres
                    (periodo, version, fecha_cierre, usuario_id, observaciones, ventas_json, compras_json, totales_json, hash)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                $periodo, $version, $fechaCierre, $usuarioId,
                $observaciones !== '' ? $observaciones : null,
                json_encode($ventas, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                json_encode($compras, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                json_encode($resumen, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                $hash,
            ]);

            $this->db->prepare("
                UPDATE libros_iva_periodos
                SET estado = 'CERRADO', version_cierre = ?, fecha_cierre = ?, usuario_cierre_id = ?,
                    fecha_reapertura = NULL, usuario_reapertura_id = NULL, motivo_reapertura = NULL
                WHERE periodo = ?
            ")->execute([$version, $fechaCierre, $usuarioId, $periodo]);

            if (!$inTransaction) { $this->db->commit(); }
            return [
                'periodo' => $periodo,
                'version' => $version,
                'fecha_cierre' => $fechaCierre,
                'hash' => $hash,
                'resumen' => $resumen,
            ];
        } catch (Throwable $e) {
            if (!$inTransaction && $this->db->inTransaction()) { $this->db->rollBack(); }
            throw $e;
        }
    }

    public function reabrirPeriodo(string $periodo, int $usuarioId, string $motivo): void
    {
        self::rangoPeriodo($periodo);
        if (trim($motivo) === '') {
            throw new InvalidArgumentException('Para reabrir un periodo debe indicar el motivo.');
        }
        $this->asegurarPeriodo($periodo);
        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) { $this->db->beginTransaction(); }
        try {
            $stmt = $this->db->prepare("SELECT estado FROM libros_iva_periodos WHERE periodo = ? FOR UPDATE");
            $stmt->execute([$periodo]);
            $estado = $stmt->fetchColumn();
            if ($estado !== 'CERRADO') {
                throw new RuntimeException("El periodo {$periodo} ya esta abierto.");
            }
            $this->db->prepare("
                UPDATE libros_iva_periodos
                SET estado = 'ABIERTO', fecha_reapertura = NOW(), usuario_reapertura_id = ?, motivo_reapertura = ?
                WHERE periodo = ?
            ")->execute([$usuarioId, trim($motivo), $periodo]);
            if (!$inTransaction) { $this->db->commit(); }
        } catch (Throwable $e) {
            if (!$inTransaction && $this->db->inTransaction()) { $this->db->rollBack(); }
            throw $e;
        }
    }

    public function cierresPeriodo(string $periodo): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, periodo, version, fecha_cierre, usuario_id, observaciones, totales_json, hash, created_at
             FROM libros_iva_cierres WHERE periodo = ? ORDER BY version DESC"
        );
        $stmt->execute([$periodo]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function periodos(?string $desde = null, ?string $hasta = null): array
    {
        $sql = "SELECT * FROM libros_iva_periodos";
        $params = [];
        if ($desde) { $sql .= " WHERE periodo >= ?"; $params[] = substr($desde, 0, 7); }
        if ($hasta) { $sql .= ($desde ? " AND" : " WHERE") . " periodo <= ?"; $params[] = substr($hasta, 0, 7); }
        $sql .= " ORDER BY periodo DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function ultimoCierre(string $periodo): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM libros_iva_cierres WHERE periodo = ? ORDER BY version DESC LIMIT 1"
        );
        $stmt->execute([$periodo]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}
