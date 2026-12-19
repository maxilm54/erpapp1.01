<?php
require_once BASE_PATH . '/app/core/Database.php';
require_once BASE_PATH . '/app/helpers/Fiscal.php';

/**
 * Integracion ARCA (ex AFIP) para facturacion electronica:
 *  - WSAA: autenticacion (TRA firmado + loginCms), cache de token/sign.
 *  - WSFEv1: FECompUltimoAutorizado, FECompConsultar, FECAESolicitar.
 *
 * Los certificados y claves van en storage/empresa_{tenantId}/arca/ y nunca
 * al repositorio ni a public/. El TA/token y la clave privada no se loguean.
 */
final class ArcaService
{
    private const WSAA_HOMO = 'https://wsaahomo.afip.gov.ar/ws/services/LoginCms';
    private const WSAA_PROD = 'https://wsaa.afip.gov.ar/ws/services/LoginCms';
    private const WSFEv1_HOMO = 'https://wswhomo.afip.gov.ar/wsfev1/service.asmx';
    private const WSFEv1_PROD = 'https://servicios1.afip.gov.ar/wsfev1/service.asmx';

    private PDO $db;
    private array $credenciales;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->credenciales = $this->cargarCredenciales();
    }

    public function configurado(): bool
    {
        return !empty($this->credenciales['activo'])
            && !empty($this->credenciales['cuit'])
            && !empty($this->credenciales['certificado_path'])
            && !empty($this->credenciales['clave_path'])
            && is_file((string)$this->credenciales['certificado_path'])
            && is_file((string)$this->credenciales['clave_path']);
    }

    public function ambiente(): string
    {
        return strtoupper((string)($this->credenciales['ambiente'] ?? 'HOMOLOGACION')) === 'PRODUCCION'
            ? 'PRODUCCION' : 'HOMOLOGACION';
    }

    public function credenciales(): array
    {
        return $this->credenciales;
    }

    private function wsaaUrl(): string
    {
        return $this->ambiente() === 'PRODUCCION' ? self::WSAA_PROD : self::WSAA_HOMO;
    }

    private function wsfev1Url(): string
    {
        return $this->ambiente() === 'PRODUCCION' ? self::WSFEv1_PROD : self::WSFEv1_HOMO;
    }

    /**
     * Devuelve token/sign vigentes (renueva por WSAA si hace falta).
     * @return array{token:string,sign:string,cuit:string}
     */
    public function obtenerTokenSign(): array
    {
        $this->exigirConfigurado();
        $expira = !empty($this->credenciales['token_expira']) ? strtotime((string)$this->credenciales['token_expira']) : 0;
        if (!empty($this->credenciales['token']) && !empty($this->credenciales['sign'])
            && $expira !== false && $expira > time() + 300) {
            return [
                'token' => (string)$this->credenciales['token'],
                'sign' => (string)$this->credenciales['sign'],
                'cuit' => Fiscal::normalizarNumero((string)$this->credenciales['cuit']),
            ];
        }

        $fechaHora = date('Y-m-d\TH:i:s\Z', time() - 60);
        $fechaVto = date('Y-m-d\TH:i:s\Z', time() + 600);
        $tra = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<loginTicketRequest version="1.0">'
            . '<header>'
            . '<uniqueId>' . (int)(microtime(true) * 1000) . '</uniqueId>'
            . '<generationTime>' . $fechaHora . '</generationTime>'
            . '<expirationTime>' . $fechaVto . '</expirationTime>'
            . '</header>'
            . '<service>wsfe</service>'
            . '</loginTicketRequest>';

        $traFile = tempnam(sys_get_temp_dir(), 'tra_');
        $cmsFile = tempnam(sys_get_temp_dir(), 'cms_');
        try {
            file_put_contents($traFile, $tra);
            $cert = realpath((string)$this->credenciales['certificado_path']) ?: (string)$this->credenciales['certificado_path'];
            $key = realpath((string)$this->credenciales['clave_path']) ?: (string)$this->credenciales['clave_path'];
            $ok = @openssl_pkcs7_sign(
                $traFile,
                $cmsFile,
                $cert,
                [$key, ''],
                [],
                PKCS7_BINARY | PKCS7_NOINTERN | PKCS7_NOSMIMECAP
            );
            if (!$ok) {
                throw new RuntimeException('No se pudo firmar el TRA con el certificado/clave ARCA. Verifique los archivos y que la clave no tenga passphrase.');
            }
            $signed = (string)file_get_contents($cmsFile);
            $partes = preg_split("/\r?\n\r?\n/", $signed, 2);
            $cmsBase64 = preg_replace('/\s+/', '', $partes[1] ?? $signed);
            if ($cmsBase64 === '') {
                throw new RuntimeException('No se pudo obtener el CMS firmado para WSAA.');
            }
        } finally {
            @unlink($traFile);
            @unlink($cmsFile);
        }

        $soap = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:wsaa="http://wsaa.view.sua.dvadac.desein.afip.gov">'
            . '<soapenv:Header/>'
            . '<soapenv:Body>'
            . '<wsaa:loginCms>'
            . '<wsaa:in0>' . $cmsBase64 . '</wsaa:in0>'
            . '</wsaa:loginCms>'
            . '</soapenv:Body>'
            . '</soapenv:Envelope>';

        $respuesta = $this->httpPost($this->wsaaUrl(), $soap, '');
        $loginXml = $this->extraerLoginCmsReturn($respuesta);
        $xml = @simplexml_load_string($loginXml);
        if ($xml === false) {
            throw new RuntimeException('Respuesta WSAA invalida: ' . substr(strip_tags($respuesta), 0, 300));
        }
        $token = (string)($xml->credentials->token ?? $xml->token ?? '');
        $sign = (string)($xml->credentials->sign ?? $xml->sign ?? '');
        $exp = (string)($xml->header->expirationTime ?? '');
        if ($token === '' || $sign === '') {
            throw new RuntimeException('WSAA no devolvio token/sign. Verifique el certificado y el servicio wsfe autorizado.');
        }
        $expiraTs = $exp !== '' ? strtotime($exp) : false;
        $expiraSql = $expiraTs ? date('Y-m-d H:i:s', $expiraTs) : date('Y-m-d H:i:s', time() + 600);

        $this->db->prepare(
            "UPDATE arca_credenciales SET token = ?, sign = ?, token_expira = ? WHERE id = 1"
        )->execute([$token, $sign, $expiraSql]);
        $this->credenciales['token'] = $token;
        $this->credenciales['sign'] = $sign;
        $this->credenciales['token_expira'] = $expiraSql;

        return ['token' => $token, 'sign' => $sign, 'cuit' => Fiscal::normalizarNumero((string)$this->credenciales['cuit'])];
    }

    private function extraerLoginCmsReturn(string $respuesta): string
    {
        $xml = @simplexml_load_string($respuesta);
        if ($xml !== false) {
            $xml->registerXPathNamespace('soap', 'http://schemas.xmlsoap.org/soap/envelope/');
            $nodes = $xml->xpath('//*[local-name()="loginCmsReturn"]');
            if ($nodes && isset($nodes[0])) {
                $txt = (string)$nodes[0];
                if (str_contains($txt, '<loginTicketResponse')) {
                    return $txt;
                }
                return html_entity_decode($txt, ENT_QUOTES | ENT_XML1, 'UTF-8');
            }
        }
        if (preg_match('/<loginCmsReturn>(.*?)<\/loginCmsReturn>/s', $respuesta, $m)) {
            return html_entity_decode($m[1], ENT_QUOTES | ENT_XML1, 'UTF-8');
        }
        // Algunos entornos devuelven el XML del ticket directo.
        if (str_contains($respuesta, '<loginTicketResponse')) {
            return $respuesta;
        }
        throw new RuntimeException('WSAA no devolvio loginCmsReturn: ' . substr(strip_tags($respuesta), 0, 300));
    }

    private function httpPost(string $url, string $body, string $soapAction): string
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('La extension PHP cURL es necesaria para ARCA.');
        }
        $ch = curl_init($url);
        $headers = [
            'Content-Type: text/xml; charset=utf-8',
            'SOAPAction: ' . $soapAction,
            'Content-Length: ' . strlen($body),
        ];
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 45,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'ERP-Fiscal/1.0',
        ]);
        $resp = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($resp === false) {
            throw new RuntimeException('Error de conexion con ARCA: ' . $err);
        }
        if ($code >= 500) {
            throw new RuntimeException('ARCA devolvio HTTP ' . $code . ': ' . substr(strip_tags((string)$resp), 0, 300));
        }
        return (string)$resp;
    }

    /**
     * Ejecuta un metodo WSFEv1 y devuelve el XML de la respuesta como SimpleXMLElement.
     */
    private function wsfeCall(string $metodo, string $innerXml): SimpleXMLElement
    {
        $auth = $this->obtenerTokenSign();
        $cuit = htmlspecialchars($auth['cuit'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $token = htmlspecialchars($auth['token'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $sign = htmlspecialchars($auth['sign'], ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $soap = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ar="http://ar.gov.afip.dif.FEV1/">'
            . '<soapenv:Header/>'
            . '<soapenv:Body>'
            . '<ar:' . $metodo . '>'
            . '<ar:Auth><ar:Token>' . $token . '</ar:Token><ar:Sign>' . $sign . '</ar:Sign><ar:Cuit>' . $cuit . '</ar:Cuit></ar:Auth>'
            . $innerXml
            . '</ar:' . $metodo . '>'
            . '</soapenv:Body>'
            . '</soapenv:Envelope>';

        $resp = $this->httpPost($this->wsfev1Url(), $soap, 'http://ar.gov.afip.dif.FEV1/' . $metodo);
        $xml = @simplexml_load_string($resp);
        if ($xml === false) {
            throw new RuntimeException('Respuesta WSFEv1 invalida: ' . substr(strip_tags($resp), 0, 300));
        }
        // SOAP Fault?
        $fault = $xml->xpath('//*[local-name()="Fault"]');
        if ($fault) {
            $faultString = $fault[0]->xpath('.//*[local-name()="faultstring"]');
            throw new RuntimeException('WSFEv1 Fault: ' . (string)($faultString[0] ?? 'error desconocido'));
        }
        $result = $xml->xpath('//*[local-name()="' . $metodo . 'Result"]');
        if (!$result) {
            throw new RuntimeException('WSFEv1 no devolvio ' . $metodo . 'Result.');
        }
        // Convertir el nodo resultado a SimpleXML independiente.
        $resultXml = $result[0]->asXML();
        $res = @simplexml_load_string($resultXml);
        if ($res === false) {
            throw new RuntimeException('No se pudo interpretar la respuesta de WSFEv1.');
        }
        $this->verificarErroresArca($res);
        return $res;
    }

    private function verificarErroresArca(SimpleXMLElement $res): void
    {
        $errors = $res->xpath('.//*[local-name()="Errors"]//*[local-name()="Err"]');
        if ($errors) {
            $msgs = [];
            foreach ($errors as $err) {
                $code = (string)($err->xpath('./*[local-name()="Code"]')[0] ?? '');
                $msg = (string)($err->xpath('./*[local-name()="Msg"]')[0] ?? '');
                $msgs[] = trim($code . ' ' . $msg);
            }
            if ($msgs) {
                throw new RuntimeException('ARCA rechazo la operacion: ' . implode(' | ', $msgs));
            }
        }
    }

    public function ultimoAutorizado(int $puntoVenta, int $tipoComprobante): int
    {
        $res = $this->wsfeCall('FECompUltimoAutorizado',
            '<ar:PtoVta>' . $puntoVenta . '</ar:PtoVta><ar:CbteTipo>' . $tipoComprobante . '</ar:CbteTipo>'
        );
        $nro = $res->xpath('.//*[local-name()="CbteNro"]');
        return (int)($nro[0] ?? 0);
    }

    /**
     * Consulta un comprobante ya autorizado por ARCA (para recuperar CAE tras timeout).
     */
    public function consultarComprobante(int $puntoVenta, int $tipoComprobante, int $numero): ?array
    {
        $res = $this->wsfeCall('FECompConsultar',
            '<ar:FeCompConsReq>'
            . '<ar:CbteTipo>' . $tipoComprobante . '</ar:CbteTipo>'
            . '<ar:CbteNro>' . $numero . '</ar:CbteNro>'
            . '<ar:PtoVta>' . $puntoVenta . '</ar:PtoVta>'
            . '</ar:FeCompConsReq>'
        );
        $get = $res->xpath('.//*[local-name()="ResultGet"]');
        if (!$get) {
            return null;
        }
        $g = $get[0];
        $cae = (string)($g->xpath('./*[local-name()="CodAutorizacion"]')[0] ?? '');
        if ($cae === '') {
            return null;
        }
        $vto = (string)($g->xpath('./*[local-name()="FchVto"]')[0] ?? '');
        $vtoSql = strlen($vto) === 8 ? substr($vto, 0, 4) . '-' . substr($vto, 4, 2) . '-' . substr($vto, 6, 2) : $vto;
        return ['cae' => $cae, 'vencimiento' => $vtoSql, 'resultado' => 'A'];
    }

    /**
     * Solicita el CAE de un comprobante ya guardado en comprobantes_fiscales.
     * Antes de pedir, consulta el ultimo autorizado y el comprobante para ser
     * idempotente ante timeouts.
     *
     * @return array{cae:string,vencimiento:string,resultado:string,observaciones:array}
     */
    public function solicitarCae(int $comprobanteFiscalId): array
    {
        $this->exigirConfigurado();
        $st = $this->db->prepare("SELECT * FROM comprobantes_fiscales WHERE id = ?");
        $st->execute([$comprobanteFiscalId]);
        $cb = $st->fetch(PDO::FETCH_ASSOC);
        if (!$cb) {
            throw new RuntimeException('Comprobante fiscal no encontrado.');
        }
        if (!in_array($cb['estado'], ['PENDIENTE', 'BORRADOR', 'RECHAZADO'], true)) {
            throw new RuntimeException('El comprobante no esta en estado para solicitar CAE (' . $cb['estado'] . ').');
        }
        $puntoVenta = (int)$cb['punto_venta'];
        $tipo = (int)$cb['codigo_afip'];
        $numero = (int)$cb['numero'];

        // Idempotencia: si ARCA ya tiene autorizado este numero, recuperar CAE.
        try {
            $ultimo = $this->ultimoAutorizado($puntoVenta, $tipo);
            if ($ultimo >= $numero) {
                $existente = $this->consultarComprobante($puntoVenta, $tipo, $numero);
                if ($existente && !empty($existente['cae'])) {
                    return $existente + ['observaciones' => []];
                }
            }
        } catch (Throwable $e) {
            // Si falla la consulta previa, seguir con la solicitud (ARCA validara).
        }

        $detalleStmt = $this->db->prepare("SELECT * FROM comprobantes_fiscales_detalle WHERE comprobante_fiscal_id = ? ORDER BY id");
        $detalleStmt->execute([$comprobanteFiscalId]);
        $detalle = $detalleStmt->fetchAll(PDO::FETCH_ASSOC);
        $tribStmt = $this->db->prepare("
            SELECT * FROM comprobante_tributos
            WHERE comprobante_modulo = 'COMPROBANTE_FISCAL' AND comprobante_id = ?
            ORDER BY id
        ");
        $tribStmt->execute([$comprobanteFiscalId]);
        $tributos = $tribStmt->fetchAll(PDO::FETCH_ASSOC);

        $moneda = strtoupper((string)($cb['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'DOL' : 'PES';
        $cotizacion = $moneda === 'PES' ? 1 : (float)$cb['cotizacion'];
        $letra = strtoupper((string)$cb['letra']);
        $total = round((float)$cb['total'], 2);
        $percepciones = round((float)$cb['percepciones'], 2);
        $impTrib = $percepciones;

        if ($letra === 'C') {
            $impNeto = round($total - $percepciones, 2);
            $impTotConc = 0.00;
            $impOpEx = 0.00;
            $impIva = 0.00;
        } else {
            $impNeto = round((float)$cb['neto_gravado'], 2);
            $impTotConc = round((float)$cb['neto_no_gravado'], 2);
            $impOpEx = round((float)$cb['exento'], 2);
            $impIva = round((float)$cb['iva_21'] + (float)$cb['iva_105'] + (float)$cb['iva_27']
                + (float)$cb['iva_5'] + (float)$cb['iva_25'], 2);
        }

        $docTipo = (int)($cb['doc_tipo_receptor'] ?? 99);
        $docNro = $docTipo === 99 ? 0 : (int)Fiscal::normalizarNumero((string)($cb['doc_numero_receptor'] ?? '0'));
        $fecha = str_replace('-', '', (string)$cb['fecha']);

        $xml = '<ar:FeCAEReq><ar:FeCabReq><ar:CantReg>1</ar:CantReg><ar:PtoVta>' . $puntoVenta . '</ar:PtoVta><ar:CbteTipo>' . $tipo . '</ar:CbteTipo></ar:FeCabReq>';
        $xml .= '<ar:FeDetReq><ar:FECAEDetRequest>';
        $xml .= '<ar:Concepto>' . (int)$cb['concepto'] . '</ar:Concepto>';
        $xml .= '<ar:DocTipo>' . $docTipo . '</ar:DocTipo><ar:DocNro>' . $docNro . '</ar:DocNro>';
        $xml .= '<ar:CbteDesde>' . $numero . '</ar:CbteDesde><ar:CbteHasta>' . $numero . '</ar:CbteHasta>';
        $xml .= '<ar:CbteFch>' . $fecha . '</ar:CbteFch>';
        $xml .= '<ar:ImpTotal>' . number_format($total, 2, '.', '') . '</ar:ImpTotal>';
        $xml .= '<ar:ImpTotConc>' . number_format($impTotConc, 2, '.', '') . '</ar:ImpTotConc>';
        $xml .= '<ar:ImpNeto>' . number_format($impNeto, 2, '.', '') . '</ar:ImpNeto>';
        $xml .= '<ar:ImpOpEx>' . number_format($impOpEx, 2, '.', '') . '</ar:ImpOpEx>';
        $xml .= '<ar:ImpIVA>' . number_format($impIva, 2, '.', '') . '</ar:ImpIVA>';
        $xml .= '<ar:ImpTrib>' . number_format($impTrib, 2, '.', '') . '</ar:ImpTrib>';
        if ((int)$cb['concepto'] !== 1) {
            $sd = str_replace('-', '', (string)($cb['servicio_desde'] ?? ''));
            $sh = str_replace('-', '', (string)($cb['servicio_hasta'] ?? ''));
            if ($sd === '' || $sh === '') {
                throw new RuntimeException('Faltan fechas de periodo de servicio para el CAE.');
            }
            $xml .= '<ar:FchServDesde>' . $sd . '</ar:FchServDesde>';
            $xml .= '<ar:FchServHasta>' . $sh . '</ar:FchServHasta>';
            $vp = str_replace('-', '', (string)($cb['vencimiento_pago'] ?? ''));
            if ($vp !== '') {
                $xml .= '<ar:FchVtoPago>' . $vp . '</ar:FchVtoPago>';
            }
        }
        $xml .= '<ar:MonId>' . $moneda . '</ar:MonId><ar:MonCotiz>' . number_format($cotizacion, 6, '.', '') . '</ar:MonCotiz>';
        if (!empty($cb['comprobante_asociado_id'])) {
            $stA = $this->db->prepare("SELECT * FROM comprobantes_fiscales WHERE id = ?");
            $stA->execute([(int)$cb['comprobante_asociado_id']]);
            $asoc = $stA->fetch(PDO::FETCH_ASSOC);
            if (!$asoc) {
                throw new RuntimeException('No se encontro el comprobante asociado para informar CbtesAsoc.');
            }
            $xml .= '<ar:CbtesAsoc><ar:CbteAsoc>'
                . '<ar:Tipo>' . (int)$asoc['codigo_afip'] . '</ar:Tipo>'
                . '<ar:PtoVta>' . (int)$asoc['punto_venta'] . '</ar:PtoVta>'
                . '<ar:Nro>' . (int)$asoc['numero'] . '</ar:Nro>'
                . '<ar:Cuit>' . htmlspecialchars(Fiscal::normalizarNumero((string)($asoc['cuit_emisor'] ?? '')), ENT_XML1) . '</ar:Cuit>'
                . '<ar:CbteFch>' . str_replace('-', '', (string)$asoc['fecha']) . '</ar:CbteFch>'
                . '</ar:CbteAsoc></ar:CbtesAsoc>';
        }
        if ($impTrib > 0) {
            $tributosArca = array_values(array_filter($tributos, static function ($t) {
                return strtoupper((string)($t['modo'] ?? 'AGREGAR')) !== 'INCLUIDO';
            }));
            if (!empty($tributosArca)) {
                $xml .= '<ar:Tributos>';
                foreach ($tributosArca as $t) {
                    $idTrib = (int)($t['tributo_afip_id'] ?? 0);
                    if ($idTrib <= 0) {
                        $idTrib = match (strtoupper((string)$t['tipo'])) {
                            'PERCEPCION_IVA' => 6,
                            'PERCEPCION_IIBB' => 7,
                            'IIBB' => 5,
                            'MUNICIPAL' => 3,
                            'IMPUESTO_INTERNO' => 4,
                            default => 99,
                        };
                    }
                    $desc = (string)($t['descripcion'] ?? '');
                    $xml .= '<ar:Tributo>'
                        . '<ar:Id>' . $idTrib . '</ar:Id>'
                        . '<ar:Desc>' . htmlspecialchars(substr($desc !== '' ? $desc : 'Tributo', 0, 80), ENT_XML1) . '</ar:Desc>'
                        . '<ar:BaseImp>' . number_format((float)$t['base_imponible'], 2, '.', '') . '</ar:BaseImp>'
                        . '<ar:Alic>' . number_format((float)$t['alicuota'], 2, '.', '') . '</ar:Alic>'
                        . '<ar:Importe>' . number_format((float)$t['importe'], 2, '.', '') . '</ar:Importe>'
                        . '</ar:Tributo>';
                }
                $xml .= '</ar:Tributos>';
            }
        }
        if ($letra !== 'C') {
            $porAli = [];
            foreach ($detalle as $d) {
                if (strtoupper((string)($d['tratamiento_iva'] ?? 'GRAVADO')) !== 'GRAVADO') { continue; }
                $ali = round((float)$d['alicuota_iva'], 2);
                $base = $moneda === 'PES' ? (float)$d['neto_ars'] : (float)$d['neto_usd'];
                $iva = $moneda === 'PES' ? (float)$d['iva_ars'] : (float)$d['iva_usd'];
                $clave = number_format($ali, 2, '.', '');
                if (!isset($porAli[$clave])) {
                    $porAli[$clave] = ['alicuota' => $ali, 'base' => 0.0, 'iva' => 0.0];
                }
                $porAli[$clave]['base'] += $base;
                $porAli[$clave]['iva'] += $iva;
            }
            if (empty($porAli) && $impIva == 0.0) {
                $porAli['0.00'] = ['alicuota' => 0.0, 'base' => $impNeto, 'iva' => 0.0];
            }
            if (!empty($porAli)) {
                $xml .= '<ar:Iva>';
                foreach ($porAli as $p) {
                    $codIva = Fiscal::codigoAlicuotaAfip((float)$p['alicuota']);
                    if ($codIva === null) {
                        throw new RuntimeException('Alicuota IVA no reconocida por ARCA: ' . $p['alicuota']);
                    }
                    $xml .= '<ar:AlicIva>'
                        . '<ar:Id>' . $codIva . '</ar:Id>'
                        . '<ar:BaseImp>' . number_format((float)$p['base'], 2, '.', '') . '</ar:BaseImp>'
                        . '<ar:Importe>' . number_format((float)$p['iva'], 2, '.', '') . '</ar:Importe>'
                        . '</ar:AlicIva>';
                }
                $xml .= '</ar:Iva>';
            }
        }
        // Condicion frente al IVA del receptor (obligatoria RG 5616 / manual 4.8).
        $xml .= '<ar:CondicionIVAReceptorId>' . (int)($cb['condicion_iva_receptor_id'] ?? 5) . '</ar:CondicionIVAReceptorId>';
        $xml .= '</ar:FECAEDetRequest></ar:FeDetReq></ar:FeCAEReq>';

        $this->db->prepare("UPDATE comprobantes_fiscales SET request_json = ? WHERE id = ?")
            ->execute([json_encode(['metodo' => 'FECAESolicitar', 'xml' => $xml], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $comprobanteFiscalId]);

        $res = $this->wsfeCall('FECAESolicitar', $xml);
        $cab = $res->xpath('.//*[local-name()="FeCabResp"]');
        $resultadoCab = $cab ? (string)($cab[0]->xpath('./*[local-name()="Resultado"]')[0] ?? '') : '';
        $detResp = $res->xpath('.//*[local-name()="FECAEDetResponse"]');
        $cae = '';
        $vto = '';
        $resultado = $resultadoCab;
        $observaciones = [];
        if ($detResp) {
            $d = $detResp[0];
            $resultado = (string)($d->xpath('./*[local-name()="Resultado"]')[0] ?? $resultado);
            $cae = (string)($d->xpath('./*[local-name()="CAE"]')[0] ?? '');
            $vto = (string)($d->xpath('./*[local-name()="CAEFchVto"]')[0] ?? '');
            foreach ($d->xpath('./*[local-name()="Observaciones"]//*[local-name()="Obs"]') as $obs) {
                $observaciones[] = trim((string)($obs->xpath('./*[local-name()="Code"]')[0] ?? '') . ' ' . (string)($obs->xpath('./*[local-name()="Msg"]')[0] ?? ''));
            }
        }
        $vtoSql = strlen($vto) === 8 ? substr($vto, 0, 4) . '-' . substr($vto, 4, 2) . '-' . substr($vto, 6, 2) : $vto;

        $this->db->prepare("UPDATE comprobantes_fiscales SET response_json = ? WHERE id = ?")
            ->execute([json_encode(['metodo' => 'FECAESolicitar', 'resultado' => $resultado, 'cae' => $cae, 'vencimiento' => $vtoSql, 'observaciones' => $observaciones], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $comprobanteFiscalId]);

        if ($cae !== '') {
            return ['cae' => $cae, 'vencimiento' => $vtoSql, 'resultado' => $resultado ?: 'A', 'observaciones' => $observaciones];
        }

        $errs = $res->xpath('.//*[local-name()="Errors"]//*[local-name()="Err"]');
        $msgs = [];
        if ($errs) {
            foreach ($errs as $err) {
                $code = (string)($err->xpath('./*[local-name()="Code"]')[0] ?? '');
                $msg = (string)($err->xpath('./*[local-name()="Msg"]')[0] ?? '');
                $msgs[] = trim($code . ' ' . $msg);
            }
        }
        if ($observaciones) { $msgs = array_merge($msgs, $observaciones); }
        throw new RuntimeException('ARCA no otorgo CAE: ' . (implode(' | ', $msgs) ?: 'resultado ' . $resultado));
    }

    private function cargarCredenciales(): array
    {
        try {
            $row = $this->db->query("SELECT * FROM arca_credenciales WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
            return $row ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    private function exigirConfigurado(): void
    {
        if (!$this->configurado()) {
            throw new RuntimeException(
                'ARCA no esta configurado. Cargue CUIT, certificado y clave en Facturacion -> Configuracion fiscal.'
            );
        }
    }
}
