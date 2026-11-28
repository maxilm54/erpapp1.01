# Registro de acciones de seguridad

**Última actualización:** 28/11/2026
**Documento base:** [`docs/auditoria-seguridad-iso27034-5055.md`](auditoria-seguridad-iso27034-5055.md)
**Objetivo:** dejar trazabilidad de qué se corrigió, con qué evidencia y qué queda pendiente. Este archivo se actualiza al cerrar cada ítem del plan.

## Leyenda

| Estado | Significado |
|---|---|
| ✅ | Hecho y verificado |
| 🟡 | Código listo, falta desplegar o verificar en producción |
| ⏳ | Acción del usuario/hosting (no se resuelve desde el repo) |
| ⬜ | Pendiente / no iniciado |

---

## Fase 0 — Contención

| ID | Acción | Estado | Evidencia | Fecha |
|---|---|---|---|---|
| 0.1 | Bloquear `.env`, `error_log`, dumps, backups y directorios internos por HTTP | ✅ | `.htaccess` de raíz + `public/.htaccess`. En producción: `.env` 404, `error_log` 403, `.htaccess` 403, `uploads/*.php` 403. Se agregó `.user.ini` para logs fuera de `public/`. | 28/11/2026 |
| 0.2 | Rotar credenciales MySQL (master/tenants) y SMTP | ⏳ | Pendiente de ejecutar en cPanel/hosting. Asumir comprometido el `.env` que estuvo accesible en local. | — |
| 0.3 | Revisar logs de acceso por pedidos a `.env`, `error_log` y `*.sql` | ⏳ | Pendiente de revisar los *access logs* de cPanel. | — |
| 0.4 | Actualizar dependencias vulnerables y `composer audit` | 🟡 | `dompdf` 3.1.4 → **3.1.6**; `phpspreadsheet` 5.9.0 → **5.12.0**; `composer audit`: *No security vulnerability advisories found*. Se removió `thecodingmachine/safe` (dependencia transitiva que ya no se usa) y sus 4 imports en modelos. Falta `composer install` en producción. | 28/11/2026 |
| 0.5 | Endurecer roles: Empresa/Config/Email/Numeradores solo `ADMIN`; `VISITOR` solo lectura | 🟡 | `EmpresaController`, `ConfiguracionesController`, `EmailController` y `NumeradoresController` exigen `isTenantAdmin()`. Menú Empresa visible solo para ADMIN. `Router` bloquea POST y métodos mutantes a `VISITOR` (excepto `PerfilController`). Falta desplegar y probar con un usuario de cada rol. | 28/11/2026 |
| 0.6 | Sesión segura y usuarios desactivados | 🟡 | `session_regenerate_id(true)` en login; `User::findByEmail()` filtra `activo = 1`; `Auth::requireLogin()` revalida `activo` en cada request y destruye la sesión si lo desactivaron; `logout()` limpia sesión y cookie. Falta desplegar y probar. | 28/11/2026 |
| 0.7 | XSS almacenado en clientes/proveedores y mensajes flash | 🟡 | Helper `e()`; vistas `clientes/form`, `clientes/index`, `clientes/show`, `proveedores/index` escapadas; `login.php` y `alerts.php` ya no inyectan HTML/JS; controladores guardan datos sin codificar. Script de migración `app/helpers/migrar_entidades_clientes.php` (dry-run OK). Falta desplegar y correrlo en producción con backup. | 28/11/2026 |
| 0.8 | Deshabilitar registro público | 🟡 | `AuthController::register()` redirige al login salvo `ALLOW_PUBLIC_REGISTRATION=true` en `.env`. Verificado en local: `/auth/register` → 302 a `/auth/login`. Falta desplegar. | 28/11/2026 |

### Detalle de la migración de datos (0.7)

El ABM viejo guardaba los campos con `htmlspecialchars()` en la entrada. Ahora se guardan tal cual y se escapan al mostrar. Para dejar los datos viejos consistentes:

```bash
# 1. Backup de la base (obligatorio)
# 2. Ver qué cambiaría, sin tocar nada
php app/helpers/migrar_entidades_clientes.php --dry-run

# 3. Un tenant puntual
php app/helpers/migrar_entidades_clientes.php --tenant=2 --dry-run

# 4. Aplicar (sin --dry-run)
php app/helpers/migrar_entidades_clientes.php
```

El script solo decodifica `clientes` y `proveedores`, informa fila por fila y no toca filas sin entidades.

---

## Bitácora

### 28/11/2026 — 0.1 Hardening de despliegue

- Se creó `public/.htaccess` versionable con: rewrite portable, HTTPS forzado solo en producción, CSP/HSTS/`nosniff`/`X-Frame-Options`, bloqueo de `.env`/logs/dumps/backups, bloqueo de ejecutables en `uploads/`, cache y compresión.
- Se creó `.htaccess` en la raíz para el layout local de XAMPP: `/app` → `/app/public` y deny de todo lo que esté fuera de `public/`.
- Se agregó `!public/.htaccess` al `.gitignore`.
- **Incidente:** el handler EA-PHP dentro de un `<If>` de host no se aplicó en producción y el sitio cayó a PHP < 8.2 (error de Composer). Se movió el `AddHandler` a nivel superior y se dejó un `SetHandler` de mod_php solo para `localhost`. Verificado en local y en producción.
- **HSTS:** se reemplazó el `<If>` por `Header ... env=HTTPS` para que funcione también en hostings que no soportan `<If>` en `.htaccess`.
- **Logs:** se creó `.user.ini` en `public/` con `display_errors=Off`, `log_errors=On` y `error_log` apuntando a `storage/php_error.log`.

### 28/11/2026 — 0.4 Dependencias

```
dompdf/dompdf           v3.1.4 -> v3.1.6
phpoffice/phpspreadsheet 5.9.0 -> 5.12.0
masterminds/html5       2.10.0 -> 2.12.0
sabberworm/php-css-parser v9.1.0 -> v9.5.0
phpoffice/wmf           0.2.1 (nuevo)
thecodingmachine/safe   v3.3.0 (removido)
```

Se quitaron los `use function Safe\error_log;` de `Cliente`, `Cuentacorrientecliente`, `Ingresomercaderia` y `Materiaprima` para que no dependan del paquete removido.

### 28/11/2026 — 0.5 Roles y 0.6 Sesión

- `EmpresaController::requireEmpresaAdmin()` ahora exige `ADMIN` (antes solo tenant).
- `ConfiguracionesController`, `EmailController` y `NumeradoresController` pasaron de `isEmpresaAdmin()` (ADMIN/USUARIO) a `isTenantAdmin()` (ADMIN).
- El menú Empresa del header solo se muestra a `ADMIN`.
- `Router` bloquea a `VISITOR` todo POST y los métodos `create/store/update/edit/delete/activar/anular/...`, salvo `PerfilController` (perfil y notificaciones propias).
- Login: `session_regenerate_id(true)` después de validar la contraseña.
- `User::findByEmail()` filtra `activo = 1`.
- `Auth::requireLogin()` revalida `activo` en cada request; si el usuario fue desactivado, destruye la sesión.
- `logout()` limpia `$_SESSION`, cookie y sesión.

### 28/11/2026 — 0.7 XSS y 0.8 Registro

- Nuevo helper `e()` en `app/helpers/validationHelper.php`.
- Vistas de clientes y proveedores escapadas; se corrigió `es_Distribuidor` → `es_distribuidor` en `clientes/show`.
- `ClientesController` y `ProveedoresController` arman un array explícito desde `$_POST`, validan razón social/email y **no** codifican al guardar.
- `alerts.php` usa `json_encode(..., JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)` para que un mensaje con `</script>` no corte el bloque.
- `login.php` escapa el error y `headerlogin.php` carga SweetAlert2 (antes los mensajes de `select-tenant` podían fallar por `Swal` indefinido).
- Registro público deshabilitado por defecto; se habilita con `ALLOW_PUBLIC_REGISTRATION=true` en `.env`.

---

## Pendientes de despliegue y verificación

1. **Commit/push/pull** de los archivos de esta fase. Ojo: `app/controllers/ConfiguracionesController.php`, `app/views/layout/header.php` y `AGENTS.md` ya tenían cambios propios sin commitear; se editaron encima. Revisar el diff antes de commitear.
2. **Actualizar `vendor/` en producción**: `composer.lock` cambió, así que después del pull hay que correr `composer install --no-dev --optimize-autoloader` en el servidor (o subir el `vendor/` actualizado si no hay Composer en cPanel). Sin esto, producción sigue con dompdf 3.1.4.
3. **Correr la migración 0.7** en producción con backup previo (`--dry-run` primero).
4. **Pruebas manuales por rol** (con usuarios de prueba):
   - `ADMIN`: `/empresa`, `/configuraciones`, `/email/config`, `/numeradores` → 200.
   - `USUARIO`: las mismas rutas → redirect a `/home` con mensaje; `/clientes`, `/productos`, `/remitos` → 200.
   - `VISITOR`: `/clientes/create` y cualquier POST → redirect a `/home`; `/clientes`, `/productos`, `/remitos` (listados) → 200; `/perfil` → 200.
   - Desactivar un usuario y verificar que su sesión activa se corta en el siguiente request.
   - `/auth/register` → redirect al login.
5. **0.2 y 0.3** (usuario): rotar credenciales y revisar access logs.

---

## Próxima fase (Fase 1)

| ID | Acción | Estado |
|---|---|---|
| 1.1 | Matriz RBAC `rol × módulo × acción` + middleware (reemplaza el guard de `VISITOR`) | ⬜ |
| 1.3 | CSRF global + convertir a POST los GET que mutan (`clientes/delete`, `clientes/activar`, `empresa/remove-user`, `logout`) | ⬜ |
| 1.4 | Barrido de `e()` en el resto de las vistas (remitos, notas de pedido, presupuestos, devoluciones, PDFs) | ⬜ |
| 1.5 | Adjuntos: MIME real siempre, `attachment` por defecto, `nosniff` | ⬜ |
| 1.7 | Rate limit de login + política de contraseñas + MFA para SUPERADMIN | ⬜ |
| 1.9 | Manejador global de errores + logs fuera del webroot | ⬜ |
| 2.3 | Tabla `audit_log` + alertas de eventos de seguridad | ⬜ |

---

## Cómo actualizar este registro

1. Al cerrar un ítem, cambiar el estado en la tabla de Fase 0.
2. Agregar una entrada en la bitácora con fecha, archivos tocados y evidencia (comando/salida o captura).
3. Si un ítem queda pendiente de producción, dejarlo en 🟡 y anotar exactamente qué falta.
4. No borrar entradas viejas: la trazabilidad es parte del control.
