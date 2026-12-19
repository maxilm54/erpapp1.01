<?php
require_once BASE_PATH.'/app/core/Controller.php';
require_once BASE_PATH.'/app/models/Remitosalida.php';
require_once BASE_PATH.'/app/models/Notapedido.php';
require_once BASE_PATH.'/app/models/Cliente.php';
require_once BASE_PATH.'/app/models/Deposito.php';
require_once BASE_PATH.'/app/models/Reservaproductonp.php';
require_once BASE_PATH.'/app/models/Campopersonalizado.php';
require_once BASE_PATH.'/app/models/Configuracion.php';
require_once BASE_PATH.'/app/models/ListaPrecio.php';
require_once BASE_PATH.'/app/services/MailService.php';
require_once BASE_PATH.'/app/helpers/DocumentoBimonetario.php';
class RemitosSalidaController extends Controller
{
    private RemitoSalida $model;
    private NotaPedido $np;
    private Cliente $cli;

    public function __construct()
    {
        $this->model = new RemitoSalida();
        $this->np = new NotaPedido();
        $this->cli = new Cliente();
    }
    public function index()
    {
        $remitos = $this->model->all();

        $this->view('remitos_salida/index', [
            'remitos' => $remitos,
            'csrf' => Csrf::generate()
        ]);
    }

    /**
     * Confirma la entrega de un remito (POST con CSRF).
     * El remito nace con la entrega pendiente; confirmarla libera el
     * compromiso de entrega para la baja de productos.
     */
    public function confirmarEntrega($id)
    {
        validarId($id, BASE_URL . '/remitossalida');
        $volver = ($_POST['volver'] ?? '') === 'show' ? '/show/' . (int)$id : '';

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error'] = 'Acción inválida. Para confirmar la entrega use el botón del remito.';
            header('Location: ' . BASE_URL . '/remitossalida' . $volver);
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Intente nuevamente.';
            header('Location: ' . BASE_URL . '/remitossalida' . $volver);
            exit;
        }

        if (!$this->model->find((int)$id)) {
            $_SESSION['error'] = 'El remito no existe.';
            header('Location: ' . BASE_URL . '/remitossalida');
            exit;
        }

        if ($this->model->confirmarEntrega((int)$id, (int)($_SESSION['user_id'] ?? 0))) {
            $_SESSION['success'] = 'Entrega del remito #' . (int)$id . ' confirmada.';
        } else {
            $_SESSION['warning'] = 'El remito #' . (int)$id . ' ya tenía la entrega confirmada.';
        }

        header('Location: ' . BASE_URL . '/remitossalida' . $volver);
        exit;
    }

    /**
     * Revierte la confirmacion de entrega del remito (POST con CSRF).
     * El remito vuelve a quedar pendiente de entrega.
     */
    public function revertirEntrega($id)
    {
        validarId($id, BASE_URL . '/remitossalida');
        $volver = ($_POST['volver'] ?? '') === 'show' ? '/show/' . (int)$id : '';

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error'] = 'Acción inválida. Para revertir la entrega use el botón del remito.';
            header('Location: ' . BASE_URL . '/remitossalida' . $volver);
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Intente nuevamente.';
            header('Location: ' . BASE_URL . '/remitossalida' . $volver);
            exit;
        }

        if (!$this->model->find((int)$id)) {
            $_SESSION['error'] = 'El remito no existe.';
            header('Location: ' . BASE_URL . '/remitossalida');
            exit;
        }

        if ($this->model->revertirEntrega((int)$id)) {
            $_SESSION['success'] = 'Entrega del remito #' . (int)$id . ' revertida: vuelve a quedar pendiente.';
        } else {
            $_SESSION['warning'] = 'El remito #' . (int)$id . ' no estaba marcado como entregado.';
        }

        header('Location: ' . BASE_URL . '/remitossalida' . $volver);
        exit;
    }

    /**
     * AJAX: devuelve las series DISPONIBLES en un depósito para un producto o MP.
     * GET: deposito_id, producto_id (opcional), materia_prima_id (opcional)
     */
    public function seriesDisponibles(): void
    {
        header('Content-Type: application/json');
        $depositoId = (int)($_GET['deposito_id'] ?? 0);
        $productoId = !empty($_GET['producto_id']) ? (int)$_GET['producto_id'] : null;
        $mpId = !empty($_GET['materia_prima_id']) ? (int)$_GET['materia_prima_id'] : null;

        if ($depositoId <= 0 || ($productoId === null && $mpId === null)) {
            echo json_encode([]);
            return;
        }

        require_once BASE_PATH . '/app/models/Serie.php';
        $serieModel = new Serie();
        $series = $serieModel->disponibles($depositoId, $productoId, $mpId);
        echo json_encode($series);
    }

    /**
     * AJAX: devuelve los lotes con stock en un deposito para un producto o MP.
     */
    public function lotesDisponibles(): void
    {
        header('Content-Type: application/json');
        $depositoId = (int)($_GET['deposito_id'] ?? 0);
        $productoId = !empty($_GET['producto_id']) ? (int)$_GET['producto_id'] : null;
        $mpId = !empty($_GET['materia_prima_id']) ? (int)$_GET['materia_prima_id'] : null;

        if ($depositoId <= 0 || ($productoId === null && $mpId === null)) {
            echo json_encode([]);
            return;
        }

        require_once BASE_PATH . '/app/models/Lote.php';
        $loteModel = new Lote();
        $lotes = $productoId !== null
            ? $loteModel->disponiblesProducto($productoId, $depositoId)
            : $loteModel->disponiblesMateriaPrima((int)$mpId, $depositoId);
        echo json_encode($lotes);
    }

    public function pdf($id) // funcion para descargar los pdf remitados
    {
        validarId($id, BASE_URL . '/remitossalida');
        $remito = $this->model->find($id);

        if (!$remito || !$remito['pdf_path']) {
            die('PDF no disponible');
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($remito['pdf_path']) . '"');
        readfile($remito['pdf_path']);
        exit;
    }

    public function regenerarPdf($id)
    {
        Auth::requireLogin();
        Auth::requireTenant();
        validarId($id, BASE_URL . '/remitossalida');

        try {
            $this->model->generarYGuardarPdf((int)$id);
            $_SESSION['success'] = 'PDF regenerado correctamente.';
        } catch (Exception $e) {
            $_SESSION['error'] = 'Error al regenerar PDF: ' . $e->getMessage();
            error_log('Error regenerando PDF remito: ' . $e->getMessage());
        }

        header("Location: " . BASE_URL . "/remitossalida/show/$id");
        exit;
    }

        public function create($notaPedidoId) // llamo al form para remitar una NP
    {
        validarId($notaPedidoId, BASE_URL . '/remitossalida');
        $np = $this->np->findWithPendientes((int)$notaPedidoId);

        if (!$np) {
            $_SESSION['error'] = 'Nota de Pedido #' . (int)$notaPedidoId . ' inexistente.';
            header('Location: ' . BASE_URL . '/notaspedido');
            exit;
        }

        $cli_act = $this->cli->cliactive((int)$np['id_cliente']);
        if (!$cli_act || (int)($cli_act['activo'] ?? 0) === 0) {
            $_SESSION['error'] = 'Cliente inactivo: no se puede remitar.';
            header('Location: ' . BASE_URL . '/notaspedido');
            exit;
        }

        if ($np['estado'] !== 'APROBADA') {
            $_SESSION['error'] = 'Nota de Pedido #' . (int)$notaPedidoId . ' no aprobada o anulada.';
            header('Location: ' . BASE_URL . '/notaspedido');
            exit;
        }
        //hasta aqui si no hay errores sigo con el form

        if ($_SERVER['REQUEST_METHOD'] === 'POST') { //cuando desde el form envio el post inicio el proceso de generacion del remito
            error_log('POST recibido para crear Remito de Salida');
            try {
                $hayProductos = !empty($_POST['items']);
                $hayMateriasPrimas = false;
                foreach (($_POST['items_mp'] ?? []) as $mpDatos) {
                    if (is_array($mpDatos) && (($mpDatos['cantidad'] ?? 0) > 0 || !empty($mpDatos['series']))) {
                        $hayMateriasPrimas = true;
                        break;
                    }
                }
                $hayLibres = false;
                foreach (($_POST['items_manual'] ?? []) as $v) {
                    $cant = is_array($v) ? (float)($v['cantidad'] ?? 0) : (float)$v;
                    if ($cant > 0) { $hayLibres = true; break; }
                }
                if (!$hayProductos && !$hayMateriasPrimas && !$hayLibres) { //si no hay items no puedo generar el remito
                    throw new Exception('No hay productos ni materias primas para remitar');
                }
                error_log('Creando Remito de Salida '.print_r($_POST['items'] ?? [], true).'-'.__FILE__.'-'.__LINE__); //se ascienta un log de los items a remitir

                // Normalizar items: pasar de [producto_id => cantidad] a [producto_id => ['cantidad' => ..., 'deposito_id' => ..., 'series' => [...]]]
                $itemsNormalizados = [];
                foreach (($_POST['items'] ?? []) as $productoId => $cantidad) {
                    if (is_array($cantidad)) {
                        $itemNorm = [
                            'cantidad' => (float)($cantidad['cantidad'] ?? 0),
                            'deposito_id' => !empty($cantidad['deposito_id']) ? (int)$cantidad['deposito_id'] : null,
                            'lote_id' => !empty($cantidad['lote_id']) ? (int)$cantidad['lote_id'] : null
                        ];
                        // Series seleccionadas (para productos con usa_serie)
                        if (!empty($cantidad['series']) && is_array($cantidad['series'])) {
                            $itemNorm['series'] = array_values(array_filter(array_map('intval', $cantidad['series'])));
                            // Si hay series, la cantidad es el número de series seleccionadas
                            $itemNorm['cantidad'] = count($itemNorm['series']);
                        }
                        $itemsNormalizados[(int)$productoId] = $itemNorm;
                    } else {
                        $itemsNormalizados[(int)$productoId] = [
                            'cantidad' => (float)$cantidad,
                            'deposito_id' => !empty($_POST['deposito_' . $productoId]) ? (int)$_POST['deposito_' . $productoId] : null,
                            'lote_id' => null
                        ];
                    }
                }

                // Lineas libres de la NP (sin producto, no descuentan stock)
                $itemsManuales = [];
                foreach (($_POST['items_manual'] ?? []) as $detalleId => $datos) {
                    $cantidad = is_array($datos) ? (float)($datos['cantidad'] ?? 0) : (float)$datos;
                    if ($cantidad > 0) {
                        $itemsManuales[(int)$detalleId] = $cantidad;
                    }
                }

                // Lineas de materias primas (config usar_venta_mp)
                $itemsMpNormalizados = [];
                foreach (($_POST['items_mp'] ?? []) as $mpId => $datos) {
                    $itemNorm = [
                        'cantidad' => 0.0,
                        'deposito_id' => null,
                        'lote_id' => null,
                        'precio' => 0.0,
                    ];
                    if (is_array($datos)) {
                        $itemNorm['cantidad'] = (float)($datos['cantidad'] ?? 0);
                        $itemNorm['deposito_id'] = !empty($datos['deposito_id']) ? (int)$datos['deposito_id'] : null;
                        $itemNorm['lote_id'] = !empty($datos['lote_id']) ? (int)$datos['lote_id'] : null;
                        $itemNorm['precio'] = (float)($datos['precio'] ?? 0);
                        if (!empty($datos['series']) && is_array($datos['series'])) {
                            $series = array_values(array_unique(array_filter(array_map('intval', $datos['series']))));
                            $itemNorm['series'] = $series;
                            $itemNorm['cantidad'] = count($series);
                        }
                    } else {
                        $itemNorm['cantidad'] = (float)$datos;
                    }
                    if ($itemNorm['cantidad'] > 0) {
                        $itemsMpNormalizados[(int)$mpId] = $itemNorm;
                    }
                }

                $id = $this->model->create(
                    (int)$notaPedidoId,
                    (int)$_SESSION['user_id'],
                    $itemsNormalizados,
                    $_POST['observaciones'] ?? null,
                    $itemsManuales,
                    $itemsMpNormalizados,
                    [
                        'impuestos_venta_present' => isset($_POST['impuestos_venta_present']),
                        'impuestos_venta' => $_POST['impuestos_venta'] ?? [],
                    ]
                );
                error_log('Remito de Salida creado con ID: ' . $id . ' - ' . __FILE__ . ':' . __LINE__);

                // Campos personalizados del formulario (config Empresa -> Configuraciones)
                try {
                    (new Campopersonalizado())->guardarDesdePost('REMITO_SALIDA', (int)$id, $_POST['campos_cp'] ?? []);
                } catch (Exception $e) {
                    error_log('[Campos Remito] ' . $e->getMessage());
                }

                // GENERAR Y GUARDA PDF AUTOMÁTICO (antes descargaba auto ahora no por seguridad)
                //$this->model->generarPdf($id); -> obsoleto, ahora lo hago y lo guardo en la db
                $this->model->generarYGuardarPdf($id);
                $_SESSION['success'] = 'Remito de Salida creado correctamente.';
                $this->reenviar($id); //llamo a la funcion de reenviar mail automaticamente al crear el remito
                header("Location: " . BASE_URL . "/remitossalida/show/$id");
                exit;

            } catch (Exception $e) {
                $_SESSION['error'] = $e->getMessage();
                error_log('Error al crear Remito de Salida: ' . $e->getMessage() . ' - ' . __FILE__ . ':' . __LINE__);
            }
        }

        $reservasNp = [];
        $depositoReservadoNp = null;
        try {
            $reservasNp = (new Reservaproductonp())->resumenPorProducto((int)$notaPedidoId);
            $depositoReservadoNp = (new Deposito())->getReservadoNp();
        } catch (Exception $e) {
            error_log('[Remito reservas NP] ' . $e->getMessage());
        }

        // Produccion de la NP: para items libres no hay stock, lo producido se
        // remite desde la linea libre. Se sugiere esa cantidad en el formulario.
        $produccionNp = null;
        $producidoLibre = 0.0;
        $producidoTotalNp = 0.0;
        try {
            $produccionNp = $this->np->ordenProduccionDeNota((int)$notaPedidoId);
            $lineasLibres = 0;
            $remitidoLibre = 0.0;
            foreach (($np['detalle'] ?? []) as $lineaNp) {
                if (empty($lineaNp['producto_id'])) {
                    $lineasLibres++;
                    $remitidoLibre += (float)($lineaNp['remitida'] ?? 0);
                }
            }
            if ($produccionNp && $lineasLibres === 1) {
                $producidoTotalNp = (float)($produccionNp['producido'] ?? 0);
                $producidoLibre = max(0, $producidoTotalNp - $remitidoLibre);
            }
        } catch (Exception $e) {
            error_log('[Remito produccion NP] ' . $e->getMessage());
        }

        $this->view('remitos_salida/form', [ //muestro el form con la info de la np para remitar
            'np' => $np,
            'depositos' => (new Deposito())->allSeleccionables(false),
            'reservasNp' => $reservasNp,
            'depositoReservadoNp' => $depositoReservadoNp,
            'produccionNp' => $produccionNp,
            'producidoLibre' => $producidoLibre,
            'producidoTotalNp' => $producidoTotalNp,
            'cpCampos' => (new Campopersonalizado())->porModulo('REMITO_SALIDA'),
            'cpValores' => []
        ]);
    }

    public function show($id)
    {
        validarId($id, BASE_URL . '/remitossalida');
        $remito = $this->model->find($id);
        if (!$remito){
            $_SESSION['error'] = 'El remito no existe.';
            error_log('Remito no encontrado - ' . __FILE__ . ':' . __LINE__);
            die('Remito no encontrado');
        } 

        $listaPrecioNombre = null;
        if (!empty($remito['lista_precio_id'])) {
            $listaPrecio = (new ListaPrecio())->find((int)$remito['lista_precio_id']);
            $listaPrecioNombre = $listaPrecio['nombre'] ?? null;
        }

        $comprobanteFiscal = null;
        try {
            $stCf = Database::getInstance()->prepare("
                SELECT id, letra, punto_venta, numero, estado
                FROM comprobantes_fiscales
                WHERE origen_modulo = 'REMITO_SALIDA' AND origen_id = ? AND clase = 'FACTURA'
                ORDER BY id DESC LIMIT 1
            ");
            $stCf->execute([(int)$id]);
            $comprobanteFiscal = $stCf->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            $comprobanteFiscal = null;
        }

        $this->view('remitos_salida/show', [
            'remito' => $remito,
            'csrf' => Csrf::generate(),
            'listaPrecioNombre' => $listaPrecioNombre,
            'comprobanteFiscal' => $comprobanteFiscal
        ]);
    }

    public function reenviar($id) //numero de remito a reenviar
    {
        validarId($id, BASE_URL . '/remitossalida');
        $remito = $this->model->findCompleto((int)$id); //traigo el array de datos del remito completo

        if (!$remito || empty($remito['pdf_path'])) {
            $_SESSION['error'] = 'Remito inválido o sin PDF.';
            header("Location: " . BASE_URL . "/remitossalida/show/$id");
            exit;
        }

        try {
            $mail = new MailService(); //instancio el servicio de mail
            $mail->enviarRemito(    //llamo al metodo para enviar el remito por mail
                $remito['cliente'],
                $remito,
                $_SESSION['user_id']
            );

            $_SESSION['success'] = 'Remito reenviado correctamente.';

        } catch (Exception $e) {
            $_SESSION['error'] = 'Error al reenviar remito.' . $e->getMessage();
            error_log('Error al reenviar remito: ' . $e->getMessage() . ' - ' . __FILE__ . ':' . __LINE__);
        }

        header("Location: " . BASE_URL . "/remitossalida/show/$id");
        exit;
    }

    // =====================================================
    // REMITO MANUAL (sin Nota de Pedido)
    // =====================================================

    /**
     * Formulario para crear remito manual.
     */
    public function createManual()
    {
        $clientes = $this->cli->allactive();
        $productos = $this->getProductos();
        $usarVentaMp = (new Configuracion())->activa('usar_venta_mp', false);

        $this->view('remitos_salida/form_manual', array_merge([
            'clientes' => $clientes,
            'productos' => $productos,
            'usarVentaMp' => $usarVentaMp,
            'depositos' => (new Deposito())->allSeleccionables(false),
            'cotizacionActual' => DocumentoBimonetario::cotizacion(),
            'cotizacionesRecientes' => (new CotizacionService())->recientes(15),
        ], (new ListaPrecio())->contextoFormulario()));
    }

    /**
     * Lista elegida para un remito manual (solo si la config esta activa).
     */
    private function listaPrecioManualDesdePost(): ?int
    {
        if (!(new Configuracion())->activa('usar_listas_precios', false)) {
            return null;
        }

        $model = new ListaPrecio();
        $id = (int)($_POST['lista_precio_id'] ?? 0);
        if ($id > 0) {
            $lista = $model->find($id);
            if ($lista && (int)$lista['activo'] === 1) {
                return $id;
            }
        }

        $base = $model->asegurarBase();
        return !empty($base['id']) ? (int)$base['id'] : null;
    }

    /**
     * Guardar remito manual.
     */
    public function storeManual()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . BASE_URL . "/remitossalida");
            exit;
        }

        try {
            $items = $_POST['items'] ?? [];
            $itemsManuales = $_POST['items_manual'] ?? [];

            // Validar que haya al menos un item
            $tieneProductos = false;
            foreach ($items as $key => $datos) {
                if (is_array($datos) && (($datos['cantidad'] ?? 0) > 0)) {
                    $tieneProductos = true;
                    break;
                }
            }
            $tieneManuales = !empty($itemsManuales) && count(array_filter($itemsManuales, fn($m) => $m && $this->decodeManualItem($m)['cantidad'] > 0)) > 0;
            $tieneMateriasPrimas = false;
            foreach (($_POST['items_mp'] ?? []) as $mpDatos) {
                if (is_array($mpDatos) && (($mpDatos['cantidad'] ?? 0) > 0 || !empty($mpDatos['series']))) {
                    $tieneMateriasPrimas = true;
                    break;
                }
            }

            if (!$tieneProductos && !$tieneMateriasPrimas && !$tieneManuales) {
                throw new Exception('No hay items para remitar');
            }

            // Normalizar items de productos
            $itemsNormalizados = [];
            foreach ($items as $productoId => $datos) {
                if (is_numeric($productoId)) {
                    if (is_array($datos)) {
                        $itemNorm = [
                            'cantidad' => (float)($datos['cantidad'] ?? 0),
                            'precio' => (float)($datos['precio'] ?? 0),
                            'deposito_id' => !empty($datos['deposito_id']) ? (int)$datos['deposito_id'] : null,
                            'lote_id' => !empty($datos['lote_id']) ? (int)$datos['lote_id'] : null,
                        ];
                        // Series seleccionadas (para productos con usa_serie)
                        if (!empty($datos['series']) && is_array($datos['series'])) {
                            $itemNorm['series'] = array_values(array_filter(array_map('intval', $datos['series'])));
                            $itemNorm['cantidad'] = count($itemNorm['series']);
                        }
                        if ($itemNorm['cantidad'] > 0) {
                            $itemsNormalizados[(int)$productoId] = $itemNorm;
                        }
                    }
                }
            }

            // Decodificar items manuales
            $itemsManualesDecodificados = [];
            foreach ($itemsManuales as $item) {
                $decoded = $this->decodeManualItem($item);
                if ($decoded && $decoded['cantidad'] > 0) {
                    $itemsManualesDecodificados[] = $decoded;
                }
            }

            // Lineas de materias primas (config usar_venta_mp)
            $itemsMpNormalizados = [];
            foreach (($_POST['items_mp'] ?? []) as $mpId => $datos) {
                if (!is_array($datos)) continue;
                $itemNorm = [
                    'cantidad' => (float)($datos['cantidad'] ?? 0),
                    'precio' => (float)($datos['precio'] ?? 0),
                    'deposito_id' => !empty($datos['deposito_id']) ? (int)$datos['deposito_id'] : null,
                    'lote_id' => !empty($datos['lote_id']) ? (int)$datos['lote_id'] : null,
                ];
                if (!empty($datos['series']) && is_array($datos['series'])) {
                    $series = array_values(array_unique(array_filter(array_map('intval', $datos['series']))));
                    $itemNorm['series'] = $series;
                    $itemNorm['cantidad'] = count($series);
                }
                if ($itemNorm['cantidad'] > 0) {
                    $itemsMpNormalizados[(int)$mpId] = $itemNorm;
                }
            }

            // Construir datos del cliente
            $clienteData = [];
            $tipoCliente = $_POST['tipo_cliente'] ?? 'existente';

            if ($tipoCliente === 'existente' && !empty($_POST['cliente_id'])) {
                $clienteData['cliente_id'] = (int)$_POST['cliente_id'];
            } else {
                $clienteData['cliente_nombre'] = trim($_POST['cliente_nombre'] ?? '');
                $clienteData['cliente_cuit'] = trim($_POST['cliente_cuit'] ?? '');
                $clienteData['cliente_direccion'] = trim($_POST['cliente_direccion'] ?? '');
                $clienteData['cliente_email'] = trim($_POST['cliente_email'] ?? '');
                $clienteData['cliente_telefono'] = trim($_POST['cliente_telefono'] ?? '');
                $clienteData['cliente_localidad'] = trim($_POST['cliente_localidad'] ?? '');

                if (empty($clienteData['cliente_nombre'])) {
                    throw new Exception('El nombre o razón social del cliente es obligatorio.');
                }

                if (empty($clienteData['cliente_email'])) {
                    $clienteData['cliente_email'] = 'contacto@alimentostriba.com.ar';
                }
            }

            $id = $this->model->createManual(
                (int)$_SESSION['user_id'],
                $itemsNormalizados,
                $itemsManualesDecodificados,
                $clienteData,
                $_POST['observaciones'] ?? null,
                $this->listaPrecioManualDesdePost(),
                $itemsMpNormalizados,
                DocumentoBimonetario::cotizacionDesdePost($_POST),
                [
                    'impuestos_venta_present' => isset($_POST['impuestos_venta_present']),
                    'impuestos_venta' => $_POST['impuestos_venta'] ?? [],
                ]
            );

            $this->model->generarYGuardarPdf($id);

            // Enviar email automático si el cliente tiene email
            try {
                $emailCliente = $clienteData['cliente_email'] ?? $clienteData['email'] ?? '';
                if (!empty($emailCliente) && $emailCliente !== 'contacto@alimentostriba.com.ar') {
                    require_once BASE_PATH . '/app/services/MailService.php';
                    $mailService = new MailService();
                    $remitoCompleto = $this->model->findCompleto($id);
                    if ($remitoCompleto) {
                        $mailService->enviarRemito($remitoCompleto['cliente'], $remitoCompleto, $_SESSION['user_id']);
                    }
                }
            } catch (Exception $e) {
                error_log('Error enviando email de remito manual: ' . $e->getMessage());
            }

            $_SESSION['success'] = 'Remito manual creado correctamente.';
            header("Location: " . BASE_URL . "/remitossalida/show/$id");
            exit;

        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            error_log('Error al crear remito manual: ' . $e->getMessage() . ' - ' . __FILE__ . ':' . __LINE__);
            header("Location: " . BASE_URL . "/remitossalida/create-manual");
            exit;
        }
    }

    private function decodeManualItem(string $encoded): ?array {
        $decoded = base64_decode($encoded, true);
        if ($decoded === false) return null;
        $parts = explode('|', $decoded);
        if (count($parts) !== 3) return null;
        return [
            'descripcion' => $parts[0],
            'cantidad' => (float)$parts[1],
            'precio' => (float)$parts[2],
        ];
    }

    /**
     * Traer productos activos con stock.
     */
    private function getProductos(): array
    {
        require_once BASE_PATH . '/app/models/Producto.php';
        $productoModel = new Producto();
        $depositoId = !empty($_GET['deposito_id']) ? (int)$_GET['deposito_id'] : null;
        return $productoModel->allConStock($depositoId);
    }

    /**
     * AJAX: buscar productos con stock para el remito manual.
     */
    public function searchProducts(): void
    {
        header('Content-Type: application/json');

        $q = trim($_GET['q'] ?? '');
        $depositoId = !empty($_GET['deposito_id']) ? (int)$_GET['deposito_id'] : null;
        if (strlen($q) < 2) {
            echo json_encode([]);
            return;
        }

        require_once BASE_PATH . '/app/models/Producto.php';
        $productoModel = new Producto();
        $productos = $productoModel->searchConStock($q, $depositoId);

        echo json_encode($productos);
    }

    /**
     * AJAX: stock de un producto en un depósito específico.
     */
    public function stockDeposito(): void
    {
        header('Content-Type: application/json');

        $productoId = (int)($_GET['producto_id'] ?? 0);
        $mpId = (int)($_GET['materia_prima_id'] ?? 0);
        $depositoId = (int)($_GET['deposito_id'] ?? 0);

        if ($productoId <= 0 && $mpId <= 0) {
            echo json_encode(['stock' => 0, 'stock_total' => 0]);
            return;
        }

        if ($mpId > 0) {
            if ($depositoId <= 0) {
                $stock = $this->model->stockDisponibleMateriaPrima($mpId);
                echo json_encode(['stock' => $stock, 'stock_total' => $stock]);
                return;
            }

            $stock = $this->model->stockDisponibleMateriaPrimaPorDeposito($mpId, $depositoId);
            $stockTotal = $this->model->stockDisponibleMateriaPrima($mpId);
            echo json_encode(['stock' => $stock, 'stock_total' => $stockTotal]);
            return;
        }

        if ($depositoId <= 0) {
            $stock = $this->model->stockDisponibleProducto($productoId);
            echo json_encode(['stock' => $stock, 'stock_total' => $stock]);
            return;
        }

        $stock = $this->model->stockDisponibleProductoPorDeposito($productoId, $depositoId);
        $stockTotal = $this->model->stockDisponibleProducto($productoId);

        echo json_encode([
            'stock' => $stock,
            'stock_total' => $stockTotal
        ]);
    }
}
