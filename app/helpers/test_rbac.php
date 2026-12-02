<?php
/**
 * Guardia de autorizacion (sin DB): catalogo de permisos + mapeo de rutas.
 *
 * Uso: php app/helpers/test_rbac.php
 *
 * No reemplaza una prueba HTTP con cada rol real, pero detecta los errores que
 * ya sufrimos: controlador sin mapeo, accion inexistente, permiso de menu roto,
 * modulo solo-admin filtrado a roles comunes y acciones mutantes permitidas a
 * VISITOR.
 */
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__, 2));
}

require_once BASE_PATH . '/app/core/Access.php';

$catalogo = require BASE_PATH . '/app/config/permisos.php';
$modulos = $catalogo['modulos'];
$controladores = $catalogo['controladores'];
$controladoresMetodos = $catalogo['controladores_metodos'];
$accionesMetodo = $catalogo['acciones_metodo'];
$defaults = $catalogo['defaults'];
$errores = [];

function rbacRutaValida(array $catalogo, string $permiso): bool
{
    [$modulo, $accion] = array_pad(explode('.', $permiso, 2), 2, '');
    return $modulo !== ''
        && isset($catalogo['modulos'][$modulo]['acciones'][$accion]);
}

function rbacPermisosRol(array $catalogo, string $rol): array
{
    $out = [];
    foreach (($catalogo['defaults'][$rol] ?? []) as $modulo => $acciones) {
        foreach ((array)$acciones as $accion) {
            $out[] = $modulo . '.' . $accion;
        }
    }
    return $out;
}

// 1) Referencias del catalogo.
foreach ($controladores as $controlador => $modulo) {
    if (!isset($modulos[$modulo])) {
        $errores[] = "Controlador {$controlador} apunta al modulo inexistente {$modulo}.";
    }
}
foreach ($controladoresMetodos as $controlador => $metodos) {
    foreach ($metodos as $metodo => $modulo) {
        if (!isset($modulos[$modulo])) {
            $errores[] = "{$controlador}::{$metodo} apunta al modulo inexistente {$modulo}.";
        }
    }
}
foreach ($catalogo['menu'] as $grupo) {
    foreach (($grupo['items'] ?? []) as $item) {
        if (isset($item['permiso']) && !rbacRutaValida($catalogo, $item['permiso'])) {
            $errores[] = "Menu '{$item['label']}' usa un permiso inexistente: {$item['permiso']}.";
        }
    }
}
foreach ($defaults as $rol => $modulosRol) {
    foreach ($modulosRol as $modulo => $acciones) {
        if (!isset($modulos[$modulo])) {
            $errores[] = "Default de {$rol} usa modulo inexistente {$modulo}.";
            continue;
        }
        foreach ((array)$acciones as $accion) {
            if (!isset($modulos[$modulo]['acciones'][$accion])) {
                $errores[] = "Default de {$rol} usa accion inexistente {$modulo}.{$accion}.";
            }
            if (!empty($modulos[$modulo]['solo_admin']) && $rol !== 'ADMIN') {
                $errores[] = "Modulo solo-admin {$modulo} aparece en defaults de {$rol}.";
            }
        }
    }
}

// 2) Todos los controladores de negocio deben estar mapeados.
$exentos = ['AuthController', 'HomeController', 'PerfilController', 'AdminController', 'UsersController'];
$metodosMutantes = [
    'store', 'update', 'delete', 'create', 'guardar', 'save', 'import', 'importar',
    'subir', 'aprobar', 'anular', 'cancelar', 'eliminar', 'activar', 'inactivar',
    'reactivar', 'confirmar', 'confirmarentrega', 'revertirentrega', 'pagar',
    'registrarpago', 'depositar', 'endosar', 'rechazar', 'reservar', 'liberar',
    'iniciarproceso', 'moverproceso', 'finalizarproceso', 'finalizarproduccion',
    'cancelarproduccion', 'addavance', 'generarproduccion', 'creardesdenp',
];
$controladoresDir = BASE_PATH . '/app/controllers';
$archivos = glob($controladoresDir . '/*.php') ?: [];
$metodosRevisados = 0;

foreach ($archivos as $archivo) {
    $controlador = basename($archivo, '.php');
    if (in_array($controlador, $exentos, true)) {
        continue;
    }

    $src = file_get_contents($archivo);
    if ($src === false) {
        $errores[] = "No se pudo leer {$archivo}.";
        continue;
    }

    if (!isset($controladores[$controlador]) && !isset($controladoresMetodos[$controlador])) {
        $errores[] = "{$controlador} no tiene mapeo en controladores/controladores_metodos.";
    }

    preg_match_all('/public\s+function\s+([A-Za-z_][A-Za-z0-9_]*)\s*\(/', $src, $matches);
    foreach ($matches[1] as $metodo) {
        if (str_starts_with($metodo, '__')) {
            continue;
        }
        $metodosRevisados++;

        $modulo = $controladoresMetodos[$controlador][$metodo]
            ?? $controladores[$controlador]
            ?? null;
        if ($modulo === null || !isset($modulos[$modulo])) {
            $errores[] = "{$controlador}::{$metodo} no tiene modulo/permiso valido.";
            continue;
        }

        $accion = Access::accionDeMetodo($metodo, $controlador);
        if (!isset($modulos[$modulo]['acciones'][$accion])) {
            $errores[] = "{$controlador}::{$metodo} deriva a {$modulo}.{$accion}, que no existe.";
        }

        if (in_array(strtolower($metodo), $metodosMutantes, true) && $accion === 'ver') {
            $errores[] = "{$controlador}::{$metodo} es mutante pero quedo mapeado a ver.";
        }
    }
}

// 3) Pruebas de la politica por rol (sin DB, usando los defaults del catalogo).
$ref = new ReflectionClass('Access');
$propRol = $ref->getProperty('rol');
$propPermisos = $ref->getProperty('permisos');
$propRol->setAccessible(true);
$propPermisos->setAccessible(true);

$probarRol = function (string $rol) use ($catalogo, $propRol, $propPermisos): void {
    $propRol->setValue(null, $rol);
    $propPermisos->setValue(null, rbacPermisosRol($catalogo, $rol));
};

$checks = [
    ['VISITOR', 'remitossalida.ver', true],
    ['VISITOR', 'remitossalida.crear', false],
    ['VISITOR', 'empresa.editar', false],
    ['VISITOR', 'usuarios.ver', false],
    ['VISITOR', 'adjuntos.ver', true],
    ['USUARIO', 'remitossalida.crear', true],
    ['USUARIO', 'cobros.crear', false],
    ['USUARIO', 'usuarios.ver', false],
    ['GERENTE_FINANCIERO', 'cobros.crear', true],
    ['GERENTE_FINANCIERO', 'remitossalida.crear', false],
    ['ADMIN', 'usuarios.crear', true],
    ['ADMIN', 'roles.eliminar', true],
    ['SUPERADMIN', 'roles.eliminar', true],
];
foreach ($checks as [$rol, $permiso, $esperado]) {
    $probarRol($rol);
    $actual = Access::puede($permiso);
    if ($actual !== $esperado) {
        $errores[] = "Politica {$rol}: {$permiso} esperado " . ($esperado ? 'true' : 'false')
            . ', obtenido ' . ($actual ? 'true' : 'false') . '.';
    }
}

$probarRol('VISITOR');
$rutas = [
    ['RemitossalidaController', 'index', true],
    ['RemitossalidaController', 'create', false],
    ['EmpresaController', 'users', false],
    ['AdjuntosController', 'descargar', true],
];
foreach ($rutas as [$controlador, $metodo, $esperado]) {
    $actual = Access::permitidoParaRuta($controlador, $metodo);
    if ($actual !== $esperado) {
        $errores[] = "Ruta {$controlador}::{$metodo} para VISITOR esperado "
            . ($esperado ? 'true' : 'false') . ', obtenido ' . ($actual ? 'true' : 'false') . '.';
    }
}

$probarRol('USUARIO');
if (!Access::permitidoParaRuta('RemitossalidaController', 'create')) {
    $errores[] = 'USUARIO deberia poder crear remitos.';
}
if (Access::permitidoParaRuta('CobrosController', 'create')) {
    $errores[] = 'USUARIO no deberia poder crear cobros.';
}

$propRol->setValue(null, '');
$propPermisos->setValue(null, []);

echo 'Controladores revisados: ' . count($archivos) . PHP_EOL;
echo 'Metodos revisados: ' . $metodosRevisados . PHP_EOL;
if ($errores === []) {
    echo 'OK: RBAC consistente para los permisos por defecto.' . PHP_EOL;
    exit(0);
}
echo 'Hallazgos (' . count($errores) . '):' . PHP_EOL;
foreach ($errores as $error) {
    echo '  - ' . $error . PHP_EOL;
}
exit(1);
