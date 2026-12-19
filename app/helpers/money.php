<?php
/**
 * Helpers de presentacion de dinero para vistas.
 * Los calculos NO se hacen aca: se hacen con Dinero/Totalizador.
 */

require_once BASE_PATH . '/app/helpers/Dinero.php';

if (!function_exists('money')) {
    /**
     * Formatea un importe segun su moneda. Por defecto ARS.
     */
    function money($monto, string $moneda = 'ARS'): string
    {
        try {
            return Dinero::formatearValor($monto, strtoupper($moneda));
        } catch (Throwable $e) {
            return '$ ' . number_format((float)$monto, 2, ',', '.');
        }
    }
}

if (!function_exists('money_both')) {
    /**
     * Muestra el par ARS/USD de un registro.
     * Si falta uno de los dos, muestra solo el disponible.
     */
    function money_both($ars, $usd, string $separador = ' / '): string
    {
        $partes = [];
        if ($ars !== null && $ars !== '') {
            $partes[] = money($ars, 'ARS');
        }
        if ($usd !== null && $usd !== '') {
            $partes[] = money($usd, 'USD');
        }
        return implode($separador, $partes);
    }
}

if (!function_exists('moneda_simbolo')) {
    function moneda_simbolo(string $codigo): string
    {
        return strtoupper($codigo) === 'USD' ? 'US$' : '$';
    }
}

if (!function_exists('moneda_label')) {
    function moneda_label(string $codigo): string
    {
        return match (strtoupper($codigo)) {
            'USD' => 'Dolar estadounidense',
            'EUR' => 'Euro',
            default => 'Peso argentino',
        };
    }
}

if (!function_exists('fx')) {
    /**
     * Formatea una cotizacion ARS por USD.
     */
    function fx($cotizacion): string
    {
        return 'TC ' . number_format((float)$cotizacion, 2, ',', '.');
    }
}
