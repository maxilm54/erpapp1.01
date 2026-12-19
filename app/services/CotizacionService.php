<?php
require_once BASE_PATH . '/app/core/Database.php';
require_once BASE_PATH . '/app/helpers/Dinero.php';

/**
 * Cotizacion del dolar con MonedAPI (https://monedapi.ar/docs).
 *
 * Reglas:
 *  - Documentos internos: BLUE / VENTA por defecto.
 *  - Comprobantes fiscales: OFICIAL / VENTA por defecto (el que acepta ARCA).
 *  - Se guarda una fila por dia/fuente/lado en `cotizaciones`.
 *  - Si la API falla, se usa la ultima cotizacion valida (<= 24 h) y se marca
 *    origen_dato = CACHE. Nunca se inventa un valor.
 */
final class CotizacionService
{
    private const API_BASE = 'https://monedapi.ar/api/v2';
    private const TIMEOUT = 8;
    private const MAX_CACHE_HORAS = 24;

    private PDO $db;
    /** @var array<string,array> */
    private static array $memoria = [];

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    /**
     * Configuracion monetaria del tenant. Si la tabla no existe todavia,
     * devuelve los defaults del sistema.
     */
    public function config(): array
    {
        $default = [
            'fuente_interna'    => 'BLUE',
            'fuente_fiscal'     => 'OFICIAL',
            'lado'              => 'VENTA',
            'refresco_minutos'  => 15,
            'permitir_override' => 1,
        ];

        try {
            $row = $this->db->query("SELECT * FROM configuracion_monetaria WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return array_merge($default, array_filter($row, static fn($v) => $v !== null));
            }
        } catch (Throwable $e) {
            // Tabla aun no migrada: seguir con defaults.
        }

        return $default;
    }

    /**
     * Ultimas cotizaciones guardadas para el modal informativo de los
     * formularios (PR, NP, OC, remito manual).
     */
    public function recientes(int $limit = 15): array
    {
        $limit = max(1, min(50, $limit));
        try {
            return $this->db->query(
                "SELECT fecha, hora, fuente, lado, compra, venta, valor_usado, origen_dato, obtenido_at
                 FROM cotizaciones
                 ORDER BY fecha DESC, hora DESC
                 LIMIT " . $limit
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Cotizacion actual. Devuelve:
     * ['id','fecha','hora','fuente','lado','compra','venta','valor','origen_dato','actualizado_api_at']
     */
    public function actual(?string $fuente = null, ?string $lado = null): array
    {
        $cfg    = $this->config();
        $fuente = strtoupper($fuente ?: $cfg['fuente_interna']);
        $lado   = strtoupper($lado ?: $cfg['lado']);
        $hoy    = date('Y-m-d');

        $guardada = $this->leerDelDia($hoy, $fuente, $lado);
        if ($guardada && !$this->estaVencida($guardada, (int)$cfg['refresco_minutos'])) {
            return $this->normalizarFila($guardada);
        }

        $clave = $fuente . '|' . $lado . '|' . $hoy;
        if (isset(self::$memoria[$clave])) {
            return self::$memoria[$clave];
        }

        try {
            $payload = $this->fetch('/usd/' . strtolower($fuente));
            $valor = $this->elegirValor($payload, $lado);
            if ($valor === null) {
                throw new RuntimeException('La API no devolvio un valor utilizable.');
            }

            $fila = [
                'fecha'              => $hoy,
                'hora'               => date('H:i:s'),
                'moneda_codigo'      => 'USD',
                'fuente'             => $fuente,
                'compra'             => isset($payload['buy']) ? (string)$payload['buy'] : null,
                'venta'              => isset($payload['sell']) ? (string)$payload['sell'] : null,
                'valor_usado'        => $valor,
                'lado'               => $lado,
                'actualizado_api_at' => $this->fechaApi($payload['updatedAt'] ?? null),
                'origen_dato'        => 'API',
                'payload_json'       => $payload,
            ];
            $id = $this->persistir($fila);
            $fila['id'] = $id;
            $resultado = $this->normalizarFila($fila);
            self::$memoria[$clave] = $resultado;
            return $resultado;
        } catch (Throwable $e) {
            error_log('[CotizacionService] API ' . $fuente . ' fallo: ' . $e->getMessage());

            $ultima = $this->ultima($fuente, $lado);
            if ($ultima && !$this->estaVencida($ultima, self::MAX_CACHE_HORAS * 60)) {
                $ultima['origen_dato'] = 'CACHE';
                $resultado = $this->normalizarFila($ultima);
                self::$memoria[$clave] = $resultado;
                return $resultado;
            }

            throw new RuntimeException(
                'No hay cotizacion disponible para ' . $fuente . ' / ' . $lado
                . '. Verifique la conexion con monedapi.ar.'
            );
        }
    }

    /**
     * Cotizacion de una fecha (historica). Para hoy delega en actual().
     */
    public function delDia(string $fecha, ?string $fuente = null, ?string $lado = null): array
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            throw new InvalidArgumentException("Fecha invalida: {$fecha}");
        }

        $cfg    = $this->config();
        $fuente = strtoupper($fuente ?: $cfg['fuente_interna']);
        $lado   = strtoupper($lado ?: $cfg['lado']);

        if ($fecha === date('Y-m-d')) {
            return $this->actual($fuente, $lado);
        }

        $guardada = $this->leerDelDia($fecha, $fuente, $lado);
        if ($guardada) {
            return $this->normalizarFila($guardada);
        }

        $payload = $this->fetch('/date/' . $fecha . '/usd/' . strtolower($fuente));
        $valor = $this->elegirValor($payload, $lado);
        if ($valor === null) {
            // La API devuelve null cuando no hay dato anterior a esa fecha.
            // Buscamos la ultima cotizacion guardada anterior y la usamos como
            // referencia marcada, para no romper el backfill.
            $ultima = $this->ultimaAnterior($fecha, $fuente, $lado);
            if ($ultima) {
                $ultima['origen_dato'] = 'CACHE';
                return $this->normalizarFila($ultima);
            }
            throw new RuntimeException("Sin cotizacion para {$fecha} ({$fuente}/{$lado}).");
        }

        $fila = [
            'fecha'              => $fecha,
            'hora'               => '23:59:59',
            'moneda_codigo'      => 'USD',
            'fuente'             => $fuente,
            'compra'             => isset($payload['buy']) ? (string)$payload['buy'] : null,
            'venta'              => isset($payload['sell']) ? (string)$payload['sell'] : null,
            'valor_usado'        => $valor,
            'lado'               => $lado,
            'actualizado_api_at' => $this->fechaApi($payload['quotedAt'] ?? null),
            'origen_dato'        => 'HISTORICO',
            'payload_json'       => $payload,
        ];
        $id = $this->persistir($fila);
        $fila['id'] = $id;
        return $this->normalizarFila($fila);
    }

    /**
     * Convierte un importe entre ARS y USD con la cotizacion indicada.
     */
    public function convertir($monto, string $desde, string $hasta, $cotizacion): string
    {
        $destino = strtoupper($hasta);
        $origen  = strtoupper($desde);
        if ($origen === $destino) {
            return Dinero::redondear((string)$monto, 2);
        }
        if ($origen === 'ARS' && $destino === 'USD') {
            return Dinero::redondear(bcdiv(Dinero::normalizar((string)$monto), Dinero::normalizar((string)$cotizacion), 6), 2);
        }
        if ($origen === 'USD' && $destino === 'ARS') {
            return Dinero::redondear(bcmul(Dinero::normalizar((string)$monto), Dinero::normalizar((string)$cotizacion), 6), 2);
        }
        throw new InvalidArgumentException("Conversion no soportada: {$origen} -> {$destino}");
    }

    /**
     * Devuelve la fila apta para guardar en un documento.
     */
    public function paraDocumento(?string $fuente = null, ?string $lado = null): array
    {
        $c = $this->actual($fuente, $lado);
        return [
            'cotizacion_id' => $c['id'],
            'cotizacion'    => $c['valor'],
            'valor'         => $c['valor'],
            'moneda_codigo' => 'USD',
            'fuente'        => $c['fuente'],
            'fecha'         => $c['fecha'],
            'hora'          => $c['hora'],
            'origen_dato'   => $c['origen_dato'],
        ];
    }

    public function simbolo(string $fuente): string
    {
        return match (strtoupper($fuente)) {
            'BLUE'    => 'Blue',
            'OFICIAL' => 'Oficial',
            'BNA'     => 'Banco Nacion',
            'BOLSA'   => 'MEP',
            'CCL'     => 'CCL',
            'TARJETA' => 'Tarjeta',
            'CRIPTO'  => 'Cripto',
            'MAYORISTA' => 'Mayorista',
            'FUTURO'  => 'Futuro',
            default   => $fuente,
        };
    }

    // ------------------------------------------------------------------
    // Internos
    // ------------------------------------------------------------------

    private function fetch(string $path): array
    {
        $url = self::API_BASE . $path;
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('No se pudo inicializar cURL.');
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => self::TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_USERAGENT      => 'ERP-Triba/1.0 (+cotizaciones)',
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);

        $body = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($body === false || $err !== '') {
            throw new RuntimeException('Error de red: ' . $err);
        }
        if ($http !== 200) {
            throw new RuntimeException('HTTP ' . $http . ': ' . substr((string)$body, 0, 200));
        }

        $json = json_decode((string)$body, true);
        if (!is_array($json)) {
            throw new RuntimeException('Respuesta no JSON.');
        }

        return $json;
    }

    private function elegirValor(array $payload, string $lado): ?string
    {
        $lado = strtoupper($lado);
        $valor = $lado === 'COMPRA' ? ($payload['buy'] ?? null) : ($payload['sell'] ?? null);
        if ($valor === null && $lado === 'COMPRA') {
            $valor = $payload['sell'] ?? null;
        }
        if ($valor === null && $lado === 'VENTA') {
            $valor = $payload['buy'] ?? null;
        }
        if ($valor === null || !is_numeric($valor) || (float)$valor <= 0) {
            return null;
        }
        return (string)$valor;
    }

    private function leerDelDia(string $fecha, string $fuente, string $lado): ?array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM cotizaciones WHERE fecha = ? AND fuente = ? AND lado = ? LIMIT 1"
            );
            $stmt->execute([$fecha, $fuente, $lado]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    private function ultima(string $fuente, string $lado): ?array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM cotizaciones
                 WHERE fuente = ? AND lado = ?
                 ORDER BY fecha DESC, hora DESC
                 LIMIT 1"
            );
            $stmt->execute([$fuente, $lado]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    private function ultimaAnterior(string $fecha, string $fuente, string $lado): ?array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM cotizaciones
                 WHERE fuente = ? AND lado = ? AND fecha < ?
                 ORDER BY fecha DESC, hora DESC
                 LIMIT 1"
            );
            $stmt->execute([$fuente, $lado, $fecha]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    private function persistir(array $fila): int
    {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO cotizaciones
                    (fecha, hora, moneda_codigo, fuente, compra, venta, valor_usado, lado,
                     actualizado_api_at, origen_dato, payload_json, usuario_id)
                 VALUES
                    (:fecha, :hora, :moneda, :fuente, :compra, :venta, :valor, :lado,
                     :actualizado, :origen, :payload, :usuario)
                 ON DUPLICATE KEY UPDATE
                    hora = VALUES(hora),
                    compra = VALUES(compra),
                    venta = VALUES(venta),
                    valor_usado = VALUES(valor_usado),
                    actualizado_api_at = VALUES(actualizado_api_at),
                    origen_dato = VALUES(origen_dato),
                    payload_json = VALUES(payload_json),
                    obtenido_at = CURRENT_TIMESTAMP"
            );
            $stmt->execute([
                ':fecha'       => $fila['fecha'],
                ':hora'        => $fila['hora'],
                ':moneda'      => $fila['moneda_codigo'] ?? 'USD',
                ':fuente'      => $fila['fuente'],
                ':compra'      => $fila['compra'] ?? null,
                ':venta'       => $fila['venta'] ?? null,
                ':valor'       => $fila['valor_usado'],
                ':lado'        => $fila['lado'],
                ':actualizado' => $fila['actualizado_api_at'] ?? null,
                ':origen'      => $fila['origen_dato'] ?? 'API',
                ':payload'     => isset($fila['payload_json']) ? json_encode($fila['payload_json'], JSON_UNESCAPED_UNICODE) : null,
                ':usuario'     => $fila['usuario_id'] ?? null,
            ]);
            return (int)$this->db->lastInsertId();
        } catch (Throwable $e) {
            error_log('[CotizacionService] No se pudo guardar la cotizacion: ' . $e->getMessage());
            return 0;
        }
    }

    private function normalizarFila(array $fila): array
    {
        return [
            'id'                 => (int)($fila['id'] ?? 0),
            'fecha'              => (string)($fila['fecha'] ?? ''),
            'hora'               => (string)($fila['hora'] ?? ''),
            'fuente'             => (string)($fila['fuente'] ?? ''),
            'lado'               => (string)($fila['lado'] ?? 'VENTA'),
            'compra'             => $fila['compra'] !== null ? (string)$fila['compra'] : null,
            'venta'              => $fila['venta'] !== null ? (string)$fila['venta'] : null,
            'valor'              => (string)($fila['valor_usado'] ?? '0'),
            'origen_dato'        => (string)($fila['origen_dato'] ?? 'API'),
            'actualizado_api_at' => $fila['actualizado_api_at'] ?? null,
        ];
    }

    private function estaVencida(array $fila, int $minutos): bool
    {
        $obtenido = $fila['obtenido_at'] ?? null;
        if (!$obtenido) {
            return true;
        }
        $ts = strtotime((string)$obtenido);
        return $ts === false || (time() - $ts) > ($minutos * 60);
    }

    private function fechaApi($valor): ?string
    {
        if (!$valor) {
            return null;
        }
        $ts = strtotime((string)$valor);
        return $ts === false ? null : date('Y-m-d H:i:s', $ts);
    }
}
