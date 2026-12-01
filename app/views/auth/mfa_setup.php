<div class="card">
  <form method="POST" class="card-body">
    <h3>Configurar verificación en dos pasos</h3>
    <p style="font-size:13px;color:#cbd5e1;line-height:1.5;">
      Es obligatoria para todos los usuarios. Abrí Google Authenticator, Authy o una app TOTP compatible
      y agregá esta clave manualmente:
    </p>
    <div style="background:rgba(15,23,42,.8);border:1px solid rgba(148,163,184,.3);border-radius:10px;padding:14px;text-align:center;">
      <code style="color:#7dd3fc;font-size:19px;letter-spacing:2px;word-break:break-all;"><?= e($secretGrupos ?? '') ?></code>
    </div>
    <p style="font-size:12px;color:#94a3b8;line-height:1.5;">
      También podés abrir este enlace con la app:
    </p>
    <code style="font-size:11px;color:#93c5fd;word-break:break-all;background:rgba(15,23,42,.8);padding:8px;border-radius:8px;"><?= e($uri ?? '') ?></code>
    <input type="hidden" name="csrf_token" value="<?= e($csrf ?? Csrf::generate()) ?>">
    <input name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
           placeholder="Código de 6 dígitos" autocomplete="one-time-code" required autofocus
           style="font-size:22px;letter-spacing:6px;text-align:center;">
    <button type="submit">Activar MFA</button>
    <p style="font-size:12px;color:#94a3b8;text-align:center;margin:0;">
      Al activar, se generarán códigos de recuperación de un solo uso.
    </p>
  </form>
</div>
