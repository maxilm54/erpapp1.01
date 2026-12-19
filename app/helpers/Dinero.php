<?php
/**
 * Objeto de valor para dinero bimonetario (ARS / USD).
 *
 * Regla del sistema: el importe original y la cotizacion son la fuente de
 * verdad; los equivalentes ARS/USD se calculan SIEMPRE con BCMath, nunca con
 * float. La escala de calculo es 6 decimales y el redondeo final es a 2.
 *
 * Uso:
 *   $d = Dinero::ars('1500.00');
 *   $d = Dinero::usd('120.00', '1560.00');
 *   $d->montoArs();   // 187200.00
 *   $d->montoUsd();   // 120.00
 *   $d->formatear();  // US$ 120,00
 *
 * No tiene namespace: el ERP usa clases globales sin autoloader.
 */
final class Dinero
{
    public const ARS = 'ARS';
    public const USD = 'USD';

    private const ESCALA_CALCULO = 6;
    private const ESCALA_FINAL = 2;

    private string $monto;
    private string $moneda;
    private string $cotizacion;

    private function __construct(string $monto, string $moneda, string $cotizacion)
    {
        $moneda = strtoupper(trim($moneda));
        if (!in_array($moneda, [self::ARS, self::USD], true)) {
            throw new InvalidArgumentException("Moneda no soportada: {$moneda}");
        }

        $this->monto = self::normalizar($monto);
        $this->moneda = $moneda;

        // La cotizacion es ARS por 1 USD. Para ARS puede ser 1 si no se
        // necesita equivalencia; para USD es obligatoria y debe ser > 0.
        $cot = self::normalizar($cotizacion === '' ? '0' : $cotizacion);
        if (bccomp($cot, '0', self::ESCALA_CALCULO) <= 0) {
            throw new InvalidArgumentException('La cotizacion debe ser mayor a cero.');
        }
        $this->cotizacion = $cot;
    }

    public static function ars($monto, $cotizacion = '1'): self
    {
        return new self((string)$monto, self::ARS, (string)$cotizacion);
    }

    public static function usd($monto, $cotizacion): self
    {
        return new self((string)$monto, self::USD, (string)$cotizacion);
    }

    public static function de($monto, string $moneda, $cotizacion = '1'): self
    {
        return new self((string)$monto, $moneda, (string)$cotizacion);
    }

    /**
     * Construye desde una fila de BD.
     *
     * @param array  $fila
     * @param string $campoMonto       columna del importe original
     * @param string $campoMoneda      columna del codigo ISO (default moneda_codigo)
     * @param string $campoCotizacion  columna de la cotizacion (default cotizacion)
     */
    public static function desdeFila(
        array $fila,
        string $campoMonto,
        string $campoMoneda = 'moneda_codigo',
        string $campoCotizacion = 'cotizacion'
    ): self {
        $moneda = (string)($fila[$campoMoneda] ?? self::ARS);
        $cot = (string)($fila[$campoCotizacion] ?? '1');
        return self::de($fila[$campoMonto] ?? '0', $moneda, $cot);
    }

    public function moneda(): string
    {
        return $this->moneda;
    }

    public function cotizacion(): string
    {
        return $this->cotizacion;
    }

    public function monto(): string
    {
        return $this->monto;
    }

    public function montoArs(): string
    {
        if ($this->moneda === self::ARS) {
            return $this->monto;
        }
        return bcmul($this->monto, $this->cotizacion, self::ESCALA_CALCULO);
    }

    public function montoUsd(): string
    {
        if ($this->moneda === self::USD) {
            return $this->monto;
        }
        return bcdiv($this->monto, $this->cotizacion, self::ESCALA_CALCULO);
    }

    public function montoArsRedondeado(): string
    {
        return self::redondear($this->montoArs(), self::ESCALA_FINAL);
    }

    public function montoUsdRedondeado(): string
    {
        return self::redondear($this->montoUsd(), self::ESCALA_FINAL);
    }

    public function sumar(self ...$otros): self
    {
        $total = $this->monto;
        foreach ($otros as $otro) {
            if ($otro->moneda !== $this->moneda) {
                throw new InvalidArgumentException('No se pueden sumar montos de distinta moneda sin convertir.');
            }
            if (bccomp($otro->cotizacion, $this->cotizacion, self::ESCALA_CALCULO) !== 0) {
                throw new InvalidArgumentException('No se pueden sumar montos con distinta cotizacion.');
            }
            $total = bcadd($total, $otro->monto, self::ESCALA_CALCULO);
        }
        return new self($total, $this->moneda, $this->cotizacion);
    }

    public function restar(self $otro): self
    {
        if ($otro->moneda !== $this->moneda) {
            throw new InvalidArgumentException('No se pueden restar montos de distinta moneda sin convertir.');
        }
        return new self(
            bcsub($this->monto, $otro->monto, self::ESCALA_CALCULO),
            $this->moneda,
            $this->cotizacion
        );
    }

    public function multiplicar($cantidad): self
    {
        $cant = self::normalizar((string)$cantidad);
        return new self(
            bcmul($this->monto, $cant, self::ESCALA_CALCULO),
            $this->moneda,
            $this->cotizacion
        );
    }

    public function conCotizacion($cotizacion): self
    {
        return new self($this->monto, $this->moneda, (string)$cotizacion);
    }

    /**
     * Convierte a otra moneda usando la cotizacion indicada (ARS por 1 USD).
     * Si la moneda destino es la misma, devuelve el mismo monto.
     */
    public function convertir(string $destino, $cotizacion): self
    {
        $destino = strtoupper(trim($destino));
        if ($destino === $this->moneda) {
            return $this;
        }
        if ($destino === self::ARS) {
            return new self($this->montoArs(), self::ARS, (string)$cotizacion);
        }
        if ($destino === self::USD) {
            return new self($this->montoUsd(), self::USD, (string)$cotizacion);
        }
        throw new InvalidArgumentException("Moneda destino no soportada: {$destino}");
    }

    /**
     * Devuelve las cuatro expresiones listas para persistir:
     * monto original, moneda, cotizacion, importe_ars e importe_usd.
     */
    public function paraPersistir(): array
    {
        return [
            'monto'      => self::redondear($this->monto, self::ESCALA_FINAL),
            'moneda'     => $this->moneda,
            'cotizacion' => self::redondear($this->cotizacion, self::ESCALA_CALCULO),
            'ars'        => self::redondear($this->montoArs(), self::ESCALA_FINAL),
            'usd'        => self::redondear($this->montoUsd(), self::ESCALA_FINAL),
        ];
    }

    public function formatear(): string
    {
        return self::formatearValor($this->monto, $this->moneda);
    }

    public function formatearAmbos(): string
    {
        if ($this->moneda === self::ARS) {
            return self::formatearValor($this->montoArsRedondeado(), self::ARS)
                . ' / ' . self::formatearValor($this->montoUsdRedondeado(), self::USD);
        }
        return self::formatearValor($this->montoUsdRedondeado(), self::USD)
            . ' / ' . self::formatearValor($this->montoArsRedondeado(), self::ARS);
    }

    public static function formatearValor($monto, string $moneda = self::ARS): string
    {
        $valor = self::normalizar((string)$monto);
        $formateado = number_format((float)$valor, self::ESCALA_FINAL, ',', '.');
        return ($moneda === self::USD ? 'US$ ' : '$ ') . $formateado;
    }

    public static function redondear($monto, int $escala = self::ESCALA_FINAL): string
    {
        $valor = self::normalizar((string)$monto);
        $ajuste = bccomp($valor, '0', self::ESCALA_CALCULO) >= 0 ? '0.5' : '-0.5';
        $ajuste = bcdiv($ajuste, bcpow('10', (string)$escala, 0), self::ESCALA_CALCULO);
        return bcadd($valor, $ajuste, $escala);
    }

    /**
     * Normaliza un numero escrito por un humano o venido de la BD.
     * Acepta "1.234,56", "1,234.56", "1234.56", float, int y "$ 1.234,56".
     */
    public static function normalizar($monto): string
    {
        if (is_int($monto)) {
            return (string)$monto;
        }
        if (is_float($monto)) {
            return number_format($monto, self::ESCALA_CALCULO, '.', '');
        }

        $s = trim((string)$monto);
        if ($s === '') {
            return '0';
        }

        $s = str_replace(['US$', 'U$D', 'ARS', 'USD', '$', ' '], '', $s);

        $tieneComa = str_contains($s, ',');
        $tienePunto = str_contains($s, '.');
        if ($tieneComa && $tienePunto) {
            if (strrpos($s, ',') > strrpos($s, '.')) {
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            } else {
                $s = str_replace(',', '', $s);
            }
        } elseif ($tieneComa) {
            $s = str_replace(',', '.', $s);
        }

        if (!is_numeric($s)) {
            throw new InvalidArgumentException("Importe invalido: {$monto}");
        }

        return $s;
    }
}
