<?php

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once BASE_PATH . '/app/core/Controller.php';
require_once BASE_PATH . '/app/models/ListaPrecio.php';
require_once BASE_PATH . '/app/models/Configuracion.php';

/**
 * ABM de listas de precios de venta.
 * La lista base refleja productos.precio_venta y siempre existe.
 */
class ListaspreciosController extends Controller
{
    private ListaPrecio $lista;

    public function __construct()
    {
        $this->lista = new ListaPrecio();
    }

    public function index(): void
    {
        $this->lista->asegurarBase();

        $this->view('listas_precios/index', [
            'title' => 'Listas de precios',
            'items' => $this->lista->all(),
            'usarListasPrecios' => (new Configuracion())->activa('usar_listas_precios', false),
        ]);
    }

    public function create(): void
    {
        $this->view('listas_precios/form', [
            'title' => 'Nueva lista de precios',
            'lista' => null,
        ]);
    }

    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/listasprecios/create');
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
            header('Location: ' . BASE_URL . '/listasprecios/create');
            exit;
        }

        try {
            $id = $this->lista->crear(
                (string)($_POST['nombre'] ?? ''),
                (float)($_POST['porcentaje'] ?? 0),
                (int)($_SESSION['user_id'] ?? 0)
            );
            $_SESSION['success'] = 'Lista de precios creada con el precio actual de los productos.';
            header('Location: ' . BASE_URL . '/listasprecios/edit/' . $id);
            exit;
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            header('Location: ' . BASE_URL . '/listasprecios/create');
            exit;
        }
    }

    public function edit($id): void
    {
        validarId($id, BASE_URL . '/listasprecios');

        $lista = $this->lista->find((int)$id);
        if (!$lista) {
            $_SESSION['error'] = 'Lista de precios no encontrada.';
            header('Location: ' . BASE_URL . '/listasprecios');
            exit;
        }

        $this->view('listas_precios/edit', [
            'title' => 'Editar lista de precios',
            'lista' => $lista,
            'productos' => $this->lista->productosConPrecio((int)$id),
        ]);
    }

    public function update($id): void
    {
        validarId($id, BASE_URL . '/listasprecios');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/listasprecios/edit/' . (int)$id);
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
            header('Location: ' . BASE_URL . '/listasprecios/edit/' . (int)$id);
            exit;
        }

        try {
            $this->lista->actualizarNombre((int)$id, (string)($_POST['nombre'] ?? ''));
            $n = $this->lista->guardarPrecios((int)$id, (array)($_POST['precios'] ?? []));
            $_SESSION['success'] = "Lista de precios actualizada. Se guardaron {$n} precio(s).";
            header('Location: ' . BASE_URL . '/listasprecios/edit/' . (int)$id);
            exit;
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            header('Location: ' . BASE_URL . '/listasprecios/edit/' . (int)$id);
            exit;
        }
    }

    /**
     * Exporta la matriz SKU / Producto / Precio a XLSX para edicion masiva.
     */
    public function exportarXlsx($id): void
    {
        validarId($id, BASE_URL . '/listasprecios');

        $lista = $this->lista->find((int)$id);
        if (!$lista) {
            $_SESSION['error'] = 'Lista de precios no encontrada.';
            header('Location: ' . BASE_URL . '/listasprecios');
            exit;
        }

        $productos = $this->lista->productosConPrecio((int)$id);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Lista de precios');

        $sheet->setCellValueExplicit('A1', 'SKU', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('B1', 'Producto', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('C1', 'Precio', DataType::TYPE_STRING);
        $sheet->getStyle('A1:C1')->getFont()->setBold(true);

        $fila = 2;
        foreach ($productos as $producto) {
            $sheet->setCellValueExplicit('A' . $fila, (string)$producto['sku'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('B' . $fila, (string)$producto['nombre'], DataType::TYPE_STRING);
            $sheet->setCellValue('C' . $fila, (float)$producto['precio']);
            $fila++;
        }

        $ultimaFila = max(2, $fila - 1);
        $sheet->getStyle('C2:C' . $ultimaFila)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getColumnDimension('A')->setWidth(22);
        $sheet->getColumnDimension('B')->setWidth(55);
        $sheet->getColumnDimension('C')->setWidth(18);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:C' . $ultimaFila);

        $writer = new Xlsx($spreadsheet);
        $archivo = $this->nombreArchivo($lista['nombre'], 'lista_precios') . '.xlsx';

        $this->limpiarBuffersSalida();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $archivo . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
        exit;
    }

    /**
     * Exporta la lista actual a PDF (para enviar o imprimir).
     */
    public function exportarPdf($id): void
    {
        validarId($id, BASE_URL . '/listasprecios');

        $lista = $this->lista->find((int)$id);
        if (!$lista) {
            $_SESSION['error'] = 'Lista de precios no encontrada.';
            header('Location: ' . BASE_URL . '/listasprecios');
            exit;
        }

        $productos = $this->lista->productosConPrecio((int)$id);
        $empresaNombre = Auth::getTenantName();
        $fecha = date('d/m/Y H:i');

        ob_start();
        require BASE_PATH . '/app/views/pdf/lista_precios.php';
        $html = ob_get_clean();

        $options = new \Dompdf\Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', true);

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $archivo = $this->nombreArchivo($lista['nombre'], 'lista_precios') . '.pdf';

        $this->limpiarBuffersSalida();
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $archivo . '"');
        echo $dompdf->output();
        exit;
    }

    /**
     * Importa precios desde el XLSX exportado (columnas SKU y Precio).
     * Solo actualiza los productos activos cuyo SKU aparece en el archivo.
     */
    public function importar($id): void
    {
        validarId($id, BASE_URL . '/listasprecios');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/listasprecios/edit/' . (int)$id);
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
            header('Location: ' . BASE_URL . '/listasprecios/edit/' . (int)$id);
            exit;
        }

        $lista = $this->lista->find((int)$id);
        if (!$lista) {
            $_SESSION['error'] = 'Lista de precios no encontrada.';
            header('Location: ' . BASE_URL . '/listasprecios');
            exit;
        }

        if (empty($_FILES['archivo']['name'])) {
            $_SESSION['error'] = 'Debe seleccionar un archivo .xlsx.';
            header('Location: ' . BASE_URL . '/listasprecios/edit/' . (int)$id);
            exit;
        }

        $extension = strtolower(pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION));
        if ($extension !== 'xlsx') {
            $_SESSION['error'] = 'Solo se permiten archivos .xlsx.';
            header('Location: ' . BASE_URL . '/listasprecios/edit/' . (int)$id);
            exit;
        }

        if (($_FILES['archivo']['size'] ?? 0) > 10 * 1024 * 1024) {
            $_SESSION['error'] = 'El archivo no puede superar 10 MB.';
            header('Location: ' . BASE_URL . '/listasprecios/edit/' . (int)$id);
            exit;
        }

        try {
            $spreadsheet = IOFactory::load($_FILES['archivo']['tmp_name']);
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
            $spreadsheet->disconnectWorksheets();
        } catch (Throwable $e) {
            error_log('[ListaPrecios] Error leyendo XLSX: ' . $e->getMessage());
            $_SESSION['error'] = 'No se pudo leer el archivo: ' . $e->getMessage();
            header('Location: ' . BASE_URL . '/listasprecios/edit/' . (int)$id);
            exit;
        }

        if (count($rows) < 2) {
            $_SESSION['error'] = 'El archivo no contiene datos para importar.';
            header('Location: ' . BASE_URL . '/listasprecios/edit/' . (int)$id);
            exit;
        }

        $header = array_map(
            fn($h) => mb_strtolower(trim((string)$h)),
            $rows[0]
        );
        $skuIdx = array_search('sku', $header, true);
        $precioIdx = array_search('precio', $header, true);

        if ($skuIdx === false || $precioIdx === false) {
            $_SESSION['error'] = 'El archivo debe tener las columnas SKU y Precio.';
            header('Location: ' . BASE_URL . '/listasprecios/edit/' . (int)$id);
            exit;
        }

        // Mapa SKU => producto activo de la lista
        $productoPorSku = [];
        foreach ($this->lista->productosConPrecio((int)$id) as $producto) {
            $sku = mb_strtoupper(trim((string)$producto['sku']));
            if ($sku !== '') {
                $productoPorSku[$sku] = (int)$producto['id'];
            }
        }

        $precios = [];
        $errores = [];

        for ($i = 1; $i < count($rows); $i++) {
            $sku = mb_strtoupper(trim((string)($rows[$i][$skuIdx] ?? '')));
            if ($sku === '') {
                continue;
            }

            $precio = $this->normalizarPrecio($rows[$i][$precioIdx] ?? null);

            if (!isset($productoPorSku[$sku])) {
                $errores[] = 'Fila ' . ($i + 1) . ': SKU ' . $sku . ' no existe en los productos activos';
                continue;
            }
            if ($precio === null || $precio < 0) {
                $errores[] = 'Fila ' . ($i + 1) . ': precio inválido';
                continue;
            }

            $precios[$productoPorSku[$sku]] = $precio;
        }

        if (empty($precios)) {
            $_SESSION['error'] = 'No se encontraron precios válidos para importar.'
                . (!empty($errores) ? ' ' . implode(' | ', array_slice($errores, 0, 5)) : '');
            header('Location: ' . BASE_URL . '/listasprecios/edit/' . (int)$id);
            exit;
        }

        try {
            $n = $this->lista->guardarPrecios((int)$id, $precios);
            $mensaje = "Importación completa: {$n} precio(s) actualizados.";
            if (!empty($errores)) {
                $mensaje .= ' ' . count($errores) . ' fila(s) con problemas: '
                    . implode(' | ', array_slice($errores, 0, 5))
                    . (count($errores) > 5 ? '...' : '');
            }
            $_SESSION['success'] = $mensaje;
        } catch (Exception $e) {
            $_SESSION['error'] = 'Error al importar los precios: ' . $e->getMessage();
        }

        header('Location: ' . BASE_URL . '/listasprecios/edit/' . (int)$id);
        exit;
    }

    public function delete($id): void
    {
        validarId($id, BASE_URL . '/listasprecios');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error'] = 'Acción inválida. Para eliminar use el botón de la lista.';
            header('Location: ' . BASE_URL . '/listasprecios');
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
            header('Location: ' . BASE_URL . '/listasprecios');
            exit;
        }

        try {
            if ($this->lista->eliminar((int)$id)) {
                $_SESSION['success'] = 'Lista de precios dada de baja.';
            } else {
                $_SESSION['error'] = 'No se pudo dar de baja la lista de precios.';
            }
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }

        header('Location: ' . BASE_URL . '/listasprecios');
        exit;
    }

    /**
     * Convierte el valor de una celda de precio a float, aceptando numeros de
     * Excel y textos con formato argentino (1.234,56) o internacional (1,234.56).
     */
    private function normalizarPrecio($valor): ?float
    {
        if ($valor === null) {
            return null;
        }
        if (is_int($valor) || is_float($valor)) {
            return round((float)$valor, 2);
        }

        $texto = trim((string)$valor);
        if ($texto === '') {
            return null;
        }

        $texto = str_replace(['$', ' ', "\xC2\xA0", "\t"], '', $texto);

        $ultimaComa = strrpos($texto, ',');
        $ultimoPunto = strrpos($texto, '.');

        if ($ultimaComa !== false && $ultimoPunto !== false) {
            if ($ultimaComa > $ultimoPunto) {
                // 1.234,56 => coma decimal
                $texto = str_replace('.', '', $texto);
                $texto = str_replace(',', '.', $texto);
            } else {
                // 1,234.56 => punto decimal
                $texto = str_replace(',', '', $texto);
            }
        } elseif ($ultimaComa !== false) {
            // Solo coma: 1234,56
            $texto = str_replace('.', '', $texto);
            $texto = str_replace(',', '.', $texto);
        } elseif (substr_count($texto, '.') > 1) {
            // Varios puntos sin coma: el ultimo es decimal
            $pos = strrpos($texto, '.');
            $texto = str_replace('.', '', substr($texto, 0, $pos))
                . '.' . substr($texto, $pos + 1);
        }

        if (!is_numeric($texto)) {
            return null;
        }

        return round((float)$texto, 2);
    }

    /**
     * Nombre de archivo seguro para las descargas (sin acentos ni espacios).
     */
    private function nombreArchivo(string $nombre, string $fallback): string
    {
        $nombre = trim($nombre);
        if ($nombre === '') {
            return $fallback;
        }

        $ascii = function_exists('iconv')
            ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nombre)
            : false;
        if ($ascii !== false) {
            $nombre = $ascii;
        }

        $nombre = preg_replace('/[^A-Za-z0-9_-]+/', '_', $nombre) ?? '';
        $nombre = trim($nombre, '_');

        return $nombre !== '' ? $nombre : $fallback;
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
}
