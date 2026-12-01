<div class="card">
  <form method="POST" class="card-body">
    <h3>Verificación en dos pasos</h3>
    <p style="font-size:13px;color:#94a3b8;text-align:center;margin:0 0 4px;">
      Ingresá el código de 6 dígitos de tu aplicación autenticadora.
    </p>
    <p style="font-size:12px;color:#64748b;text-align:center;margin:0;">
      <?= e($email ?? '') ?>
    </p>
    <input type="hidden" name="csrf_token" value="<?= e($csrf ?? Csrf::generate()) ?>">
    <input name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
           placeholder="000000" autocomplete="one-time-code" required autofocus
           style="font-size:24px;letter-spacing:8px;text-align:center;">
    <details style="font-size:13px;color:#94a3b8;">
      <summary style="cursor:pointer;">Usar un código de recuperación</summary>
      <input name="recovery_code" type="text" maxlength="20"
             placeholder="Código de recuperación" autocomplete="off" style="margin-top:10px;">
    </details>
    <button type="submit">Verificar</button>
    <a href="<?= BASE_URL ?>/auth/login" style="text-align:center;font-size:13px;color:#93c5fd;text-decoration:none;">
      Volver al inicio de sesión
    </a>
  </form>
</div>
