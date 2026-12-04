<?php
require_once BASE_PATH.'/app/core/Controller.php';
require_once BASE_PATH.'/app/models/Ingresomercaderia.php';
require_once BASE_PATH.'/app/models/Ordencompra.php';
require_once BASE_PATH.'/app/models/Materiaprima.php';
require_once BASE_PATH.'/app/models/Deposito.php';

class IngresosMercaderiaController extends Controller
{
    private OrdenCompra $oc;
    private IngresoMercaderia $ingreso;

    public function __construct()
    {
        $this->oc = new OrdenCompra();
        $this->ingreso = new IngresoMercaderia();
    }
    //Vista para listar los ingresos de mercaderia, muestra fecha/proveedor/remito/orden y boton para ver detalle del ingreso
    public function index()
    {
        $ingresos = $this->ingreso->all();

        $this->view('ingresos/index', [
            'ingresos' => $ingresos
        ]);
    }
    //Funcion para ingresar mercaderia, recibe el id de la orden de compra, se ejecuta desde la vista ingresarmercaderia/create/id_oc
    //valida que la orden exista y que no este completamente recibida, luego valida que el numero de remito no se repita 
    //para el mismo proveedor, si todo es correcto registra el ingreso y redirige a la vista del ingreso creado
    public function create($ordenCompraId)
    {
        validarId($ordenCompraId, BASE_URL . '/ordenescompra');
        $orden = $this->oc->findWithDetalle($ordenCompraId); //traigo datos de la orden
        if (!$orden) { //devuelvo error si no existe la orden de compra
            $_SESSION['error'] = "El número de OC $ordenCompraId no existe.";
            error_log('Controlador de Numero de OC devuelve error, no existe la oc: '.$ordenCompraId.' - '.__FILE__.' - '.__LINE__);
            header('Location: '.BASE_URL.'/ordenescompra');
            exit;
        }

        if ($orden['estado'] === 'RECIBIDA') { //devulevo error si la orden ya fue recibida completamente
            $_SESSION['error'] = "El número de OC $ordenCompraId . Ya fue recibida completamente.";
            error_log('Controlador de Numero de OC fue recibida completamente,oc: '.$ordenCompraId.' - '.__FILE__.' - '.__LINE__);
            header('Location: '.BASE_URL.'/ordenescompra');
            exit;
        }
        //no tengo errores, espero el envio del post para procesare el ingreso.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'])) {
                $_SESSION['error'] = 'Token CSRF inválido. Por favor, intente nuevamente.';
                error_log('Controlador IngresosMercaderiaController: Token CSRF inválido en create - '.__FILE__.' - '.__LINE__);
                header('Location: '.BASE_URL.'/ingresosmercaderia/create/'.$ordenCompraId);
                exit;
            }

            $depositoId = !empty($_POST['deposito_id']) ? (int)$_POST['deposito_id'] : null;
            if ($depositoId && (new Deposito())->esReservadoNp($depositoId)) {
                $_SESSION['error'] = 'El depósito de productos reservados por NP no se puede usar para ingresos de mercadería.';
                header('Location: '.BASE_URL.'/ingresosmercaderia/create/'.$ordenCompraId);
                exit;
            }

            error_log(print_r($_POST, true));
            //Existente me va a devolver si existe o no un remito para ese proveedor, debe venir vacio para poder seguir sino alerta.
            $existente = $this->ingreso->findByRemitoProveedor(
                $orden['proveedor_id'],
                $_POST['remito']
            );
            error_log(print_r($existente, true));
            // existente es 1 (existe numero de remito para ese proveedor) tengo que entrar al if y devolver el alerta.Esto esta ok
            if ($existente===0) {
                $remito=$_POST['remito'];
                $_SESSION['warning'] = 'El número de remito '.$remito.' ya fue ingresado para este proveedor. Ingrese el Numero Correcto.';
                error_log("Controlador ingMerc, metodo findByRemitoProveedor: Remito repetido ".$remito." para el mismo proveedor. ". __FILE__.' - '.__LINE__ );
                header('Location: '.BASE_URL.'/ingresosmercaderia/create/'.$ordenCompraId);//revisar si el remito ya fue ingresado
                exit;
            }
            //todo ok sin errores llamo a la funcion para registrar el ingreso.
            $items = [];
            $seriesUsadas = [];

            // Banderas reales de la OC (no confiar solo en los hidden del POST).
            $flagsPorItem = [];
            foreach (($orden['detalle'] ?? []) as $det) {
                $claveDet = !empty($det['producto_id'])
                    ? 'pr:' . (int)$det['producto_id']
                    : 'mp:' . (int)$det['materia_prima_id'];
                $flagsPorItem[$claveDet] = [
                    'usa_serie' => !empty($det['usa_serie']),
                    'usa_lote'  => !empty($det['usa_lote']),
                ];
            }

            if (!empty($_POST['items'])) {
                foreach ($_POST['items'] as $index => $cantidad) {
                    if (empty($cantidad) || $cantidad <= 0) continue;

                    $tipo = $_POST['tipo'][$index] ?? 'materia_prima';
                    $mpIdPost = !empty($_POST['materia_prima_id'][$index]) ? (int)$_POST['materia_prima_id'][$index] : null;
                    $prodIdPost = !empty($_POST['producto_id'][$index]) ? (int)$_POST['producto_id'][$index] : null;
                    $claveItem = $tipo === 'producto' ? 'pr:' . (int)$prodIdPost : 'mp:' . (int)$mpIdPost;
                    $banderas = $flagsPorItem[$claveItem] ?? ['usa_serie' => false, 'usa_lote' => false];

                    $loteId = null;
                    $codigoLote = trim($_POST['codigo_lote'][$index] ?? '');
                    $numeroSerie = trim($_POST['numero_serie'][$index] ?? '');
                    $fechaVencimiento = !empty($_POST['fecha_vencimiento'][$index]) ? $_POST['fecha_vencimiento'][$index] : null;
                    $esSerie = !empty($banderas['usa_serie']) || !empty($_POST['usa_serie'][$index]);
                    $esLote = !empty($banderas['usa_lote']) || !empty($_POST['usa_lote'][$index]);

                    // Si es item con serie: vacío = no recibir ahora (recepción parcial)
                    if ($esSerie) {
                        if ($numeroSerie === '') {
                            continue; // recepción parcial: unidad omitida
                        }
                        if (in_array($numeroSerie, $seriesUsadas)) {
                            $_SESSION['error'] = 'El número de serie '.$numeroSerie.' está repetido en el ingreso.';
                            header('Location: '.BASE_URL.'/ingresosmercaderia/create/'.$ordenCompraId);
                            exit;
                        }
                        $seriesUsadas[] = $numeroSerie;
                    }

                    if ($esLote && $codigoLote === '') {
                        $_SESSION['error'] = 'Debe indicar el código de lote para el item de la fila ' . ((int)$index + 1) . '.';
                        header('Location: '.BASE_URL.'/ingresosmercaderia/create/'.$ordenCompraId);
                        exit;
                    }

                    if (!empty($codigoLote)) {
                        require_once BASE_PATH . '/app/models/Lote.php';
                        $loteModel = new Lote();
                        $loteId = $loteModel->findOrCreate([
                            'codigo_lote' => $codigoLote,
                            'numero_serie' => $esSerie ? $numeroSerie : ($numeroSerie ?: null),
                            'producto_id' => $tipo === 'producto' ? $prodIdPost : null,
                            'materia_prima_id' => $tipo === 'materia_prima' ? $mpIdPost : null,
                            'fecha_vencimiento' => $fechaVencimiento
                        ]);
                    }

                    $items[] = [
                        'tipo' => $tipo,
                        'materia_prima_id' => $mpIdPost,
                        'producto_id' => $prodIdPost,
                        'cantidad' => (float)$cantidad,
                        'deposito_id' => !empty($_POST['deposito_id']) ? (int)$_POST['deposito_id'] : null,
                        'lote_id' => $loteId,
                        'usa_serie' => $esSerie,
                        'numero_serie' => $esSerie ? $numeroSerie : null
                    ];
                }
            }

            // Validar que al menos un item tenga contenido
            if (empty($items)) {
                $_SESSION['error'] = 'Debe ingresar al menos un item (cantidad o N° de serie).';
                header('Location: '.BASE_URL.'/ingresosmercaderia/create/'.$ordenCompraId);
                exit;
            }
            
            $data = [
                'remito' => $_POST['remito'],
                'items' => $items
            ];
            
            $ingresoId = $this->ingreso->registrar(
                $orden['id'],
                $orden['proveedor_id'],
                $_SESSION['user_id'],
                $data
            );
            $_SESSION['success'] = 'Ingreso registrado de orden '.$orden['id'].' correctamente';
            header('Location: '.BASE_URL.'/ingresosmercaderia/show/'.$ingresoId);
            exit;
        }
        $this->view('ingresos/form', [ //muestro la vista del formulario de ingreso, cuando tengo un post entro valido y creo el ingreso
            'title'=>'Ingreso de mercadería',
            'orden' => $orden,
            'detalle'=>$orden['detalle'],
            'proveedor'=>$orden['razon_social'],
            'orden_compra_id'=>$ordenCompraId,
            'depositos' => (new Deposito())->allSeleccionables(false)
        ]);
    }

    public function show($id)
    {
        validarId($id, BASE_URL . '/ingresosmercaderia');
        $ingreso = $this->ingreso->findWithDetalle($id);

        if (!$ingreso) {
            $_SESSION['error'] = 'Ingreso no encontrado';
            error_log('Ingreso no encontrado en IngresosMercaderiaController::show con ID: ' . $id . ' in ' . __FILE__ . ':' . __LINE__);
            header('Location: ' . BASE_URL . '/ingresosmercaderia');
            die();
        }

        $this->view('ingresos/show', [
            'ingreso' => $ingreso,
            'faltante' => $this->ingreso->historicoIngresosPorOrden($ingreso['orden_compra_id'], $ingreso['ing_num_indicador'])
        ]);
    }

    public function showhist()
    {
        $historial = $this->ingreso->historialPorOrden();
        $this->view('ingresos/showhist', [
            'historico' => $historial,
        ]);
    }
}
