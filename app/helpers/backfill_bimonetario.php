<?php
/**
 * Backfill bimonetario de datos historicos.
 *
 * Recorre los documentos existentes, pide a MonedAPI la cotizacion historica
 * de la fecha de cada registro y completa:
 *   moneda_codigo, cotizacion, *_ars, *_usd, importe_ars, importe_usd.
 *
 * Uso (CLI):
 *   php app/helpers/backfill_bimonetario.php --tenant=2 --dry-run
 *   php app/helpers/backfill_bimonetario.php --tenant=2
 *   php app/helpers/backfill_bimonetario.php --all --desde=2023-01-01
 *   php app/helpers/backfill_bimonetario.php --all --force
 *
 * Reglas:
 *  - Idempotente: por defecto solo toca filas con precio_ars/precio_usd en 0.
 *  - --force recalcula todo.
 *  - --dry-run solo informa, no escribe.
 *  - Si una fecha no tiene cotizacion, usa la ultima anterior y la marca CACHE.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo consola.');
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__, 2));
}

require_once BASE_PATH . '/app/config/env.php';
require_once BASE_PATH . '/app/config/config.php';
if (PHP_SAPI === 'cli') {
    // config.php apaga display_errors para la web; en CLI queremos ver el error.
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}
require_once BASE_PATH . '/app/core/Database.php';
require_once BASE_PATH . '/app/helpers/Dinero.php';
require_once BASE_PATH . '/app/services/CotizacionService.php';

$opts = [
    'tenant'  => null,
    'all'     => false,
    'dry'     => false,
    'force'   => false,
    'desde'   => null,
    'fuente'  => 'BLUE',
    'lado'    => 'VENTA',
];
foreach ($argv as $arg) {
    if (preg_match('/^--tenant=(\d+)$/', $arg, $m)) $opts['tenant'] = (int)$m[1];
    elseif ($arg === '--all') $opts['all'] = true;
    elseif ($arg === '--dry-run') $opts['dry'] = true;
    elseif ($arg === '--force') $opts['force'] = true;
    elseif (preg_match('/^--desde=(\d{4}-\d{2}-\d{2})$/', $arg, $m)) $opts['desde'] = $m[1];
    elseif (preg_match('/^--fuente=([A-Za-z]+)$/', $arg, $m)) $opts['fuente'] = strtoupper($m[1]);
    elseif (preg_match('/^--lado=(COMPRA|VENTA)$/i', $arg, $m)) $opts['lado'] = strtoupper($m[1]);
}

if ($opts['tenant'] === null && !$opts['all']) {
    fwrite(STDERR, "Uso: php app/helpers/backfill_bimonetario.php --tenant=ID [--dry-run] [--force] [--desde=YYYY-MM-DD]\n");
    fwrite(STDERR, "     php app/helpers/backfill_bimonetario.php --all [--dry-run] [--force]\n");
    exit(1);
}

$env = parse_ini_file(BASE_PATH . '/.env', false, INI_SCANNER_TYPED);
$host = $env['DB_MASTER_HOST'] ?? 'localhost';
$user = $env['DB_MASTER_USER'] ?? 'root';
$pass = $env['DB_MASTER_PASS'] ?? '';

$master = new PDO("mysql:host={$host};dbname=" . ($env['DB_MASTER_NAME'] ?? 'app_master') . ";charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$sqlTenants = $opts['tenant'] !== null
    ? "SELECT id, nombre, dbname, host FROM tenants WHERE id = " . (int)$opts['tenant']
    : "SELECT id, nombre, dbname, host FROM tenants WHERE activo = 1 ORDER BY id";
$tenants = $master->query($sqlTenants)->fetchAll();

if (empty($tenants)) {
    fwrite(STDERR, "No hay tenants para procesar.\n");
    exit(1);
}

/**
 * Mapas de lineas de documento.
 * - fecha: expresion SQL de fecha (con el alias del detalle)
 * - precio/cantidad: columnas del detalle
 * - moneda: expresion SQL del codigo ISO
 * - join: join necesario para obtener la fecha
 */
$lineas = [
    'presupuestos_detalle' => [
        'join' => 'INNER JOIN presupuestos p ON p.id = d.presupuesto_id',
        'fecha' => 'DATE(COALESCE(p.created_at, p.updated_at))',
        'precio' => 'd.precio', 'cantidad' => 'd.cantidad',
        'moneda' => "COALESCE(NULLIF(d.moneda_codigo,''),'ARS')",
    ],
    'notas_pedido_detalle' => [
        'join' => 'INNER JOIN notas_pedido np ON np.id = d.nota_pedido_id',
        'fecha' => 'DATE(COALESCE(np.created_at, np.updated_at))',
        'precio' => 'd.precio', 'cantidad' => 'd.cantidad',
        'moneda' => "COALESCE(NULLIF(d.moneda_codigo,''),'ARS')",
    ],
    'remitos_salida_detalle' => [
        'join' => 'INNER JOIN remitos_salida r ON r.id = d.remito_id',
        'fecha' => 'DATE(COALESCE(r.created_at, r.updated_at))',
        'precio' => 'd.precio_unitario', 'cantidad' => 'd.cantidad',
        'moneda' => "COALESCE(NULLIF(d.moneda_codigo,''),'ARS')",
    ],
    'devoluciones_detalle' => [
        'join' => 'INNER JOIN devoluciones dv ON dv.id = d.devolucion_id',
        'fecha' => 'DATE(COALESCE(dv.created_at, dv.updated_at))',
        'precio' => 'd.precio_unitario', 'cantidad' => 'd.cantidad_total',
        'moneda' => "COALESCE(NULLIF(d.moneda_codigo,''),'ARS')",
    ],
    'devoluciones_reembolsos' => [
        'join' => 'INNER JOIN devoluciones dv ON dv.id = d.devolucion_id',
        'fecha' => 'DATE(COALESCE(dv.created_at, dv.updated_at))',
        'precio' => 'd.monto', 'cantidad' => '1',
        'moneda' => "COALESCE(NULLIF(d.moneda_codigo,''),'ARS')",
        'sin_importe' => true,
    ],
    'ordenes_compra_detalle' => [
        'join' => 'INNER JOIN ordenes_compra oc ON oc.id = d.orden_compra_id LEFT JOIN monedas m ON m.id_moned = d.moneda',
        'fecha' => 'DATE(COALESCE(oc.created_at, oc.updated_at))',
        'precio' => 'd.precio_unitario', 'cantidad' => 'd.cantidad',
        'moneda' => "COALESCE(m.codigo_iso,'ARS')",
    ],
    'ingresos_mercaderia_detalle' => [
        'join' => 'INNER JOIN ingresos_mercaderia im ON im.id = d.ingreso_id',
        'fecha' => 'DATE(COALESCE(im.fecha, im.created_at))',
        'precio' => 'd.precio_unitario', 'cantidad' => 'd.cantidad',
        'moneda' => "COALESCE(NULLIF(d.moneda_codigo,''),'ARS')",
    ],
];

/**
 * Mapas de cabecera / movimientos: columnas [original, ars, usd].
 */
$cabeceras = [
    'facturas_compra' => [
        'fecha' => 'DATE(fecha_factura)',
        'moneda' => "COALESCE(NULLIF(moneda_codigo,''),'ARS')",
        'campos' => [
            ['monto_base', 'monto_base_ars', 'monto_base_usd'],
            ['monto_iva', 'monto_iva_ars', 'monto_iva_usd'],
            ['monto_total', 'monto_total_ars', 'monto_total_usd'],
        ],
    ],
    'gastos' => [
        'fecha' => 'DATE(fecha)',
        'moneda' => "COALESCE(NULLIF(moneda_codigo,''),'ARS')",
        'campos' => [
            ['monto_total', 'monto_total_ars', 'monto_total_usd'],
            ['monto_base', 'monto_base_ars', 'monto_base_usd'],
            ['monto_impuesto', 'monto_impuesto_ars', 'monto_impuesto_usd'],
        ],
    ],
    'ordenes_pago' => [
        'fecha' => 'DATE(fecha)',
        'moneda' => "COALESCE(NULLIF(moneda_codigo,''),'ARS')",
        'campos' => [
            ['monto', 'monto_ars', 'monto_usd'],
        ],
    ],
    'pagos' => [
        'fecha' => 'DATE(COALESCE(created_at, updated_at))',
        'moneda' => "COALESCE(NULLIF(moneda_codigo,''),'ARS')",
        'campos' => [
            ['monto', 'monto_ars', 'monto_usd'],
        ],
    ],
    'cheques' => [
        'fecha' => 'DATE(COALESCE(fecha_emision, created_at))',
        'moneda' => "COALESCE(NULLIF(moneda_codigo,''),'ARS')",
        'campos' => [
            ['monto', 'monto_ars', 'monto_usd'],
        ],
    ],
    'cuentas_corriente_clientes' => [
        'fecha' => 'DATE(fecha)',
        'moneda' => "COALESCE(NULLIF(moneda_codigo,''),'ARS')",
        'campos' => [
            ['monto', 'monto_ars', 'monto_usd'],
            ['saldo', 'saldo_ars', 'saldo_usd'],
        ],
    ],
    'cuentas_corrientes_empresa' => [
        'fecha' => 'DATE(fecha)',
        'moneda' => "COALESCE(NULLIF(moneda_codigo,''),'ARS')",
        'campos' => [
            ['monto', 'monto_ars', 'monto_usd'],
        ],
    ],
    'movimientos_caja' => [
        'fecha' => 'DATE(fecha)',
        'moneda' => "COALESCE(NULLIF(moneda_codigo,''),'ARS')",
        'campos' => [
            ['monto', 'monto_ars', 'monto_usd'],
        ],
    ],
    'creditos_bancarios' => [
        'fecha' => 'DATE(fecha_desembolso)',
        'moneda' => "COALESCE(NULLIF(moneda_codigo,''),'ARS')",
        'campos' => [
            ['monto_original', 'monto_original_ars', 'monto_original_usd'],
            ['monto_cuota', 'monto_cuota_ars', 'monto_cuota_usd'],
            ['saldo_actual', 'saldo_actual_ars', 'saldo_actual_usd'],
        ],
    ],
    'creditos_pagos' => [
        'fecha' => 'DATE(COALESCE(fecha_pago, fecha_vencimiento))',
        'moneda' => "COALESCE(NULLIF(moneda_codigo,''),'ARS')",
        'campos' => [
            ['monto', 'monto_ars', 'monto_usd'],
            ['capital', 'capital_ars', 'capital_usd'],
            ['interes', 'interes_ars', 'interes_usd'],
        ],
    ],
    'movimientos_no_declarados' => [
        'fecha' => 'DATE(COALESCE(created_at, updated_at))',
        'moneda' => "COALESCE(NULLIF(moneda_codigo,''),'ARS')",
        'campos' => [
            ['monto_total', 'monto_total_ars', 'monto_total_usd'],
            ['saldo_pendiente', 'saldo_pendiente_ars', 'saldo_pendiente_usd'],
        ],
    ],
    'movimientos_no_declarados_pagos' => [
        'fecha' => 'DATE(fecha)',
        'moneda' => "COALESCE(NULLIF(moneda_codigo,''),'ARS')",
        'campos' => [
            ['monto', 'monto_ars', 'monto_usd'],
        ],
    ],
];

function quoteDelDia(CotizacionService $service, string $fecha, string $fuente, string $lado, array &$cache): string
{
    if (isset($cache[$fecha])) {
        return $cache[$fecha];
    }
    $c = $service->delDia($fecha, $fuente, $lado);
    $cache[$fecha] = (string)$c['valor'];
    return $cache[$fecha];
}

function existeColumna(PDO $db, string $tabla, string $columna): bool
{
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
    );
    $stmt->execute([$tabla, $columna]);
    return (int)$stmt->fetchColumn() > 0;
}

$resumenGlobal = [];

foreach ($tenants as $tenant) {
    echo "\n=== Tenant {$tenant['id']} - {$tenant['nombre']} ({$tenant['dbname']}) ===\n";
    try {
        $db = new PDO(
            "mysql:host={$tenant['host']};dbname={$tenant['dbname']};charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // El script repite placeholders (:cot, :fecha) en el mismo UPDATE.
                PDO::ATTR_EMULATE_PREPARES => true,
            ]
        );
    } catch (Throwable $e) {
        echo "  ERROR de conexion: " . $e->getMessage() . "\n";
        continue;
    }

    if (!existeColumna($db, 'cotizaciones', 'valor_usado')) {
        echo "  La migracion 062 no esta aplicada. Se omite.\n";
        continue;
    }

    $service = new CotizacionService($db);
    $cache = [];
    $resumen = [];

    // ---------- Lineas ----------
    foreach ($lineas as $tabla => $map) {
        if (!existeColumna($db, $tabla, 'precio_ars') && !existeColumna($db, $tabla, 'monto_ars')) {
            continue;
        }
        $desde = $opts['desde'] ? "AND {$map['fecha']} >= :desde" : '';
        $sqlFechas = "SELECT DISTINCT {$map['fecha']} AS f
                      FROM `{$tabla}` d {$map['join']}
                      WHERE {$map['fecha']} IS NOT NULL {$desde}
                      ORDER BY f";
        $stmt = $db->prepare($sqlFechas);
        if ($opts['desde']) $stmt->bindValue(':desde', $opts['desde']);
        $stmt->execute();
        $fechas = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $totalTabla = 0;
        foreach ($fechas as $fecha) {
            try {
                $cot = quoteDelDia($service, (string)$fecha, $opts['fuente'], $opts['lado'], $cache);
            } catch (Throwable $e) {
                echo "  [{$tabla}] Sin cotizacion para {$fecha}: " . $e->getMessage() . "\n";
                continue;
            }

            $setImporte = '';
            if (empty($map['sin_importe'])) {
                $setImporte = "
                    d.importe_ars = ROUND({$map['precio']} * {$map['cantidad']} * (CASE WHEN {$map['moneda']}='USD' THEN :cot ELSE 1 END), 2),
                    d.importe_usd = ROUND({$map['precio']} * {$map['cantidad']} * (CASE WHEN {$map['moneda']}='ARS' THEN (1/:cot) ELSE 1 END), 2),";
            }
            $campoPrecio = $tabla === 'devoluciones_reembolsos' ? 'monto' : (str_contains($map['precio'], 'precio_unitario') ? 'precio_unitario' : 'precio');
            $setPrecio = $tabla === 'devoluciones_reembolsos'
                ? "d.monto_ars = ROUND(d.monto * (CASE WHEN {$map['moneda']}='USD' THEN :cot ELSE 1 END),2),
                   d.monto_usd = ROUND(d.monto * (CASE WHEN {$map['moneda']}='ARS' THEN (1/:cot) ELSE 1 END),2),"
                : "d.precio_ars = ROUND({$map['precio']} * (CASE WHEN {$map['moneda']}='USD' THEN :cot ELSE 1 END),6),
                   d.precio_usd = ROUND({$map['precio']} * (CASE WHEN {$map['moneda']}='ARS' THEN (1/:cot) ELSE 1 END),6),";

            $condicionForce = $opts['force'] ? '' : ($tabla === 'devoluciones_reembolsos'
                ? 'AND d.monto_ars = 0 AND d.monto_usd = 0'
                : 'AND d.precio_ars = 0 AND d.precio_usd = 0');

            $sql = "UPDATE `{$tabla}` d {$map['join']}
                    SET d.moneda_codigo = {$map['moneda']},
                        d.cotizacion = :cot,
                        {$setPrecio}
                        {$setImporte}
                        d.cotizacion_id = COALESCE(d.cotizacion_id, (SELECT c.id FROM cotizaciones c
                            WHERE c.fecha = :fecha AND c.fuente = :fuente AND c.lado = :lado LIMIT 1))
                    WHERE {$map['fecha']} = :fecha {$condicionForce}";

            if ($opts['dry']) {
                $countSql = "SELECT COUNT(*) FROM `{$tabla}` d {$map['join']}
                             WHERE {$map['fecha']} = :fecha {$condicionForce}";
                $count = $db->prepare($countSql);
                $count->execute([':fecha' => $fecha]);
                $n = (int)$count->fetchColumn();
            } else {
                $upd = $db->prepare($sql);
                $upd->execute([
                    ':cot' => $cot,
                    ':fecha' => $fecha,
                    ':fuente' => $opts['fuente'],
                    ':lado' => $opts['lado'],
                ]);
                $n = $upd->rowCount();
            }
            $totalTabla += $n;
        }
        if ($totalTabla > 0) {
            $resumen[$tabla] = $totalTabla;
            echo "  {$tabla}: {$totalTabla} filas\n";
        }
    }

    // ---------- Cabeceras ----------
    foreach ($cabeceras as $tabla => $map) {
        if (!existeColumna($db, $tabla, $map['campos'][0][1])) {
            continue;
        }
        $desde = $opts['desde'] ? "AND {$map['fecha']} >= :desde" : '';
        $stmt = $db->prepare("SELECT DISTINCT {$map['fecha']} AS f FROM `{$tabla}`
                              WHERE {$map['fecha']} IS NOT NULL {$desde} ORDER BY f");
        if ($opts['desde']) $stmt->bindValue(':desde', $opts['desde']);
        $stmt->execute();
        $fechas = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $totalTabla = 0;
        foreach ($fechas as $fecha) {
            try {
                $cot = quoteDelDia($service, (string)$fecha, $opts['fuente'], $opts['lado'], $cache);
            } catch (Throwable $e) {
                echo "  [{$tabla}] Sin cotizacion para {$fecha}: " . $e->getMessage() . "\n";
                continue;
            }

            $sets = ['moneda_codigo = ' . $map['moneda'], 'cotizacion = :cot'];
            foreach ($map['campos'] as [$origen, $ars, $usd]) {
                $sets[] = "{$ars} = ROUND({$origen} * (CASE WHEN {$map['moneda']}='USD' THEN :cot ELSE 1 END), 2)";
                $sets[] = "{$usd} = ROUND({$origen} * (CASE WHEN {$map['moneda']}='ARS' THEN (1/:cot) ELSE 1 END), 2)";
            }
            $condicionForce = $opts['force'] ? '' : "AND {$map['campos'][0][1]} = 0 AND {$map['campos'][0][2]} = 0";
            $sql = "UPDATE `{$tabla}` SET " . implode(', ', $sets) . "
                    WHERE {$map['fecha']} = :fecha {$condicionForce}";
            if ($opts['dry']) {
                $count = $db->prepare("SELECT COUNT(*) FROM `{$tabla}` WHERE {$map['fecha']} = :fecha {$condicionForce}");
                $count->execute([':fecha' => $fecha]);
                $n = (int)$count->fetchColumn();
            } else {
                $upd = $db->prepare($sql);
                $upd->execute([':cot' => $cot, ':fecha' => $fecha]);
                $n = $upd->rowCount();
            }
            $totalTabla += $n;
        }
        if ($totalTabla > 0) {
            $resumen[$tabla] = $totalTabla;
            echo "  {$tabla}: {$totalTabla} filas\n";
        }
    }

    // ---------- Asientos (detalle + cabecera) ----------
    if (existeColumna($db, 'asientos_detalle', 'debe_usd')) {
        $stmt = $db->prepare("SELECT DISTINCT DATE(a.fecha) AS f
                              FROM asientos_detalle d INNER JOIN asientos_contables a ON a.id = d.asiento_id
                              WHERE a.fecha IS NOT NULL ORDER BY f");
        $stmt->execute();
        $fechas = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $total = 0;
        foreach ($fechas as $fecha) {
            try { $cot = quoteDelDia($service, (string)$fecha, $opts['fuente'], $opts['lado'], $cache); }
            catch (Throwable $e) { continue; }
            $sql = "UPDATE asientos_detalle d
                    INNER JOIN asientos_contables a ON a.id = d.asiento_id
                    SET d.moneda_codigo = 'ARS', d.cotizacion = :cot,
                        d.debe_usd = ROUND(d.debe / :cot, 2),
                        d.haber_usd = ROUND(d.haber / :cot, 2)
                    WHERE DATE(a.fecha) = :fecha
                      " . ($opts['force'] ? '' : 'AND d.debe_usd = 0 AND d.haber_usd = 0');
            if ($opts['dry']) {
                $c = $db->prepare("SELECT COUNT(*) FROM asientos_detalle d INNER JOIN asientos_contables a ON a.id=d.asiento_id WHERE DATE(a.fecha)=:fecha");
                $c->execute([':fecha' => $fecha]);
                $n = (int)$c->fetchColumn();
            } else {
                $u = $db->prepare($sql);
                $u->execute([':cot' => $cot, ':fecha' => $fecha]);
                $n = $u->rowCount();
            }
            $total += $n;
        }
        if ($total > 0) { $resumen['asientos_detalle'] = $total; echo "  asientos_detalle: {$total} filas\n"; }
    }

    // ---------- Catalogos y saldos (cotizacion actual) ----------
    try {
        $hoy = date('Y-m-d');
        $cotHoy = quoteDelDia($service, $hoy, $opts['fuente'], $opts['lado'], $cache);

        $catalogos = [
            ['productos', "moneda_venta_codigo='ARS', precio_venta_ars=ROUND(precio_venta,2), precio_venta_usd=ROUND(precio_venta / :cot,2), cotizacion_actualizacion=:cot, precio_actualizado_at=NOW()"],
            ['materias_primas', "moneda_precio_codigo='ARS', precio_actual_ars=ROUND(precio_actual,3), precio_actual_usd=ROUND(precio_actual / :cot,3), cotizacion_actualizacion=:cot, precio_actualizado_at=NOW()"],
            ['productos_costos', "moneda_codigo='ARS', cotizacion=:cot, precio_compra_ars=ROUND(precio_compra,2), precio_compra_usd=ROUND(precio_compra / :cot,2), costo_fijo_ars=ROUND(costo_fijo,2), costo_fijo_usd=ROUND(costo_fijo / :cot,2)"],
            ['listas_precios_detalle', "moneda_codigo='ARS', cotizacion=:cot, precio_ars=ROUND(precio,2), precio_usd=ROUND(precio / :cot,2)"],
            ['historial_cambio_precios', "moneda_codigo='ARS', cotizacion=:cot, precio_ars=ROUND(precio,3), precio_usd=ROUND(precio / :cot,3)"],
        ];
        foreach ($catalogos as [$tabla, $set]) {
            if (!existeColumna($db, $tabla, 'cotizacion')) continue;
            if ($opts['dry']) {
                $n = (int)$db->query("SELECT COUNT(*) FROM `{$tabla}`")->fetchColumn();
            } else {
                $u = $db->prepare("UPDATE `{$tabla}` SET {$set}");
                $u->execute([':cot' => $cotHoy]);
                $n = $u->rowCount();
            }
            if ($n > 0) { $resumen[$tabla] = $n; echo "  {$tabla}: {$n} filas (cotizacion actual)\n"; }
        }

        // Cajas/bancos: la moneda nativa manda.
        if (existeColumna($db, 'cajas_bancos', 'saldo_actual_usd')) {
            $set = "moneda_codigo = CASE WHEN UPPER(COALESCE(moneda,'ARS'))='USD' THEN 'USD' ELSE 'ARS' END,
                    cotizacion_ultima = :cot,
                    saldo_inicial_ars = ROUND(saldo_inicial * (CASE WHEN UPPER(COALESCE(moneda,'ARS'))='USD' THEN :cot ELSE 1 END),2),
                    saldo_inicial_usd = ROUND(saldo_inicial * (CASE WHEN UPPER(COALESCE(moneda,'ARS'))='USD' THEN 1 ELSE (1/:cot) END),2),
                    saldo_actual_ars = ROUND(saldo_actual * (CASE WHEN UPPER(COALESCE(moneda,'ARS'))='USD' THEN :cot ELSE 1 END),2),
                    saldo_actual_usd = ROUND(saldo_actual * (CASE WHEN UPPER(COALESCE(moneda,'ARS'))='USD' THEN 1 ELSE (1/:cot) END),2)";
            if (!$opts['dry']) {
                $u = $db->prepare("UPDATE cajas_bancos SET {$set}");
                $u->execute([':cot' => $cotHoy]);
                $n = $u->rowCount();
                if ($n > 0) { $resumen['cajas_bancos'] = $n; echo "  cajas_bancos: {$n} filas\n"; }
            }
        }
    } catch (Throwable $e) {
        echo "  Catalogos: " . $e->getMessage() . "\n";
    }

    $resumenGlobal[$tenant['id']] = $resumen;
}

echo "\n=== RESUMEN ===\n";
foreach ($resumenGlobal as $tenantId => $resumen) {
    echo "Tenant {$tenantId}: " . (empty($resumen) ? 'sin cambios' : json_encode($resumen, JSON_UNESCAPED_UNICODE)) . "\n";
}
echo $opts['dry'] ? "Modo DRY-RUN: no se escribio nada.\n" : "Backfill finalizado.\n";
