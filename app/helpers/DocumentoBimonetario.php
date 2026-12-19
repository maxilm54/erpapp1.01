<?php
require_once BASE_PATH . '/app/helpers/Dinero.php';
require_once BASE_PATH . '/app/helpers/Totalizador.php';
require_once BASE_PATH . '/app/helpers/FiscalVenta.php';
require_once BASE_PATH . '/app/services/CotizacionService.php';

/**
 * Helper compartido por los modelos de documentos bimonetarios.
 *
 * Centraliza:
 *  - la cotizacion de referencia del documento
 *  - la normalizacion de lineas (moneda, cotizacion, ARS/USD, IVA)
 *  - los totales de cabecera
 *
 * Los modelos siguen siendo responsables de persistir; esto solo calcula.
 */
final class DocumentoBimonetario
{
    /**
     * Devuelve la cotizacion de referencia. Si el POST trae una cotizacion
     * valida (override), se usa esa; si no, la actual del tenant.
     *
     * @return array{id:int,valor:string,fuente:string,lado:string,fecha:string,hora:string,origen_dato:string}
     */
    public static function cotizacion($override = null, ?string $fuente = null, ?string $lado = null): array
    {
        $service = new CotizacionService();
        $cfg = $service->config();
        $fuenteDefault = $fuente !== null && trim($fuente) !== '' ? strtoupper($fuente) : (string)($cfg['fuente_interna'] ?? 'BLUE');
        $ladoDefault = $lado !== null && trim($lado) !== '' ? strtoupper($lado) : (string)($cfg['lado'] ?? 'VENTA');

        if ($override !== null && $override !== '') {
            try {
                $valor = Dinero::normalizar((string)$override);
                if (bccomp($valor, '0', 6) > 0) {
                    return [
                        'id' => 0,
                        'valor' => $valor,
                        'fuente' => 'MANUAL',
                        'lado' => $ladoDefault,
                        'fecha' => date('Y-m-d'),
                        'hora' => date('H:i:s'),
                        'origen_dato' => 'MANUAL',
                    ];
                }
            } catch (Throwable $e) {
                // Override invalido: se ignora y se usa la cotizacion actual.
            }
        }

        try {
            $c = $service->paraDocumento($fuente, $lado);
            return [
                'id' => (int)($c['cotizacion_id'] ?? 0),
                'valor' => (string)($c['valor'] ?? $c['cotizacion'] ?? '1'),
                'fuente' => (string)($c['fuente'] ?? $fuenteDefault),
                'lado' => (string)($c['lado'] ?? $ladoDefault),
                'fecha' => (string)($c['fecha'] ?? date('Y-m-d')),
                'hora' => (string)($c['hora'] ?? date('H:i:s')),
                'origen_dato' => (string)($c['origen_dato'] ?? 'API'),
            ];
        } catch (Throwable $e) {
            // Fallback de ultimo recurso: 1. Evita romper un documento interno
            // si MonedAPI no responde y no hay cache. Se marca MANUAL.
            return [
                'id' => 0,
                'valor' => '1',
                'fuente' => 'SIN_COTIZACION',
                'lado' => $ladoDefault,
                'fecha' => date('Y-m-d'),
                'hora' => date('H:i:s'),
                'origen_dato' => 'MANUAL',
            ];
        }
    }

    /**
     * Normaliza una linea de documento.
     *
     * @param array  $item    debe traer cantidad y precio; opcional moneda_codigo, cotizacion, alicuota_iva, descuento_pct
     * @param string $cotRef  cotizacion de referencia del documento
     * @return array linea con importe, importe_ars, importe_usd, neto_*, iva_*
     */
    public static function linea(array $item, string $cotRef, bool $precioIncluyeIva = false): array
    {
        $moneda = self::moneda((string)($item['moneda_codigo'] ?? 'ARS'));
        $cot = $item['cotizacion'] ?? $cotRef;
        $alicuota = $item['alicuota_iva'] ?? '0';

        $normalizada = [
            'cantidad' => $item['cantidad'] ?? '0',
            'precio' => $item['precio'] ?? '0',
            'moneda_codigo' => $moneda,
            'cotizacion' => $cot,
            'alicuota_iva' => $alicuota,
            'tratamiento_iva' => $item['tratamiento_iva'] ?? null,
            'descuento_pct' => $item['descuento_pct'] ?? '0',
        ];

        $total = Totalizador::calcular([$normalizada], $cotRef, $precioIncluyeIva);
        return $total['lineas'][0];
    }

    /**
     * Calcula un conjunto de lineas y los totales del documento.
     *
     * Integra el motor fiscal de ventas: normaliza IVA segun la condicion del
     * emisor, aplica impuestos opcionales seleccionados/heredados y devuelve
     * los tributos a persistir en comprobante_tributos.
     *
     * @param array $opciones fiscal (bool), definiciones, data, documento_modulo,
     *              documento_id, origen_modulo, origen_id, contexto
     * @return array{lineas:array,totales:array,tributos?:array,contexto?:array}
     */
    public static function calcular(array $items, string $cotRef, bool $precioIncluyeIva = false, array $tributos = [], array $opciones = []): array
    {
        $fiscal = $opciones['fiscal'] ?? true;
        if ($fiscal) {
            $definiciones = $opciones['definiciones'] ?? null;
            if ($definiciones === null) {
                $definiciones = FiscalVenta::resolverDefiniciones(
                    $opciones['data'] ?? [],
                    $opciones['documento_modulo'] ?? null,
                    isset($opciones['documento_id']) ? (int)$opciones['documento_id'] : null,
                    $opciones['origen_modulo'] ?? null,
                    isset($opciones['origen_id']) ? (int)$opciones['origen_id'] : null
                );
            }
            $res = FiscalVenta::calcular(
                $items,
                $cotRef,
                $precioIncluyeIva,
                $definiciones,
                $opciones['contexto'] ?? null,
                $tributos
            );
            return [
                'lineas' => $res['lineas'],
                'totales' => $res['totales'],
                'tributos' => $res['tributos'],
                'contexto' => $res['contexto'],
            ];
        }

        $lineas = [];
        foreach ($items as $item) {
            $lineas[] = [
                'cantidad' => $item['cantidad'] ?? '0',
                'precio' => $item['precio'] ?? '0',
                'moneda_codigo' => self::moneda((string)($item['moneda_codigo'] ?? 'ARS')),
                'cotizacion' => $item['cotizacion'] ?? $cotRef,
                'alicuota_iva' => $item['alicuota_iva'] ?? '0',
                'descuento_pct' => $item['descuento_pct'] ?? '0',
                'tratamiento_iva' => $item['tratamiento_iva'] ?? null,
            ];
        }

        $total = Totalizador::calcular($lineas, $cotRef, $precioIncluyeIva, $tributos);
        return [
            'lineas' => $total['lineas'],
            'totales' => $total,
            'tributos' => $total['tributos'] ?? [],
        ];
    }

    /**
     * Columnas de cabecera listas para UPDATE/INSERT.
     */
    public static function columnasCabecera(array $totales, string $moneda = 'ARS', ?array $cotizacion = null): array
    {
        return [
            'moneda_codigo' => self::moneda($moneda),
            'cotizacion' => $totales['cotizacion_referencia'] ?? '1',
            'cotizacion_id' => $cotizacion['id'] ?? null,
            'total_ars' => $totales['total_ars'] ?? '0',
            'total_usd' => $totales['total_usd'] ?? '0',
            'total_neto_ars' => $totales['total_neto_ars'] ?? '0',
            'total_neto_usd' => $totales['total_neto_usd'] ?? '0',
            'total_iva_ars' => $totales['total_iva_ars'] ?? '0',
            'total_iva_usd' => $totales['total_iva_usd'] ?? '0',
            'total_percepciones_ars' => $totales['total_percepciones_ars'] ?? '0',
            'total_percepciones_usd' => $totales['total_percepciones_usd'] ?? '0',
            'total_retenciones_ars' => $totales['total_retenciones_ars'] ?? '0',
            'total_retenciones_usd' => $totales['total_retenciones_usd'] ?? '0',
        ];
    }

    /**
     * Columnas de una linea listas para INSERT/UPDATE.
     */
    public static function columnasLinea(array $linea, string $campoPrecio = 'precio'): array
    {
        return [
            'moneda_codigo' => $linea['moneda_codigo'],
            'cotizacion' => $linea['cotizacion'],
            'cotizacion_id' => null,
            $campoPrecio . '_ars' => $linea['precio_ars'] ?? '0',
            $campoPrecio . '_usd' => $linea['precio_usd'] ?? '0',
            'importe_ars' => $linea['importe_ars'] ?? '0',
            'importe_usd' => $linea['importe_usd'] ?? '0',
            'alicuota_iva' => $linea['alicuota_iva'] ?? '0',
            'iva_ars' => $linea['iva_ars'] ?? '0',
            'iva_usd' => $linea['iva_usd'] ?? '0',
            'descuento_pct' => $linea['descuento_pct'] ?? '0',
        ];
    }

    public static function moneda(string $codigo): string
    {
        $codigo = strtoupper(trim($codigo));
        return in_array($codigo, ['ARS', 'USD'], true) ? $codigo : 'ARS';
    }

    /**
     * Cotizacion enviada por un form (campo cotizacion_documento).
     */
    public static function cotizacionDesdePost(array $post): ?string
    {
        $valor = $post['cotizacion_documento'] ?? ($post['cotizacion'] ?? null);
        if ($valor === null || trim((string)$valor) === '') {
            return null;
        }
        return (string)$valor;
    }
}
