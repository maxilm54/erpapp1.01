<h1>Registrar Pago</h1>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
    <label>Cliente</label>
    <select name="clienteId" class="form-control" required>
        <?php foreach ($clientes as $c): ?>
            <option value="<?= e($c['id']) ?>">
                <?= e($c['razon_social']) ?>
            </option>
        <?php endforeach ?>
    </select>

    <br>
    <button class="btn btn-primary">Continuar</button>
</form>