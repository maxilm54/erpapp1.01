<?php
/**
 * Migracion de datos: des-escapar HTML en clientes y proveedores.
 *
 * El ABM guardaba los campos con htmlspecialchars() en la entrada, asi que
 * en la base quedaron entidades (&amp;, &#039;, &quot;, etc.). Ahora la
 * entrada se guarda tal cual y se escapa al mostrarla con e(). Este script
 * hace UNA pasada de html_entity_decode para dejar los datos consistentes.
 *
 * IMPORTANTE: hacer backup de la base antes de correrlo.
 *
 * Uso:
 *   php app/helpers/migrar_entidades_clientes.php --dry-run
 *   php app/helpers/migrar_entidades_clientes.php --tenant=2
 *   php app/helpers/migrar_entidades_clientes.php
 *
 * Sin --tenant recorre todos los tenants activos.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$BASE_PATH = dirname(dirname(__DIR__));
if (!defined('BASE_PATH')) {
    define('BASE_PATH', $BASE_PATH);
}

require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/vendor/autoload.php';
require_once BASE_PATH . '/app/core/Database.php';
require_once BASE_PATH . '/app/core/Model.php';
require_once BASE_PATH . '/app/models/Tenant.php';

$tenantId = null;
$dryRun   = false;

foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--help' || $arg === '-h') {
        echo "Uso: php app/helpers/migrar_entidades_clientes.php [--tenant=ID] [--dry-run]\n";
        exit(0);
    }
    if ($arg === '--dry-run') {
        $dryRun = true;
    } elseif (str_starts_with($arg, '--tenant=')) {
        $tenantId = (int)substr($arg, 9);
    } else {
        fwrite(STDERR, "Opcion desconocida: {$arg}\n");
        exit(1);
    }
}

/** Campos que se guardaban con htmlspecialchars() en la entrada. */
$tablas = [
    'clientes' => [
        'razon_social', 'cuit', 'telefono', 'localidad', 'direccion',
        'contacto', 'es_distribuidor', 'nomenclador',
        'observaciones_gral', 'obs_financieras',
    ],
    'proveedores' => [
        'razon_social', 'cuit', 'telefono', 'contacto', 'rubro',
        'localidad', 'direccion',
    ],
];

$tenantModel = new Tenant();
$tenants = $tenantModel->getActives();

if ($tenantId !== null) {
    $tenants = array_values(array_filter(
        $tenants,
        fn(array $t): bool => (int)$t['id'] === $tenantId
    ));
    if (!$tenants) {
        fwrite(STDERR, "No existe un tenant activo con id {$tenantId}.\n");
        exit(1);
    }
}

$totalFilas = 0;
$totalCambios = 0;

foreach ($tenants as $t) {
    echo "\n== {$t['nombre']} ({$t['dbname']}) ==\n";

    try {
        Database::connectTenant((string)$t['dbname'], (string)($t['host'] ?? 'localhost'));
        $pdo = Database::getInstance();
    } catch (Throwable $e) {
        echo "  ERROR de conexion: {$e->getMessage()}\n";
        continue;
    }

    foreach ($tablas as $tabla => $campos) {
        $columnas = '`' . implode('`, `', $campos) . '`';

        try {
            $filas = $pdo->query("SELECT id, {$columnas} FROM `{$tabla}`")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            echo "  {$tabla}: no se pudo leer ({$e->getMessage()})\n";
            continue;
        }

        $cambiosTabla = 0;

        foreach ($filas as $fila) {
            $cambios = [];
            foreach ($campos as $campo) {
                $viejo = (string)($fila[$campo] ?? '');
                if ($viejo === '') {
                    continue;
                }
                $nuevo = html_entity_decode($viejo, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if ($nuevo !== $viejo) {
                    $cambios[$campo] = $nuevo;
                }
            }

            if (!$cambios) {
                continue;
            }

            $cambiosTabla++;
            $totalCambios++;

            $detalle = [];
            foreach ($cambios as $campo => $nuevo) {
                $detalle[] = sprintf(
                    "%s: '%s' -> '%s'",
                    $campo,
                    substr((string)$fila[$campo], 0, 60),
                    substr($nuevo, 0, 60)
                );
            }
            echo "  [{$tabla}#{$fila['id']}] " . implode(' | ', $detalle) . "\n";

            if ($dryRun) {
                continue;
            }

            $sets = implode(', ', array_map(
                fn(string $c): string => "`{$c}` = :{$c}",
                array_keys($cambios)
            ));
            $stmt = $pdo->prepare("UPDATE `{$tabla}` SET {$sets} WHERE id = :id");
            $stmt->execute($cambios + ['id' => $fila['id']]);
        }

        $totalFilas += count($filas);
        echo "  {$tabla}: " . count($filas) . " filas, {$cambiosTabla} con entidades\n";
    }
}

Database::disconnectTenant();

echo "\nTotal: {$totalFilas} filas revisadas, {$totalCambios} actualizadas"
    . ($dryRun ? ' (dry-run: no se guardo nada)' : '') . ".\n";
