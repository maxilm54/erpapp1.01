<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<style>
    body { font-family: Arial, Helvetica, sans-serif; color: #222; font-size: 14px; }
    .caja { max-width: 720px; margin: 0 auto; border: 1px solid #d0d7de; border-radius: 6px; overflow: hidden; }
    .cabecera { background: #1a3a5c; color: #fff; padding: 18px 22px; }
    .cabecera h2 { margin: 0; font-size: 20px; }
    .contenido { padding: 20px 22px; }
    .datos { margin-bottom: 16px; }
    .datos p { margin: 4px 0; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { background: #eef2f6; text-align: left; padding: 7px; font-size: 12px; border-bottom: 1px solid #c0c8d0; }
    td { padding: 7px; border-bottom: 1px solid #e5e5e5; font-size: 12px; }
    .footer { margin-top: 18px; font-size: 11px; color: #777; }
</style>
</head>
<body>
<div class="caja">
    <div class="cabecera">
        <h2><?= htmlspecialchars((string)($empresa_nombre ?? '')) ?></h2>
        <div>Orden de Compra N° <?= (int)($numero ?? 0) ?></div>
    </div>
    <div class="contenido">
        <div class="datos">
            <p><strong>Proveedor:</strong> <?= htmlspecialchars((string)($proveedor_nombre ?? $cliente_nombre ?? '')) ?></p>
            <p><strong>Fecha:</strong> <?= htmlspecialchars((string)($fecha ?? '')) ?></p>
            <p><strong>Entrega comprometida:</strong> <?= htmlspecialchars((string)($fecha_entrega ?? '-')) ?></p>
        </div>

        <p>Adjuntamos la orden de compra en PDF. El detalle resumido es:</p>

        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Cantidad</th>
                    <th>Precio unit.</th>
                    <th>IVA</th>
                    <th>Subtotal</th>
                    <th>IVA $</th>
                </tr>
            </thead>
            <tbody>
                <?= $detalle_tabla ?? '' ?>
            </tbody>
        </table>

        <div class="footer">
            Este mensaje fue generado automáticamente por el sistema.
        </div>
    </div>
</div>
</body>
</html>
