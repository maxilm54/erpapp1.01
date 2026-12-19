<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= $title ?? APP_NAME ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/jpg" href="<?= BASE_URL ?>/logoempresa.jpg?v=<?= time() ?>">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <!-- Sweet alert -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- css global -->
    <link href="<?= BASE_URL ?>/assets/css/app.css?v=<?= time() ?>" rel="stylesheet">
    <!-- charts js -->
     <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
<nav class="navbar navbar-expand-lg navbar-dark" style="background: #14194a;">
<div class="container-fluid">


<?php if (Auth::hasTenant()): ?>
<span class="navbar-text text-light me-3 d-none d-md-inline-block">
    <a href="<?= BASE_URL ?>" class="text-light text-decoration-none">
    <?php
    $headerLogoPath = empresaLogoPath();
    $headerEmpresa = config('empresa');
    if ($headerLogoPath && file_exists($headerLogoPath) && !empty($headerEmpresa['logo'])):
    ?>
        <img src="<?= e($headerEmpresa['logo']) ?>"
             alt="Logo" style="height: 30px; margin-right: 5px; vertical-align: middle;">
    <?php else: ?>
        <i class="bi bi-building"></i>
    <?php endif; ?>
    <?= htmlspecialchars(Auth::getTenantName()) ?>
    </a>
</span>
<?php endif; ?>

<button class="navbar-toggler" type="button"
 data-bs-toggle="collapse" data-bs-target="#menu">
 <span class="navbar-toggler-icon"></span>
</button>

<div class="collapse navbar-collapse" id="menu">
<ul class="navbar-nav me-auto">

<?php require __DIR__ . '/menu.php'; ?>

<ul class="navbar-nav">
<?php if (Auth::check()): ?>
<?php if (Auth::hasTenant()): ?>
<?php if (Access::puede('cotizaciones.ver')): ?>
<!-- Cotizacion del dolar (MonedAPI) -->
<li class="nav-item d-none d-lg-block">
    <a class="nav-link" href="<?= BASE_URL ?>/cotizaciones" id="cotizacionHeader" title="Cotizacion del dolar">
        <i class="bi bi-currency-dollar"></i>
        <span id="cotizacionHeaderValor" class="small">USD ...</span>
    </a>
</li>
<?php endif; ?>
<!-- Campana de notificaciones (badge + centro en Mi Perfil) -->
<li class="nav-item">
    <a class="nav-link position-relative" href="<?= BASE_URL ?>/perfil#notificaciones"
       title="Notificaciones">
        <i class="bi bi-bell" style="font-size: 1.1rem;"></i>
        <span id="notif-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none">
            0
        </span>
    </a>
</li>
<?php endif; ?>
<li class="nav-item dropdown">
<a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
<i class="bi bi-person-circle"></i>
<?php $headerUser = Auth::getCurrentUser(); echo htmlspecialchars($headerUser['nombre'] ?? 'Usuario'); ?>
</a>
<ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
<li><a class="dropdown-item" href="<?= BASE_URL ?>/perfil">Mi Perfil</a></li>
<?php if (Auth::isSuperAdmin()): ?>
<li><a class="dropdown-item" href="<?= BASE_URL ?>/admin"><i class="bi bi-shield-lock"></i> Panel Admin</a></li>
<?php endif; ?>
<li><hr class="dropdown-divider"></li>
<li>
    <form method="POST" action="<?= BASE_URL ?>/auth/logout" class="m-0">
        <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
        <button type="submit" class="dropdown-item">Salir</button>
    </form>
</li>
</ul>
</li>
<?php endif; ?>
</ul>

</div>
</div>
</nav>

<?php if (Auth::check() && Auth::hasTenant() && Access::puede('cotizaciones.ver')): ?>
<script>
(function () {
    const el = document.getElementById('cotizacionHeaderValor');
    if (!el) return;
    fetch(<?= json_encode(BASE_URL . '/cotizaciones/actual', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, {
        headers: { 'Accept': 'application/json' },
        credentials: 'same-origin'
    })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (!d || !d.ok) return;
            const nombre = d.fuente === 'BLUE' ? 'Blue' : (d.fuente === 'OFICIAL' ? 'Oficial' : d.fuente);
            el.textContent = 'USD ' + nombre + ' $' + d.valor_txt;
            el.title = 'Cotizacion ' + nombre + ' ' + (d.lado || '') + ' - ' + (d.fecha || '') + ' ' + (d.hora || '');
        })
        .catch(function () { /* la cotizacion no bloquea la navegacion */ });
})();
</script>
<?php endif; ?>

<div class="container-fluid">
<div class="page-container">