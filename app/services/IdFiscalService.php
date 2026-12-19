<?php
require_once BASE_PATH . '/app/core/Database.php';
require_once BASE_PATH . '/app/helpers/Fiscal.php';

/**
 * Consulta de padron fiscal argentino mediante API IDFiscal (idfiscal.com).
 * La API key se lee de la variable de entorno IDFISCALAPI (.env).
 * Los datos se cachean en la tabla local padron_consultas por 7 dias.
 */
final class IdFiscalService
{
    private PDO $db;
    private ?string $apiKey;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance();
        $key = function_exists('env') ? env('IDFISCALAPI') : getenv('IDFISCALAPI');
        if (is_string($key)) {
            // Algunos .env guardados con codificacion mixta traen caracteres no ASCII alrededor de la key.
            $key = preg_replace('/[^\x20-\x7E]/', '', trim($key));
            $key = trim((string)$key, " \t\n\r\0\x0B\"'");
        }
        $this->apiKey = is_string($key) && trim($key) !== '' ? trim($key) : null;
    }

    public function configurado(): bool
    {
        return $this->apiKey !== null;
    }

    /**
     * @return array{ok:bool,error?:string,data?:array,cache?:bool}
     */
    public function consultarCuit(string $cuit, bool $forzar = false): array
    {
        $cuit = Fiscal::normalizarNumero($cuit);
        if (!Fiscal::validarCuit($cuit)) {
            return ['ok' => false, 'error' => 'El CUIT/CUIL no es válido (verifique los 11 dígitos y el dígito verificador).'];
        }

        $cache = $this->leerCache($cuit, $forzar);
        if ($cache !== null) {
            return ['ok' => true, 'data' => $cache, 'cache' => true];
        }

        if (!$this->configurado()) {
            return ['ok' => false, 'error' => 'La API de consulta IDFiscal no está configurada (falta IDFISCALAPI en .env).'];
        }
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'La extensión PHP cURL no está disponible.'];
        }

        $url = 'https://idfiscal.com/v1/ar/cuit/' . $cuit;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER => [
                'X-API-Key: ' . $this->apiKey,
                'Accept: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'ERP-Fiscal/1.0',
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false) {
            $stale = $this->leerCacheVencida($cuit);
            if ($stale !== null) {
                $stale['aviso'] = 'No se pudo consultar IDFiscal; se muestran datos cacheados.';
                return ['ok' => true, 'data' => $stale, 'cache' => true];
            }
            return ['ok' => false, 'error' => 'No se pudo conectar con IDFiscal: ' . $err];
        }

        if ($status === 404) {
            return ['ok' => false, 'error' => 'El CUIT no está en el padrón de ARCA según IDFiscal.'];
        }
        if ($status === 400) {
            return ['ok' => false, 'error' => 'IDFiscal rechazó el CUIT como inválido.'];
        }
        if ($status === 401 || $status === 403) {
            return ['ok' => false, 'error' => 'La API key de IDFiscal no es válida o no está autorizada.'];
        }
        if ($status === 429) {
            return ['ok' => false, 'error' => 'Se alcanzó el límite de consultas de IDFiscal. Intente más tarde.'];
        }
        if ($status !== 200) {
            $stale = $this->leerCacheVencida($cuit);
            if ($stale !== null) {
                $stale['aviso'] = 'IDFiscal respondió ' . $status . '; se muestran datos cacheados.';
                return ['ok' => true, 'data' => $stale, 'cache' => true];
            }
            return ['ok' => false, 'error' => 'IDFiscal respondió HTTP ' . $status . ': ' . substr(strip_tags((string)$body), 0, 200)];
        }

        $json = json_decode((string)$body, true);
        if (!is_array($json) || empty($json['cuit'])) {
            return ['ok' => false, 'error' => 'Respuesta inválida de IDFiscal.'];
        }

        $data = $this->mapear($json);
        $this->guardarCache($cuit, $json, $data);
        return ['ok' => true, 'data' => $data, 'cache' => false];
    }

    private function mapear(array $j): array
    {
        $cuit = Fiscal::normalizarNumero((string)($j['cuit'] ?? ''));
        $condicionApi = strtoupper((string)($j['condicion_iva'] ?? ''));
        $mono = strtoupper((string)($j['monotributo'] ?? ''));
        $iva = strtoupper((string)($j['iva'] ?? ''));

        $condicionId = match ($condicionApi) {
            'RESPONSABLE_INSCRIPTO' => Fiscal::COND_RI,
            'MONOTRIBUTO' => Fiscal::COND_MONOTRIBUTO,
            'EXENTO' => Fiscal::COND_EXENTO,
            'NO_ALCANZADO' => Fiscal::COND_NO_ALCANZADO,
            'NO_INSCRIPTO' => Fiscal::COND_CONSUMIDOR_FINAL,
            default => null,
        };
        if ($condicionId === null) {
            if (in_array($mono, ['AL', 'AV'], true)) { $condicionId = Fiscal::COND_MONOTRIBUTO_SOCIAL; }
            elseif (in_array($mono, ['AT', 'BT'], true)) { $condicionId = Fiscal::COND_MONOTRIBUTO_PROMOVIDO; }
            elseif ($mono !== '' && $mono !== 'NI') { $condicionId = Fiscal::COND_MONOTRIBUTO; }
            elseif ($iva === 'EX') { $condicionId = Fiscal::COND_EXENTO; }
            elseif ($iva === 'NA' || $iva === 'AN' || $iva === 'XN') { $condicionId = Fiscal::COND_NO_ALCANZADO; }
            else { $condicionId = Fiscal::COND_CONSUMIDOR_FINAL; }
        }
        $tipoDoc = in_array(substr($cuit, 0, 2), ['20', '23', '24', '27'], true) ? 86 : 80;

        return [
            'cuit' => $cuit,
            'denominacion' => trim((string)($j['denominacion'] ?? '')),
            'tipo_persona' => (string)($j['tipo_persona'] ?? ''),
            'condicion_iva' => $condicionApi,
            'condicion_iva_id' => $condicionId,
            'condicion_iva_nombre' => Fiscal::nombreCondicion($condicionId),
            'tipo_documento' => $tipoDoc,
            'numero_documento' => $cuit,
            'iva' => $iva,
            'ganancias' => (string)($j['ganancias'] ?? ''),
            'monotributo' => $mono,
            'actividad_monotributo' => (string)($j['actividad_monotributo'] ?? ''),
            'integrante_sociedad' => !empty($j['integrante_sociedad']),
            'empleador' => !empty($j['empleador']),
            'fuente' => 'IDFISCAL',
            'consultado_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function leerCache(string $cuit, bool $forzar): ?array
    {
        if ($forzar) { return null; }
        try {
            $stmt = $this->db->prepare("SELECT payload_json, expires_at FROM padron_consultas WHERE cuit = ?");
            $stmt->execute([$cuit]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) { return null; }
            if (!empty($row['expires_at']) && strtotime((string)$row['expires_at']) < time()) {
                return null;
            }
            $data = json_decode((string)$row['payload_json'], true);
            return is_array($data) ? $data : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    private function leerCacheVencida(string $cuit): ?array
    {
        try {
            $stmt = $this->db->prepare("SELECT payload_json FROM padron_consultas WHERE cuit = ?");
            $stmt->execute([$cuit]);
            $json = $stmt->fetchColumn();
            if (!$json) { return null; }
            $data = json_decode((string)$json, true);
            return is_array($data) ? $data : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    private function guardarCache(string $cuit, array $raw, array $mapeado): void
    {
        try {
            $this->db->prepare("
                INSERT INTO padron_consultas (cuit, fuente, payload_json, consultado_at, expires_at)
                VALUES (?, 'IDFISCAL', ?, NOW(), DATE_ADD(NOW(), INTERVAL 7 DAY))
                ON DUPLICATE KEY UPDATE fuente = 'IDFISCAL', payload_json = VALUES(payload_json),
                    consultado_at = NOW(), expires_at = DATE_ADD(NOW(), INTERVAL 7 DAY)
            ")->execute([$cuit, json_encode($mapeado, JSON_UNESCAPED_UNICODE)]);
        } catch (Throwable $e) {
            // Si no existe la tabla de cache, la consulta igual funciona.
        }
    }
}
