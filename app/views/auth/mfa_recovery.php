<div class="card">
  <div class="card-body">
    <h3>Códigos de recuperación</h3>
    <p style="font-size:13px;color:#fca5a5;line-height:1.5;">
      Guardalos ahora en un lugar seguro. No se vuelven a mostrar. Cada código sirve una sola vez
      si perdés el dispositivo autenticador.
    </p>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:14px 0;">
      <?php foreach (($codigos ?? []) as $codigo): ?>
        <code style="color:#e2e8f0;background:rgba(15,23,42,.85);border:1px solid rgba(148,163,184,.25);border-radius:8px;padding:8px;text-align:center;font-size:14px;letter-spacing:1px;">
          <?= e(substr((string)$codigo, 0, 5) . '-' . substr((string)$codigo, 5)) ?>
        </code>
      <?php endforeach; ?>
    </div>
    <a href="<?= BASE_URL ?>/admin" class="btn btn-primary w-100" style="text-decoration:none;">
      Continuar al panel
    </a>
  </div>
</div>
