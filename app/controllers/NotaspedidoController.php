<?php

require_once BASE_PATH.'/app/core/Controller.php';
require_once BASE_PATH.'/app/models/Materiaprima.php';
require_once BASE_PATH.'/app/models/Notapedido.php';
require_once BASE_PATH.'/app/helpers/DocumentoBimonetario.php';
require_once BASE_PATH.'/app/models/Presupuesto.php';
require_once BASE_PATH.'/app/models/Configuracion.php';
require_once BASE_PATH.'/app/models/Campopersonalizado.php';
require_once BASE_PATH.'/app/models/Deposito.php';
require_once BASE_PATH.'/app/models/Reservaproductonp.php';
require_once BASE_PATH.'/app/models/Adjunto.php';
require_once BASE_PATH.'/app/models/Receta.php';
require_once BASE_PATH.'/app/models/ListaPrecio.php';
require_once BASE_PATH.'/app/services/MailService.php';

class NotasPedidoController extends Controller
{
    private NotaPedido $np;

    public function __construct()
    {
        $this->np = new NotaPedido();
    }

    // 📄 Listado
    public function index()
    {
        $this->view('notas_pedido/index', [
            'notas' => $this->np->all()
        ]);
    }

    // ➕ Crear
    public function create()
    {
        $usarVentaMp = (new Configuracion())->activa('usar_venta_mp', false);

        $this->view('notas_pedido/form', array_merge([
            'clientes'     => $this->np->clientes(),
            'presupuestos' => [],
            'usarNomenclador' => (new Configuracion())->activa('usar_nomenclador', true),
            'usarAdjuntos' => (new Configuracion())->activa('usar_adjuntos', false),
            'usarRecetasLibres' => (new Configuracion())->activa('usar_recetas_libres', false),
            'usarVentaMp' => $usarVentaMp,
            'materiasPrimas' => $usarVentaMp ? (new MateriaPrima())->allParaVenta() : [],
            'cpCampos'     => (new Campopersonalizado())->porModulo('NOTA_PEDIDO'),
            'cpValores'    => [],
            'cotizacionActual' => DocumentoBimonetario::cotizacion(),
            'cotizacionesRecientes' => (new CotizacionService())->recientes(15),
        ], (new ListaPrecio())->contextoFormulario()));
    }

    /**
     * Lista de precios para una NP cargada sin presupuesto. Si viene con
     * presupuesto, la lista queda en null porque los precios ya vienen del PR.
     */
    private function listaPrecioManualDesdePost(): ?int
    {
        if (!empty($_POST['presupuesto_id'])) {
            return null;
        }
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

    // 💾 Guardar
    public function store()
    {
        if($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'])) {
                $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
                error_log('CSRF error validacion de token NotasPedidoController::store'.__FILE__.':'.__LINE__);
                header('Location: ' . BASE_URL . '/notaspedido/create');
                exit;
            }
            try {
                $fechaEntrega = trim((string)($_POST['fecha_entrega'] ?? ''));
                if ($fechaEntrega === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaEntrega)) {
                    $fechaEntrega = null;
                }

                $id = $this->np->create([
                    'cliente_id'   => $_POST['cliente_id'],
                    'presupuesto_id' => $_POST['presupuesto_id'] ?: null,
                    'usuario_id'   => $_SESSION['user_id'],
                    'items'        => $_POST['items'] ?? [],
                    'items_mp'     => $_POST['items_mp'] ?? [],
                    'observaciones' => $_POST['observaciones'] ?? '',
                    'fecha_entrega' => $fechaEntrega,
                    'lista_precio_id' => $this->listaPrecioManualDesdePost(),
                    'cotizacion'   => DocumentoBimonetario::cotizacionDesdePost($_POST),
                    'impuestos_venta_present' => isset($_POST['impuestos_venta_present']),
                    'impuestos_venta' => $_POST['impuestos_venta'] ?? [],
                ]);

                // Campos personalizados: primero heredar los del presupuesto elegido
                // (se ven en la NP aunque ahi no esten configurados) y luego guardar
                // los propios del form de la NP.
                try {
                    $cp = new Campopersonalizado();
                    $prIdOrigen = (int)($_POST['presupuesto_id'] ?? 0);
                    $cpHeredados = $prIdOrigen > 0
                        ? $cp->copiarTodos('PRESUPUESTO', $prIdOrigen, 'NOTA_PEDIDO', (int)$id)
                        : 0;
                    $cp->guardarDesdePost('NOTA_PEDIDO', (int)$id, $_POST['campos_cp'] ?? []);
                    if ($cpHeredados > 0) {
                        $_SESSION['success'] = "Nota de pedido creada con {$cpHeredados} campo(s) adicional(es) heredado(s) del presupuesto.";
                    }
                } catch (Exception $e) {
                    error_log('[Campos NP] ' . $e->getMessage());
                }

                // Adjuntos subidos en el form de creacion (config activa)
                if ((new Configuracion())->activa('usar_adjuntos', false)
                    && !empty($_FILES['archivos_adjuntos']['name'][0])) {
                    try {
                        $n = (new Adjunto())->guardarMultiples('NOTA_PEDIDO', (int)$id, $_FILES['archivos_adjuntos']);
                        if ($n > 0) {
                            $_SESSION['success'] = "Nota de pedido creada con {$n} adjunto(s).";
                        }
                    } catch (Exception $e) {
                        error_log('[Adjuntos NP] ' . $e->getMessage());
                        $_SESSION['error'] = 'La NP se creó pero falló un adjunto: ' . $e->getMessage();
                    }
                }
            } catch (Exception $e) {
                $_SESSION['error'] = $e->getMessage();
                header('Location: ' . BASE_URL . '/notaspedido/create');
                exit;
            }
            
            // Generar PDF inmediatamente
            try {
                $pdfPath = $this->np->generarYGuardarPdf($id);
                error_log("[PDF NotaPedido] Generado: {$pdfPath}");
            } catch (Exception $e) {
                error_log("[PDF NotaPedido] Error al generar PDF: " . $e->getMessage());
            }
            
            header('Location: '.BASE_URL.'/notaspedido/show/'.$id);
            exit;
        }
    }

    // ✏️ Editar NP en borrador
    public function edit($id)
    {
        validarId($id, BASE_URL . '/notaspedido');
        $np = $this->np->findWithDetalle((int)$id);

        if (!$np) {
            $_SESSION['error'] = 'Nota de Pedido no encontrada.';
            header('Location: ' . BASE_URL . '/notaspedido');
            exit;
        }
        if (($np['estado'] ?? '') !== 'BORRADOR') {
            $_SESSION['error'] = 'Solo se pueden editar Notas de Pedido en borrador.';
            header('Location: ' . BASE_URL . '/notaspedido/show/' . (int)$id);
            exit;
        }

        $usarVentaMp = (new Configuracion())->activa('usar_venta_mp', false);
        $datosListas = (new ListaPrecio())->contextoFormulario();
        $datosListas['listaPrecioSeleccionada'] = (int)($np['lista_precio_id'] ?? 0);

        $this->view('notas_pedido/form', array_merge([
            'title'          => 'Editar Nota de Pedido #' . (int)$id,
            'notaPedido'     => $np,
            'clientes'       => $this->np->clientes(),
            'presupuestos'   => [],
            'usarNomenclador'=> (new Configuracion())->activa('usar_nomenclador', true),
            'usarAdjuntos'   => (new Configuracion())->activa('usar_adjuntos', false),
            'usarRecetasLibres' => (new Configuracion())->activa('usar_recetas_libres', false),
            'usarVentaMp'    => $usarVentaMp,
            'materiasPrimas' => $usarVentaMp ? (new MateriaPrima())->allParaVenta() : [],
            'cpCampos'       => (new Campopersonalizado())->porModulo('NOTA_PEDIDO'),
            'cpValores'      => (new Campopersonalizado())->valoresMapa('NOTA_PEDIDO', (int)$id),
            'cotizacionActual' => [
                'valor' => $np['cotizacion'] ?? DocumentoBimonetario::cotizacion()['valor'],
                'fuente' => 'DOCUMENTO',
                'lado' => 'VENTA',
                'fecha' => date('Y-m-d'),
                'hora' => date('H:i'),
                'origen_dato' => 'DOCUMENTO',
                'id' => 0,
            ],
            'cotizacionesRecientes' => (new CotizacionService())->recientes(15),
        ], $datosListas));
    }

    // 💾 Actualizar NP en borrador
    public function update($id)
    {
        validarId($id, BASE_URL . '/notaspedido');
        $npActual = $this->np->findWithDetalle((int)$id);

        if (!$npActual) {
            $_SESSION['error'] = 'Nota de Pedido no encontrada.';
            header('Location: ' . BASE_URL . '/notaspedido');
            exit;
        }
        if (($npActual['estado'] ?? '') !== 'BORRADOR') {
            $_SESSION['error'] = 'Solo se pueden editar Notas de Pedido en borrador.';
            header('Location: ' . BASE_URL . '/notaspedido/show/' . (int)$id);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
                $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
                header('Location: ' . BASE_URL . '/notaspedido/edit/' . (int)$id);
                exit;
            }

            try {
                $fechaEntrega = trim((string)($_POST['fecha_entrega'] ?? ''));
                if ($fechaEntrega === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaEntrega)) {
                    $fechaEntrega = null;
                }

                $presupuestoPost = !empty($_POST['presupuesto_id']) ? (int)$_POST['presupuesto_id'] : null;
                $listaPrecioPost = $presupuestoPost
                    ? (!empty($npActual['lista_precio_id']) ? (int)$npActual['lista_precio_id'] : null)
                    : $this->listaPrecioManualDesdePost();

                $this->np->update((int)$id, [
                    'cliente_id'      => (int)$_POST['cliente_id'],
                    'presupuesto_id'  => $presupuestoPost,
                    'items'           => $_POST['items'] ?? [],
                    'items_mp'        => $_POST['items_mp'] ?? [],
                    'observaciones'   => $_POST['observaciones'] ?? '',
                    'fecha_entrega'   => $fechaEntrega,
                    'lista_precio_id' => $listaPrecioPost,
                    'cotizacion'      => DocumentoBimonetario::cotizacionDesdePost($_POST),
                    'impuestos_venta_present' => isset($_POST['impuestos_venta_present']),
                    'impuestos_venta' => $_POST['impuestos_venta'] ?? [],
                ]);

                try {
                    (new Campopersonalizado())->guardarDesdePost('NOTA_PEDIDO', (int)$id, $_POST['campos_cp'] ?? []);
                } catch (Exception $e) {
                    error_log('[Campos NP update] ' . $e->getMessage());
                }

                if ((new Configuracion())->activa('usar_adjuntos', false)
                    && !empty($_FILES['archivos_adjuntos']['name'][0])) {
                    try {
                        (new Adjunto())->guardarMultiples('NOTA_PEDIDO', (int)$id, $_FILES['archivos_adjuntos']);
                    } catch (Exception $e) {
                        error_log('[Adjuntos NP update] ' . $e->getMessage());
                    }
                }

                try {
                    $this->np->generarYGuardarPdf((int)$id);
                } catch (Exception $e) {
                    error_log('[NotaPedido update PDF] ' . $e->getMessage());
                }

                $_SESSION['success'] = 'Nota de Pedido #' . (int)$id . ' actualizada correctamente.';
                header('Location: ' . BASE_URL . '/notaspedido/show/' . (int)$id);
                exit;
            } catch (Exception $e) {
                $_SESSION['error'] = $e->getMessage();
                header('Location: ' . BASE_URL . '/notaspedido/edit/' . (int)$id);
                exit;
            }
        }

        header('Location: ' . BASE_URL . '/notaspedido/edit/' . (int)$id);
        exit;
    }

    // 👁 Ver
    public function show($id)
    {
        validarId($id, BASE_URL . '/notaspedido');
        $np = $this->np->findWithDetalle($id);
        if (!$np){
            $_SESSION['error'] = 'Nota de Pedido no encontrada';
            error_log('Error: Nota de Pedido no encontrada en NotasPedidoController::show'.__FILE__.':'.__LINE__);
            header('Location: ' . BASE_URL . '/notaspedido');
            die();
        }

        $usarRecetasLibres = (new Configuracion())->activa('usar_recetas_libres', false);
        $usarNpProduccion = (new Configuracion())->activa('np_generar_produccion', false);

        $ordenProduccionNp = null;
        try {
            $ordenProduccionNp = $this->np->ordenProduccionDeNota((int)$id);
        } catch (Exception $e) {
            error_log('[NotaPedido OP] ' . $e->getMessage());
        }

        $evaluacionProduccion = null;
        if ($usarRecetasLibres || $usarNpProduccion) {
            try {
                $evaluacionProduccion = $this->np->evaluarProduccionNota((int)$id);
            } catch (Exception $e) {
                error_log('[NotaPedido produccion] ' . $e->getMessage());
            }
        }

        $npProduccion = [
            'configActiva' => $usarNpProduccion
                || ($usarRecetasLibres && !empty($evaluacionProduccion['es_libre'])),
            'evaluacion'   => $evaluacionProduccion,
            'orden'        => $ordenProduccionNp,
        ];

        // Item libre unico con receta atada: al aprobar solo se ofrece el camino
        // de produccion, porque no existe producto ni stock para remitir.
        $soloRecetaLibre = $usarRecetasLibres
            && !empty($evaluacionProduccion['es_libre'])
            && !empty($evaluacionProduccion['elegible']);
        $puedeProduccionLibre = $soloRecetaLibre;

        $recetasLibres = [];
        if ($usarRecetasLibres) {
            $recetaModel = new Receta();
            foreach ($np['detalle'] as $lineaNp) {
                if (empty($lineaNp['producto_id']) && !empty($lineaNp['receta_id'])) {
                    $resumen = $recetaModel->resumenCostos((int)$lineaNp['receta_id']);
                    if ($resumen) {
                        $recetasLibres[(int)$lineaNp['id']] = $resumen;
                    }
                }
            }
        }

        $reservasNp = [];
        $reservasResumen = [];
        $detalleReserva = [];
        $depositosReserva = [];
        $depositoReservadoNp = null;
        try {
            $reservaModel = new Reservaproductonp();
            $reservasNp = $reservaModel->porNota((int)$id);
            $reservasResumen = $reservaModel->resumenPorProducto((int)$id);
            $detalleReserva = $this->np->detallePendientes((int)$id);
            $depositosReserva = (new Deposito())->allSeleccionables(false);
            $depositoReservadoNp = (new Deposito())->getReservadoNp();
        } catch (Exception $e) {
            error_log('[NotaPedido reservas] ' . $e->getMessage());
        }

        $listaPrecioNombre = null;
        if (!empty($np['lista_precio_id'])) {
            $listaPrecio = (new ListaPrecio())->find((int)$np['lista_precio_id']);
            $listaPrecioNombre = $listaPrecio['nombre'] ?? null;
        }

        $this->view('notas_pedido/show', compact(
            'np',
            'npProduccion',
            'reservasNp',
            'reservasResumen',
            'detalleReserva',
            'depositosReserva',
            'depositoReservadoNp',
            'usarRecetasLibres',
            'soloRecetaLibre',
            'puedeProduccionLibre',
            'recetasLibres',
            'listaPrecioNombre'
        ));
    }

    /**
     * Genera la Orden de Produccion desde la receta del unico producto de la NP.
     * Para NPs con producto requiere np_generar_produccion. Para un item libre
     * con receta alcanza con usar_recetas_libres.
     */
    public function generarProduccion($id)
    {
        validarId($id, BASE_URL . '/notaspedido');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
            exit;
        }
        $config = new Configuracion();
        $permiteLibre = false;
        if ($config->activa('usar_recetas_libres', false)) {
            $evaluacionLibre = $this->np->evaluarProduccionNota((int)$id);
            $permiteLibre = !empty($evaluacionLibre['es_libre']) && !empty($evaluacionLibre['elegible']);
        }
        if (!$config->activa('np_generar_produccion', false) && !$permiteLibre) {
            $_SESSION['error'] = 'La generación de producción desde notas de pedido no está habilitada.';
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
            exit;
        }

        try {
            $ordenId = $this->np->crearOrdenProduccionDesdeNota((int)$id, (int)$_SESSION['user_id']);
            $autoAprobar = (new Configuracion())->activa('op_automatica_aprobada', true);
            $_SESSION['success'] = 'Orden de Producción #' . $ordenId
                . ' generada desde la Nota de Pedido #' . $id . '.'
                . ($autoAprobar ? '' : ' Quedó en BORRADOR: aprobala para reservar las materias primas.');
            header('Location: ' . BASE_URL . '/ordenproduccion/show/' . $ordenId);
            exit;
        } catch (Exception $e) {
            error_log('[NotaPedido produccion] ' . $e->getMessage());
            $_SESSION['error'] = $e->getMessage();
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
            exit;
        }
    }

    /**
     * Reserva manual de productos de una NP (tenga o no OP): mueve stock al
     * deposito "Deposito Productos Reservados (NP)" y lo deja vinculado a la NP.
     */
    public function reservarProductos($id)
    {
        validarId($id, BASE_URL . '/notaspedido');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
            exit;
        }

        try {
            $items = $_POST['items'] ?? [];
            $n = $this->np->reservarProductos(
                (int)$id,
                is_array($items) ? $items : [],
                (int)($_POST['deposito_origen_id'] ?? 0),
                (int)($_SESSION['user_id'] ?? 0)
            );
            $_SESSION['success'] = $n . ' producto(s) reservado(s) para la Nota de Pedido #' . $id . '.';
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            error_log('[NotaPedido reservarProductos] ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
        exit;
    }

    /**
     * Libera las reservas vigentes de una NP y devuelve el stock al origen.
     */
    public function liberarReservas($id)
    {
        validarId($id, BASE_URL . '/notaspedido');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
            exit;
        }

        try {
            $total = $this->np->liberarReservas((int)$id, (int)($_SESSION['user_id'] ?? 0));
            if ($total > 0) {
                $_SESSION['success'] = 'Reservas liberadas: ' . number_format($total, 3, ',', '.')
                    . ' unidad(es) devueltas al stock.';
            } else {
                $_SESSION['warning'] = 'La Nota de Pedido no tiene reservas vigentes para liberar.';
            }
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            error_log('[NotaPedido liberarReservas] ' . $e->getMessage());
        }

        header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
        exit;
    }

    // ✅ Aprobar
    public function approve($id)
    {
        validarId($id, BASE_URL . '/notaspedido');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error'] = 'Acción inválida. Para aprobar use el botón de la Nota de Pedido.';
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
            exit;
        }

        $npActual = $this->np->findWithDetalle((int)$id);
        if (!$npActual) {
            $_SESSION['error'] = 'Nota de Pedido no encontrada.';
            header('Location: ' . BASE_URL . '/notaspedido');
            exit;
        }
        if ($npActual['estado'] !== 'BORRADOR') {
            $_SESSION['error'] = 'La Nota de Pedido ya no está en borrador.';
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
            exit;
        }

        $flujo = (string)($_POST['flujo'] ?? 'normal');
        $produccionPendiente = $flujo === 'produccion';

        // Un item libre con receta no tiene producto ni stock para remitir:
        // solo puede continuar por produccion.
        $config = new Configuracion();
        if ($config->activa('usar_recetas_libres', false)) {
            $evaluacion = $this->np->evaluarProduccionNota((int)$id);
            if (!empty($evaluacion['es_libre']) && !empty($evaluacion['elegible'])) {
                $produccionPendiente = true;
            }
        }

        $this->np->aprobar((int)$id, $produccionPendiente);

        if ($produccionPendiente) {
            $_SESSION['success'] = 'Nota de Pedido aprobada y enviada a "NP pendientes de producir".';
        } else {
            $_SESSION['success'] = 'Nota de Pedido aprobada. Ya puede remitirse.';
        }

        header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
        exit;
    }

    /**
     * Convierte una linea libre de la NP en un producto real de la base.
     */
    public function agregarProducto($id, $detalleId)
    {
        validarId($id, BASE_URL . '/notaspedido');
        validarId($detalleId, BASE_URL . '/notaspedido/show/' . $id);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
            exit;
        }

        try {
            $productoId = $this->np->agregarProductoADetalle((int)$id, (int)$detalleId);
            try {
                $this->np->generarYGuardarPdf((int)$id);
            } catch (Exception $e) {
                error_log('[NotaPedido] Error regenerando PDF tras agregar producto: ' . $e->getMessage());
            }
            $_SESSION['success'] = 'Producto #' . $productoId . ' agregado a la base. Ya puede editarlo.';
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }

        header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
        exit;
    }

    // anularviejo() se elimino en Fase 1.3: era un endpoint legacy sin CSRF.
    public function anular($id)
    {
        validarId($id, BASE_URL . '/notaspedido');

        $np = $this->np->findWithDetalle((int)$id);
        if (!$np) {
            $_SESSION['error'] = 'Nota de Pedido no encontrada.';
            header('Location: ' . BASE_URL . '/notaspedido');
            exit;
        }
        if ($np['estado'] === 'ANULADA') {
            $_SESSION['error'] = 'La Nota de Pedido ya está anulada.';
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
            exit;
        }
        if (($np['remitido'] ?? '') === 'RemitidoCompleto') {
            $_SESSION['error'] = 'La Nota de Pedido está remitida por completo. No se puede anular. '
                . 'Para revertir la entrega, generá una devolución desde el módulo Devoluciones.';
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
                $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
                header('Location: ' . BASE_URL . '/notaspedido/anular/' . $id);
                exit;
            }

            try {
                $this->np->anular(
                    (int)$id,
                    (string)($_POST['motivo'] ?? '')
                );

                $_SESSION['success'] = 'Nota de Pedido anulada.';
                header('Location: ' . BASE_URL . '/notaspedido');
                exit;

            } catch (Exception $e) {
                $_SESSION['error'] = $e->getMessage();
                header('Location: ' . BASE_URL . '/notaspedido/anular/' . $id);
                exit;
            }
        }

        $this->view('notas_pedido/anular', ['id' => $id, 'np' => $np]);
    }

    // 💾 Guardar campos personalizados desde la vista de la NP (incluye las NPs
    // generadas automaticamente al aprobar un presupuesto).
    public function guardarCampos($id)
    {
        validarId($id, BASE_URL . '/notaspedido');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
                $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
                header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
                exit;
            }

            try {
                $n = (new Campopersonalizado())->guardarDesdePost('NOTA_PEDIDO', (int)$id, $_POST['campos_cp'] ?? []);
                $_SESSION['success'] = $n > 0
                    ? 'Información adicional guardada.'
                    : 'No hay campos configurados en Empresa > Configuraciones para este módulo.';
            } catch (Exception $e) {
                $_SESSION['error'] = 'No se pudo guardar la información adicional: ' . $e->getMessage();
                error_log('[Campos NP guardarCampos] ' . $e->getMessage());
            }

            // Regenerar el PDF para que refleje los valores guardados
            try {
                $this->np->generarYGuardarPdf((int)$id);
            } catch (Exception $e) {
                error_log('[Campos NP PDF] ' . $e->getMessage());
            }
        }

        header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
        exit;
    }

    // ❌ Quitar una fila de valor (ej: heredada del presupuesto) de la NP
    public function quitarValor($id, $valorId)
    {
        validarId($id, BASE_URL . '/notaspedido');
        validarId($valorId, BASE_URL . '/notaspedido/show/' . $id);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
                $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
                header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
                exit;
            }

            try {
                $quitado = (new Campopersonalizado())->quitarValor((int)$valorId, 'NOTA_PEDIDO', (int)$id);
                $_SESSION['success'] = $quitado ? 'Valor quitado de la nota de pedido.' : 'El valor ya no existe.';
            } catch (Exception $e) {
                $_SESSION['error'] = 'No se pudo quitar el valor: ' . $e->getMessage();
                error_log('[Campos NP quitarValor] ' . $e->getMessage());
            }

            try {
                $this->np->generarYGuardarPdf((int)$id);
            } catch (Exception $e) {
                error_log('[Campos NP PDF] ' . $e->getMessage());
            }
        }

        header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
        exit;
    }

    public function pdf($id)
    {
        validarId($id, BASE_URL . '/notaspedido');
        $np = $this->np->findWithDetalle($id);

        if (!$np || empty($np['pdf_path']) || !file_exists($np['pdf_path'])) {
            $_SESSION['error'] = 'PDF no disponible. Regenerelo desde la vista de la nota de pedido.';
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
            exit;
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($np['pdf_path']) . '"');
        readfile($np['pdf_path']);
        exit;
    }

    public function regenerarPdf($id)
    {
        validarId($id, BASE_URL . '/notaspedido');
        try {
            $this->np->generarYGuardarPdf((int)$id);
            $_SESSION['success'] = 'PDF regenerado correctamente.';
        } catch (Exception $e) {
            $_SESSION['error'] = 'Error al regenerar PDF: ' . $e->getMessage();
        }
        header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
        exit;
    }

    public function reenviar($id)
    {
        validarId($id, BASE_URL . '/notaspedido');
        $np = $this->np->findWithDetalle($id);

        if (!$np || empty($np['pdf_path']) || !file_exists($np['pdf_path'])) {
            $_SESSION['error'] = 'Nota de Pedido inválida o sin PDF. Regenerelo primero.';
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
            exit;
        }

        try {
            $mail = new MailService();
            $mail->enviarNotaPedido($np, (int)$np['cliente_id'], $_SESSION['user_id']);
            $_SESSION['success'] = 'Nota de Pedido enviada por email correctamente.';
        } catch (Exception $e) {
            $_SESSION['error'] = 'Error al enviar email: ' . $e->getMessage();
        }

        header('Location: ' . BASE_URL . '/notaspedido/show/' . $id);
        exit;
    }
}
