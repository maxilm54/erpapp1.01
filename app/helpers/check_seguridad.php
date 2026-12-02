<?php
/**
 * Guardia de configuracion de seguridad (sin DB).
 * Uso: php app/helpers/check_seguridad.php
 *
 * Verifica que sigan existiendo las defensas de despliegue que costaron
 * cerrar en Fase 0: headers, archivos privados y exclusiones de git.
 */
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__, 2));
}

$errores = [];
$base = BASE_PATH;

$htaccess = $base . '/public/.htaccess';
if (!is_file($htaccess)) {
    $errores[] = 'Falta public/.htaccess.';
} else {
    $src = file_get_contents($htaccess) ?: '';
    $requeridos = [
        'Content-Security-Policy',
        'Strict-Transport-Security',
        'X-Content-Type-Options',
        'X-Frame-Options',
        'Referrer-Policy',
        'Permissions-Policy',
    ];
    foreach ($requeridos as $header) {
        if (!str_contains($src, $header)) {
            $errores[] = "public/.htaccess no define {$header}.";
        }
    }
    if (!preg_match('/X-Content-Type-Options\s+"?nosniff"?/i', $src)) {
        $errores[] = 'public/.htaccess no fija X-Content-Type-Options: nosniff.';
    }
    if (!str_contains($src, "script-src 'self'")) {
        $errores[] = 'La CSP no restringe script-src a self/CDN esperados.';
    }
}

$storageHtaccess = $base . '/storage/.htaccess';
if (!is_file($storageHtaccess)) {
    $errores[] = 'Falta storage/.htaccess.';
} else {
    $src = file_get_contents($storageHtaccess) ?: '';
    if (!preg_match('/Require\s+all\s+denied/i', $src)) {
        $errores[] = 'storage/.htaccess no bloquea el acceso HTTP.';
    }
}

$gitignore = $base . '/.gitignore';
if (!is_file($gitignore)) {
    $errores[] = 'Falta .gitignore.';
} else {
    $src = file_get_contents($gitignore) ?: '';
    foreach (['.env', 'public/error_log', 'public/uploads', 'storage'] as $patron) {
        if (!str_contains($src, $patron)) {
            $errores[] = ".gitignore no excluye {$patron}.";
        }
    }
}

// Archivos que no deben estar trackeados en el repo.
$salida = [];
$rc = 0;
exec('git -C ' . escapeshellarg($base) . ' ls-files', $salida, $rc);
if ($rc === 0 && $salida !== []) {
    foreach ($salida as $archivo) {
        $archivo = str_replace('\\', '/', $archivo);
        if ($archivo === '.env'
            || preg_match('#(^|/)error_log$#', $archivo)
            || preg_match('#^public/uploads/#', $archivo)
            || preg_match('#^storage/(?!\.htaccess$)#', $archivo)) {
            $errores[] = "Archivo sensible trackeado en git: {$archivo}.";
        }
    }
}

echo 'Checks: htaccess=' . (is_file($htaccess) ? 'ok' : 'falta')
    . ' storage=' . (is_file($storageHtaccess) ? 'ok' : 'falta')
    . ' gitignore=' . (is_file($gitignore) ? 'ok' : 'falta') . PHP_EOL;

if ($errores === []) {
    echo 'OK: configuracion de seguridad de despliegue presente.' . PHP_EOL;
    exit(0);
}
echo 'Hallazgos (' . count($errores) . '):' . PHP_EOL;
foreach ($errores as $error) {
    echo '  - ' . $error . PHP_EOL;
}
exit(1);
