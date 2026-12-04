<?php

require_once BASE_PATH.'/app/core/Controller.php';
require_once BASE_PATH.'/app/models/Stock.php';
require_once BASE_PATH.'/app/models/Deposito.php';
require_once BASE_PATH.'/app/models/Materiaprima.php';

class StockController extends Controller
{
    private Stock $model;

    public function __construct()
    {
        $this->model = new Stock();
    }

    public function index()
    {
        $this->view('stock/index');
    }

    public function productos()
    {
        $depositoId = !empty($_GET['deposito_id']) ? (int)$_GET['deposito_id'] : null;
        $buscar = trim((string)($_GET['q'] ?? ''));
        $verTodos = ($_GET['ver_todos'] ?? '') === '1';
        $stock = $this->model->stockProductos($depositoId, $buscar, $verTodos);

        $this->view('stock/productos', [
            'stock' => $stock,
            'depositos' => (new Deposito())->all(),
            'deposito_id' => $depositoId,
            'buscar' => $buscar,
            'ver_todos' => $verTodos
        ]);
    }

    public function materiasprimas()
    {
        $depositoId = !empty($_GET['deposito_id']) ? (int)$_GET['deposito_id'] : null;
        $buscar = trim((string)($_GET['q'] ?? ''));
        $verTodos = ($_GET['ver_todos'] ?? '') === '1';
        $stock = $this->model->stockMateriasPrimas($depositoId, $buscar, $verTodos);
        $depositoModel = new Deposito();
        $deposito = $depositoId ? $depositoModel->find($depositoId) : null;

        $this->view('stock/materiasprimas', [
            'stock' => $stock,
            'depositos' => $depositoModel->all(),
            'deposito_id' => $depositoId,
            'deposito' => $deposito,
            'buscar' => $buscar,
            'ver_todos' => $verTodos
        ]);
    }
}