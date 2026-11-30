<?php
$base = defined('BASE_URL') ? BASE_URL : '/';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Error interno</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: #f8fafc; color: #1e293b; display: grid; place-items: center; min-height: 100vh; margin: 0; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 32px; max-width: 480px; box-shadow: 0 10px 30px rgba(15, 23, 42, .08); }
        h1 { margin: 0 0 12px; font-size: 22px; }
        p { color: #475569; line-height: 1.5; }
        a { display: inline-block; margin-top: 12px; color: #1d4ed8; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Ocurrió un error interno</h1>
        <p>El problema quedó registrado. Intentá de nuevo en unos minutos o contactá al administrador.</p>
        <a href="<?= htmlspecialchars($base) ?>">Volver al inicio</a>
    </div>
</body>
</html>
