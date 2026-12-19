<?php
/**
 * Prueba integral bimonetaria/fiscal sobre una base NUEVA creada desde
 * tenant_schema.sql. No toca los tenants reales: crea una BD temporal,
 * ejecuta el circuito completo y la elimina al final.
 *
 * Uso:
 *   php app/helpers/smoke_test_bimonetario.php
 *   php app/helpers/smoke_test_bimonetario.php --keep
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
require_once BASE_PATH . '/app/models/Presupuesto.php';
require_once BASE_PATH . '/app/models/Notapedido.php';
require_once BASE_PATH . '/app/models/Remitosalida.php';
require_once BASE_PATH . '/app/models/Devolucion.php';
require_once BASE_PATH . '/app/models/Cobranza.php';
require_once BASE_PATH . '/app/models/CuentaCorrienteCliente.php';
require_once BASE_PATH . '/app/models/Ordencompra.php';
require_once BASE_PATH . '/app/models/Facturacompra.php';
require_once BASE_PATH . '/app/models/Gasto.php';
require_once BASE_PATH . '/app/models/CajaBanco.php';
require_once BASE_PATH . '/app/models/ListaPrecio.php';
require_once BASE_PATH . '/app/models/Materiaprima.php';
require_once BASE_PATH . '/app/models/PrecioCompra.php';
require_once BASE_PATH . '/app/services/PdfService.php';

$keep = in_array('--keep', $argv, true);
$dbname = 'tenant_smoke_bimonetario_' . date('His');
$tenantId = 2; // solo para rutas de storage/PDF; no se modifica la master
$pass = 0;
$fail = 0;
$details = [];

function check(string $nombre, bool $ok, string $detalle = ''): void
{
    global $pass, $fail, $details;
    if ($ok) {
        $pass++;
        echo "  OK  {$nombre}\n";
    } else {
        $fail++;
        echo "  FAIL {$nombre}" . ($detalle !== '' ? " :: {$detalle}" : '') . "\n";
        $details[] = $nombre . ($detalle !== '' ? " :: {$detalle}" : '');
    }
}

function approx($a, $b, $tol = 0.02): bool
{
    return abs((float)$a - (float)$b) <= $tol;
}

try {
    $master = Database::getMaster();
    $master->exec("DROP DATABASE IF EXISTS `$dbname`");

    echo "== Creando tenant {$dbname} desde el baseline ==\n";
    (new Tenant())->createDatabase($dbname);
    Database::connectTenant($dbname);
    $db = Database::getInstance();

    $_SESSION['user_id'] = 1;
    $_SESSION['tenant_id'] = $tenantId;
    $_SESSION['tenant_dbname'] = $dbname;

    $db->exec("INSERT INTO users (id,nombre,email,rol,activo) VALUES (1,'Test','test@test.com','ADMIN',1)");
    $db->exec("INSERT INTO clientes (id,razon_social,cuit,es_distribuidor,activo,localidad,condicion_iva_id) VALUES (1,'Cliente Test',NULL,'No',1,'-',1)");
    $db->exec("INSERT INTO proveedores (id,razon_social,cuit,contacto,localidad,direccion,activo,condicion_iva_id,tipo_documento,numero_documento) VALUES (1,'Proveedor Test',NULL,'X','-','-',1,1,99,NULL)");
    $db->exec("INSERT INTO productos (id,nombre,sku,precio_venta,tipo,unidad_medida,user_create,last_user_updated,activo) VALUES (1,'Prod ARS','P1',1000,'PRESENTACION',1,1,1,1)");
    $db->exec("INSERT INTO productos (id,nombre,sku,precio_venta,tipo,unidad_medida,user_create,last_user_updated,activo) VALUES (2,'Prod USD','P2',100,'PRESENTACION',1,1,1,1)");
    $db->exec("INSERT INTO materias_primas (id,nombre,sku,id_unidadmedida,precio_actual,activo) VALUES (1,'MP Test','MP1',1,50,1)");
    $depositoId = (int)$db->query("SELECT id FROM depositos WHERE es_transito=0 AND es_reservado_np=0 AND es_sobrante=0 ORDER BY id LIMIT 1")->fetchColumn();

    foreach ([1, 2] as $pid) {
        $db->prepare("INSERT INTO movimientos_stock (tipo,origen,referencia_id,producto_id,cantidad,motivo,usuario_id,deposito_id) VALUES ('ENTRADA','TEST',1,?,100,'stock test',1,?)")->execute([$pid, $depositoId]);
    }
    $db->prepare("INSERT INTO movimientos_stock (tipo,origen,referencia_id,materia_prima_id,cantidad,motivo,usuario_id,deposito_id) VALUES ('ENTRADA','TEST',1,?,1000,'stock test',1,?)")->execute([1, $depositoId]);

    // ---------------------------------------------------------------
    echo "== Cotizacion por defecto ==\n";
    $db->exec("INSERT INTO configuracion_monetaria (id, fuente_interna, fuente_fiscal, lado, refresco_minutos, permitir_override)
               VALUES (1, 'OFICIAL', 'OFICIAL', 'VENTA', 15, 1)
               ON DUPLICATE KEY UPDATE fuente_interna = 'OFICIAL', lado = 'VENTA'");
    $db->prepare("DELETE FROM cotizaciones WHERE fecha = ? AND fuente = 'OFICIAL' AND lado = 'VENTA'")
        ->execute([date('Y-m-d')]);
    $db->prepare("INSERT INTO cotizaciones
        (fecha, hora, moneda_codigo, fuente, compra, venta, valor_usado, lado, origen_dato, obtenido_at)
        VALUES (?, '10:00:00', 'USD', 'OFICIAL', '1000', '1100', '1100', 'VENTA', 'API', NOW())")
        ->execute([date('Y-m-d')]);
    $cotDefault = DocumentoBimonetario::cotizacion();
    check('Cotizacion por defecto respeta configuracion', ($cotDefault['fuente'] ?? '') === 'OFICIAL'
        && approx($cotDefault['valor'] ?? 0, 1100, 0.01), json_encode($cotDefault));
    $cotRecientes = (new CotizacionService())->recientes(5);
    check('Ultimas cotizaciones para modal', count($cotRecientes) > 0 && isset($cotRecientes[0]['fuente']));

    // ---------------------------------------------------------------
    echo "== Precios de compra ==\n";
    $precioCompraModel = new PrecioCompra();
    $precioCompraModel->guardarProducto(1, [
        'precio_compra' => 123.45,
        'moneda_codigo' => 'USD',
        'alicuota_iva' => 10.5,
        'proveedor_id' => 1,
    ], 1);
    $pcProd = $db->query("SELECT * FROM productos_costos WHERE producto_id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    check('Precio compra producto guardado', approx($pcProd['precio_compra'] ?? 0, 123.45, 0.01)
        && ($pcProd['moneda_codigo'] ?? '') === 'USD'
        && abs((float)($pcProd['alicuota_iva'] ?? 0) - 10.5) < 0.01
        && (int)($pcProd['proveedor_id'] ?? 0) === 1, json_encode($pcProd));
    check('Precio compra producto dual', approx($pcProd['precio_compra_usd'] ?? 0, 123.45, 0.01)
        && approx($pcProd['precio_compra_ars'] ?? 0, 123.45 * (float)($pcProd['cotizacion'] ?? 1), 0.05));

    $precioCompraModel->guardarMateriaPrima(1, [
        'precio_compra' => 55,
        'moneda_codigo' => 'USD',
        'alicuota_iva' => 10.5,
        'proveedor_id' => 1,
    ]);
    $pcMp = $db->query("SELECT * FROM materias_primas WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
    check('Precio compra MP guardado', approx($pcMp['precio_actual'] ?? 0, 55, 0.001)
        && ($pcMp['moneda_precio_codigo'] ?? '') === 'USD'
        && abs((float)($pcMp['alicuota_iva'] ?? 0) - 10.5) < 0.01
        && (int)($pcMp['proveedor_prioritario_id'] ?? 0) === 1, json_encode($pcMp));

    $prodBusqueda = (new Producto())->search('Prod ARS');
    $prodCompra = $prodBusqueda[0] ?? [];
    check('Busqueda producto trae precio compra', approx($prodCompra['precio_compra'] ?? 0, 123.45, 0.01)
        && ($prodCompra['moneda_compra'] ?? '') === 'USD'
        && abs((float)($prodCompra['alicuota_iva_compra'] ?? 0) - 10.5) < 0.01
        && (int)($prodCompra['proveedor_prioritario_id'] ?? 0) === 1, json_encode($prodCompra));

    $mpBusqueda = (new MateriaPrima())->search('MP Test');
    $mpCompra = $mpBusqueda[0] ?? [];
    check('Busqueda MP trae precio compra', approx($mpCompra['precio_compra'] ?? 0, 55, 0.001)
        && ($mpCompra['moneda_compra'] ?? '') === 'USD'
        && abs((float)($mpCompra['alicuota_iva'] ?? 0) - 10.5) < 0.01
        && (int)($mpCompra['proveedor_prioritario_id'] ?? 0) === 1, json_encode($mpCompra));

    // ---------------------------------------------------------------
    echo "== Presupuesto mixto ==\n";
    $pr = new Presupuesto();
    $prId = $pr->create([
        'cliente_id' => 1,
        'items' => [
            ['producto_id' => 1, 'cantidad' => 2, 'precio' => 1000, 'moneda_codigo' => 'ARS', 'cotizacion' => 1560, 'alicuota_iva' => 21],
            ['producto_id' => 2, 'cantidad' => 1, 'precio' => 100, 'moneda_codigo' => 'USD', 'cotizacion' => 1560, 'alicuota_iva' => 21],
        ],
        'cotizacion' => 1560,
        'observaciones' => 'Mixto',
    ]);
    $prRow = $pr->find($prId);
    check('Presupuesto creado', $prId > 0);
    check('Presupuesto total ARS', approx($prRow['total_ars'] ?? 0, 191180.00), (string)($prRow['total_ars'] ?? ''));
    check('Presupuesto total USD', (float)($prRow['total_usd'] ?? 0) > 0, (string)($prRow['total_usd'] ?? ''));
    check('Presupuesto letra P', ($prRow['letra'] ?? '') === 'P');
    check('Presupuesto con numero formateado', preg_match('/^PR-\d{5}-\d{8}$/', (string)($prRow['numero_comprobante'] ?? '')) === 1, (string)($prRow['numero_comprobante'] ?? ''));
    $prDet = $prRow['detalle'] ?? [];
    check('Presupuesto detalle dual', count($prDet) === 2 && $prDet[1]['moneda_codigo'] === 'USD' && (float)$prDet[1]['importe_usd'] == 100.0);
    $resumenPr = Totalizador::resumenPorMoneda($prDet);
    check('Resumen ARS nativo (subtotal + IVA)', approx($resumenPr['ARS']['subtotal'] ?? 0, 2000) && approx($resumenPr['ARS']['iva'] ?? 0, 420), json_encode($resumenPr['ARS'] ?? []));
    check('Resumen USD nativo (subtotal + IVA)', approx($resumenPr['USD']['subtotal'] ?? 0, 100) && approx($resumenPr['USD']['iva'] ?? 0, 21), json_encode($resumenPr['USD'] ?? []));

    // ---------------------------------------------------------------
    echo "== Nota de Pedido + Remito + Devolucion ==\n";
    $np = new NotaPedido();
    $npId = $np->create([
        'cliente_id' => 1,
        'usuario_id' => 1,
        'items' => [
            ['producto_id' => 1, 'cantidad' => 1, 'precio' => 1000, 'moneda_codigo' => 'ARS', 'cotizacion' => 1560],
            ['producto_id' => 2, 'cantidad' => 2, 'precio' => 100, 'moneda_codigo' => 'USD', 'cotizacion' => 1560],
        ],
        'cotizacion' => 1560,
    ]);
    $npRow = $np->findWithDetalle($npId);
    check('NP creada con letra N', $npId > 0 && ($npRow['letra'] ?? '') === 'N');
    check('NP con numero formateado', preg_match('/^NP-\d{5}-\d{8}$/', (string)($npRow['numero_comprobante'] ?? '')) === 1, (string)($npRow['numero_comprobante'] ?? ''));
    check('NP total USD', approx($npRow['total_usd'] ?? 0, 242.77, 0.05), (string)($npRow['total_usd'] ?? ''));
    $npDet = $npRow['detalle'] ?? [];
    check('NP hereda IVA del producto', count($npDet) === 2 && abs((float)($npDet[0]['alicuota_iva'] ?? 0) - 21) < 0.01, json_encode($npDet[0] ?? []));

    $rem = new Remitosalida();
    $remitoId = $rem->create($npId, 1, [
        1 => ['cantidad' => 1, 'deposito_id' => $depositoId],
        2 => ['cantidad' => 2, 'deposito_id' => $depositoId],
    ], 'Remito mixto');
    $remito = $rem->find($remitoId);
    check('Remito creado', $remitoId > 0);
    check('Remito total ARS', approx($remito['total_ars'] ?? 0, 378730.00), (string)($remito['total_ars'] ?? ''));
    check('Remito total USD', approx($remito['total_usd'] ?? 0, 242.77, 0.05), (string)($remito['total_usd'] ?? ''));
    $remDet = $remito['detalle'] ?? [];
    check('Remito detalle USD', count($remDet) === 2 && $remDet[1]['moneda_codigo'] === 'USD');
    check('Remito detalle con IVA', count($remDet) === 2 && (float)($remDet[0]['iva_ars'] ?? 0) > 0 && abs((float)($remDet[0]['alicuota_iva'] ?? 0) - 21) < 0.01, json_encode($remDet[0] ?? []));

    $dev = new Devolucion();
    $devId = $dev->create([
        'cliente_id' => 1,
        'usuario_id' => 1,
        'remito_id' => $remitoId,
        'motivo' => 'Prueba',
        'cliente_nombre' => 'Cliente Test',
        'cotizacion' => 1560,
    ], [[
        'producto_id' => 2,
        'cantidad_total' => 1,
        'cantidad_reingresa' => 1,
        'cantidad_descarta' => 0,
        'condicion' => 'NUEVO',
        'precio_unitario' => 100,
        'moneda_codigo' => 'USD',
        'cotizacion' => 1560,
        'precio_unitario_ars' => 156000,
        'precio_unitario_usd' => 100,
        'deposito_id' => $depositoId,
    ]], [[
        'metodo' => 'NOTA_CREDITO',
        'monto' => 156000,
    ]]);
    $devRow = $db->query("SELECT * FROM devoluciones WHERE id = $devId")->fetch(PDO::FETCH_ASSOC);
    check('Devolucion dual', approx($devRow['total_ars'] ?? 0, 188760) && approx($devRow['total_usd'] ?? 0, 121));

    echo "== PDFs de comprobantes ==\n";
    foreach ([
        ['Presupuesto', $pr, $prId],
        ['Nota de Pedido', $np, $npId],
        ['Remito', $rem, $remitoId],
        ['Devolucion', $dev, $devId],
    ] as [$pdfNombre, $pdfModel, $pdfId]) {
        try {
            $pdfPath = $pdfModel->generarYGuardarPdf((int)$pdfId);
            check('PDF ' . $pdfNombre, $pdfPath !== '' && file_exists($pdfPath), $pdfPath);
            if ($pdfPath && file_exists($pdfPath)) { @unlink($pdfPath); }
        } catch (Throwable $e) {
            check('PDF ' . $pdfNombre, false, $e->getMessage());
        }
    }

    // ---------------------------------------------------------------
    echo "== Cobranza ARS con cheque y excedente ==\n";
    $cob = new Cobranza();
    $deudas = $cob->deudasCliente(1);
    $remitoDeuda = null;
    foreach ($deudas as $d) {
        if ($d['remito_id'] == $remitoId && $d['moneda_codigo'] === 'ARS') {
            $remitoDeuda = $d;
        }
    }
    check('Deuda ARS detectada', $remitoDeuda !== null && (float)$remitoDeuda['saldo'] > 0, json_encode($remitoDeuda));

    $cobranzaId = $cob->registrar([
        'cliente_id' => 1,
        'cliente_nombre' => 'Cliente Test',
        'fecha' => date('Y-m-d'),
        'cotizacion' => 1560,
        'usuario_id' => 1,
    ], [[
        'remito_id' => $remitoId,
        'moneda_codigo' => 'ARS',
        'monto' => (float)$remitoDeuda['saldo'],
        'cotizacion' => 1560,
    ]], [[
        'medio_pago' => 'CHEQUE',
        'moneda_codigo' => 'ARS',
        'monto' => (float)$remitoDeuda['saldo'] + 500,
        'cotizacion' => 1560,
        'cheque' => [
            'tipo' => 'FISICO',
            'numero' => 'SMOKE-1',
            'banco' => 'Banco Smoke',
            'fecha_vencimiento' => date('Y-m-d', strtotime('+30 days')),
        ],
    ]]);
    $cobRow = $cob->find($cobranzaId);
    check('Cobranza creada', $cobranzaId > 0);
    check('Cobranza saldo a favor', approx($cobRow['saldo_favor_ars'] ?? 0, 500));
    check('Cobranza aplicaciones', count($cobRow['aplicaciones'] ?? []) === 2);
    check('Cobranza cheque registrado', !empty($cobRow['pagos'][0]['cheque_numero']));
    check('Cobranza con numero formateado', preg_match('/^COB-\d{5}-\d{8}$/', (string)($cobRow['numero_formateado'] ?? '')) === 1, (string)($cobRow['numero_formateado'] ?? ''));

    $pendientes = (new CuentaCorrienteCliente())->ventasNoCobradas();
    $filaPendiente = null;
    foreach ($pendientes as $fila) {
        if ((int)$fila['remito_id'] === (int)$remitoId) { $filaPendiente = $fila; break; }
    }
    check('Ventas no cobradas refleja aplicado de cobranza', $filaPendiente !== null && (float)($filaPendiente['aplicado_cobranza'] ?? 0) > 0, json_encode($filaPendiente));

    // ---------------------------------------------------------------
    echo "== Cobranza USD parcial + total ==\n";
    $npUsd = $np->create([
        'cliente_id' => 1,
        'usuario_id' => 1,
        'items' => [['producto_id' => 2, 'cantidad' => 2, 'precio' => 100, 'moneda_codigo' => 'USD', 'cotizacion' => 1560]],
        'cotizacion' => 1560,
    ]);
    $remUsd = $rem->create($npUsd, 1, [2 => ['cantidad' => 2, 'deposito_id' => $depositoId]], 'Remito USD');
    $c1 = $cob->registrar([
        'cliente_id' => 1, 'cliente_nombre' => 'Cliente Test', 'fecha' => date('Y-m-d'),
        'cotizacion' => 1560, 'usuario_id' => 1,
    ], [[
        'remito_id' => $remUsd, 'moneda_codigo' => 'USD', 'monto' => 50, 'cotizacion' => 1560,
    ]], [[
        'medio_pago' => 'TRANSFERENCIA', 'moneda_codigo' => 'USD', 'monto' => 50, 'cotizacion' => 1560,
    ]]);
    $c2 = $cob->registrar([
        'cliente_id' => 1, 'cliente_nombre' => 'Cliente Test', 'fecha' => date('Y-m-d'),
        'cotizacion' => 1560, 'usuario_id' => 1,
    ], [[
        'remito_id' => $remUsd, 'moneda_codigo' => 'USD', 'monto' => 150, 'cotizacion' => 1560,
    ]], [[
        'medio_pago' => 'CHEQUE', 'moneda_codigo' => 'USD', 'monto' => 200, 'cotizacion' => 1560,
        'cheque' => ['tipo' => 'FISICO', 'numero' => 'SMOKE-USD', 'banco' => 'Banco USD', 'fecha_vencimiento' => date('Y-m-d', strtotime('+20 days'))],
    ]]);
    $c2Row = $cob->find($c2);
    check('Cobranza USD parcial', $c1 > 0);
    check('Cobranza USD total + favor', approx($c2Row['saldo_favor_usd'] ?? 0, 50));

    // ---------------------------------------------------------------
    echo "== Compras: OC, factura, gasto, caja ==\n";
    $oc = new OrdenCompra();
    $ocId = $oc->create(['proveedor_id' => 1, 'usuario_id' => 1, 'observaciones' => 'OC smoke']);
    $oc->addDetalle($ocId, 1, null, 10, 100, 5, 1560);
    $oc->aprobar($ocId, 1);
    $ocRow = $oc->findWithDetalle($ocId);
    check('OC USD dual', approx($ocRow['total_ars'] ?? 0, 1560000) && approx($ocRow['total_usd'] ?? 0, 1000));

    $ocTaxId = $oc->create(['proveedor_id' => 1, 'usuario_id' => 1, 'observaciones' => 'OC IVA smoke']);
    $oc->addDetalle($ocTaxId, 1, null, 2, 100, 5, 1560, 21);
    $ocTaxRow = $oc->findWithDetalle($ocTaxId);
    $ocTaxDet = $ocTaxRow['detalle'][0] ?? [];
    check('OC detalle guarda IVA', abs((float)($ocTaxDet['alicuota_iva'] ?? 0) - 21) < 0.01
        && approx($ocTaxDet['iva_ars'] ?? 0, 65520, 0.05), json_encode($ocTaxDet));
    check('OC total con IVA', approx($ocTaxRow['total_ars'] ?? 0, 377520, 0.05)
        && approx($ocTaxRow['total_usd'] ?? 0, 242, 0.05), json_encode(['ars' => $ocTaxRow['total_ars'] ?? null, 'usd' => $ocTaxRow['total_usd'] ?? null]));

    $oc->update($ocTaxId, [
        'proveedor_id' => 1,
        'observaciones' => 'OC editada',
        'items' => [[
            'materia_prima_id' => 1,
            'producto_id' => null,
            'cantidad' => 2,
            'precio_unitario' => 100,
            'moneda' => 5,
            'alicuota_iva' => 21,
        ]],
    ]);
    $ocEditRow = $oc->findWithDetalle($ocTaxId);
    $cotEdit = (float)($ocEditRow['cotizacion'] ?? 0);
    check('OC editada conserva IVA y totales', $cotEdit > 0
        && approx($ocEditRow['total_ars'] ?? 0, 242 * $cotEdit, 0.05)
        && approx($ocEditRow['total_usd'] ?? 0, 242, 0.05)
        && abs((float)($ocEditRow['detalle'][0]['alicuota_iva'] ?? 0) - 21) < 0.01, json_encode(['ars' => $ocEditRow['total_ars'] ?? null, 'usd' => $ocEditRow['total_usd'] ?? null, 'cot' => $cotEdit]));

    $ocPdfPath = $oc->generarYGuardarPdf($ocTaxId);
    check('PDF Orden de Compra', $ocPdfPath !== '' && file_exists($ocPdfPath), $ocPdfPath);
    if ($ocPdfPath && file_exists($ocPdfPath)) { @unlink($ocPdfPath); }

    require_once BASE_PATH . '/app/services/MailService.php';
    check('MailService preparado para OC', method_exists('MailService', 'enviarOrdenCompra')
        && file_exists(BASE_PATH . '/app/views/mails/orden_compra.php'));
    $mailTipo = $db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mails_log' AND COLUMN_NAME = 'tipo'")->fetchColumn();
    check('mails_log acepta ORDEN_COMPRA', str_contains((string)$mailTipo, 'ORDEN_COMPRA'), (string)$mailTipo);

    $fc = new FacturaCompra();
    $fcId = $fc->registrar([
        'proveedor_id' => 1,
        'orden_compra_id' => $ocId,
        'tipo_fiscal' => 'A',
        'punto_venta' => 1,
        'numero' => '000100000001',
        'fecha_factura' => date('Y-m-d'),
        'moneda' => 5,
        'monto_base' => 826.45,
        'monto_iva' => 173.55,
        'monto_total' => 1000,
        'cotizacion' => 1560,
        'ocs' => [$ocId => 1000],
    ], 1);
    $fcRow = $db->query("SELECT * FROM facturas_compra WHERE id = $fcId")->fetch(PDO::FETCH_ASSOC);
    check('Factura compra USD dual', approx($fcRow['monto_total_ars'] ?? 0, 1560000) && approx($fcRow['monto_total_usd'] ?? 0, 1000));
    check('Factura compra letra A', ($fcRow['letra'] ?? '') === 'A');
    $fcDet = $db->query("SELECT COUNT(*) FROM facturas_compra_detalle WHERE factura_compra_id = $fcId")->fetchColumn();
    check('Factura compra detalle fiscal', (int)$fcDet >= 1);

    $gasto = new Gasto();
    $gId = $gasto->create([
        'fecha' => date('Y-m-d'),
        'categoria' => 'OTROS',
        'descripcion' => 'Gasto smoke',
        'monto_total' => 1210,
        'medio_pago' => 'EFECTIVO',
        'usuario_id' => 1,
        'impuesto_id' => null,
        'monto_base' => 1000,
        'monto_impuesto' => 210,
        'comprobante' => 'SMOKE-G-1',
        'moneda_codigo' => 'ARS',
        'cotizacion' => 1560,
        'letra' => 'A',
    ]);
    $gRow = $db->query("SELECT * FROM gastos WHERE id = $gId")->fetch(PDO::FETCH_ASSOC);
    check('Gasto dual', approx($gRow['monto_total_ars'] ?? 0, 1210) && (float)($gRow['monto_total_usd'] ?? 0) > 0);

    $caja = new CajaBanco();
    $cajaId = $caja->create(['nombre' => 'Caja Smoke', 'tipo' => 'CAJA', 'saldo_inicial' => 0, 'moneda' => 'ARS']);
    $movId = $caja->registrarMovimiento([
        'caja_banco_id' => $cajaId, 'fecha' => date('Y-m-d'), 'tipo' => 'INGRESO',
        'monto' => 1000, 'descripcion' => 'Ingreso smoke', 'usuario_id' => 1, 'cotizacion' => 1560,
    ]);
    $mov = $db->query("SELECT * FROM tesoreria_movimientos WHERE id = $movId")->fetch(PDO::FETCH_ASSOC);
    check('Movimiento caja dual', approx($mov['monto_ars'] ?? 0, 1000) && (float)($mov['monto_usd'] ?? 0) > 0);

    // ---------------------------------------------------------------
    echo "== Listas de precios ==\n";
    $lp = new ListaPrecio();
    $lpId = $lp->crear('Smoke +10%', 10, 1);
    $lpDet = $db->query("SELECT * FROM listas_precios_detalle WHERE lista_precio_id = $lpId ORDER BY id LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    check('Lista de precios con detalle', $lpId > 0 && $lpDet !== false);
    check('Lista de precios dual', $lpDet && (float)$lpDet['precio_ars'] > 0 && array_key_exists('precio_usd', $lpDet));
    $base = $lp->asegurarBase();
    $lp->guardarPrecios((int)$base['id'], [1 => 1500]);
    $prodPrecio = $db->query("SELECT precio_venta, precio_venta_ars, precio_venta_usd FROM productos WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
    check('Lista base actualiza producto dual', approx($prodPrecio['precio_venta'] ?? 0, 1500) && approx($prodPrecio['precio_venta_ars'] ?? 0, 1500));

    // ---------------------------------------------------------------
    echo "== Precios de materias primas ==\n";
    $mpModel = new MateriaPrima();
    $mpModel->actualizarPrecios([1 => ['precio' => 75, 'moneda' => 'USD', 'alicuota_iva' => 10.5]], 0);
    $mpPrecio = $db->query("SELECT precio_actual, moneda_precio_codigo, alicuota_iva, precio_actual_ars, precio_actual_usd, cotizacion_actualizacion FROM materias_primas WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
    check('Precio MP nativo USD', ($mpPrecio['moneda_precio_codigo'] ?? '') === 'USD' && approx($mpPrecio['precio_actual'] ?? 0, 75, 0.001));
    check('Precio MP dual', approx(($mpPrecio['precio_actual_ars'] ?? 0), 75 * (float)($mpPrecio['cotizacion_actualizacion'] ?? 1), 0.1));
    check('Precio MP con IVA', abs((float)($mpPrecio['alicuota_iva'] ?? 0) - 10.5) < 0.01, (string)($mpPrecio['alicuota_iva'] ?? ''));

    $prodModel = new Producto();
    $prodNuevoId = $prodModel->create([
        'nombre' => 'Prod USD IVA',
        'sku' => 'P-USD-IVA',
        'descripcion' => 'Smoke',
        'precio_venta' => 50,
        'moneda_venta_codigo' => 'USD',
        'alicuota_iva' => 10.5,
        'unidad_medida' => 1,
        'usa_serie' => 0,
        'usa_lote' => 0,
    ], null);
    $prodNuevo = $db->query("SELECT moneda_venta_codigo, alicuota_iva, precio_venta_usd FROM productos WHERE id = " . (int)$prodNuevoId)->fetch(PDO::FETCH_ASSOC);
    check('Producto guarda moneda e IVA', $prodNuevoId > 0 && ($prodNuevo['moneda_venta_codigo'] ?? '') === 'USD' && abs((float)($prodNuevo['alicuota_iva'] ?? 0) - 10.5) < 0.01, json_encode($prodNuevo));

    // ---------------------------------------------------------------
    echo "== PDF de cobranza ==\n";
    $pdfPath = (new PdfService())->generarCobranzaPdf($cobranzaId);
    check('PDF de cobranza generado', $pdfPath !== '' && file_exists($pdfPath), $pdfPath);
    if ($pdfPath && file_exists($pdfPath)) { @unlink($pdfPath); }

    // ---------------------------------------------------------------
    echo "== Asientos contables ==\n";
    $asientos = (int)$db->query("SELECT COUNT(*) FROM asientos_contables")->fetchColumn();
    $detalleDual = (int)$db->query("SELECT COUNT(*) FROM asientos_detalle WHERE debe_usd <> 0 OR haber_usd <> 0")->fetchColumn();
    check('Asientos generados', $asientos > 0, 'asientos=' . $asientos);
    check('Detalle de asientos dual', $detalleDual > 0, 'lineas=' . $detalleDual);

    // ---------------------------------------------------------------
    echo "\n== RESULTADO ==\n";
    echo "PASS: {$pass}  FAIL: {$fail}\n";
    if ($fail > 0) {
        foreach ($details as $d) echo "  - {$d}\n";
    }
} catch (Throwable $e) {
    echo "\nERROR FATAL: " . $e->getMessage() . "\n";
    echo $e->getFile() . ':' . $e->getLine() . "\n";
    echo substr($e->getTraceAsString(), 0, 2000) . "\n";
    $fail++;
} finally {
    try { Database::disconnectTenant(); } catch (Throwable $e) {}
    if (!$keep) {
        try { Database::getMaster()->exec("DROP DATABASE IF EXISTS `$dbname`"); } catch (Throwable $e) {}
        echo "Base temporal eliminada: {$dbname}\n";
    } else {
        echo "Base temporal conservada: {$dbname}\n";
    }
}

exit($fail === 0 ? 0 : 1);