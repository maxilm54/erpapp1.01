# Registro de acciones de seguridad

**Última actualización:** 08/12/2026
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
| 0.2 | Rotar credenciales MySQL (master/tenants) y SMTP | ✅ | Rotadas en local y producción. En local se agregó contraseña a `root` y se creó un usuario dedicado para desarrollo; en producción se cambiaron MySQL y SMTP. Probado login, PDF y mail. | 29/11/2026 |
| 0.3 | Revisar logs de acceso por pedidos a `.env`, `error_log` y `*.sql` | ✅ | Revisados en producción: solo 403/302 sobre `.env`, `error_log`, `.sql`, `_erp_backups` y `.git`; ningún 200. | 29/11/2026 |
| 0.4 | Actualizar dependencias vulnerables y `composer audit` | ✅ | `dompdf` 3.1.4 → **3.1.6**; `phpspreadsheet` 5.9.0 → **5.12.0**; `composer audit`: *No security vulnerability advisories found*. Se removió `thecodingmachine/safe` (dependencia transitiva que ya no se usa) y sus 4 imports en modelos. Actualizado también en producción. | 28/11/2026 |
| 0.5 | Endurecer roles: Empresa/Config/Email/Numeradores solo `ADMIN`; `VISITOR` solo lectura | ✅ | Commit `ae5dbb7`: `EmpresaController`, `ConfiguracionesController`, `EmailController`, `NumeradoresController` y el menú quedan solo para `ADMIN`; `Router` bloquea POST/mutantes a `VISITOR`. En producción: `VISITOR` no ve el menú Empresa y los accesos directos redirigen con el mensaje de permisos; Activar/Inactivar funciona. | 29/11/2026 |
| 0.6 | Sesión segura y usuarios desactivados | ✅ | `session_regenerate_id(true)` en login; `User::findByEmail()` filtra `activo = 1`; `Auth::requireLogin()` revalida `activo` **y la pertenencia al tenant** (`user_tenant` + empresa activa) en cada request; si lo desactivaron, lo borraron, lo sacaron de la empresa o se desactivó la empresa, destruye la sesión. `logout()` limpia sesión y cookie. `EmpresaController` tiene **Activar/Inactivar** (POST + CSRF) y `removeUser` pasó a POST + CSRF. Probado en local y producción: al inactivar/eliminar, la sesión se corta en la siguiente operación. | 28/11/2026 |
| 0.7 | XSS almacenado en clientes/proveedores y mensajes flash | ✅ | Helper `e()`; vistas `clientes/form`, `clientes/index`, `clientes/show`, `proveedores/index` escapadas; `login.php` y `alerts.php` ya no inyectan HTML/JS; controladores guardan datos sin codificar. Migración corrida en local y producción: **12 filas revisadas, 0 con entidades**. | 29/11/2026 |
| 0.8 | Deshabilitar registro público | ✅ | `AuthController::register()` redirige al login salvo `ALLOW_PUBLIC_REGISTRATION=true` en `.env`. Verificado en producción: `/auth/register` → **302 a `/auth/login`**. | 29/11/2026 |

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

## Cierre de Fase 0

Fase 0 **cerrada el 29/11/2026**. Todos los ítems en ✅.

- [x] **0.2 Rotar credenciales** (MySQL maestra/tenant y SMTP). Rotadas en local y producción; en local se agregó contraseña a `root` y se creó un usuario dedicado; probado login, PDF y mail.
- [x] **0.3 Revisar access logs** de cPanel por pedidos a `.env`, `error_log`, `*.sql`, `composer.*`, `.git` y `_erp_backups`. Resultado: solo 403/302, **ningún 200**.
- [x] **0.5 Matriz de roles**: cambio a `isTenantAdmin()` en `ConfiguracionesController.php` y `header.php` commiteado en `ae5dbb7`. Verificado en producción con `VISITOR`: no ve el menú Empresa y los accesos directos redirigen; Activar/Inactivar funciona.
- [x] **0.7 Migración**: corrida en local y producción con backup: **12 filas revisadas, 0 con entidades**.
- [x] **0.8 Registro**: verificado en producción: `/auth/register` → 302 a `/auth/login`.
- [ ] **Higiene**: borrar `public/error_log` viejo (1,5 MB) y el `error_log` de la raíz si existe; opcionalmente borrar `erpcliente/old_htaccess.bak`.
- [x] **Producción**: `composer audit` sin avisos; `dompdf` 3.1.6 / `phpspreadsheet` 5.12.0; PHP 8.5. Los `Deprecation Notice` que muestra Composer vienen del phar de Composer, no del ERP; revisar `storage/php_error.log` por deprecations de la app.

Cuando esté 0.3, cambiar el estado y agregar la fecha de cierre en la bitácora.

---

## Verificación de backups y logs (0.3)

### El 403 de `_erp_backups` es correcto

`GET https://erpcliente.dmtech.com.ar/_erp_backups/erp_.../dmtechsy_app_master.sql` devuelve 403 porque:

- `_erp_backups` está en `/home/dmtechsy/_erp_backups`, **fuera** del DocumentRoot (`/home/dmtechsy/erpcliente/public`): el request ni siquiera llega al archivo.
- Además, el `.htaccess` bloquea cualquier `.sql` por extensión (`RewriteRule \.(...|sql|...)(?:/|$) [F]`), por eso da 403 y no un 404.

Comprobaciones:

```bash
realpath ~/_erp_backups
realpath ~/erpcliente/public
# no debe haber uno dentro del otro

ls -ld ~/_erp_backups
chmod 700 ~/_erp_backups
chmod 600 ~/_erp_backups/*/*.sql
chmod 600 ~/erpcliente/.env
```

- `curl.exe -I "https://erpcliente.dmtech.com.ar/_erp_backups/"` → 403/404, nunca 200.
- Revisar en cPanel → Domains que **ningún** dominio tenga DocumentRoot `/home/dmtechsy` (si alguno lo tiene, los backups quedan expuestos). En ese caso, mover `_erp_backups` fuera o agregar un `.htaccess` con `Require all denied` dentro de la carpeta.

### Access logs

cPanel → **Metrics → Raw Access Logs**, descargar el log del dominio. O por terminal:

```bash
ls ~/logs ~/access-logs 2>/dev/null
zgrep -Ei '\.env|error_log|\.sql|composer\.(json|lock)|\.git|_erp_backups' ~/logs/* ~/access-logs/* 2>/dev/null | head -50
```

Buscar respuestas ` 200 ` sobre esas rutas antes del 28/11. Si aparece alguna, tratarlo como incidente: credenciales ya rotadas + revisión de cambios inesperados en la base.

En PowerShell, después de descargar el log:

```powershell
Select-String -Path .\erpcliente.dmtech.com.ar.log -Pattern '\.env|error_log|\.sql|composer\.(json|lock)|\.git|_erp_backups'
```

---

## Logs PHP por tenant (adelanto de 1.9)

`configurarLogPhp()` en `app/config/config.php` enruta el `error_log` de PHP:

- Antes de conectar el tenant: `storage/logs/php-YYYY-MM-DD.log`.
- Después de `Auth::setTenant()` o de la conexión en `Router`: `storage/empresa_{id}/logs/php-YYYY-MM-DD.log`.
- `Auth::clearTenant()` vuelve al global.

Se llama en `app/bootstrap.php` (global), `Auth::setTenant/clearTenant` y `Router`. El log de aplicación (`empresaLog`) sigue en `storage/empresa_{id}/logs/YYYY-MM-DD.log`.

Para errores **antes** de `bootstrap.php` (parse/fatal), configurar el `error_log` del SAPI fuera de `public/`:

```ini
; public/.user.ini (o MultiPHP INI Editor)
display_errors = Off
log_errors = On
error_log = /home/dmtechsy/erpcliente/storage/logs/php_error.log
```

Crear el directorio y borrar el archivo viejo:

```bash
mkdir -p ~/erpcliente/storage/logs
chmod 775 ~/erpcliente/storage/logs
rm -f ~/erpcliente/public/error_log ~/erpcliente/error_log
```

Si `public/error_log` se vuelve a crear, el `.user.ini` no está siendo leído: usar MultiPHP INI Editor o reiniciar PHP-FPM (`.user.ini` se cachea ~5 min).

---

## Bitácora

### 29/11/2026 — Verificación en producción y cierre de 0.2, 0.5, 0.7 y 0.8

- Credenciales MySQL/SMTP rotadas en local y producción; en local `root` quedó con contraseña y se creó un usuario dedicado para desarrollo.
- Migración 0.7 corrida en local y producción: **12 filas revisadas, 0 actualizadas**.
- `/auth/register` en producción → **302 a `/auth/login`**.
- `VISITOR` en producción: no ve el menú Empresa y los accesos directos redirigen con el mensaje de permisos; Activar/Inactivar funciona.
- `composer show` en producción: `dompdf` 3.1.6 y `phpspreadsheet` 5.12.0. Los `Deprecation Notice` son del phar de Composer bajo PHP 8.5, no del ERP.
- Backup: `/_erp_backups/...sql` → 403 (fuera del DocumentRoot + bloqueo de `.sql`). `/_erp_backups/` → 302 a `/` (el Router lo trata como ruta inexistente), `/.env` y `/error_log` → 403. Falta solo revisar los access logs (0.3).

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

### 28/11/2026 — 0.6b Revalidación de pertenencia y baja de usuarios

- **Síntoma en producción:** un usuario eliminado seguía operando en el navegador donde tenía sesión abierta; al hacer logout ya no podía entrar.
- **Causa probable (a confirmar):** o el `Auth.php` nuevo no está corriendo en producción (pull incompleto u OPcache con `validate_timestamps=0`), o se borró la copia del usuario en el tenant / la fila de `user_tenant` y no el usuario maestro. La autenticación siempre usa la tabla `users` de la **maestra**; la copia del tenant es solo para FKs y nombre visible.
- **Fix:** `Auth::requireLogin()` ahora verifica en cada request que el usuario siga asignado al tenant de la sesión (`getTenantsForUser`) y que la empresa siga activa. Si no, limpia el tenant y redirige a `/auth/select-tenant`.
- **Baja correcta:** se agregó `EmpresaController::toggleUser()` (POST + CSRF) y botones **Activar/Inactivar** en `empresa/users.php`. `removeUser` (quitar de la empresa) también pasó a POST + CSRF. El superadmin (`UsersController`) ahora sincroniza el `activo` a la copia de cada tenant. Un `ADMIN` de tenant no puede inactivar, editar ni quitar a un `SUPERADMIN`.
- **Prueba local:** con el usuario 2 asignado al tenant 2, una sesión apuntando al tenant 8 se limpia y redirige; una sesión apuntando al tenant 2 sigue válida.

### 28/11/2026 — Verificación en producción

- Dependencias actualizadas en producción (`dompdf` 3.1.6 / `phpspreadsheet` 5.12.0) y PHP 8.5.
- Sesiones: al **inactivar** o **eliminar/quitar** un usuario, la sesión se corta en la siguiente operación. Probado en local y producción.
- Con esto **0.4** y **0.6** pasan a ✅.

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

### 29/11/2026 — Fase 0 cerrada y logs PHP por tenant

- Access logs de producción revisados: `.env`, `error_log`, `.sql`, `_erp_backups` y `.git` dieron **403/302**, ningún 200. **0.3 ✅** y Fase 0 cerrada (8/8).
- Nuevo `configurarLogPhp()`: el `error_log` de PHP va a `storage/logs/php-YYYY-MM-DD.log` antes de conectar el tenant y a `storage/empresa_{id}/logs/php-YYYY-MM-DD.log` después; `Auth::clearTenant()` vuelve al global.
- Probado local: bootstrap → global; `Auth::setTenant(2)` → `storage/empresa_2/logs/`; `clearTenant()` → global.
- Para errores previos al bootstrap, `.user.ini`/MultiPHP debe apuntar a `storage/logs/php_error.log`. El `public/error_log` viejo se puede borrar.

### 29/11/2026 — Fase 1.3 CSRF global y GET→POST

- Middleware CSRF global en `Router` para todo POST no-auth. Acepta `csrf_token`, `csrf` o `X-CSRF-Token`; JSON 419 para fetch y redirect a `/home` para formularios.
- Tokens agregados a los 6 formularios que no los tenían (migraciones-run-all, conciliación x2, pagar gasto, remito manual, código de barras, selección de cliente CtaCte).
- Convertidos a POST + CSRF: clientes, usuarios del panel, logout, categorías, depósitos, materias primas, recetas, impuestos, cuentas contables, asientos, cta cte empresa, OP (cancelar/finalizar), gastos (aprobar/anular), sdcomp, transferencias (recibir/anular), unidades de medida, tenants/usuarios admin.
- Eliminado `NotaspedidoController::anularviejo()`.
- Verificación local: `php -l` en 311 archivos sin errores; login 200; `/auth/register` 302; logout GET/POST sin token 302 a `/home`; POST AJAX sin token responde **419 JSON**.

### 30/11/2026 — 1.1 RBAC dinámico

- Migraciones **053** (tenant: `roles` + `roles_permisos`) y **007** (master: `user_tenant.rol_clave` + backfill) aplicadas en local sobre `app_master` y los 3 tenants.
- `Rol::asegurarSistema()` sembró los 4 roles de sistema: ADMIN (implícito todo), USUARIO 89 permisos, GERENTE_FINANCIERO 78, VISITOR 21.
- `app/config/permisos.php` centraliza módulos/acciones/menú/defaults/mapeo de rutas. `Access` + `Auth::getRolEfectivo()` + middleware del Router.
- `RolesController` + vistas; `EmpresaController` asigna rol por empresa y excluye ADMIN; el superadmin (`UsersController`) es el único que puede asignar ADMIN.
- Menú dinámico `views/layout/menu.php`; se probó que ADMIN ve todo, USUARIO no ve finanzas/admin, GERENTE ve finanzas + operación R y VISITOR no ve finanzas.
- Rol custom de prueba: podía crear presupuestos pero no aprobarlos, remitir pero no editar NP, y no veía usuarios/roles. Se eliminó al terminar.
- **Fix:** `function_exists('Auth')` → `class_exists('Auth')` en `config.php`, `Access` y `Rol`; antes `config('empresa')` y `empresaLog()` caían siempre al fallback.
- **Fix logo:** el header concatenaba `empresaUploadUrl('img_config')` + `config('empresa')['logo']` (que ya es una URL completa), duplicando el prefijo. Ahora usa directamente `config('empresa')['logo']`.
- **Documentación:** el alta de módulos en `app/config/permisos.php` quedó como paso obligatorio en `AGENTS.md`, `CONTEXT.md` y `README.md`.
- `php -l` en **318 archivos: 0 errores**.

### 30/11/2026 — 1.5, 1.7, 1.8, 1.9 y 1.10

- **1.5 Adjuntos:** `finfo` para todos los módulos, bloqueo de `text/html`, XHTML, SVG y JavaScript, MIME real guardado en la BD; descarga con `X-Content-Type-Options: nosniff` y `attachment` salvo PDF/imágenes verificadas. Logo de empresa con MIME real + `getimagesize`.
- **1.7 Login:** tabla master `login_attempts` (migración **008**), 5 fallos por email+IP en 15 minutos; mensajes genéricos para no enumerar cuentas. `PasswordPolicy`: mínimo 12, letra y número, lista corta de claves comunes; `minlength` de los formularios actualizado.
- **1.8 Sesión:** `SESSION_IDLE_TIMEOUT` (30 min, configurable por `.env`), respuesta JSON 401 para AJAX. `users.session_version` (migración master **009**): cambiar la contraseña incrementa la versión y `Auth::requireLogin` cierra las sesiones viejas.
- **1.9 Errores:** `set_exception_handler` + shutdown para fatales, log en el storage y página 500 genérica; nunca se muestra el stack trace.
- **1.10 Warnings:** `$alertasStock` fuera del `compact` y `stock_actual` → `stock` en el dashboard.
- **Tests locales:** PasswordPolicy (corta/sin número/válida), LoginAttempt (0→1→0), timeout (sesión expirada), session_version (mismatch cierra), handler de excepciones (página 500), `php -l` en 318 archivos.

### 30/11/2026 — Correcciones OC y remito desde NP

- **OC inexistente:** `OrdenescompraController::show()` ahora valida `findWithDetalle()` y redirige a `/ordenescompra` con el error “La orden de compra #X no existe” en vez de renderizar una vista vacía.
- **Causa raíz de listados vacíos:** `views/layout/menu.php` usaba `$items` en el mismo scope que la vista (se incluye con `require` desde el header) y pisaba el `$items` que pasaba el controlador. Afectaba a OC, proveedores, materias primas, listas de precios, categorías y unidades. Se aisló todo el menú en una función anónima y se prefijaron las variables del header (`$headerEmpresa`, `$headerUser`, `$headerLogoPath`).
- **Listado de OC:** `OrdenCompra::all()` usa `LEFT JOIN proveedores` y muestra `Proveedor #N` si el proveedor ya no existe, para no perder órdenes del listado. La vista resuelve el id con fallbacks (`id`, `id_orden_compra`, `id_oc`, `orden_compra_id`, etc.), muestra la fila aunque falte el id (con las acciones deshabilitadas) y tiene un estado vacío explícito. Se quitaron los `error_log` que volcaban la OC y su detalle.
- **Remito desde NP:** `views/remitos_salida/form.php` no incluía `csrf_token`; se agregó. El middleware CSRF global bloqueaba el POST.
- **Validaciones del remito:** `create($npId)` valida primero que la NP exista, luego cliente activo y estado APROBADA, antes de acceder a sus datos. Se quitaron logs de `$np`/`$_POST` completos.
- Verificado local: OC 8 renderiza; OC 999999 redirige con warning; el formulario de remito de la NP 11 renderiza un token de 64 caracteres. Request completo de `/ordenescompra`: DmTech 19 filas (incluye la OC 29), Pistachos 6 filas y Gefamec estado vacío; `/proveedores`, `/materiasprimas` y `/listasprecios` sin warnings.

### 30/11/2026 — Fase 1.4 XSS: barrido completo y normalización

- Se escaparon con `e()`/`htmlspecialchars()` las salidas simples de todas las vistas (clientes, proveedores, productos, materias primas, ingresos, gastos, cobros, cheques, cta cte, contabilidad, producción, recetas, stock, admin, etc.), además de remitos, NP, presupuestos, devoluciones, PDFs y mails.
- Se agregó el helper `js($dato)` para JavaScript dentro de atributos HTML (`onclick`, `onsubmit`, confirmaciones, modales y JSON de cuentas/impuestos). En bloques `<script>` se usan `json_encode` + `JSON_HEX_*`.
- Se escaparon los mensajes flash directos de `$_SESSION`; los logos de PDFs/mails y todos los campos de empresa/cliente también.
- Se normalizaron IDs a `(int)`, importes/cantidades a `(float)` y fechas con `date()`/`e()`; las clases CSS usan mapas estáticos. `$op[4]` en `admin/backups.php` es la única variable con HTML intencional.
- Nuevo guardia: `php app/helpers/check_escaping.php` (188 vistas, 0 hallazgos). Es una heurística para salidas simples; las expresiones complejas y los bloques JS se revisan a mano.
- Evidencia: payloads `<script>…</script><img …>` sin salida cruda en NP/presupuesto/devolución/PDFs/mails; `php -l` en 136 archivos sin errores; smoke test de más de 100 rutas tenant/admin con 0 fatales, 0 warnings nuevos y 0 etiquetas HTML escapadas; scripts inline con `node --check`.
- Archivos principales: `app/helpers/validationHelper.php`, `app/helpers/check_escaping.php`, `views/*` y `docs/registro-acciones-seguridad.md`.

### 30/11/2026 — 1.5 Adjuntos, 1.7 MFA y 2.3 Auditoría

- **1.5:** MIME real obligatorio (`finfo`/`mime_content_type`), bloqueo de HTML/SVG/JS/PHP, revalidación al descargar, inline solo para PDF/imágenes verificadas, logo con MIME + `getimagesize`. Prueba con PDF/PNG/JPEG válidos y archivos peligrosos disfrazados.
- **1.7:** migración master **010**, `Totp` RFC 6238, alta obligatoria de MFA para **todos los usuarios**, recuperación de un solo uso, bloqueo de replay, rate limit de MFA, invalidación de sesiones (master **012**) y CLI `mfa_reset.php`. Probado login pendiente → setup → verify → recovery → disable con usuarios temporales (SUPERADMIN y USUARIO).
- **2.3:** migración master **011**, `AuditLog`, eventos de autenticación/MFA/roles/usuarios/tenants/migraciones/backups/permisos, alertas críticas por email y panel `/admin/audit`. Prueba de inserción/consulta y render del panel.
- `php -l` sin errores; `check_escaping` 192 vistas/0 hallazgos; smoke de rutas nuevas (`/admin/audit`, vistas MFA) sin fatales ni warnings nuevos.

### 01/12/2026 — MFA obligatorio para todos los usuarios

- Se generalizó el flujo MFA: después del password, **cualquier usuario** (SUPERADMIN, ADMIN, USUARIO, GERENTE_FINANCIERO, VISITOR y roles custom) queda pendiente hasta verificar TOTP o un código de recuperación.
- Los usuarios sin MFA configurada son enviados a `/auth/mfa-setup` antes de entrar. Todos los usuarios existentes deberán configurarla en su próximo login.
- `Auth::requireLogin()` ahora exige `mfa_verified` para cualquier usuario con `mfa_enabled = 1`, no solo SUPERADMIN.
- Se agregó `/auth/continuar`: después de mostrar los códigos de recuperación, lleva al panel admin o al selector/empresa del usuario normal (antes el link era fijo a `/admin`).
- Migración master **012**: incrementa `session_version` de todos los usuarios para invalidar sesiones abiertas al momento del despliegue.
- Bootstrap seguro: si falta la migración 010, solo el SUPERADMIN puede entrar con aviso para aplicarla; los usuarios comunes quedan bloqueados hasta que el schema de MFA esté disponible.
- Probado local: login de USUARIO queda pendiente; alta MFA; verificación; `/auth/continuar` asigna el tenant 2 y redirige; recuperación de un solo uso; el flujo de SUPERADMIN sigue funcionando.

### 02/12/2026 — 1.2 Autorización, 1.6 Headers y 2.1 CI

- **1.2 cobertura RBAC:** nuevo `app/helpers/test_rbac.php` (sin BD) que recorre **42 controladores y 281 métodos públicos** y valida que cada ruta tenga módulo/acción existente, que menú/defaults no referencien permisos inexistentes y que `VISITOR`/`USUARIO`/`GERENTE` no reciban acciones indebidas.
- **Bugs reales encontrados y corregidos:** `AdjuntosController::descargar` y `subir` caían en `adjuntos.editar` (inexistente); `ContabilidadController::asientoAnular` caía en `editar`; `TransferenciasController::recibir` apuntaba a `confirmar`; los AJAX `buscarRemito`, `itemsRemito` y `deudasCliente` de Devoluciones caían en `editar`. Ahora descarga/subida de adjuntos y consultas AJAX son `ver`, anulación de asiento es `anular` y recepción de transferencia es `recibir`.
- **1.6 headers:** `public/.htaccess` ya tiene CSP, HSTS condicionado a HTTPS, `nosniff`, `X-Frame-Options`, `Referrer-Policy` y `Permissions-Policy`; se agregó `check_seguridad.php` para que no se pierdan en un deploy.
- **2.1 CI base:** `.github/workflows/seguridad.yml` con `composer audit`, `php -l` de `app/`+`public/`, `check_escaping`, `test_rbac` y `check_seguridad`. Local: **332 archivos PHP sin errores**, `composer audit` sin avisos y los tres gates en verde.
- **Pendiente de 2.1:** PHPStan/PHPCS/Semgrep/gitleaks y tests de integración con BD efímera (2.2). El gate actual no reemplaza una prueba HTTP con cada rol real.

### 02/12/2026 — 2.7 Hashes fuera de tenants y 2.8 Backups cifrados

- **2.7:** migración tenant **054** que elimina `password_hash` de la tabla `users` de cada tenant. `Tenant::syncToTenant` ya no copia el hash; durante el despliegue detecta si la columna todavía existe para no romper tenants sin migrar, pero una vez aplicada la 054 no se guarda ningún hash. `tenant_schema.sql` para tenants nuevos ya no incluye la columna. Probado: sync de usuario temporal crea la fila del tenant sin `password_hash`; los 3 tenants locales quedaron en `schema_version = 54`.
- **2.8:** `BackupService` cifra cada `.sql` con **AES-256-CBC + PBKDF2** usando `BACKUP_PASSPHRASE` y `openssl`; borra el texto plano y deja `.sql.enc`. `OPENSSL_PATH` permite fijar el binario; `comprobarEntorno()` bloquea si la clave está configurada y openssl no existe. El panel muestra si el cifrado está activo y descarga los `.enc` como binario. Sin passphrase el respaldo sigue funcionando sin cifrar, con advertencia.
- **Prueba de cifrado:** archivo SQL temporal → cifrado → descifrado con openssl → SHA-256 idéntico. Además, un respaldo **master real** en `BACKUP_PATH` temporal con `BACKUP_PASSPHRASE` generó solo `app_master.sql.enc` (sin `.sql` plano). **Prueba de restauración trimestral:** procedimiento y checklist en [`docs/backups-restauracion.md`](backups-restauracion.md).
- **Pendiente:** configurar `BACKUP_PASSPHRASE` y ejecutar una restauración real en una BD de prueba aislada antes de considerarlo cerrado en producción.

---

## Estado de despliegue

**Fase 0 cerrada el 29/11/2026 (8/8).**

Últimos cambios pendientes de desplegar: **1.4 (barrido XSS + `js()` + guardia)**, **1.5 (MIME de adjuntos)**, **1.7 (MFA para todos los usuarios)**, **2.3 (auditoría)**, **2.7 (hashes fuera de tenants)** y **2.8 (backups cifrados)**. El fix de listados/OC y el RBAC ya están en `desarrollo` y verificados en producción.

1. **Backup** de la master y los tenants.
2. **Pull + `composer install`** (en producción ya está: dompdf 3.1.6 / phpspreadsheet 5.12.0).
3. **Admin → Migraciones:** aplicar **054** a todos los tenants (quita `password_hash` de la copia local de `users`; la autenticación sigue solo en master). Aplicarla **después** de desplegar el código nuevo: `syncToTenant` detecta la columna y funciona antes/después, pero el código viejo no.
4. **Admin → Migraciones → Master:** aplicar **007** (`user_tenant.rol_clave` + backfill), **008** (`login_attempts`), **009** (`users.session_version`), **010** (MFA para todos), **011** (`audit_log`) y **012** (invalidar sesiones).
5. **Primer request de cada tenant:** `Rol::asegurarSistema()` crea ADMIN/USUARIO/GERENTE_FINANCIERO/VISITOR y sus permisos por defecto.
6. **Verificar:**
   - `SELECT id, dbname, schema_version FROM app_master.tenants;` → 54.
   - En cada tenant: `SHOW COLUMNS FROM users LIKE 'password_hash';` → sin filas (la 054 lo eliminó).
   - `SELECT user_id, tenant_id, rol_clave FROM app_master.user_tenant;` → backfill completo.
   - `SELECT version, filename FROM app_master.master_migrations ORDER BY version;` → incluye 7, 8, 9, 10, 11 y 12.
   - `SHOW COLUMNS FROM app_master.users LIKE 'session_version';`, `SHOW COLUMNS FROM app_master.users LIKE 'mfa_enabled';`, `SHOW TABLES FROM app_master LIKE 'login_attempts';`, `SHOW TABLES FROM app_master LIKE 'mfa_recovery_codes';` y `SHOW TABLES FROM app_master LIKE 'audit_log';`.
   - **MFA:** el próximo login de **cualquier usuario** va a pedir configurar TOTP. Tener a mano Google Authenticator/Authy; guardar los 8 códigos de recuperación. Si se pierde el dispositivo: `php app/helpers/mfa_reset.php --email=... --yes`. La 012 invalida las sesiones existentes: todos vuelven a entrar y configuran MFA. Si 010/011 ya estaban aplicadas por la prueba anterior, alcanza con aplicar **012**. Si falta la 010, solo el SUPERADMIN puede entrar con un aviso para correr las migraciones; los demás quedan bloqueados hasta aplicarla.
   - En cada tenant: `SELECT clave, nombre FROM roles;` → 4 roles de sistema.
   - Login ADMIN → menú completo; USUARIO → operaciones, sin finanzas/admin; GERENTE → finanzas + operación R; VISITOR → operación R, sin finanzas.
   - Empresa → Roles: crear un rol custom, asignarlo en Empresa → Usuarios y probar que no puede aprobar/editar según lo configurado.
   - El selector de Usuarios **no** debe mostrar ADMIN; el backend lo rechaza. Solo el superadmin desde `/users` puede asignarlo.
7. **Logs:** crear `storage/logs`, apuntar `.user.ini`/MultiPHP a `storage/logs/php_error.log`, borrar `public/error_log` y el de la raíz. Verificar que un request con tenant escriba en `storage/empresa_{id}/logs/php-YYYY-MM-DD.log`.
8. **`class_exists('Auth')`:** el fix hace que `config('empresa')` y `empresaLog()` usen el tenant; verificar logo/nombre de empresa y logs de aplicación.
9. **Adjuntos:** subir un PDF/JPG válido y un HTML/JPG o SVG/JPG disfrazado; el segundo debe rechazarse y el primero descargarse con `nosniff`/attachment correcto.
10. **Auditoría:** abrir `/admin/audit`, verificar eventos de login, MFA, roles y backups. Configurar `ALERT_EMAIL` y `AUDIT_ALERTS` en `.env` para las alertas críticas.
11. **Guardia XSS:** `php app/helpers/check_escaping.php` debe devolver “0 hallazgos”.
12. **Gates:** correr `php app/helpers/test_rbac.php`, `php app/helpers/check_seguridad.php`, `composer audit --no-dev` y el workflow `.github/workflows/seguridad.yml`.
13. **Backups cifrados:** definir `BACKUP_PASSPHRASE` y `OPENSSL_PATH` (si hace falta), generar un respaldo de prueba, verificar que quede `.sql.enc` sin `.sql` y seguir [`docs/backups-restauracion.md`](backups-restauracion.md) para restaurarlo en una BD aislada.

---

## Diagnóstico en producción: usuario eliminado que sigue operando

Hay tres escenarios distintos y conviene saber cuál pasó antes de tocar más código.

### 1. ¿Qué se borró?

La autenticación usa **siempre** la tabla `users` de la base **maestra** (`app_master`). La tabla `users` de cada tenant es solo una copia para FKs y nombre visible: borrar esa copia **no da de baja** al usuario.

```sql
-- MASTER
SELECT id, email, activo FROM app_master.users WHERE email = 'demo@...';
SELECT * FROM app_master.user_tenant WHERE user_id = <id>;

-- TENANT
SELECT id, email, activo FROM tenant_dmtech.users WHERE email = 'demo@...';
```

| Resultado | Qué significa |
|---|---|
| `app_master.users` sigue existiendo y `user_tenant` está vacío | Se le quitó la empresa, pero el usuario maestro sigue activo. La sesión vieja seguía porque no se revalidaba la pertenencia. **Cubierto por el fix nuevo.** |
| `app_master.users` no existe | El usuario se borró de la maestra. La sesión debía morir con `Auth::requireLogin`; si no murió, el código nuevo no está corriendo (deploy/OPcache). |
| Solo desapareció `tenant_dmtech.users` | No es una baja real: el usuario maestro sigue y puede volver a entrar. Usar **Inactivar** o **Quitar de la empresa**. |

> Ojo: el botón “Eliminar” del panel superadmin (`/users`) en realidad hace `activo = 0` (desactiva), no borra la fila. Si se usó ese botón, el chequeo de `activo` debería cortar la sesión.

### 2. ¿Está corriendo el código nuevo?

```bash
grep -n "Revalidar en cada request" ~/erpcliente/app/core/Auth.php
grep -n "getTenantsForUser" ~/erpcliente/app/core/Auth.php
git -C ~/erpcliente log -1 --oneline
```

Si no aparece, el pull no trajo `app/core/Auth.php` o se está sirviendo otra copia del proyecto.

### 3. OPcache

```bash
php -i | grep -i "opcache.enable\|opcache.validate_timestamps\|opcache.revalidate_freq"
```

Si `opcache.validate_timestamps=Off`, el archivo nuevo no se lee hasta reiniciar PHP-FPM. En cPanel: reiniciar PHP-FPM (o pedirlo al hosting). También sirve tocar el archivo (`touch app/core/Auth.php`) si `validate_timestamps=On`.

### 4. Prueba de aceptación

1. Navegador A: demo logueado.
2. Navegador B: ADMIN → Empresa → Usuarios → **Inactivar**.
3. Navegador A: click en cualquier menú → debe ir al login.
4. Reactivar; login en A; **Quitar de la empresa** → A debe ir a select-tenant/login.
5. Volver a asignar; login en A; borrar la fila de `app_master.users` → A debe ir al login.

Si los tres casos funcionan, la baja de usuarios queda cerrada.

---

## Fase 1 — en curso

### 1.3 CSRF global y GET que mutan — ✅ (29/11/2026)

- **Middleware CSRF global** en `Router` para todo POST que no sea de `AuthController`: acepta `csrf_token`, `csrf` o `X-CSRF-Token`; responde JSON 419 a los fetch y redirect a `/home` a los formularios.
- **Tokens agregados** a los formularios que no los tenían: migraciones-run-all, conciliación (x2), pagar gasto, remito manual, código de barras y selección de cliente en CtaCte.
- **GET → POST + CSRF** en: clientes (inactivar/activar), usuarios del panel (desactivar/activar), logout, categorías de MP, depósitos, materias primas, recetas (eliminar/inactivar), impuestos (dos rutas), cuentas contables, asientos, cta cte empresa, OP (cancelar/finalizar), gastos (aprobar/anular), sdcomp (anular), transferencias (recibir/anular), unidades de medida y tenants/usuarios del panel admin.
- **Eliminado** `NotaspedidoController::anularviejo()` (endpoint legacy sin CSRF).
- **Quedan como GET** solo la regeneración de PDFs (no muta datos de negocio) y las páginas de confirmación de anulación de devoluciones/NP (el POST real ya lleva token).

### 1.1 RBAC dinámico por tenant — ✅ implementado (30/11/2026)

- **Migraciones:** tenant **053** (`roles` + `roles_permisos`) y master **007** (`user_tenant.rol_clave` + backfill desde `users.rol`).
- **Catálogo único:** `app/config/permisos.php` (módulos, acciones, menú, defaults y mapeo controlador/método → permiso). Permiso = `modulo.accion`.
- **Modelo/seeding:** `app/models/Rol.php` crea los roles de sistema y sus permisos por defecto en la primera request con tenant (`Rol::asegurarSistema()`).
- **Rol efectivo:** `Auth::getRolEfectivo()` usa `user_tenant.rol_clave`; `users.rol` queda como fallback global y para SUPERADMIN. Un usuario puede tener roles distintos por empresa.
- **Autorización:** `app/core/Access.php` + middleware en `Router` (`Access::permitidoParaRuta()`). El menú (`views/layout/menu.php`) se arma desde el catálogo y solo oculta links; el Router es la autoridad.
- **UI:** `RolesController` (`/roles`) crea/edita roles custom y edita los de sistema (ADMIN inmutable). `Empresa → Usuarios` asigna el rol por empresa; el selector no incluye ADMIN y el backend lo rechaza. El ADMIN solo lo asigna el SUPERADMIN desde `/users`.
- **Reservado:** `usuarios.*` y `roles.*` solo los tiene ADMIN; no se pueden asignar a roles custom. `ADMIN` tiene todos los permisos de forma implícita.
- **Defaults:** ADMIN todo; USUARIO operación W, finanzas/admin — y listas R; GERENTE finanzas W y operación R; VISITOR operación R y finanzas —.
- **Fix adicional:** `function_exists('Auth')` → `class_exists('Auth')` en `config.php`, `Access` y `Rol`. El chequeo viejo era siempre falso y hacía que `config('empresa')` y `empresaLog()` cayeran al fallback.
- **Verificación local:** migraciones aplicadas en `app_master` + 3 tenants; roles sembrados (ADMIN/GERENTE 78/USUARIO 89/VISITOR 21 permisos); pruebas ADMIN/USUARIO/GERENTE/VISITOR y rol custom (crear presupuestos sin aprobar, remitir sin editar NP, sin usuarios/roles); menú filtrado por rol; `php -l` en **318 archivos, 0 errores**.
- **Pendiente:** desplegar y correr las migraciones 053/007 en producción; probar con usuarios reales.

### 1.4 XSS: barrido completo y normalización de salidas — ✅ código listo (30/11/2026)

- **Salidas PHP:** todas las salidas simples de datos en HTML pasan por `e()` (o `htmlspecialchars()` en PDFs/mails), incluyendo nombres, CUIT, direcciones, emails, usuarios, observaciones, motivos, estados, códigos, fechas, IDs y números. En la NP, las observaciones usan `nl2br(e(...))`.
- **JavaScript en atributos:** se agregó `js()` a `app/helpers/validationHelper.php` para valores JS dentro de atributos HTML (`onclick`, `onsubmit`, etc.). Devuelve JSON escapado para HTML y evita que comillas o `</script>` rompan el atributo o el string JS. Se aplicó en confirmaciones, modales de cuentas/impuestos y apertura de formularios.
- **Bloques `<script>`:** los arrays y objetos inyectados usan `json_encode(...)` con `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT` (`PRODUCTOS`, `NOMENCLADORES`, `PRECIOS_LISTAS`, detalle de OC, recetas, gastos, etc.). En los formularios con `innerHTML` se usan helpers `escapeHtml`/`escAttr`.
- **Flash y PDFs/mails:** los mensajes directos de `$_SESSION` se escapan; logos, empresa, cliente, remito, números y campos de devolución se escapan en PDFs y mails.
- **Normalización:** IDs a `(int)`, importes/cantidades a `(float)`, fechas con `date()`/`e()`, y las clases CSS se resuelven con mapas estáticos. La única variable que sigue siendo HTML intencional es `$op[4]` en `admin/backups.php` (texto estático con `<code>`).
- **Guardia repetible:** `php app/helpers/check_escaping.php` recorre las vistas y falla si encuentra una salida simple de datos sin `e()`/`js()`/`htmlspecialchars()`. Resultado actual: **192 vistas revisadas, 0 hallazgos**.
- **Verificación:** `php -l` en **140+ archivos** sin errores; smoke test de más de 100 rutas de tenant y panel admin con **0 fatales**, **0 warnings nuevos** y **0 etiquetas HTML escapadas accidentalmente**; scripts inline validados con `node --check`; payloads `<script>…</script><img …>` sin salida cruda en NP, presupuestos, devoluciones, PDFs y mails.
- **Pendiente:** desplegar y repetir el smoke test en producción.

### 1.5 Adjuntos: MIME real y descarga segura — ✅ código listo (30/11/2026)

- `Adjunto::mimeReal()` detecta el MIME real con `finfo` (fallback `mime_content_type`). Si no se puede verificar, **no se guarda** el archivo.
- Se bloquean HTML, XHTML, SVG, JavaScript, PHP y variantes `x-httpd-php`. En los ABM de producto/materia prima/receta el MIME debe coincidir exactamente con la extensión.
- La descarga vuelve a verificar el MIME del archivo en disco antes de decidir `inline`: solo PDF/imágenes verificadas se sirven inline; el resto va como `attachment` + `application/octet-stream` + `nosniff`.
- Logo de empresa: MIME real + `getimagesize`, y el MIME debe coincidir con la extensión.
- Prueba local con archivos reales: PDF/PNG/JPEG válidos detectados; HTML disfrazado de PDF, SVG disfrazado de JPG y PHP disfrazado de JPG rechazados como peligrosos.

### 1.7 MFA (TOTP) para todos los usuarios — ✅ código listo (01/12/2026)

- Migración master **010**: `users.mfa_*` + tabla `mfa_recovery_codes`; secreto Base32 de 160 bits, códigos de 6 dígitos y ventana ±30s (`app/helpers/Totp.php`, RFC 6238 probado con vectores oficiales).
- **Todos los usuarios** quedan pendientes después del password y **deben** verificar TOTP o un código de recuperación. Si todavía no configuró MFA, se le exige el alta antes de entrar. Aplica a SUPERADMIN, ADMIN, USUARIO, GERENTE_FINANCIERO, VISITOR y roles custom.
- Alta: clave manual y URI `otpauth://` (sin QR externo), confirmación con código, 8 códigos de recuperación de un solo uso (hash en BD) que se muestran una única vez. Después de guardarlos, “Continuar” lleva al panel o al selector de empresa.
- Replay protegido con `mfa_last_used_step`; fallos de MFA cuentan para el rate limit; activar/desactivar MFA incrementa `session_version`; `Auth::requireLogin()` exige `mfa_verified` para cualquier usuario con MFA. La master **012** invalida las sesiones existentes al desplegar MFA para todos.
- Bootstrap: si falta la 010, el SUPERADMIN puede entrar con aviso para aplicarla; los usuarios comunes quedan bloqueados hasta que el schema esté listo.
- Reset de emergencia por consola: `php app/helpers/mfa_reset.php --email=... --yes` (desactiva MFA, borra códigos y cierra sesiones; queda auditado como crítico).
- Probado local: login de SUPERADMIN y USUARIO queda pendiente sin `user_id`; alta activa MFA y genera 8 códigos; verificación TOTP completa la sesión; código de recuperación funciona una sola vez; `/auth/continuar` selecciona la empresa del usuario normal; desactivación limpia todo.
- **MFA por empresa (08/12/2026):** master **013** agrega `tenants.mfa_habilitado` (default 1). El superadmin lo activa/desactiva desde el alta/edición de empresa y con el botón de escudo del listado/detalle (`/admin/toggle-mfa/{id}`, POST + CSRF, evento `TENANT_MFA_CAMBIADO`). Con la empresa en 0, sus usuarios entran solo con password; al reactivarlo se les vuelve a pedir MFA. El SUPERADMIN siempre exige MFA y el default conserva el comportamiento anterior. Probado local: migración 013 aplicada, `User::mfaRequerido()` responde según la empresa, toggle y restauración del valor, vistas del panel renderizadas.

### 2.3 Auditoría de seguridad — ✅ código listo (30/11/2026)

- Migración master **011**: tabla `audit_log` (tenant, usuario, evento, severidad, IP, user-agent, detalle JSON, fecha) con índices por fecha/evento/usuario/tenant.
- Modelo `AuditLog` + helper `AuditLog::registrar()`; nunca guarda passwords, tokens, códigos MFA ni secretos.
- Eventos registrados: login OK/fallido/bloqueado, logout, MFA activado/fallido/OK/recuperación/bloqueo/reset, cambios de contraseña/perfil, usuarios y roles, asignaciones/remociones de tenants, migraciones, backups y permisos denegados.
- Alertas: los eventos `critical` se envían por email a `ALERT_EMAIL` (fallback `SMTP_FROM`) si `AUDIT_ALERTS` no está en `false`.
- Panel: `/admin/audit` con filtros por severidad, evento, empresa y fechas, y resumen info/warning/critical.
- Probado local: migración aplicada; inserción/consulta de eventos; vista admin renderiza; `check_escaping` sin hallazgos.

### Resto de Fase 1

| ID | Acción | Estado |
|---|---|---|
| 1.1 | RBAC dinámico: roles por tenant, permisos `modulo.accion`, menú y middleware | ✅ Implementado y verificado en producción (053/007) |
| 1.2 | Cobertura de autorización/RBAC | 🟡 `test_rbac.php` estático en verde; faltan pruebas HTTP con cada rol real |
| 1.4 | Barrido de `e()`/`js()` en todas las vistas, PDFs y mails | ✅ Código listo; falta desplegar y probar en producción |
| 1.5 | Adjuntos: MIME real siempre, `attachment` por defecto, `nosniff` | ✅ Código listo y probado local; falta desplegar |
| 1.6 | Cabeceras de seguridad + CSP | ✅ `public/.htaccess` + `check_seguridad.php`; verificado local |
| 1.7 | Rate limit de login + política de contraseñas + MFA para **todos los usuarios** | ✅ Rate limit + PasswordPolicy + TOTP/recovery; falta desplegar |
| 1.8 | Timeout de sesión + invalidar al cambiar contraseña | ✅ Timeout 30 min + `session_version` (cambio de contraseña cierra sesiones viejas) |
| 1.9 | Logs fuera del webroot + manejador global de errores | ✅ Logs por tenant + manejador de excepciones/fatales con página 500 |
| 1.10 | Warnings/deprecated | ✅ `$alertasStock` y `stock_actual` corregidos |
| 2.1 | CI + análisis estático | 🟡 GitHub Action base (audit, lint, XSS, RBAC, deploy); faltan PHPStan/PHPCS/Semgrep/gitleaks |
| 2.3 | Tabla `audit_log` + alertas de eventos de seguridad | ✅ Código listo y probado local; falta desplegar |
| 2.7 | Quitar `password_hash` de las BD de tenant | ✅ Migración 054 + `syncToTenant` sin hash; probado local |
| 2.8 | Backups cifrados + prueba de restauración | 🟡 Cifrado AES-256 y backup master real probados; falta restaurar en BD aislada |

---

## Cómo actualizar este registro

1. Al cerrar un ítem, cambiar el estado en la tabla de Fase 0.
2. Agregar una entrada en la bitácora con fecha, archivos tocados y evidencia (comando/salida o captura).
3. Si un ítem queda pendiente de producción, dejarlo en 🟡 y anotar exactamente qué falta.
4. No borrar entradas viejas: la trazabilidad es parte del control.
