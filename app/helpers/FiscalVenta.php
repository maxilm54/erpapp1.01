<?php
require_once BASE_PATH . '/app/helpers/Dinero.php';
require_once BASE_PATH . '/app/helpers/Fiscal.php';
require_once BASE_PATH . '/app/helpers/Totalizador.php';

/**
 * Motor fiscal de ventas (Presupuesto, Nota de Pedido, Remito de Salida).
 *
 * - Deriva el tratamiento del IVA de la condicion frente al IVA del emisor
 *   (tenants.condicion_iva_id en la BD master).
 * - Normaliza el tratamiento por linea (GRAVADO / EXENTO / NO_GRAVADO / EXPORTACION).
 * - Calcula impuestos opcionales del catalogo impuestos (no IVA, activos y aplica_venta=1)
 *   con modos AGREGAR (suma al total) e INCLUIDO (informativo, ya incluido en el precio).
 * - Mantiene un fallback legacy cuando no hay tenant/condicion cargada (p. ej. tests).
 * - Persiste el snapshot en comprobante_tributos para que cambios posteriores del
 *   catalogo o de la configuracion no alteren documentos historicos.
 */
final class FiscalVenta
{
    public const TRATAMIENTOS = ['GRAVADO', 'EXENTO', 'NO_GRAVADO', 'EXPORTACION'];
    public const TIPOS = ['IVA', 'PERCEPCION_IVA', 'PERCEPCION_IIBB', 'IIBB', 'IMPUESTO_INTERNO', 'MUNICIPAL', 'OTRO'];
    public const MODOS = ['AGREGAR', 'INCLUIDO'];
    public const AMBITOS = ['NACIONAL', 'PROVINCIAL', 'MUNICIPAL', 'OTRO'];
    public const SOBRES = ['NETO', 'TOTAL', 'GRAVADO'];

    public static function contextoEmisor(): array
    {
        $tenantId = null;
        $condicionId = null;
        $condicionNombre = null;
        try {
            if (class_exists('Auth') && method_exists('Auth', 'getTenantId')) {
                $tenantId = Auth::getTenantId();
            }
            if ($tenantId) {
                $master = Database::getMaster();
                $stmt = $master->prepare("SELECT condicion_iva_id FROM tenants WHERE id = ?");
                $stmt->execute([(int)$tenantId]);
                $raw = $stmt->fetchColumn();
                if ($raw !== false && $raw !== null && (int)$raw > 0) {
                    $condicionId = (int)$raw;
                }
                if ($condicionId) {
                    try {
                        $db = Database::getInstance();
                        $stmtC = $db->prepare("SELECT nombre FROM condiciones_iva WHERE id = ?");
                        $stmtC->execute([$condicionId]);
                        $nombre = $stmtC->fetchColumn();
                        if ($nombre !== false && $nombre !== null) {
                            $condicionNombre = (string)$nombre;
                        }
                    } catch (Throwable $e) {
                        // La tabla condiciones_iva puede no existir en una base minima.
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('[FiscalVenta] No se pudo resolver condicion del emisor: ' . $e->getMessage());
        }

        $legacy = ($condicionId === null || $condicionId <= 0);
        $discrimina = $legacy ? true : Fiscal::esResponsableInscripto($condicionId);

        return [
            'tenant_id' => $tenantId ? (int)$tenantId : null,
            'condicion_iva_id' => $condicionId,
            'condicion_iva_nombre' => $condicionNombre,
            'legacy' => $legacy,
            'discrimina_iva' => $discrimina,
        ];
    }

    public static function normalizarTratamiento($tratamiento, $alicuota = null): string
    {
        $t = strtoupper(trim((string)$tratamiento));
        if ($t === '') {
            $t = ((float)$alicuota > 0) ? 'GRAVADO' : 'NO_GRAVADO';
        }
        return in_array($t, self::TRATAMIENTOS, true) ? $t : 'GRAVADO';
    }

    /**
     * Devuelve alicuota y tratamiento efectivos para una linea.
     */
    public static function efectivoLinea($alicuotaIva, $tratamiento = null, ?array $contexto = null): array
    {
        $ctx = $contexto ?? self::contextoEmisor();
        $aliRaw = ($alicuotaIva === null || trim((string)$alicuotaIva) === '') ? '0' : (string)$alicuotaIva;
        $ali = Dinero::normalizar($aliRaw);
        if (bccomp($ali, '0', 6) < 0) {
            $ali = '0';
        }
        if (bccomp($ali, '100', 6) > 0) {
            $ali = '100';
        }
        $trat = self::normalizarTratamiento($tratamiento, $ali);

        if (empty($ctx['discrimina_iva'])) {
            return ['alicuota_iva' => '0', 'tratamiento_iva' => 'NO_GRAVADO'];
        }
        if ($trat !== 'GRAVADO') {
            return ['alicuota_iva' => '0', 'tratamiento_iva' => $trat];
        }
        return ['alicuota_iva' => Dinero::redondear($ali, 2), 'tratamiento_iva' => 'GRAVADO'];
    }

    public static function aplicarLineas(array $items, ?array $contexto = null): array
    {
        $ctx = $contexto ?? self::contextoEmisor();
        $salida = [];
        foreach ($items as $item) {
            $ef = self::efectivoLinea($item['alicuota_iva'] ?? '0', $item['tratamiento_iva'] ?? null, $ctx);
            $salida[] = array_merge($item, $ef);
        }
        return $salida;
    }

    public static function impuestosDisponibles(bool $soloVenta = true): array
    {
        try {
            $sql = "SELECT * FROM impuestos WHERE activo = 1 AND tipo <> 'IVA'";
            if ($soloVenta) {
                $sql .= " AND aplica_venta = 1";
            }
            $sql .= " ORDER BY orden ASC, nombre ASC";
            return Database::getInstance()->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('[FiscalVenta] impuestosDisponibles: ' . $e->getMessage());
            return [];
        }
    }

    public static function normalizarIds($ids): array
    {
        if (!is_array($ids)) {
            $ids = preg_split('/[^0-9]+/', (string)$ids, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }
        $out = [];
        foreach ($ids as $id) {
            $id = (int)$id;
            if ($id > 0) {
                $out[$id] = $id;
            }
        }
        return array_values($out);
    }

    public static function definicionesPorIds($ids): array
    {
        $ids = self::normalizarIds($ids);
        if (empty($ids)) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::getInstance()->prepare(
            "SELECT * FROM impuestos
             WHERE id IN ($ph) AND activo = 1 AND tipo <> 'IVA' AND aplica_venta = 1
             ORDER BY orden ASC, nombre ASC"
        );
        $stmt->execute($ids);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $out = [];
        foreach ($rows as $r) {
            $pct = Dinero::redondear(Dinero::normalizar((string)($r['porcentaje'] ?? '0')), 3);
            $sobre = strtoupper(trim((string)($r['sobre'] ?? 'NETO')));
            if (!in_array($sobre, self::SOBRES, true)) $sobre = 'NETO';
            $modo = strtoupper(trim((string)($r['modo'] ?? 'AGREGAR')));
            if (!in_array($modo, self::MODOS, true)) $modo = 'AGREGAR';
            $ambito = strtoupper(trim((string)($r['ambito'] ?? 'NACIONAL')));
            if (!in_array($ambito, self::AMBITOS, true)) $ambito = 'NACIONAL';
            $out[] = [
                'impuesto_id' => (int)$r['id'],
                'nombre' => (string)$r['nombre'],
                'descripcion' => (string)$r['nombre'],
                'codigo' => (string)($r['codigo'] ?? ''),
                'tipo' => self::tipoValido($r['tipo'] ?? 'OTRO'),
                'tributo_afip_id' => isset($r['codigo_afip']) && $r['codigo_afip'] !== null && $r['codigo_afip'] !== '' ? (int)$r['codigo_afip'] : null,
                'jurisdiccion_id' => !empty($r['jurisdiccion_id']) ? (int)$r['jurisdiccion_id'] : null,
                'regimen_id' => null,
                'porcentaje' => $pct,
                'alicuota' => $pct,
                'sobre' => $sobre,
                'base_minima' => Dinero::redondear(Dinero::normalizar((string)($r['base_minima'] ?? '0')), 2),
                'modo' => $modo,
                'ambito' => $ambito,
                'orden' => (int)($r['orden'] ?? 0),
            ];
        }
        return $out;
    }

    public static function definicionesDesdeTributos(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            $pct = Dinero::redondear(Dinero::normalizar((string)($r['alicuota'] ?? '0')), 3);
            $sobre = strtoupper(trim((string)($r['sobre'] ?? 'NETO')));
            if (!in_array($sobre, self::SOBRES, true)) $sobre = 'NETO';
            $modo = strtoupper(trim((string)($r['modo'] ?? 'AGREGAR')));
            if (!in_array($modo, self::MODOS, true)) $modo = 'AGREGAR';
            $ambito = strtoupper(trim((string)($r['ambito'] ?? 'NACIONAL')));
            if (!in_array($ambito, self::AMBITOS, true)) $ambito = 'NACIONAL';
            $out[] = [
                'impuesto_id' => !empty($r['impuesto_id']) ? (int)$r['impuesto_id'] : null,
                'nombre' => (string)($r['descripcion'] ?? ('Impuesto #' . (int)($r['impuesto_id'] ?? 0))),
                'descripcion' => (string)($r['descripcion'] ?? ''),
                'tipo' => self::tipoValido($r['tipo'] ?? 'OTRO'),
                'tributo_afip_id' => !empty($r['tributo_afip_id']) ? (int)$r['tributo_afip_id'] : null,
                'jurisdiccion_id' => !empty($r['jurisdiccion_id']) ? (int)$r['jurisdiccion_id'] : null,
                'regimen_id' => !empty($r['regimen_id']) ? (int)$r['regimen_id'] : null,
                'porcentaje' => $pct,
                'alicuota' => $pct,
                'sobre' => $sobre,
                'base_minima' => Dinero::redondear(Dinero::normalizar((string)($r['base_minima'] ?? '0')), 2),
                'modo' => $modo,
                'ambito' => $ambito,
            ];
        }
        return $out;
    }

    public static function idsDefaultVenta(): array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT valor FROM configuraciones WHERE clave = ?");
            $stmt->execute(['impuestos_venta_default']);
            $val = $stmt->fetchColumn();
            if ($val !== false && $val !== null) {
                $parsed = json_decode((string)$val, true);
                if (is_array($parsed)) {
                    return self::normalizarIds($parsed);
                }
                return self::normalizarIds($val);
            }
        } catch (Throwable $e) {
            error_log('[FiscalVenta] idsDefaultVenta: ' . $e->getMessage());
        }
        $ids = [];
        foreach (self::impuestosDisponibles() as $row) {
            $ids[] = (int)$row['id'];
        }
        return $ids;
    }

    public static function resolverDefiniciones(
        array $data = [],
        ?string $documentoModulo = null,
        ?int $documentoId = null,
        ?string $origenModulo = null,
        ?int $origenId = null
    ): array {
        if ($origenModulo && $origenId && $origenId > 0) {
            return self::definicionesDesdeTributos(self::tributosDeDocumento($origenModulo, $origenId));
        }
        if (!empty($data['impuestos_venta_present'])) {
            return self::definicionesPorIds($data['impuestos_venta'] ?? []);
        }
        if ($documentoModulo && $documentoId && $documentoId > 0) {
            return self::definicionesDesdeTributos(self::tributosDeDocumento($documentoModulo, $documentoId));
        }
        return self::definicionesPorIds(self::idsDefaultVenta());
    }

    public static function idsSeleccionados(string $modulo, int $id): array
    {
        $ids = [];
        foreach (self::tributosDeDocumento($modulo, $id) as $row) {
            if (!empty($row['impuesto_id'])) {
                $ids[] = (int)$row['impuesto_id'];
            }
        }
        return array_values(array_unique($ids));
    }

    public static function tributosDeDocumento(string $modulo, int $id): array
    {
        try {
            $stmt = Database::getInstance()->prepare(
                "SELECT * FROM comprobante_tributos
                 WHERE comprobante_modulo = ? AND comprobante_id = ?
                 ORDER BY id ASC"
            );
            $stmt->execute([$modulo, $id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function calcular(
        array $items,
        string $cotizacionReferencia,
        bool $precioIncluyeIva,
        array $definiciones,
        ?array $contexto = null,
        array $tributosExtra = []
    ): array {
        $ctx = $contexto ?? self::contextoEmisor();
        $lineasNorm = self::aplicarLineas($items, $ctx);
        $base = Totalizador::calcular($lineasNorm, $cotizacionReferencia, $precioIncluyeIva, $tributosExtra);
        $cotRef = (string)$base['cotizacion_referencia'];

        $percepArs = (string)$base['total_percepciones_ars'];
        $percepUsd = (string)$base['total_percepciones_usd'];
        $retArs = (string)$base['total_retenciones_ars'];
        $retUsd = (string)$base['total_retenciones_usd'];
        $tributos = $base['tributos'] ?? [];

        foreach ($definiciones as $def) {
            $tipo = self::tipoValido($def['tipo'] ?? 'OTRO');
            $sobre = strtoupper(trim((string)($def['sobre'] ?? 'NETO')));
            if (!in_array($sobre, self::SOBRES, true)) $sobre = 'NETO';
            $modo = strtoupper(trim((string)($def['modo'] ?? 'AGREGAR')));
            if (!in_array($modo, self::MODOS, true)) $modo = 'AGREGAR';
            $ambito = strtoupper(trim((string)($def['ambito'] ?? 'NACIONAL')));
            if (!in_array($ambito, self::AMBITOS, true)) $ambito = 'NACIONAL';

            if ($sobre === 'GRAVADO') {
                $baseArs = (string)($base['total_gravado_ars'] ?? '0');
                $baseUsd = (string)($base['total_gravado_usd'] ?? '0');
            } elseif ($sobre === 'TOTAL') {
                $baseArs = (string)$base['total_ars'];
                $baseUsd = (string)$base['total_usd'];
            } else {
                $baseArs = (string)$base['total_neto_ars'];
                $baseUsd = (string)$base['total_neto_usd'];
            }

            $pct = Dinero::normalizar((string)($def['porcentaje'] ?? $def['alicuota'] ?? '0'));
            $baseMin = Dinero::normalizar((string)($def['base_minima'] ?? '0'));
            $aplica = true;
            if (bccomp($baseMin, '0', 2) > 0 && bccomp($baseArs, $baseMin, 2) < 0) {
                $aplica = false;
            }
            $amtArs = ($aplica && bccomp($pct, '0', 6) > 0)
                ? Dinero::redondear(bcdiv(bcmul($baseArs, $pct, 6), '100', 6), 2)
                : '0.00';
            $amtUsd = ($aplica && bccomp($pct, '0', 6) > 0)
                ? Dinero::redondear(bcdiv(bcmul($baseUsd, $pct, 6), '100', 6), 2)
                : '0.00';

            $descripcion = mb_substr(trim((string)($def['descripcion'] ?? $def['nombre'] ?? '')), 0, 150);
            $row = [
                'tipo' => $tipo,
                'impuesto_id' => !empty($def['impuesto_id']) ? (int)$def['impuesto_id'] : null,
                'tributo_afip_id' => !empty($def['tributo_afip_id']) ? (int)$def['tributo_afip_id'] : null,
                'jurisdiccion_id' => !empty($def['jurisdiccion_id']) ? (int)$def['jurisdiccion_id'] : null,
                'regimen_id' => !empty($def['regimen_id']) ? (int)$def['regimen_id'] : null,
                'descripcion' => $descripcion,
                'base_imponible' => $baseArs,
                'base_ars' => $baseArs,
                'base_usd' => $baseUsd,
                'alicuota' => $pct,
                'modo' => $modo,
                'ambito' => $ambito,
                'sobre' => $sobre,
                'base_minima' => $baseMin,
                'moneda_codigo' => 'ARS',
                'cotizacion' => $cotRef,
                'importe' => $amtArs,
                'importe_ars' => $amtArs,
                'importe_usd' => $amtUsd,
            ];
            $tributos[] = $row;

            if ($modo === 'AGREGAR') {
                $percepArs = bcadd($percepArs, $amtArs, 2);
                $percepUsd = bcadd($percepUsd, $amtUsd, 2);
            }
        }

        $totalArs = bcadd(bcadd((string)$base['total_neto_ars'], (string)$base['total_iva_ars'], 2), $percepArs, 2);
        $totalArs = bcsub($totalArs, $retArs, 2);
        $totalUsd = bcadd(bcadd((string)$base['total_neto_usd'], (string)$base['total_iva_usd'], 2), $percepUsd, 2);
        $totalUsd = bcsub($totalUsd, $retUsd, 2);

        $base['tributos'] = $tributos;
        $base['total_percepciones_ars'] = $percepArs;
        $base['total_percepciones_usd'] = $percepUsd;
        $base['total_retenciones_ars'] = $retArs;
        $base['total_retenciones_usd'] = $retUsd;
        $base['total_ars'] = $totalArs;
        $base['total_usd'] = $totalUsd;

        return [
            'lineas' => $base['lineas'],
            'totales' => $base,
            'tributos' => $tributos,
            'contexto' => $ctx,
            'definiciones' => $definiciones,
        ];
    }

    public static function persistirTributos(string $modulo, int $documentoId, array $tributos): void
    {
        $db = Database::getInstance();
        $db->prepare(
            "DELETE FROM comprobante_tributos WHERE comprobante_modulo = ? AND comprobante_id = ?"
        )->execute([$modulo, $documentoId]);

        if (empty($tributos)) {
            return;
        }
        $stmt = $db->prepare(
            "INSERT INTO comprobante_tributos
             (comprobante_modulo, comprobante_id, tipo, tributo_afip_id, impuesto_id,
              jurisdiccion_id, regimen_id, descripcion, base_imponible, alicuota,
              importe, moneda_codigo, cotizacion, importe_ars, importe_usd,
              modo, ambito, sobre, base_minima)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($tributos as $t) {
            $stmt->execute([
                $modulo,
                $documentoId,
                self::tipoValido($t['tipo'] ?? 'OTRO'),
                !empty($t['tributo_afip_id']) ? (int)$t['tributo_afip_id'] : null,
                !empty($t['impuesto_id']) ? (int)$t['impuesto_id'] : null,
                !empty($t['jurisdiccion_id']) ? (int)$t['jurisdiccion_id'] : null,
                !empty($t['regimen_id']) ? (int)$t['regimen_id'] : null,
                mb_substr((string)($t['descripcion'] ?? ''), 0, 150),
                self::decimal($t['base_imponible'] ?? $t['base_ars'] ?? 0, 6),
                self::decimal($t['alicuota'] ?? $t['porcentaje'] ?? 0, 3),
                self::decimal($t['importe'] ?? $t['importe_ars'] ?? 0, 6),
                'ARS',
                self::decimal($t['cotizacion'] ?? 1, 6),
                self::decimal($t['importe_ars'] ?? 0, 2),
                self::decimal($t['importe_usd'] ?? 0, 2),
                in_array(strtoupper((string)($t['modo'] ?? 'AGREGAR')), self::MODOS, true) ? strtoupper((string)$t['modo']) : 'AGREGAR',
                in_array(strtoupper((string)($t['ambito'] ?? 'NACIONAL')), self::AMBITOS, true) ? strtoupper((string)$t['ambito']) : 'NACIONAL',
                in_array(strtoupper((string)($t['sobre'] ?? 'NETO')), self::SOBRES, true) ? strtoupper((string)$t['sobre']) : 'NETO',
                self::decimal($t['base_minima'] ?? 0, 2),
            ]);
        }
    }

    public static function totalesAgregados(array $rows): array
    {
        $ars = '0';
        $usd = '0';
        foreach ($rows as $r) {
            if (strtoupper((string)($r['modo'] ?? 'AGREGAR')) !== 'INCLUIDO') {
                $ars = bcadd($ars, (string)($r['importe_ars'] ?? '0'), 2);
                $usd = bcadd($usd, (string)($r['importe_usd'] ?? '0'), 2);
            }
        }
        return ['ars' => $ars, 'usd' => $usd];
    }

    private static function tipoValido($tipo): string
    {
        $t = strtoupper(trim((string)$tipo));
        return in_array($t, self::TIPOS, true) ? $t : 'OTRO';
    }

    private static function decimal($valor, int $escala): string
    {
        return number_format((float)$valor, $escala, '.', '');
    }
}
