# CI de seguridad (GitHub Actions)

**Archivo:** `.github/workflows/seguridad.yml`
**Qué es:** un flujo de GitHub Actions que ejecuta controles automáticos sobre el repositorio. **No se ejecuta en Apache ni en el servidor de producción**, y no despliega nada.

## Qué hace

En cada push a `desarrollo`/`main`, en pull requests o manualmente:

1. Instala PHP 8.2 y las dependencias de Composer.
2. `composer audit --no-dev`: busca vulnerabilidades conocidas.
3. `php -l` sobre todos los `.php` de `app/` y `public/`.
4. `php app/helpers/check_escaping.php`: XSS en salidas simples.
5. `php app/helpers/test_rbac.php`: cobertura de permisos RBAC.
6. `php app/helpers/check_seguridad.php`: headers, `storage/`, `.gitignore` y archivos sensibles.

## Qué tenés que hacer

- **Normalmente nada.** GitHub detecta el archivo y ejecuta el workflow automáticamente.
- Entrá al repositorio → pestaña **Actions** → workflow **Seguridad** → último run.
- Si está en verde, no hay acción pendiente.
- Si está en rojo, abrí el job **Gates de seguridad** y mirá el paso que falló. El log dice el archivo/línea o el comando.
- Si GitHub Actions está deshabilitado en el repositorio/organización: **Settings → Actions → General → Allow all actions**. No hacen falta secrets.
- Para ejecutarlo a mano: **Actions → Seguridad → Run workflow** (ya tiene `workflow_dispatch`).
- Opcional: **Settings → Branches → Branch protection** para exigir el check antes de mergear. Como el proyecto pushea directo a `desarrollo`, el workflow igual corre y deja el resultado visible.

## Ejecutarlo localmente

Si no querés esperar a GitHub:

```bash
composer audit --no-dev
php app/helpers/check_escaping.php
php app/helpers/test_rbac.php
php app/helpers/check_seguridad.php
```

Y la sintaxis:

```bash
find app public -name '*.php' -print0 | xargs -0 -n1 php -l
```

En Windows PowerShell:

```powershell
Get-ChildItem app,public -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
```

## Límites

- No usa la base de datos; no prueba stock, caja ni flujos reales.
- No reemplaza una prueba HTTP con cada rol (`VISITOR`, `USUARIO`, etc.).
- Faltan PHPStan/PHPCS/Semgrep/gitleaks y tests de integración con BD efímera (Fase 2.1/2.2).
- No tiene acceso a `.env` ni a secretos: si un check falla por una ruta local, no es un problema de producción.
