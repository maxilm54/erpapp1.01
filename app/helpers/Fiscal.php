<?php
/**
 * Reglas y validaciones fiscales ARCA (ex AFIP) para el mercado local.
 *
 * Fuente normativa principal:
 *  - Regimen general de facturacion (RG 1415 y modificatorias, RG 4291, RG 5616/2024,
 *    RG 5762/2025 para comprobantes clase A desde 01/12/2025).
 *  - Manual del desarrollador WSFEv1 (RG 4291, version 4.8 del 01/12/2026):
 *    CondicionIVAReceptorId obligatoria para A/B/C desde 01/12/2026.
 *  - Ley 27.618 y RG 5003/2021: Factura A a monotributistas con leyenda especial.
 *  - RG 5866/2026: identificacion del comprador en consumidor final desde $10.000.000.
 *
 * No inventar codigos: los codigos de tipos de comprobante, condiciones IVA y
 * alicuotas coinciden con las tablas sembradas en la migracion 067.
 */
final class Fiscal
{
    public const COND_RI = 1;
    public const COND_EXENTO = 4;
    public const COND_CONSUMIDOR_FINAL = 5;
    public const COND_MONOTRIBUTO = 6;
    public const COND_NO_CATEGORIZADO = 7;
    public const COND_PROVEEDOR_EXTERIOR = 8;
    public const COND_CLIENTE_EXTERIOR = 9;
    public const COND_LIBERADO_19640 = 10;
    public const COND_MONOTRIBUTO_SOCIAL = 13;
    public const COND_NO_ALCANZADO = 15;
    public const COND_MONOTRIBUTO_PROMOVIDO = 16;

    public const CONDICIONES = [
        1  => 'IVA Responsable Inscripto',
        4  => 'IVA Sujeto Exento',
        5  => 'Consumidor Final',
        6  => 'Responsable Monotributo',
        7  => 'Sujeto No Categorizado',
        8  => 'Proveedor del Exterior',
        9  => 'Cliente del Exterior',
        10 => 'IVA Liberado - Ley 19.640',
        13 => 'Monotributista Social',
        15 => 'IVA No Alcanzado',
        16 => 'Monotributo Trabajador Independiente Promovido',
    ];

    public const TIPOS_DOCUMENTO = [
        80 => 'CUIT',
        86 => 'CUIL',
        87 => 'CDI',
        89 => 'LC',
        90 => 'LE',
        91 => 'CI Extranjera',
        92 => 'En Tramite',
        93 => 'Acta de Nacimiento',
        94 => 'Pasaporte',
        95 => 'CI Bs As RNP',
        96 => 'DNI',
        99 => 'Sin identificar / Ventas globales diarias',
    ];

    public const TRATAMIENTOS_IVA = [
        'GRAVADO'    => 'Gravado',
        'EXENTO'     => 'Exento',
        'NO_GRAVADO' => 'No gravado',
        'EXPORTACION'=> 'Exportacion',
    ];

    /** Codigo AFIP de alicuota IVA (FEParamGetTiposIva) por porcentaje. */
    public const ALICUOTAS_AFIP = [
        '0'    => 3,
        '10.5' => 4,
        '21'   => 5,
        '27'   => 6,
        '5'    => 8,
        '2.5'  => 9,
    ];

    public static function normalizarNumero(string $valor): string
    {
        return preg_replace('/\D+/', '', $valor) ?? '';
    }

    public static function formatearCuit(string $cuit): string
    {
        $n = self::normalizarNumero($cuit);
        if (strlen($n) !== 11) {
            return $cuit;
        }
        return substr($n, 0, 2) . '-' . substr($n, 2, 8) . '-' . substr($n, 10, 1);
    }

    /**
     * Valida formato (11 digitos) y digito verificador de CUIT/CUIL.
     */
    public static function validarCuit(?string $cuit): bool
    {
        $n = self::normalizarNumero((string)$cuit);
        if (strlen($n) !== 11) {
            return false;
        }
        // Prefijos validos de CUIT/CUIL en Argentina.
        $prefijo = substr($n, 0, 2);
        if (!in_array($prefijo, ['20', '23', '24', '27', '30', '33', '34'], true)) {
            return false;
        }
        $pesos = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];
        $suma = 0;
        for ($i = 0; $i < 10; $i++) {
            $suma += (int)$n[$i] * $pesos[$i];
        }
        $mod = $suma % 11;
        $digito = 11 - $mod;
        if ($digito === 11) {
            $digito = 0;
        } elseif ($digito === 10) {
            $digito = 9;
        }
        return $digito === (int)$n[10];
    }

    public static function esCuitValido(?string $valor): bool
    {
        $tipo = self::tipoDocumentoPorPrefijoCuit($valor);
        return $tipo !== null && self::validarCuit($valor);
    }

    private static function tipoDocumentoPorPrefijoCuit(?string $valor): ?int
    {
        $n = self::normalizarNumero((string)$valor);
        if (strlen($n) !== 11) {
            return null;
        }
        $p = substr($n, 0, 2);
        if (in_array($p, ['20', '23', '24', '27'], true)) {
            return 86; // CUIL
        }
        if (in_array($p, ['30', '33', '34'], true)) {
            return 80; // CUIT
        }
        return null;
    }

    /**
     * Valida el documento segun el codigo ARCA de tipo de documento.
     */
    public static function validarDocumento(?int $tipoDoc, ?string $numero): bool
    {
        $tipoDoc = (int)$tipoDoc;
        $n = self::normalizarNumero((string)$numero);

        if ($tipoDoc === 99) {
            return $n === '' || $n === '0';
        }
        if ($tipoDoc === 80 || $tipoDoc === 86) {
            return self::validarCuit($n);
        }
        if ($tipoDoc === 96) { // DNI
            return preg_match('/^\d{7,8}$/', $n) === 1;
        }
        if ($tipoDoc === 87) { // CDI
            return preg_match('/^\d{11}$/', $n) === 1;
        }
        if ($tipoDoc === 94) { // Pasaporte
            return preg_match('/^[A-Za-z0-9]{5,20}$/', trim((string)$numero)) === 1;
        }
        if ($tipoDoc === 89 || $tipoDoc === 90 || $tipoDoc === 91 || $tipoDoc === 95) {
            return $n !== '' && strlen($n) <= 20;
        }
        return $n !== '';
    }

    public static function esResponsableInscripto(?int $condicionId): bool
    {
        return (int)$condicionId === self::COND_RI;
    }

    public static function esMonotributo(?int $condicionId): bool
    {
        return in_array((int)$condicionId, [6, 13, 16], true);
    }

    public static function esExento(?int $condicionId): bool
    {
        return in_array((int)$condicionId, [4, 10], true);
    }

    public static function esMonotributoOExento(?int $condicionId): bool
    {
        return in_array((int)$condicionId, [4, 6, 10, 13, 16], true);
    }

    public static function emiteSoloFacturaC(?int $condicionEmisor): bool
    {
        return self::esMonotributoOExento($condicionEmisor);
    }

    public static function nombreCondicion(?int $id): string
    {
        return self::CONDICIONES[(int)$id] ?? ('Condicion ' . (int)$id);
    }

    public static function nombreTipoDocumento(?int $id): string
    {
        return self::TIPOS_DOCUMENTO[(int)$id] ?? ('Documento ' . (int)$id);
    }

    /**
     * Condiciones de receptor que ARCA admite para cada clase de comprobante.
     * Segun manual WSFEv1 4.8 / FEParamGetCondicionIvaReceptor.
     */
    public static function condicionesPermitidasParaLetra(string $letra): array
    {
        switch (strtoupper($letra)) {
            case 'A':
            case 'M':
                return [1, 6, 13, 16];
            case 'B':
                return [4, 5, 7, 8, 9, 10, 15];
            case 'C':
                return [1, 4, 5, 6, 7, 8, 9, 10, 13, 15, 16];
            case 'E':
                return [9]; // cliente del exterior / exportacion
            default:
                return [];
        }
    }

    public static function receptorValidoParaLetra(string $letra, ?int $condicionReceptor): bool
    {
        $letra = strtoupper($letra);
        if ($letra === 'C') {
            return isset(self::CONDICIONES[(int)$condicionReceptor]);
        }
        return in_array((int)$condicionReceptor, self::condicionesPermitidasParaLetra($letra), true);
    }

    /**
     * Matriz oficial emisor/receptor para operaciones locales.
     * Devuelve A, B, C o E. Devuelve null si falta condicion del emisor.
     */
    public static function letraVenta(?int $condicionEmisor, ?int $condicionReceptor, bool $exportacion = false): ?string
    {
        if ($exportacion) {
            return 'E';
        }
        if ($condicionEmisor === null || $condicionEmisor <= 0) {
            return null;
        }
        if (self::esMonotributoOExento($condicionEmisor)) {
            return 'C';
        }
        if (self::esResponsableInscripto($condicionEmisor)) {
            $receptor = $condicionReceptor !== null && $condicionReceptor > 0
                ? $condicionReceptor
                : self::COND_CONSUMIDOR_FINAL;
            // Desde RG 5003/2021 (Ley 27.618) al monotributista se le emite A.
            if (in_array($receptor, [1, 6, 13, 16], true)) {
                return 'A';
            }
            return 'B';
        }
        return null;
    }

    /**
     * Letra que deberia emitir un proveedor a nuestra empresa (compra recibida).
     */
    public static function letraCompraEsperada(?int $condicionProveedor, ?int $condicionEmpresa): ?string
    {
        return self::letraVenta($condicionProveedor, $condicionEmpresa);
    }

    /**
     * Codigo AFIP de tipo de comprobante por clase y letra.
     */
    public static function codigoAfipTipo(string $clase, string $letra): ?int
    {
        $clase = strtoupper($clase);
        $letra = strtoupper($letra);
        $mapa = [
            'FACTURA' => ['A' => 1, 'B' => 6, 'C' => 11, 'E' => 19, 'M' => 51],
            'NOTA_DEBITO' => ['A' => 2, 'B' => 7, 'C' => 12, 'E' => 20, 'M' => 52],
            'NOTA_CREDITO' => ['A' => 3, 'B' => 8, 'C' => 13, 'E' => 21, 'M' => 53],
            'RECIBO' => ['A' => 4, 'B' => 9, 'C' => 15, 'M' => 54],
        ];
        return $mapa[$clase][$letra] ?? null;
    }

    public static function nombreTipoComprobante(string $clase, string $letra): string
    {
        $nombres = [
            'FACTURA' => 'Factura',
            'NOTA_DEBITO' => 'Nota de Debito',
            'NOTA_CREDITO' => 'Nota de Credito',
            'RECIBO' => 'Recibo',
        ];
        return ($nombres[strtoupper($clase)] ?? ucfirst(strtolower($clase))) . ' ' . strtoupper($letra);
    }

    /**
     * Leyendas obligatorias segun la operacion.
     */
    public static function leyendas(?string $letra, ?int $condicionReceptor, ?int $condicionEmisor = null): array
    {
        $letra = strtoupper((string)$letra);
        $leyendas = [];
        if ($letra === 'A' && in_array((int)$condicionReceptor, [6, 13, 16], true)) {
            $leyendas[] = 'El credito fiscal discriminado en el presente comprobante, solo podra ser computado a efectos del Regimen de Sostenimiento e Inclusion Fiscal para Pequenos Contribuyentes de la Ley N. 27.618.';
        }
        if ($letra === 'B') {
            $leyendas[] = 'IVA Contenido';
        }
        if ($letra === 'C') {
            $leyendas[] = 'Comprobante C: no discrimina IVA';
        }
        if ($letra === 'M') {
            $leyendas[] = 'Factura M: operacion sujeta a retencion de IVA y Ganancias';
        }
        return $leyendas;
    }

    public static function codigoAlicuotaAfip(float $porcentaje): ?int
    {
        $clave = rtrim(rtrim(number_format($porcentaje, 2, '.', ''), '0'), '.');
        if ($clave === '' || $clave === '0.00') {
            $clave = '0';
        }
        return self::ALICUOTAS_AFIP[$clave] ?? null;
    }

    public static function alicuotaPorCodigoAfip(int $codigo): ?float
    {
        foreach (self::ALICUOTAS_AFIP as $pct => $cod) {
            if ($cod === $codigo) {
                return (float)$pct;
            }
        }
        return null;
    }

    /**
     * Devuelve faltantes de configuracion fiscal de la empresa para facturar.
     */
    public static function faltantesEmpresa(array $empresa): array
    {
        $faltan = [];
        if (empty($empresa['nombre'])) {
            $faltan[] = 'razon social';
        }
        if (!self::validarCuit($empresa['cuit'] ?? '')) {
            $faltan[] = 'CUIT valido';
        }
        $cond = (int)($empresa['condicion_iva_id'] ?? 0);
        if (!isset(self::CONDICIONES[$cond])) {
            $faltan[] = 'condicion frente al IVA';
        }
        if (empty($empresa['domicilio_fiscal']) && empty($empresa['direccion'])) {
            $faltan[] = 'domicilio fiscal';
        }
        return $faltan;
    }

    public static function validarEmpresaParaFacturar(array $empresa): void
    {
        $faltan = self::faltantesEmpresa($empresa);
        if ($faltan !== []) {
            throw new RuntimeException(
                'Complete los datos fiscales de la empresa antes de operar: ' . implode(', ', $faltan) . '.'
            );
        }
    }

    /**
     * Valida datos del receptor y devuelve [docTipo, docNum, condicion] normalizados.
     * Lanza excepcion si no cumple la normativa aplicable.
     */
    public static function validarReceptorVenta(
        string $letra,
        ?int $condicionReceptor,
        ?int $docTipo,
        ?string $docNum,
        float $totalDocumento,
        string $rol = 'cliente'
    ): array {
        $letra = strtoupper($letra);
        $condicionReceptor = $condicionReceptor !== null && $condicionReceptor > 0
            ? $condicionReceptor
            : self::COND_CONSUMIDOR_FINAL;

        if (!isset(self::CONDICIONES[$condicionReceptor])) {
            throw new RuntimeException('La condicion frente al IVA del receptor no es valida.');
        }
        if (!self::receptorValidoParaLetra($letra, $condicionReceptor)) {
            throw new RuntimeException(sprintf(
                'La condicion del receptor (%s) no corresponde a un comprobante %s. Revise la letra o la condicion fiscal del %s.',
                self::nombreCondicion($condicionReceptor), $letra, $rol
            ));
        }

        $docTipo = $docTipo !== null && $docTipo > 0 ? $docTipo : null;
        $docNum = self::normalizarNumero((string)$docNum);

        if ($letra === 'A' || $letra === 'M') {
            if ($docTipo === null || !in_array($docTipo, [80, 86], true)) {
                throw new RuntimeException('Un comprobante ' . $letra . ' exige CUIT/CUIL del receptor (tipo 80/86).');
            }
        }

        if ($docTipo === null) {
            $docTipo = $docNum !== '' ? 96 : 99;
        }
        if ($docTipo === 99 || $docNum === '' || $docNum === '0') {
            $docTipo = 99;
            $docNum = '';
            // RG 5866/2026: desde $10.000.000 en consumidor final hay que identificar al comprador.
            if (abs($totalDocumento) >= 10000000) {
                throw new RuntimeException(
                    'Para comprobantes de $10.000.000 o mas a consumidor final debe identificar al comprador con DNI, CUIL, CUIT o CDI.'
                );
            }
        }

        if ($docTipo !== 99 && !self::validarDocumento($docTipo, $docNum)) {
            throw new RuntimeException(sprintf(
                'El documento del receptor no es valido para el tipo %s (%s).',
                self::nombreTipoDocumento($docTipo), $docNum
            ));
        }

        if ($condicionReceptor !== self::COND_CONSUMIDOR_FINAL && $docTipo === 99) {
            throw new RuntimeException(
                'Un receptor que no es consumidor final debe informar CUIT/CUIL/DNI/Codigo de documento.'
            );
        }

        return [$docTipo, $docNum, $condicionReceptor];
    }

    public static function descripcionTratamiento(string $tratamiento): string
    {
        return self::TRATAMIENTOS_IVA[strtoupper($tratamiento)] ?? $tratamiento;
    }

    /**
     * Convierte un porcentaje a la etiqueta usada en formularios.
     */
    public static function porcentajeLabel(float $pct): string
    {
        return rtrim(rtrim(number_format($pct, 2, ',', '.'), '0'), ',') . '%';
    }
}
