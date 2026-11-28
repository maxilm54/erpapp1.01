<?php
$error   = $_SESSION['error']   ?? null;
$success = $_SESSION['success'] ?? null;
$warning = $_SESSION['warning'] ?? null;

/*
 | Log para depuración
 */
if ($error) {
    error_log('[ERROR] ' . $error);
}
if ($success) {
    error_log('[SUCCESS] ' . $success);
}
if ($warning) {
    error_log('[WARNING] ' . $warning);
}

/*
 | Limpiar sesión inmediatamente
 */
unset($_SESSION['error'], $_SESSION['success'], $_SESSION['warning']);
?>

<?php
// json_encode con HEX evita que un mensaje con "</script>" corte el bloque.
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
?>
<?php if ($error): ?>
<script>
Swal.fire({
    icon: 'error',
    title: 'Error',
    text: <?= json_encode($error, $jsonFlags) ?>,
    confirmButtonColor: '#d33'
});
</script>
<?php endif; ?>

<?php if ($success): ?>
<script>
Swal.fire({
    icon: 'success',
    title: 'Operación exitosa',
    text: <?= json_encode($success, $jsonFlags) ?>,
    timer: 2500,
    showConfirmButton: false
});
</script>
<?php endif; ?>

<?php if ($warning): ?>
<script>
Swal.fire({
    icon: 'warning',
    title: 'Atención',
    text: <?= json_encode($warning, $jsonFlags) ?>,
    confirmButtonColor: '#f0ad4e'
});
</script>
<?php endif; ?>