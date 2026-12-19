<?php
require_once BASE_PATH . '/app/core/Controller.php';
require_once BASE_PATH . '/app/models/Materiaprima.php';
require_once BASE_PATH . '/app/models/Materiaprimaespecificacion.php';
require_once BASE_PATH . '/app/models/Lote.php';
require_once BASE_PATH . '/app/models/Adjunto.php';
require_once BASE_PATH . '/app/helpers/DocumentoBimonetario.php';

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MateriasprimasController extends Controller
{
    private MateriaPrima $mp;

    public function __construct()
    {
        $this->mp = new MateriaPrima();
    }

    public function index()
    {
        $buscar = trim((string)($_GET['q'] ?? ''));
        $inactivos = (($_GET['estado'] ?? '') === 'inactivos');
        $this->view('materias_primas/index', [
            'title'=>'Materias Primas',
            'items'=>$this->mp->listadoAbm($buscar, $inactivos),
            'buscar'=>$buscar,
            'inactivos'=>$inactivos,
            'cantInactivas'=>$this->mp->contarInactivas(),
            'csrf'=>Csrf::generate(),
            'tiposGestion'=>Materiaprimaespecificacion::etiquetasTipoGestion()
        ]);
    }

    /**
     * Listado editable de precios de materias primas (sin registrar compras).
     */
    public function precios(): void
    {
        Auth::requireLogin();
        Auth::requireTenant();

        $buscar = trim((string)($_GET['q'] ?? ''));
        $this->view('materias_primas/precios', [
            'title' => 'Precios de Materias Primas',
            'items' => $this->mp->listadoPrecios($buscar),
            'buscar' => $buscar,
            'cotizacionActual' => DocumentoBimonetario::cotizacion(),
            'csrf' => Csrf::generate(),
        ]);
    }

    /**
     * Guarda el listado de precios de MP. Acepta un ajuste porcentual masivo.
     */
    public function preciosUpdate(): void
    {
        Auth::requireLogin();
        Auth::requireTenant();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/materiasprimas/precios');
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF invalido.';
            header('Location: ' . BASE_URL . '/materiasprimas/precios');
            exit;
        }

        $precios = $_POST['precios'] ?? [];
        $ajuste = (float)str_replace(',', '.', (string)($_POST['ajuste_pct'] ?? 0));

        try {
            $n = $this->mp->actualizarPrecios(is_array($precios) ? $precios : [], $ajuste);
            $_SESSION['success'] = 'Precios actualizados: ' . $n . ' materia(s) prima(s).';
        } catch (Throwable $e) {
            $_SESSION['error'] = 'No se pudieron actualizar los precios: ' . $e->getMessage();
        }

        header('Location: ' . BASE_URL . '/materiasprimas/precios');
        exit;
    }

    /**
     * Reactiva una materia prima dada de baja (POST con CSRF).
     */
    public function reactivar(int $id): void
    {
        validarId($id, BASE_URL . '/materiasprimas');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error'] = 'Acción inválida. Para reactivar una materia prima use el botón del listado de inactivas.';
            header('Location: ' . BASE_URL . '/materiasprimas?estado=inactivos');
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Intente nuevamente.';
            header('Location: ' . BASE_URL . '/materiasprimas?estado=inactivos');
            exit;
        }

        $item = $this->mp->find($id);
        if (!$item) {
            $_SESSION['error'] = 'Materia prima no encontrada.';
            header('Location: ' . BASE_URL . '/materiasprimas?estado=inactivos');
            exit;
        }

        if ($this->mp->reactivar($id)) {
            $_SESSION['success'] = 'Materia prima "' . $item['nombre'] . '" reactivada correctamente.';
        } else {
            $_SESSION['warning'] = 'La materia prima ya se encontraba activa.';
        }

        header('Location: ' . BASE_URL . '/materiasprimas?estado=inactivos');
        exit;
    }

    public function show(int $id): void
    {
        validarId($id, BASE_URL . '/materiasprimas');
        $mp = $this->mp->find($id);
        if (!$mp) {
            $_SESSION['error'] = 'Materia prima no encontrada.';
            header('Location: ' . BASE_URL . '/materiasprimas');
            exit;
        }

        $loteModel = new Lote();
        $lotes = $loteModel->searchByMateriaPrima($id);
        $vencidos = $loteModel->expiredByMateriaPrima($id);
        $proximos = $loteModel->expiringSoonByMateriaPrima($id);
        $stock = $this->mp->stockByProductoId_movstock($id)['stock'] ?? 0;

        $series = [];
        if (!empty($mp['usa_serie'])) {
            require_once BASE_PATH . '/app/models/Serie.php';
            $series = (new Serie())->byMateriaPrima($id);
        }

        $this->view('materias_primas/show', [
            'title' => htmlspecialchars($mp['nombre']),
            'materiaprima' => $mp,
            'lotes' => $lotes,
            'vencidos' => $vencidos,
            'proximos' => $proximos,
            'series' => $series,
            'stock' => $stock,
            'tiposGestion' => Materiaprimaespecificacion::etiquetasTipoGestion()
        ]);
    }

    public function delete(int $id): void // Baja lógica de la materia prima
    {
        validarId($id, BASE_URL . '/materiasprimas');
        $this->requirePostCsrf(BASE_URL . '/materiasprimas');
        if (!$this->mp->find($id)) {
            $_SESSION['error'] = 'Materia prima no encontrada.';
            header('Location: ' . BASE_URL . '/materiasprimas');
            exit;
        }
        $this->mp->delete($id);
        header('Location: ' . BASE_URL . '/materiasprimas');
        exit;
    }

    public function create(): void // Crea una nueva materia prima
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if(!Csrf::validate($_POST['csrf_token'] ?? '')) {
                $_SESSION['error'] = "Token CSRF inválido. Por favor, inténtalo de nuevo.";
                error_log('CSRF token validation failed for MateriasprimasController::create. in ' . __FILE__ . ':' . __LINE__);
                header('Location: ' . BASE_URL . '/materiasprimas');
                exit;
            }

            $datos = $this->normalizarDatosPost($_POST);
            $errores = $this->validarDatosPost($datos);
            if (!empty($errores)) {
                $_SESSION['error'] = implode(' ', $errores);
                header('Location: ' . BASE_URL . '/materiasprimas/create');
                exit;
            }

            $imagen = null;
            if (!empty($_FILES['imagen_mp']['name'])) {
                $imagen = $this->uploadImagenMP();
                error_log('Imagen uploaded for new Materia Prima: ' . $imagen . ' in ' . __FILE__ . ':' . __LINE__);
            }

            // Si no se subio imagen, copiar la imagen por defecto al directorio del tenant
            if (!$imagen) {
                $imagen = $this->copiarImagenPorDefecto();
            }

            $barcode = trim((string)($_POST['barcode'] ?? '')) ?: null;
            $tipo = trim((string)($_POST['tipo'] ?? '')) ?: null;
            $this->mp->create($datos, $imagen, $barcode, $tipo);

            $mpId = $this->mp->ultimoId();
            if ($mpId > 0 && !empty($_FILES['archivos']['name'][0])) {
                try {
                    (new Adjunto())->guardarMultiples('MATERIA_PRIMA', $mpId, $_FILES['archivos']);
                } catch (Exception $e) {
                    $_SESSION['warning'] = 'La materia prima se creo, pero no se pudieron adjuntar los archivos: ' . $e->getMessage();
                }
            }

            header('Location: '.BASE_URL.'/materiasprimas');
            exit;
        }
        $categorias=$this->mp->categoriasMP();
        $umedida=$this->mp->umedidaMP();
         $this->view('materias_primas/form', [
            'title'=>'Nueva Materia Prima',
            'categorias'=>$categorias,
            'umedida'=>$umedida,
            'tiposGestion'=>Materiaprimaespecificacion::etiquetasTipoGestion(),
            'item'=>[]
        ]);
    }

    public function import(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'])) {
                $_SESSION['error'] = 'Token CSRF inválido. Intente nuevamente.';
                header('Location: ' . BASE_URL . '/materiasprimas/import');
                exit;
            }

            // Step 2: Confirm import from session data
            if (isset($_POST['confirmar']) && isset($_SESSION['import_preview_mp'])) {
                $items = $_SESSION['import_preview_mp'];
                unset($_SESSION['import_preview_mp']);

                $valid = array_filter($items, fn($p) => empty($p['_error']));
                if (empty($valid)) {
                    $_SESSION['error'] = 'No hay materias primas válidas para importar.';
                    header('Location: ' . BASE_URL . '/materiasprimas/import');
                    exit;
                }

                $result = $this->mp->createBulk(array_values($valid));
                $partes = [];
                if (!empty($result['imported'])) {
                    $partes[] = "se importaron {$result['imported']} materias primas";
                }
                if (!empty($result['updated'])) {
                    $partes[] = "se actualizaron {$result['updated']}";
                }
                $msg = !empty($partes)
                    ? ucfirst(implode(' y ', $partes)) . '.'
                    : 'No se realizaron cambios.';
                if (!empty($result['errors'])) {
                    $msg .= " " . count($result['errors']) . " fallaron.";
                }
                $_SESSION['success'] = $msg;
                header('Location: ' . BASE_URL . '/materiasprimas');
                exit;
            }

            // Step 1: Parse uploaded file
            if (empty($_FILES['archivo']['name'])) {
                $_SESSION['error'] = 'Debe seleccionar un archivo .xlsx';
                header('Location: ' . BASE_URL . '/materiasprimas/import');
                exit;
            }

            $ext = strtolower(pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'xlsx') {
                $_SESSION['error'] = 'Solo se permiten archivos .xlsx';
                header('Location: ' . BASE_URL . '/materiasprimas/import');
                exit;
            }

            if ($_FILES['archivo']['size'] > 10 * 1024 * 1024) {
                $_SESSION['error'] = 'El archivo no puede superar 10MB.';
                header('Location: ' . BASE_URL . '/materiasprimas/import');
                exit;
            }

            try {
                $spreadsheet = IOFactory::load($_FILES['archivo']['tmp_name']);
                // El export genera la hoja de datos con este nombre; si el archivo
                // viene de otra plantilla, se usa la hoja activa.
                $sheet = $spreadsheet->getSheetByName('Materias Primas') ?? $spreadsheet->getActiveSheet();
                $rows = $sheet->toArray();

                if (count($rows) < 2) {
                    $_SESSION['error'] = 'El archivo no contiene datos.';
                    header('Location: ' . BASE_URL . '/materiasprimas/import');
                    exit;
                }

                // Encabezados: acepta el nombre tecnico (unidad_compra) y las
                // etiquetas del formulario (Unidad de compra, N° de Serie, etc.).
                $normalizarHeader = static function ($h): string {
                    $h = preg_replace('/^\xEF\xBB\xBF/', '', (string)$h);
                    $h = mb_strtolower(trim($h));
                    $h = strtr($h, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
                    return preg_replace('/\s+/', ' ', $h);
                };
                $aliasHeader = [
                    'id_materia_prima' => 'id',
                    'id materia prima' => 'id',
                    'materia_prima_id' => 'id',
                    'id mp' => 'id',
                    'id_mp' => 'id',
                    'unidad de medida' => 'unidad_medida',
                    'unidad de compra' => 'unidad_compra',
                    'tipo de gestion' => 'tipo_gestion',
                    'codigo de barras' => 'barcode',
                    'tipo de codigo' => 'barcode_tipo',
                    'tipo codigo' => 'barcode_tipo',
                    'factor de conversion' => 'factor_conversion',
                    'parametro texto 1' => 'parametro_texto_1',
                    'parametro numerico 1' => 'parametro_numerico_1',
                    'parametro numerico 2' => 'parametro_numerico_2',
                    'observaciones' => 'obs',
                    'n de serie' => 'usa_serie',
                    'n° de serie' => 'usa_serie',
                    'nº de serie' => 'usa_serie',
                    'numero de serie' => 'usa_serie',
                    'nro de serie' => 'usa_serie',
                    'nro. de serie' => 'usa_serie',
                    'controla n de serie' => 'usa_serie',
                    'controla n° de serie' => 'usa_serie',
                    'controla nº de serie' => 'usa_serie',
                    'usa lote' => 'usa_lote',
                    'controla lote' => 'usa_lote',
                    'lote' => 'usa_lote',
                ];
                $header = array_map(static function ($h) use ($normalizarHeader, $aliasHeader): string {
                    $h = $normalizarHeader($h);
                    return $aliasHeader[$h] ?? $h;
                }, $rows[0]);

                $map = [];
                $requeridas = ['nombre', 'sku', 'unidad_medida', 'unidad_compra', 'tipo_gestion'];
                $opcionales = [
                    'id', 'categoria', 'barcode', 'barcode_tipo', 'factor_conversion',
                    'parametro_texto_1', 'parametro_numerico_1', 'parametro_numerico_2',
                    'presentacion', 'obs', 'usa_serie', 'usa_lote',
                ];
                foreach (array_merge($requeridas, $opcionales) as $col) {
                    $idx = array_search($col, $header, true);
                    if ($idx !== false) $map[$col] = $idx;
                }

                $faltantes = array_values(array_diff($requeridas, array_keys($map)));
                if (!empty($faltantes)) {
                    $_SESSION['error'] = 'El archivo debe tener las columnas obligatorias: ' . implode(', ', $requeridas) . '.';
                    header('Location: ' . BASE_URL . '/materiasprimas/import');
                    exit;
                }

                $camposFicha = ['parametro_texto_1', 'parametro_numerico_1', 'parametro_numerico_2', 'presentacion', 'obs'];
                $fichaPresente = count(array_intersect($camposFicha, array_keys($map))) > 0;

                $umedidaList = $this->mp->umedidaMP();
                $umedidaMap = [];
                foreach ($umedidaList as $um) {
                    $umedidaMap[strtolower(trim((string)$um['nombre']))] = (int)$um['id_medida'];
                }

                $categoriasList = $this->mp->categoriasMP();
                $categoriasMap = [];
                foreach ($categoriasList as $cat) {
                    $categoriasMap[strtolower(trim((string)$cat['categoria_nombre']))] = (int)$cat['id_categoria'];
                }

                $seenSkus = [];
                $seenIds = [];
                $seenBarcodes = [];
                $items = [];

                $valor = static function (array $fila, array $mapa, string $col): string {
                    if (!isset($mapa[$col])) {
                        return '';
                    }
                    return trim((string)($fila[$mapa[$col]] ?? ''));
                };

                for ($i = 1; $i < count($rows); $i++) {
                    $row = $rows[$i];
                    $r = $i + 1;

                    $idText = $valor($row, $map, 'id');
                    $nombre = $valor($row, $map, 'nombre');
                    $sku = $valor($row, $map, 'sku');
                    $umedidaText = $valor($row, $map, 'unidad_medida');
                    $unidadCompraText = $valor($row, $map, 'unidad_compra');
                    $categoriaText = $valor($row, $map, 'categoria');
                    $barcode = $valor($row, $map, 'barcode');
                    $barcodeTipoText = $valor($row, $map, 'barcode_tipo');
                    $tipoGestionText = $valor($row, $map, 'tipo_gestion');
                    $factorText = $valor($row, $map, 'factor_conversion');
                    $usaSerieText = $valor($row, $map, 'usa_serie');
                    $usaLoteText = $valor($row, $map, 'usa_lote');

                    $item = [
                        '_row' => $r,
                        'id_materia' => 0,
                        'id_text' => $idText,
                        'nombre' => $nombre,
                        'sku' => $sku,
                        'unidad_medida_text' => $umedidaText,
                        'unidad_compra_text' => $unidadCompraText,
                        'categoria_text' => $categoriaText,
                        'barcode' => $barcode,
                        'barcode_tipo' => $barcodeTipoText !== '' ? strtoupper($barcodeTipoText) : 'INTERNO',
                        'barcode_tipo_text' => $barcodeTipoText,
                        'tipo_gestion' => '',
                        'tipo_gestion_text' => $tipoGestionText,
                        'factor_text' => $factorText,
                        'factor_conversion' => 1.0,
                        'id_unidadmedida' => null,
                        'id_unidadcompra' => null,
                        'usa_serie' => self::boolDesdeImport($usaSerieText),
                        'usa_serie_text' => $usaSerieText,
                        'usa_lote' => self::boolDesdeImport($usaLoteText),
                        'usa_lote_text' => $usaLoteText,
                        'parametro_texto_1' => $valor($row, $map, 'parametro_texto_1'),
                        'parametro_numerico_1' => $valor($row, $map, 'parametro_numerico_1'),
                        'parametro_numerico_2' => $valor($row, $map, 'parametro_numerico_2'),
                        'presentacion' => $valor($row, $map, 'presentacion'),
                        'obs' => $valor($row, $map, 'obs'),
                        '_ficha_presente' => $fichaPresente,
                        '_existente' => false,
                        '_accion' => '',
                        '_error' => '',
                        '_error_type' => '',
                    ];

                    $filaErrores = [];

                    if ($nombre === '') {
                        $filaErrores[] = 'El nombre es obligatorio.';
                    }
                    if ($sku === '') {
                        $filaErrores[] = 'El SKU es obligatorio.';
                    } elseif (isset($seenSkus[$sku])) {
                        $filaErrores[] = "SKU duplicado en el archivo (fila {$seenSkus[$sku]}).";
                    } else {
                        $seenSkus[$sku] = $r;
                    }

                    // ID opcional: si existe en la base se actualiza; si no, se crea.
                    if ($idText !== '') {
                        if (!ctype_digit($idText)) {
                            $filaErrores[] = 'El id debe ser un número entero.';
                        } else {
                            $idMateria = (int)$idText;
                            if ($idMateria > 0) {
                                $item['id_materia'] = $idMateria;
                                if (isset($seenIds[$idMateria])) {
                                    $filaErrores[] = "ID de materia prima duplicado en el archivo (fila {$seenIds[$idMateria]}).";
                                } else {
                                    $seenIds[$idMateria] = $r;
                                }
                            }
                        }
                    }

                    $tiposBarcode = ['EAN', 'CODE39', 'CODE128', 'UPC', 'INTERNO'];
                    if ($barcodeTipoText !== '' && !in_array($item['barcode_tipo'], $tiposBarcode, true)) {
                        $filaErrores[] = 'Tipo de código de barras inválido: "' . $barcodeTipoText . '".';
                    }

                    if ($barcode !== '') {
                        if (isset($seenBarcodes[$barcode])) {
                            $filaErrores[] = "Código de barras duplicado en el archivo (fila {$seenBarcodes[$barcode]}).";
                        } else {
                            $seenBarcodes[$barcode] = $r;
                        }
                    }

                    $tipoGestion = Materiaprimaespecificacion::normalizarTipoGestion($tipoGestionText, '');
                    $item['tipo_gestion'] = $tipoGestion;
                    if ($tipoGestionText === '') {
                        $filaErrores[] = 'El tipo de gestión es obligatorio (UNIDAD, LINEAL, SUPERFICIE o GRANEL).';
                    } elseif (!in_array($tipoGestion, Materiaprimaespecificacion::TIPOS_GESTION, true)) {
                        $filaErrores[] = "Tipo de gestión inválido: \"{$tipoGestionText}\".";
                    }

                    $umId = null;
                    if ($umedidaText === '') {
                        $filaErrores[] = 'La unidad de medida es obligatoria.';
                    } else {
                        $umId = $umedidaMap[strtolower($umedidaText)] ?? null;
                        if ($umId === null) {
                            $filaErrores[] = "Unidad de medida no encontrada: \"{$umedidaText}\".";
                        }
                    }
                    $item['id_unidadmedida'] = $umId;

                    $ucId = null;
                    if ($unidadCompraText === '') {
                        $filaErrores[] = 'La unidad de compra es obligatoria.';
                    } else {
                        $ucId = $umedidaMap[strtolower($unidadCompraText)] ?? null;
                        if ($ucId === null) {
                            $filaErrores[] = "Unidad de compra no encontrada: \"{$unidadCompraText}\".";
                        }
                    }

                    if ($umId !== null && $ucId !== null) {
                        if ($umId === $ucId) {
                            // Misma unidad: se guarda como "sin conversion" (igual que el formulario).
                            $item['id_unidadcompra'] = null;
                            $item['factor_conversion'] = 1.0;
                            $item['factor_text'] = '1';
                        } else {
                            $item['id_unidadcompra'] = $ucId;
                            if ($factorText === '') {
                                $filaErrores[] = 'Falta factor_conversion: indicá cuántas unidades de medida entran en 1 unidad de compra.';
                            } else {
                                $factor = MateriaPrima::normalizarFactor($factorText);
                                if ($factor === null) {
                                    $filaErrores[] = 'El factor_conversion debe ser un número mayor a cero.';
                                } else {
                                    $item['factor_conversion'] = $factor;
                                }
                            }
                        }
                    }

                    if (!empty($item['usa_serie']) && $umId !== null && $ucId !== null && $umId !== $ucId) {
                        $filaErrores[] = 'Una materia prima con control de N° de Serie no puede tener una unidad de compra distinta a la unidad de medida.';
                    }

                    // Ficha tecnica: todos los campos son opcionales. Si no hay datos,
                    // no se crea la fila en materias_primas_especificaciones.
                    $numericosFicha = [
                        'parametro_numerico_1' => ['Parámetro numérico 1', 4],
                        'parametro_numerico_2' => ['Parámetro numérico 2', 4],
                        'presentacion'         => ['Presentación', 2],
                    ];
                    foreach ($numericosFicha as $campo => [$etiqueta, $decimales]) {
                        $raw = trim((string)$item[$campo]);
                        if ($raw === '') {
                            $item[$campo] = null;
                            continue;
                        }
                        $num = Materiaprimaespecificacion::normalizarNumero($raw, $decimales);
                        if ($num === null || $num < 0) {
                            $filaErrores[] = $etiqueta . ' debe ser un número mayor o igual a cero.';
                        } else {
                            $item[$campo] = $num;
                        }
                    }

                    $textoFicha = trim((string)$item['parametro_texto_1']);
                    $item['parametro_texto_1'] = $textoFicha !== '' ? $textoFicha : null;
                    if (mb_strlen($textoFicha) > 50) {
                        $filaErrores[] = 'El parámetro de texto no puede superar los 50 caracteres.';
                    }

                    $obsFicha = trim((string)$item['obs']);
                    $item['obs'] = $obsFicha !== '' ? $obsFicha : null;
                    if (mb_strlen($obsFicha) > 255) {
                        $filaErrores[] = 'Las observaciones no pueden superar los 255 caracteres.';
                    }

                    if (!empty($filaErrores)) {
                        $item['_error'] = implode(' ', $filaErrores);
                        $item['_error_type'] = 'validation';
                        $items[] = $item;
                        continue;
                    }

                    $catId = null;
                    if ($categoriaText !== '') {
                        $catId = $categoriasMap[strtolower($categoriaText)] ?? null;
                    }
                    $item['categoria'] = $catId;

                    $items[] = $item;
                }

                $itemsValidos = array_filter($items, fn($p) => empty($p['_error']));
                $allIds = array_values(array_unique(array_filter(
                    array_column($itemsValidos, 'id_materia'),
                    fn($id) => (int)$id > 0
                )));
                $allSkus = array_column($itemsValidos, 'sku');
                $allBarcodes = array_values(array_filter(array_column($itemsValidos, 'barcode'), fn($c) => $c !== ''));

                $existentesPorId = $this->mp->mapIdASku($allIds);
                $skuAId = $this->mp->mapSkuAId($allSkus);
                $barcodeAId = $this->mp->mapBarcodeAMateriaPrima($allBarcodes);

                foreach ($items as &$p) {
                    if (!empty($p['_error'])) {
                        continue;
                    }

                    $idMateria = (int)($p['id_materia'] ?? 0);
                    $p['_existente'] = $idMateria > 0 && isset($existentesPorId[$idMateria]);

                    if (isset($skuAId[$p['sku']])) {
                        $duenio = (int)$skuAId[$p['sku']];
                        if (!$p['_existente'] || $duenio !== $idMateria) {
                            $p['_error'] = 'El SKU ya existe en la base de datos (ID ' . $duenio . ').';
                            $p['_error_type'] = 'duplicate_db';
                            continue;
                        }
                    }

                    if (!empty($p['barcode']) && isset($barcodeAId[$p['barcode']])) {
                        $duenio = (int)$barcodeAId[$p['barcode']];
                        if (!$p['_existente'] || $duenio !== $idMateria) {
                            $p['_error'] = 'El código de barras "' . $p['barcode'] . '" ya está asignado a otra materia prima (ID ' . $duenio . ').';
                            $p['_error_type'] = 'duplicate_db';
                            continue;
                        }
                    }

                    $p['_accion'] = $p['_existente'] ? 'actualizar' : 'crear';
                }
                unset($p);

                $_SESSION['import_preview_mp'] = $items;

                $this->view('materias_primas/import', [
                    'title' => 'Importar Materias Primas',
                    'preview' => $items,
                    'csrf' => Csrf::generate(),
                ]);

            } catch (\Exception $e) {
                error_log('Error parseando Excel MP: ' . $e->getMessage());
                $_SESSION['error'] = 'Error al leer el archivo: ' . $e->getMessage();
                header('Location: ' . BASE_URL . '/materiasprimas/import');
                exit;
            }
            return;
        }

        // GET: show upload form
        $this->view('materias_primas/import', [
            'title' => 'Importar Materias Primas',
            'preview' => null,
            'csrf' => Csrf::generate(),
        ]);
    }

    /**
     * Exporta el ABM a XLSX para edicion masiva.
     * La hoja "Materias Primas" trae los datos actuales (con id) y las hojas
     * "Instrucciones" y "Listas" sirven de ayuda para completar el archivo.
     */
    public function exportar(): void
    {
        $inactivos = (($_GET['estado'] ?? '') === 'inactivos');
        $filas = $this->mp->datosParaExportar($inactivos);
        $unidades = $this->mp->umedidaMP();
        $categorias = $this->mp->categoriasMP();

        $columnas = [
            'id', 'nombre', 'sku', 'unidad_medida', 'unidad_compra', 'factor_conversion',
            'tipo_gestion', 'categoria', 'barcode', 'barcode_tipo',
            'parametro_texto_1', 'parametro_numerico_1', 'parametro_numerico_2',
            'presentacion', 'obs', 'usa_serie', 'usa_lote',
        ];
        $columnasTexto = [
            'id', 'nombre', 'sku', 'unidad_medida', 'unidad_compra', 'tipo_gestion',
            'categoria', 'barcode', 'barcode_tipo', 'parametro_texto_1', 'obs', 'usa_serie', 'usa_lote',
        ];
        $columnasNumericas = ['factor_conversion', 'parametro_numerico_1', 'parametro_numerico_2', 'presentacion'];
        $ultimaColumna = Coordinate::stringFromColumnIndex(count($columnas));

        $spreadsheet = new Spreadsheet();
        $hoja = $spreadsheet->getActiveSheet();
        $hoja->setTitle('Materias Primas');

        foreach ($columnas as $i => $columna) {
            $hoja->setCellValueExplicit(
                Coordinate::stringFromColumnIndex($i + 1) . '1',
                $columna,
                DataType::TYPE_STRING
            );
        }

        $fila = 2;
        foreach ($filas as $dato) {
            foreach ($columnas as $i => $columna) {
                $celda = Coordinate::stringFromColumnIndex($i + 1) . $fila;

                if ($columna === 'usa_serie' || $columna === 'usa_lote') {
                    $hoja->setCellValueExplicit($celda, !empty($dato[$columna]) ? 'SI' : 'NO', DataType::TYPE_STRING);
                } elseif (in_array($columna, $columnasTexto, true)) {
                    $hoja->setCellValueExplicit($celda, (string)($dato[$columna] ?? ''), DataType::TYPE_STRING);
                } elseif ($columna === 'factor_conversion') {
                    $valor = $dato[$columna] ?? null;
                    $hoja->setCellValue($celda, ($valor === null || $valor === '') ? 1.0 : (float)$valor);
                } else {
                    $valor = $dato[$columna] ?? null;
                    if ($valor !== null && $valor !== '') {
                        $hoja->setCellValue($celda, (float)$valor);
                    }
                }
            }
            $fila++;
        }

        $ultimaFila = max(1, count($filas) + 1);
        $hoja->getStyle('A1:' . $ultimaColumna . '1')->getFont()->setBold(true);
        $hoja->getStyle('A1:' . $ultimaColumna . '1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFD9E1F2');

        $anchos = [6, 35, 18, 14, 14, 12, 14, 20, 18, 12, 24, 16, 16, 12, 30, 10, 10];
        foreach ($anchos as $i => $ancho) {
            $hoja->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth($ancho);
        }

        if ($ultimaFila >= 2) {
            foreach ($columnasNumericas as $columna) {
                $idx = array_search($columna, $columnas, true);
                if ($idx === false) {
                    continue;
                }
                $letra = Coordinate::stringFromColumnIndex($idx + 1);
                $formato = $columna === 'presentacion' ? '#,##0.##' : '#,##0.####';
                $hoja->getStyle($letra . '2:' . $letra . $ultimaFila)->getNumberFormat()->setFormatCode($formato);
            }
            $hoja->setAutoFilter('A1:' . $ultimaColumna . $ultimaFila);
        }
        $hoja->freezePane('A2');

        $this->agregarHojaAyudaExportacion($spreadsheet, $columnas, $unidades, $categorias);

        $writer = new Xlsx($spreadsheet);
        $archivo = 'materias_primas_' . date('Ymd_His') . '.xlsx';

        $this->limpiarBuffersSalida();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $archivo . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        exit;
    }

    /**
     * Agrega las hojas "Instrucciones" y "Listas" al XLSX de exportacion.
     */
    private function agregarHojaAyudaExportacion(
        Spreadsheet $spreadsheet,
        array $columnas,
        array $unidades,
        array $categorias
    ): void {
        $ayuda = $spreadsheet->createSheet();
        $ayuda->setTitle('Instrucciones');

        $ayuda->setCellValueExplicit('A1', 'Carga y edición masiva de materias primas', DataType::TYPE_STRING);
        $ayuda->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $instrucciones = [
            '1. Completá o editá la hoja "Materias Primas". No cambies los nombres de las columnas.',
            '2. La columna id define la acción: si el id existe, se actualiza esa materia prima; si está vacía o no existe, se crea una nueva.',
            '3. Columnas obligatorias: nombre, sku, unidad_medida, unidad_compra y tipo_gestion.',
            '4. unidad_medida y unidad_compra deben coincidir con una unidad existente (ver hoja "Listas"). Si son iguales, factor_conversion puede quedar vacío o en 1.',
            '5. Si las unidades son distintas, factor_conversion indica cuántas unidades de medida entran en 1 unidad de compra (ej: 1000 para comprar en M y stockear en mm).',
            '6. tipo_gestion acepta UNIDAD, LINEAL, SUPERFICIE o GRANEL.',
            '7. usa_serie y usa_lote aceptan SI o NO. Si quedan vacíos se toman NO.',
            '8. Ficha técnica (opcional): parametro_texto_1, parametro_numerico_1, parametro_numerico_2, presentacion y obs. Si se dejan todos vacíos, la MP no tiene ficha técnica.',
            '9. barcode y barcode_tipo son opcionales. barcode_tipo acepta EAN, CODE39, CODE128, UPC o INTERNO.',
            '10. La hoja "Listas" muestra las unidades, categorías y tipos de gestión disponibles.',
            '11. Esta hoja es solo de ayuda: el importador lee la hoja "Materias Primas".',
        ];

        $filaAyuda = 3;
        foreach ($instrucciones as $texto) {
            $ayuda->setCellValueExplicit('A' . $filaAyuda, $texto, DataType::TYPE_STRING);
            $filaAyuda++;
        }

        $filaAyuda++;
        $ayuda->setCellValueExplicit('A' . $filaAyuda, 'Ejemplo de carga (no se importa desde esta hoja)', DataType::TYPE_STRING);
        $ayuda->getStyle('A' . $filaAyuda)->getFont()->setBold(true);
        $filaAyuda++;

        $filaEncabezadoEjemplo = $filaAyuda;
        foreach ($columnas as $i => $columna) {
            $ayuda->setCellValueExplicit(
                Coordinate::stringFromColumnIndex($i + 1) . $filaEncabezadoEjemplo,
                $columna,
                DataType::TYPE_STRING
            );
        }
        $rangoEncabezadoEjemplo = 'A' . $filaEncabezadoEjemplo . ':' . Coordinate::stringFromColumnIndex(count($columnas)) . $filaEncabezadoEjemplo;
        $ayuda->getStyle($rangoEncabezadoEjemplo)->getFont()->setBold(true);
        $ayuda->getStyle($rangoEncabezadoEjemplo)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE2EFDA');

        $ejemplos = [
            [
                'id' => '',
                'nombre' => 'Ejemplo caño redondo (alta)',
                'sku' => 'EJEMPLO-001',
                'unidad_medida' => 'mm',
                'unidad_compra' => 'M',
                'factor_conversion' => 1000,
                'tipo_gestion' => 'LINEAL',
                'categoria' => 'Metalmecanica',
                'barcode' => '',
                'barcode_tipo' => '',
                'parametro_texto_1' => 'Redondo',
                'parametro_numerico_1' => 12.7,
                'parametro_numerico_2' => 0.99,
                'presentacion' => 6000,
                'obs' => 'Fila de ejemplo: id vacío = se crea una MP nueva.',
                'usa_serie' => 'NO',
                'usa_lote' => 'NO',
            ],
            [
                'id' => '123',
                'nombre' => 'Ejemplo existente (edición)',
                'sku' => 'EJEMPLO-002',
                'unidad_medida' => 'Unidad',
                'unidad_compra' => 'Unidad',
                'factor_conversion' => 1,
                'tipo_gestion' => 'UNIDAD',
                'categoria' => '',
                'barcode' => '',
                'barcode_tipo' => '',
                'parametro_texto_1' => '',
                'parametro_numerico_1' => '',
                'parametro_numerico_2' => '',
                'presentacion' => '',
                'obs' => 'Fila de ejemplo: id existente = se actualiza esa MP.',
                'usa_serie' => 'NO',
                'usa_lote' => 'NO',
            ],
        ];

        $filaEjemplo = $filaEncabezadoEjemplo + 1;
        foreach ($ejemplos as $ejemplo) {
            foreach ($columnas as $i => $columna) {
                $celda = Coordinate::stringFromColumnIndex($i + 1) . $filaEjemplo;
                $valor = $ejemplo[$columna] ?? '';
                if (in_array($columna, ['factor_conversion', 'parametro_numerico_1', 'parametro_numerico_2', 'presentacion'], true)) {
                    if ($valor !== '') {
                        $ayuda->setCellValue($celda, (float)$valor);
                    }
                } else {
                    $ayuda->setCellValueExplicit($celda, (string)$valor, DataType::TYPE_STRING);
                }
            }
            $filaEjemplo++;
        }

        $ayuda->setCellValueExplicit(
            'A' . ($filaEjemplo + 1),
            'Para editar, reemplazá el 123 por un id real de la hoja "Materias Primas".',
            DataType::TYPE_STRING
        );
        $ayuda->getColumnDimension('A')->setWidth(120);

        $listas = $spreadsheet->createSheet();
        $listas->setTitle('Listas');
        $listas->setCellValueExplicit('A1', 'Unidad de medida', DataType::TYPE_STRING);
        $listas->setCellValueExplicit('B1', 'Categoría', DataType::TYPE_STRING);
        $listas->setCellValueExplicit('C1', 'Tipo de gestión', DataType::TYPE_STRING);
        $listas->getStyle('A1:C1')->getFont()->setBold(true);

        $tiposGestion = Materiaprimaespecificacion::TIPOS_GESTION;
        $maxFilas = max(count($unidades), count($categorias), count($tiposGestion));
        for ($i = 0; $i < $maxFilas; $i++) {
            $filaLista = $i + 2;
            if (isset($unidades[$i])) {
                $listas->setCellValueExplicit('A' . $filaLista, (string)$unidades[$i]['nombre'], DataType::TYPE_STRING);
            }
            if (isset($categorias[$i])) {
                $listas->setCellValueExplicit('B' . $filaLista, (string)$categorias[$i]['categoria_nombre'], DataType::TYPE_STRING);
            }
            if (isset($tiposGestion[$i])) {
                $listas->setCellValueExplicit('C' . $filaLista, $tiposGestion[$i], DataType::TYPE_STRING);
            }
        }
        $listas->getColumnDimension('A')->setWidth(22);
        $listas->getColumnDimension('B')->setWidth(28);
        $listas->getColumnDimension('C')->setWidth(18);
    }

    /**
     * Limpia buffers para que la descarga binaria no se mezcle con HTML.
     */
    private function limpiarBuffersSalida(): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    }

    public function search() // Busca materias primas por nombre para autocompletar
    {
        $q = trim($_GET['q'] ?? '');

        if (strlen($q) < 2) {
            echo json_encode([]);
            return;
        }

        $model = new MateriaPrima();
        echo json_encode($model->search($q));
    }

    public function update($id) // Actualiza datas de una materia prima
    {
        validarId($id, BASE_URL . '/materiasprimas');
        $item = $this->mp->find($id);
        $categorias=$this->mp->categoriasMP();
        $umedida=$this->mp->umedidaMP();
        if (!$item) {
            $_SESSION['error'] = "Materia Prima no encontrada.";
            header('Location: '.BASE_URL.'/materiasprimas');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if(!Csrf::validate($_POST['csrf_token'] ?? '')) {
                $_SESSION['error'] = "Token CSRF inválido. Por favor, inténtalo de nuevo.";
                error_log('CSRF token validation failed for MateriasprimasController::update. in ' . __FILE__ . ':' . __LINE__);
                header('Location: ' . BASE_URL . '/materiasprimas');
                exit;
            }

            $datos = $this->normalizarDatosPost($_POST);
            $errores = $this->validarDatosPost($datos, (int)$id);
            if (!empty($errores)) {
                $_SESSION['error'] = implode(' ', $errores);
                header('Location: ' . BASE_URL . '/materiasprimas/update/' . $id);
                exit;
            }

            // Manejar subida de imagen
            $imagen = null;
            if (!empty($_FILES['imagen_mp']['name'])) {
                $imagen = $this->uploadImagenMP();
            }

            $this->mp->update((int)$id, $datos, $imagen);
            header('Location: '.BASE_URL.'/materiasprimas');
            exit;
        }

        $this->view('materias_primas/edit', [
            'title'=>'Editar Materia Prima',
            'item'=>$item,
            'categorias'=>$categorias,
            'umedida'=>$umedida,
            'tiposGestion'=>Materiaprimaespecificacion::etiquetasTipoGestion()
        ]);
    }

    /**
     * Interpreta el valor de una columna booleana del importador (N° de serie).
     * Vacio o cualquier valor no afirmativo queda en false: el campo es opcional.
     */
    private static function boolDesdeImport(?string $valor): bool
    {
        $valor = mb_strtolower(trim((string)$valor));
        return in_array($valor, ['1', 'si', 'sí', 's', 'true', 'yes', 'y', 'x'], true);
    }

    /**
     * Normaliza los datos del formulario de MP (campos comunes y ficha tecnica).
     */
    private function normalizarDatosPost(array $post): array
    {
        $post['nombre'] = trim((string)($post['nombre'] ?? ''));
        $post['sku'] = trim((string)($post['sku'] ?? ''));
        $post['id_unidadmedida'] = (int)($post['id_unidadmedida'] ?? $post['unidad_medida'] ?? 0);
        $post['categoria'] = !empty($post['categoria']) ? (int)$post['categoria'] : null;
        $post['tipo_gestion'] = Materiaprimaespecificacion::normalizarTipoGestion($post['tipo_gestion'] ?? null);

        // Unidad de compra y factor canonico (unidades de stock por unidad de compra).
        // El formulario permite cargar la equivalencia en cualquiera de las dos direcciones.
        $unidadCompra = (int)($post['id_unidadcompra'] ?? 0);
        if ($unidadCompra <= 0 || $unidadCompra === $post['id_unidadmedida']) {
            $post['id_unidadcompra'] = null;
            $post['factor_conversion'] = 1;
        } else {
            $post['id_unidadcompra'] = $unidadCompra;
            $modo = ($post['factor_modo'] ?? 'compra_a_stock') === 'stock_a_compra'
                ? 'stock_a_compra'
                : 'compra_a_stock';
            $valor = MateriaPrima::normalizarFactor($post['factor_valor'] ?? null);
            if ($valor === null) {
                $post['factor_conversion'] = 0;
            } else {
                $factor = $modo === 'stock_a_compra' ? 1 / $valor : $valor;
                $post['factor_conversion'] = round($factor, 6);
            }
        }

        return $post;
    }

    /**
     * Valida los datos antes de guardar. Devuelve una lista de errores legibles.
     */
    private function validarDatosPost(array $datos, ?int $idExcluir = null): array
    {
        $errores = [];

        if ($datos['nombre'] === '') {
            $errores[] = 'El nombre es obligatorio.';
        } elseif (mb_strlen($datos['nombre']) > 150) {
            $errores[] = 'El nombre no puede superar los 150 caracteres.';
        }

        if ($datos['sku'] === '') {
            $errores[] = 'El SKU es obligatorio.';
        } elseif (mb_strlen($datos['sku']) > 100) {
            $errores[] = 'El SKU no puede superar los 100 caracteres.';
        } elseif ($this->mp->skuExiste($datos['sku'], $idExcluir)) {
            $errores[] = 'Ya existe una materia prima con ese SKU.';
        }

        if ($datos['id_unidadmedida'] <= 0) {
            $errores[] = 'La unidad de medida es obligatoria.';
        }

        if (!in_array($datos['tipo_gestion'], Materiaprimaespecificacion::TIPOS_GESTION, true)) {
            $errores[] = 'El tipo de gestión seleccionado no es válido.';
        }

        if (!empty($datos['id_unidadcompra']) && (float)($datos['factor_conversion'] ?? 0) <= 0) {
            $errores[] = 'La equivalencia de compra debe ser un número mayor a cero.';
        }

        if (!empty($datos['usa_serie']) && !empty($datos['id_unidadcompra'])) {
            $errores[] = 'Una materia prima con control de N° de serie no puede tener una unidad de compra distinta a la unidad de medida.';
        }

        $numericos = [
            'parametro_numerico_1' => 'Parámetro numérico 1',
            'parametro_numerico_2' => 'Parámetro numérico 2',
            'presentacion'         => 'Presentación',
        ];
        foreach ($numericos as $campo => $etiqueta) {
            $raw = trim((string)($datos[$campo] ?? ''));
            if ($raw === '') {
                continue;
            }
            $raw = str_replace(',', '.', $raw);
            if (!is_numeric($raw) || (float)$raw < 0) {
                $errores[] = $etiqueta . ' debe ser un número mayor o igual a cero.';
            }
        }

        if (mb_strlen(trim((string)($datos['parametro_texto_1'] ?? ''))) > 50) {
            $errores[] = 'El parámetro de texto no puede superar los 50 caracteres.';
        }
        if (mb_strlen(trim((string)($datos['obs'] ?? ''))) > 255) {
            $errores[] = 'Las observaciones no pueden superar los 255 caracteres.';
        }

        return $errores;
    }

    private function uploadImagenMP(): ?string
    {
        if (empty($_FILES['imagen_mp']['name'])) {
            return null;
        }
        
        // Validar extensión
        $ext = strtolower(pathinfo($_FILES['imagen_mp']['name'], PATHINFO_EXTENSION));
        $permitidas = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (!in_array($ext, $permitidas)) {
            $_SESSION['error'] = 'Tipo de archivo no permitido. Solo imágenes.';
            error_log('Tipo de archivo no permitido: ' . $ext.' - '.__FILE__.':'.__LINE__);
            return null;
        }
        
        // Validar tamaño (ej: 5MB máximo)
        if ($_FILES['imagen_mp']['size'] > 5 * 1024 * 1024) {
            $_SESSION['error'] = 'El archivo es demasiado grande. Máximo 5MB.';
            error_log('Archivo demasiado grande: ' . $_FILES['imagen_mp']['size'].' bytes - '.__FILE__.':'.__LINE__);
            return null;
        }
        
        // Validar MIME real (usando finfo)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($_FILES['imagen_mp']['tmp_name']);
        $mimesPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
        
        if (!in_array($mime, $mimesPermitidos)) {
            $_SESSION['error'] = 'El archivo no es una imagen válida.';
            error_log('Archivo con MIME no permitido: ' . $mime.' - '.__FILE__.':'.__LINE__);
            return null;
        }
        
        // Guardar en directorio del tenant
        $uploadDir = empresaUploadPath('materiasprimas');
        $name = uniqid() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $path = $uploadDir . '/' . $name;
        
        if (move_uploaded_file($_FILES['imagen_mp']['tmp_name'], $path)) {
            return $name;
        }
        $_SESSION['error'] = 'Error al subir la imagen.';
        error_log('Error moving uploaded file: ' . $_FILES['imagen_mp']['error']);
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

        $uploadDir = empresaUploadPath('materiasprimas');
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
    public function stockdata($id){
        validarId($id, BASE_URL . '/materiasprimas');
         if (!$this->mp->find($id)) {
            $_SESSION['error'] = "Materia Prima no encontrada.";
            error_log('Materia Prima no encontrada en MateriasprimasController::stockdata con ID: ' . $id . ' in ' . __FILE__ . ':' . __LINE__);
            header('Location: '.BASE_URL.'/materiasprimas');
            exit;
        }
        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            if(!Csrf::validate($_POST['csrf_token'])) {
                $_SESSION['error'] = "Token CSRF inválido. Por favor, inténtalo de nuevo.";
                error_log('CSRF token validation failed for MateriasprimasController::stockdata POST. Provided token: ' . $_POST['csrf_token'] . ' in ' . __FILE__ . ':' . __LINE__);
                header('Location: ' . BASE_URL . '/materiasprimas');
                exit;
            }
            if( //validaciones para prhibir valor de stock incorrectos
                $_POST['stock_minimo'] < 0 || $_POST['stock_critico'] < 0 || $_POST['stock_maximo'] < 0 ||
                ($_POST['stock_minimo'] > $_POST['stock_maximo']) ||
                ($_POST['stock_critico'] > $_POST['stock_maximo']) ||
                ($_POST['stock_critico'] > $_POST['stock_minimo'])){
                $_SESSION['error'] = 'Los valores de stock no pueden ser negativos. Tampoco el stock mínimo puede ser mayor que el máximo, ni el stock crítico puede ser mayor que el máximo o menor que el mínimo.';
                header('Location: ' . BASE_URL . '/materiasprimas/stockdata/' . $id);
                exit;

            }
            $this->mp->paramStocks($id, $_POST);
            exit;
            $cantidad = floatval($_POST['cantidad']);
            $this->mp->updateStock($id, $cantidad);
            header('Location: ' . BASE_URL . '/materiasprimas');
            exit;
        }
        $mp=$this->mp->find($id);
        $stockmovements = $this->mp->stockByProductoId_movstock($id);
        if (!$mp) {
            $_SESSION['error'] = "Materia Prima no encontrada.";
            header('Location: '.BASE_URL.'/materiasprimas');
            exit;
        }
        $this->view('materias_primas/stockdata', [
            'title'=>'Actualizar Stock - '.$mp['nombre'],
            'item'=>$mp,
            'stockmovements'=>$stockmovements,
            'csrf' => Csrf::generate()
        ]);
    }

    public function updatebarcode($id){ //muestra los codigos y los actualizo
        if (!filter_var($id, FILTER_VALIDATE_INT)) {
            $_SESSION['error'] = "ID inválido.";
            header('Location: ' . BASE_URL . '/materiasprimas');
            exit;
        }
        $mp = $this->mp->find($id);
        if (!$mp) {
            $_SESSION['error'] = "Materia Prima no encontrada.";
            header('Location: '.BASE_URL.'/materiasprimas');
            exit;
        }
        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            if(!Csrf::validate($_POST['csrf_token'])) {
                $_SESSION['error'] = "Token CSRF inválido. Por favor, inténtalo de nuevo.";
                error_log('CSRF token validation failed for MateriasprimasController::updatebarcode POST. Provided token: ' . $_POST['csrf_token'] . ' in ' . __FILE__ . ':' . __LINE__);
                header('Location: ' . BASE_URL . '/materiasprimas/updatebarcode/' . $id);
                exit;
            }
            $ids = $_POST['ids'] ?? [];
            $codigos = $_POST['codigos'] ?? [];
            $tipos = $_POST['tipos'] ?? [];
            foreach ($ids as $index => $id_codigo) {
                if(isset($codigos[$index]) && isset($tipos[$index])) {
                    $this->mp->updateBarcodes($id_codigo, $codigos[$index], $tipos[$index]);
                }
            }
            header('Location: ' . BASE_URL . '/materiasprimas/updatebarcode/' . $id);
            exit;
        }
        $barcodes = $this->mp->getBarcodesByMPId($id);
        $this->view('materias_primas/formeditbarcode', [
            'title' => 'Editar Códigos de Barra - ' . $mp['nombre'],
            'materia' => $mp,
            'barcodes' => $barcodes
        ]);
    }

    public function newbarcode($id){ //dentro de la vista update tengo el boton para cargar uno nuevo
        if (!filter_var($id, FILTER_VALIDATE_INT)) {
            $_SESSION['error'] = "ID inválido.";
            header('Location: ' . BASE_URL . '/materiasprimas');
            exit;
        }
        $mp = $this->mp->find($id);
        if (!$mp) {
            $_SESSION['error'] = "Materia Prima no encontrada.";
            header('Location: '.BASE_URL.'/materiasprimas');
            exit;
        }
        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            if(!Csrf::validate($_POST['csrf_token'])) {
                $_SESSION['error'] = "Token CSRF inválido. Por favor, inténtalo de nuevo.";
                error_log('CSRF token validation failed for MateriasprimasController::newbarcode POST. Provided token: ' . $_POST['csrf_token'] . ' in ' . __FILE__ . ':' . __LINE__);
                header('Location: ' . BASE_URL . '/materiasprimas');
                exit;
            }
            $codigo = $_POST['codigo'] ?? null;
            $tipo = $_POST['tipo'] ?? null;
            if(empty($codigo) || empty($tipo)) {
                $_SESSION['error'] = "Código y tipo son campos obligatorios.";
                header('Location: ' . BASE_URL . '/materiasprimas/newbarcode/' . $id);
                exit;
            }
            $this->mp->addBarcode($id, $codigo, $tipo);
            header('Location: ' . BASE_URL . '/materiasprimas/updatebarcode/' . $id);
            exit;
        }
        $this->view('materias_primas/formnewbarcode', [
            'title' => 'Agregar Código de Barra - ' . $mp['nombre'],
            'materia' => $mp
        ]);
    }
}