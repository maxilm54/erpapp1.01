<?php
/**
 * Prueba integral del modulo fiscal ARCA sobre una base temporal creada
 * desde tenant_schema.sql. No toca tenants reales.
 *
 * Uso: php app/helpers/smoke_test_fiscal.php [--keep]
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo consola.');
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__, 2));
}

require_once BASE_PATH . '/app/bootstrap.php';
require_once BASE_PATH . '/app/models/Tenant.php';
require_once BASE_PATH . '/app/models/Cliente.php';
require_once BASE_PATH . '/app/models/Proveedor.php';
require_once BASE_PATH . '/app/models/ComprobanteFiscal.php';
require_once BASE_PATH . '/app/models/Facturacompra.php';
require_once BASE_PATH . '/app/models/Ordenpago.php';
require_once BASE_PATH . '/app/models/CajaBanco.php';
require_once BASE_PATH . '/app/services/LibroIvaService.php';
require_once BASE_PATH . '/app/services/IvaSimpleService.php';
require_once BASE_PATH . '/app/models/Configuracion.php';
require_once BASE_PATH . '/app/services/PdfService.php';
require_once BASE_PATH . '/app/helpers/Fiscal.php';

$keep = in_array('--keep', $argv, true);
$dbname = 'tenant_smoke_fiscal_' . date('His');
$pass = 0; $fail = 0; $details = [];

function fcheck(string $nombre, bool $ok, string $detalle = ''): void
{
    global $pass, $fail, $details;
    if ($ok) { $pass++; echo "  OK  {$nombre}\n"; }
    else { $fail++; echo "  FAIL {$nombre}" . ($detalle !== '' ? " :: {$detalle}" : '') . "\n"; $details[] = $nombre; }
}
function fapprox($a, $b, $tol = 0.02): bool { return abs((float)$a - (float)$b) <= $tol; }

try {
    $master = Database::getMaster();
    $master->exec("DROP DATABASE IF EXISTS `$dbname`");
    (new Tenant())->createDatabase($dbname);
    Database::connectTenant($dbname);
    $db = Database::getInstance();

    $_SESSION['user_id'] = 1;
    $_SESSION['tenant_id'] = 2;
    $_SESSION['tenant_dbname'] = $dbname;
    $db->exec("INSERT INTO users (id,nombre,email,rol,activo) VALUES (1,'Fiscal','fiscal@test.com','ADMIN',1)");

    echo "== Validacion CUIT y matriz de letras ==\n";
    fcheck('CUIT valido', Fiscal::validarCuit('20317787325'));
    fcheck('CUIT invalido rechazado', !Fiscal::validarCuit('20317787324'));
    fcheck('RI a RI = A', Fiscal::letraVenta(1, 1) === 'A');
    fcheck('RI a Monotributo = A (Ley 27.618)', Fiscal::letraVenta(1, 6) === 'A');
    fcheck('RI a Consumidor Final = B', Fiscal::letraVenta(1, 5) === 'B');
    fcheck('Monotributo a RI = C', Fiscal::letraVenta(6, 1) === 'C');
    fcheck('Exento a RI = C', Fiscal::letraVenta(4, 1) === 'C');
    fcheck('Acepta IVA 21%', Fiscal::codigoAlicuotaAfip(21) === 5);
    fcheck('Rechaza alicuota 12%', Fiscal::codigoAlicuotaAfip(12) === null);

    echo "== Maestros fiscales ==\n";
    $cli = new Cliente();
    $cliId = $cli->create([
        'razon_social' => 'Cliente RI SA', 'cuit' => '20317787325', 'numero_documento' => '20317787325',
        'tipo_documento' => 80, 'condicion_iva_id' => 1, 'ingresos_brutos' => '123-456', 'jurisdiccion_iibb' => 1,
        'email' => 'cli@test.com', 'telefono' => '1', 'localidad' => 'CABA', 'direccion' => 'Av 1', 'contacto' => 'X',
        'es_distribuidor' => 'No', 'nomenclador' => '', 'agente_percepcion' => 0, 'agente_retencion' => 0,
    ]);
    $cliRow = $db->query("SELECT * FROM clientes WHERE id = $cliId")->fetch(PDO::FETCH_ASSOC);
    fcheck('Cliente guarda condicion IVA y doc', (int)$cliRow['condicion_iva_id'] === 1 && $cliRow['numero_documento'] === '20317787325');
    $cliMonoId = $cli->create([
        'razon_social' => 'Cliente Mono', 'cuit' => '20123456786', 'numero_documento' => '20123456786',
        'tipo_documento' => 80, 'condicion_iva_id' => 6,
        'email' => '', 'telefono' => '', 'localidad' => '', 'direccion' => '', 'contacto' => '',
        'es_distribuidor' => 'No',
    ]);
    $cliCfId = $cli->create([
        'razon_social' => 'Consumidor Final', 'cuit' => '', 'numero_documento' => '',
        'tipo_documento' => 99, 'condicion_iva_id' => 5,
        'email' => '', 'telefono' => '', 'localidad' => '', 'direccion' => '', 'contacto' => '',
        'es_distribuidor' => 'No',
    ]);
    $prov = new Proveedor();
    $provRiId = $prov->save(['razon_social'=>'Proveedor RI','cuit'=>'20222222223','numero_documento'=>'20222222223','tipo_documento'=>80,'condicion_iva_id'=>1,'email'=>'','telefono'=>'','contacto'=>'','rubro'=>'Otros','localidad'=>'','direccion'=>'']);
    $provMono = $prov->save(['razon_social'=>'Proveedor Mono','cuit'=>'30777777773','numero_documento'=>'30777777773','tipo_documento'=>80,'condicion_iva_id'=>6,'email'=>'','telefono'=>'','contacto'=>'','rubro'=>'Otros','localidad'=>'','direccion'=>'']);
    $provRow = $db->query("SELECT * FROM proveedores WHERE id = $provRiId")->fetch(PDO::FETCH_ASSOC);
    fcheck('Proveedor guarda condicion IVA', (int)$provRow['condicion_iva_id'] === 1);

    $empresaRi = [
        'nombre' => 'Mi Empresa RI', 'cuit' => '20317787325', 'condicion_iva_id' => 1,
        'domicilio_fiscal' => 'Av. Siempre Viva 123', 'direccion' => 'Av. Siempre Viva 123',
        'ingresos_brutos' => '123456', 'inicio_actividades' => '2020-01-01', 'ambiente_arca' => 'HOMOLOGACION',
    ];

    echo "== Emision Factura A con multiples alicuotas y exento ==\n";
    $modelo = new ComprobanteFiscal();
    $idFa = $modelo->emitirVenta([
        'empresa_override' => $empresaRi,
        'cliente_id' => $cliId,
        'fecha' => date('Y-m-d'),
        'clase' => 'FACTURA',
        'concepto' => 1,
        'punto_venta' => 1,
        'moneda_codigo' => 'ARS',
        'cotizacion' => 1,
        'items' => [
            ['descripcion' => 'Producto 21', 'cantidad' => 2, 'precio_unitario' => 100, 'alicuota_iva' => 21, 'tratamiento_iva' => 'GRAVADO'],
            ['descripcion' => 'Producto 10.5', 'cantidad' => 1, 'precio_unitario' => 100, 'alicuota_iva' => 10.5, 'tratamiento_iva' => 'GRAVADO'],
            ['descripcion' => 'Exento', 'cantidad' => 1, 'precio_unitario' => 50, 'alicuota_iva' => 0, 'tratamiento_iva' => 'EXENTO'],
        ],
    ], 1);
    $fa = $modelo->find($idFa);
    fcheck('Factura A letra/codigo', $fa['letra'] === 'A' && (int)$fa['codigo_afip'] === 1);
    fcheck('Factura A queda PENDIENTE', $fa['estado'] === 'PENDIENTE');
    fcheck('Factura A neto gravado 300', fapprox($fa['neto_gravado'], 300));
    fcheck('Factura A exento 50', fapprox($fa['exento'], 50));
    fcheck('Factura A IVA 21 (42) y 10.5 (10.50)', fapprox($fa['iva_21'], 42) && fapprox($fa['iva_105'], 10.5));
    fcheck('Factura A total 402.50', fapprox($fa['total'], 402.5));
    fcheck('Factura A snapshot receptor', ($fa['razon_social_receptor'] ?? '') === 'Cliente RI SA' && (int)$fa['condicion_iva_receptor_id'] === 1);
    $det = $modelo->detalle($idFa);
    fcheck('Factura A detalle 3 lineas', count($det) === 3);
    fcheck('Factura PENDIENTE no entra en libro', count((new LibroIvaService())->ventas(date('Y-m-01'), date('Y-m-t'))) === 0);

    echo "== Registro de CAE y libros ==\n";
    $modelo->registrarCae($idFa, '12345678901234', date('Y-m-d', strtotime('+10 days')), 1);
    $fa = $modelo->find($idFa);
    fcheck('Factura A EMITIDA con CAE', $fa['estado'] === 'EMITIDO' && $fa['cae'] === '12345678901234');
    $libro = new LibroIvaService();
    $ventas = $libro->ventas(date('Y-m-01'), date('Y-m-t'));
    fcheck('Libro ventas incluye factura A', count($ventas) === 1 && fapprox($ventas[0]['total_ars'], 402.5));
    $resumen = $libro->resumen(date('Y-m-01'), date('Y-m-t'));
    fcheck('Resumen IVA debito 52.50', fapprox($resumen['ventas']['iva_total'], 52.5));
    fcheck('Resumen IVA neto gravado 300', fapprox($resumen['ventas']['neto_gravado'], 300));

    echo "== Letra A a monotributista con leyenda y B a consumidor final ==\n";
    $idFaMono = $modelo->emitirVenta([
        'empresa_override' => $empresaRi, 'cliente_id' => $cliMonoId, 'fecha' => date('Y-m-d'),
        'clase' => 'FACTURA', 'concepto' => 1, 'punto_venta' => 1, 'moneda_codigo' => 'ARS',
        'items' => [['descripcion' => 'Servicio', 'cantidad' => 1, 'precio_unitario' => 100, 'alicuota_iva' => 21, 'tratamiento_iva' => 'GRAVADO']],
    ], 1);
    $fMono = $modelo->find($idFaMono);
    fcheck('RI a monotributo = Factura A', $fMono['letra'] === 'A');
    fcheck('Leyenda Ley 27.618 presente', !empty(Fiscal::leyendas($fMono['letra'], (int)$fMono['condicion_iva_receptor_id'])) && str_contains(implode(' ', Fiscal::leyendas($fMono['letra'], (int)$fMono['condicion_iva_receptor_id'])), '27.618'));
    $idFb = $modelo->emitirVenta([
        'empresa_override' => $empresaRi, 'cliente_id' => $cliCfId, 'fecha' => date('Y-m-d'),
        'clase' => 'FACTURA', 'concepto' => 1, 'punto_venta' => 1, 'moneda_codigo' => 'ARS',
        'items' => [['descripcion' => 'Consumo', 'cantidad' => 2, 'precio_unitario' => 100, 'alicuota_iva' => 21, 'tratamiento_iva' => 'GRAVADO']],
    ], 1);
    $fb = $modelo->find($idFb);
    fcheck('RI a CF = Factura B', $fb['letra'] === 'B' && (int)$fb['codigo_afip'] === 6);
    fcheck('Factura B IVA contenido 42', fapprox($fb['iva_21'], 42));
    fcheck('Factura A correlativa (nro 2) y B inicia en 1', (int)$fMono['numero'] === 2 && (int)$fb['numero'] === 1);
    $modelo->registrarCae($idFaMono, '12345678901235', date('Y-m-d', strtotime('+10 days')), 1);
    $modelo->registrarCae($idFb, '12345678901236', date('Y-m-d', strtotime('+10 days')), 1);

    echo "== Monotributo emite solo C sin IVA ==\n";
    $empresaMono = $empresaRi; $empresaMono['condicion_iva_id'] = 6;
    $idFc = $modelo->emitirVenta([
        'empresa_override' => $empresaMono, 'cliente_id' => $cliId, 'fecha' => date('Y-m-d'),
        'clase' => 'FACTURA', 'concepto' => 1, 'punto_venta' => 1, 'moneda_codigo' => 'ARS',
        'items' => [['descripcion' => 'Trabajo', 'cantidad' => 1, 'precio_unitario' => 1000, 'alicuota_iva' => 21, 'tratamiento_iva' => 'GRAVADO']],
    ], 1);
    $fc = $modelo->find($idFc);
    fcheck('Monotributo emite Factura C', $fc['letra'] === 'C' && (int)$fc['codigo_afip'] === 11);
    fcheck('Factura C no discrimina IVA', fapprox($fc['iva_21'], 0) && fapprox($fc['total'], 1000));
    fcheck('Factura C se registra como no gravado en libro', fapprox($fc['neto_no_gravado'], 1000) && fapprox($fc['neto_gravado'], 0));

    echo "== Nota de credito asociada ==\n";
    $idNc = $modelo->emitirVenta([
        'empresa_override' => $empresaRi, 'cliente_id' => $cliId, 'fecha' => date('Y-m-d'),
        'clase' => 'NOTA_CREDITO', 'concepto' => 1, 'punto_venta' => 1, 'moneda_codigo' => 'ARS',
        'comprobante_asociado_id' => $idFa,
        'motivo' => 'Devolucion parcial',
        'items' => [['descripcion' => 'Devolucion 21', 'cantidad' => 1, 'precio_unitario' => 100, 'alicuota_iva' => 21, 'tratamiento_iva' => 'GRAVADO']],
    ], 1);
    $nc = $modelo->find($idNc);
    fcheck('NC hereda letra A', $nc['letra'] === 'A' && (int)$nc['codigo_afip'] === 3);
    $modelo->registrarCae($idNc, '12345678901239', date('Y-m-d', strtotime('+10 days')), 1);
    $ventas = $libro->ventas(date('Y-m-01'), date('Y-m-t'));
    $totalVentasNeto = 0; $totalVentasIva = 0;
    foreach ($ventas as $v) { $totalVentasNeto += (float)$v['neto_gravado']; $totalVentasIva += (float)$v['iva_total']; }
    // Facturas A emitidas: 300 + 100 (100 de mono) ; B 200 ; C no gravado; NC -100 => neto 500 ; IVA 52.5+21+42-21=94.5
    fcheck('Libro ventas netea NC en negativo', fapprox($totalVentasNeto, 500), (string)$totalVentasNeto);
    fcheck('Libro ventas IVA neto 94.50', fapprox($totalVentasIva, 94.5), (string)$totalVentasIva);
    $saldoNc = $modelo->saldoNotaCreditable($idFa);
    fcheck('Saldo nota credito descontado', fapprox($saldoNc, 402.5 - 121));
    $ncExcede = false;
    try {
        $modelo->emitirVenta([
            'empresa_override' => $empresaRi, 'cliente_id' => $cliId, 'fecha' => date('Y-m-d'),
            'clase' => 'NOTA_CREDITO', 'concepto' => 1, 'punto_venta' => 1, 'moneda_codigo' => 'ARS',
            'comprobante_asociado_id' => $idFa,
            'items' => [['descripcion' => 'Devolucion total', 'cantidad' => 1, 'precio_unitario' => 1000, 'alicuota_iva' => 21, 'tratamiento_iva' => 'GRAVADO']],
        ], 1);
    } catch (Throwable $e) { $ncExcede = str_contains($e->getMessage(), 'supera'); }
    fcheck('NC no puede superar saldo original', $ncExcede);

    echo "== Compras fiscales y libro IVA compras ==\n";
    $facturaCompra = new FacturaCompra();
    $fcId = $facturaCompra->registrar([
        'empresa_override' => $empresaRi,
        'proveedor_id' => $provRiId,
        'tipo_fiscal' => 'A', 'clase_comprobante' => 'FACTURA',
        'punto_venta' => 1, 'numero' => '0001-00000001',
        'fecha_factura' => date('Y-m-d'), 'moneda' => $db->query("SELECT id_moned FROM monedas WHERE simbolo='$' LIMIT 1")->fetchColumn(),
        'cotizacion' => 1,
        'items' => [
            ['descripcion' => 'Insumo 21', 'cantidad' => 10, 'precio_unitario' => 100, 'alicuota_iva' => 21, 'tratamiento_iva' => 'GRAVADO'],
            ['descripcion' => 'Insumo exento', 'cantidad' => 1, 'precio_unitario' => 50, 'alicuota_iva' => 0, 'tratamiento_iva' => 'EXENTO'],
        ],
        'percepcion_iva' => 10,
        'cae' => '12345678901230', 'cae_vencimiento' => date('Y-m-d', strtotime('+10 days')),
    ], 1);
    $fcRow = $db->query("SELECT * FROM facturas_compra WHERE id = $fcId")->fetch(PDO::FETCH_ASSOC);
    fcheck('Compra A guarda desglose', fapprox($fcRow['monto_base'], 1050) && fapprox($fcRow['monto_iva'], 210) && fapprox($fcRow['monto_total'], 1270));
    fcheck('Compra A guarda condicion emisor', (int)$fcRow['condicion_iva_emisor_id'] === 1);
    $detC = $facturaCompra->detalle($fcId);
    fcheck('Compra detalle 2 lineas', count($detC) === 2);
    $compraMono = $facturaCompra->registrar([
        'empresa_override' => $empresaRi, 'proveedor_id' => $provMono,
        'tipo_fiscal' => 'C', 'clase_comprobante' => 'FACTURA', 'punto_venta' => 2, 'numero' => '0002-00000001',
        'fecha_factura' => date('Y-m-d'), 'moneda' => $db->query("SELECT id_moned FROM monedas WHERE simbolo='$' LIMIT 1")->fetchColumn(),
        'cotizacion' => 1,
        'items' => [['descripcion' => 'Servicio mono', 'cantidad' => 1, 'precio_unitario' => 500, 'alicuota_iva' => 0, 'tratamiento_iva' => 'GRAVADO']],
    ], 1);
    fcheck('Compra C de monotributista aceptada', $compraMono > 0);
    $rechazoB = false;
    try {
        $facturaCompra->registrar([
            'empresa_override' => $empresaRi, 'proveedor_id' => $provRiId,
            'tipo_fiscal' => 'B', 'clase_comprobante' => 'FACTURA', 'punto_venta' => 1, 'numero' => '0001-00000002',
            'fecha_factura' => date('Y-m-d'), 'moneda' => $db->query("SELECT id_moned FROM monedas WHERE simbolo='$' LIMIT 1")->fetchColumn(),
            'cotizacion' => 1,
            'items' => [['descripcion' => 'Mal tipificada', 'cantidad' => 1, 'precio_unitario' => 100, 'alicuota_iva' => 21, 'tratamiento_iva' => 'GRAVADO']],
        ], 1);
    } catch (Throwable $e) { $rechazoB = str_contains($e->getMessage(), 'No corresponde') || str_contains($e->getMessage(), 'no puede recibir'); }
    fcheck('RI no acepta Factura B de proveedor RI', $rechazoB);
    $dup = false;
    try {
        $facturaCompra->registrar([
            'empresa_override' => $empresaRi, 'proveedor_id' => $provRiId,
            'tipo_fiscal' => 'A', 'clase_comprobante' => 'FACTURA', 'punto_venta' => 1, 'numero' => '0001-00000001',
            'fecha_factura' => date('Y-m-d'), 'moneda' => $db->query("SELECT id_moned FROM monedas WHERE simbolo='$' LIMIT 1")->fetchColumn(),
            'cotizacion' => 1,
            'items' => [['descripcion' => 'Duplicada', 'cantidad' => 1, 'precio_unitario' => 100, 'alicuota_iva' => 21, 'tratamiento_iva' => 'GRAVADO']],
        ], 1);
    } catch (Throwable $e) { $dup = str_contains($e->getMessage(), 'Ya existe'); }
    fcheck('Control de duplicados de compra', $dup);
    $resumen = $libro->resumen(date('Y-m-01'), date('Y-m-t'));
    fcheck('Libro compras IVA 210', fapprox($resumen['compras']['iva_total'], 210));
    fcheck('Libro compras neto gravado 1000', fapprox($resumen['compras']['neto_gravado'], 1000));
    fcheck('Libro compras exento 50', fapprox($resumen['compras']['exento'], 50));
    fcheck('Libro compras percepciones 10', fapprox($resumen['compras']['percepciones'], 10));
    fcheck('Saldo IVA del periodo', fapprox($resumen['saldo_iva'], 94.5 - 210));

    echo "== Notas de credito/debito de compras ==\n";
    $ncCompraId = $facturaCompra->registrar([
        'empresa_override' => $empresaRi,
        'proveedor_id' => $provRiId,
        'tipo_fiscal' => 'A',
        'clase_comprobante' => 'NOTA_CREDITO',
        'factura_original_id' => $fcId,
        'punto_venta' => 1,
        'numero' => '0001-00000009',
        'fecha_factura' => date('Y-m-d'),
        'moneda' => $db->query("SELECT id_moned FROM monedas WHERE simbolo='$' LIMIT 1")->fetchColumn(),
        'cotizacion' => 1,
        'motivo_ajuste' => 'Devolucion de insumo',
        'items' => [['descripcion' => 'Devolucion insumo 21', 'cantidad' => 1, 'precio_unitario' => 100, 'alicuota_iva' => 21, 'tratamiento_iva' => 'GRAVADO']],
    ], 1);
    $ncCompra = $facturaCompra->find($ncCompraId);
    fcheck('NC compra imputada a factura original', strtoupper((string)$ncCompra['clase_comprobante']) === 'NOTA_CREDITO' && (int)$ncCompra['factura_original_id'] === $fcId);
    fcheck('NC compra total 121', fapprox($ncCompra['monto_total'], 121));
    fcheck('Saldo factura descuenta NC', fapprox($facturaCompra->saldo($fcId), 1270 - 121));
    $asientoNc = $db->query("SELECT a.* FROM asientos_contables a WHERE a.origen_modulo='FACTURAS_COMPRA' AND a.origen_tipo='NOTA_CREDITO' AND a.origen_id=$ncCompraId LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    fcheck('NC compra genera asiento inverso', !empty($asientoNc) && fapprox($asientoNc['total_debe_ars'], 121) && fapprox($asientoNc['total_haber_ars'], 121));

    $ndCompraId = $facturaCompra->registrar([
        'empresa_override' => $empresaRi,
        'proveedor_id' => $provRiId,
        'tipo_fiscal' => 'A',
        'clase_comprobante' => 'NOTA_DEBITO',
        'factura_original_id' => $fcId,
        'punto_venta' => 1,
        'numero' => '0001-00000010',
        'fecha_factura' => date('Y-m-d'),
        'moneda' => $db->query("SELECT id_moned FROM monedas WHERE simbolo='$' LIMIT 1")->fetchColumn(),
        'cotizacion' => 1,
        'motivo_ajuste' => 'Diferencia de precio',
        'items' => [['descripcion' => 'Diferencia de precio', 'cantidad' => 1, 'precio_unitario' => 50, 'alicuota_iva' => 21, 'tratamiento_iva' => 'GRAVADO']],
    ], 1);
    $ndCompra = $facturaCompra->find($ndCompraId);
    fcheck('ND compra imputada a factura original', strtoupper((string)$ndCompra['clase_comprobante']) === 'NOTA_DEBITO' && (int)$ndCompra['factura_original_id'] === $fcId);
    fcheck('Saldo factura suma ND', fapprox($facturaCompra->saldo($fcId), 1270 - 121 + 60.5));
    $resumenConNotas = $libro->resumen(date('Y-m-01'), date('Y-m-t'));
    fcheck('Libro compras netea NC/ND', fapprox($resumenConNotas['compras']['iva_total'], 210 - 21 + 10.5));

    echo "== Retenciones/percepciones en ordenes de pago y certificados ==\n";
    $db->exec("INSERT INTO tesoreria_cuentas (nombre,tipo,saldo_inicial,saldo_actual,moneda_codigo,activa) VALUES ('Caja Test','CAJA',100000,100000,'ARS',1)");
    $cajaId = (int)$db->lastInsertId();
    $opModel = new OrdenPago();
    $ordenId = $opModel->crear([
        'factura_compra_id' => $fcId,
        'monto' => 500,
        'fecha' => date('Y-m-d'),
        'medio_pago' => 'TRANSFERENCIA',
    ], 1);
    $opModel->cambiarEstado($ordenId, 'APROBADA', ['usuario_id' => 1]);
    $opModel->cambiarEstado($ordenId, 'PAGADA', [
        'usuario_id' => 1,
        'caja_banco_id' => $cajaId,
        'fecha_pago' => date('Y-m-d'),
        'retenciones' => [
            ['regimen_id' => 1, 'base_imponible' => 500, 'alicuota' => 2, 'importe' => 10],
            ['regimen_id' => 2, 'base_imponible' => 500, 'alicuota' => 10.5, 'importe' => 52.5],
        ],
    ]);
    $opRow = $db->query("SELECT * FROM ordenes_pago WHERE id=$ordenId")->fetch(PDO::FETCH_ASSOC);
    fcheck('Orden pago guarda retenciones y neto', fapprox($opRow['retenciones_total_ars'], 62.5) && fapprox($opRow['neto_pagado_ars'], 437.5));
    $retsOrden = $opModel->retenciones($ordenId);
    fcheck('Orden pago registra 2 retenciones', count($retsOrden) === 2);
    $certCount = (int)$db->query("SELECT COUNT(*) FROM certificados_retencion WHERE orden_pago_id=$ordenId AND estado='EMITIDO'")->fetchColumn();
    fcheck('Emite 2 certificados de retención', $certCount === 2);
    $asientoOp = $db->query("SELECT a.* FROM asientos_contables a WHERE a.origen_modulo='ORDENES_PAGO' AND a.origen_tipo='PAGO' AND a.origen_id=$ordenId LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    fcheck('Asiento de pago con retenciones balanceado', !empty($asientoOp) && fapprox($asientoOp['total_debe_ars'], 500) && fapprox($asientoOp['total_haber_ars'], 500));
    $movOp = $db->query("SELECT * FROM tesoreria_movimientos WHERE referencia_modulo='ORDENES_PAGO' AND referencia_tipo='PAGO' AND referencia_id=$ordenId LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    fcheck('Caja egresa neto de retenciones', !empty($movOp) && fapprox($movOp['monto'], 437.5));
    $certId = (int)$db->query("SELECT id FROM certificados_retencion WHERE orden_pago_id=$ordenId ORDER BY id LIMIT 1")->fetchColumn();
    try {
        $pdfCert = (new PdfService())->generarCertificadoRetencionPdf($certId);
        fcheck('PDF de certificado de retención', is_file($pdfCert) && filesize($pdfCert) > 1000);
    } catch (Throwable $e) {
        fcheck('PDF de certificado de retención', false, $e->getMessage());
    }
    $opModel->cambiarEstado($ordenId, 'ANULADA', ['usuario_id' => 1]);
    $retsAnuladas = (int)$db->query("SELECT COUNT(*) FROM retenciones WHERE orden_pago_id=$ordenId AND estado='ANULADA'")->fetchColumn();
    $certAnulados = (int)$db->query("SELECT COUNT(*) FROM certificados_retencion WHERE orden_pago_id=$ordenId AND estado='ANULADO'")->fetchColumn();
    fcheck('Anulación revierte retenciones/certificados', $retsAnuladas === 2 && $certAnulados === 2);

    echo "== IVA Simple / F.2051 ==\n";
    $periodo = date('Y-m');
    $cfg = new Configuracion();
    $cfg->set('iva_simple_actividad', '620100');
    $cfg->set('iva_simple_tipo_op_venta', '1');
    $cfg->set('iva_simple_concepto_compra', '1');
    $ivaSvc = new IvaSimpleService();
    $ivaData = $ivaSvc->generar($periodo);
    fcheck('IVA Simple genera 4 archivos', count($ivaData['archivos'] ?? []) === 4);
    fcheck('IVA Simple ventas débito con líneas', !empty($ivaData['archivos']['ventas']['rows']));
    fcheck('IVA Simple restitución débito con líneas', !empty($ivaData['archivos']['ventas_rest']['rows']));
    fcheck('IVA Simple compras crédito con líneas', !empty($ivaData['archivos']['compras']['rows']));
    fcheck('IVA Simple restitución crédito con líneas', !empty($ivaData['archivos']['compras_rest']['rows']));
    $primeraVenta = $ivaData['archivos']['ventas']['rows'][0] ?? '';
    $camposVenta = explode(';', $primeraVenta);
    fcheck('IVA Simple ventas: actividad/tipo/alícuota', ($camposVenta[0] ?? '') === '620100' && count($camposVenta) === 8
        && in_array((string)($camposVenta[3] ?? ''), ['3','4','5','6','8','9'], true), $primeraVenta);
    $primeraCompra = $ivaData['archivos']['compras']['rows'][0] ?? '';
    $camposCompra = explode(';', $primeraCompra);
    fcheck('IVA Simple compras: 5 campos', count($camposCompra) === 5 && ($camposCompra[0] ?? '') === '1', $primeraCompra);
    fcheck('IVA Simple sin encabezados ni comillas', !str_contains($ivaData['archivos']['ventas']['contenido'], 'Actividad') && !str_contains($ivaData['archivos']['ventas']['contenido'], '"'));

    echo "== Cierre y reapertura de periodo ==\n";
    $periodo = date('Y-m');
    $cierre = $libro->cerrarPeriodo($periodo, 1, 'Cierre prueba');
    fcheck('Periodo cerrado version 1', (int)$cierre['version'] === 1 && $libro->estadoPeriodo($periodo) === 'CERRADO');
    $bloqueado = false;
    try {
        $modelo->emitirVenta([
            'empresa_override' => $empresaRi, 'cliente_id' => $cliCfId, 'fecha' => date('Y-m-d'),
            'clase' => 'FACTURA', 'concepto' => 1, 'punto_venta' => 1, 'moneda_codigo' => 'ARS',
            'items' => [['descripcion' => 'Tardia', 'cantidad' => 1, 'precio_unitario' => 10, 'alicuota_iva' => 21, 'tratamiento_iva' => 'GRAVADO']],
        ], 1);
    } catch (Throwable $e) { $bloqueado = str_contains($e->getMessage(), 'CERRADO'); }
    fcheck('Emision bloqueada en periodo cerrado', $bloqueado);
    $libro->reabrirPeriodo($periodo, 1, 'Rectificativa prueba');
    fcheck('Periodo reabierto', $libro->estadoPeriodo($periodo) === 'ABIERTO');
    $cierre2 = $libro->cerrarPeriodo($periodo, 1, 'Recierre');
    fcheck('Version de cierre incrementa a 2', (int)$cierre2['version'] === 2);
    fcheck('Historial conserva ambos cierres', count($libro->cierresPeriodo($periodo)) === 2);

    echo "\n== RESULTADO ==\nPASS: {$pass}  FAIL: {$fail}\n";
    if ($fail > 0) { foreach ($details as $d) echo " - {$d}\n"; }
} catch (Throwable $e) {
    echo "\nERROR FATAL: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
    $fail++;
} finally {
    try {
        Database::getMaster()->exec("DROP DATABASE IF EXISTS `$dbname`");
        if ($keep) echo "(base temporal conservada: $dbname)\n";
    } catch (Throwable $e) {}
}
exit($fail === 0 ? 0 : 1);
