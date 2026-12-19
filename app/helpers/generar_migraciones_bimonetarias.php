<?php
/**
 * Herramienta de desarrollo: genera las migraciones SQL bimonetarias 063-066.
 * No se ejecuta en produccion. Uso:
 *   php app/helpers/generar_migraciones_bimonetarias.php
 *
 * Genera bloques idempotentes con guarda de information_schema para que las
 * migraciones se puedan correr dos veces y para que un tenant cuyo schema base
 * ya trae alguna columna no falle con 1060/1061.
 */
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__, 2));
}

function col(string $table, string $name, string $type, ?string $default = null, bool $null = true, ?string $after = null): array
{
    return compact('table', 'name', 'type', 'default', 'null', 'after');
}

function bloqueColumna(array $c): string
{
    $alter = "ALTER TABLE `{$c['table']}` ADD COLUMN `{$c['name']}` {$c['type']}";
    $alter .= $c['null'] ? ' NULL' : ' NOT NULL';
    if ($c['default'] !== null) {
        $alter .= " DEFAULT '{$c['default']}'";
    }
    if ($c['after'] !== null) {
        $alter .= " AFTER `{$c['after']}`";
    }
    $alterEscapado = str_replace("'", "''", $alter);

    return <<<SQL
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = '{$c['table']}' AND COLUMN_NAME = '{$c['name']}');
SET @sql := IF(@existe = 0, '{$alterEscapado}', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SQL;
}

function bloqueIndice(string $table, string $index, string $columns): string
{
    $alter = "ALTER TABLE `{$table}` ADD KEY `{$index}` ({$columns})";
    $alterEscapado = str_replace("'", "''", $alter);
    return <<<SQL
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = '{$table}' AND INDEX_NAME = '{$index}');
SET @sql := IF(@existe = 0, '{$alterEscapado}', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SQL;
}

function columnasLinea(string $table, string $precio = 'precio'): array
{
    return [
        col($table, 'moneda_codigo', 'CHAR(3)', 'ARS', false, $precio),
        col($table, 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
        col($table, 'cotizacion_id', 'INT', null, true, 'cotizacion'),
        col($table, $precio . '_ars', 'DECIMAL(18,6)', '0', false, 'cotizacion_id'),
        col($table, $precio . '_usd', 'DECIMAL(18,6)', '0', false, $precio . '_ars'),
        col($table, 'importe_ars', 'DECIMAL(18,2)', '0', false, $precio . '_usd'),
        col($table, 'importe_usd', 'DECIMAL(18,2)', '0', false, 'importe_ars'),
        col($table, 'alicuota_iva', 'DECIMAL(5,2)', '0', false, 'importe_usd'),
        col($table, 'iva_ars', 'DECIMAL(18,2)', '0', false, 'alicuota_iva'),
        col($table, 'iva_usd', 'DECIMAL(18,2)', '0', false, 'iva_ars'),
        col($table, 'descuento_pct', 'DECIMAL(5,2)', '0', false, 'iva_usd'),
    ];
}

function columnasCabecera(string $table): array
{
    return [
        col($table, 'moneda_codigo', 'CHAR(3)', 'ARS', false),
        col($table, 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
        col($table, 'cotizacion_id', 'INT', null, true, 'cotizacion'),
        col($table, 'total_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion_id'),
        col($table, 'total_usd', 'DECIMAL(18,2)', '0', false, 'total_ars'),
        col($table, 'total_neto_ars', 'DECIMAL(18,2)', '0', false, 'total_usd'),
        col($table, 'total_neto_usd', 'DECIMAL(18,2)', '0', false, 'total_neto_ars'),
        col($table, 'total_iva_ars', 'DECIMAL(18,2)', '0', false, 'total_neto_usd'),
        col($table, 'total_iva_usd', 'DECIMAL(18,2)', '0', false, 'total_iva_ars'),
        col($table, 'total_percepciones_ars', 'DECIMAL(18,2)', '0', false, 'total_iva_usd'),
        col($table, 'total_percepciones_usd', 'DECIMAL(18,2)', '0', false, 'total_percepciones_ars'),
        col($table, 'total_retenciones_ars', 'DECIMAL(18,2)', '0', false, 'total_percepciones_usd'),
        col($table, 'total_retenciones_usd', 'DECIMAL(18,2)', '0', false, 'total_retenciones_ars'),
    ];
}

function columnasFiscales(string $table): array
{
    return [
        col($table, 'tipo_comprobante_id', 'INT', null, true),
        col($table, 'letra', 'CHAR(1)', null, true, 'tipo_comprobante_id'),
        col($table, 'codigo_afip', 'INT', null, true, 'letra'),
        col($table, 'punto_venta', 'INT', null, true, 'codigo_afip'),
        col($table, 'numero_comprobante', 'VARCHAR(20)', null, true, 'punto_venta'),
        col($table, 'cae', 'VARCHAR(14)', null, true, 'numero_comprobante'),
        col($table, 'cae_vencimiento', 'DATE', null, true, 'cae'),
        col($table, 'condicion_iva_receptor_id', 'INT', null, true, 'cae_vencimiento'),
        col($table, 'doc_tipo_receptor', 'INT', null, true, 'condicion_iva_receptor_id'),
        col($table, 'doc_numero_receptor', 'VARCHAR(20)', null, true, 'doc_tipo_receptor'),
        col($table, 'estado_fiscal', "ENUM('NO_FISCAL','PENDIENTE','EMITIDO','RECHAZADO','ANULADO')", 'NO_FISCAL', false, 'doc_numero_receptor'),
    ];
}

function columnasBimonetarioAuditoria(string $table): array
{
    return [
        col($table, 'bimonetario_origen', 'VARCHAR(20)', null, true),
        col($table, 'bimonetario_completo', 'TINYINT(1)', '0', false, 'bimonetario_origen'),
    ];
}

function encabezado(string $numero, string $titulo): string
{
    return <<<SQL
-- {$numero}: {$titulo}
-- Migracion generada por app/helpers/generar_migraciones_bimonetarias.php
-- Compatible MySQL/MariaDB: cada columna/indice tiene guarda de information_schema.
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();

SQL;
}

function bloqueActBd(int $numero, string $descripcion): string
{
    return "INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES ({$numero}, '{$descripcion}');\n";
}

function escribir(string $archivo, string $contenido): void
{
    $ruta = BASE_PATH . '/app/helpers/migrations/' . $archivo;
    file_put_contents($ruta, $contenido);
    echo "Generado: {$archivo} (" . strlen($contenido) . " bytes)\n";
}

// =====================================================================
// 063 VENTAS
// =====================================================================
$cols063 = [];
foreach (['presupuestos', 'notas_pedido', 'remitos_salida', 'devoluciones'] as $t) {
    $cols063 = array_merge($cols063, columnasCabecera($t));
    $cols063 = array_merge($cols063, columnasFiscales($t));
    $cols063 = array_merge($cols063, columnasBimonetarioAuditoria($t));
}
$cols063 = array_merge($cols063, columnasLinea('presupuestos_detalle', 'precio'));
$cols063 = array_merge($cols063, columnasLinea('notas_pedido_detalle', 'precio'));
$cols063 = array_merge($cols063, columnasLinea('remitos_salida_detalle', 'precio_unitario'));
$cols063 = array_merge($cols063, columnasLinea('devoluciones_detalle', 'precio_unitario'));
$cols063 = array_merge($cols063, [
    col('devoluciones_reembolsos', 'moneda_codigo', 'CHAR(3)', 'ARS', false, 'monto'),
    col('devoluciones_reembolsos', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('devoluciones_reembolsos', 'cotizacion_id', 'INT', null, true, 'cotizacion'),
    col('devoluciones_reembolsos', 'monto_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion_id'),
    col('devoluciones_reembolsos', 'monto_usd', 'DECIMAL(18,2)', '0', false, 'monto_ars'),
]);

$sql = encabezado('063', 'Bimonetario - Ventas (presupuestos, notas de pedido, remitos, devoluciones)');
foreach ($cols063 as $c) {
    $sql .= bloqueColumna($c);
}
foreach (['presupuestos', 'notas_pedido', 'remitos_salida', 'devoluciones'] as $t) {
    $sql .= bloqueIndice($t, 'idx_' . $t . '_moneda', '`moneda_codigo`');
    $sql .= bloqueIndice($t, 'idx_' . $t . '_estado_fiscal', '`estado_fiscal`');
}
foreach (['presupuestos_detalle', 'notas_pedido_detalle', 'remitos_salida_detalle', 'devoluciones_detalle'] as $t) {
    $sql .= bloqueIndice($t, 'idx_' . $t . '_moneda', '`moneda_codigo`');
}
$sql .= "\n" . bloqueActBd(63, 'Bimonetario: ventas con importes ARS/USD, cotizacion y campos fiscales');
escribir('063_bimonetario_ventas.sql', $sql);

// =====================================================================
// 064 COMPRAS
// =====================================================================
$cols064 = [];
$cols064 = array_merge($cols064, columnasCabecera('ordenes_compra'));
$cols064 = array_merge($cols064, columnasBimonetarioAuditoria('ordenes_compra'));
$cols064 = array_merge($cols064, columnasLinea('ordenes_compra_detalle', 'precio_unitario'));
$cols064 = array_merge($cols064, [
    col('ingresos_mercaderia_detalle', 'moneda_codigo', 'CHAR(3)', 'ARS', false, 'cantidad'),
    col('ingresos_mercaderia_detalle', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('ingresos_mercaderia_detalle', 'cotizacion_id', 'INT', null, true, 'cotizacion'),
    col('ingresos_mercaderia_detalle', 'precio_unitario', 'DECIMAL(18,6)', '0', false, 'cotizacion_id'),
    col('ingresos_mercaderia_detalle', 'precio_unitario_ars', 'DECIMAL(18,6)', '0', false, 'precio_unitario'),
    col('ingresos_mercaderia_detalle', 'precio_unitario_usd', 'DECIMAL(18,6)', '0', false, 'precio_unitario_ars'),
    col('ingresos_mercaderia_detalle', 'importe_ars', 'DECIMAL(18,2)', '0', false, 'precio_unitario_usd'),
    col('ingresos_mercaderia_detalle', 'importe_usd', 'DECIMAL(18,2)', '0', false, 'importe_ars'),
]);
$cols064 = array_merge($cols064, columnasCabecera('facturas_compra'));
$cols064 = array_merge($cols064, columnasFiscales('facturas_compra'));
$cols064 = array_merge($cols064, columnasBimonetarioAuditoria('facturas_compra'));
// Facturas de compra: el documento es del proveedor, asi que usamos nombres de emisor.
$cols064 = array_merge($cols064, [
    col('facturas_compra', 'condicion_iva_emisor_id', 'INT', null, true),
    col('facturas_compra', 'tipo_documento_emisor', 'INT', null, true),
    col('facturas_compra', 'numero_documento_emisor', 'VARCHAR(20)', null, true),
    col('facturas_compra', 'monto_base_ars', 'DECIMAL(18,2)', '0', false),
    col('facturas_compra', 'monto_base_usd', 'DECIMAL(18,2)', '0', false, 'monto_base_ars'),
    col('facturas_compra', 'monto_iva_ars', 'DECIMAL(18,2)', '0', false, 'monto_base_usd'),
    col('facturas_compra', 'monto_iva_usd', 'DECIMAL(18,2)', '0', false, 'monto_iva_ars'),
    col('facturas_compra', 'monto_total_ars', 'DECIMAL(18,2)', '0', false, 'monto_iva_usd'),
    col('facturas_compra', 'monto_total_usd', 'DECIMAL(18,2)', '0', false, 'monto_total_ars'),
]);
$cols064 = array_merge($cols064, [
    col('facturas_compra_ocs', 'moneda_codigo', 'CHAR(3)', 'ARS', false, 'monto_asignado'),
    col('facturas_compra_ocs', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('facturas_compra_ocs', 'monto_asignado_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion'),
    col('facturas_compra_ocs', 'monto_asignado_usd', 'DECIMAL(18,2)', '0', false, 'monto_asignado_ars'),
]);
$cols064 = array_merge($cols064, [
    col('ordenes_pago', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('ordenes_pago', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('ordenes_pago', 'cotizacion_id', 'INT', null, true, 'cotizacion'),
    col('ordenes_pago', 'monto_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion_id'),
    col('ordenes_pago', 'monto_usd', 'DECIMAL(18,2)', '0', false, 'monto_ars'),
    col('ordenes_pago', 'retenciones_total_ars', 'DECIMAL(18,2)', '0', false, 'monto_usd'),
    col('ordenes_pago', 'retenciones_total_usd', 'DECIMAL(18,2)', '0', false, 'retenciones_total_ars'),
    col('ordenes_pago', 'neto_pagado_ars', 'DECIMAL(18,2)', '0', false, 'retenciones_total_usd'),
    col('ordenes_pago', 'neto_pagado_usd', 'DECIMAL(18,2)', '0', false, 'neto_pagado_ars'),
]);
$cols064 = array_merge($cols064, columnasCabecera('gastos'));
$cols064 = array_merge($cols064, columnasFiscales('gastos'));
$cols064 = array_merge($cols064, columnasBimonetarioAuditoria('gastos'));
$cols064 = array_merge($cols064, [
    col('gastos', 'monto_total_ars', 'DECIMAL(18,2)', '0', false),
    col('gastos', 'monto_total_usd', 'DECIMAL(18,2)', '0', false, 'monto_total_ars'),
    col('gastos', 'monto_base_ars', 'DECIMAL(18,2)', '0', false, 'monto_total_usd'),
    col('gastos', 'monto_base_usd', 'DECIMAL(18,2)', '0', false, 'monto_base_ars'),
    col('gastos', 'monto_impuesto_ars', 'DECIMAL(18,2)', '0', false, 'monto_base_usd'),
    col('gastos', 'monto_impuesto_usd', 'DECIMAL(18,2)', '0', false, 'monto_impuesto_ars'),
    col('gastos', 'alicuota_iva', 'DECIMAL(5,2)', '0', false, 'monto_impuesto_usd'),
    col('gastos', 'percepcion_iibb_ars', 'DECIMAL(18,2)', '0', false, 'alicuota_iva'),
    col('gastos', 'percepcion_iibb_usd', 'DECIMAL(18,2)', '0', false, 'percepcion_iibb_ars'),
    col('gastos', 'percepcion_iva_ars', 'DECIMAL(18,2)', '0', false, 'percepcion_iibb_usd'),
    col('gastos', 'percepcion_iva_usd', 'DECIMAL(18,2)', '0', false, 'percepcion_iva_ars'),
    col('gastos', 'retencion_ganancias_ars', 'DECIMAL(18,2)', '0', false, 'percepcion_iva_usd'),
    col('gastos', 'retencion_ganancias_usd', 'DECIMAL(18,2)', '0', false, 'retencion_ganancias_ars'),
    col('gastos', 'retencion_iva_ars', 'DECIMAL(18,2)', '0', false, 'retencion_ganancias_usd'),
    col('gastos', 'retencion_iva_usd', 'DECIMAL(18,2)', '0', false, 'retencion_iva_ars'),
    col('gastos', 'retencion_iibb_ars', 'DECIMAL(18,2)', '0', false, 'retencion_iva_usd'),
    col('gastos', 'retencion_iibb_usd', 'DECIMAL(18,2)', '0', false, 'retencion_iibb_ars'),
]);

$sql = encabezado('064', 'Bimonetario - Compras (OC, ingresos, facturas de compra, ordenes de pago, gastos)');
foreach ($cols064 as $c) {
    $sql .= bloqueColumna($c);
}
$sql .= bloqueIndice('ordenes_compra', 'idx_ordenes_compra_moneda', '`moneda_codigo`');
foreach (['facturas_compra', 'gastos'] as $t) {
    $sql .= bloqueIndice($t, 'idx_' . $t . '_moneda', '`moneda_codigo`');
    $sql .= bloqueIndice($t, 'idx_' . $t . '_estado_fiscal', '`estado_fiscal`');
}
foreach (['ordenes_compra_detalle', 'ingresos_mercaderia_detalle'] as $t) {
    $sql .= bloqueIndice($t, 'idx_' . $t . '_moneda', '`moneda_codigo`');
}
$sql .= "\n" . bloqueActBd(64, 'Bimonetario: compras con importes ARS/USD, IVA y campos fiscales');
escribir('064_bimonetario_compras.sql', $sql);

// =====================================================================
// 065 FINANZAS Y CONTABILIDAD
// =====================================================================
$cols065 = [
    col('pagos', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('pagos', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('pagos', 'cotizacion_id', 'INT', null, true, 'cotizacion'),
    col('pagos', 'monto_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion_id'),
    col('pagos', 'monto_usd', 'DECIMAL(18,2)', '0', false, 'monto_ars'),
    col('pagos', 'saldo_moneda', 'DECIMAL(18,2)', '0', false, 'monto_usd'),

    col('cheques', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('cheques', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('cheques', 'cotizacion_id', 'INT', null, true, 'cotizacion'),
    col('cheques', 'monto_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion_id'),
    col('cheques', 'monto_usd', 'DECIMAL(18,2)', '0', false, 'monto_ars'),

    col('cuentas_corriente_clientes', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('cuentas_corriente_clientes', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('cuentas_corriente_clientes', 'cotizacion_id', 'INT', null, true, 'cotizacion'),
    col('cuentas_corriente_clientes', 'monto_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion_id'),
    col('cuentas_corriente_clientes', 'monto_usd', 'DECIMAL(18,2)', '0', false, 'monto_ars'),
    col('cuentas_corriente_clientes', 'saldo_moneda', 'DECIMAL(18,2)', '0', false, 'monto_usd'),
    col('cuentas_corriente_clientes', 'saldo_ars', 'DECIMAL(18,2)', '0', false, 'saldo_moneda'),
    col('cuentas_corriente_clientes', 'saldo_usd', 'DECIMAL(18,2)', '0', false, 'saldo_ars'),

    col('cuentas_corrientes_empresa', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('cuentas_corrientes_empresa', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('cuentas_corrientes_empresa', 'cotizacion_id', 'INT', null, true, 'cotizacion'),
    col('cuentas_corrientes_empresa', 'monto_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion_id'),
    col('cuentas_corrientes_empresa', 'monto_usd', 'DECIMAL(18,2)', '0', false, 'monto_ars'),
    col('cuentas_corrientes_empresa', 'saldo_ars', 'DECIMAL(18,2)', '0', false, 'monto_usd'),
    col('cuentas_corrientes_empresa', 'saldo_usd', 'DECIMAL(18,2)', '0', false, 'saldo_ars'),

    col('cajas_bancos', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('cajas_bancos', 'cotizacion_ultima', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('cajas_bancos', 'saldo_inicial_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion_ultima'),
    col('cajas_bancos', 'saldo_inicial_usd', 'DECIMAL(18,2)', '0', false, 'saldo_inicial_ars'),
    col('cajas_bancos', 'saldo_actual_ars', 'DECIMAL(18,2)', '0', false, 'saldo_inicial_usd'),
    col('cajas_bancos', 'saldo_actual_usd', 'DECIMAL(18,2)', '0', false, 'saldo_actual_ars'),

    col('movimientos_caja', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('movimientos_caja', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('movimientos_caja', 'cotizacion_id', 'INT', null, true, 'cotizacion'),
    col('movimientos_caja', 'monto_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion_id'),
    col('movimientos_caja', 'monto_usd', 'DECIMAL(18,2)', '0', false, 'monto_ars'),
    col('movimientos_caja', 'saldo_anterior_ars', 'DECIMAL(18,2)', '0', false, 'monto_usd'),
    col('movimientos_caja', 'saldo_anterior_usd', 'DECIMAL(18,2)', '0', false, 'saldo_anterior_ars'),
    col('movimientos_caja', 'saldo_posterior_ars', 'DECIMAL(18,2)', '0', false, 'saldo_anterior_usd'),
    col('movimientos_caja', 'saldo_posterior_usd', 'DECIMAL(18,2)', '0', false, 'saldo_posterior_ars'),

    col('creditos_bancarios', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('creditos_bancarios', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('creditos_bancarios', 'cotizacion_id', 'INT', null, true, 'cotizacion'),
    col('creditos_bancarios', 'monto_original_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion_id'),
    col('creditos_bancarios', 'monto_original_usd', 'DECIMAL(18,2)', '0', false, 'monto_original_ars'),
    col('creditos_bancarios', 'monto_cuota_ars', 'DECIMAL(18,2)', '0', false, 'monto_original_usd'),
    col('creditos_bancarios', 'monto_cuota_usd', 'DECIMAL(18,2)', '0', false, 'monto_cuota_ars'),
    col('creditos_bancarios', 'saldo_actual_ars', 'DECIMAL(18,2)', '0', false, 'monto_cuota_usd'),
    col('creditos_bancarios', 'saldo_actual_usd', 'DECIMAL(18,2)', '0', false, 'saldo_actual_ars'),

    col('creditos_pagos', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('creditos_pagos', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('creditos_pagos', 'cotizacion_id', 'INT', null, true, 'cotizacion'),
    col('creditos_pagos', 'monto_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion_id'),
    col('creditos_pagos', 'monto_usd', 'DECIMAL(18,2)', '0', false, 'monto_ars'),
    col('creditos_pagos', 'capital_ars', 'DECIMAL(18,2)', '0', false, 'monto_usd'),
    col('creditos_pagos', 'capital_usd', 'DECIMAL(18,2)', '0', false, 'capital_ars'),
    col('creditos_pagos', 'interes_ars', 'DECIMAL(18,2)', '0', false, 'capital_usd'),
    col('creditos_pagos', 'interes_usd', 'DECIMAL(18,2)', '0', false, 'interes_ars'),

    col('conciliaciones_bancarias', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('conciliaciones_bancarias', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('conciliaciones_bancarias', 'saldo_segun_banco_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion'),
    col('conciliaciones_bancarias', 'saldo_segun_banco_usd', 'DECIMAL(18,2)', '0', false, 'saldo_segun_banco_ars'),
    col('conciliaciones_bancarias', 'saldo_segun_sistema_ars', 'DECIMAL(18,2)', '0', false, 'saldo_segun_banco_usd'),
    col('conciliaciones_bancarias', 'saldo_segun_sistema_usd', 'DECIMAL(18,2)', '0', false, 'saldo_segun_sistema_ars'),

    col('conciliaciones_detalle', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('conciliaciones_detalle', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('conciliaciones_detalle', 'monto_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion'),
    col('conciliaciones_detalle', 'monto_usd', 'DECIMAL(18,2)', '0', false, 'monto_ars'),

    col('asientos_contables', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('asientos_contables', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('asientos_contables', 'cotizacion_id', 'INT', null, true, 'cotizacion'),
    col('asientos_contables', 'total_debe_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion_id'),
    col('asientos_contables', 'total_haber_ars', 'DECIMAL(18,2)', '0', false, 'total_debe_ars'),
    col('asientos_contables', 'total_debe_usd', 'DECIMAL(18,2)', '0', false, 'total_haber_ars'),
    col('asientos_contables', 'total_haber_usd', 'DECIMAL(18,2)', '0', false, 'total_debe_usd'),

    col('asientos_detalle', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('asientos_detalle', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('asientos_detalle', 'cotizacion_id', 'INT', null, true, 'cotizacion'),
    col('asientos_detalle', 'importe_origen', 'DECIMAL(18,6)', '0', false, 'cotizacion_id'),
    col('asientos_detalle', 'debe_usd', 'DECIMAL(18,2)', '0', false, 'importe_origen'),
    col('asientos_detalle', 'haber_usd', 'DECIMAL(18,2)', '0', false, 'debe_usd'),
];

$sql = encabezado('065', 'Bimonetario - Finanzas y contabilidad (pagos, cheques, ctactes, cajas, creditos, asientos)');
foreach ($cols065 as $c) {
    $sql .= bloqueColumna($c);
}
foreach (['pagos', 'cheques', 'cuentas_corriente_clientes', 'cuentas_corrientes_empresa', 'movimientos_caja', 'asientos_contables'] as $t) {
    $sql .= bloqueIndice($t, 'idx_' . $t . '_moneda', '`moneda_codigo`');
}
$sql .= "\n" . bloqueActBd(65, 'Bimonetario: finanzas y contabilidad con importes ARS/USD');
escribir('065_bimonetario_finanzas_contabilidad.sql', $sql);

// =====================================================================
// 066 CATALOGO, PRODUCCION Y SDCOMP
// =====================================================================
$cols066 = [
    col('productos', 'moneda_venta_codigo', 'CHAR(3)', 'ARS', false, 'precio_venta'),
    col('productos', 'precio_venta_ars', 'DECIMAL(18,2)', '0', false, 'moneda_venta_codigo'),
    col('productos', 'precio_venta_usd', 'DECIMAL(18,2)', '0', false, 'precio_venta_ars'),
    col('productos', 'cotizacion_actualizacion', 'DECIMAL(18,6)', '1', false, 'precio_venta_usd'),
    col('productos', 'precio_actualizado_at', 'DATETIME', null, true, 'cotizacion_actualizacion'),

    col('materias_primas', 'moneda_precio_codigo', 'CHAR(3)', 'ARS', false, 'precio_actual'),
    col('materias_primas', 'precio_actual_ars', 'DECIMAL(18,3)', '0', false, 'moneda_precio_codigo'),
    col('materias_primas', 'precio_actual_usd', 'DECIMAL(18,3)', '0', false, 'precio_actual_ars'),
    col('materias_primas', 'cotizacion_actualizacion', 'DECIMAL(18,6)', '1', false, 'precio_actual_usd'),
    col('materias_primas', 'precio_actualizado_at', 'DATETIME', null, true, 'cotizacion_actualizacion'),

    col('productos_costos', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('productos_costos', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('productos_costos', 'precio_compra_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion'),
    col('productos_costos', 'precio_compra_usd', 'DECIMAL(18,2)', '0', false, 'precio_compra_ars'),
    col('productos_costos', 'costo_fijo_ars', 'DECIMAL(18,2)', '0', false, 'precio_compra_usd'),
    col('productos_costos', 'costo_fijo_usd', 'DECIMAL(18,2)', '0', false, 'costo_fijo_ars'),

    col('listas_precios', 'moneda_codigo', 'CHAR(3)', 'ARS', false),

    col('listas_precios_detalle', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('listas_precios_detalle', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('listas_precios_detalle', 'precio_ars', 'DECIMAL(18,2)', '0', false, 'precio'),
    col('listas_precios_detalle', 'precio_usd', 'DECIMAL(18,2)', '0', false, 'precio_ars'),

    col('historial_cambio_precios', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('historial_cambio_precios', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('historial_cambio_precios', 'precio_ars', 'DECIMAL(18,3)', '0', false, 'precio'),
    col('historial_cambio_precios', 'precio_usd', 'DECIMAL(18,3)', '0', false, 'precio_ars'),

    col('recetas_procesos', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('recetas_procesos', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('recetas_procesos', 'costo_ars', 'DECIMAL(18,2)', '0', false, 'costo'),
    col('recetas_procesos', 'costo_usd', 'DECIMAL(18,2)', '0', false, 'costo_ars'),

    col('movimientos_no_declarados', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('movimientos_no_declarados', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('movimientos_no_declarados', 'cotizacion_id', 'INT', null, true, 'cotizacion'),
    col('movimientos_no_declarados', 'monto_total_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion_id'),
    col('movimientos_no_declarados', 'monto_total_usd', 'DECIMAL(18,2)', '0', false, 'monto_total_ars'),
    col('movimientos_no_declarados', 'saldo_pendiente_ars', 'DECIMAL(18,2)', '0', false, 'monto_total_usd'),
    col('movimientos_no_declarados', 'saldo_pendiente_usd', 'DECIMAL(18,2)', '0', false, 'saldo_pendiente_ars'),

    col('movimientos_no_declarados_detalle', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('movimientos_no_declarados_detalle', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('movimientos_no_declarados_detalle', 'cotizacion_id', 'INT', null, true, 'cotizacion'),
    col('movimientos_no_declarados_detalle', 'precio_unitario_ars', 'DECIMAL(18,2)', '0', false, 'precio_unitario'),
    col('movimientos_no_declarados_detalle', 'precio_unitario_usd', 'DECIMAL(18,2)', '0', false, 'precio_unitario_ars'),
    col('movimientos_no_declarados_detalle', 'importe_ars', 'DECIMAL(18,2)', '0', false, 'precio_unitario_usd'),
    col('movimientos_no_declarados_detalle', 'importe_usd', 'DECIMAL(18,2)', '0', false, 'importe_ars'),

    col('movimientos_no_declarados_pagos', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('movimientos_no_declarados_pagos', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('movimientos_no_declarados_pagos', 'cotizacion_id', 'INT', null, true, 'cotizacion'),
    col('movimientos_no_declarados_pagos', 'monto_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion_id'),
    col('movimientos_no_declarados_pagos', 'monto_usd', 'DECIMAL(18,2)', '0', false, 'monto_ars'),

    // Tablas legacy de compras (sin uso, pero con precios)
    col('compras', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('compras', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('compras', 'total_ars', 'DECIMAL(18,2)', '0', false, 'cotizacion'),
    col('compras', 'total_usd', 'DECIMAL(18,2)', '0', false, 'total_ars'),
    col('compras_detalle', 'moneda_codigo', 'CHAR(3)', 'ARS', false),
    col('compras_detalle', 'cotizacion', 'DECIMAL(18,6)', '1', false, 'moneda_codigo'),
    col('compras_detalle', 'precio_unitario_ars', 'DECIMAL(18,3)', '0', false, 'precio_unitario'),
    col('compras_detalle', 'precio_unitario_usd', 'DECIMAL(18,3)', '0', false, 'precio_unitario_ars'),
];

$sql = encabezado('066', 'Bimonetario - Catalogo, produccion y SDCOMP (productos, MP, listas, procesos, comprobantes internos)');
foreach ($cols066 as $c) {
    $sql .= bloqueColumna($c);
}
$sql .= bloqueIndice('productos', 'idx_productos_moneda_venta', '`moneda_venta_codigo`');
$sql .= bloqueIndice('materias_primas', 'idx_mp_moneda_precio', '`moneda_precio_codigo`');
$sql .= bloqueIndice('listas_precios', 'idx_listas_moneda', '`moneda_codigo`');
$sql .= bloqueIndice('movimientos_no_declarados', 'idx_mnd_moneda', '`moneda_codigo`');
$sql .= "\n" . bloqueActBd(66, 'Bimonetario: catalogo, produccion y SDCOMP con importes ARS/USD');
escribir('066_bimonetario_catalogo_produccion_sdcomp.sql', $sql);

echo "Listo.\n";
