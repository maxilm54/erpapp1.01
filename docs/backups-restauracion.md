# Respaldos cifrados y prueba de restauración

**Alcance:** `BackupService` (panel Admin → Backups y CLI `php app/helpers/backup.php`).
**Fecha de creación:** 02/12/2026.
**Responsable:** quien administra el servidor/BD.

---

## 1. Configuración

En el `.env` de la raíz (nunca en git):

```ini
# Passphrase larga y aleatoria. Sin esta clave el respaldo queda en texto plano.
BACKUP_PASSPHRASE = "una-frase-muy-larga-y-unica"

# Opcional: ruta absoluta a openssl si no está en el PATH.
# OPENSSL_PATH = "C:/xampp/apache/bin/openssl.exe"

# Destino fuera del webroot (obligatorio en producción).
BACKUP_PATH = "/home/usuario/_erp_backups"
```

- Con `BACKUP_PASSPHRASE`, cada volcado se cifra con **OpenSSL AES-256-CBC + PBKDF2**. El `.sql` plano se borra después de cifrar; queda `base.sql.enc`.
- Sin `BACKUP_PASSPHRASE` el respaldo se genera sin cifrar. El panel muestra una advertencia.
- **La passphrase no se guarda en el servidor ni en el repo**: si se pierde, los respaldos cifrados no se pueden recuperar. Guardarla en un gestor de contraseñas y/o en una copia offline separada del servidor.
- El cron debe recibir la variable de entorno. En Linux:
  ```bash
  BACKUP_PASSPHRASE='...' php app/helpers/backup.php --daily --keep=14
  ```
  En cPanel, definirla en el entorno del cron o en el `.env` (el servicio la lee de ahí).
- `comprobarEntorno()` bloquea la generación si la clave está configurada y `openssl` no existe.

## 2. Descifrar un respaldo

Ejemplo Linux/macOS:

```bash
export BACKUP_PASSPHRASE='la-misma-passphrase'
openssl enc -d -aes-256-cbc -pbkdf2 \
  -in /ruta/_erp_backups/erp_20261202_210000/app_master.sql.enc \
  -out /tmp/app_master.sql \
  -pass env:BACKUP_PASSPHRASE
```

Windows PowerShell (OpenSSL de XAMPP):

```powershell
$env:BACKUP_PASSPHRASE = 'la-misma-passphrase'
& 'C:\xampp\apache\bin\openssl.exe' enc -d -aes-256-cbc -pbkdf2 `
  -in 'C:\xampp\_erp_backups\erp_20261202_210000\app_master.sql.enc' `
  -out "$env:TEMP\app_master.sql" `
  -pass env:BACKUP_PASSPHRASE
```

Verificar que el archivo sea SQL legible:

```bash
head -20 /tmp/app_master.sql
```

## 3. Prueba de restauración (trimestral)

No restaurar primero en producción. Crear una base de prueba:

```sql
CREATE DATABASE erp_restore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Restaurar **solo** el tenant o master de prueba:

```bash
mysql -h HOST -u USUARIO -p erp_restore_test < /tmp/tenant_dmtech.sql
mysql -h HOST -u USUARIO -p -e "USE erp_restore_test; SHOW TABLES; SELECT COUNT(*) FROM clientes;"
```

Para una prueba completa de master + un tenant, usar nombres de base separados (`erp_restore_master`, `erp_restore_tenant`) y **no** apuntar al host/BD real.

Checklist:

- [ ] Fecha y operador.
- [ ] Se descifró el `.enc` con `openssl` y se validó el SQL.
- [ ] Se restauró en una BD de prueba aislada.
- [ ] `SHOW TABLES` incluye las tablas esperadas.
- [ ] Consultas de control: clientes, productos, usuarios y último remito.
- [ ] Se midió el tiempo de restauración.
- [ ] Se eliminó la BD de prueba y los archivos temporales.
- [ ] Se registró el resultado en `docs/registro-acciones-seguridad.md`.

## 4. Restauración real (incidente)

1. Avisar y poner la aplicación en mantenimiento.
2. Hacer un backup del estado actual (aunque esté corrupto) antes de tocar nada.
3. Descifrar el respaldo elegido y verificar el SQL.
4. Restaurar la master y/o el tenant afectado con el usuario de BD correspondiente.
5. Revisar `tenants.schema_version` y correr las migraciones pendientes.
6. Probar login, stock, cta. cte. y un remito.
7. Registrar el incidente, el respaldo usado y la duración.

## 5. Rotación y retención

- `--keep` cuenta **carpetas**, no días.
- Con dos corridas diarias usar `--keep=14` para conservar una semana.
- Conservar al menos un respaldo mensual fuera de la máquina.
- Rotar la passphrase solo con un procedimiento planificado: los respaldos viejos requieren la clave vieja para restaurarse.
- Probar la restauración **antes** de necesitarla.
