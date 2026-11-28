# Relevamiento de seguridad y calidad estructural

**Sistema:** ERP Alimentos Triba (PHP 8.2 / MariaDB 10.4, multi-tenant)
**Fecha:** 28/11/2026
**Marco de referencia:** ISO/IEC 27034-1/-2 (Application Security Life Cycle), ISO/IEC 27001:2022 Anexo A 8.26 (y controles vecinos), ISO/IEC 5055:2021 (calidad estructural del software)
**Tipo de evaluación:** revisión estática de código + verificación de exposición HTTP en el entorno local. No incluye pentest dinámico, revisión de infraestructura de hosting ni análisis de la base productiva.

---

## 0. Ficha del relevamiento

| Ítem | Detalle |
|---|---|
| Alcance | `app/` completo (41 controladores, 53 modelos, 184 vistas, ~57.700 líneas PHP), `public/`, `storage/`, configuración, dependencias y artefactos del repositorio |
| Método | Lectura de código, búsqueda de patrones (CWE), `composer audit`, `php -i`, prueba de acceso HTTP a archivos sensibles |
| Normas | ISO 27034 (ASLC), ISO 27001 A.8.26 + A.8.25/A.8.28/A.8.29/A.8.15/A.8.5/A.8.2, ISO 5055 (4 dimensiones / prácticas CWE) |
| Limitaciones | Sin credenciales para probar roles en vivo; sin acceso al Apache/hosting real; la exposición HTTP se validó contra el entorno local (`http://localhost/app`) que replica el layout de deploy documentado en `AGENTS.md` |
| Documentos usados | `README.md`, `CONTEXT.md`, `AGENTS.md`, `composer.json/lock`, `.env` (solo claves, valores redactados) |

### Escala de severidad

| Nivel | Criterio |
|---|---|
| **Crítica** | Compromiso directo de confidencialidad/integridad/disponibilidad, o toma de control de la plataforma/empresa sin credenciales válidas |
| **Alta** | Permite escalar privilegios, robar sesión, ejecutar script en el navegador de un admin o tumbar el servicio con esfuerzo bajo |
| **Media** | Debilita defensas en profundidad, filtra información útil para un ataque o afecta integridad de datos de forma acotada |
| **Baja** | Higiene, configuración, deuda técnica sin explotación directa |

---

## 1. Resumen ejecutivo

El código tiene una **base de ingeniería por encima de la media** de un ERP a medida: uso consistente de *prepared statements*, CSRF generalizado, `password_hash`, almacenamiento privado de PDFs fuera del webroot, backups fuera del webroot con verificación de entorno, migraciones versionadas y transacciones con `FOR UPDATE` en operaciones de stock/caja.

El problema es que **el perímetro de despliegue anula buena parte de esos controles** y **la autorización por rol no está implementada**, solo dibujada en el menú:

1. **El `.env` se descarga por HTTP** con las credenciales de MySQL y del SMTP. Verificado: `GET http://localhost/app/.env` devuelve el archivo completo. Es el hallazgo más grave y se corrige en minutos.
2. **Cualquier usuario logueado del tenant (incluido un `VISITOR`) puede administrar la empresa y los usuarios**: `EmpresaController::requireEmpresaAdmin()` solo valida que haya tenant. Un `VISITOR` puede crear un usuario `ADMIN`, o resetear la contraseña del `ADMIN` existente y entrar como él. Escalamiento de privilegios completo dentro de la empresa.
3. **Hay XSS almacenado** en ABM de clientes/proveedores y en adjuntos (MIME controlado por el cliente servido `inline`), y **varias dependencias con CVEs** (dompdf y PhpSpreadsheet) que procesan archivos subidos por usuarios.
4. **No existe un proceso de desarrollo seguro formal**: sin tests, sin CI, sin análisis estático, sin gestión de vulnerabilidades, sin registro de auditoría de eventos de seguridad. Eso es exactamente lo que evalúa ISO 27034 y lo que impide sostener los controles técnicos en el tiempo.

**Veredicto:** seguridad *técnica de base* aceptable; seguridad *de aplicación y de proceso* insuficiente. No es un sistema "inseguro de punta a punta", es un sistema con controles buenos mal aplicados y un proceso de desarrollo que no los verifica.

### Puntaje por dominio (0 = inexistente, 5 = maduro)

| Dominio | Puntaje | Comentario |
|---|---:|---|
| Gestión de secretos y despliegue | **1/5** | `.env`, `error_log`, dumps y artefactos servidos por HTTP |
| Autenticación | **2/5** | Hash correcto, pero sin rate limit, sin regenerar sesión, sin chequear `activo` |
| Autorización | **1/5** | RBAC definido pero no aplicado en 34/41 controladores |
| Prevención de inyección SQL | **4/5** | PDO preparado en casi todo; quedan interpolaciones con cast |
| Codificación de salida (XSS) | **2/5** | 3.869 `<?=` vs 1.101 `htmlspecialchars`; hay XSS almacenado |
| CSRF | **4/5** | Muy cubierto; faltan casos puntuales y GETs que mutan |
| Gestión de archivos | **3/5** | Whitelist y storage privado; MIME de cliente y sin AV |
| Criptografía / contraseñas | **4/5** | `password_hash`/`password_verify`; falta política y rehash |
| Logging y monitoreo | **2/5** | Logs útiles pero públicos, sin auditoría de seguridad ni alertas |
| Dependencias | **2/5** | 10 avisos (4 high) en 2 paquetes |
| Confiabilidad | **3/5** | Transacciones presentes; warnings en producción y N+1 |
| Mantenibilidad | **2/5** | Archivos de 1.977 líneas, duplicación, carpetas typo, código muerto |
| Proceso SDLC / 27034 | **1/5** | Sin tests, CI, análisis estático ni gates |

---

## 2. Hallazgos

### Tabla resumen

| ID | Hallazgo | Sev. | CWE | ISO 5055 | 27001 |
|---|---|---|---|---|---|
| **C-01** | `.env` y artefactos sensibles accesibles por HTTP | Crítica | CWE-538, CWE-522 | Security / Confidentiality | A.8.26, A.8.12, A.5.33 |
| **C-02** | Sin autorización por rol: `VISITOR` administra empresa y usuarios | Crítica | CWE-862, CWE-269 | Security / Integrity | A.8.26, A.5.15, A.8.2 |
| **C-03** | XSS almacenado en ABM y en descarga de adjuntos | Crítica | CWE-79, CWE-436 | Security / Integrity | A.8.26, A.8.28 |
| **C-04** | Dependencias con CVEs explotables por archivos subidos | Crítica | CWE-1395, CWE-1104 | Security / Reliability | A.8.26, A.8.8 |
| **A-01** | Gestión de sesión débil (sin regenerar, sin timeout, cookie sin `Secure`) | Alta | CWE-384, CWE-613, CWE-614 | Security / Authenticity | A.8.5, A.8.26 |
| **A-02** | Login sin rate limiting ni bloqueo; registro público; política de 6 caracteres | Alta | CWE-307, CWE-521, CWE-620 | Security / Authenticity | A.8.5, A.5.15 |
| **A-03** | Usuarios desactivados pueden iniciar sesión | Alta | CWE-285 | Security / Integrity | A.8.26, A.5.18 |
| **A-04** | CSRF faltante en endpoints que mutan estado (y GETs que mutan) | Alta | CWE-352 | Security / Integrity | A.8.26 |
| **A-05** | Sin cabeceras de seguridad (CSP, HSTS, `nosniff`, `X-Frame-Options`) | Alta | CWE-693, CWE-1021 | Security / Confidentiality | A.8.26 |
| **A-06** | `error_log` público con rutas, SQL y stack traces; `expose_php` | Alta | CWE-209, CWE-532 | Security / Confidentiality | A.8.15, A.8.26 |
| **A-07** | Sin auditoría de eventos de seguridad ni alertas | Alta | CWE-778 | Security / Non-repudiation | A.8.15, A.8.16 |
| **M-01** | Hashes de contraseña replicados en cada BD de tenant | Media | CWE-522 | Security / Confidentiality | A.8.24, A.5.33 |
| **M-02** | Codificación en la entrada en vez de en la salida (doble codificación) | Media | CWE-116, CWE-20 | Reliability / Integrity | A.8.28 |
| **M-03** | Uploads: MIME declarado por el cliente, sin antivirus ni límites por tenant | Media | CWE-434, CWE-436 | Security / Integrity | A.8.26, A.8.28 |
| **M-04** | Interpolación SQL residual y scripts sueltos en el webroot | Media | CWE-89, CWE-94 | Security / Integrity | A.8.28 |
| **M-05** | Complejidad, duplicación y código muerto | Media | CWE-1041, CWE-1077 | Maintainability | A.8.28, A.8.32 |
| **M-06** | Sin tests, CI ni análisis estático | Media | CWE-1059 | Maintainability / Reliability | A.8.29, A.8.25 |
| **M-07** | Warnings en producción y manejo de errores inconsistente | Media | CWE-703, CWE-390 | Reliability | A.8.26 |
| **M-08** | Consultas N+1 en bucles de documentos | Media | CWE-1049 | Performance efficiency | A.8.26 |
| **B-01** | `datamysqlorange.txt` con datos de hosting en el repo local | Baja | CWE-538 | Security / Confidentiality | A.5.33 |
| **B-02** | Logout por GET y acciones destructivas por GET | Baja | CWE-352 | Security / Integrity | A.8.26 |
| **B-03** | Backups sin cifrado ni prueba de restauración documentada | Baja | CWE-311 | Security / Confidentiality | A.8.13 |
| **B-04** | Superficie de deploy: `vendor/`, `*.sql`, `*.md` bajo el webroot | Baja | CWE-538 | Security / Confidentiality | A.8.26 |

---

### C-01 — `.env` y artefactos sensibles accesibles por HTTP

**Evidencia**

- `C:\xampp\htdocs\app\.env` (363 bytes) existe en disco y **no hay `.htaccess` en la raíz del proyecto**. El webroot documentado es `C:\xampp\htdocs` y la app vive en `/app`, por lo que `http://localhost/app/.env` se sirve como archivo estático.
- Verificado con `GET http://localhost/app/.env`: devuelve `DB_MASTER_*`, `DB_*` y `SMTP_*` completos (contraseña SMTP incluida; valor redactado acá).
- También se sirven: `error_log` (191 KB), `app/config/Database/CopiaDB_Dev.sql` (33 KB, esquema completo), `CopiaDB_Dev_Mejoras.sql` (37 KB), `datamysqlorange.txt` (host y nombre de BD de hosting) y todos los `.sql` de `app/helpers/squemadb/`.
- Solo existen dos `.htaccess`: `public/.htaccess` (rewrite) y `storage/.htaccess` (`Require all denied`). Ninguno protege la raíz del proyecto.

**Impacto**

Quien pueda pedir `/app/.env` obtiene credenciales de la BD maestra y de los tenants, y la cuenta SMTP. Con eso: lectura/escritura directa de todas las empresas, suplantación de mails salientes y, si el MySQL está expuesto, compromiso total sin pasar por la aplicación. No requiere autenticación ni interacción del usuario.

**Remediación**

1. Inmediato: bloquear en Apache todo lo que no sea `public/`. Opción A (recomendada): el *DocumentRoot* del sitio debe ser `.../app/public`. Opción B (si no se puede tocar el vhost): `.htaccess` en `C:\xampp\htdocs\app` con:
   ```apache
   Options -Indexes
   <FilesMatch "(^\.env|^composer\.(json|lock)$|^error_log$|\.sql$|\.md$|^datamysqlorange\.txt$)">
       Require all denied
   </FilesMatch>
   RedirectMatch 403 ^/app/(app|storage|vendor|docs)(/|$)
   ```
   (Cuidado: no bloquear `/app/public`, que es la única ruta que debe quedar.)
2. Rotar **todas** las credenciales que estaban en ese archivo (MySQL master/tenant y SMTP), asumiendo compromiso.
3. Revisar logs de acceso de Apache/hosting por pedidos a `.env`, `error_log` y `*.sql`.
4. Mover `error_log` y los dumps fuera del árbol publicado (o a `storage/`).
5. Reemplazar el usuario `root` sin contraseña por un usuario de BD con permisos mínimos por base.

**Criterio de aceptación:** `curl -i http://host/app/.env` → 403/404; ídem `error_log`, `*.sql`, `datamysqlorange.txt`; credenciales rotadas y documentadas.

---

### C-02 — Sin autorización por rol: `VISITOR` administra la empresa y sus usuarios

**Evidencia**

- `app/core/Auth.php:125` `requireTenant()` solo valida login + tenant. No mira el rol.
- Solo 7 de 41 controladores tienen algún chequeo de rol (`AdminController`, `ContabilidadController`, `ConfiguracionesController`, `EmailController`, `EmpresaController`, `NumeradoresController`, `UsersController`). **34 no tienen ninguno** (Productos, Remitos, Cobros, Gastos, Presupuestos, Notas de pedido, Producción, Cheques, Ctacte, etc.).
- `app/controllers/EmpresaController.php:12`:
  ```php
  private function requireEmpresaAdmin(): void{
      Auth::requireLogin();
      Auth::requireTenant();   // ← no verifica rol
  }
  ```
  A pesar del nombre, cualquier usuario del tenant entra a `/empresa`, `/empresa/edit`, `/empresa/users`, `/empresa/create-user`, `/empresa/edit-user/{id}`.
- `EmpresaController::createUser()` permite `ADMIN` (es asignable en tenant: `Role::canAssignInTenant()`), y `editUser()` permite cambiar la contraseña de **cualquier** usuario de la empresa, incluido el `ADMIN` actual, sin conocer la anterior.
- `app/views/layout/header.php:198` oculta el menú Empresa con `Auth::isEmpresaAdmin()`, pero eso es solo cosmético: la ruta responde igual por URL directa.
- `EmpresaController::removeUser()` es GET y no valida CSRF.
- Contabilidad tiene endpoints que solo llaman `requireTenant()` (`ContabilidadController.php:499,512,557,571`) mientras el resto usa `requireAdmin()`.

**Impacto**

Un `VISITOR` (rol pensado como solo lectura) puede: editar datos fiscales de la empresa, subir el logo, crear usuarios `ADMIN`, cambiar el rol de cualquier usuario, resetear la contraseña del administrador y loguearse como él. Es **toma de control total del tenant**. En módulos operativos, además, puede emitir remitos, registrar cobros/pagos y mover stock, con impacto contable y de inventario.

**Remediación**

1. Implementar RBAC real, no chequeos ad-hoc: una matriz `rol → módulo → acción` (`ver`, `crear`, `editar`, `anular`, `exportar`) y un middleware en `Router` o en `Controller::__construct()` que aplique la política antes de invocar el método.
2. Mínimo inmediato: `EmpresaController::requireEmpresaAdmin()` debe exigir `ADMIN` (no `USUARIO`); `ConfiguracionesController` y `EmailController` también deberían ser `ADMIN`.
3. En `VISITOR`: bloquear todo método mutante (`create/store/update/delete/anular/*`). En `USUARIO` (Operario): permitir operación diaria, bloquear usuarios/empresa/configuración/contabilidad.
4. `createUser`/`editUser`: solo `ADMIN`; impedir que un usuario se asigne un rol superior al propio; impedir editar/resetear a un usuario de rol superior; no permitir cambiarse el rol a sí mismo.
5. Convertir `removeUser` a POST + CSRF y exigir `ADMIN`.
6. Tests de autorización por rol (ver M-06) que fallen si una ruta mutante queda sin control.

**Criterio de aceptación:** matriz de acceso versionada + suite que pruebe, por cada rol, 200/403 en cada ruta sensible; un `VISITOR` no puede ejecutar ninguna acción mutante ni acceder a Empresa/Configuración/Email.

---

### C-03 — XSS almacenado en ABM y en descarga de adjuntos

**Evidencia**

- `app/controllers/ClientesController.php:54`: en `edit()` se guarda `$_POST` **sin sanear** (`$this->cliente->update($id, $_POST)`), mientras `create()` sí aplica `htmlspecialchars` (antipatrón distinto, ver M-02).
- Vistas que imprimen datos del cliente sin escapar:
  - `app/views/clientes/index.php:24-26`: `<?= $c['cuit'] ?>`, `<?= $c['email'] ?>`, `<?= $c['telefono'] ?>`
  - `app/views/clientes/form.php:5-20`: `value="<?= $cliente['razon_social'] ?? '' ?>"`, `cuit`, `email`, `telefono`, `direccion`
  - `app/views/clientes/show.php:4-9`, `app/views/proveedores/index.php`, `app/views/notas_pedido/show.php`, `app/views/devoluciones/show.php`, `app/views/cta_cte/pago_deudas.php:1`, entre otras.
- Métrica global: 3.869 `<?=` contra 1.101 `htmlspecialchars` en 184 vistas.
- **XSS vía adjuntos:** `app/models/Adjunto.php:109` guarda como MIME el `type` que manda el navegador (`$file['type']`) para los módulos que no son ABM, y `app/controllers/AdjuntosController.php:102-111` sirve el archivo `inline` con ese MIME y sin `X-Content-Type-Options: nosniff`. Un usuario puede subir `nota.txt` con `Content-Type: text/html` y contenido `<script>…</script>`; al abrirlo desde el ERP se ejecuta en el origen del ERP.

**Impacto**

Un usuario con permisos de edición (o un `VISITOR` gracias a C-02) puede dejar un script persistente que se ejecuta en el navegador del administrador: robo de cookies de sesión, acciones en nombre del admin, exfiltración de datos. Combinado con C-02 y A-01, es una cadena de compromiso completa.

**Remediación**

1. Escapar **en la salida**, siempre: helper `e($v)` (`htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8')`) y reemplazo sistemático en vistas. Para atributos, `e()`; para JSON embebido, `json_encode(... JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)`.
2. Dejar de codificar en la entrada: quitar `htmlspecialchars` de los controladores y migrar los datos ya codificados (des-escapar una vez, con script controlado y backup).
3. Adjuntos: detectar MIME real con `finfo` **siempre** (no solo en ABM), forzar `Content-Disposition: attachment` por defecto, `X-Content-Type-Options: nosniff`, y una lista blanca de MIME *servibles inline* (`application/pdf`, `image/jpeg`, `image/png`).
4. CSP restrictiva (ver A-05) como red de contención.

**Criterio de aceptación:** ningún `<?= $var ?>` sin `e()` en datos de usuario (verificable con regla Semgrep/PHPCS); prueba manual: cliente con `"><img src=x onerror=alert(1)>` no ejecuta en listado, ficha, PDF ni mail; adjunto `.txt` con MIME `text/html` se descarga como adjunto.

---

### C-04 — Dependencias con CVEs explotables por archivos subidos

**Evidencia** — `composer audit`:

| Paquete | Avisos | Ejemplo |
|---|---|---|
| `dompdf/dompdf` (<3.1.6) | 6 (4 medium, 2 low) | CVE-2026-56722 *local file read* vía SVG data-URI; CVE-2026-59942/59941/59943 DoS y *file existence oracle* |
| `phpoffice/phpspreadsheet` (≤5.9.0) | 4 (3 high, 1 medium) | CVE-2026-108357/108358/108359 XXE + DoS en lectores ODS/XmlScanner; CVE-2026-108360 SSRF |

El ERP **procesa archivos subidos por usuarios** con ambas librerías: `IOFactory::load($_FILES['archivo']['tmp_name'])` en `ProductosController:252`, `MateriasprimasController:224`, `ListaspreciosController:259`; y genera PDFs con datos de usuario en `PdfService`.

**Impacto**

Un usuario autenticado puede subir un XLSX/ODS malicioso (XXE → lectura de archivos del servidor, o agotamiento de CPU/memoria) o inducir la generación de un PDF con un SVG manipulado (lectura local). Con `max_execution_time = 0` y `post_max_size = 40M`, el DoS es realista.

**Remediación**

1. `composer update dompdf/dompdf phpoffice/phpspreadsheet --with-dependencies` a versiones ≥3.1.6 y ≥5.9.1 (verificar disponibilidad y compatibilidad).
2. Agregar `composer audit` como gate obligatorio en CI y en cada deploy.
3. Limitar tamaño y tiempo de procesamiento de importaciones (`set_time_limit`, límite de filas, `memory_limit` acotado por request).
4. Evaluar `dompdf` con `isRemoteEnabled=false` y `chroot` al directorio de trabajo.

**Criterio de aceptación:** `composer audit` sin avisos high/critical; importación de un archivo de 20 MB acotada por tiempo y memoria.

---

### A-01 — Gestión de sesión débil

**Evidencia**

- `app/controllers/AuthController.php:76-78` setea `user_id`, `user_nombre`, `user_rol` **sin `session_regenerate_id(true)`** → fijación de sesión (CWE-384).
- No hay expiración por inactividad ni absoluta; `session.gc_maxlifetime = 1440` es del servidor, no de la aplicación.
- `app/bootstrap.php:11`: `ini_set('session.cookie_secure', 0)` hardcodeado (comentario "cambiar a 1 en producción"), aunque el deploy productivo es HTTPS (`https://erpcliente.dmtech.com.ar`).
- `php -i`: `session.use_strict_mode = Off`, `session.cookie_httponly = Off` a nivel php.ini (el bootstrap lo fuerza a 1, pero depende del orden de carga).
- El rol se guarda además en `$_SESSION['user_rol']`, que puede quedar desactualizado si a un usuario se le cambia el rol (aunque las verificaciones reales usan `User::findById`, es una fuente de confusión).

**Impacto**

Si un atacante obtiene un ID de sesión (XSS de C-03, red, log), puede fijarlo antes del login y quedar autenticado como la víctima. Sin timeout, una sesión robada vive indefinidamente.

**Remediación**

- `session_regenerate_id(true)` en login y en cambio de contraseña/rol.
- `session.use_strict_mode=1` (php.ini o `ini_set` antes de `session_start`).
- `cookie_secure=1` cuando `HTTPS` esté presente; `httponly=1`; `SameSite=Strict` (ya está).
- Timeout de inactividad (ej. 30 min) y absoluto (ej. 8 h) con redirect a login.
- Invalidar todas las sesiones del usuario al cambiar contraseña (tabla de sesiones o *token version*).

**Criterio de aceptación:** ID de sesión distinto antes/después del login; cookie con `Secure; HttpOnly; SameSite=Strict`; sesión expira por inactividad.

---

### A-02 — Login sin rate limiting, registro público y política débil

**Evidencia**

- `AuthController::login()` no tiene contador de intentos, backoff, captcha ni bloqueo. Tampoco hay registro de intentos fallidos más allá de un `error_log` con el email.
- `AuthController::register()` es una ruta pública (`Router` excluye `AuthController` de `requireLogin`) y crea usuarios en la BD maestra con verificación por mail, sin captcha ni límite.
- Contraseñas mínimas: 6 caracteres (`EmpresaController:205`, `PerfilController:64`). No hay requisitos de complejidad ni verificación contra filtraciones.
- `CobrosController`, `CtacteController`, etc. registran pagos; un ataque de credential stuffing contra el login es el vector de entrada más probable.

**Impacto**

Fuerza bruta/credential stuffing sobre cuentas con contraseñas de 6 caracteres; creación masiva de cuentas (spam, consumo de recursos, ingeniería social).

**Remediación**

- Rate limit por IP + por cuenta (ej. 5 intentos / 15 min, backoff exponencial) y bloqueo temporal.
- Política de contraseña: mínimo 12, chequeo contra lista de filtradas (Have I Been Pwned k-anonymity o lista local), y `password_needs_rehash`.
- MFA (TOTP) obligatorio para `SUPERADMIN` y recomendado para `ADMIN`.
- Deshabilitar `register` público o pasarlo a invitación emitida por un admin; captcha si se mantiene.
- No registrar el email completo en logs de fallo (enmascarar).

**Criterio de aceptación:** 6º intento fallido responde 429/bloqueo; contraseñas <12 rechazadas; alta de usuario solo por invitación.

---

### A-03 — Usuarios desactivados pueden iniciar sesión

**Evidencia**

- `app/models/User.php:24`: `SELECT * FROM users WHERE email = :email` — no filtra `activo = 1`.
- `AuthController::login()` verifica `email_verificado` y `password_verify`, pero **nunca** `activo`.
- `User::setActive()` existe y el panel admin lo usa, pero la baja no impide el login.

**Impacto**

Un empleado desvinculado o una cuenta comprometida que se "desactiva" sigue teniendo acceso completo. Rompe el control de bajas (A.5.18 / A.8.2).

**Remediación:** filtrar `activo = 1` en `findByEmail` y volver a verificar `activo` en cada request (o al menos en `requireLogin`). Al desactivar, invalidar sesiones activas y `remember` tokens.

**Criterio de aceptación:** usuario con `activo = 0` recibe "credenciales inválidas" y sus sesiones existentes se cortan.

---

### A-04 — CSRF faltante en endpoints que mutan estado

**Evidencia**

La cobertura es buena (la mayoría de los POST validan `Csrf::validate`), pero hay excepciones:

- `app/controllers/CreditosController.php:300` `cancelar()`: POST sin validación CSRF → cancela un crédito bancario.
- `app/controllers/NotaspedidoController.php:445` `anularviejo()`: POST sin CSRF (método marcado como "viejo" pero todavía ruteable).
- `EmpresaController::removeUser()` (GET) y `AuthController::logout()` (GET): mutan estado sin token.
- `AuthController::switchTenant()` (GET) cambia el tenant de la sesión sin token.
- `AdjuntosController` y otros validan CSRF, pero la verificación no es un middleware: un método nuevo puede olvidarla.

**Impacto**

Un sitio externo puede inducir a un admin logueado a cancelar créditos, anular NPs o remover usuarios. Impacto acotado pero real.

**Remediación**

- Middleware CSRF global para todo método no `GET/HEAD/OPTIONS`, con exclusión explícita y justificada.
- Convertir acciones destructivas a POST (logout, removeUser, switchTenant).
- Eliminar `anularviejo()` y cualquier endpoint legacy.

**Criterio de aceptación:** ninguna ruta mutante sin token; GETs idempotentes.

---

### A-05 — Sin cabeceras de seguridad

**Evidencia**

- Única cabecera de seguridad en todo el código: `X-Content-Type-Options: nosniff` en `AdminController.php:1097` (para backups).
- No hay `Content-Security-Policy`, `Strict-Transport-Security`, `X-Frame-Options`, `Referrer-Policy` ni `Permissions-Policy`.
- El layout carga Bootstrap y JS propios; una CSP razonable es viable con `script-src 'self'` y nonces para los `<script>` inline.

**Impacto**

Clickjacking sobre el ERP, amplificación de XSS, downgrade de HTTPS, filtración de URLs con datos en el `Referer`.

**Remediación:** cabeceras en `public/index.php` (o Apache) para todas las respuestas; CSP en modo `Report-Only` primero, luego enforce; HSTS solo cuando el HTTPS esté estable.

**Criterio de aceptación:** `curl -I` muestra CSP, HSTS, `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy: no-referrer`.

---

### A-06 — `error_log` público y trazas internas

**Evidencia**

- `http://localhost/app/error_log` devuelve 191 KB con: rutas absolutas (`C:\xampp\htdocs\app\...`), nombres de bases (`tenant_pistachos`, `tenant_dmtech`), SQL completo de migraciones, stack traces, errores de conexión y hasta rutas de scripts de prueba (`C:\Users\DmTech\AppData\Local\Temp\opencode\...`).
- `php -i`: `expose_php = On` (header `X-Powered-By: PHP/8.2.12`), `display_errors = Off` (correcto), `max_execution_time = 0`.

**Impacto**

Reconocimiento gratis: versión de PHP, estructura de directorios, nombres de BD, tablas y consultas. Facilita ataques dirigidos y expone información de terceros (tenants).

**Remediación**

- Mover logs fuera del webroot (`storage/empresa_{id}/logs` ya existe; el `error_log` global debe ir a `storage/logs/` o a syslog).
- `expose_php = Off`.
- `max_execution_time` acotado (30-60 s) y límites por operación pesada.
- Revisar y limpiar el log actual (contiene datos de producción).

**Criterio de aceptación:** `error_log` no accesible por HTTP; `X-Powered-By` ausente; tiempo máximo de request acotado.

---

### A-07 — Sin auditoría de eventos de seguridad

**Evidencia**

- No hay tabla de auditoría ni un logger de seguridad. Los logs son operativos (`empresaLog`, `error_log`, `mails_log`), con formato libre y sin retención definida.
- No se registran: login exitoso/fallido con IP, cambios de rol, creación/desactivación de usuarios, accesos a comprobantes, exportaciones, cambios de configuración, anulaciones.
- `mails_log` registra envíos, pero no accesos ni cambios.

**Impacto**

Ante un incidente no se puede reconstruir quién hizo qué. ISO 27001 A.8.15/A.8.16 y 27034 lo exigen; además es la única forma de detectar C-02 en uso.

**Remediación**

- Tabla `audit_log` (tenant y master) con `usuario_id`, `rol`, `accion`, `entidad`, `entidad_id`, `antes`, `despues`, `ip`, `user_agent`, `created_at`.
- Registrar eventos de autenticación y de cambio de privilegios como mínimo.
- Retención mínima de 12 meses, acceso restringido, idealmente append-only.
- Alertas: N fallos de login, cambio de rol, alta de usuario ADMIN, acceso desde IP nueva.

**Criterio de aceptación:** los 10 eventos críticos quedan registrados y consultables desde el panel; alerta ante alta de ADMIN y ante 5 fallos de login.

---

### M-01 — Hashes de contraseña replicados en cada BD de tenant

**Evidencia:** `User::syncToTenant()` (`app/models/User.php:211-233`) copia `password_hash` a la tabla `users` de cada base de tenant. Es funcional (FK y nombre visible), pero multiplica la exposición: cada backup o dump de tenant contiene credenciales.

**Remediación:** en la tabla de tenant mantener solo `id`, `nombre`, `email`, `rol`, `activo`; el hash queda únicamente en la maestra. Si se necesita autenticación local, usar un identificador opaco.

---

### M-02 — Codificación en la entrada

**Evidencia:** `ClientesController::create()` aplica `htmlspecialchars` a los campos antes de guardar (`:23-33`), mientras `edit()` no (`:54`). Resultado: datos inconsistentes, búsquedas que no encuentran (`O&#039;Brien`), PDFs y mails con entidades visibles, y una falsa sensación de seguridad (XSS sigue presente por `edit` y por otras vistas).

**Remediación:** sanear tipo/formato en la entrada (validar, normalizar), **escapar en la salida**. Migrar los registros ya codificados con un script único y backup previo.

---

### M-03 — Uploads

**Evidencia**

- `Adjunto::guardar()` valida extensión contra whitelist (bien) y tamaño (10 MB), pero para módulos que no son ABM confía en `$file['type']` (cliente).
- En ABM sí valida MIME real (bien).
- `EmpresaController::update()` valida solo extensión del logo y guarda como `logo.{ext}` en `public/uploads` (sin MIME real, sin renombrar).
- No hay antivirus, cuarentena ni límite de almacenamiento por tenant.
- `Adjunto::guardarMultiples()` corta en el primer error (aceptable), pero no informa cuáles fallaron.

**Remediación:** MIME real siempre; nombres aleatorios (ya se hace en adjuntos); `nosniff` + `attachment` por defecto; AV (ClamAV) o al menos bloqueo de macros/objetos embebidos; cuota por tenant; validación de imágenes con `getimagesize`.

---

### M-04 — Interpolación SQL residual y scripts en el webroot

**Evidencia**

- La mayoría usa PDO preparado. Las interpolaciones encontradas usan cast `(int)` o nombres internos (ej. `"... WHERE id = " . (int)$tenantId`), lo que es aceptable.
- `app/helpers/seed_superadmin.php:24` interpola `$dbName` en un `query()` (script CLI, pero queda como precedente).
- `app/migrations/*.php` son scripts ejecutables y están bajo el webroot; al invocarlos por HTTP mueren por `BASE_PATH` indefinido, pero es superficie innecesaria.
- `Tenant::createDatabase()` interpola `{$dbname}` en `CREATE DATABASE`, mitigado por el regex `^[a-zA-Z0-9_]+$` en `AdminController:95` (correcto, pero la validación está lejos del uso).

**Remediación:** validar el nombre de BD dentro de `createDatabase()` (defensa en profundidad); mover scripts sueltos fuera de `app/`; convertir interpolaciones restantes a parámetros cuando el motor lo permita.

---

### M-05 — Complejidad, duplicación y código muerto

**Evidencia**

| Archivo | Líneas |
|---|---:|
| `app/controllers/AdminController.php` | 1.977 |
| `app/models/Ordenproduccion.php` | 1.690 |
| `app/models/Remitosalida.php` | 1.078 |
| `app/models/Notapedido.php` | 980 |
| `app/models/Cheque.php` | 953 |
| `app/views/remitos_salida/form_manual.php` | 758 |

- La consulta de datos de empresa está duplicada en 5 modelos (`Devolucion:461`, `Notapedido:879`, `Presupuesto:551`, `Remitosalida:54` y `:119`, `Sdcomp:472`).
- Carpetas duplicadas/typo: `app/helpers/squemadb/` y `app/helpers/sqlemadb/`; `app/helpers/migdiscontnuadas/`.
- Código muerto: `NotaspedidoController::anularviejo()`, `app/config/Cache.php` (sin referencias), métodos comentados.
- 365 métodos públicos en controladores; varios hacen validación + persistencia + PDF + mail en el mismo método.

**Impacto (ISO 5055 — Maintainability):** cada cambio es riesgoso, la revisión es difícil y los controles se aplican de forma desigual (justamente lo que pasó con autorización y CSRF).

**Remediación:** extraer un `EmpresaRepository`/`TenantInfoService`; dividir `AdminController` por dominio (Tenants, Backups, Migraciones, CtaCte); mover lógica de PDF/mail a servicios; borrar código muerto y carpetas typo con migración de referencias.

---

### M-06 — Sin tests, CI ni análisis estático

**Evidencia:** no hay PHPUnit, linter, formatter, CI ni scripts. La única verificación es `php -l`. `composer.json` no tiene `autoload` ni `scripts`.

**Impacto:** los hallazgos C-02, C-03 y A-04 son exactamente el tipo de defecto que un test de autorización/CSRF y un análisis estático detectan automáticamente. Sin red de seguridad, cada release puede reintroducirlos.

**Remediación (ver Fase 2):** PHPStan/Psalm nivel 5+, PHPCS con estándar PSR-12 + reglas de seguridad, Semgrep con reglas CWE-79/89/352/862, `composer audit`, y tests de integración de los flujos críticos con BD efímera.

---

### M-07 — Warnings en producción y manejo de errores inconsistente

**Evidencia (del `error_log`)**

- `HomeController.php:131` usa `compact('alertasStock', ...)` pero `$alertasStock` no existe → warning en **cada** carga del dashboard.
- `views/home/index.php:109` lee `$mp['stock_actual']` cuando la clave es `stock` → warning y cálculo de estado incorrecto.
- `Transferencia.php:62` declara un parámetro opcional antes de uno requerido → `Deprecated` en cada inclusión.
- 281 bloques `catch`; 2 vacíos; varios devuelven `$e->getMessage()` al usuario (fuga de detalles internos).

**Remediación:** manejador global de excepciones (`set_exception_handler`) con ID de correlación y mensaje genérico al usuario; log detallado solo en servidor; corregir los warnings; unificar el patrón de `catch`.

---

### M-08 — N+1 en documentos

**Evidencia:** bucles con consultas dentro en `Devolucion.php:357`, `Facturacompra.php:285`, `Ordencompra.php:190`, `Ordenproduccion.php:100/1336/1433`, `Sdcomp.php:35`, `Transferencia.php:327`. Impacto en listados y PDFs con muchas líneas.

**Remediación:** cargar detalles con un `IN (...)` y agrupar en memoria; medir con `EXPLAIN` y `performance_schema` antes/después.

---

## 3. Lo que está bien (mantener y formalizar)

1. **SQL:** `PDO::ATTR_EMULATE_PREPARES => false`, `ERRMODE_EXCEPTION`, *prepared statements* en la inmensa mayoría de las consultas. Es la defensa más importante y está bien hecha.
2. **CSRF:** token de 32 bytes por sesión y `hash_equals`, aplicado en casi todos los POST.
3. **Contraseñas:** `password_hash`/`password_verify` con `PASSWORD_DEFAULT`; sin MD5/SHA1.
4. **Aislamiento de archivos:** `storage/` fuera del webroot + `.htaccess` `Require all denied` + descarga por `readfile()`; los PDFs no tienen URL directa. Decisión correcta y documentada.
5. **Backups:** destino fuera del webroot con verificación de escritura, `--result-file` (evita UTF-16 de PowerShell), `comprobarEntorno()` y rechazo a fallar en silencio. Mejor que la media.
6. **Multi-tenant:** una BD por empresa, conexión posterior a la autenticación, `SUPERADMIN` separado del tenant, validación de pertenencia al cambiar de tenant.
7. **Migraciones:** versionadas por tenant y master, con guardas `information_schema` para MySQL/MariaDB. La disciplina de migraciones es sólida.
8. **Operaciones sensibles:** 63 `beginTransaction`, 18 `FOR UPDATE`, precios forzados desde el origen en remitos. Bien.
9. **Logs por tenant** y `mails_log`; mensajes flash centralizados.
10. **Modelo de roles** ya definido en `Role.php` (solo falta aplicarlo).
11. **Documentación interna** (`AGENTS.md`, `CONTEXT.md`) muy por encima de lo habitual; facilita auditorías.

---

## 4. Plan de acción

### Fase 0 — Contención (0-48 h)

| # | Acción | Cierra | Esfuerzo | Criterio de aceptación |
|---|---|---|---:|---|
| 0.1 | Bloquear `.env`, `error_log`, `*.sql`, `*.md`, `vendor/`, `app/` por Apache (o mover el *DocumentRoot* a `public/`) | C-01, A-06, B-04 | 1 h | `curl` a cada ruta → 403/404 |
| 0.2 | Rotar credenciales MySQL (master y tenants) y SMTP | C-01 | 2 h | Credenciales nuevas probadas; viejas invalidadas |
| 0.3 | Revisar logs de acceso por pedidos a `.env`/`error_log`/`*.sql` | C-01 | 1 h | Informe de accesos sospechosos |
| 0.4 | `composer update dompdf/dompdf phpoffice/phpspreadsheet` + `composer audit` | C-04 | 2 h | 0 avisos high/critical |
| 0.5 | Endurecer `EmpresaController` (solo `ADMIN`) y bloquear mutaciones a `VISITOR` en los módulos de mayor impacto (remitos, cobros, gastos, stock) | C-02 | 4 h | Prueba manual con usuario `VISITOR` → 403 |
| 0.6 | `session_regenerate_id(true)` en login + filtrar `activo` en `findByEmail` | A-01, A-03 | 1 h | ID cambia; usuario inactivo no entra |
| 0.7 | Escapar salida en clientes/proveedores (form, index, show) y migrar datos codificados | C-03 | 4 h | Payload de prueba no ejecuta |
| 0.8 | Deshabilitar `register` público o ponerlo tras invitación | A-02 | 1 h | `/auth/register` → 403 |

### Fase 1 — Endurecimiento (2 semanas)

| # | Acción | Cierra | Esfuerzo |
|---|---|---|---:|
| 1.1 | Matriz RBAC `rol × módulo × acción` + middleware en `Router`; aplicarla a los 41 controladores | C-02 | 5 d |
| 1.2 | Tests de autorización por rol para rutas mutantes | C-02 | 2 d |
| 1.3 | Middleware CSRF global + convertir GETs que mutan a POST + borrar endpoints legacy | A-04, B-02 | 1 d |
| 1.4 | Helper `e()` y barrido de vistas (empezar por las 20 con datos de usuario) | C-03 | 3 d |
| 1.5 | Adjuntos: MIME real siempre, `attachment` por defecto, `nosniff`, límites | C-03, M-03 | 1 d |
| 1.6 | Cabeceras de seguridad + CSP `Report-Only` → enforce | A-05 | 1 d |
| 1.7 | Rate limit login + política de contraseñas + MFA para `SUPERADMIN` | A-02 | 2 d |
| 1.8 | Timeout de sesión + invalidación al cambiar contraseña/rol | A-01 | 1 d |
| 1.9 | Manejador global de errores + logs fuera del webroot + `expose_php Off` | A-06, M-07 | 1 d |
| 1.10 | Corregir warnings (`HomeController:131`, `home/index:109`, `Transferencia:62`) | M-07 | 0,5 d |

### Fase 2 — Calidad estructural y proceso (30-60 días)

| # | Acción | Cierra | Esfuerzo |
|---|---|---|---:|
| 2.1 | CI: `php -l`, PHPStan nivel 5+, PHPCS, Semgrep (CWE-79/89/352/862), `composer audit`, `gitleaks` | M-06 | 3 d |
| 2.2 | Suite de integración de flujos críticos (stock, caja, remitos, permisos) con BD efímera | M-06 | 8 d |
| 2.3 | Tabla `audit_log` + eventos críticos + alertas | A-07 | 4 d |
| 2.4 | Refactor: `AdminController` por dominio, `EmpresaService`, deduplicar consultas de empresa | M-05 | 8 d |
| 2.5 | Eliminar código muerto y carpetas typo (`sqlemadb`, `migdiscontnuadas`), mover scripts sueltos | M-05, M-04 | 2 d |
| 2.6 | Optimizar N+1 en documentos | M-08 | 3 d |
| 2.7 | Quitar `password_hash` de las BD de tenant | M-01 | 3 d |
| 2.8 | Backups cifrados + prueba de restauración documentada (trimestral) | B-03 | 2 d |

### Fase 3 — SGSI / ISO 27034 (90 días)

| # | Acción | Entregable |
|---|---|---|
| 3.1 | Definir el **ONF** (Organization Normative Framework): política de desarrollo seguro, clasificación de datos, roles y responsabilidades | Política firmada + matriz RACI |
| 3.2 | Definir el **ANF** del ERP: activos, requisitos de seguridad, controles baseline | Documento ANF |
| 3.3 | Catálogo de **ASC** (Application Security Controls) mapeados a CWE/ISO 5055 y a su verificación | Catálogo ASC + trazabilidad |
| 3.4 | Threat modeling (STRIDE) por módulo crítico (auth, remitos, stock, caja, contabilidad, admin) | Modelos + riesgos |
| 3.5 | Gates de SDLC: requisitos de seguridad → revisión de diseño → code review con checklist → SAST/DAST → pruebas de seguridad → aprobación de release | Pipeline + checklist |
| 3.6 | Gestión de vulnerabilidades: registro, SLA de remediación (crítica 48 h, alta 7 d, media 30 d), seguimiento | Registro + tablero |
| 3.7 | Capacitación en desarrollo seguro (OWASP Top 10, CWE Top 25, secure coding PHP) | Registro de capacitación |
| 3.8 | Pentest externo + remediación + retest | Informe + evidencias |
| 3.9 | Revisión por la dirección y métricas | Acta + KPIs |

---

## 5. Cómo se instancia ISO 27034 en este proyecto

ISO 27034 no pide "un escaneo", pide un **ciclo de vida de seguridad de la aplicación** con marcos normativos y controles verificables. Traducido a este repo:

| Proceso 27034 | Qué significa acá | Artefacto concreto |
|---|---|---|
| **ONF** (marco organizacional) | Política de desarrollo seguro de DMTECH, clasificación de datos (empresa, clientes, contable), roles (PO, dev, QA, security champion) | `docs/seguridad/politica-sdl.md` + RACI |
| **ANF** (marco de la aplicación) | Perfil de riesgo del ERP, requisitos de seguridad (authz, auditoría, multi-tenant, retención), baseline de controles | `docs/seguridad/anf-erp.md` |
| **ASC** (controles) | Cada control con ID, descripción, implementación y prueba: `ASC-AUTHZ-01` (matriz rol/acción), `ASC-OUT-01` (escape de salida), `ASC-UPL-01` (MIME real), etc. | Catálogo con trazabilidad a CWE y a tests |
| **Especificación** | Historia de usuario con requisitos de seguridad y criterios de abuso ("como VISITOR no puedo…") | Plantilla de ticket |
| **Diseño** | Threat model STRIDE + revisión de diseño para features que tocan auth, dinero o archivos | Documento por feature |
| **Construcción** | Estándar de código seguro + code review obligatorio + SAST | Checklist de PR + Semgrep |
| **Verificación** | Tests de seguridad, SAST/DAST, `composer audit`, pentest | Pipeline + informe |
| **Uso/operación** | Hardening, logs, monitoreo, gestión de parches, backups, respuesta a incidentes | Runbooks + alertas |
| **Retiro** | Baja de tenant: borrado seguro de BD, storage y backups; evidencia | Procedimiento de offboarding |

**Regla práctica:** ningún cambio entra a `desarrollo` si no pasa el gate automático (SAST + audit + tests) y, para cambios en auth/dinero/archivos, sin revisión de una segunda persona con el checklist de seguridad.

---

## 6. Checklist A.8.26 (Requisitos de seguridad de aplicaciones)

| Requisito A.8.26 | Estado | Evidencia | Acción |
|---|---|---|---|
| (a) Requisitos de seguridad identificados y acordados en el desarrollo | ❌ | No hay requisitos de seguridad ni criterios de abuso | Fase 3.1-3.3 |
| (b) Desarrollo según prácticas de codificación segura | ⚠️ | Buenas prácticas dispersas (PDO, CSRF, hash) pero sin estándar ni revisión | Fase 2.1 + 3.5 |
| (c) Pruebas de seguridad en el ciclo de desarrollo | ❌ | Sin tests ni SAST/DAST | Fase 2.1-2.2 |
| (d) Seguridad en el despliegue y la operación | ❌ | `.env` público, sin headers, sin auditoría | Fase 0-1 |
| A.8.25 SDLC seguro | ❌ | Sin gates ni threat modeling | Fase 3 |
| A.8.28 Codificación segura | ⚠️ | Base buena, aplicación desigual | Fase 1-2 |
| A.8.29 Pruebas de seguridad en desarrollo y aceptación | ❌ | Solo `php -l` | Fase 2 |
| A.8.31 Separación de ambientes | ⚠️ | `$develop` hardcodeado; dev/prod en el mismo repo | Revisar config por entorno |
| A.8.32 Gestión de cambios | ⚠️ | Git + rama `desarrollo`, sin PR ni CI | Fase 2.1 |
| A.8.8 Gestión de vulnerabilidades técnicas | ❌ | Sin `composer audit` automatizado | Fase 0.4 + 2.1 |
| A.8.15 Registro | ⚠️ | Logs operativos, uno público | Fase 1.9 + 2.3 |
| A.8.16 Monitoreo | ❌ | Sin alertas | Fase 2.3 |
| A.5.15 Control de acceso | ❌ | RBAC no aplicado | Fase 1.1 |
| A.8.2 Privilegios | ❌ | `VISITOR` puede escalar | Fase 0.5 + 1.1 |
| A.8.5 Autenticación segura | ⚠️ | Hash correcto, sesión/rate limit débiles | Fase 0.6 + 1.7-1.8 |

---

## 7. ISO 5055: cómo medirlo formalmente

ISO 5055 evalúa 4 dimensiones (Security, Reliability, Performance Efficiency, Maintainability) con prácticas basadas en CWE. Este relevamiento es una aplicación manual de esas prácticas; para un **puntaje formal y repetible** conviene:

1. **SonarQube** (Community) con quality gate: 0 vulnerabilidades, 0 *security hotspots* sin revisar, cobertura ≥60% en módulos críticos, duplicación <3%, complejidad cognitiva por función <15.
2. **Semgrep** con reglas `p/php`, `p/owasp-top-ten`, `p/cwe-top-25`.
3. **PHPStan/Psalm** nivel 5+ (los tipos ayudan a evitar null derefs y errores de contrato).
4. **CAST Highlight** o similar si se necesita el índice ISO 5055 completo (es la herramienta que lo certifica).

**Línea base sugerida** (medir antes de Fase 2 y repetir trimestral):

| Métrica | Actual (estimado) | Objetivo 90 días |
|---|---|---|
| Vulnerabilidades críticas/altas abiertas | 4 + 3 | 0 |
| Rutas mutantes sin authz | ~34 controladores | 0 |
| Rutas mutantes sin CSRF | 3-5 | 0 |
| Cobertura de tests (módulos críticos) | 0% | ≥60% |
| Duplicación | alta (5 copias de consulta de empresa) | <3% |
| Complejidad por función | >50 en Admin/Ordenproduccion | <15 |
| Advisories de dependencias | 10 (4 high) | 0 high/critical |
| MTTR de vulnerabilidades | n/d | Crítica 48 h / Alta 7 d |

---

## 8. Evidencias y comandos de reproducción

```powershell
# Exposición de secretos (dev)
curl.exe -i http://localhost/app/.env
curl.exe -i http://localhost/app/error_log
curl.exe -i http://localhost/app/app/config/Database/CopiaDB_Dev.sql

# Dependencias
composer audit

# Configuración PHP efectiva
php -i | Select-String 'session\.|expose_php|max_execution_time'
```

Archivos clave citados: `app/bootstrap.php`, `app/core/Auth.php`, `app/core/Router.php`, `app/core/Csrf.php`, `app/controllers/AuthController.php`, `app/controllers/EmpresaController.php`, `app/controllers/AdjuntosController.php`, `app/models/Adjunto.php`, `app/models/User.php`, `app/views/clientes/*.php`, `app/views/layout/header.php`.

---

## 9. Conclusión

El sistema **no necesita una reescritura**. Necesita tres cosas, en este orden:

1. **Cerrar el perímetro** (Fase 0): hoy el `.env` es público y eso solo ya invalida cualquier otra inversión en seguridad.
2. **Aplicar el RBAC que ya está modelado** (Fase 0.5 + 1.1): es el cambio de mayor impacto sobre el riesgo real, porque convierte un `VISITOR` en un usuario de solo lectura y corta la cadena de escalamiento.
3. **Instalar el proceso** (Fases 2-3): sin CI, tests y análisis estático, los dos primeros puntos se degradan en el próximo release.

Con las fases 0 y 1 (≈ 3 semanas de trabajo), el ERP pasa de "controles buenos mal aplicados" a un nivel defendible frente a un cliente que audite ISO 27001. Las fases 2 y 3 son las que permiten **sostenerlo** y declararlo formalmente.
