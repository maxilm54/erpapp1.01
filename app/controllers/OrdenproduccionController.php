<?php
require_once BASE_PATH.'/app/core/Controller.php';
require_once BASE_PATH.'/app/models/Ordenproduccion.php';
require_once BASE_PATH.'/app/models/Receta.php';
require_once BASE_PATH.'/app/models/Producto.php';
require_once BASE_PATH.'/app/models/Notapedido.php';
require_once BASE_PATH.'/app/models/Configuracion.php';
class OrdenproduccionController extends Controller
{
    private OrdenProduccion $model;

    public function __construct()
    {
        $this->model = new OrdenProduccion();
    }

    public function index() // muestra todas las OP (#-producto-cantidad-estado-ver)
    {
        $this->view('produccion/index', [
            'ordenes' => $this->model->all()
        ]);
    }
    /**
     * Bandeja de Notas de Pedido aprobadas para producir que todavia no
     * tienen una Orden de Produccion.
     */
    public function npPendientes()
    {
        $npModel = new NotaPedido();
        $recetaModel = new Receta();

        $pendientes = $npModel->npPendientesProduccion();
        $usarRecetasLibres = (new Configuracion())->activa('usar_recetas_libres', false);
        foreach ($pendientes as $indice => &$pendiente) {
            $evaluacion = $npModel->evaluarProduccionNota((int)$pendiente['id']);
            // Si la empresa deshabilito las recetas libres, no mostrar NPs de
            // items libres que quedaron pendientes de una config anterior.
            if (!empty($evaluacion['es_libre']) && !$usarRecetasLibres) {
                unset($pendientes[$indice]);
                continue;
            }
            $pendiente['evaluacion'] = $evaluacion;
            $pendiente['recetas_producto'] = !empty($evaluacion['producto_id'])
                ? $recetaModel->activasPorProducto((int)$evaluacion['producto_id'])
                : [];
        }
        unset($pendiente);
        $pendientes = array_values($pendientes);

        $this->view('produccion/np_pendientes', [
            'pendientes' => $pendientes,
            'recetasDisponibles' => $recetaModel->allActivasConProducto(),
        ]);
    }

    /**
     * Crea la OP de una NP pendiente usando la receta elegida.
     */
    public function crearDesdeNp($id)
    {
        validarId($id, BASE_URL . '/ordenproduccion/np-pendientes');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/ordenproduccion/np-pendientes');
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
            header('Location: ' . BASE_URL . '/ordenproduccion/np-pendientes');
            exit;
        }

        try {
            $recetaId = (int)($_POST['receta_id'] ?? 0);
            $ordenId = (new NotaPedido())->crearOrdenProduccionDesdeNota(
                (int)$id,
                (int)($_SESSION['user_id'] ?? 0),
                $recetaId > 0 ? $recetaId : null
            );

            $_SESSION['success'] = 'Orden de Producción #' . $ordenId
                . ' generada desde la Nota de Pedido #' . $id . '.';
            header('Location: ' . BASE_URL . '/ordenproduccion/show/' . $ordenId);
            exit;
        } catch (Exception $e) {
            $mensaje = $e->getMessage();
            error_log('[Produccion NP pendiente] ' . $mensaje);

            // Si la receta usa lote/serie, la OP se crea desde el formulario
            // manual para poder seleccionar las fuentes.
            if (preg_match('/controla (serie|lote)|seleccioná exactamente|seleccioná un lote/i', $mensaje)) {
                $_SESSION['warning'] = 'La receta controla lote o N° de serie: completá la OP para seleccionar las series/lotes. ' . $mensaje;
                $destino = BASE_URL . '/ordenproduccion/create?nota_pedido_id=' . (int)$id;
                if ($recetaId > 0) {
                    $destino .= '&receta_id=' . (int)$recetaId;
                }
                header('Location: ' . $destino);
                exit;
            }

            $_SESSION['error'] = $mensaje;
            header('Location: ' . BASE_URL . '/ordenproduccion/np-pendientes');
            exit;
        }
    }

    //En la Vista Create, cuando generamos la orden, hacemos el pedido de MP, lo que hay de stock se reserva y lo que falta se pide.
    public function create()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'])) {
                error_log('se a intentado un registro rechazado por csrf. '.__FILE__.':'.__LINE__);
                $_SESSION['error'] = 'CSRF inválido. Intente nuevamente.';
                header('Location: '.BASE_URL.'/ordenproduccion/create');
                die('CSRF inválido');
            }
            try {
                $id = $this->model->crear([
                    'producto_id' => $_POST['producto_id'],
                    'receta_id'   => $_POST['receta_id'],
                    'cantidad'    => $_POST['cantidad'],
                    'f_entrega'   => $_POST['fecha_entrega'],
                    'observaciones' => $_POST['observaciones'],
                    'usuario_id'  => $_SESSION['user_id'],
                    'deposito_items' => $_POST['deposito_items'] ?? [],
                    'lote_items' => $_POST['lote_items'] ?? [],
                    'series_items' => $_POST['series_items'] ?? [],
                    'nota_pedido_id' => !empty($_POST['nota_pedido_id']) ? (int)$_POST['nota_pedido_id'] : null
                ]);

                $ordenCreada = $this->model->find((int)$id);
                if ($ordenCreada && $ordenCreada['estado'] === 'BORRADOR') {
                    $_SESSION['success'] = 'Orden de producción creada en borrador. Aprobala para reservar las materias primas.';
                } else {
                    $_SESSION['success'] = 'Orden de producción creada';
                }
                header('Location: '.BASE_URL.'/ordenproduccion/show/'.$id);
                exit;

            } catch (Exception $e) {
                $_SESSION['error'] = $e->getMessage();
                error_log('error al intentar crear orden de produccion'.$e->getMessage());
                header('Location: '.BASE_URL.'/ordenproduccion');
                exit;
            }
        }
        
        $this->view('produccion/create', [ //muestro la generacion de la orden el form y las recetas elijo receta, cantidad, fecha y observaciones. Visualiza la alerta de stock o no dependiendo si hay stock o no y al faltante da la opcion de generar una oc.
            'recetas' => (new Receta())->all(), //metodo que trae todas las recetas
            'productos' => (new Producto())->all(), // metodo que trae los productos en la vista con ajax llama a check stock.
            'receta_preseleccionada' => (int)($_GET['receta_id'] ?? 0),
            'nota_pedido_id' => (int)($_GET['nota_pedido_id'] ?? 0)
        ]);
    }

    /**
     * Aprueba una OP en BORRADOR: reserva las materias primas y la deja PENDIENTE.
     */
    public function aprobar($id)
    {
        validarId($id, BASE_URL . '/ordenproduccion');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error'] = 'Acción inválida. Para aprobar la OP usá el botón de la vista.';
            header('Location: ' . BASE_URL . '/ordenproduccion/show/' . $id);
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
            header('Location: ' . BASE_URL . '/ordenproduccion/show/' . $id);
            exit;
        }

        try {
            $this->model->aprobar((int)$id);
            $_SESSION['success'] = 'Orden de producción aprobada. Se reservaron las materias primas.';
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            error_log('[Produccion aprobar] ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/ordenproduccion/show/' . $id);
        exit;
    }

    /**
     * Genera el PDF de la OP (siempre con el estado y datos actuales) y lo sirve.
     */
    public function pdf($id)
    {
        validarId($id, BASE_URL . '/ordenproduccion');
        try {
            $path = $this->model->generarYGuardarPdf((int)$id);
            if (!is_file($path)) {
                throw new Exception('No se pudo generar el archivo PDF.');
            }
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($path) . '"');
            readfile($path);
            exit;
        } catch (Exception $e) {
            error_log('[Produccion PDF] ' . $e->getMessage());
            $_SESSION['error'] = 'No se pudo generar el PDF de la OP: ' . $e->getMessage();
            header('Location: ' . BASE_URL . '/ordenproduccion/show/' . $id);
            exit;
        }
    }

    public function addavance(int $id_avance){ //confirmo el avace de produccion, check en vista avance de produccuin, aqui es donde confirmo el stock en todos lados
        validarId($id_avance, BASE_URL . '/ordenproduccion');
        $id_op=$this->model->numeroOP((int) $id_avance);
        if ($id_op > 0 && $this->model->tieneProcesos($id_op)) {
            $_SESSION['error'] = 'Esta orden usa procesos: registrá las piezas desde el tablero de procesos.';
            header('Location: ' . BASE_URL . '/ordenproduccion/procesos/' . $id_op);
            exit;
        }

        $codigoLote = trim((string)($_POST['codigo_lote'] ?? ''));
        $numerosSerie = [];
        $rawSeries = trim((string)($_POST['numeros_serie'] ?? ''));
        if ($rawSeries !== '') {
            $numerosSerie = array_values(array_filter(array_map(
                'trim',
                preg_split('/\r\n|\r|\n|,/', $rawSeries)
            ), fn($n) => $n !== ''));
        }

        $registro=$this->model->confirmaravance($id_avance, $numerosSerie, $codigoLote); //id avance es el id en la tabla orden_produccion_detalle
        if($registro===true){
            $_SESSION['success']="Registro de avance confirmado!";
            error_log("Confirmacion del registro de avance $id_avance. ".__FILE__.':'.__LINE__);
            header('Location: '.BASE_URL.'/ordenproduccion/avance/'.$id_op);
            exit;
        }else{
            error_log("Hubo un error al agregar la confirmacion del registro de avance $id_avance. ".__FILE__.':'.__LINE__);
            $destino = $id_op > 0 ? BASE_URL.'/ordenproduccion/avance/'.$id_op : BASE_URL.'/ordenproduccion';
            header('Location: '.$destino);
            exit;
        }
    }
    public function avance(int $id) //controlador de eventos de produccion, vista avance/id,Modal del boton + iniciar produccion.
    {
        validarId($id, BASE_URL . '/ordenproduccion');

        // Las OPs nuevas con procesos usan el tablero de procesos.
        if ($this->model->tieneProcesos((int)$id)) {
            header('Location: ' . BASE_URL . '/ordenproduccion/procesos/' . $id);
            exit;
        }

        $orden = $this->model->find((int)$id); // obtengo datos de cabecera OP
        if ($orden && $orden['estado'] === 'BORRADOR') {
            $_SESSION['warning'] = 'La orden está pendiente de aprobación. Aprobala antes de producir.';
            header('Location: ' . BASE_URL . '/ordenproduccion/show/' . $id);
            exit;
        }
        $orden_det = $this->model->findopdetalle((int)$id); //Obtengo datos de detalle de OP (puede estar vacio o tener varios registros)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { // viene del modal de agregar produccion, se registra el avance y se actualiza el stock de producto y materia prima consumida, si es que hubo consumo. Se debe actualizar el estado de la OP a EN_PRODUCCION si no estaba en ese estado.
            //solo entro si hubo envio desde el modal.
            error_log('Se crea registro de avance, fecha:'.FECHA_ACTUAL.' con data: '.print_r($_POST,true).' - '.__FILE__.':'.__LINE__);
            //die();
            if (!Csrf::validate($_POST['csrf_token'])) {
                error_log('se a intentado un registro rechazado por csrf. '.__FILE__.':'.__LINE__);
                $_SESSION['error'] = 'CSRF inválido. Intente nuevamente.';
                header('Location: '.BASE_URL.'/ordenproduccion/avance/'.$id);//me vuelvo a la vista rechazando el inicio de produccion y alertando el csrf
                die('CSRF inválido');
            }
            //antes de llamar al modelo para registrar el avance,primero controlar stock de Materia Prima y luego el modelo se encarga de rechazar si se superan las cantidades.
            try {
                //CUANDO CHEQUEO TENGO QUE VALIDAR NO SOLO LA RESERVA SINO QUE SI AL RESERVA SE HIZO SIN STOCK, SE REGISTRA IGUAL.
                $stockCheck = $this->model->producirvsStockMP($_POST['receta_id'], $_POST['cantidad_producida'], (int) $id);
                error_log('Resultado control stock MP para avance OP '.$id.': '.print_r($stockCheck,true).' - '.__FILE__.':'.__LINE__);
                //error=sin stock, warnign stock insuficiente, niguno permite producir.
                //die();
                if (!empty($stockCheck['faltantes_productos'])) {
                    $_SESSION['error'] = 'No hay stock suficiente de productos componentes: '
                        . $this->model->resumenFaltantesProductos($stockCheck);
                    error_log('stockcheck productos para avance OP '.$id.': '.print_r($stockCheck['faltantes_productos'],true).' - '.__FILE__.':'.__LINE__);
                    header('Location: '.BASE_URL.'/ordenproduccion/avance/'.$id);
                    exit;
                }
                if ($stockCheck['estado'] === 'error') { // tengo 0 stock reservado de todas las mp
                    $_SESSION['error'] = 'No hay stock de Materia Prima para producir la cantidad solicitada.';
                    error_log('stockcheck: '.$stockCheck['estado'].', para avance OP '.$id.': '.print_r($stockCheck,true).' - '.__FILE__.':'.__LINE__);
                    header('Location: '.BASE_URL.'/ordenproduccion/avance/'.$id);
                    exit;
                }
                if ($stockCheck['estado'] === 'warning') { // algunas MP no tienen stock
                    $_SESSION['error'] = 'No hay stock suficiente de Materia Prima para producir la cantidad solicitada.';
                    error_log('stockcheck: '.$stockCheck['estado'].', para avance OP '.$id.': '.print_r($stockCheck,true).' - '.__FILE__.':'.__LINE__);
                    header('Location: '.BASE_URL.'/ordenproduccion/avance/'.$id);
                    exit;
                }
            } catch (Exception $e) {
                error_log('Error al chequear stock antes de registrar avance: '.$e->getMessage().' - '.__FILE__.':'.__LINE__);
                $_SESSION['error'] = 'Error al verificar stock. Intente nuevamente.';
                header('Location: '.BASE_URL.'/ordenproduccion/avance/'.$id);
                exit;
            }
            //si el stock esta ok, en todas sus MP para la contidad a producir permite generar el registro a producir.
            try {
                $id = $this->model->avances([
                    'orden_id'   => $_POST['orden_id'],
                    'producto_id' => $_POST['producto_id'],
                    'cantidad_producida'    => $_POST['cantidad_producida'],
                    'f_registro'   => FECHA_ACTUAL,
                    'observaciones' => $_POST['observaciones'],
                    'usuario_id'  => $_SESSION['user_id']
                ]);
                //En el modelo:
                //Al registrar el avance, solo se hace con MP reservada, se debe insertar un registro en la tabla de reservas para ese MP id y OP id
                // con el estado consumido y la cantidad consumida, la reserva de stock sera RESERVADO - (CONSUMIDO+LIBERADO).
                //se descarta el trigger y tbla de hsitoricos.
                //Se debe aumentar el stock del producto producido. En la tabla de movimientos_stock se reigistra el ingreso de Producto y el conusmo de MP desde
                //la reserva, con el detalle de que es un registro de avance de OP.
            } catch (Exception $e) {
                error_log('sesion anterior'.print_r($_SESSION['error'],true));
                $_SESSION['error'] .= $e->getMessage();
                error_log('error al intentar crear registro de avance en OP '.$id.' - '.$e->getMessage());
                header('Location: '.BASE_URL.'/ordenproduccion/avance/'.$id);
                exit;
            }
            //$_SESSION['success'] = 'Registro de produccion creado';
            header('Location: '.BASE_URL.'/ordenproduccion/avance/'.$id);
            exit;
        }
        if (!$orden) {
            $_SESSION['error'] = 'Orden no encontrada';
            header('Location: '.BASE_URL.'/produccion');
            exit;
        }

        $this->view('produccion/avance', [
            'orden' => $orden,
            'orden_det' => $orden_det,
            'csrf' => Csrf::generate(),
            'validacionProductos' => $this->model->validarStockProductosOP((int)$id),
        ]);
    }


    /**
     * Tablero de procesos de una OP (cantidades por proceso e historial).
     */
    public function procesos(int $id): void
    {
        validarId($id, BASE_URL . '/ordenproduccion');

        if (!$this->model->tieneProcesos((int)$id)) {
            header('Location: ' . BASE_URL . '/ordenproduccion/avance/' . $id);
            exit;
        }

        $orden = $this->model->find((int)$id);
        if (!$orden) {
            $_SESSION['error'] = 'Orden no encontrada';
            header('Location: ' . BASE_URL . '/ordenproduccion');
            exit;
        }
        if ($orden['estado'] === 'BORRADOR') {
            $_SESSION['warning'] = 'La orden está pendiente de aprobación. Aprobala antes de producir.';
            header('Location: ' . BASE_URL . '/ordenproduccion/show/' . $id);
            exit;
        }

        $this->view('produccion/procesos', [
            'orden' => $orden,
            'procesos' => $this->model->procesosOP((int)$id),
            'movimientos' => $this->model->movimientosProcesos((int)$id, 40),
            'totalFinalizado' => $this->model->totalFinalizado((int)$id),
            'validacionProductos' => $this->model->validarStockProductosOP((int)$id),
        ]);
    }

    public function iniciarProceso(int $id): void
    {
        validarId($id, BASE_URL . '/ordenproduccion');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/ordenproduccion/procesos/' . $id);
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido.';
            header('Location: ' . BASE_URL . '/ordenproduccion/procesos/' . $id);
            exit;
        }

        $cantidad = (float)str_replace(',', '.', (string)($_POST['cantidad'] ?? '0'));
        $observaciones = trim((string)($_POST['observaciones'] ?? ''));

        $ok = $this->model->iniciarPiezasProceso(
            (int)$id,
            $cantidad,
            (int)($_SESSION['user_id'] ?? 0),
            $observaciones
        );
        if ($ok) {
            $_SESSION['success'] = 'Producción iniciada. Piezas cargadas en el primer proceso.';
        }

        header('Location: ' . BASE_URL . '/ordenproduccion/procesos/' . $id);
        exit;
    }

    public function moverProceso(int $id): void
    {
        validarId($id, BASE_URL . '/ordenproduccion');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/ordenproduccion/procesos/' . $id);
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido.';
            header('Location: ' . BASE_URL . '/ordenproduccion/procesos/' . $id);
            exit;
        }

        $procesoId = (int)($_POST['proceso_id'] ?? 0);
        $cantidad = (float)str_replace(',', '.', (string)($_POST['cantidad'] ?? '0'));
        $observaciones = trim((string)($_POST['observaciones'] ?? ''));

        $ok = $this->model->moverPiezasProceso(
            (int)$id,
            $procesoId,
            $cantidad,
            (int)($_SESSION['user_id'] ?? 0),
            $observaciones
        );
        if ($ok) {
            $_SESSION['success'] = 'Piezas movidas al siguiente proceso.';
        }

        header('Location: ' . BASE_URL . '/ordenproduccion/procesos/' . $id);
        exit;
    }

    public function finalizarProceso(int $id): void
    {
        validarId($id, BASE_URL . '/ordenproduccion');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/ordenproduccion/procesos/' . $id);
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido.';
            header('Location: ' . BASE_URL . '/ordenproduccion/procesos/' . $id);
            exit;
        }

        $procesoId = (int)($_POST['proceso_id'] ?? 0);
        $cantidad = (float)str_replace(',', '.', (string)($_POST['cantidad'] ?? '0'));
        $observaciones = trim((string)($_POST['observaciones'] ?? ''));
        $codigoLote = trim((string)($_POST['codigo_lote'] ?? ''));
        $numerosSerie = [];
        $rawSeries = trim((string)($_POST['numeros_serie'] ?? ''));
        if ($rawSeries !== '') {
            $numerosSerie = array_values(array_filter(array_map(
                'trim',
                preg_split('/\r\n|\r|\n|,/', $rawSeries)
            ), fn($n) => $n !== ''));
        }

        $ok = $this->model->finalizarPiezasProceso(
            (int)$id,
            $procesoId,
            $cantidad,
            (int)($_SESSION['user_id'] ?? 0),
            $observaciones,
            $numerosSerie,
            $codigoLote
        );
        if ($ok) {
            $_SESSION['success'] = 'Piezas finalizadas y sumadas al stock de producto terminado.';
        }

        header('Location: ' . BASE_URL . '/ordenproduccion/procesos/' . $id);
        exit;
    }

    public function show($id) //ver una OP en datalle estado y requerimientos
    {
        validarId($id, BASE_URL . '/ordenproduccion');
        $orden = $this->model->find((int)$id);
        $reservas = $this->model->findreservas((int)$id);
        $orden_det = $this->model->findopdetalle((int)$id);
        if (!$orden) {
            $_SESSION['error'] = 'Orden no encontrada';
            header('Location: '.BASE_URL.'/produccion');
            exit;
        }

        $productosReceta = [];
        $totalProductos = 0;
        $recetaModel = new Receta();
        foreach ($recetaModel->detalleProductos((int)$orden['receta_id']) as $prod) {
            $cantidadTotal = (float)$prod['cantidad'] * (float)$orden['cantidad'];
            $precioUnitario = (float)($prod['precio_venta'] ?? 0);
            $subtotal = $precioUnitario * $cantidadTotal;
            $totalProductos += $subtotal;
            $productosReceta[] = array_merge($prod, [
                'cantidad_total'  => $cantidadTotal,
                'precio_unitario' => $precioUnitario,
                'subtotal'        => $subtotal,
            ]);
        }

        $this->view('produccion/show', [
            'orden' => $orden,
            'reservas' => $reservas,
            'orden_det' => $orden_det,
            'tieneProcesos' => $this->model->tieneProcesos((int)$id),
            'productos_receta' => $productosReceta,
            'total_productos' => $totalProductos,
            'validacionProductos' => $this->model->validarStockProductosOP((int)$id),
        ]);
    }

    public function checkStock() //este controlador se usa para el chequeo de stock via ajax y poder mostrar si hay stock para las distintas cantidads que se vayan eligiendo a producir
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['estado' => 'error', 'mensaje' => 'Método no permitido.']);
            return;
        }

        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!Csrf::validate($token)) {
            http_response_code(419);
            echo json_encode(['estado' => 'error', 'mensaje' => 'Token CSRF inválido o vencido. Recargá la página.']);
            return;
        }

        $recetaId  = (int)($_POST['receta_id'] ?? 0);
        $cantidad  = (float)($_POST['cantidad'] ?? 0);

        if ($recetaId <= 0 || $cantidad <= 0) {
            echo json_encode([
                'estado'    => 'none',
                'faltantes' => [],
                'items'     => [],
                'productos' => [],
            ]);
            return;
        }

        try {
            $model = new OrdenProduccion();
            $resultado = $model->chequearStockReceta($recetaId, $cantidad); // desde el modelo consulta la receta y calcula el stock de materias primas para el producto
            echo json_encode($resultado);
        } catch (Throwable $e) {
            error_log('[Produccion checkStock] ' . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'estado'    => 'error',
                'mensaje'   => 'No se pudo verificar el stock: ' . $e->getMessage(),
                'faltantes' => [],
                'items'     => [],
                'productos' => [],
            ]);
        }
    }
    // realizar la metodologia del consumo o devolucion de mp en reservas
    
    public function producir($id) // habilita el proceso de produccion de x cantidad solicitada en la OP
    {
        validarId($id, BASE_URL . '/ordenproduccion');

        $orden = $this->model->find((int)$id);
        if ($orden && $orden['estado'] === 'BORRADOR') {
            $_SESSION['warning'] = 'La orden está pendiente de aprobación. Aprobala antes de producir.';
            header('Location: ' . BASE_URL . '/ordenproduccion/show/' . $id);
            exit;
        }

        $checkProductos = $this->model->validarStockProductosOP((int)$id);
        if ($checkProductos['estado'] !== 'ok') {
            $mensaje = 'No se puede iniciar la produccion: faltan productos componentes. '
                . $this->model->resumenFaltantesProductos($checkProductos);
            if ($checkProductos['max_producible'] !== null) {
                $mensaje .= ' Maximo producible con el stock actual: '
                    . number_format((float)$checkProductos['max_producible'], 3, ',', '.') . '.';
            }
            $_SESSION['error'] = $mensaje;
            header('Location: '.BASE_URL.'/ordenproduccion/show/'.$id);
            exit;
        }

        $this->model->actualizarEstado((int)$id, 'EN_PRODUCCION');
        $_SESSION['success'] = 'Orden de producción en estado "En Producción"';
        header('Location: '.BASE_URL.'/ordenproduccion/show/'.$id);
        exit;
    }
    public function finalizarproduccion($id)
    {
        validarId($id, BASE_URL . '/ordenproduccion');
        $this->requirePostCsrf(BASE_URL . '/ordenproduccion');
        $orden = $this->model->find((int)$id);
        if ($orden && $orden['estado'] === 'BORRADOR') {
            $_SESSION['warning'] = 'La orden está pendiente de aprobación. Aprobala antes de producir.';
            header('Location: ' . BASE_URL . '/ordenproduccion/show/' . $id);
            exit;
        }
        if ($this->model->tieneProcesos((int)$id)) {
            $_SESSION['error'] = 'Esta OP se finaliza automáticamente cuando todas las piezas terminan el último proceso.';
            header('Location: ' . BASE_URL . '/ordenproduccion/procesos/' . $id);
            exit;
        }
        $this->model->actualizarEstado((int)$id, 'FINALIZADA');
        $_SESSION['success'] = 'Orden de producción finalizada';
        header('Location: '.BASE_URL.'/ordenproduccion/show/'.$id);
        exit;
    }
    //funcion para cancelar la OP, se deve devolver a stock la materia prima que estaba reservada.
    public function cancelarproduccion($id)
    {
        validarId($id, BASE_URL . '/ordenproduccion');
        $this->requirePostCsrf(BASE_URL . '/ordenproduccion');
        //$this->model->actualizarEstado((int)$id, 'CANCELADA');
        $cancelacion=$this->model->cancelarproduccion($id);
        if ($cancelacion) {
            $_SESSION['success'] = 'Orden de producción cancelada';
        }
        header('Location: '.BASE_URL.'/ordenproduccion/show/'.$id);
        exit;
    }
}