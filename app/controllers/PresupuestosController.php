<?php

require_once BASE_PATH.'/app/core/Controller.php';
require_once BASE_PATH.'/app/models/Presupuesto.php';
require_once BASE_PATH.'/app/helpers/DocumentoBimonetario.php';
require_once BASE_PATH.'/app/models/Cliente.php';
require_once BASE_PATH.'/app/models/Producto.php';
require_once BASE_PATH.'/app/models/Materiaprima.php';
require_once BASE_PATH.'/app/models/Configuracion.php';
require_once BASE_PATH.'/app/models/Campopersonalizado.php';
require_once BASE_PATH.'/app/models/Adjunto.php';
require_once BASE_PATH.'/app/models/Notapedido.php';
require_once BASE_PATH.'/app/models/Receta.php';
require_once BASE_PATH.'/app/models/ListaPrecio.php';
require_once BASE_PATH.'/app/services/MailService.php';

class PresupuestosController extends Controller
{
    private Presupuesto $pr;

    public function __construct()
    {
        $this->pr = new Presupuesto();
    }

    public function index()
    {
        $this->view('presupuestos/index', [
            'presupuestos' => $this->pr->all()
        ]);
    }

    /**
     * Fecha de entrega comprometida (opcional) desde el form: solo acepta un
     * YYYY-MM-DD valido, cualquier otra cosa entra como NULL. La usa store/update.
     */
    private function fechaEntregaDesdePost(): ?string
    {
        $fecha = trim((string)($_POST['fecha_entrega'] ?? ''));
        if ($fecha === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            return null;
        }
        return $fecha;
    }

    /**
     * Vencimiento del presupuesto: fecha opcional. Se puede cargar al crear o
     * editar mientras el presupuesto siga en BORRADOR.
     */
    private function vencimientoDesdePost(): ?string
    {
        $fecha = trim((string)($_POST['vencimiento'] ?? ''));
        if ($fecha === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            return null;
        }
        return $fecha;
    }

    /**
     * Lista de precios elegida en el form. Solo se guarda si la configuracion
     * usar_listas_precios esta activa; si el id no es valido cae a la base.
     */
    private function listaPrecioDesdePost(): ?int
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
     * Datos para el selector de listas del form de presupuesto.
     */
    private function datosListasPrecios(): array
    {
        $usar = (new Configuracion())->activa('usar_listas_precios', false);
        $model = new ListaPrecio();
        $base = $model->asegurarBase();
        $listas = $usar ? $model->all() : [];

        $preciosPorLista = [];
        if ($usar) {
            foreach ($listas as $lista) {
                $preciosPorLista[(string)$lista['id']] = $model->preciosMapa((int)$lista['id']);
            }
        }

        return [
            'usarListasPrecios' => $usar,
            'listasPrecios' => $listas,
            'preciosPorLista' => $preciosPorLista,
            'listaPrecioBaseId' => (int)($base['id'] ?? 0),
            'listaPrecioSeleccionada' => (int)($base['id'] ?? 0),
        ];
    }

    /**
     * Datos de materias primas para venderlas (config usar_venta_mp).
     */
    private function datosMateriasPrimasVenta(): array
    {
        $usar = (new Configuracion())->activa('usar_venta_mp', false);
        return [
            'usarVentaMp'    => $usar,
            'materiasPrimas' => $usar ? (new MateriaPrima())->allParaVenta() : [],
        ];
    }

    public function create()
    {
        $this->view('presupuestos/form', array_merge([
            'clientes'  => (new Cliente())->allactive(),
            'productos' => (new Producto())->all(),
            'usarNomenclador' => (new Configuracion())->activa('usar_nomenclador', true),
            'usarAdjuntos' => (new Configuracion())->activa('usar_adjuntos', false),
            'usarRecetasLibres' => (new Configuracion())->activa('usar_recetas_libres', false),
            'cpCampos'  => (new Campopersonalizado())->porModulo('PRESUPUESTO'),
            'cpValores' => [],
            'cotizacionActual' => DocumentoBimonetario::cotizacion(),
            'cotizacionesRecientes' => (new CotizacionService())->recientes(15),
        ], $this->datosListasPrecios(), $this->datosMateriasPrimasVenta()));
    }

    public function store()
    {
        if($_SERVER['REQUEST_METHOD'] === 'POST')
        {
            if (!Csrf::validate($_POST['csrf_token'])) {
                $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
                error_log('CSRF error validacion de token PresupuestosController::store'.__FILE__.':'.__LINE__);
                header('Location: ' . BASE_URL . '/presupuestos/create');
                exit;
            }

            $items = $_POST['items'] ?? [];
            $itemsMp = $_POST['items_mp'] ?? [];
            if (empty($items) && empty($itemsMp)) {
                $_SESSION['error'] = 'Debe agregar al menos un producto o materia prima al presupuesto.';
                header('Location: ' . BASE_URL . '/presupuestos/create');
                exit;
            }

            try {
                $id = $this->pr->create([
                    'cliente_id'   => (int) $_POST['cliente_id'],
                    'usuario_id'   => $_SESSION['user_id'],
                    'items'        => $items,
                    'items_mp'     => $_POST['items_mp'] ?? [],
                    'observaciones'=> $_POST['observaciones'] ?? '',
                    'fecha_entrega'=> $this->fechaEntregaDesdePost(),
                    'vencimiento'  => $this->vencimientoDesdePost(),
                    'lista_precio_id' => $this->listaPrecioDesdePost(),
                    'cotizacion'   => DocumentoBimonetario::cotizacionDesdePost($_POST),
                    'impuestos_venta_present' => isset($_POST['impuestos_venta_present']),
                    'impuestos_venta' => $_POST['impuestos_venta'] ?? [],
                ]);

                // Campos personalizados del formulario (config Empresa -> Configuraciones)
                try {
                    (new Campopersonalizado())->guardarDesdePost('PRESUPUESTO', (int)$id, $_POST['campos_cp'] ?? []);
                } catch (Exception $e) {
                    error_log('[Campos PR] ' . $e->getMessage());
                }

                // Adjuntos subidos en el form de creacion (config activa)
                if ((new Configuracion())->activa('usar_adjuntos', false)
                    && !empty($_FILES['archivos_adjuntos']['name'][0])) {
                    try {
                        $n = (new Adjunto())->guardarMultiples('PRESUPUESTO', (int)$id, $_FILES['archivos_adjuntos']);
                        if ($n > 0) {
                            $_SESSION['success'] = "Presupuesto creado con {$n} adjunto(s).";
                        }
                    } catch (Exception $e) {
                        error_log('[Adjuntos PR] ' . $e->getMessage());
                        $_SESSION['error'] = 'El presupuesto se creó pero falló un adjunto: ' . $e->getMessage();
                    }
                }
            } catch (Exception $e) {
                $_SESSION['error'] = $e->getMessage();
                header('Location: ' . BASE_URL . '/presupuestos/create');
                exit;
            }
            
            // Generar PDF inmediatamente
            try {
                $pdfPath = $this->pr->generarYGuardarPdf($id);
                error_log("[PDF Presupuesto] Generado: {$pdfPath}");
            } catch (Exception $e) {
                error_log("[PDF Presupuesto] Error al generar PDF: " . $e->getMessage());
            }
        }

        header('Location: '.BASE_URL.'/presupuestos/show/'.$id);
        exit;
    }

    public function edit($id)
    {
        validarId($id, BASE_URL . '/presupuestos');
        $pr = $this->pr->find($id);

        if (!$pr || $pr['estado'] !== 'BORRADOR') {
            die('Presupuesto no editable');
        }

        $datosListas = $this->datosListasPrecios();
        $listaSeleccionada = (int)($pr['lista_precio_id'] ?? 0);
        if ($datosListas['usarListasPrecios'] && $listaSeleccionada > 0) {
            $idsActivos = array_map('intval', array_column($datosListas['listasPrecios'], 'id'));
            if (!in_array($listaSeleccionada, $idsActivos, true)) {
                $listaSeleccionada = $datosListas['listaPrecioBaseId'];
            }
        } else {
            $listaSeleccionada = $datosListas['listaPrecioBaseId'];
        }
        $datosListas['listaPrecioSeleccionada'] = $listaSeleccionada;

        $this->view('presupuestos/form', array_merge([
            'presupuesto' => $pr,
            'clientes'    => (new Cliente())->all(),
            'productos'   => (new Producto())->all(),
            'usarNomenclador' => (new Configuracion())->activa('usar_nomenclador', true),
            'usarAdjuntos' => (new Configuracion())->activa('usar_adjuntos', false),
            'usarRecetasLibres' => (new Configuracion())->activa('usar_recetas_libres', false),
            'cpCampos'    => (new Campopersonalizado())->porModulo('PRESUPUESTO'),
            'cpValores'   => (new Campopersonalizado())->valoresMapa('PRESUPUESTO', (int)$id),
            'cotizacionActual' => [
                'valor' => $pr['cotizacion'] ?? DocumentoBimonetario::cotizacion()['valor'],
                'fuente' => 'DOCUMENTO',
                'lado' => 'VENTA',
                'fecha' => date('Y-m-d'),
                'hora' => date('H:i'),
                'origen_dato' => 'DOCUMENTO',
                'id' => 0,
            ],
            'cotizacionesRecientes' => (new CotizacionService())->recientes(15),
        ], $datosListas, $this->datosMateriasPrimasVenta()));
    }

    public function update($id)
    {
        validarId($id, BASE_URL . '/presupuestos');

        $prActual = $this->pr->find((int)$id);
        if (!$prActual || ($prActual['estado'] ?? '') !== 'BORRADOR') {
            $_SESSION['error'] = 'Solo se pueden editar presupuestos en borrador.';
            header('Location: ' . BASE_URL . '/presupuestos');
            exit;
        }

        if($_SERVER['REQUEST_METHOD'] === 'POST')
        {
            if (!Csrf::validate($_POST['csrf_token'])) {
                $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
                error_log('CSRF error validacion de token PresupuestosController::update'.__FILE__.':'.__LINE__);
                header('Location: ' . BASE_URL . '/presupuestos/update/' . $id);
                exit;
            }

            $items = $_POST['items'] ?? [];
            $itemsMp = $_POST['items_mp'] ?? [];
            if (empty($items) && empty($itemsMp)) {
                $_SESSION['error'] = 'Debe agregar al menos un producto o materia prima al presupuesto.';
                header('Location: ' . BASE_URL . '/presupuestos/update/' . $id);
                exit;
            }

            try {
                $this->pr->update($id, [
                    'cliente_id'   => $_POST['cliente_id'],
                    'items'        => $items,
                    'items_mp'     => $_POST['items_mp'] ?? [],
                    'observaciones'=> $_POST['observaciones'] ?? '',
                    'fecha_entrega'=> $this->fechaEntregaDesdePost(),
                    'vencimiento'  => $this->vencimientoDesdePost(),
                    'lista_precio_id' => $this->listaPrecioDesdePost(),
                    'cotizacion'   => DocumentoBimonetario::cotizacionDesdePost($_POST),
                    'impuestos_venta_present' => isset($_POST['impuestos_venta_present']),
                    'impuestos_venta' => $_POST['impuestos_venta'] ?? [],
                ]);

                // Campos personalizados del formulario (config Empresa -> Configuraciones)
                try {
                    (new Campopersonalizado())->guardarDesdePost('PRESUPUESTO', (int)$id, $_POST['campos_cp'] ?? []);
                } catch (Exception $e) {
                    error_log('[Campos PR] ' . $e->getMessage());
                }

                // Adjuntos nuevos subidos en el form de edicion (config activa)
                if ((new Configuracion())->activa('usar_adjuntos', false)
                    && !empty($_FILES['archivos_adjuntos']['name'][0])) {
                    try {
                        (new Adjunto())->guardarMultiples('PRESUPUESTO', (int)$id, $_FILES['archivos_adjuntos']);
                    } catch (Exception $e) {
                        error_log('[Adjuntos PR] ' . $e->getMessage());
                        $_SESSION['error'] = 'El presupuesto se guardó pero falló un adjunto: ' . $e->getMessage();
                    }
                }
            } catch (Exception $e) {
                $_SESSION['error'] = $e->getMessage();
                header('Location: ' . BASE_URL . '/presupuestos/update/' . $id);
                exit;
            }
        }

        header('Location: '.BASE_URL.'/presupuestos/show/'.$id);
        exit;
    }

    public function show($id)
    {
        validarId($id, BASE_URL . '/presupuestos');
        $pr = $this->pr->find($id);
        if (!$pr) die('Presupuesto no encontrado');

        $usarRecetasLibres = (new Configuracion())->activa('usar_recetas_libres', false);
        $recetasLibres = [];
        if ($usarRecetasLibres) {
            $recetaModel = new Receta();
            foreach ($pr['detalle'] as $linea) {
                if (!empty($linea['receta_id'])) {
                    $resumen = $recetaModel->resumenCostos((int)$linea['receta_id']);
                    if ($resumen) {
                        $recetasLibres[(int)$linea['id']] = $resumen;
                    }
                }
            }
        }

        $listaPrecioNombre = null;
        if (!empty($pr['lista_precio_id'])) {
            $listaPrecio = (new ListaPrecio())->find((int)$pr['lista_precio_id']);
            $listaPrecioNombre = $listaPrecio['nombre'] ?? null;
        }

        $this->view('presupuestos/show', [
            'presupuesto' => $pr,
            'usarRecetasLibres' => $usarRecetasLibres,
            'recetasLibres' => $recetasLibres,
            'listaPrecioNombre' => $listaPrecioNombre,
        ]);
    }

    public function aprobar($id)
    {
        validarId($id, BASE_URL . '/presupuestos');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error'] = 'Acción inválida. Para aprobar use el botón del presupuesto.';
            header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
            header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
            exit;
        }

        $presupuestoActual = $this->pr->find((int)$id);
        if (!$presupuestoActual) {
            $_SESSION['error'] = 'Presupuesto no encontrado.';
            header('Location: ' . BASE_URL . '/presupuestos');
            exit;
        }
        if ($presupuestoActual['estado'] !== 'BORRADOR') {
            $_SESSION['error'] = 'Solo se pueden aprobar presupuestos en borrador.';
            header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
            exit;
        }

        $this->pr->aprobar($id);

        // La NP se genera SIEMPRE automatica al aprobar el presupuesto
        // (hereda items, observaciones, adjuntos y campos personalizados).
        $config = new Configuracion();
        $adjuntos = new Adjunto();

        try {
            $npId = (int)$this->pr->getNotaPedidoByPresupuesto((int)$id);
            if (!$npId) {
                $presupuesto = $presupuestoActual;
                $items = [];
                $itemsMp = [];
                $idx = 0;
                foreach ($presupuesto['detalle'] as $d) {
                    if ($d['cantidad'] <= 0) continue;
                    if (!empty($d['producto_id'])) {
                        $items[$idx++] = [
                            'producto_id' => (int)$d['producto_id'],
                            'cantidad'    => $d['cantidad'],
                            'precio'      => $d['precio'],
                            'moneda_codigo' => $d['moneda_codigo'] ?? 'ARS',
                            'cotizacion'  => $d['cotizacion'] ?? null,
                            'alicuota_iva'=> $d['alicuota_iva'] ?? 0,
                            'tratamiento_iva' => $d['tratamiento_iva'] ?? null,
                        ];
                    } elseif (!empty($d['materia_prima_id'])) {
                        $itemsMp[] = [
                            'materia_prima_id' => (int)$d['materia_prima_id'],
                            'cantidad'         => $d['cantidad'],
                            'precio'           => $d['precio'],
                            'moneda_codigo'    => $d['moneda_codigo'] ?? 'ARS',
                            'cotizacion'       => $d['cotizacion'] ?? null,
                            'alicuota_iva'     => $d['alicuota_iva'] ?? 0,
                            'tratamiento_iva'  => $d['tratamiento_iva'] ?? null,
                        ];
                    } elseif (!empty($d['descripcion'])) {
                        $items[$idx++] = [
                            'descripcion' => $d['descripcion'],
                            'receta_id'   => !empty($d['receta_id']) ? (int)$d['receta_id'] : null,
                            'cantidad'    => $d['cantidad'],
                            'precio'      => $d['precio'],
                            'moneda_codigo' => $d['moneda_codigo'] ?? 'ARS',
                            'cotizacion'  => $d['cotizacion'] ?? null,
                            'alicuota_iva'=> $d['alicuota_iva'] ?? 0,
                            'tratamiento_iva' => $d['tratamiento_iva'] ?? null,
                        ];
                    }
                }

                $np = new NotaPedido();
                $npId = $np->create([
                    'cliente_id'     => (int)$presupuesto['cliente_id'],
                    'presupuesto_id' => (int)$id,
                    'usuario_id'     => $_SESSION['user_id'],
                    'items'          => $items,
                    'items_mp'       => $itemsMp,
                    'observaciones'  => $presupuesto['observaciones'] ?? '',
                    'fecha_entrega'  => $presupuesto['fecha_entrega'] ?? null,
                    'lista_precio_id' => $presupuesto['lista_precio_id'] ?? null,
                    'cotizacion'     => $presupuesto['cotizacion'] ?? null,
                ]);

                // El presupuesto queda asignado a esta NP: no vuelve a aparecer en
                // el combo de presupuestos del form manual de NP (evita NP duplicadas).
                $this->pr->marcarAsignado((int)$id);

                // Adjuntos viajan si la config esta activa (no bloquean la generacion)
                $copiados = 0;
                if ($config->activa('usar_adjuntos', false)) {
                    $copiados = $adjuntos->copiarTodos('PRESUPUESTO', (int)$id, 'NOTA_PEDIDO', $npId);
                }

                // Campos personalizados del presupuesto viajan a la NP: si la NP tiene
                // un campo propio con el mismo nombre se llena con ese valor, y si no,
                // queda como fila heredada (se ve aunque la NP no tenga el campo configurado).
                $cpHeredados = (new Campopersonalizado())->copiarTodos('PRESUPUESTO', (int)$id, 'NOTA_PEDIDO', $npId);

                // Config Empresa -> Configuraciones: la NP automatica puede nacer aprobada
                $aprobadaAuto = false;
                if ($config->activa('np_automatica_aprobada', false)) {
                    // Si la NP tiene un item libre con receta, nace aprobada y
                    // pendiente de producir: no tiene stock para remitir.
                    $tieneRecetaLibre = false;
                    foreach ($items as $itemNp) {
                        if (empty($itemNp['producto_id']) && !empty($itemNp['receta_id'])) {
                            $tieneRecetaLibre = true;
                            break;
                        }
                    }
                    $np->aprobar($npId, $tieneRecetaLibre
                        && $config->activa('usar_recetas_libres', false));
                    $aprobadaAuto = true;
                }

                try {
                    $np->generarYGuardarPdf($npId);
                } catch (Exception $e) {
                    error_log('[NP Automatica] Error generando PDF: ' . $e->getMessage());
                }

                $_SESSION['success'] = 'Presupuesto aprobado. Se generó automáticamente la NP #' . $npId
                    . ($aprobadaAuto ? ' ya aprobada' : ' en borrador')
                    . ' con ' . $copiados . ' adjunto(s) y ' . $cpHeredados . ' campo(s) adicional(es) heredado(s).';
                header('Location: ' . BASE_URL . '/notaspedido/show/' . $npId);
                exit;
            }

            // El presupuesto ya tenia su NP generada: avisar y llevar a esa NP
            $_SESSION['success'] = 'El presupuesto ya tenía la NP #' . $npId . ' generada.';
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $npId);
            exit;
        } catch (Exception $e) {
            error_log('[NP Automatica] Error al generar NP desde presupuesto ' . $id . ': ' . $e->getMessage());
            $_SESSION['error'] = 'El presupuesto quedó aprobado pero no se pudo generar la NP automática: '
                . $e->getMessage();
        }

        header('Location: '.BASE_URL.'/presupuestos/show/'.$id);
        exit;
    }

    /**
     * Anula el presupuesto. Queda el registro y no se puede revertir.
     */
    public function anular($id)
    {
        validarId($id, BASE_URL . '/presupuestos');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error'] = 'Acción inválida. Para anular use el botón del presupuesto.';
            header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
            header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
            exit;
        }

        $pr = $this->pr->find((int)$id);
        if (!$pr) {
            $_SESSION['error'] = 'Presupuesto no encontrado.';
            header('Location: ' . BASE_URL . '/presupuestos');
            exit;
        }
        if ($pr['estado'] === 'ANULADO') {
            $_SESSION['error'] = 'El presupuesto ya está anulado.';
            header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
            exit;
        }

        $npId = $this->pr->getNotaPedidoActivaByPresupuesto((int)$id);
        if ($npId > 0) {
            $_SESSION['error'] = 'El presupuesto tiene la Nota de Pedido #' . $npId
                . ' asociada. Primero anule la NP; eso libera el presupuesto y después podrá anularlo. '
                . 'Si la NP está remitida por completo no se puede anular: genere una devolución.';
            header('Location: ' . BASE_URL . '/notaspedido/show/' . $npId);
            exit;
        }

        try {
            if ($this->pr->anular((int)$id)) {
                $_SESSION['success'] = 'Presupuesto #' . (int)$id
                    . ' anulado. Queda el registro y esta acción no se puede revertir.';
            } else {
                $_SESSION['error'] = 'No se pudo anular el presupuesto.';
            }
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }

        header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
        exit;
    }

    /**
     * Actualiza solo el vencimiento de un presupuesto en BORRADOR.
     */
    public function actualizarVencimiento($id)
    {
        validarId($id, BASE_URL . '/presupuestos');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error'] = 'Acción inválida.';
            header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
            header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
            exit;
        }

        $pr = $this->pr->find((int)$id);
        if (!$pr) {
            $_SESSION['error'] = 'Presupuesto no encontrado.';
            header('Location: ' . BASE_URL . '/presupuestos');
            exit;
        }
        if ($pr['estado'] !== 'BORRADOR') {
            $_SESSION['error'] = 'El vencimiento solo se puede modificar antes de aprobar el presupuesto.';
            header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
            exit;
        }

        $vencimiento = $this->vencimientoDesdePost();
        if ($this->pr->actualizarVencimiento((int)$id, $vencimiento)) {
            $_SESSION['success'] = 'Vencimiento actualizado.';
        } else {
            $_SESSION['error'] = 'No se pudo actualizar el vencimiento.';
        }

        header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
        exit;
    }

    /**
     * Convierte una linea libre del presupuesto en un producto real de la base.
     */
    public function agregarProducto($id, $detalleId)
    {
        validarId($id, BASE_URL . '/presupuestos');
        validarId($detalleId, BASE_URL . '/presupuestos/show/' . $id);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
            header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
            exit;
        }

        try {
            $pr = $this->pr->find((int)$id);
            if (!$pr) {
                throw new Exception('Presupuesto no encontrado.');
            }
            if ($pr['estado'] === 'ANULADO') {
                throw new Exception('El presupuesto está anulado y no se puede modificar.');
            }

            $productoId = $this->pr->agregarProductoADetalle((int)$id, (int)$detalleId);
            try {
                $this->pr->generarYGuardarPdf((int)$id);
            } catch (Exception $e) {
                error_log('[Presupuesto] Error regenerando PDF tras agregar producto: ' . $e->getMessage());
            }
            $_SESSION['success'] = 'Producto #' . $productoId . ' agregado a la base. Ya puede editarlo.';
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }

        header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
        exit;
    }

    public function porCliente($clienteId)
    {
        validarId($clienteId, BASE_URL . '/presupuestos');
        $model = new Presupuesto();
        echo json_encode($model->getByCliente($clienteId));
    }

    public function showAjax($id)
    {
        validarId($id, BASE_URL . '/presupuestos');
        header('Content-Type: application/json');

        $presupuesto = $this->pr->findWithDetalle((int)$id);

        if (!$presupuesto) {
            http_response_code(404);
            echo json_encode(['error' => 'Presupuesto no encontrado']);
            return;
        }

        // Campos personalizados cargados en el presupuesto (los muestra el form de la NP)
        $presupuesto['campos_personalizados'] = (new Campopersonalizado())->valoresVisibles('PRESUPUESTO', (int)$id);

        echo json_encode($presupuesto);
    }

    public function volvernp($presupuestoId)
    {
        validarId($presupuestoId, BASE_URL . '/presupuestos');
        $np = $this->pr->getNotaPedidoByPresupuesto($presupuestoId);
        if (!$np){
            $_SESSION['error'] = 'No existe una Nota de Pedido asociada a este Presupuesto';
            header('Location: ' . BASE_URL. '/presupuestos/show/' . $presupuestoId);
            exit;
        } 
        header('Location: ' . BASE_URL. '/notaspedido/show/' . $np);
        exit;
    }

    public function pdf($id)
    {
        validarId($id, BASE_URL . '/presupuestos');
        $pr = $this->pr->find($id);

        if (!$pr || empty($pr['pdf_path']) || !file_exists($pr['pdf_path'])) {
            $_SESSION['error'] = 'PDF no disponible. Regenerelo desde la vista del presupuesto.';
            header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
            exit;
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($pr['pdf_path']) . '"');
        readfile($pr['pdf_path']);
        exit;
    }

    public function regenerarPdf($id)
    {
        validarId($id, BASE_URL . '/presupuestos');
        try {
            $this->pr->generarYGuardarPdf((int)$id);
            $_SESSION['success'] = 'PDF regenerado correctamente.';
        } catch (Exception $e) {
            $_SESSION['error'] = 'Error al regenerar PDF: ' . $e->getMessage();
        }
        header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
        exit;
    }

    public function reenviar($id)
    {
        validarId($id, BASE_URL . '/presupuestos');
        $pr = $this->pr->find($id);

        if (!$pr || empty($pr['pdf_path']) || !file_exists($pr['pdf_path'])) {
            $_SESSION['error'] = 'Presupuesto inválido o sin PDF. Regenerelo primero.';
            header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
            exit;
        }

        try {
            $mail = new MailService();
            $mail->enviarPresupuesto($pr, (int)$pr['cliente_id'], $_SESSION['user_id']);
            $_SESSION['success'] = 'Presupuesto enviado por email correctamente.';
        } catch (Exception $e) {
            $_SESSION['error'] = 'Error al enviar email: ' . $e->getMessage();
        }

        header('Location: ' . BASE_URL . '/presupuestos/show/' . $id);
        exit;
    }
}