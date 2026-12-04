<h1>Ajuste de Stock – Producto</h1>

<form method="post" id="form-ajuste-producto">
    <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
    <div class="row">
        <div class="col-6">
            <label>Producto</label>
            <input type="text" id="buscador-producto" class="form-control" autocomplete="off" required>
            <input type="hidden" name="producto_id" id="producto_id">

            <div id="resultados-producto"
                class="list-group position-absolute w-100"
                style="z-index:1000; display:none;">
            </div>
        </div>
        <div class="col-6">
            <label>Tipo</label>
            <select name="tipo" class="form-control" required>
                <option value="ENTRADA">Entrada</option>
                <option value="SALIDA">Salida</option>
            </select>
        </div>
    </div>
    <div class="row">
        <div class="col-4">
            <label class="mt-3">Cantidad</label>
            <input type="number" name="cantidad" class="form-control" step="0.01" required>
        </div>
        <div class="col-4">
            <label class="mt-3">Depósito</label>
            <select name="deposito_id" class="form-control">
                <option value="">Sin depósito</option>
                <?php foreach ($depositos as $d): ?>
                <option value="<?= e($d['id']) ?>"><?= htmlspecialchars($d['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-4">
            <label class="mt-3">Lote</label>
            <input type="text" name="codigo_lote" class="form-control" placeholder="N° de lote">
            <div class="form-text">Obligatorio para artículos que controlan lote. Los artículos con N° de serie se ajustan desde recepción, remito o producción.</div>
        </div>
    </div>
    <div class="row">
        <div class="col-4">
            <label class="mt-3">Motivo del ajuste</label>
            <input type="text" name="motivo" class="form-control" maxlength="40" required placeholder="Ej: Diferencia inventario, rotura, conteo físico">
        </div>
        <div class="col-4">
            <label class="mt-3">Observaciones</label>
            <textarea name="observaciones" class="form-control"></textarea>
        </div>
    </div>
    <br>
    <button class="btn btn-success">Guardar</button>
    <a href="<?= BASE_URL ?>/ajustesstock" class="btn btn-secondary">Cancelar</a>
</form>

<script>
/* ===============================
   BUSCADOR REUTILIZABLE
================================ */
let seleccionado = null;

function initBuscador(inputId, resultadosId, endpoint) {
    const input = document.getElementById(inputId);
    const resultados = document.getElementById(resultadosId);

    input.addEventListener('input', () => {
        const q = input.value.trim();

        if (q.length < 2) {
            resultados.style.display = 'none';
            return;
        }

        fetch(endpoint + encodeURIComponent(q))
            .then(r => r.json())
            .then(data => {
                resultados.innerHTML = '';

                if (!data.length) {
                    resultados.style.display = 'none';
                    return;
                }

                data.forEach(item => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'list-group-item list-group-item-action';
                    btn.textContent = `${item.sku} - ${item.nombre}`
                            + (item.usa_serie ? ' [SERIE]' : '')
                            + (item.usa_lote ? ' [LOTE]' : '');

                    btn.onclick = () => {
                        seleccionado = item;
                        input.value = btn.textContent;
                        resultados.style.display = 'none';
                    };

                    resultados.appendChild(btn);
                });

                resultados.style.display = 'block';
            });
    });

    document.addEventListener('click', e => {
        if (!resultados.contains(e.target) && e.target !== input) {
            resultados.style.display = 'none';
        }
    });
}

initBuscador(
    'buscador-producto',
    'resultados-producto',
    '<?= BASE_URL ?>/productos/search?q='
);

document.getElementById('form-ajuste-producto').addEventListener('submit', e => {
    if (!seleccionado) {
        e.preventDefault();
        alert('Debe seleccionar un producto válido');
        return;
    }
    document.getElementById('producto_id').value = seleccionado.id;
});
</script>