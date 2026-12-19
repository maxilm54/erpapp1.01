<?php
require_once BASE_PATH . '/app/core/Database.php';

/**
 * Reglas fiscales ARCA para comprobantes.
 *
 * No emite contra WSFEv1: solo determina letra/codigo, guarda los datos
 * fiscales y deja preparado el terreno para la Fase G (WSAA/WSFEv1).
 */
final class FiscalService
{
    public const FACTURA_A = 1;
    public const NOTA_DEBITO_A = 2;
    public const NOTA_CREDITO_A = 3;
    public const RECIBO_A = 4;
    public const FACTURA_B = 6;
    public const NOTA_DEBITO_B = 7;
    public const NOTA_CREDITO_B = 8;
    public const RECIBO_B = 9;
    public const FACTURA_C = 11;
    public const NOTA_DEBITO_C = 12;
    public const NOTA_CREDITO_C = 13;
    public const RECIBO_C = 15;
    public const FACTURA_E = 19;
    public const FACTURA_M = 51;

    private PDO $db;
    private array $empresa;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->empresa = class_exists('Auth') && Auth::hasTenant()
            ? config('empresa')
            : [];
    }

    public function empresa(): array
    {
        return $this->empresa;
    }

    public function condicionEmisor(): ?int
    {
        $id = $this->empresa['condicion_iva_id'] ?? null;
        return $id !== null && $id !== '' ? (int)$id : null;
    }

    /**
     * Devuelve la condicion frente al IVA del receptor.
     * Si no se informa, asume Consumidor Final (5).
     */
    public function condicionReceptor(?int $id): int
    {
        return $id !== null && $id > 0 ? $id : 5;
    }

    /**
     * Determina la letra/codigo de una factura de venta.
     *
     * @return array{letra:string,codigo_afip:int,tipo_comprobante_id:?int,discrimina_iva:bool}
     */
    public function facturaVenta(?int $condicionReceptorId, ?int $condicionEmisorId = null): array
    {
        $emisor = $condicionEmisorId ?? $this->condicionEmisor();
        $receptor = $this->condicionReceptor($condicionReceptorId);

        // Monotributista o exento: siempre Factura C.
        if (in_array($emisor, [4, 6, 13, 16], true)) {
            return $this->resultado(self::FACTURA_C);
        }

        // Responsable Inscripto: A para RI y monotributo; B para el resto.
        if (in_array($receptor, [1, 6, 13, 16], true)) {
            return $this->resultado(self::FACTURA_A);
        }

        return $this->resultado(self::FACTURA_B);
    }

    public function notaCredito(string $letra): array
    {
        return match (strtoupper($letra)) {
            'A' => $this->resultado(self::NOTA_CREDITO_A),
            'B' => $this->resultado(self::NOTA_CREDITO_B),
            'C' => $this->resultado(self::NOTA_CREDITO_C),
            default => $this->resultado(self::NOTA_CREDITO_C),
        };
    }

    public function notaDebito(string $letra): array
    {
        return match (strtoupper($letra)) {
            'A' => $this->resultado(self::NOTA_DEBITO_A),
            'B' => $this->resultado(self::NOTA_DEBITO_B),
            'C' => $this->resultado(self::NOTA_DEBITO_C),
            default => $this->resultado(self::NOTA_DEBITO_C),
        };
    }

    /**
     * Busca el tipo de comprobante por codigo AFIP y letra.
     */
    public function tipo(int $codigoAfip, string $letra): ?array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM tipos_comprobante
                 WHERE codigo_afip = ? AND letra = ? AND activo = 1
                 LIMIT 1"
            );
            $stmt->execute([$codigoAfip, strtoupper($letra)]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    public function condicionesIva(): array
    {
        try {
            return $this->db->query(
                "SELECT id, nombre FROM condiciones_iva WHERE activo = 1 ORDER BY id"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }

    public function jurisdicciones(): array
    {
        try {
            return $this->db->query(
                "SELECT id, codigo_cm, nombre FROM jurisdicciones ORDER BY id"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }

    public function alicuotasIva(): array
    {
        try {
            return $this->db->query(
                "SELECT id, porcentaje, nombre FROM alicuotas_iva ORDER BY porcentaje"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Aplica los campos fiscales a un array de datos de comprobante.
     * No pisa lo que ya venga definido, salvo que se indique.
     */
    public function aplicarVenta(array &$data, string $clase = 'FACTURA', ?string $letraOriginal = null): void
    {
        $condReceptor = isset($data['condicion_iva_receptor_id'])
            ? (int)$data['condicion_iva_receptor_id']
            : null;

        $tipo = match (strtoupper($clase)) {
            'NOTA_CREDITO' => $this->notaCredito($letraOriginal ?? 'C'),
            'NOTA_DEBITO'  => $this->notaDebito($letraOriginal ?? 'C'),
            default        => $this->facturaVenta($condReceptor),
        };

        $data['letra'] = $data['letra'] ?? $tipo['letra'];
        $data['codigo_afip'] = $data['codigo_afip'] ?? $tipo['codigo_afip'];
        $data['tipo_comprobante_id'] = $data['tipo_comprobante_id'] ?? $tipo['tipo_comprobante_id'];
        $data['discrimina_iva'] = $tipo['discrimina_iva'];
        $data['condicion_iva_receptor_id'] = $condReceptor ?? 5;
    }

    /**
     * Letra interna para documentos que no son fiscales.
     */
    public function marcarInterno(array &$data, string $letra = 'X', ?int $codigoAfip = null): void
    {
        $data['letra'] = $letra;
        $data['codigo_afip'] = $codigoAfip;
        $data['estado_fiscal'] = 'NO_FISCAL';
        $data['tipo_comprobante_id'] = $this->tipoInterno($letra);
    }

    public function tipoInterno(string $letra): ?int
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT id FROM tipos_comprobante
                 WHERE codigo_afip IS NULL AND letra = ? AND activo = 1
                 LIMIT 1"
            );
            $stmt->execute([strtoupper($letra)]);
            $id = $stmt->fetchColumn();
            return $id !== false ? (int)$id : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Verifica que la empresa tenga los datos minimos para emitir un
     * comprobante fiscal. No se usa en documentos internos.
     */
    public function validarEmpresaFiscal(): void
    {
        $empresa = $this->empresa;
        $faltan = [];
        if (empty($empresa['cuit'])) $faltan[] = 'CUIT';
        if (empty($empresa['condicion_iva_id'])) $faltan[] = 'condicion frente al IVA';
        if (empty($empresa['domicilio_fiscal']) && empty($empresa['direccion'])) $faltan[] = 'domicilio fiscal';
        if ($faltan !== []) {
            throw new RuntimeException(
                'Complete los datos fiscales de la empresa antes de emitir: ' . implode(', ', $faltan) . '.'
            );
        }
    }

    private function resultado(int $codigoAfip): array
    {
        $letra = $this->letraDeCodigo($codigoAfip);
        $tipo = $this->tipo($codigoAfip, $letra);
        return [
            'letra' => $letra,
            'codigo_afip' => $codigoAfip,
            'tipo_comprobante_id' => $tipo ? (int)$tipo['id'] : null,
            'discrimina_iva' => $tipo ? (bool)$tipo['discrimina_iva'] : in_array($letra, ['A'], true),
        ];
    }

    public function letraDeCodigo(int $codigo): string
    {
        return match ($codigo) {
            1, 2, 3, 4 => 'A',
            6, 7, 8, 9 => 'B',
            11, 12, 13, 15 => 'C',
            19, 20, 21 => 'E',
            51, 52, 53, 54 => 'M',
            91 => 'R',
            default => 'X',
        };
    }
}
