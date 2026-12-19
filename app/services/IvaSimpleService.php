<?php
require_once BASE_PATH . '/app/services/LibroIvaService.php';
require_once BASE_PATH . '/app/helpers/Fiscal.php';
require_once BASE_PATH . '/app/models/Configuracion.php';

/**
 * Exportacion de la apertura de otros conceptos para IVA Simple / F.2051.
 *
 * Genera los 4 CSV que importa Portal IVA (formato RG 5705/2025):
 *  - ventas (debito fiscal)
 *  - ventas_rest (restitución de debito fiscal - NC/ND de venta)
 *  - compras (credito fiscal)
 *  - compras_rest (restitución de credito fiscal - NC/ND de compra)
 *
 * Separador ';', decimal ',', sin encabezados, importes en ARS.
 */
final class IvaSimpleService
{
    private PDO $db;
    private LibroIvaService $libro;
    private Configuracion $config;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->libro = new LibroIvaService($this->db);
        $this->config = new Configuracion();
    }

    public function actividadEmpresa(): string
    {
        $act = preg_replace('/\D+/', '', (string)$this->config->get('iva_simple_actividad', ''));
        return substr((string)$act, 0, 6);
    }

    public function tipoOperacionVenta(): int
    {
        $v = (int)$this->config->get('iva_simple_tipo_op_venta', '1');
        return in_array($v, [1, 2, 3], true) ? $v : 1;
    }

    public function conceptoCompra(): int
    {
        $v = (int)$this->config->get('iva_simple_concepto_compra', '1');
        return in_array($v, [1, 2, 3, 4], true) ? $v : 1;
    }

    public function guardarConfiguracion(string $actividad, int $tipoOpVenta, int $conceptoCompra): void
    {
        $actividad = preg_replace('/\D+/', '', $actividad);
        if ($actividad !== '' && strlen($actividad) !== 6) {
            throw new InvalidArgumentException('El código de actividad debe tener 6 dígitos numéricos (o quedar vacío).');
        }
        if (!in_array($tipoOpVenta, [1, 2, 3], true)) {
            throw new InvalidArgumentException('Tipo de operación de venta inválido.');
        }
        if (!in_array($conceptoCompra, [1, 2, 3, 4], true)) {
            throw new InvalidArgumentException('Concepto de compra inválido.');
        }
        $this->config->set('iva_simple_actividad', $actividad);
        $this->config->set('iva_simple_tipo_op_venta', (string)$tipoOpVenta);
        $this->config->set('iva_simple_concepto_compra', (string)$conceptoCompra);
    }

    private static function imp(float $valor): string
    {
        return number_format($valor, 2, ',', '');
    }

    private static function tipoSujeto(?int $condicion): string
    {
        if ($condicion === Fiscal::COND_RI) { return '1'; }
        if (in_array($condicion, [6, 13, 16], true)) { return '2'; }
        return '3';
    }

    /**
     * @return array{archivos:array<string,array{label:string,filename:string,rows:array,contenido:string}>,warnings:array,totales:array}
     */
    public function generar(string $periodo): array
    {
        [$desde, $hasta] = LibroIvaService::rangoPeriodo($periodo);
        $actividad = $this->actividadEmpresa();
        $tipoOpVenta = $this->tipoOperacionVenta();
        $conceptoCompra = $this->conceptoCompra();
        $warnings = [];
        if ($actividad === '') {
            $warnings[] = 'No configuró el código de actividad ARCA (6 dígitos). Se usará 000000 hasta completarlo.';
        }
        $actividadOut = $actividad !== '' ? str_pad($actividad, 6, '0', STR_PAD_LEFT) : '000000';

        $ventas = $this->libro->ventas($desde, $hasta);
        $compras = $this->libro->compras($desde, $hasta);

        $rowsDebito = [];
        $rowsRestDebito = [];
        $rowsCredito = [];
        $rowsRestCredito = [];

        foreach ($ventas as $v) {
            $clase = strtoupper((string)($v['clase_tipo'] ?? $v['clase'] ?? 'FACTURA'));
            if (strtoupper((string)($v['letra'] ?? '')) === 'C') {
                // Monotributista/exento: no integra IVA Simple como responsable inscripto.
                continue;
            }
            $esRest = $clase === 'NOTA_CREDITO';
            $cond = (int)($v['condicion_iva_receptor_id'] ?? 5);
            $bases = $v['bases'] ?? [];
            $ivas = $v['iva_por_alicuota'] ?? [];
            $tieneLineas = false;
            foreach ($bases as $ali => $base) {
                if ($ali === 'exento' || $ali === 'no_gravado') { continue; }
                $base = (float)$base;
                $iva = (float)($ivas[$ali] ?? 0);
                if ($base <= 0 && $iva <= 0) { continue; }
                $codAli = Fiscal::codigoAlicuotaAfip((float)$ali);
                if ($codAli === null) { continue; }
                $tieneLineas = true;
                if ($esRest) {
                    // Actividad; TipoOp; TipoSujeto; CodAliq; Neto; IVA a restituir; Exento/NoGravado
                    $rowsRestDebito[] = implode(';', [
                        $actividadOut, '1', self::tipoSujeto($cond), (string)$codAli,
                        self::imp($base), self::imp($iva), '',
                    ]);
                } else {
                    // Actividad; TipoOp; TipoSujeto; CodAliq; Neto; IVA facturado; IVA dacion pago; Exento/NoGravado
                    $rowsDebito[] = implode(';', [
                        $actividadOut, (string)$tipoOpVenta, self::tipoSujeto($cond), (string)$codAli,
                        self::imp($base), self::imp($iva), '', '',
                    ]);
                }
            }
            $exentoTotal = (float)($bases['exento'] ?? 0) + (float)($bases['no_gravado'] ?? 0);
            if ($exentoTotal <= 0) {
                $exentoTotal = (float)($v['exento_orig'] ?? 0) + (float)($v['neto_no_gravado_orig'] ?? 0);
            }
            if ($exentoTotal > 0) {
                if ($esRest) {
                    // Tipo op 2 = operaciones no gravadas o exentas
                    $rowsRestDebito[] = implode(';', [
                        $actividadOut, '2', '', '', '', '', self::imp($exentoTotal),
                    ]);
                } else {
                    // Tipo op 3 = operaciones no gravadas o exentas
                    $rowsDebito[] = implode(';', [
                        $actividadOut, '3', '', '', '', '', '', self::imp($exentoTotal),
                    ]);
                }
            }
            if (!$tieneLineas && $exentoTotal <= 0) {
                $warnings[] = 'Comprobante de venta ' . ($v['letra'] ?? '') . ' ' . ($v['punto_venta'] ?? '') . '-' . ($v['numero'] ?? '') . ' sin detalle por alícuota; no se exportó.';
            }
        }

        foreach ($compras as $c) {
            $clase = strtoupper((string)($c['clase_comprobante'] ?? 'FACTURA'));
            $esRest = $clase === 'NOTA_CREDITO';
            $bases = $c['bases'] ?? [];
            foreach ($bases as $ali => $base) {
                if ($ali === 'exento' || $ali === 'no_gravado') { continue; }
                $base = (float)$base;
                $iva = (float)($c['iva_por_alicuota'][$ali] ?? 0);
                if ($base <= 0 && $iva <= 0) { continue; }
                $codAli = Fiscal::codigoAlicuotaAfip((float)$ali);
                if ($codAli === null) { continue; }
                if ($esRest) {
                    // Concepto; CodAliq; Neto; Credito facturado
                    $rowsRestCredito[] = implode(';', [
                        (string)$conceptoCompra, (string)$codAli, self::imp($base), self::imp($iva),
                    ]);
                } else {
                    // Concepto; CodAliq; Neto; Credito facturado; Credito computable
                    $rowsCredito[] = implode(';', [
                        (string)$conceptoCompra, (string)$codAli, self::imp($base), self::imp($iva), self::imp($iva),
                    ]);
                }
            }
        }

        $mk = static function (string $label, array $rows, string $prefix, string $periodo): array {
            $contenido = empty($rows) ? '' : implode("\r\n", $rows) . "\r\n";
            return [
                'label' => $label,
                'filename' => 'IvaSimple_' . $prefix . '_' . $periodo . '.csv',
                'rows' => $rows,
                'contenido' => $contenido,
            ];
        };
        $archivos = [
            'ventas' => $mk('Débito Fiscal (Ventas)', $rowsDebito, 'Ventas', $periodo),
            'ventas_rest' => $mk('Restitución Débito Fiscal (NC/ND Ventas)', $rowsRestDebito, 'Ventas_Rest', $periodo),
            'compras' => $mk('Crédito Fiscal (Compras)', $rowsCredito, 'Compras', $periodo),
            'compras_rest' => $mk('Restitución Crédito Fiscal (NC/ND Compras)', $rowsRestCredito, 'Compras_Rest', $periodo),
        ];
        return [
            'archivos' => $archivos,
            'warnings' => array_values(array_unique($warnings)),
            'resumen' => $this->libro->resumen($desde, $hasta),
            'periodo' => $periodo,
            'desde' => $desde,
            'hasta' => $hasta,
        ];
    }

    public function contenido(string $periodo, string $formato): string
    {
        $data = $this->generar($periodo);
        if (!isset($data['archivos'][$formato])) {
            throw new InvalidArgumentException('Formato de exportación IVA Simple inválido.');
        }
        return $data['archivos'][$formato]['contenido'];
    }
}
