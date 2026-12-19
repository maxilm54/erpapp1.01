<?php
require_once BASE_PATH . '/app/helpers/Dinero.php';

/**
 * Calcula totales bimonetarios de un documento.
 *
 * Reglas:
 *  - Cada linea tiene su moneda y su cotizacion.
 *  - Los totales de cabecera se calculan como suma de lineas ya redondeadas.
 *  - El IVA se calcula por linea y se agrega por alicuota.
 *  - Las percepciones suman y las retenciones restan (retenciones suelen
 *    aplicarse en el pago, no en el comprobante, pero el totalizador las
 *    soporta para notas de credito o liquidaciones).
 */
final class Totalizador
{
    /**
     * @param array  $lineas  cada linea: cantidad, precio, moneda_codigo, cotizacion, alicuota_iva, descuento_pct
     * @param string $cotizacionReferencia  ARS por 1 USD del documento
     * @param bool   $precioIncluyeIva      si true, el precio de la linea ya trae IVA
     * @param array  $tributos              percepciones/retenciones: tipo, base, alicuota, importe, moneda_codigo, cotizacion
     */
    public static function calcular(
        array $lineas,
        string $cotizacionReferencia,
        bool $precioIncluyeIva = false,
        array $tributos = []
    ): array {
        $cotRef = Dinero::normalizar($cotizacionReferencia);
        if (bccomp($cotRef, '0', 6) <= 0) {
            throw new InvalidArgumentException('La cotizacion de referencia debe ser mayor a cero.');
        }

        $resultadoLineas = [];
        $totalNetoArs = '0';
        $totalNetoUsd = '0';
        $totalIvaArs = '0';
        $totalIvaUsd = '0';
        $ivaPorAlicuota = [];
        $totalGravadoArs = '0';
        $totalGravadoUsd = '0';

        foreach ($lineas as $i => $linea) {
            $cantidad = Dinero::normalizar((string)($linea['cantidad'] ?? '1'));
            $precio   = Dinero::normalizar((string)($linea['precio'] ?? '0'));
            $moneda   = strtoupper((string)($linea['moneda_codigo'] ?? 'ARS'));
            $cot      = Dinero::normalizar((string)($linea['cotizacion'] ?? $cotRef));
            $alicuota = Dinero::normalizar((string)($linea['alicuota_iva'] ?? '0'));
            $tratamientoIva = isset($linea['tratamiento_iva']) ? strtoupper(trim((string)$linea['tratamiento_iva'])) : '';
            if ($tratamientoIva !== '' && !in_array($tratamientoIva, ['GRAVADO', 'EXENTO', 'NO_GRAVADO', 'EXPORTACION'], true)) {
                $tratamientoIva = 'GRAVADO';
            }
            if ($tratamientoIva !== '' && $tratamientoIva !== 'GRAVADO') {
                $alicuota = '0';
            }
            $descPct  = Dinero::normalizar((string)($linea['descuento_pct'] ?? '0'));

            if (bccomp($cot, '0', 6) <= 0) {
                $cot = $cotRef;
            }

            $bruto = bcmul($cantidad, $precio, 6);
            if (bccomp($descPct, '0', 6) > 0) {
                $bruto = bcsub($bruto, bcdiv(bcmul($bruto, $descPct, 6), '100', 6), 6);
            }

            if (bccomp($alicuota, '0', 6) > 0 && $precioIncluyeIva) {
                $neto = bcdiv($bruto, bcadd('1', bcdiv($alicuota, '100', 6), 6), 6);
                $iva  = bcsub($bruto, $neto, 6);
            } else {
                $neto = $bruto;
                $iva  = bccomp($alicuota, '0', 6) > 0
                    ? bcdiv(bcmul($neto, $alicuota, 6), '100', 6)
                    : '0';
            }

            $netoDinero = Dinero::de($neto, $moneda, $cot);
            $ivaDinero  = Dinero::de($iva, $moneda, $cot);

            $netoArs = $netoDinero->montoArsRedondeado();
            $netoUsd = $netoDinero->montoUsdRedondeado();
            $ivaArs  = $ivaDinero->montoArsRedondeado();
            $ivaUsd  = $ivaDinero->montoUsdRedondeado();

            $totalNetoArs = bcadd($totalNetoArs, $netoArs, 2);
            $totalNetoUsd = bcadd($totalNetoUsd, $netoUsd, 2);
            $totalIvaArs  = bcadd($totalIvaArs, $ivaArs, 2);
            $totalIvaUsd  = bcadd($totalIvaUsd, $ivaUsd, 2);
            $esGravado = $tratamientoIva === '' ? bccomp($alicuota, '0', 6) > 0 : $tratamientoIva === 'GRAVADO';
            if ($esGravado) {
                $totalGravadoArs = bcadd($totalGravadoArs, $netoArs, 2);
                $totalGravadoUsd = bcadd($totalGravadoUsd, $netoUsd, 2);
            }

            $claveAlicuota = number_format((float)$alicuota, 2, '.', '');
            if (!isset($ivaPorAlicuota[$claveAlicuota])) {
                $ivaPorAlicuota[$claveAlicuota] = [
                    'alicuota' => $claveAlicuota,
                    'base_ars' => '0',
                    'base_usd' => '0',
                    'iva_ars'  => '0',
                    'iva_usd'  => '0',
                ];
            }
            $ivaPorAlicuota[$claveAlicuota]['base_ars'] = bcadd($ivaPorAlicuota[$claveAlicuota]['base_ars'], $netoArs, 2);
            $ivaPorAlicuota[$claveAlicuota]['base_usd'] = bcadd($ivaPorAlicuota[$claveAlicuota]['base_usd'], $netoUsd, 2);
            $ivaPorAlicuota[$claveAlicuota]['iva_ars']  = bcadd($ivaPorAlicuota[$claveAlicuota]['iva_ars'], $ivaArs, 2);
            $ivaPorAlicuota[$claveAlicuota]['iva_usd']  = bcadd($ivaPorAlicuota[$claveAlicuota]['iva_usd'], $ivaUsd, 2);

            $precioDinero = Dinero::de($precio, $moneda, $cot);

            $resultadoLineas[$i] = array_merge($linea, [
                'moneda_codigo' => $moneda,
                'cotizacion'    => $cot,
                'alicuota_iva'  => $alicuota,
                'tratamiento_iva' => $tratamientoIva !== '' ? $tratamientoIva : (bccomp($alicuota, '0', 6) > 0 ? 'GRAVADO' : 'NO_GRAVADO'),
                'precio'        => Dinero::redondear($precio, 6),
                'precio_ars'    => Dinero::redondear($precioDinero->montoArs(), 6),
                'precio_usd'    => Dinero::redondear($precioDinero->montoUsd(), 6),
                'importe'       => Dinero::redondear($bruto, 2),
                'importe_ars'   => Dinero::redondear($netoDinero->montoArs(), 2),
                'importe_usd'   => Dinero::redondear($netoDinero->montoUsd(), 2),
                'neto_ars'      => $netoArs,
                'neto_usd'      => $netoUsd,
                'iva_ars'       => $ivaArs,
                'iva_usd'       => $ivaUsd,
                'total_ars'     => bcadd($netoArs, $ivaArs, 2),
                'total_usd'     => bcadd($netoUsd, $ivaUsd, 2),
            ]);
        }

        $totalPercepArs = '0';
        $totalPercepUsd = '0';
        $totalRetArs = '0';
        $totalRetUsd = '0';
        $tributosResultado = [];

        foreach ($tributos as $tributo) {
            $tipo = strtoupper((string)($tributo['tipo'] ?? 'PERCEPCION'));
            $modo = strtoupper((string)($tributo['modo'] ?? 'AGREGAR'));
            if (!in_array($modo, ['AGREGAR', 'INCLUIDO'], true)) {
                $modo = 'AGREGAR';
            }
            $ambito = strtoupper((string)($tributo['ambito'] ?? 'NACIONAL'));
            if (!in_array($ambito, ['NACIONAL', 'PROVINCIAL', 'MUNICIPAL', 'OTRO'], true)) {
                $ambito = 'NACIONAL';
            }
            $sobre = strtoupper((string)($tributo['sobre'] ?? 'NETO'));
            if (!in_array($sobre, ['NETO', 'TOTAL', 'GRAVADO'], true)) {
                $sobre = 'NETO';
            }
            $moneda = strtoupper((string)($tributo['moneda_codigo'] ?? 'ARS'));
            $cot = Dinero::normalizar((string)($tributo['cotizacion'] ?? $cotRef));
            if (bccomp($cot, '0', 6) <= 0) {
                $cot = $cotRef;
            }

            $base = Dinero::normalizar((string)($tributo['base'] ?? '0'));
            $alicuota = Dinero::normalizar((string)($tributo['alicuota'] ?? '0'));
            $importe = isset($tributo['importe']) && $tributo['importe'] !== ''
                ? Dinero::normalizar((string)$tributo['importe'])
                : (bccomp($alicuota, '0', 6) > 0 ? bcdiv(bcmul($base, $alicuota, 6), '100', 6) : '0');

            $dinero = Dinero::de($importe, $moneda, $cot);
            $ars = $dinero->montoArsRedondeado();
            $usd = $dinero->montoUsdRedondeado();

            if ($modo !== 'INCLUIDO') {
                if ($tipo === 'RETENCION') {
                    $totalRetArs = bcadd($totalRetArs, $ars, 2);
                    $totalRetUsd = bcadd($totalRetUsd, $usd, 2);
                } else {
                    $totalPercepArs = bcadd($totalPercepArs, $ars, 2);
                    $totalPercepUsd = bcadd($totalPercepUsd, $usd, 2);
                }
            }

            $tributosResultado[] = array_merge($tributo, [
                'tipo'         => $tipo,
                'modo'         => $modo,
                'ambito'       => $ambito,
                'sobre'        => $sobre,
                'moneda_codigo'=> $moneda,
                'cotizacion'   => $cot,
                'base'         => $base,
                'alicuota'     => $alicuota,
                'importe'      => Dinero::redondear($importe, 2),
                'importe_ars'  => $ars,
                'importe_usd'  => $usd,
            ]);
        }

        $totalArs = bcadd(bcadd($totalNetoArs, $totalIvaArs, 2), $totalPercepArs, 2);
        $totalArs = bcsub($totalArs, $totalRetArs, 2);
        $totalUsd = bcadd(bcadd($totalNetoUsd, $totalIvaUsd, 2), $totalPercepUsd, 2);
        $totalUsd = bcsub($totalUsd, $totalRetUsd, 2);

        return [
            'lineas'                => $resultadoLineas,
            'tributos'              => $tributosResultado,
            'iva_por_alicuota'      => array_values($ivaPorAlicuota),
            'cotizacion_referencia' => $cotRef,
            'total_neto_ars'        => $totalNetoArs,
            'total_neto_usd'        => $totalNetoUsd,
            'total_iva_ars'         => $totalIvaArs,
            'total_iva_usd'         => $totalIvaUsd,
            'total_percepciones_ars'=> $totalPercepArs,
            'total_percepciones_usd'=> $totalPercepUsd,
            'total_retenciones_ars' => $totalRetArs,
            'total_retenciones_usd' => $totalRetUsd,
            'total_gravado_ars'     => $totalGravadoArs,
            'total_gravado_usd'     => $totalGravadoUsd,
            'total_ars'             => $totalArs,
            'total_usd'             => $totalUsd,
        ];
    }

    /**
     * Resumen nativo por moneda: suma subtotal, IVA y total de las lineas
     * que estan en ARS por un lado y las que estan en USD por otro. No
     * convierte una moneda a la otra, que es lo que se muestra en el pie
     * del comprobante cuando hay lineas mixtas.
     *
     * @return array<string,array{subtotal:string,iva:string,total:string,presente:bool}>
     */
    public static function resumenPorMoneda(array $lineas, array $tributos = []): array
    {
        $res = [];

        foreach ($lineas as $linea) {
            $moneda = strtoupper((string)($linea['moneda_codigo'] ?? 'ARS'));
            if (!in_array($moneda, ['ARS', 'USD'], true)) {
                $moneda = 'ARS';
            }
            if (!isset($res[$moneda])) {
                $res[$moneda] = ['subtotal' => '0', 'iva' => '0', 'otros' => '0', 'total' => '0', 'presente' => true];
            }

            $cantidad = Dinero::normalizar((string)($linea['cantidad'] ?? '0'));
            $precio = Dinero::normalizar((string)($linea['precio'] ?? '0'));
            $alicuota = Dinero::normalizar((string)($linea['alicuota_iva'] ?? '0'));
            $tratamiento = strtoupper(trim((string)($linea['tratamiento_iva'] ?? '')));
            if ($tratamiento !== '' && $tratamiento !== 'GRAVADO') {
                $alicuota = '0';
            }
            $descuento = Dinero::normalizar((string)($linea['descuento_pct'] ?? '0'));

            $neto = bcmul($cantidad, $precio, 6);
            if (bccomp($descuento, '0', 6) > 0) {
                $neto = bcsub($neto, bcdiv(bcmul($neto, $descuento, 6), '100', 6), 6);
            }
            $iva = bccomp($alicuota, '0', 6) > 0
                ? bcdiv(bcmul($neto, $alicuota, 6), '100', 6)
                : '0';

            $res[$moneda]['subtotal'] = bcadd($res[$moneda]['subtotal'], Dinero::redondear($neto, 2), 2);
            $res[$moneda]['iva'] = bcadd($res[$moneda]['iva'], Dinero::redondear($iva, 2), 2);
            $res[$moneda]['total'] = bcadd($res[$moneda]['subtotal'], $res[$moneda]['iva'], 2);
        }

        foreach ($tributos as $tributo) {
            $modo = strtoupper((string)($tributo['modo'] ?? 'AGREGAR'));
            if ($modo === 'INCLUIDO') {
                continue;
            }
            foreach (['ARS' => 'importe_ars', 'USD' => 'importe_usd'] as $mon => $campo) {
                if (!isset($res[$mon])) {
                    continue;
                }
                $importe = Dinero::redondear(Dinero::normalizar((string)($tributo[$campo] ?? $tributo['importe'] ?? '0')), 2);
                $res[$mon]['otros'] = bcadd($res[$mon]['otros'] ?? '0', $importe, 2);
                $res[$mon]['total'] = bcadd($res[$mon]['total'], $importe, 2);
            }
        }

        return $res;
    }

    /**
     * Atajo para filas de detalle de BD.
     */
    public static function desdeDetalle(
        array $filas,
        string $campoPrecio = 'precio',
        string $campoCantidad = 'cantidad',
        string $campoMoneda = 'moneda_codigo',
        string $campoCotizacion = 'cotizacion',
        string $campoAlicuota = 'alicuota_iva',
        string $cotizacionReferencia = '1',
        bool $precioIncluyeIva = false
    ): array {
        $lineas = [];
        foreach ($filas as $fila) {
            $lineas[] = [
                'cantidad'      => $fila[$campoCantidad] ?? '0',
                'precio'        => $fila[$campoPrecio] ?? '0',
                'moneda_codigo' => $fila[$campoMoneda] ?? 'ARS',
                'cotizacion'    => $fila[$campoCotizacion] ?? $cotizacionReferencia,
                'alicuota_iva'  => $fila[$campoAlicuota] ?? '0',
                'descuento_pct' => $fila['descuento_pct'] ?? '0',
            ];
        }
        return self::calcular($lineas, $cotizacionReferencia, $precioIncluyeIva);
    }

    /**
     * Formatea un total para mostrar en PDF/vista.
     */
    public static function formatearTotales(array $totales): string
    {
        return Dinero::formatearValor($totales['total_ars'], 'ARS')
            . ' / ' . Dinero::formatearValor($totales['total_usd'], 'USD');
    }
}

