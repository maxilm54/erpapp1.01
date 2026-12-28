<?php
/**
 * Herramienta de desarrollo: regenera app/helpers/squemadb/tenant_schema.sql
 * desde una base canonica ya migrada (por defecto tenant_bimonetario_test).
 *
 * Uso:
 *   php app/helpers/generar_tenant_schema.php [--db=tenant_bimonetario_test]
 *
 * Requisitos:
 *  - La base canonica debe tener TODAS las tablas/columnas/vistas/triggers.
 *  - El script agrega las semillas base y los catalogos fiscales.
 *  - No copia datos de negocio (solo estructura + semillas).
 */
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__, 2));
}

$env = parse_ini_file(BASE_PATH . '/.env', false, INI_SCANNER_TYPED);
$host = $env['DB_MASTER_HOST'] ?? 'localhost';
$user = $env['DB_MASTER_USER'] ?? 'root';
$pass = $env['DB_MASTER_PASS'] ?? '';
$dbName = null;
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--db=')) {
        $dbName = substr($arg, 5);
    }
}

// Si no se indica, se usa el primer tenant activo (ya migrado) como fuente.
$masterName = $env['DB_MASTER_NAME'] ?? 'app_master';
$master = new PDO("mysql:host={$host};dbname={$masterName};charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
if ($dbName === null || $dbName === '') {
    $dbName = $master->query("SELECT dbname FROM tenants WHERE activo = 1 ORDER BY id LIMIT 1")->fetchColumn();
    if (!$dbName) {
        fwrite(STDERR, "No hay tenants activos. Indique --db=nombre_de_base.\n");
        exit(1);
    }
}

// La fuente tiene que estar migrada al ultimo numero; si no, el baseline
// saldria sin las tablas/columnas nuevas.
$ultima = 0;
foreach (glob(BASE_PATH . '/app/helpers/migrations/*.sql') as $file) {
    if (preg_match('/^(\d+)_/', basename($file), $m)) {
        $ultima = max($ultima, (int)$m[1]);
    }
}
$stmtVer = $master->prepare("SELECT schema_version FROM tenants WHERE dbname = ? LIMIT 1");
$stmtVer->execute([$dbName]);
$versionFuente = (int)$stmtVer->fetchColumn();
if ($versionFuente < $ultima) {
    fwrite(STDERR, "La base {$dbName} esta en schema_version {$versionFuente} y la ultima migracion es {$ultima}.\n");
    fwrite(STDERR, "Aplique las migraciones pendientes en ese tenant antes de regenerar el baseline.\n");
    exit(1);
}

$pdo = new PDO("mysql:host={$host};dbname={$dbName};charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

function splitSql(string $sql): array
{
    $out = [];
    $cur = '';
    $inS = false;
    $inD = false;
    $len = strlen($sql);
    for ($i = 0; $i < $len; $i++) {
        $c = $sql[$i];
        if ($c === "'" && !$inD) {
            if ($i + 1 < $len && $sql[$i + 1] === "'") { $cur .= "''"; $i++; }
            else { $inS = !$inS; $cur .= $c; }
        } elseif ($c === '"' && !$inS) {
            $inD = !$inD;
            $cur .= $c;
        } elseif ($c === ';' && !$inS && !$inD) {
            $t = trim($cur);
            if ($t !== '') $out[] = $t;
            $cur = '';
        } else {
            $cur .= $c;
        }
    }
    $t = trim($cur);
    if ($t !== '') $out[] = $t;
    return $out;
}

function sinDefiner(string $sql): string
{
    return preg_replace('/DEFINER=`[^`]+`@`[^`]+`\s*/', '', $sql) ?? $sql;
}

function limpiarCreate(string $sql): string
{
    $sql = preg_replace('/\sAUTO_INCREMENT=\d+/', '', $sql) ?? $sql;
    $sql = preg_replace('/^CREATE TABLE /', 'CREATE TABLE IF NOT EXISTS ', $sql) ?? $sql;
    return sinDefiner($sql);
}

$out = [];
$out[] = "/*";
$out[] = "  ============================================================";
$out[] = "  SCHEMA PARA TENANT - BASELINE COMPLETO";
$out[] = "  ============================================================";
$out[] = "  Generado desde {$dbName} con todas las migraciones aplicadas.";
$out[] = "  Incluye estructura, vistas, trigger y semillas base.";
$out[] = "  Un tenant nuevo queda en el ultimo schema_version y no necesita";
$out[] = "  correr las migraciones historicas.";
$out[] = "  ============================================================";
$out[] = "*/";
$out[] = "";
$out[] = "SET NAMES utf8mb4;";
$out[] = "SET FOREIGN_KEY_CHECKS = 0;";
$out[] = "SET time_zone = '-03:00';";
$out[] = "";

// Tablas
$tables = $pdo->query("SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_TYPE DESC, TABLE_NAME")->fetchAll();
foreach ($tables as $t) {
    if ($t['TABLE_TYPE'] !== 'BASE TABLE') continue;
    $row = $pdo->query("SHOW CREATE TABLE `{$t['TABLE_NAME']}`")->fetch();
    $out[] = "-- Tabla {$t['TABLE_NAME']}";
    $out[] = limpiarCreate($row['Create Table']) . ";";
    $out[] = "";
}

$out[] = "SET FOREIGN_KEY_CHECKS = 1;";
$out[] = "";

// Vistas
foreach ($tables as $t) {
    if ($t['TABLE_TYPE'] !== 'VIEW') continue;
    $row = $pdo->query("SHOW CREATE VIEW `{$t['TABLE_NAME']}`")->fetch();
    $sql = sinDefiner($row['Create View']);
    $sql = preg_replace('/^CREATE /', 'CREATE OR REPLACE ', $sql) ?? $sql;
    $out[] = "-- Vista {$t['TABLE_NAME']}";
    $out[] = $sql . ";";
    $out[] = "";
}

// Trigger
$triggers = $pdo->query("SHOW TRIGGERS")->fetchAll();
foreach ($triggers as $tr) {
    $row = $pdo->query("SHOW CREATE TRIGGER `{$tr['Trigger']}`")->fetch();
    $sql = $row['SQL Original Statement'] ?? $row['Create Trigger'] ?? '';
    if ($sql === '') continue;
    $sql = sinDefiner($sql);
    $out[] = "DROP TRIGGER IF EXISTS `{$tr['Trigger']}`;";
    $out[] = $sql . ";";
    $out[] = "";
}

// ==================================================================
// SEMILLAS
// ==================================================================
$out[] = "-- ======================================================";
$out[] = "-- SEMILLAS BASE";
$out[] = "-- ======================================================";
$out[] = "";

$semillas = [];

// Monedas
$semillas[] = "INSERT IGNORE INTO `monedas` (`id_moned`,`nombre`,`simbolo`,`codigo_iso`,`afip_codigo`,`decimales`,`activo`) VALUES
(4,'Peso Argentino','$','ARS','PES',2,1),
(5,'Dolar','U$D','USD','DOL',2,1),
(6,'Euro','€','EUR','060',2,1);";

// Categorias de MP
$semillas[] = "INSERT IGNORE INTO `categorias_mp_id` (`id_categoria`,`categoria_nombre`,`activo`) VALUES
(1,'Alimenticia',1),(2,'Metalmecanica',1),(3,'Agroindustria',1),(4,'Ferreteria',1);";

// Unidades de medida
$semillas[] = "INSERT IGNORE INTO `unidad_medida` (`id_medida`,`nombre`,`detalle`,`activo`) VALUES
(1,'Unidad','Producto que se maneja en unidad sin decimales',1),
(2,'Kg','Producto que se maneja en kilos, con decimales',1),
(3,'L','Producto que se maneja en litros, con decimales',1),
(4,'M','Producto que se maneja en metros, con decimales',1),
(5,'mm','Producto que se mide en mm (1000 mm = 1 M)',1);";

// Cliente ocasional
$semillas[] = "INSERT IGNORE INTO `clientes` (`id`,`razon_social`,`cuit`,`email`,`telefono`,`direccion`,`contacto`,`es_distribuidor`,`activo`,`localidad`)
VALUES (9999,'CLIENTE OCASIONAL',NULL,'soporte@dmtech.com.ar',NULL,NULL,NULL,'No',1,'-');";

// Configuracion monetaria
$semillas[] = "INSERT IGNORE INTO `configuracion_monetaria` (`id`,`fuente_interna`,`fuente_fiscal`,`lado`,`refresco_minutos`,`permitir_override`)
VALUES (1,'BLUE','OFICIAL','VENTA',15,1);";

// Numeradores base del circuito de ventas
$semillas[] = "INSERT IGNORE INTO `numeradores` (`tipo`,`ultimo_numero`,`incremento`,`prefijo`) VALUES
('REMITO',0,1,'R-'),
('PRESUPUESTO',0,1,'PR-'),
('NOTA_PEDIDO',0,1,'NP-'),
('DEVOLUCION',0,1,'DEV-'),
('TRANSFERENCIA',0,1,'TR-'),
('ORDEN_PAGO',0,1,'OP-'),
('ORDEN_PRODUCCION',0,1,'PROD-'),
('COBRANZA',0,1,'COB-');";

// Punto de venta inicial (configurable en Facturacion -> Configuracion fiscal)
$semillas[] = "INSERT IGNORE INTO `puntos_venta` (`numero`,`descripcion`,`tipo`,`activo`) VALUES
(1,'Punto de venta 1 (configurar en Facturacion)','ELECTRONICO',1);";

// Extraer INSERT de migraciones para tablas de catalogo/semilla.
$whitelist = [
    'cuentas_contables', 'impuestos', 'numeradores', 'depositos', 'listas_precios',
    'categorias_gastos_ingresos', 'configuraciones', 'email_templates',
    'tipos_comprobante', 'condiciones_iva', 'tipos_documento', 'alicuotas_iva',
    'tributos_afip', 'jurisdicciones', 'regimenes_retencion', 'act_bd',
];

$migDir = BASE_PATH . '/app/helpers/migrations';
$migFiles = glob($migDir . '/*.sql');
sort($migFiles);
foreach ($migFiles as $file) {
    $num = (int)basename($file);
    if ($num < 3) continue;
    foreach (splitSql(file_get_contents($file)) as $stmt) {
        if (!preg_match('/\bINSERT\b/i', $stmt)) continue;
        if (!preg_match('/\bINTO\s+`?([a-zA-Z0-9_]+)`?/i', $stmt, $m)) continue;
        $tabla = $m[1];
        if (!in_array($tabla, $whitelist, true)) continue;
        // No incluir inserts que dependan de datos existentes.
        if (preg_match('/\bSELECT\b/i', $stmt) && !in_array($tabla, ['cuentas_contables', 'depositos', 'listas_precios', 'impuestos', 'tipos_comprobante', 'condiciones_iva', 'alicuotas_iva', 'tributos_afip', 'jurisdicciones'], true)) {
            continue;
        }
        $stmt = preg_replace('/\bINSERT\s+INTO\b/i', 'INSERT IGNORE INTO', $stmt) ?? $stmt;
        $stmt = preg_replace('/\bINSERT\s+IGNORE\s+INTO\b/i', 'INSERT IGNORE INTO', $stmt) ?? $stmt;
        // Quitar comentarios iniciales que puedan confundir al splitter.
        $stmt = preg_replace('/^(?:--[^\n]*\n)+\s*/m', '', $stmt) ?? $stmt;
        $semillas[] = rtrim($stmt, ';') . ';';
    }
}

// Mapear codigo AFIP de IVA por porcentaje.
$semillas[] = "UPDATE `impuestos` SET `tipo`='IVA', `codigo_afip_iva` = CASE
  WHEN `porcentaje` = 21.00 THEN 5
  WHEN `porcentaje` = 10.50 THEN 4
  WHEN `porcentaje` = 27.00 THEN 6
  WHEN `porcentaje` = 5.00 THEN 8
  WHEN `porcentaje` = 2.50 THEN 9
  WHEN `porcentaje` = 0.00 THEN 3
  ELSE `codigo_afip_iva` END
WHERE `tipo` = 'IVA' OR `tipo` IS NULL;";

foreach (array_unique($semillas) as $s) {
    $out[] = $s;
    $out[] = "";
}

$out[] = "SET FOREIGN_KEY_CHECKS = 1;";
$out[] = "";

$contenido = implode("\n", $out);
$destino = BASE_PATH . '/app/helpers/squemadb/tenant_schema.sql';
file_put_contents($destino, $contenido);
echo 'Generado: ' . $destino . ' (' . strlen($contenido) . " bytes)\n";
