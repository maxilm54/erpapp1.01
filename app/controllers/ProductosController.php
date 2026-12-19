<?php

require_once BASE_PATH . '/app/core/Controller.php';
require_once BASE_PATH . '/app/models/Producto.php';
require_once BASE_PATH . '/app/models/Productocodigo.php';
require_once BASE_PATH . '/app/models/Lote.php';
require_once BASE_PATH . '/app/models/Adjunto.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

class ProductosController extends Controller
{
    private Producto $producto;
    private ProductoCodigo $codigo;

    public function __construct()
    {
        $this->producto = new Producto();
        $this->codigo = new ProductoCodigo();
    }

public function index(): void
    {
        $buscar = trim((string)($_GET['q'] ?? ''));
        $inactivos = (($_GET['estado'] ?? '') === 'inactivos');
        $productos = $this->producto->listadoAbm($buscar, $inactivos);
        $this->view('productos/index', [
            'title' => 'Productos',
            'productos' => $productos,
            'buscar' => $buscar,
            'inactivos' => $inactivos,
            'cantInactivos' => $this->producto->contarInactivos(),
            'csrf' => Csrf::generate()
        ]);
    }

    /**
     * Reactiva un producto dado de baja (POST con CSRF).
     */
    public function reactivar(int $id): void
    {
        validarId($id, BASE_URL . '/productos');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error'] = 'Acción inválida. Para reactivar un producto use el botón del listado de inactivos.';
            header('Location: ' . BASE_URL . '/productos?estado=inactivos');
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Intente nuevamente.';
            header('Location: ' . BASE_URL . '/productos?estado=inactivos');
            exit;
        }

        if (!$this->producto->find($id)) {
            $_SESSION['error'] = 'Producto no encontrado.';
            header('Location: ' . BASE_URL . '/productos?estado=inactivos');
            exit;
        }

        if ($this->producto->reactivar($id)) {
            $producto = $this->producto->find($id);
            $_SESSION['success'] = 'Producto "' . ($producto['nombre'] ?? '#' . $id) . '" reactivado correctamente.';
        } else {
            $_SESSION['warning'] = 'El producto ya se encontraba activo.';
        }

        header('Location: ' . BASE_URL . '/productos?estado=inactivos');
        exit;
    }

    /**
     * Baja logica del producto (no se borra). Valida compromisos y, si hay
     * stock, exige confirmacion para ajustar el inventario a 0.
     */
    public function delete(int $id): void
    {
        validarId($id, BASE_URL . '/productos');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error'] = 'Acción inválida. Para inactivar un producto use el botón del listado.';
            header('Location: ' . BASE_URL . '/productos');
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Intente nuevamente.';
            header('Location: ' . BASE_URL . '/productos');
            exit;
        }

        $resultado = $this->producto->inactivar($id, !empty($_POST['forzar_stock']));

        if ($resultado['ok']) {
            $_SESSION['success'] = $resultado['mensaje'];
        } elseif (!empty($resultado['requiere_confirmacion'])) {
            $_SESSION['warning'] = $resultado['mensaje'];
        } else {
            $_SESSION['error'] = $resultado['mensaje'];
        }

        header('Location: ' . BASE_URL . '/productos');
        exit;
    }

    public function show(int $id): void
    {
        validarId($id, BASE_URL . '/productos');
        $producto = $this->producto->find($id);
        if (!$producto) {
            $_SESSION['error'] = 'Producto no encontrado.';
            header('Location: ' . BASE_URL . '/productos');
            exit;
        }

        $loteModel = new Lote();
        $lotes = $loteModel->searchByProducto($id);
        $vencidos = $loteModel->expiredByProducto($id);
        $proximos = $loteModel->expiringSoonByProducto($id);
        $codigos = $this->codigo->byProducto($id);

        $series = [];
        if (!empty($producto['usa_serie'])) {
            require_once BASE_PATH . '/app/models/Serie.php';
            $series = (new Serie())->byProducto($id);
        }

        $this->view('productos/show', [
            'title' => htmlspecialchars($producto['nombre']),
            'producto' => $producto,
            'lotes' => $lotes,
            'vencidos' => $vencidos,
            'proximos' => $proximos,
            'codigos' => $codigos,
            'series' => $series,
            'stock' => $this->producto->stockByProductoId_movstock($id)['stock'] ?? 0
        ]);
    }

    public function create(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            error_log('creacion de producto: ' . print_r($_FILES, true).' - ' . print_r($_POST, true).__FILE__.':'.__LINE__);
            if (!Csrf::validate($_POST['csrf_token'])) {
                $_SESSION['error'] = 'Token CSRF inválido. Intente nuevamente.';
                error_log('Error en token controller create productos'.__FILE__.':'.__LINE__);
                header('Location: ' . BASE_URL . '/productos/create');
                exit;
            }
            $imagen = null;
            if (!empty($_FILES['imagen']['name'])) {
                $imagen = $this->uploadImagen();
            }

            // Si no se subio imagen, copiar la imagen por defecto al directorio del tenant
            if (!$imagen) {
                $imagen = $this->copiarImagenPorDefecto();
            }

            $productoId = $this->producto->create([
                'nombre' => htmlspecialchars(trim($_POST['nombre'])),
                'sku' => htmlspecialchars(trim($_POST['sku'])),
                'descripcion' => htmlspecialchars(trim($_POST['descripcion'])),
                'precio_venta' => (float)$_POST['precio_venta'],
                'moneda_venta_codigo' => strtoupper((string)($_POST['moneda_venta_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS',
                'alicuota_iva' => (float)($_POST['alicuota_iva'] ?? 21),
                'tratamiento_iva' => strtoupper((string)($_POST['tratamiento_iva'] ?? 'GRAVADO')),
                'imagen' => $imagen,
                'user_create' => $_SESSION['user_id'],
                'unidad_medida' => (int)$_POST['unidad_medida'],
                'usa_serie' => !empty($_POST['usa_serie']) ? 1 : 0,
                'usa_lote' => !empty($_POST['usa_lote']) ? 1 : 0
            ], $imagen);

            foreach ($_POST['codigos'] as $i => $codigo) {
                if ($codigo !== '') {
                    $this->codigo->add(
                        $productoId,
                        $codigo,
                        $_POST['tipos'][$i]
                    );
                }
            }

            // Adjuntos cargados en el alta (PDF/imagenes del producto).
            if ($productoId > 0 && !empty($_FILES['archivos']['name'][0])) {
                try {
                    (new Adjunto())->guardarMultiples('PRODUCTO', $productoId, $_FILES['archivos']);
                } catch (Exception $e) {
                    $_SESSION['warning'] = 'El producto se creo, pero no se pudieron adjuntar los archivos: ' . $e->getMessage();
                }
            }

            header('Location: ' . BASE_URL . '/productos');
            exit;
        }
        $this->view('productos/form', [
            'title' => 'Nuevo Producto',
            'umedida' => $this->producto->unidadProd()
        ]);
    }

    public function import(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'])) {
                $_SESSION['error'] = 'Token CSRF inválido. Intente nuevamente.';
                header('Location: ' . BASE_URL . '/productos/import');
                exit;
            }

            // Step 2: Confirm import from session data
            if (isset($_POST['confirmar']) && isset($_SESSION['import_preview'])) {
                $productos = $_SESSION['import_preview'];
                unset($_SESSION['import_preview']);

                $valid = array_filter($productos, fn($p) => empty($p['_error']));
                if (empty($valid)) {
                    $_SESSION['error'] = 'No hay productos válidos para importar.';
                    header('Location: ' . BASE_URL . '/productos/import');
                    exit;
                }

                $result = $this->producto->createBulk(array_values($valid));
                $msg = "Se importaron {$result['imported']} productos.";
                if (!empty($result['errors'])) {
                    $msg .= " " . count($result['errors']) . " productos fallaron.";
                }
                $_SESSION['success'] = $msg;
                header('Location: ' . BASE_URL . '/productos');
                exit;
            }

            // Step 1: Parse uploaded file
            if (empty($_FILES['archivo']['name'])) {
                $_SESSION['error'] = 'Debe seleccionar un archivo .xlsx';
                header('Location: ' . BASE_URL . '/productos/import');
                exit;
            }

            $ext = strtolower(pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'xlsx') {
                $_SESSION['error'] = 'Solo se permiten archivos .xlsx';
                header('Location: ' . BASE_URL . '/productos/import');
                exit;
            }

            if ($_FILES['archivo']['size'] > 10 * 1024 * 1024) {
                $_SESSION['error'] = 'El archivo no puede superar 10MB.';
                header('Location: ' . BASE_URL . '/productos/import');
                exit;
            }

            try {
                $spreadsheet = IOFactory::load($_FILES['archivo']['tmp_name']);
                $sheet = $spreadsheet->getActiveSheet();
                $rows = $sheet->toArray();

                if (count($rows) < 2) {
                    $_SESSION['error'] = 'El archivo no contiene datos.';
                    header('Location: ' . BASE_URL . '/productos/import');
                    exit;
                }

                $header = array_map(fn($h) => mb_strtolower(trim($h)), $rows[0]);
                $map = [];
                $expected = ['nombre', 'sku', 'precio_venta', 'unidad_medida', 'barcode'];
                foreach ($expected as $col) {
                    $idx = array_search($col, $header);
                    if ($idx !== false) $map[$col] = $idx;
                }

                if (!isset($map['nombre']) || !isset($map['sku']) || !isset($map['precio_venta'])) {
                    $_SESSION['error'] = 'El archivo debe tener las columnas: nombre, sku, precio_venta';
                    header('Location: ' . BASE_URL . '/productos/import');
                    exit;
                }

                $umedidaList = $this->producto->unidadProd();
                $umedidaMap = [];
                foreach ($umedidaList as $um) {
                    $umedidaMap[strtolower($um['nombre'])] = $um['id_medida'];
                }

                $seenSkus = [];
                $productos = [];
                $totalRows = count($rows) - 1;

                for ($i = 1; $i < count($rows); $i++) {
                    $row = $rows[$i];
                    $r = $i + 1;
                    $nombre = trim($row[$map['nombre']] ?? '');
                    $sku = trim($row[$map['sku']] ?? '');
                    $precio = trim($row[$map['precio_venta']] ?? '');
                    $umedidaText = trim($row[$map['unidad_medida']] ?? '');
                    $barcode = trim($row[$map['barcode']] ?? '');

                    $item = [
                        '_row' => $r,
                        'nombre' => $nombre,
                        'sku' => $sku,
                        'precio_venta' => $precio,
                        'unidad_medida_text' => $umedidaText,
                        'barcode' => $barcode,
                        '_error' => '',
                        '_error_type' => '',
                    ];

                    if ($nombre === '' || $sku === '' || $precio === '') {
                        $item['_error'] = 'Faltan campos obligatorios (nombre, sku, precio_venta)';
                        $item['_error_type'] = 'validation';
                        $productos[] = $item;
                        continue;
                    }

                    if (!is_numeric($precio)) {
                        $item['_error'] = 'Precio de venta no es numérico';
                        $item['_error_type'] = 'validation';
                        $productos[] = $item;
                        continue;
                    }

                    if (isset($seenSkus[$sku])) {
                        $item['_error'] = "SKU duplicado en el archivo (fila {$seenSkus[$sku]})";
                        $item['_error_type'] = 'duplicate_file';
                        $productos[] = $item;
                        continue;
                    }
                    $seenSkus[$sku] = $r;

                    $umId = 1;
                    if ($umedidaText !== '') {
                        $umId = $umedidaMap[strtolower($umedidaText)] ?? 1;
                    }
                    $item['unidad_medida'] = $umId;

                    $item['descripcion'] = '';
                    $productos[] = $item;
                }

                $allSkus = array_column(array_filter($productos, fn($p) => empty($p['_error'])), 'sku');
                $existingSkus = $this->producto->findSkus($allSkus);

                foreach ($productos as &$p) {
                    if (empty($p['_error']) && in_array($p['sku'], $existingSkus)) {
                        $p['_error'] = 'SKU ya existe en base de datos';
                        $p['_error_type'] = 'duplicate_db';
                    }
                }
                unset($p);

                $_SESSION['import_preview'] = $productos;

                $this->view('productos/import', [
                    'title' => 'Importar Productos',
                    'preview' => $productos,
                    'totalRows' => $totalRows,
                    'csrf' => Csrf::generate(),
                ]);

            } catch (\Exception $e) {
                error_log('Error parseando Excel: ' . $e->getMessage());
                $_SESSION['error'] = 'Error al leer el archivo: ' . $e->getMessage();
                header('Location: ' . BASE_URL . '/productos/import');
                exit;
            }
            return;
        }

        // GET: show upload form
        $this->view('productos/import', [
            'title' => 'Importar Productos',
            'preview' => null,
            'csrf' => Csrf::generate(),
        ]);
    }

    public function update($id_prod): void
    {
        validarId($id_prod, BASE_URL . '/productos');
        if(!filter_var($id_prod, FILTER_VALIDATE_INT)) {
            $_SESSION['error'] = 'ID de producto inválido.';
            header('Location: ' . BASE_URL . '/productos');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'])) {
                $_SESSION['error'] = 'Token CSRF inválido. Por favor, inténtalo de nuevo.';
                header('Location: ' . BASE_URL . '/productos/update/' . $id_prod);
                exit;
            }

            // Manejar subida de imagen
            $imagen = null;
            if (!empty($_FILES['imagen']['name'])) {
                $imagen = $this->uploadImagen();
            }

            $this->producto->update($id_prod, $_POST, $imagen);
            header('Location: ' . BASE_URL . '/productos');
            exit;
        }
        $infoProducto = $this->producto->find($id_prod);
        $infoUmedida = $this->producto->unidadProd();
        $this->view('productos/formedit', [
            'title' => 'Editar Producto',
            'producto' => $infoProducto,
            'barcodes' => $this->producto->getBarcodeByProductoId($id_prod),
            'umedida' => $infoUmedida
        ]);
    }
    private function uploadImagen(): ?string
    {
        if (empty($_FILES['imagen']['name'])) {
        return null;
        }
        // Validar extensión
        $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
        $permitidas = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ext, $permitidas)) {
            $_SESSION['error'] = 'Tipo de archivo no permitido. Solo imágenes.';
            error_log('Tipo de archivo no permitido: ' . $ext.' - '.__FILE__.':'.__LINE__);
            return null;
        }
        // Validar tamaño (ej: 5MB máximo)
        if ($_FILES['imagen']['size'] > 5 * 1024 * 1024) {
            $_SESSION['error'] = 'El archivo es demasiado grande. Máximo 5MB.';
            error_log('Archivo demasiado grande: ' . $_FILES['imagen']['size'].' bytes - '.__FILE__.':'.__LINE__);
            return null;
        }
        // Validar MIME real (usando finfo)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($_FILES['imagen']['tmp_name']);
        $mimesPermitidos = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!in_array($mime, $mimesPermitidos)) {
            $_SESSION['error'] = 'El archivo no es una imagen válida.';
            error_log('Archivo con MIME no permitido: ' . $mime.' - '.__FILE__.':'.__LINE__);
            return null;
        }

        // Guardar en directorio del tenant
        $uploadDir = empresaUploadPath('productos');
        $name = uniqid() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $path = $uploadDir . '/' . $name;
        
        if (move_uploaded_file($_FILES['imagen']['tmp_name'], $path)) {
            error_log('Imagen subida correctamente: ' . $path);
            return $name;
        }
        $_SESSION['error'] = 'Error al subir la imagen.';
        error_log('Error moving uploaded file: ' . $_FILES['imagen']['error']);
        return null;
    }

    /**
     * Copia la imagen por defecto al directorio del tenant
     */
    private function copiarImagenPorDefecto(): ?string
    {
        $origen = BASE_PATH . '/storage/imgpordefecto.jpg';
        if (!file_exists($origen)) {
            error_log('Imagen por defecto no encontrada: ' . $origen);
            return null;
        }

        $uploadDir = empresaUploadPath('productos');
        $destino = $uploadDir . '/sin-imagen.jpg';

        // Si ya existe la copia, no volver a copiar
        if (file_exists($destino)) {
            return 'sin-imagen.jpg';
        }

        if (copy($origen, $destino)) {
            return 'sin-imagen.jpg';
        }

        error_log('Error al copiar imagen por defecto a: ' . $destino);
        return null;
    }

    // 🔍 BUSCADOR AJAX
    public function search()
    {
        // Seguridad mínima
        header('Content-Type: application/json');

        $q = trim($_GET['q'] ?? '');

        if (strlen($q) < 2) {
            echo json_encode([]);
            return;
        }

        $productos = $this->producto->search($q);

        echo json_encode($productos);
    }

    public function updatebarcode($idprod){
        validarId($idprod, BASE_URL . '/productos');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'])) {
                $_SESSION['error'] = 'Token CSRF inválido. Por favor, inténtalo de nuevo.';
                header('Location: ' . BASE_URL . '/productos/updatebarcode/' . $idprod);
                exit;
            }
            if(!filter_var($idprod, FILTER_VALIDATE_INT)) {
                $_SESSION['error'] = 'ID de producto inválido.';
                header('Location: ' . BASE_URL . '/productos');
                exit;
            }
            // $this->codigo->deleteByProductoId($idprod);

            foreach ($_POST['codigos'] as $i => $codigo) {
                error_log($_POST['codigos'][$i]);
                if ($codigo !== '') {
                    $this->codigo->update(
                        $_POST['ids'][$i] ,
                        $codigo,
                        $_POST['tipos'][$i]
                    );
                }
            }
            
            header('Location: ' . BASE_URL . '/productos');
            exit;
        }
        $infoProducto = $this->producto->find($idprod);
        $this->view('productos/formeditbarcode', [
            'title' => 'Actualizar Códigos de Barra',
            'producto' => $infoProducto,
            'barcodes' => $this->producto->getBarcodeByProductoId($idprod)
        ]);
    }

    public function newbarcode($idprod){
        validarId($idprod, BASE_URL . '/productos');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!empty($_POST['codigo'])) {
                $this->codigo->add(
                    htmlspecialchars($_POST['id_prod']),
                    htmlspecialchars($_POST['codigo']),
                    htmlspecialchars($_POST['tipo'])
                );
            }
            
            header('Location: ' . BASE_URL . '/productos');
            exit;
        }
        $infoProducto = $this->producto->find($idprod);
        $this->view('productos/formnewbarcode', [
            'title' => 'Nuevo Código de Barra',
            'producto' => $infoProducto
        ]);
    }

    public function stockdata($idprod){
        validarId($idprod, BASE_URL . '/productos');
        $infoProducto = $this->producto->find($idprod);
        $inforStockmov = $this->producto->stockByProductoId_movstock($idprod);
        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            //error_log(print_r($_POST, true));
            if(!Csrf::validate($_POST['csrf_token'])){
                $_SESSION['error'] = 'Token CSRF inválido. Por favor, inténtalo de nuevo.';
                header('Location: ' . BASE_URL . '/productos/stockdata/' . $idprod);
                exit;
            }
            if(
                $_POST['stock_minimo'] < 0 || $_POST['stock_critico'] < 0 || $_POST['stock_maximo'] < 0 ||
                ($_POST['stock_minimo'] > $_POST['stock_maximo']) ||
                ($_POST['stock_critico'] > $_POST['stock_maximo']) ||
                ($_POST['stock_critico'] > $_POST['stock_minimo'])){
                $_SESSION['error'] = 'Los valores de stock no pueden ser negativos. Tampoco el stock mínimo puede ser mayor que el máximo, ni el stock crítico puede ser mayor que el máximo o menor que el mínimo.';
                header('Location: ' . BASE_URL . '/productos/stockdata/' . $idprod);
                exit;

            }
            $this->producto->paramStocks($idprod, $_POST);
            exit;
        }
        $this->view('productos/stockdata', [
            'title' => 'Datos de Stock',
            'producto' => $infoProducto,
            'stockmovements' => $inforStockmov,
            'csrf' => Csrf::generate()
        ]);
    }

    public function preciocompra($idprod){
        validarId($idprod, BASE_URL . '/productos');
        require_once BASE_PATH . '/app/models/Productocostos.php';

        $producto = $this->producto->find($idprod);
        if (!$producto) {
            $_SESSION['error'] = 'Producto no encontrado.';
            header('Location: ' . BASE_URL . '/productos');
            exit;
        }

        $costosModel = new Productocostos();
        $costos = $costosModel->getByProducto($idprod);
        $monedaVentaProducto = \DocumentoBimonetario::moneda((string)($producto['moneda_venta_codigo'] ?? 'ARS'));
        $calculo = null;

        if ($costos) {
            $calculo = Productocostos::calcularPrecioVenta($costos, (float)$producto['precio_venta'], $monedaVentaProducto);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
                $_SESSION['error'] = 'Token CSRF invalido.';
                header('Location: ' . BASE_URL . '/productos/preciocompra/' . $idprod);
                exit;
            }

            $accion = (string)($_POST['accion'] ?? 'guardar_costos');

            if ($accion === 'aplicar_precio') {
                $costosActuales = $costosModel->getByProducto((int)$idprod);
                if (!$costosActuales) {
                    $_SESSION['error'] = 'No hay costos cargados para calcular el precio de venta.';
                    header('Location: ' . BASE_URL . '/productos/preciocompra/' . $idprod);
                    exit;
                }

                $calculoActual = Productocostos::calcularPrecioVenta($costosActuales, (float)$producto['precio_venta'], $monedaVentaProducto);
                $precioNuevo = round((float)$calculoActual['precio_sugerido'], 2);
                if ($precioNuevo <= 0) {
                    $_SESSION['error'] = 'El precio sugerido debe ser mayor a cero.';
                    header('Location: ' . BASE_URL . '/productos/preciocompra/' . $idprod);
                    exit;
                }

                $precioAnterior = (float)$producto['precio_venta'];
                if (!$this->producto->actualizarPrecioVenta((int)$idprod, $precioNuevo, $monedaVentaProducto)) {
                    $_SESSION['error'] = 'No se pudo actualizar el precio de venta del producto.';
                    header('Location: ' . BASE_URL . '/productos/preciocompra/' . $idprod);
                    exit;
                }

                $_SESSION['success'] = 'Precio de venta actualizado a ' . money($precioNuevo, $monedaVentaProducto)
                    . ' (antes ' . money($precioAnterior, $monedaVentaProducto) . ').';
                header('Location: ' . BASE_URL . '/productos/preciocompra/' . $idprod);
                exit;
            }

            $data = [
                'precio_compra'       => max(0, (float)($_POST['precio_compra'] ?? 0)),
                'costo_fijo'          => max(0, (float)($_POST['costo_fijo'] ?? 0)),
                'costo_variable_pct'  => max(0, (float)($_POST['costo_variable_pct'] ?? 0)),
                'margen_ganancia_pct' => max(0, (float)($_POST['margen_ganancia_pct'] ?? 0)),
            ];

            $costosModel->createOrUpdate((int)$idprod, $data);

            // Recalcular despues de guardar
            $costos = $costosModel->getByProducto($idprod);
            $calculo = Productocostos::calcularPrecioVenta($costos, (float)$producto['precio_venta'], $monedaVentaProducto);

            $_SESSION['success'] = 'Costos del producto actualizados.';
            header('Location: ' . BASE_URL . '/productos/preciocompra/' . $idprod);
            exit;
        }

        $this->view('productos/preciocompra', [
            'title'   => 'Costos y Precios - ' . $producto['nombre'],
            'producto' => $producto,
            'costos'  => $costos,
            'calculo' => $calculo,
            'csrf'    => Csrf::generate()
        ]);
    }
}