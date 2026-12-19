<?php
/**
 * Guardia de escaping de vistas (heuristica, sin dependencias).
 * Uso: php app/helpers/check_escaping.php
 *
 * Detecta salidas <?= ... ?> de datos simples en HTML que no pasan por e(),
 * htmlspecialchars(), js() ni otro formateador seguro. No reemplaza la
 * revision manual de expresiones complejas ni de JavaScript.
 */
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__, 2));
}

$views = BASE_PATH . '/app/views';
$safe = [
    'e(', 'js(', 'htmlspecialchars(', 'htmlentities(', 'number_format(', 'date(',
    'count(', 'sizeof(', 'intval(', 'floatval(', 'json_encode(', 'urlencode(',
    'rawurlencode(', 'Csrf::generate', 'BASE_URL', 'APP_NAME', '(int)', '(float)',
    'str_pad(', 'nl2br(e(', 'nl2br(htmlspecialchars(',
    'money(', 'money_both(', 'fx(', 'moneda_simbolo(', 'moneda_label(', 'Dinero::',
];

function checkScriptIntervals(string $src): array
{
    $intervals = [];
    if (preg_match_all('/<script\b[^>]*>/i', $src, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $open) {
            $start = $open[1] + strlen($open[0]);
            $end = stripos($src, '</script>', $start);
            if ($end === false) {
                $end = strlen($src);
            }
            $intervals[] = [$start, $end];
        }
    }
    return $intervals;
}

function checkInIntervals(int $pos, array $intervals): bool
{
    foreach ($intervals as [$start, $end]) {
        if ($pos >= $start && $pos < $end) {
            return true;
        }
    }
    return false;
}

$files = 0;
$findings = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($views));
foreach ($iterator as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }
    $files++;
    $path = $file->getPathname();
    $src = file_get_contents($path);
    $intervals = checkScriptIntervals($src);

    if (!preg_match_all('/<\?=\s*(.*?)\s*\?>/s', $src, $matches, PREG_OFFSET_CAPTURE)) {
        continue;
    }

    foreach ($matches[1] as $index => $capture) {
        $expr = trim($capture[0]);
        if ($expr === '' || strpos($expr, '$') === false) {
            continue;
        }
        $alreadySafe = false;
        foreach ($safe as $marker) {
            if (strpos($expr, $marker) !== false) {
                $alreadySafe = true;
                break;
            }
        }
        if ($alreadySafe) {
            continue;
        }
        // Solo accesos simples: los ternarios/concatenaciones requieren revision manual.
        if (!preg_match('/^\$[A-Za-z_][A-Za-z0-9_]*(?:\[[^\]]+\]|->[A-Za-z_][A-Za-z0-9_]*)*$/', $expr)) {
            continue;
        }
        $offset = $matches[0][$index][1];
        if (checkInIntervals($offset, $intervals)) {
            continue;
        }
        // Unica excepcion documentada: HTML estatico usado a proposito.
        if (str_contains($expr, 'op[4]')) {
            continue;
        }
        $line = substr_count(substr($src, 0, $offset), "\n") + 1;
        $findings[] = str_replace(BASE_PATH . '/', '', $path) . ':' . $line . ' -> ' . $expr;
    }
}

echo 'Vistas revisadas: ' . $files . PHP_EOL;
if ($findings === []) {
    echo 'OK: no hay salidas simples sin escapar.' . PHP_EOL;
    exit(0);
}
echo 'Hallazgos (' . count($findings) . '):' . PHP_EOL;
foreach ($findings as $finding) {
    echo '  ' . $finding . PHP_EOL;
}
exit(1);
