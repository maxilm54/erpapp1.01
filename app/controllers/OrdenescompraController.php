<?php
require_once BASE_PATH.'/app/core/Controller.php';
require_once BASE_PATH.'/app/models/Ordencompra.php';
require_once BASE_PATH.'/app/models/Proveedor.php';
require_once BASE_PATH.'/app/models/Materiaprima.php';
require_once BASE_PATH.'/app/models/Producto.php';
require_once BASE_PATH.'/app/models/Configuracion.php';
require_once BASE_PATH.'/app/models/Campopersonalizado.php';
require_once BASE_PATH.'/app/models/Adjunto.php';
require_once BASE_PATH.'/app/services/MailService.php';
require_once BASE_PATH.'/app/helpers/DocumentoBimonetario.php';

class OrdenesCompraController extends Controller
{
    private OrdenCompra $oc;
    private Producto $producto;
    private MateriaPrima $materiaPrima;

    public function __construct()
    {
        $this->oc = new OrdenCompra();
        $this->producto = new Producto();
        $this->materiaPrima = new MateriaPrima();
    }

    public function search()
    {
        header('Content-Type: application/json');
        $q = trim($_GET['q'] ?? '');

        if (strlen($q) < 2) {
            echo json_encode([]);
            return;
        }

        $productos = $this->producto->search($q);
        $materiasPrimas = $this->materiaPrima->search($q);

        foreach ($productos as &$p) {
            $p['tipo'] = 'producto';
        }
        foreach ($materiasPrimas as &$mp) {
            $mp['tipo'] = 'materia_prima';
        }

        $result = array_merge($productos, $materiasPrimas);
        echo json_encode($result);
    }

    public function index()
    {
        $this->view('ordenes_compras/index', [
            'title'=>'Órdenes de Compra',
            'items'=>$this->oc->all()
        ]);
    }
    public function anular($id)
    {
        validarId($id, BASE_URL . '/ordenescompra');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/ordenescompra');
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token de seguridad inválido.';
            header('Location: ' . BASE_URL . '/ordenescompra');
            exit;
        }

        try {
            $this->oc->anular((int)$id);
            $_SESSION['success'] = "Orden de compra #{$id} anulada.";
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }

        header('Location: ' . BASE_URL . '/ordenescompra/show/' . $id);
        exit;
    }
    public function create()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'])) {
                $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
                error_log('CSRF error validacion de token OrdenesCompraController::create'.__FILE__.':'.__LINE__);
                header('Location: ' . BASE_URL . '/ordenescompra/create');
                exit;
            }
            $db = Database::getInstance();
            $db->beginTransaction();

            try {
                $fechaEntrega = trim((string)($_POST['fecha_entrega'] ?? ''));
                if ($fechaEntrega === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaEntrega)) {
                    $fechaEntrega = null;
                }

                $cotizacionDoc = DocumentoBimonetario::cotizacionDesdePost($_POST);
                $cotizacionValor = $cotizacionDoc !== null ? (float)$cotizacionDoc : null;

                $ocId = $this->oc->create([
                    'proveedor_id'=>$_POST['proveedor_id'],
                    'observaciones'=>$_POST['observaciones'] ?? null,
                    'usuario_id'=>$_SESSION['user_id'],
                    'fecha_entrega'=>$fechaEntrega,
                    'cotizacion'=>$cotizacionDoc,
                ]);

                foreach ($_POST['items'] as $item) {
                    if ($item['cantidad'] > 0) {
                        $mpId = !empty($item['materia_prima_id']) ? (int)$item['materia_prima_id'] : null;
                        $productoId = !empty($item['producto_id']) ? (int)$item['producto_id'] : null;
                        
                        $moneda = is_numeric($item['moneda'] ?? '$') 
                            ? intval($item['moneda']) 
                            : 1;
                        
                        $this->oc->addDetalle(
                            $ocId,
                            $mpId,
                            $productoId,
                            (float)$item['cantidad'],
                            (float)($item['precio_unitario'] ?? 0),
                            $moneda,
                            $cotizacionValor,
                            (float)($item['alicuota_iva'] ?? 0)
                        );
                    }
                }

                $db->commit();

                // Generar el comprobante PDF de la OC (en edicion se regenera siempre).
                try {
                    $this->oc->generarYGuardarPdf((int)$ocId);
                } catch (Throwable $e) {
                    error_log('[OC PDF] No se pudo generar el PDF de la OC #' . (int)$ocId . ': ' . $e->getMessage());
                }

                // Adjuntos (comprobantes) subidos en el form - OPCIONAL: si no viene nada,
                // la orden queda guardada igual (config Empresa -> Configuraciones).
                if ((new Configuracion())->activa('usar_adjuntos_compra', false)
                    && !empty($_FILES['archivos_adjuntos']['name'][0])) {
                    try {
                        $n = (new Adjunto())->guardarMultiples('ORDEN_COMPRA', (int)$ocId, $_FILES['archivos_adjuntos']);
                        if ($n > 0) {
                            $_SESSION['success'] = "Orden de compra creada con {$n} comprobante(s) adjunto(s).";
                        }
                    } catch (Exception $e) {
                        error_log('[Adjuntos OC] ' . $e->getMessage());
                        $_SESSION['error'] = 'La orden se creó pero falló un adjunto: ' . $e->getMessage();
                    }
                }

                // Campos personalizados del formulario (config Empresa -> Configuraciones)
                try {
                    (new Campopersonalizado())->guardarDesdePost('ORDEN_COMPRA', (int)$ocId, $_POST['campos_cp'] ?? []);
                } catch (Exception $e) {
                    error_log('[Campos OC] ' . $e->getMessage());
                }

                header('Location: '.BASE_URL.'/ordenescompra');
                exit;

            } catch (Exception $e) {
                $db->rollBack();
                die($e->getMessage());
            }
        }

        $this->view('ordenes_compras/form', [
            'title'=>'Nueva Orden de Compra',
            'proveedores'=>(new Proveedor())->all(),
            'materias_primas'=>(new MateriaPrima())->all(),
            'cotizacionActual' => DocumentoBimonetario::cotizacion(),
            'cotizacionesRecientes' => (new CotizacionService())->recientes(15),
            'usarAdjuntosCompra' => (new Configuracion())->activa('usar_adjuntos_compra', false),
            'cpCampos' => (new Campopersonalizado())->porModulo('ORDEN_COMPRA'),
            'cpValores' => []
        ]);
    }

    public function pdf($id)
    {
        validarId($id, BASE_URL . '/ordenescompra');

        try {
            $path = $this->oc->generarYGuardarPdf((int)$id);
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($path) . '"');
            readfile($path);
            exit;
        } catch (Throwable $e) {
            $_SESSION['error'] = 'No se pudo generar el PDF: ' . $e->getMessage();
            header('Location: ' . BASE_URL . '/ordenescompra/show/' . (int)$id);
            exit;
        }
    }

    public function enviar($id)
    {
        validarId($id, BASE_URL . '/ordenescompra');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/ordenescompra/show/' . (int)$id);
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token de seguridad inválido.';
            header('Location: ' . BASE_URL . '/ordenescompra/show/' . (int)$id);
            exit;
        }

        try {
            $orden = $this->oc->findWithDetalle((int)$id);
            if (!$orden) {
                throw new Exception('Orden de compra no encontrada.');
            }

            $email = trim((string)($_POST['email'] ?? ($orden['proveedor_email'] ?? '')));
            if ($email === '') {
                throw new Exception('Indique el email del proveedor.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('El email indicado no es válido.');
            }

            $pdfPath = $this->oc->generarYGuardarPdf((int)$id);
            (new MailService())->enviarOrdenCompra($orden, $email, (int)($_SESSION['user_id'] ?? 0), $pdfPath);

            $_SESSION['success'] = 'Orden de compra enviada a ' . $email . '.';
        } catch (Throwable $e) {
            $_SESSION['error'] = 'No se pudo enviar la orden: ' . $e->getMessage();
        }

        header('Location: ' . BASE_URL . '/ordenescompra/show/' . (int)$id);
        exit;
    }

    public function aprobar($id)
    {
        validarId($id, BASE_URL . '/ordenescompra');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/ordenescompra');
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token de seguridad inválido.';
            header('Location: ' . BASE_URL . '/ordenescompra');
            exit;
        }

        try {
            $this->oc->aprobar((int)$id, (int)$_SESSION['user_id']);
            $_SESSION['success'] = "Orden de compra #{$id} aprobada.";
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }

        header('Location: ' . BASE_URL . '/ordenescompra/show/' . $id);
        exit;
    }

    public function show($id)
    {
        validarId($id, BASE_URL . '/ordenescompra');
        $orden = $this->oc->findWithDetalle($id);

        if (!$orden) {
            $_SESSION['error'] = 'La orden de compra #' . (int)$id . ' no existe.';
            header('Location: ' . BASE_URL . '/ordenescompra');
            exit;
        }

        require_once BASE_PATH . '/app/models/Facturacompra.php';
        $facturaModel = new FacturaCompra();

        $this->view('ordenes_compras/show', [
            'title'    => 'Orden de Compra',
            'orden'    => $orden,
            'facturas' => $facturaModel->porOC((int)$id),
        ]);
    }

    public function edit($id)
    {
        validarId($id, BASE_URL . '/ordenescompra');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'])) {
                $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
                error_log('CSRF error validacion de token OrdenesCompraController::edit'.__FILE__.':'.__LINE__);
                header('Location: ' . BASE_URL . '/ordenescompra/edit/' . $id);
                exit;
            }

            $this->oc->update($id, $_POST);

            // Al editar la OC siempre se regenera el comprobante PDF.
            try {
                $this->oc->generarYGuardarPdf((int)$id);
            } catch (Throwable $e) {
                error_log('[OC PDF] No se pudo regenerar el PDF de la OC #' . (int)$id . ': ' . $e->getMessage());
                $_SESSION['warning'] = 'La orden se actualizó, pero no se pudo regenerar el PDF: ' . $e->getMessage();
            }

            // Campos personalizados del formulario (config Empresa -> Configuraciones)
            try {
                (new Campopersonalizado())->guardarDesdePost('ORDEN_COMPRA', (int)$id, $_POST['campos_cp'] ?? []);
            } catch (Exception $e) {
                error_log('[Campos OC] ' . $e->getMessage());
            }

            header('Location: '.BASE_URL.'/ordenescompra');
            exit;
        }
        $orden = $this->oc->findWithDetalle($id);

        if (!$orden) {
            $_SESSION['error'] = 'La Orden No existe.';
            error_log('Error al buscar la OC OrdenesCompraController::edit'.__FILE__.':'.__LINE__);
            header('Location: ' . BASE_URL . '/ordenescompra/edit/' . $id);
            die('Orden no encontrada');
        }

        if ($orden['estado'] !== 'PENDIENTE') {
            $_SESSION['error'] = 'Esta Orden Esta Aprobado, no se puede esditar.';
            error_log('Intento de editar OC aprobada OrdenesCompraController::edit'.__FILE__.':'.__LINE__);
            header('Location: ' . BASE_URL . '/ordenescompra/edit/' . $id);
            die('No se puede editar una OC aprobada');
        }

        $this->view('ordenes_compras/form', [
            'title'            => 'Editar Orden',
            'orden'            => $orden,
            'detalle'          => $orden['detalle'],
            'cotizacionActual' => [
                'valor' => $orden['cotizacion'] ?? DocumentoBimonetario::cotizacion()['valor'],
                'fuente' => 'DOCUMENTO',
                'lado' => 'VENTA',
                'fecha' => date('Y-m-d'),
                'hora' => date('H:i'),
                'origen_dato' => 'DOCUMENTO',
                'id' => 0,
            ],
            'cotizacionesRecientes' => (new CotizacionService())->recientes(15),
            'materias_primas'  => $this->oc->materiasPrimas(), // 👈 CLAVE
            'proveedores'      => $this->oc->proveedores(),
            'usarAdjuntosCompra' => (new Configuracion())->activa('usar_adjuntos_compra', false),
            'cpCampos'         => (new Campopersonalizado())->porModulo('ORDEN_COMPRA'),
            'cpValores'        => (new Campopersonalizado())->valoresMapa('ORDEN_COMPRA', (int)$id)
        ]);
    }

    public function generardesdefaltantes() // funcion que genera una orden que viene desde la OP con faltantes
    {
        $input = json_decode(file_get_contents("php://input"), true);
        /**Aca se muestra el array quye viene desde la vista de producion:
         * [faltantes] =>
        *([0] =>(
        *   [materia_prima_id] => 11
        *   [materia_prima] => Tapas Frasco 450
        *   [necesario] => 11
        *   [disponible] => 10
        *   [faltante] => 1
        *   )
        *)
        */

        error_log('inputs de faltantes en vista produccion '.print_r($input,true)); //traenmos data desde la vista prodccion

        if (empty($input['faltantes'])) {
            echo json_encode(['success' => false]);
            return;
        }
        try {
            
            foreach ($input['faltantes'] as $item) { // recorre las materias primas que vienen desde la vista de la produccion-> faltantes
                $ordenCompraId = null;
                error_log('datos de cada item faltante->'.print_r($item,true));
                $materiaId = (int)$item['materia_prima_id'];
                $cantidadNecesaria=(float)$item['necesario'];
                $cantidadFaltante=(float)$item['faltante'];
                error_log('maeriaprima: '.$materiaId.' - Cantidad Necesaria: '.$cantidadNecesaria.' - Cant Faltante: '.$cantidadFaltante);
                if($item['materia_prima_id'] <= 0){ //el id de mp debe ser mayor que sero
                    error_log("if id mp=0");
                    continue;
                }
                // 🔹 1️⃣ Calcular stock proyectado real
                $stockData = $this->oc->calcularStockProyectado($materiaId);
                error_log('Stockdata:'.print_r($stockData,true));
                if(!$stockData){ continue;}
                $stockProyectado = $stockData['stock_actual']+ $stockData['en_compra'];
                // este es nuestro stock disponible real + virtual porque lo que esta en oc no llego todavia
                if (($stockProyectado-$cantidadNecesaria) > $cantidadFaltante ) { //revisar aca porque siempre entra
                    error_log('Entro al if de stock proyectado cubierto, necesario: '.$cantidadNecesaria.' proyectado: '.$stockProyectado.'. Stockactual: '.$stockData['stock_actual'].', stockreserva: '.$stockData['reservado'].', StockCompra: '.$stockData['en_compra']);
                    throw new Exception("El stock proyectado es mayor al solicitado.");
                }
                // CORREGIR ACA LA EVALUCION DEL STOCK Y VALIDACION DE CANTIDADES A COMPRAR
                // El faltante viene en unidad de STOCK: se convierte a unidad de COMPRA
                // para que la OC pida kg/barras/rollos y no metros.
                $mpDatos = $this->materiaPrima->find($materiaId);
                $cantidadAComprar = MateriaPrima::cantidadCompraDesdeStock($mpDatos ?: [], abs($cantidadFaltante));
                // 🔹 2️⃣ Buscar OC editable (NO APROBADA), aca no tengo que buscar cualquier oc, tengo que buscar una que ya tenga esa materia prima, ya que si elijo cualier oc , puede que me cree un pedido de compra en un proveedor que no vende esa materia prima.
                //Cambio de planes! siempre que se haga una OP la OC va a ser una nueva OC punto! NUEVO!
                //por cada una de las materias primas se crea una nueva oc
                if (!$ordenCompraId) {
                    error_log("Se va a crear una nueva OC y se le van agregar los detalles");
                    $ordenCompraId = $this->oc->crearOc(); // devuelvo el id de una oc que no existia y se creo nuev
                    $this->oc->addMpOc($ordenCompraId,$materiaId,$cantidadAComprar);
                }
            }
            echo json_encode([
                'success' => true,
                'id' => $ordenCompraId
            ]);
        } catch (Exception $e) {
            error_log($e->getMessage());
            echo json_encode([
                'success' => false
            ]);
        }
    }
}
