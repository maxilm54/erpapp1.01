<?php

use Dompdf\Dompdf;
use Dompdf\Options;

require_once BASE_PATH . '/vendor/autoload.php';
require_once BASE_PATH . '/app/models/Pago.php';
require_once BASE_PATH . '/app/models/Devolucion.php';
require_once BASE_PATH . '/app/models/Cobranza.php';
require_once BASE_PATH . '/app/models/ComprobanteFiscal.php';

class PdfService
{
    private Pago $pago;

    public function __construct()
    {
        $this->pago = new Pago();
    }

    public function generarReciboPago(int $pagoId): string
    {
        $pago = $this->pago->obtenerPagoCompleto($pagoId);

        if (!$pago) {
            throw new Exception('Pago no encontrado');
        }

        $html = $this->renderTemplate('pago', [
            'pago' => $pago
        ]);

        $dir = empresaStoragePath("pagos");
        $filename = "pago_{$pagoId}.pdf";
        $fullPath = $dir . '/' . $filename;

        $this->guardarPdf($html, $fullPath);

        return $fullPath;
    }

    public function regenerarReciboPago(int $pagoId): string
    {
        return $this->generarReciboPago($pagoId);
    }

    public function generarDevolucionPdf(int $devolucionId): string
    {
        $devModel = new Devolucion();
        $devolucion = $devModel->find($devolucionId);

        if (!$devolucion) {
            throw new Exception('Devolución no encontrada');
        }

        $html = $this->renderDevolucionTemplate($devolucion);

        $dir = empresaStoragePath("devoluciones");
        if (!is_dir($dir)) mkdir($dir, 0775, true);

        $filename = "devolucion_" . str_pad($devolucion['numero'], 6, '0', STR_PAD_LEFT) . ".pdf";
        $fullPath = $dir . '/' . $filename;

        $this->guardarPdf($html, $fullPath);

        return $fullPath;
    }

    /**
     * PDF de un comprobante fiscal (factura/NC/ND). Preparado para ARCA:
     * incluye letra, codigo, CAE, IVA discriminado, percepciones e IVA contenido.
     */
    public function generarComprobanteFiscalPdf(int $comprobanteId): string
    {
        $model = new ComprobanteFiscal();
        $comprobante = $model->find($comprobanteId);
        if (!$comprobante) {
            throw new Exception('Comprobante fiscal no encontrado');
        }
        $comprobante['detalle'] = $model->detalle($comprobanteId);
        $comprobante['tributos'] = $model->tributos($comprobanteId);

        extract($data = ['comprobante' => $comprobante]);
        $empresa = loadEmpresaFromDb();
        $logoPath = empresaLogoPath();
        $logo = ($logoPath && file_exists($logoPath))
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : '';

        ob_start();
        require BASE_PATH . '/app/views/pdf/comprobante_fiscal.php';
        $html = ob_get_clean();

        $dir = empresaStoragePath('fiscales');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $filename = 'comprobante_fiscal_' . $comprobanteId . '.pdf';
        $fullPath = $dir . '/' . $filename;
        $this->guardarPdf($html, $fullPath);
        return $fullPath;
    }

    /**
     * PDF de certificado de retención/percepción practicada.
     */
    public function generarCertificadoRetencionPdf(int $certificadoId): string
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT c.*, r.regimen_codigo, r.regimen_nombre, r.observaciones AS ret_observaciones,
                   r.estado AS ret_estado,
                   p.razon_social AS proveedor_nombre, p.cuit AS proveedor_cuit,
                   p.direccion AS proveedor_direccion, p.localidad AS proveedor_localidad,
                   p.numero_documento AS proveedor_numero_documento, p.tipo_documento AS proveedor_tipo_documento,
                   rr.nombre AS regimen_nombre_actual, rr.codigo AS regimen_codigo_actual,
                   j.nombre AS jurisdiccion_nombre,
                   op.numero AS orden_numero, op.fecha AS orden_fecha,
                   fc.tipo_fiscal AS factura_tipo, fc.numero AS factura_numero
            FROM certificados_retencion c
            JOIN retenciones r ON r.id = c.retencion_id
            JOIN proveedores p ON p.id = c.proveedor_id
            JOIN regimenes_retencion rr ON rr.id = c.regimen_id
            LEFT JOIN jurisdicciones j ON j.id = c.jurisdiccion_id
            JOIN ordenes_pago op ON op.id = c.orden_pago_id
            LEFT JOIN facturas_compra fc ON fc.id = op.factura_compra_id
            WHERE c.id = ?
        ");
        $stmt->execute([$certificadoId]);
        $certificado = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$certificado) {
            throw new Exception('Certificado de retención no encontrado.');
        }
        $empresa = loadEmpresaFromDb();
        $logoPath = empresaLogoPath();
        $logo = ($logoPath && file_exists($logoPath))
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : '';
        ob_start();
        require BASE_PATH . '/app/views/pdf/certificado_retencion.php';
        $html = ob_get_clean();

        $dir = empresaStoragePath('certificados');
        if (!is_dir($dir)) { mkdir($dir, 0775, true); }
        $filename = 'certificado_retencion_' . $certificadoId . '.pdf';
        $fullPath = $dir . '/' . $filename;
        $this->guardarPdf($html, $fullPath);
        $db->prepare("UPDATE certificados_retencion SET pdf_path = ? WHERE id = ?")
           ->execute([$fullPath, $certificadoId]);
        return $fullPath;
    }

    /**
     * PDF de una cobranza: pagos, cheques, aplicaciones, saldo a favor y
     * retenciones/impuestos informados.
     */
    public function generarCobranzaPdf(int $cobranzaId): string
    {
        $cobranzaModel = new Cobranza();
        $cobranza = $cobranzaModel->find($cobranzaId);
        if (!$cobranza) {
            throw new Exception('Cobranza no encontrada');
        }

        $retenciones = $this->retencionesDeCobranza($cobranzaId);

        $html = $this->renderCobranzaTemplate($cobranza, $retenciones);

        $dir = empresaStoragePath('cobranzas');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = 'cobranza_' . str_pad((string)$cobranza['numero'], 6, '0', STR_PAD_LEFT) . '.pdf';
        $fullPath = $dir . '/' . $filename;
        $this->guardarPdf($html, $fullPath);
        return $fullPath;
    }

    private function renderCobranzaTemplate(array $cobranza, array $retenciones = []): string
    {
        extract($data = [
            'cobranza' => $cobranza,
            'retenciones' => $retenciones,
        ]);
        $empresa = loadEmpresaFromDb();
        $logoPath = empresaLogoPath();
        $logo = ($logoPath && file_exists($logoPath))
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : '';

        ob_start();
        require BASE_PATH . '/app/views/pdf/cobranza.php';
        return ob_get_clean();
    }

    private function retencionesDeCobranza(int $cobranzaId): array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT r.*, reg.nombre AS regimen_nombre, j.nombre AS jurisdiccion_nombre
                FROM retenciones r
                INNER JOIN pagos p ON p.id = r.pago_id
                LEFT JOIN regimenes_retencion reg ON reg.id = r.regimen_id
                LEFT JOIN jurisdicciones j ON j.id = r.jurisdiccion_id
                WHERE p.cobranza_id = ?
                ORDER BY r.id
            ");
            $stmt->execute([$cobranzaId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }

    private function renderDevolucionTemplate(array $devolucion): string
    {
        extract($data = [
            'devolucion' => $devolucion,
        ]);
        $empresa = loadEmpresaFromDb();
        $logoPath = empresaLogoPath();
        $logo = ($logoPath && file_exists($logoPath))
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : '';

        ob_start();
        require BASE_PATH . "/app/views/pdf/devolucion.php";
        return ob_get_clean();
    }

    private function guardarPdf(string $html, string $path): void
    {
        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4');
        $dompdf->render();

        file_put_contents($path, $dompdf->output());
    }

    private function renderTemplate(string $template, array $data): string
    {
        extract($data);
        $empresa = loadEmpresaFromDb();

        ob_start();
        require BASE_PATH . "/app/views/mails/{$template}.php";
        return ob_get_clean();
    }
}
