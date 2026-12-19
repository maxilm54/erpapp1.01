# Rediseño bimonetario y fiscal (ARCA) — ERP Alimentos Triba

> Documento de arquitectura y plan de implementación. Fecha: 2026-12-09.
> Base analizada: `tenant_pistachos`, `tenant_dmtech` y `tenant_gerfamec`, todas en `schema_version = 61`.
> Este documento **no reemplaza** a `AGENTS.md` / `CONTEXT.md`; los complementa para el rediseño.
>
> **Decisiones confirmadas (2026-12-09):** blue venta interno + oficial venta fiscal; cancelación cruzada con cotización explícita y diferencia de cambio; backfill histórico por fecha; datos + PDF + libros IVA ahora y WSAA/WSFEv1 después; mantener columnas actuales como importe original; baseline generado desde la BD live v61 + migraciones nuevas.

---

## 1. Resumen ejecutivo

Hoy el sistema es **monomonetario de hecho**:

- Cada precio/importe se guarda en una única columna `DECIMAL`.
- La tabla `monedas` existe, pero solo se usa en `ordenes_compra_detalle`, `facturas_compra` y algunos comentarios.
- Los totales se calculan en las vistas con `$` y `number_format()`; no hay una capa central de dinero.
- No hay cotización del dólar, ni equivalencia ARS/USD, ni distinción por línea.
- No hay datos fiscales ARCA (letra, código de comprobante, CAE, IVA discriminado, percepciones, retenciones, IIBB).

La propuesta es un modelo **“importe original + moneda + cotización + importes derivados ARS/USD”**, obligatorio para todo el sistema, con estas reglas centrales:

1. **La fuente de verdad es el importe en su moneda original y la cotización aplicada.** Los importes en la otra moneda se calculan y se persisten para consulta/reportería, pero siempre se recalculan desde la fuente al escribir.
2. **Cada línea tiene su propia moneda.** Un presupuesto puede tener una línea en ARS y otra en USD, cada una con su cotización congelada.
3. **Cada comprobante tiene totales en ARS y USD**, además de su moneda fiscal (una sola para el comprobante fiscal).
4. **La contabilidad lleva en ARS (moneda funcional) y en USD como memo.** El mayor sigue balanceando en ARS.
5. **La cotización se obtiene de [MonedAPI](https://monedapi.ar/docs) y se congela por registro.** Se guarda el valor usado, la fuente y el momento.
6. **ARCA manda:** la letra y el código de comprobante se determinan por catálogo (emisor/receptor), no por texto libre. Los comprobantes internos (presupuesto, NP, remito, SDCOMP) llevan letra `X`/`R` y `codigo_afip = NULL`.
7. **Nada de esto es opcional/configurable:** el bimonetarismo es estructural. Lo único parametrizable es la **fuente** de cotización (blue/oficial/MEP) y el lado (compra/venta).

---

## 2. Auditoría del estado actual

### 2.1 Base de datos

- 3 tenants activos, los tres con **schema idéntico** (columnas e índices comparados: 0 diferencias). Eso permite generar un baseline único.
- 66 tablas + 2 vistas (`vststock_movstock_producto`, `vststock_movstock_materiaprima`) + 1 trigger (`historico_reserva_mp_trig`).
- `tenant_schema.sql` actual: 762 líneas, **40 tablas base**, sin las tablas de las migraciones 003-061. Un tenant nuevo nace en `schema_version = 0` y depende de correr 59 migraciones.
- `monedas` tiene IDs **4 = Peso Argentino (`$`), 5 = Dólar (`U$D`), 6 = Euro (`€`)**. No hay código ISO ni código AFIP.
- Varias columnas monetarias usan `DEFAULT 1` con FK a `monedas` (`ordenes_compra_detalle.moneda`, `facturas_compra.moneda`). **El ID 1 no existe** en los tenants analizados: si se inserta sin moneda, la FK falla. El código lo esquiva resolviendo por símbolo, pero el default es incorrecto.
- `ordenes_compras/form.php` **hardcodea IDs 4/5/6** y en un bloque usa `value="3"` para el euro. Eso se rompe en cualquier tenant con otros IDs.
- `cajas_bancos.moneda` es `VARCHAR(10) DEFAULT 'ARS'`, sin FK ni catálogo. `creditos_bancarios.moneda` es `ENUM('ARS','USD')`. `facturas_compra.moneda` es `INT` FK a `monedas`. **Tres representaciones distintas de la misma cosa.**
- `ordenes_compra_detalle` permite moneda por línea; `facturas_compra` tiene una sola moneda y `Facturacompra::totalOcEnMoneda()` solo compara líneas de la misma moneda. Una OC mixta no se puede facturar completa en una sola moneda sin una regla de conversión.
- `impuestos` solo contiene alícuotas de IVA (IVA21, IVA105, IVA27, IVA25, IVA5, EXENTO, NOGRAV, IVA0X). No tiene `codigo_afip`, `tipo`, `jurisdiccion`, `base_minima`, `sobre`, ni régimen.
- `gastos` tiene un solo `impuesto_id` y `monto_base`/`monto_impuesto`; no soporta percepciones, retenciones ni IIBB.
- No existe ninguna tabla de cotización, tipo de cambio, comprobante fiscal, CAE, percepción, retención, jurisdicción ni libro IVA.

#### Inventario exacto de columnas monetarias (tenant_pistachos, v61)

| Tabla | Columna | Tipo | Observación |
|---|---|---|---|
| `asientos_detalle` | `debe`, `haber` | decimal(14,2) | ARS implícito, sin moneda |
| `cajas_bancos` | `saldo_inicial`, `saldo_actual` | decimal(14,2) | `moneda` varchar ARS |
| `cheques` | `monto` | decimal(12,2) | sin moneda |
| `compras_detalle` | `precio_unitario` | decimal(12,3) | tabla legacy |
| `conciliaciones_bancarias` | `saldo_segun_banco`, `saldo_segun_sistema` | decimal(14,2) | sin moneda |
| `conciliaciones_detalle` | `monto` | decimal(14,2) | sin moneda |
| `creditos_bancarios` | `monto_original`, `monto_cuota`, `saldo_actual` | decimal(14,2) | `moneda` enum ARS/USD |
| `creditos_pagos` | `monto` | decimal(14,2) | sin moneda |
| `cuentas_corrientes_empresa` | `monto` | decimal(14,2) | sin moneda |
| `cuentas_corriente_clientes` | `monto`, `saldo` | decimal(14,2) | un solo saldo |
| `devoluciones_detalle` | `precio_unitario` | decimal(12,2) | sin moneda |
| `devoluciones_reembolsos` | `monto` | decimal(12,2) | sin moneda |
| `facturas_compra` | `monto_base`, `monto_iva`, `monto_total` | decimal(14,2) | `moneda` int FK |
| `facturas_compra_ocs` | `monto_asignado` | decimal(12,2) | sin moneda |
| `gastos` | `monto_total`, `monto_base`, `monto_impuesto` | decimal(14,2) | un solo impuesto |
| `historial_cambio_precios` | `precio` | decimal(12,3) | sin moneda |
| `listas_precios_detalle` | `precio` | decimal(12,2) | sin moneda |
| `materias_primas` | `precio_actual` | decimal(10,3) | sin moneda |
| `movimientos_caja` | `monto`, `saldo_anterior`, `saldo_posterior` | decimal(14,2) | sin moneda |
| `movimientos_no_declarados` | `monto_total`, `saldo_pendiente` | decimal(12,2) | sin moneda |
| `movimientos_no_declarados_detalle` | `precio_unitario` | decimal(12,2) | sin moneda |
| `movimientos_no_declarados_pagos` | `monto` | decimal(12,2) | sin moneda |
| `notas_pedido_detalle` | `precio` | decimal(12,2) | sin moneda |
| `ordenes_compra_detalle` | `precio_unitario` | decimal(12,3) | `moneda` int por línea |
| `ordenes_pago` | `monto` | decimal(14,2) | sin moneda |
| `pagos` | `monto` | decimal(12,2) | sin moneda |
| `presupuestos_detalle` | `precio` | decimal(12,2) | sin moneda |
| `productos` | `precio_venta` | decimal(12,2) | sin moneda |
| `productos_costos` | `precio_compra`, `costo_fijo`, `costo_variable_pct` | decimal(12,2)/(5,2) | sin moneda |
| `recetas_procesos` | `costo` | decimal(12,2) | sin moneda |
| `remitos_salida_detalle` | `precio_unitario` | decimal(12,2) | sin moneda |

### 2.2 Migraciones y creación de tenants

- Migraciones tenant: `003` a `061`. La carpeta correcta es `app/helpers/migrations/`.
- `tenant_schema.sql` ya trae tablas/columnas de varias migraciones (clientes.nomenclador, configuraciones, documentos_adjuntos, monedas, etc.). Eso hace que un tenant nuevo que corra 003-061 desde cero pueda chocar con `1060 Duplicate column` / `1061 Duplicate key` si una migración no tiene guarda.
- `Tenant::createDatabase()` parte el SQL con un parser propio (`parseSqlStatements`) que:
  - descarta líneas que empiezan con `-` (comentarios),
  - corta por `;` fuera de bloques `BEGIN/END`,
  - **no interpreta `--` dentro de una línea**,
  - **loguea el error y sigue** (`error_log` + `continue`), dejando un tenant a medio crear.
- `Tenant::createDatabase()` **no actualiza `tenants.schema_version`**. Después del alta, el panel muestra todas las migraciones pendientes y, si se corren, se reaplican sobre un schema que ya las tiene.
- Semillas repartidas entre `tenant_schema.sql` y las migraciones:
  - `monedas` (4/5/6), `categorias_mp_id`, `unidad_medida` (Unidad, Kg, L, M, mm), cliente ocasional 9999.
  - `configuraciones`: `usar_nomenclador`, `usar_adjuntos`, `usar_adjuntos_compra`, `usar_listas_precios`, `usar_recetas_libres`, `usar_venta_mp`, `venta_mp_ganancia_pct`.
  - `impuestos`: alícuotas IVA.
  - `cuentas_contables`: plan de cuentas completo (003, 015, 024).
  - `email_templates`: 6 plantillas default.
  - `numeradores`: `REMITO`, `DEVOLUCION`, `TRANSFERENCIA`, `ORDEN_PAGO`.
  - `depositos`: Principal, En Tránsito, MP sobrante, Productos Reservados (NP).
  - `listas_precios`: Lista Base.
  - `categorias_gastos_ingresos`.
  - Roles de sistema: no se siembran por SQL; los crea `Rol::asegurarSistema()` en la primera request con tenant.

### 2.3 Código

- Uso intensivo de `float` y `round()` en modelos, controladores y vistas. No hay `BCMath` (la extensión **sí está disponible** en el entorno: `bcmath=yes`).
- Totales calculados en las vistas:
  - `views/presupuestos/show.php`: `$total += $d['cantidad'] * $d['precio']` y `$`.
  - `views/notas_pedido/show.php`, `views/remitos_salida/show.php`, `views/devoluciones/show.php`, `views/cobros/*`, `views/cta_cte/*`, `views/contabilidad/*`, `views/pdf/*`, `views/mails/*`.
- `AsientoAutomatico` recibe un `float` y genera dos líneas (debe/haber) en una sola moneda. Usa la cuenta **2200 “Impuestos a Pagar”** tanto para IVA de compras como de ventas; no hay IVA débito fiscal separado.
- `CuentaCorrienteCliente::registrarDebito()` y `Cobro::registrar()` manejan un único `saldo`. Un cobro en USD no puede aplicarse contra deuda en ARS sin una regla de conversión.
- `Cobro::registrar()` valida `$monto > $saldoActual` contra el saldo global.
- Los PDFs y mails imprimen `$` fijo. El remito ya muestra “R” y el aviso de que no es comprobante fiscal (correcto), pero no hay letra/código ARCA parametrizado.
- `check_escaping.php` es heurístico; los nuevos helpers de dinero (`money()`, `moneyBoth()`) deben quedar dentro de las funciones permitidas o el gate fallará.

---

## 3. Principios del modelo bimonetario

### 3.1 Fuente de verdad y derivados

Para cada importe se guardan tres cosas:

1. **Importe original** (`importe`, `precio`, `monto`, `precio_unitario`, etc.) en la moneda de la fila.
2. **Moneda** (`moneda_codigo`: `ARS`, `USD`; a futuro `EUR`).
3. **Cotización aplicada** (`cotizacion`, ARS por 1 USD) y su referencia (`cotizacion_id`, `cotizacion_fuente`, `cotizacion_fecha`).

Y se persisten los derivados:

- `importe_ars` / `importe_usd` (o `precio_ars` / `precio_usd`, `monto_ars` / `monto_usd`).
- En cabeceras: `total_ars` / `total_usd`.
- En impuestos: `base_ars`, `iva_ars`, etc.

**Fórmulas (BCMath, precisión de cálculo 6 decimales, redondeo final a 2):**

```
// Fila en ARS
importe_ars = importe
importe_usd = importe / cotizacion

// Fila en USD
importe_usd = importe
importe_ars = importe * cotizacion

// Línea
importe = cantidad * precio
importe_ars = cantidad * precio_ars
importe_usd = cantidad * precio_usd
```

Regla de redondeo: se calcula con 6 decimales y se redondea a 2 solo al persistir y al sumar totales. Los totales de cabecera se calculan como **suma de líneas ya redondeadas** (no se recalcula desde el subtotal), para que el PDF cierre exactamente. Si hay diferencia de 1 centavo por redondeo, se ajusta en la última línea o en una línea de “ajuste de redondeo” (nunca se oculta).

### 3.2 Cotización congelada

- Cada línea congela la cotización al momento de cargarse (`cotizacion`, `cotizacion_id`, `cotizacion_fecha`).
- El documento tiene una **cotización de referencia** (`cotizacion_referencia`) que se usa para consolidar totales, para el comprobante fiscal y para la contabilidad.
- Editar un documento **no recalcula** la cotización en silencio. Si el usuario quiere actualizarla, hay una acción explícita **“Recalcular cotización”** con permiso y registro en auditoría.
- En documentos históricos, la cotización queda como snapshot; nunca se revalúa retroactivamente.

### 3.3 Moneda por línea vs. moneda del comprobante

- **Documentos internos** (presupuesto, NP, remito, devolución, SDCOMP, OC, ingreso): pueden tener líneas en ARS y USD. Se guardan ambos totales.
- **Comprobante fiscal** (factura, NC, ND, recibo): **una sola moneda** (`moneda_codigo`), porque ARCA recibe un `MonId` y un `MonCotiz` por comprobante. Si el documento interno es mixto, al fiscalizar se consolida a la moneda fiscal usando la cotización de referencia y se guarda el detalle original para trazabilidad.
- **Cobros/pagos**: una moneda por operación. La deuda se lleva por moneda; si se paga en otra moneda, se registra una **cancelación cruzada** con cotización explícita y diferencia de cambio.

### 3.4 Contabilidad

- Moneda funcional: **ARS**. Todo asiento balancea en ARS.
- USD: columnas memo (`debe_usd`, `haber_usd`) y totales. No se usa para balancear.
- Se agregan cuentas (códigos libres, sin chocar con el plan existente):
  - `1250` IVA Crédito Fiscal (activo)
  - `2450` IVA Débito Fiscal (pasivo)
  - `2460` Percepciones a Depositar (pasivo)
  - `2461` Retenciones a Depositar (pasivo)
  - `2470` IIBB a Pagar (pasivo)
  - `4900` Diferencia de Cambio Ganancia (ingreso) / `5900` Diferencia de Cambio Pérdida (egreso)
- La cuenta `2200` actual deja de usarse para IVA de ventas; se mantiene por compatibilidad y se migra el saldo.

### 3.5 Cotización: qué dólar usar

La API devuelve `buy` y `sell` para `blue`, `oficial`, `bna`, `ccl`, `bolsa` (MEP), `tarjeta`, `cripto`, etc.

Propuesta:

| Uso | Fuente por defecto | Lado |
|---|---|---|
| Documentos internos (presupuesto, NP, remito, OC, gasto) | `blue` | `sell` (venta) |
| Comprobantes fiscales en USD | `oficial` o `bna` | `sell` (el que ARCA acepte en `FEParamGetCotizacion`) |
| Cobros/pagos en USD | `blue` | `sell`, editable por el operador con permiso |
| Backfill histórico | `blue` histórico por fecha | `sell` |

La fuente y el lado se guardan por tenant en `configuracion_monetaria`, con esos defaults. **No** se permite crear un registro sin cotización: si la API falla, se usa la última cotización válida (≤ 24 h) marcada como `CACHE` y se muestra una advertencia; para emisión fiscal en USD se exige cotización oficial del día.

---

## 4. Modelo de datos propuesto

### 4.1 Monedas y cotizaciones

```sql
-- Evolución de monedas (mantiene id_moned para no romper FKs existentes)
ALTER TABLE monedas
  ADD COLUMN codigo_iso CHAR(3) NOT NULL DEFAULT 'ARS' AFTER simbolo,
  ADD COLUMN afip_codigo VARCHAR(3) NOT NULL DEFAULT 'PES' AFTER codigo_iso,
  ADD COLUMN decimales TINYINT NOT NULL DEFAULT 2 AFTER afip_codigo,
  ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1 AFTER decimales,
  ADD UNIQUE KEY uq_monedas_codigo_iso (codigo_iso);

UPDATE monedas SET codigo_iso='ARS', afip_codigo='PES', decimales=2 WHERE simbolo='$';
UPDATE monedas SET codigo_iso='USD', afip_codigo='DOL', decimales=2 WHERE simbolo='U$D';
UPDATE monedas SET codigo_iso='EUR', afip_codigo='060', decimales=2 WHERE simbolo='€';
```

```sql
CREATE TABLE cotizaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fecha DATE NOT NULL,
  hora TIME NOT NULL,
  moneda_codigo CHAR(3) NOT NULL DEFAULT 'USD',
  fuente VARCHAR(20) NOT NULL,           -- BLUE, OFICIAL, BNA, CCL, BOLSA, TARJETA, CRIPTO
  compra DECIMAL(18,6) NULL,
  venta DECIMAL(18,6) NULL,
  valor_usado DECIMAL(18,6) NOT NULL,    -- el que aplica el sistema (por defecto venta)
  lado ENUM('COMPRA','VENTA') NOT NULL DEFAULT 'VENTA',
  actualizado_api_at DATETIME NULL,      -- updatedAt de MonedAPI
  obtenido_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  origen_dato ENUM('API','HISTORICO','CACHE','MANUAL') NOT NULL DEFAULT 'API',
  payload_json JSON NULL,
  usuario_id INT NULL,
  UNIQUE KEY uq_cotizacion_dia_fuente (fecha, fuente, lado),
  KEY idx_cotizacion_fecha (fecha),
  KEY idx_cotizacion_fuente (fuente)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Notas:
- `UNIQUE (fecha, fuente, lado)` guarda **una cotización por día/fuente**. Si se quiere historial intra-día, quitar el unique y agregar índice. Para el ERP alcanza con la del día; el registro de cada documento guarda el valor exacto usado.
- `valor_usado` es redundante con compra/venta pero evita ambigüedad y permite override manual.
- `payload_json` guarda la respuesta completa para auditoría.

```sql
CREATE TABLE configuracion_monetaria (
  id TINYINT PRIMARY KEY DEFAULT 1,
  fuente_interna VARCHAR(20) NOT NULL DEFAULT 'BLUE',
  fuente_fiscal VARCHAR(20) NOT NULL DEFAULT 'OFICIAL',
  lado ENUM('COMPRA','VENTA') NOT NULL DEFAULT 'VENTA',
  refresco_minutos INT NOT NULL DEFAULT 15,
  permitir_override TINYINT(1) NOT NULL DEFAULT 1,
  actualizado_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
);
INSERT INTO configuracion_monetaria (id) VALUES (1);
```

### 4.2 Columnas estándar por tipo de tabla

**Líneas de documentos (precio):**

```sql
moneda_codigo CHAR(3) NOT NULL DEFAULT 'ARS',
cotizacion DECIMAL(18,6) NOT NULL DEFAULT 1,
cotizacion_id INT NULL,
precio_ars DECIMAL(18,6) NOT NULL DEFAULT 0,
precio_usd DECIMAL(18,6) NOT NULL DEFAULT 0,
importe_ars DECIMAL(18,2) NOT NULL DEFAULT 0,
importe_usd DECIMAL(18,2) NOT NULL DEFAULT 0,
alicuota_iva DECIMAL(5,2) NOT NULL DEFAULT 0,
iva_ars DECIMAL(18,2) NOT NULL DEFAULT 0,
iva_usd DECIMAL(18,2) NOT NULL DEFAULT 0
```

**Cabeceras de documentos (totales):**

```sql
moneda_codigo CHAR(3) NOT NULL DEFAULT 'ARS',        -- moneda fiscal/principal
cotizacion DECIMAL(18,6) NOT NULL DEFAULT 1,          -- cotización de referencia
cotizacion_id INT NULL,
total_ars DECIMAL(18,2) NOT NULL DEFAULT 0,
total_usd DECIMAL(18,2) NOT NULL DEFAULT 0,
total_neto_ars DECIMAL(18,2) NOT NULL DEFAULT 0,
total_neto_usd DECIMAL(18,2) NOT NULL DEFAULT 0,
total_iva_ars DECIMAL(18,2) NOT NULL DEFAULT 0,
total_iva_usd DECIMAL(18,2) NOT NULL DEFAULT 0,
total_percepciones_ars DECIMAL(18,2) NOT NULL DEFAULT 0,
total_percepciones_usd DECIMAL(18,2) NOT NULL DEFAULT 0,
total_retenciones_ars DECIMAL(18,2) NOT NULL DEFAULT 0,
total_retenciones_usd DECIMAL(18,2) NOT NULL DEFAULT 0
```

**Movimientos de dinero (caja, ctacte, pagos):**

```sql
moneda_codigo CHAR(3) NOT NULL DEFAULT 'ARS',
cotizacion DECIMAL(18,6) NOT NULL DEFAULT 1,
cotizacion_id INT NULL,
monto_ars DECIMAL(18,2) NOT NULL DEFAULT 0,
monto_usd DECIMAL(18,2) NOT NULL DEFAULT 0
```
(el `monto` existente queda como importe en la moneda original).

**Campos fiscales (en toda tabla de comprobante):**

```sql
tipo_comprobante_id INT NULL,          -- FK tipos_comprobante
letra CHAR(1) NULL,                    -- A/B/C/E/M/X/R
codigo_afip INT NULL,                  -- CbteTipo (1,6,11...) o NULL si interno
punto_venta INT NULL,
numero_comprobante VARCHAR(20) NULL,
cae VARCHAR(14) NULL,
cae_vencimiento DATE NULL,
condicion_iva_receptor_id INT NULL,
doc_tipo_receptor INT NULL,
doc_numero_receptor VARCHAR(20) NULL,
estado_fiscal ENUM('NO_FISCAL','PENDIENTE','EMITIDO','RECHAZADO','ANULADO') NOT NULL DEFAULT 'NO_FISCAL',
```

### 4.3 Matriz de tablas a modificar

#### Catálogo y costos

| Tabla | Columnas a agregar |
|---|---|
| `productos` | `moneda_venta_codigo`, `precio_venta_ars`, `precio_venta_usd`, `cotizacion_actualizacion`, `precio_actualizado_at` |
| `materias_primas` | `moneda_precio_codigo`, `precio_actual_ars`, `precio_actual_usd`, `cotizacion_actualizacion`, `precio_actualizado_at` |
| `productos_costos` | `moneda_codigo`, `cotizacion`, `precio_compra_ars`, `precio_compra_usd`, `costo_fijo_ars`, `costo_fijo_usd` |
| `listas_precios` | `moneda_codigo` (la lista tiene una moneda base) |
| `listas_precios_detalle` | `moneda_codigo`, `cotizacion`, `precio_ars`, `precio_usd` |
| `historial_cambio_precios` | `moneda_codigo`, `cotizacion`, `precio_ars`, `precio_usd` |
| `recetas_procesos` | `moneda_codigo`, `cotizacion`, `costo_ars`, `costo_usd` |

#### Ventas

| Tabla | Columnas a agregar |
|---|---|
| `presupuestos` | set cabecera + fiscal (`letra='X'`, `estado_fiscal='NO_FISCAL'`) |
| `presupuestos_detalle` | set línea + `alicuota_iva`, `iva_ars`, `iva_usd` |
| `notas_pedido` | set cabecera + fiscal (`X`) |
| `notas_pedido_detalle` | set línea |
| `remitos_salida` | set cabecera + fiscal (`letra='R'`, `codigo_afip=91`, `estado_fiscal='NO_FISCAL'`) |
| `remitos_salida_detalle` | set línea |
| `devoluciones` | set cabecera + fiscal (`X` o NC A/B/C si se fiscaliza) |
| `devoluciones_detalle` | set línea |
| `devoluciones_reembolsos` | set movimiento + `moneda_codigo`, `cotizacion` |

#### Compras

| Tabla | Columnas a agregar |
|---|---|
| `ordenes_compra` | `cotizacion_referencia`, `total_ars`, `total_usd`, totales por impuesto si aplica |
| `ordenes_compra_detalle` | set línea + `moneda_codigo` (normaliza el `moneda` int), `precio_unitario_ars`, `precio_unitario_usd`, `importe_ars`, `importe_usd` |
| `ingresos_mercaderia_detalle` | `moneda_codigo`, `cotizacion`, `precio_unitario`, `precio_unitario_ars`, `precio_unitario_usd`, `importe_ars`, `importe_usd` |
| `facturas_compra` | set cabecera + fiscal (letra/código del proveedor, CAE, condición IVA emisor) + `monto_base_ars`, `monto_base_usd`, `monto_iva_ars`, `monto_iva_usd`, `monto_total_ars`, `monto_total_usd` |
| `facturas_compra_ocs` | `moneda_codigo`, `cotizacion`, `monto_asignado_ars`, `monto_asignado_usd` |
| `ordenes_pago` | set movimiento + `retenciones_total_ars/usd`, `neto_pagado_ars/usd` |
| `gastos` | set cabecera + fiscal + `impuesto_tipo`, `percepcion_iibb`, `percepcion_iva`, `retencion_*` |

#### Finanzas y tesorería

| Tabla | Columnas a agregar |
|---|---|
| `pagos` | set movimiento + `moneda_codigo`, `cotizacion`, `saldo_moneda` |
| `cheques` | set movimiento + `moneda_codigo`, `cotizacion` |
| `cuentas_corriente_clientes` | set movimiento + `saldo_moneda`, `saldo_ars`, `saldo_usd` (mantener `saldo` = `saldo_ars`) |
| `cuentas_corrientes_empresa` | set movimiento + `saldo_ars`, `saldo_usd` |
| `cajas_bancos` | `moneda_codigo` (FK lógica por ISO), `cotizacion_ultima`, `saldo_ars`, `saldo_usd` (snapshot) |
| `movimientos_caja` | set movimiento + `saldo_anterior_ars/usd`, `saldo_posterior_ars/usd` |
| `creditos_bancarios` | `moneda_codigo`, `cotizacion`, `monto_original_ars/usd`, `monto_cuota_ars/usd`, `saldo_actual_ars/usd` |
| `creditos_pagos` | `moneda_codigo`, `cotizacion`, `monto_ars/usd`, `capital_ars/usd`, `interes_ars/usd` |
| `conciliaciones_bancarias` | `moneda_codigo`, `cotizacion`, `saldo_*_ars/usd` |
| `conciliaciones_detalle` | `moneda_codigo`, `cotizacion`, `monto_ars/usd` |

#### Contabilidad

| Tabla | Columnas a agregar |
|---|---|
| `asientos_contables` | `moneda_codigo`, `cotizacion`, `total_debe_ars`, `total_haber_ars`, `total_debe_usd`, `total_haber_usd` |
| `asientos_detalle` | `moneda_codigo`, `cotizacion`, `importe_origen`, `debe_usd`, `haber_usd` (mantener `debe`/`haber` = ARS) |

#### SDCOMP y legacy

| Tabla | Columnas a agregar |
|---|---|
| `movimientos_no_declarados` | set cabecera + `moneda_codigo`, `cotizacion`, `monto_total_ars/usd`, `saldo_pendiente_ars/usd` |
| `movimientos_no_declarados_detalle` | set línea |
| `movimientos_no_declarados_pagos` | set movimiento |
| `compras` / `compras_detalle` | marcar como legacy; si se conservan, agregar set línea/cabecera |

### 4.4 Tablas nuevas fiscales (ARCA)

```sql
CREATE TABLE tipos_comprobante (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo_afip INT NULL,                  -- NULL para internos
  letra CHAR(1) NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  clase ENUM('FACTURA','NOTA_DEBITO','NOTA_CREDITO','RECIBO','REMITO','PRESUPUESTO','NOTA_PEDIDO','COMPROBANTE_INTERNO') NOT NULL,
  discrimina_iva TINYINT(1) NOT NULL DEFAULT 0,
  requiere_cae TINYINT(1) NOT NULL DEFAULT 0,
  es_fiscal TINYINT(1) NOT NULL DEFAULT 1,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_tipo_codigo (codigo_afip, letra)
);
```

Semillas (códigos AFIP verificados):

| codigo_afip | letra | nombre | clase | discrimina_iva | requiere_cae |
|---|---|---|---|---|---|
| 1 | A | Factura A | FACTURA | 1 | 1 |
| 2 | A | Nota de Débito A | NOTA_DEBITO | 1 | 1 |
| 3 | A | Nota de Crédito A | NOTA_CREDITO | 1 | 1 |
| 4 | A | Recibo A | RECIBO | 1 | 0 |
| 6 | B | Factura B | FACTURA | 0 | 1 |
| 7 | B | Nota de Débito B | NOTA_DEBITO | 0 | 1 |
| 8 | B | Nota de Crédito B | NOTA_CREDITO | 0 | 1 |
| 9 | B | Recibo B | RECIBO | 0 | 0 |
| 11 | C | Factura C | FACTURA | 0 | 1 |
| 12 | C | Nota de Débito C | NOTA_DEBITO | 0 | 1 |
| 13 | C | Nota de Crédito C | NOTA_CREDITO | 0 | 1 |
| 15 | C | Recibo C | RECIBO | 0 | 0 |
| 19 | E | Factura de Exportación | FACTURA | 0 | 1 |
| 20 | E | Nota de Débito E | NOTA_DEBITO | 0 | 1 |
| 21 | E | Nota de Crédito E | NOTA_CREDITO | 0 | 1 |
| 51 | M | Factura M | FACTURA | 0 | 1 |
| 52 | M | Nota de Débito M | NOTA_DEBITO | 0 | 1 |
| 53 | M | Nota de Crédito M | NOTA_CREDITO | 0 | 1 |
| 54 | M | Recibo M | RECIBO | 0 | 0 |
| 91 | R | Remito | REMITO | 0 | 0 |
| NULL | X | Comprobante interno | COMPROBANTE_INTERNO | 0 | 0 |

Notas:
- La factura **B** no discrimina IVA al cliente, pero el emisor RI sí debe informar el IVA contenido. Se guarda `iva_ars/usd` y el PDF imprime “IVA Contenido”.
- La factura **C** no lleva IVA discriminado; la alícuota se guarda en 0 y el neto es el total.
- La factura **A** discrimina IVA y exige receptor RI o monotributista (hoy ARCA considera Factura A también a monotributo).
- Letra **X** es comprobante interno no fiscal. Letra **R** es remito. No se envía a ARCA.

```sql
CREATE TABLE condiciones_iva (
  id INT PRIMARY KEY,                    -- código ARCA CondicionIVAReceptorId
  nombre VARCHAR(120) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1
);
INSERT INTO condiciones_iva (id,nombre) VALUES
 (1,'IVA Responsable Inscripto'),
 (4,'IVA Sujeto Exento'),
 (5,'Consumidor Final'),
 (6,'Responsable Monotributo'),
 (7,'Sujeto No Categorizado'),
 (8,'Proveedor del Exterior'),
 (9,'Cliente del Exterior'),
 (10,'IVA Liberado - Ley 19.640'),
 (13,'Monotributista Social'),
 (15,'IVA No Alcanzado'),
 (16,'Monotributo Trabajador Independiente Promovido');
```

```sql
CREATE TABLE tipos_documento (
  id INT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL
);
INSERT INTO tipos_documento (id,nombre) VALUES
 (80,'CUIT'), (86,'CUIL'), (87,'CDI'), (89,'LC'), (90,'LE'),
 (91,'CI Extranjera'), (92,'En Trámite'), (93,'Acta de Nacimiento'),
 (94,'Pasaporte'), (95,'CI Bs As RNP'), (96,'DNI'),
 (99,'Sin identificar / Ventas globales diarias');
```

```sql
CREATE TABLE alicuotas_iva (
  id INT PRIMARY KEY,                    -- código AFIP de alícuota
  porcentaje DECIMAL(5,2) NOT NULL,
  nombre VARCHAR(40) NOT NULL
);
INSERT INTO alicuotas_iva (id,porcentaje,nombre) VALUES
 (3,0.00,'0%'), (4,10.50,'10,5%'), (5,21.00,'21%'),
 (6,27.00,'27%'), (8,5.00,'5%'), (9,2.50,'2,5%');
```

```sql
CREATE TABLE tributos_afip (
  id INT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  tipo ENUM('NACIONAL','PROVINCIAL','MUNICIPAL','PERCEPCION','RETENCION','OTRO') NOT NULL
);
INSERT INTO tributos_afip (id,nombre,tipo) VALUES
 (1,'Impuestos nacionales','NACIONAL'),
 (2,'Impuestos provinciales','PROVINCIAL'),
 (3,'Tributos municipales','MUNICIPAL'),
 (4,'Impuestos internos','NACIONAL'),
 (5,'Ingresos Brutos (IIBB)','PROVINCIAL'),
 (6,'Percepción de IVA','PERCEPCION'),
 (7,'Percepción de IIBB','PERCEPCION'),
 (8,'Percepciones por tributos municipales','MUNICIPAL'),
 (9,'Otras percepciones','PERCEPCION'),
 (10,'Impuesto interno a nivel ítem','NACIONAL'),
 (13,'Percepción de IVA a no categorizado','PERCEPCION'),
 (14,'Retención IIGG - RG 830','RETENCION'),
 (15,'Retención IVA - RG 3873','RETENCION'),
 (16,'Pago a cuenta IVA - RG 3873','RETENCION'),
 (17,'Percepción IVA RG 3873','PERCEPCION'),
 (18,'Retención IVA - RG 2616/2009','RETENCION'),
 (19,'Retención Ganancias - RG 2616/2009','RETENCION'),
 (99,'Otros','OTRO');
```

```sql
CREATE TABLE jurisdicciones (
  id INT PRIMARY KEY,                    -- código ARCA (0-24)
  codigo_cm INT NOT NULL,                -- código Convenio Multilateral (901-924)
  nombre VARCHAR(80) NOT NULL,
  codigo_iibb VARCHAR(10) NULL,          -- código provincial si difiere
  UNIQUE KEY uq_jurisdiccion_cm (codigo_cm)
);
INSERT INTO jurisdicciones (id,codigo_cm,nombre) VALUES
 (0,901,'Ciudad Autónoma de Buenos Aires'),
 (1,902,'Buenos Aires'), (2,903,'Catamarca'), (3,904,'Córdoba'),
 (4,905,'Corrientes'), (5,906,'Entre Ríos'), (6,907,'Jujuy'),
 (7,908,'Mendoza'), (8,909,'La Rioja'), (9,910,'Salta'),
 (10,911,'San Juan'), (11,912,'San Luis'), (12,913,'Santa Fe'),
 (13,914,'Santiago del Estero'), (14,915,'Tucumán'), (16,916,'Chaco'),
 (17,917,'Chubut'), (18,918,'Formosa'), (19,919,'Misiones'),
 (20,920,'Neuquén'), (21,921,'La Pampa'), (22,922,'Río Negro'),
 (23,923,'Santa Cruz'), (24,924,'Tierra del Fuego');
```

> **Atención:** la correspondencia `id ARCA` ↔ `codigo_cm` de la tabla de arriba es la estándar, pero debe validarse contra la tabla vigente de la Comisión Arbitral antes de usarla en producción. El `15` no existe. La fuente de ARCA para `stateId` es 0-24; la de IIBB es 901-924. En el seed conviene guardarlas como dos columnas separadas, no asumir que el orden es el mismo.

```sql
CREATE TABLE regimenes_retencion (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,    -- GANANCIAS_RG830, IVA_RG2854, IVA_RG3873, IIBB_CM, SUSS
  nombre VARCHAR(150) NOT NULL,
  tipo ENUM('GANANCIAS','IVA','IIBB','SUSS','OTRO') NOT NULL,
  tributo_afip_id INT NULL,              -- FK tributos_afip (14,15,16,17...)
  jurisdiccion_id INT NULL,              -- FK jurisdicciones (para IIBB)
  alicuota DECIMAL(6,3) NOT NULL DEFAULT 0,
  minimo_no_imponible DECIMAL(18,2) NOT NULL DEFAULT 0,
  base_calculo ENUM('NETO','TOTAL','GRAVADO','IVA') NOT NULL DEFAULT 'NETO',
  activo TINYINT(1) NOT NULL DEFAULT 1
);
```

```sql
CREATE TABLE comprobante_tributos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  comprobante_modulo VARCHAR(30) NOT NULL, -- PRESUPUESTO, NOTA_PEDIDO, REMITO_SALIDA, FACTURA_COMPRA, GASTO, ORDEN_PAGO, SDCOMP, DEVOLUCION
  comprobante_id INT NOT NULL,
  tipo ENUM('IVA','PERCEPCION_IVA','PERCEPCION_IIBB','IIBB','IMPUESTO_INTERNO','MUNICIPAL','OTRO') NOT NULL,
  tributo_afip_id INT NULL,
  impuesto_id INT NULL,
  jurisdiccion_id INT NULL,
  regimen_id INT NULL,
  descripcion VARCHAR(150) NULL,
  base_imponible DECIMAL(18,6) NOT NULL DEFAULT 0,
  alicuota DECIMAL(6,3) NOT NULL DEFAULT 0,
  importe DECIMAL(18,6) NOT NULL DEFAULT 0,
  moneda_codigo CHAR(3) NOT NULL DEFAULT 'ARS',
  cotizacion DECIMAL(18,6) NOT NULL DEFAULT 1,
  importe_ars DECIMAL(18,2) NOT NULL DEFAULT 0,
  importe_usd DECIMAL(18,2) NOT NULL DEFAULT 0,
  KEY idx_comprobante (comprobante_modulo, comprobante_id)
);
```

```sql
CREATE TABLE retenciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pago_id INT NULL,
  orden_pago_id INT NULL,
  proveedor_id INT NULL,
  cliente_id INT NULL,
  regimen_id INT NOT NULL,
  jurisdiccion_id INT NULL,
  numero_certificado VARCHAR(50) NULL,
  fecha DATE NOT NULL,
  base_imponible DECIMAL(18,6) NOT NULL DEFAULT 0,
  alicuota DECIMAL(6,3) NOT NULL DEFAULT 0,
  importe DECIMAL(18,6) NOT NULL DEFAULT 0,
  moneda_codigo CHAR(3) NOT NULL DEFAULT 'ARS',
  cotizacion DECIMAL(18,6) NOT NULL DEFAULT 1,
  importe_ars DECIMAL(18,2) NOT NULL DEFAULT 0,
  importe_usd DECIMAL(18,2) NOT NULL DEFAULT 0,
  usuario_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

```sql
CREATE TABLE comprobantes_fiscales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo_comprobante_id INT NOT NULL,
  punto_venta INT NOT NULL,
  numero INT NOT NULL,
  fecha DATE NOT NULL,
  cliente_id INT NULL,
  proveedor_id INT NULL,
  condicion_iva_receptor_id INT NULL,
  doc_tipo_receptor INT NULL,
  doc_numero_receptor VARCHAR(20) NULL,
  moneda_codigo CHAR(3) NOT NULL DEFAULT 'ARS',
  cotizacion DECIMAL(18,6) NOT NULL DEFAULT 1,
  neto_gravado DECIMAL(18,2) NOT NULL DEFAULT 0,
  neto_no_gravado DECIMAL(18,2) NOT NULL DEFAULT 0,
  exento DECIMAL(18,2) NOT NULL DEFAULT 0,
  iva_21 DECIMAL(18,2) NOT NULL DEFAULT 0,
  iva_105 DECIMAL(18,2) NOT NULL DEFAULT 0,
  iva_27 DECIMAL(18,2) NOT NULL DEFAULT 0,
  iva_5 DECIMAL(18,2) NOT NULL DEFAULT 0,
  iva_25 DECIMAL(18,2) NOT NULL DEFAULT 0,
  percepciones DECIMAL(18,2) NOT NULL DEFAULT 0,
  total DECIMAL(18,2) NOT NULL DEFAULT 0,
  total_ars DECIMAL(18,2) NOT NULL DEFAULT 0,
  total_usd DECIMAL(18,2) NOT NULL DEFAULT 0,
  cae VARCHAR(14) NULL,
  cae_vencimiento DATE NULL,
  estado ENUM('BORRADOR','EMITIDO','RECHAZADO','ANULADO') NOT NULL DEFAULT 'BORRADOR',
  request_json JSON NULL,
  response_json JSON NULL,
  comprobante_asociado_id INT NULL,
  usuario_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pv_numero (punto_venta, numero, tipo_comprobante_id)
);
```

### 4.5 Datos fiscales de la empresa

La identidad fiscal de la empresa ya vive en `tenants` (master) y la edita `EmpresaController`. Se propone **extender `tenants`** (migración master 014) para no duplicar:

```sql
ALTER TABLE tenants
  ADD COLUMN condicion_iva_id INT NULL,
  ADD COLUMN ingresos_brutos VARCHAR(30) NULL,
  ADD COLUMN inicio_actividades DATE NULL,
  ADD COLUMN provincia_id INT NULL,
  ADD COLUMN domicilio_fiscal VARCHAR(255) NULL,
  ADD COLUMN codigo_postal VARCHAR(10) NULL,
  ADD COLUMN ambiente_arca ENUM('HOMOLOGACION','PRODUCCION') NOT NULL DEFAULT 'HOMOLOGACION';
```

Y en el tenant, para la operación:

```sql
CREATE TABLE puntos_venta (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero INT NOT NULL,
  descripcion VARCHAR(100) NULL,
  tipo ENUM('WEB','CONTROLADOR_FISCAL','ELECTRONICO') NOT NULL DEFAULT 'ELECTRONICO',
  ultimo_numero INT NOT NULL DEFAULT 0,
  arca_habilitado TINYINT(1) NOT NULL DEFAULT 1,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_punto_venta (numero)
);

CREATE TABLE arca_credenciales (
  id INT PRIMARY KEY DEFAULT 1,
  ambiente ENUM('HOMOLOGACION','PRODUCCION') NOT NULL DEFAULT 'HOMOLOGACION',
  cuit VARCHAR(11) NOT NULL,
  certificado_path VARCHAR(255) NOT NULL,   -- fuera del webroot, storage/empresa_N/arca/
  clave_path VARCHAR(255) NOT NULL,
  token TEXT NULL,
  sign TEXT NULL,
  token_expira DATETIME NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  actualizado_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
);
```

> Los certificados y claves **nunca** van a `public/` ni a la raíz del repo. Se guardan en `storage/empresa_{id}/arca/` (bloqueado por `storage/.htaccess`) y se referencian por ruta.

### 4.6 Reglas de letra fiscal

| Emisor | Receptor | Comprobante |
|---|---|---|
| Responsable Inscripto | Responsable Inscripto | Factura A (1) |
| Responsable Inscripto | Monotributo / Monotributo Social / Promovido | Factura A (1) |
| Responsable Inscripto | Consumidor Final / Exento / No Categorizado / Exterior / Liberado | Factura B (6) |
| Monotributista o Exento | Cualquiera | Factura C (11) |
| Exportación | Cliente del exterior | Factura E (19) |
| Monotributista a RI (régimen M) | RI | Factura M (51) |

Notas de Crédito/Débito heredan la letra del comprobante que ajustan y deben referenciar el original (`CbtesAsoc`).
Recibos: A/B/C según la letra del comprobante que cancelan; no llevan CAE en WSFEv1.
Remito: letra R, sin CAE; no es comprobante fiscal.
Presupuesto / NP / SDCOMP: letra X, sin CAE.

---

## 5. Cotización del dólar (MonedAPI)

### 5.1 API

Base: `https://monedapi.ar/api/v2`

| Necesidad | Endpoint | Respuesta |
|---|---|---|
| Cotización actual de un par | `GET /usd/{origen}` | `{currency,name,origin,buy,sell,updatedAt,lastScrapedAt,valueType,change}` |
| Todas las cotizaciones | `GET /quotes` | array de pares |
| Cotización histórica por fecha | `GET /date/{YYYY-MM-DD}/usd/{origen}` | `{requestedAt,...,buy,sell,quotedAt,sameDay,daysStale,ageSeconds}` |
| Histórico entre fechas | `GET /history/usd/{origen}?from=...&to=...` | serie |

Orígenes útiles: `blue`, `oficial`, `bna`, `ccl`, `bolsa` (MEP), `tarjeta`, `cripto`, `mayorista`, `futuro`.
Reglas de la API:
- Se actualiza cada 5 minutos; cache de hasta 60 s.
- Límite: 20 pedidos / 10 s por IP en histórico/fecha.
- `403` (par inexistente) y `429` (rate limit) **no son JSON**; hay que chequear el status antes de parsear.
- `buy`/`sell` pueden ser `null` si no hay dato anterior a la fecha.

### 5.2 Servicio

`app/services/CotizacionService.php`:

```php
final class CotizacionService
{
    public function actual(string $fuente = 'BLUE', string $lado = 'VENTA'): array;
    public function delDia(string $fecha, string $fuente = 'BLUE', string $lado = 'VENTA'): array;
    public function convertir(string $monto, string $desde, string $hasta, string $cotizacion): string;
    public function idParaDocumento(string $fuente, string $lado): ?int;
}
```

Comportamiento:
1. Busca en `cotizaciones` la fila del día/fuente/lado.
2. Si no existe o tiene más de `refresco_minutos`, consulta la API con cURL (timeout 8 s, `User-Agent` propio).
3. Valida status 200 y JSON; si falla, usa la última cotización válida (≤ 24 h) y marca `origen_dato='CACHE'`.
4. Guarda/actualiza la fila y devuelve `['valor','compra','venta','fuente','fecha','hora','id','origen_dato']`.
5. Para históricos, `delDia()` consulta `/date/{fecha}/usd/{fuente}` y guarda con `origen_dato='HISTORICO'`.

### 5.3 Uso en documentos

- Al abrir un formulario, el JS recibe la cotización actual por un endpoint JSON (`/cotizaciones/actual`) y la muestra en el encabezado.
- Al agregar una línea, se guarda `moneda_codigo`, `cotizacion`, `cotizacion_id`, `precio_ars`, `precio_usd`.
- El usuario con permiso `cotizaciones.editar` puede modificar la cotización de la línea/documento; se registra en `audit_log` (evento `COTIZACION_OVERRIDE`).
- En el backend, **jamás** se confía en los importes derivados del POST: se recalculan con `Dinero`/`CotizacionService` a partir de `cantidad`, `precio`, `moneda` y `cotizacion`.
- En el header del layout se muestra un badge: `USD Blue $1.560,00 (venta) · 29/09 18:54`, con link a `/cotizaciones`.

### 5.4 Backfill histórico

`app/helpers/backfill_bimonetario.php`:

```bash
php app/helpers/backfill_bimonetario.php --tenant=2 --dry-run
php app/helpers/backfill_bimonetario.php --tenant=2 --desde=2023-01-01
php app/helpers/backfill_bimonetario.php --all
```

- Recorre por tabla/fecha (usa `created_at`, `fecha`, `fecha_factura`, `fecha_emision`).
- Pide la cotización histórica del día a MonedAPI (con caché en `cotizaciones`).
- Para filas en ARS: `importe_ars = importe`, `importe_usd = importe / cotizacion`.
- Para filas en USD (OC): `importe_usd = importe`, `importe_ars = importe * cotizacion`.
- Marca `bimonetario_origen = 'BACKFILL'` (columna auxiliar) y `bimonetario_completo = 1`.
- Reporta por tabla: filas procesadas, sin cotización, diferencias de totales > 0,01.
- Idempotente: no vuelve a tocar filas ya completas salvo `--force`.
- Rate limit: 1 request por fecha única, con sleep 0,1 s; para 3 años son ~1.100 fechas, muy por debajo del límite.

Si una fecha no tiene cotización (anterior al inicio del par), se usa la primera disponible y se marca `origen_dato='CACHE'`; el reporte lo lista.

---

## 6. Plan de migraciones

> Reglas del repo: migraciones en `app/helpers/migrations/`, sin `DELIMITER`, sin `;` en comentarios, sin funciones de ventana, con guardas `information_schema` + `PREPARE` para MySQL, y `SET @var := 0` en la rama vacía. Próximo número tenant: **062**. Próximo master: **014**.

### 6.1 Secuencia propuesta

| # | Archivo | Contenido |
|---|---|---|
| 062 | `062_bimonetario_monedas_cotizaciones.sql` | `monedas.codigo_iso/afip_codigo/decimales`, `cotizaciones`, `configuracion_monetaria`, seeds |
| 063 | `063_bimonetario_ventas.sql` | Líneas/cabeceras de presupuestos, NP, remitos, devoluciones; columnas fiscales internas (X/R) |
| 064 | `064_bimonetario_compras.sql` | OC, ingresos, facturas compra, órdenes pago, gastos |
| 065 | `065_bimonetario_finanzas_contabilidad.sql` | pagos, cheques, ctactes, cajas, movimientos, créditos, conciliaciones, asientos |
| 066 | `066_bimonetario_catalogo_produccion.sql` | productos, MP, costos, listas, historial, procesos de receta; SDCOMP |
| 067 | `067_fiscal_catalogos_arca.sql` | tipos_comprobante, condiciones_iva, tipos_documento, alicuotas_iva, tributos_afip, jurisdicciones, regimenes_retencion, puntos_venta, arca_credenciales |
| 068 | `068_fiscal_comprobantes_tributos.sql` | comprobantes_fiscales, comprobante_tributos, retenciones; columnas fiscales en documentos; cuentas contables nuevas |
| 069 | `069_bimonetario_indices_vistas.sql` | índices, vistas de libros IVA y de totales duales, triggers de consistencia |
| — | `app/helpers/backfill_bimonetario.php` | Backfill histórico (no es migración SQL) |
| 014 (master) | `014_tenant_datos_fiscales.sql` | `tenants.condicion_iva_id`, `ingresos_brutos`, `inicio_actividades`, `provincia_id`, `domicilio_fiscal`, `codigo_postal`, `ambiente_arca` |

### 6.2 Reglas de compatibilidad

- **Todo `ADD COLUMN`/`ADD KEY` con guarda** de `information_schema` + `PREPARE` (MySQL no acepta `IF NOT EXISTS`).
- **Defaults seguros** para que el código viejo siga funcionando mientras se migra módulo por módulo:
  - `moneda_codigo='ARS'`, `cotizacion=1`, `precio_ars=precio`, `precio_usd=0`, `importe_ars=importe`, `importe_usd=0`.
  - Los reportes viejos siguen leyendo `precio`/`monto`/`total` sin cambios.
- **No renombrar ni borrar** columnas existentes en esta etapa. `precio` sigue siendo el importe original; `monto` sigue siendo el importe original; `saldo` sigue siendo el saldo ARS.
- **Backfill después de la migración**, no dentro: la migración deja los datos operativos y el script completa los derivados.
- **Idempotencia**: todas las migraciones se pueden correr dos veces sin error.
- **Rollback**: no se implementa rollback automático; las columnas nuevas son nullable/default, así que el código viejo puede convivir. Para volver atrás, se dejan de usar.

### 6.3 Vistas y reportes

- `vststock_*` no cambian (stock no es monetario).
- Nuevas vistas:
  - `vst_libro_iva_ventas`: comprobantes fiscales de venta con neto, IVA por alícuota, percepciones, total ARS/USD.
  - `vst_libro_iva_compras`: ídem compras.
  - `vst_ctacte_saldos`: saldo por cliente en ARS y USD.
  - `vst_caja_saldos`: saldo por caja/banco en su moneda + equivalente ARS/USD.
  - `vst_documentos_totales`: totales duales por módulo/fecha (para dashboard).

---

## 7. Cambios de código

### 7.1 Fundación (Fase A)

1. `app/helpers/Dinero.php` (o `app/core/Dinero.php`):
   - Value object inmutable: `Dinero::ars('1234.56')`, `Dinero::usd('100.00', '1560.00')`.
   - Métodos: `sumar`, `restar`, `multiplicar`, `convertir`, `ars()`, `usd()`, `formatear()`, `redondear()`.
   - Usa `bcadd/bcsub/bcmul/bcdiv/bccomp` con escala 6 y redondeo a 2.
   - `formatear($codigo)` devuelve `$ 1.234,56` o `US$ 100,00`.
2. `app/helpers/money.php` (funciones globales para vistas, registradas en `check_escaping`):
   - `money($importe, $moneda='ARS')`, `money_both($ars, $usd)`, `fx($cotizacion)`.
3. `app/services/CotizacionService.php`.
4. `app/helpers/Totalizador.php`: recibe líneas + impuestos + cotización y devuelve totales duales, IVA por alícuota, percepciones y redondeo.
5. `app/models/Cotizacion.php` y `Moneda.php`.
6. `app/helpers/backfill_bimonetario.php`.
7. Endpoint `/cotizaciones/actual` + badge en `layout/header.php`.
8. Permisos nuevos en `app/config/permisos.php`: `cotizaciones.ver`, `cotizaciones.editar`, `fiscal.*`, `libro_iva.ver`.

### 7.2 Módulos por fase

| Fase | Módulos | Cambios clave |
|---|---|---|
| B | Presupuestos, NP, Remitos, Devoluciones, Cobros, Ctacte clientes | Líneas con moneda, totales duales, PDFs/mails, ctacte por moneda, cobro por moneda |
| C | OC, Ingresos, Facturas compra, Órdenes pago, Gastos | Moneda por línea/compra, IVA/percepciones, asientos duales, cuenta 1200/2400 |
| D | Cajas/Bancos, Cheques, Créditos, Cta Cte Empresa, SDCOMP | Movimientos duales, cheques en su moneda, saldos por moneda |
| E | Productos, MP, Listas de precios, Recetas/Producción | Precio nativo + dual, listas por moneda, costo de receta dual, actualización por cotización |
| F | Fiscal ARCA | Catálogos, datos fiscales, letra/código, IVA/IIBB/percepciones/retenciones, libros IVA, PDFs fiscales |
| G | ARCA WSAA/WSFEv1 | Token/sign, último autorizado, CAE, contingencia, exportación de libros |
| H | Reportes/Dashboard | Totales duales, tablero de exposición USD, diferencias de cambio |

### 7.3 Modelos/controladores/vistas con impacto

- Modelos (orden de ataque): `Presupuesto`, `Notapedido`, `Remitosalida`, `Devolucion`, `Cobro`, `CuentaCorrienteCliente`, `Ordencompra`, `Ingresomercaderia`, `Facturacompra`, `Ordenpago`, `Gasto`, `Impuesto`, `Cheque`, `CuentaCorrienteEmpresa`, `CajaBanco`, `CreditoBancario`, `AsientoContable`, `Sdcomp`, `Producto`, `Materiaprima`, `ListaPrecio`, `Receta`, `Ordenproduccion`, `Configuracion`.
- Controladores: los anteriores + `ContabilidadController`, `HomeController`, `EmpresaController`, `ConfiguracionesController`, `ListaspreciosController`, `PresupuestosController`, etc.
- Vistas: `presupuestos/*`, `notas_pedido/*`, `remitos_salida/*`, `devoluciones/*`, `cobros/*`, `cta_cte/*`, `cuenta_corriente_emp/*`, `ordenes_compras/*`, `ingresos/*`, `facturas_compra/*`, `ordenes_pago/*`, `gastos/*`, `cheques/*`, `contabilidad/*`, `productos/*`, `materias_primas/*`, `listasprecios/*`, `recetas/*`, `produccion/*`, `sdcomp/*`, `home/*`.
- PDFs: `remito_salida`, `presupuesto`, `nota_pedido`, `devolucion`, `sdcomp_movimiento`, `lista_precios`, `ctacte_deuda`, `ctacte_pago`.
- Mails: `pago`, `ctacte_deuda`, `ctacte_pago`, y los templates de `email_templates`.
- JavaScript de formularios: reemplazar cálculos `parseFloat` por datos duales provistos por el backend; el total mostrado se calcula en el cliente solo como preview, el backend manda.

### 7.4 Asientos automáticos

`AsientoAutomatico` debe recibir un `DocumentoFiscal`/`Totalizador` en lugar de un `float`:

```php
$asientoAuto->ventaDebito($clienteId, $totales, 'REMITO', $remitoId, $usuarioId, $clienteNombre);
```

Asiento de venta (ejemplo, Factura A en ARS):

```
DEBE  1400 Ctacte clientes        total_ars
HABER 4100 Ventas                 neto_gravado_ars
HABER 2450 IVA Débito Fiscal      iva_ars
HABER 2460 Percepciones           percepciones_ars
```

Asiento de compra:

```
DEBE  5100 Compras                neto_ars
DEBE  1250 IVA Crédito Fiscal     iva_ars
DEBE  2460 Percepciones           percepciones_ars
HABER 2100 Proveedores            total_ars
```

Pago con retención:

```
DEBE  2100 Proveedores            total_ars
HABER 2461 Retenciones            retencion_ars
HABER 1101 Caja/Banco             neto_pagado_ars
```

Diferencia de cambio (cobro/pago en moneda distinta):

```
DEBE/HABER 4900/5900 Diferencia de cambio   fx_ars
```

### 7.5 CTacte por moneda

- `cuentas_corriente_clientes` mantiene:
  - `moneda_codigo` de la operación.
  - `monto` (original), `monto_ars`, `monto_usd`.
  - `saldo` (legacy, = `saldo_ars`), `saldo_ars`, `saldo_usd`, `saldo_moneda`.
- `CuentaCorrienteCliente::registrarDebito/Credito` recibe `moneda_codigo` y actualiza solo el saldo de esa moneda.
- `Cobro::registrar` valida contra `saldo_{moneda}` y aplica a remitos de esa moneda (FIFO por moneda).
- Si el cobro es en otra moneda, se exige `cotizacion_cancelacion` y se genera:
  - crédito en la moneda de la deuda por el equivalente,
  - débito/crédito por diferencia de cambio,
  - movimiento de caja en la moneda recibida.
- La deuda total del cliente se muestra desglosada: `ARS X | USD Y | Total estimado ARS Z`.

### 7.6 Productos, MP y listas

- `productos.precio_venta` es el precio en `moneda_venta_codigo` (default ARS).
- `precio_venta_ars/usd` son snapshots actualizados al editar el precio y por el cron de cotización (si el precio es USD, el ARS se recalcula; si es ARS, el USD se recalcula).
- `listas_precios.moneda_codigo` define la moneda de la lista. Al crear una lista se copian los precios en esa moneda; el detalle guarda `precio_ars/usd` con la cotización del momento.
- En presupuestos/NP/remitos, el selector de lista completa el precio en la moneda de la lista; si la línea es de otra moneda, se convierte con la cotización del documento y se muestra el precio original + equivalente.
- `MateriaPrima::getUltimosPreciosCompra()` debe devolver `precio`, `moneda_codigo`, `cotizacion`, `precio_ars`, `precio_usd`; el costo de receta se calcula en ARS y USD.

---

## 8. Consolidación de `tenant_schema.sql` (tenant nuevo sin migraciones)

### 8.1 Objetivo

Que un tenant nuevo:

1. Nazca con **todas** las tablas, columnas, índices, vistas, triggers y semillas al día.
2. Quede con `schema_version = último` (no 0).
3. No dependa de correr 59 migraciones.
4. Siga usando las migraciones para tenants existentes y para futuros cambios.

### 8.2 Cómo generarlo (procedimiento reproducible)

No editar `tenant_schema.sql` a mano. Generarlo desde una BD “canónica”:

1. Crear una BD temporal `tenant_baseline`.
2. Cargar el `tenant_schema.sql` actual.
3. Aplicar todas las migraciones `003..N` con el mismo splitter del `MigrationManager` (o directamente desde un tenant de producción ya migrado).
4. Comparar el schema resultante con `tenant_pistachos`/`tenant_dmtech`/`tenant_gerfamec` (deben ser idénticos; hoy lo son).
5. Volcar el schema con `mysqldump --no-data --routines --triggers --skip-add-drop-table --skip-comments`.
6. Quitar `AUTO_INCREMENT=...`, `DEFINER=...` y datos.
7. Agregar el bloque de semillas completo (ver 8.3).
8. Guardar como `app/helpers/squemadb/tenant_schema.sql`.
9. Probar: crear un tenant desde el panel y verificar:
   - `schema_version = último`,
   - 66 tablas + 2 vistas + 1 trigger,
   - semillas presentes,
   - `php app/helpers/test_rbac.php` y `check_seguridad.php` OK.

Idealmente, agregar un script `app/helpers/generar_tenant_schema.php` que haga 1-8 automáticamente desde una BD de referencia, y un test de CI que compare el schema de un tenant nuevo contra el de referencia (sin datos).

### 8.3 Semillas que debe incluir el baseline

- `monedas`: ARS/USD/EUR con `codigo_iso`, `afip_codigo`, `decimales`, `activo`.
- `categorias_mp_id`: Alimenticia, Metalmecánica, Agroindustria, Ferretería.
- `unidad_medida`: Unidad, Kg, L, M, mm (con `activo=1`).
- `clientes`: cliente ocasional 9999.
- `impuestos`: IVA 21/10,5/27/2,5/5/0, EXENTO, NOGRAV, IVA0X + nuevas alícuotas AFIP.
- `cuentas_contables`: plan completo de 003 + 015 + 024 + nuevas cuentas 1200/2400/2410/2420/2300/4800/5800.
- `numeradores`: REMITO, DEVOLUCION, TRANSFERENCIA, ORDEN_PAGO (con prefijos actuales).
- `depositos`: Principal, En Tránsito, MP sobrante, Productos Reservados (NP).
- `listas_precios`: Lista Base.
- `email_templates`: 6 plantillas default.
- `configuraciones`: todas las claves default.
- `categorias_gastos_ingresos`.
- Catálogos fiscales: `tipos_comprobante`, `condiciones_iva`, `tipos_documento`, `alicuotas_iva`, `tributos_afip`, `jurisdicciones`, `regimenes_retencion`.
- `configuracion_monetaria`.
- `puntos_venta`: uno por defecto (número 1, WEB/ELECTRONICO) o ninguno hasta que se configure.
- Roles: opcional; `Rol::asegurarSistema()` los crea. Si se quieren en el baseline, sembrar `roles` + `roles_permisos` con los defaults de `permisos.php`.

### 8.4 Cambios en `Tenant::createDatabase()`

1. Reemplazar `parseSqlStatements()` por un splitter robusto compartido (extraer `SqlSplitter` de `MigrationManager` y usarlo en ambos).
2. **No silenciar errores**: si un statement falla, lanzar excepción, borrar la BD recién creada (o marcarla como fallida) y devolver error al panel. Un tenant a medio crear es peor que un alta fallida.
3. Después de crear la BD, setear `schema_version` en la master al último número de migración disponible. Opciones:
   - `Tenant::createDatabase()` recibe el `schemaVersion` y hace `UPDATE tenants SET schema_version = ?` después del `INSERT` (el tenant aún no existe cuando se crea la BD; el update va en `AdminController` después de `create()`).
   - O `AdminController` llama `(new MigrationManager())->setVersion($tenantId, $latest)` inmediatamente después de `$tenantModel->create(...)`.
4. Si en el futuro se agrega una migración, el baseline se regenera y el `schema_version` del nuevo tenant pasa a ese número. Los tenants existentes corren la migración normalmente.
5. `createDatabase()` debe usar `utf8mb4_unicode_ci`, `SET time_zone='-03:00'` y `FOREIGN_KEY_CHECKS=0` durante la carga (ya lo hace el SQL).

### 8.5 Verificación de que no queden migraciones pendientes

- En `Admin → Migraciones`, un tenant nuevo debe mostrar **0 pendientes**.
- `MigrationManager::getPending($tenantId)` debe devolver vacío.
- Si se corre `runForTenant` igual, todas las migraciones deben ser no-op idempotentes (probar en un tenant de test).

---

## 9. Impuestos, percepciones, retenciones e IIBB

### 9.1 IVA

- Alícuotas AFIP: 0%, 2,5%, 5%, 10,5%, 21%, 27%.
- Cada línea de comprobante guarda `alicuota_iva` y `iva_ars/usd`.
- El comprobante guarda el desglose por alícuota (`iva_21`, `iva_105`, etc.) para ARCA y libros IVA.
- Factura A: IVA discriminado. Factura B: IVA contenido (se imprime “IVA Contenido”). Factura C: sin IVA.
- Libros IVA: ventas y compras por período, con neto gravado por alícuota, IVA, percepciones y total.

### 9.2 Percepciones

- Se suman al total del comprobante.
- Tipos AFIP: 6 (Percepción IVA), 7 (Percepción IIBB), 8 (Percepción municipal), 9 (Otras), 13 (Percepción IVA a no categorizado), 17 (Percepción IVA RG 3873).
- Se guardan en `comprobante_tributos` con `base_imponible`, `alicuota`, `importe`, `jurisdiccion_id`, `regimen_id`.
- En ventas: si la empresa es agente de percepción (IIBB/IVA), se calculan y se suman.
- En compras: se registran las percepciones sufridas y se computan como crédito/deducible según corresponda.

### 9.3 Retenciones

- Se practican al **pagar**, no al facturar.
- Tipos: Ganancias RG 830 (tributo 14), IVA RG 2854 (15), IVA RG 3873 (16/17), IIBB Convenio Multilateral, SUSS.
- Se guardan en `retenciones` con certificado, base, alícuota, importe y moneda dual.
- El pago al proveedor se registra por el total y se acredita la retención a `2420 Retenciones a Depositar`.
- Se pueden emitir certificados de retención (PDF) y exportar SICORE (fase posterior).

### 9.4 IIBB

- `jurisdicciones` con código ARCA y código CM.
- `regimenes_retencion`/`comprobante_tributos` con jurisdicción y alícuota.
- `clientes`/`proveedores`: `jurisdiccion_iibb`, `ingresos_brutos`, `agente_percepcion`, `agente_retencion`.
- Reporte de ventas por jurisdicción (base para Convenio Multilateral).
- Alícuotas provinciales: no hardcodear; cargar en `alicuotas_iibb` por jurisdicción/actividad/fecha, con ABM en Empresa → Impuestos.

---

## 10. ARCA: alcance y fases

### 10.1 Fase F (datos y PDF, sin web service)

- Catálogos y campos fiscales.
- Determinación de letra/código.
- Cálculo de IVA/percepciones/retenciones.
- PDFs con letra, código, CUIT, condición IVA, CAE (si existe), “IVA Contenido” en B, leyendas.
- Libros IVA ventas/compras.
- Estados fiscales (`NO_FISCAL`, `PENDIENTE`, `EMITIDO`, `RECHAZADO`, `ANULADO`).

### 10.2 Fase G (WSAA/WSFEv1)

- `ArcaService`:
  - WSAA: generar TRA, firmar, obtener token/sign, cachear hasta expiración.
  - WSFEv1: `FECAESolicitar`, `FECompUltimoAutorizado`, `FEParamGet*` (tipos, alícuotas, monedas, condiciones IVA, cotización).
  - Homologación y producción por `ambiente_arca`.
  - Manejo de errores/observaciones, contingencia (guardar request/response, reintentar).
- Solo se emiten comprobantes fiscales; presupuestos/NP/remitos/SDCOMP siguen internos.
- Certificados y claves en `storage/empresa_{id}/arca/`, nunca en git.
- Auditoría de emisión/anulación.
- No se implementa en la primera etapa porque requiere certificados, punto de venta habilitado y decisiones del cliente.

---

## 11. Verificación y calidad

### 11.1 Gates existentes

Antes de cada commit:

```bash
php -l app/controllers/FooController.php
php -l app/models/Foo.php
php app/helpers/check_escaping.php
php app/helpers/test_rbac.php
php app/helpers/check_seguridad.php
composer audit --no-dev
```

### 11.2 Gates nuevos propuestos

1. **`check_dinero.php`**: falla si encuentra `number_format(` con `$` fijo en vistas de comprobantes, o `float` en cálculos de dinero nuevos, o `*`/`/` directos sobre columnas monetarias fuera de `Dinero`.
2. **`check_bimonetario.php`**: para cada tabla de la lista, verifica que existan las columnas duales y que `importe_ars/usd` no estén ambos en 0 cuando el importe original no es 0 (en datos nuevos).
3. **Test de totales**: fixtures de presupuestos mixtos (ARS+USD), verifica:
   - suma de líneas = total,
   - `total_ars` y `total_usd` coherentes con la cotización,
   - redondeo a 2,
   - PDF/HTML no rompe.
4. **Test de schema**: tenant nuevo vs. tenant migrado (mismas tablas/columnas/índices).
5. **Test de migraciones idempotentes**: correr 062-069 dos veces sobre una BD de test.

### 11.3 Validación SQL sin datos

Usar el patrón del repo: `PDO::ATTR_EMULATE_PREPARES => false` + `prepare($sql)` sin ejecutar para validar columnas/tablas. No alcanza para SQL interpolado.

---

## 12. Riesgos y decisiones abiertas

### 12.1 Riesgos

1. **Datos históricos**: sin cotización histórica, el USD equivalente es estimado. Mitigación: backfill con MonedAPI histórico y marcar `origen_dato`.
2. **Redondeo**: sumar líneas redondeadas vs. total calculado puede dar 1 centavo. Mitigación: línea de ajuste o ajuste en la última línea, documentado.
3. **Deudas mixtas**: un cliente con deuda ARS y USD; un pago en una moneda no cancela la otra sin acuerdo. Mitigación: subledger por moneda + cancelación cruzada explícita.
4. **Contabilidad**: el mayor debe balancear en ARS; los memo USD pueden no balancear si hay líneas con cotizaciones distintas. Mitigación: consolidar a la cotización del asiento.
5. **ARCA**: certificados, puntos de venta, cotización oficial, errores 10119/10242. Mitigación: fase G separada, homologación primero.
6. **Performance**: más columnas e índices; backfill pesado. Mitigación: migraciones por módulo, índices al final, scripts con lotes.
7. **Compatibilidad**: el código viejo sigue leyendo columnas viejas; hay que evitar que escriba importes duales en 0. Mitigación: defaults y un `Totalizador` central; no permitir POST directo a columnas derivadas.

### 12.2 Decisiones que necesito confirmar

1. **Fuente de cotización**: ¿blue venta para documentos internos y oficial/BNA venta para fiscales? ¿O una sola fuente (blue) para todo?
2. **Cancelación cruzada ARS/USD**: ¿permitir pagar deuda USD con ARS (y viceversa) con cotización explícita, o exigir pago en la misma moneda?
3. **Backfill histórico**: ¿usar cotización histórica por fecha (recomendado) o cotización actual para todo lo viejo?
4. **Alcance fiscal**: ¿Fase F (datos + PDF + libros) ahora y WSAA/WSFEv1 después, o se espera emisión electrónica real en esta iteración?
5. **Columnas viejas**: ¿mantener `precio`/`monto`/`saldo` como “importe original” (recomendado) o renombrarlas a `precio_moneda`/`monto_moneda`?
6. **Baseline**: ¿genero `tenant_schema.sql` desde la BD live v61 + 062-069 (recomendado) o prefieren un SQL consolidado escrito a mano?

---

## 13. Anexo A — Códigos ARCA de referencia

### 13.1 Tipos de comprobante (CbteTipo)

| Código | Letra | Nombre |
|---|---|---|
| 1 | A | Factura A |
| 2 | A | Nota de Débito A |
| 3 | A | Nota de Crédito A |
| 4 | A | Recibo A |
| 6 | B | Factura B |
| 7 | B | Nota de Débito B |
| 8 | B | Nota de Crédito B |
| 9 | B | Recibo B |
| 11 | C | Factura C |
| 12 | C | Nota de Débito C |
| 13 | C | Nota de Crédito C |
| 15 | C | Recibo C |
| 19 | E | Factura de Exportación |
| 20 | E | Nota de Débito E |
| 21 | E | Nota de Crédito E |
| 51 | M | Factura M |
| 52 | M | Nota de Débito M |
| 53 | M | Nota de Crédito M |
| 54 | M | Recibo M |
| 91 | R | Remito |

### 13.2 Alícuotas de IVA

| Código | Porcentaje |
|---|---|
| 3 | 0,00 % |
| 4 | 10,50 % |
| 5 | 21,00 % |
| 6 | 27,00 % |
| 8 | 5,00 % |
| 9 | 2,50 % |

### 13.3 Condición frente al IVA del receptor

| Código | Nombre |
|---|---|
| 1 | IVA Responsable Inscripto |
| 4 | IVA Sujeto Exento |
| 5 | Consumidor Final |
| 6 | Responsable Monotributo |
| 7 | Sujeto No Categorizado |
| 8 | Proveedor del Exterior |
| 9 | Cliente del Exterior |
| 10 | IVA Liberado - Ley 19.640 |
| 13 | Monotributista Social |
| 15 | IVA No Alcanzado |
| 16 | Monotributo Trabajador Independiente Promovido |

> ARCA rechaza los códigos 2, 3, 11, 12 y 14 (error 10242). No usarlos.

### 13.4 Tipos de documento

| Código | Nombre |
|---|---|
| 80 | CUIT |
| 86 | CUIL |
| 87 | CDI |
| 89 | LC |
| 90 | LE |
| 91 | CI Extranjera |
| 92 | En Trámite |
| 93 | Acta de Nacimiento |
| 94 | Pasaporte |
| 95 | CI Bs As RNP |
| 96 | DNI |
| 99 | Sin identificar / Ventas globales diarias |

### 13.5 Monedas (MonId)

| Código | Moneda |
|---|---|
| PES | Pesos argentinos |
| DOL | Dólar estadounidense |
| 060 | Euro |
| 012 | Real |
| 011 | Peso uruguayo |
| 021 | Libra esterlina |
| 064 | Yuan |

### 13.6 Tributos y percepciones (Tributos[].Id)

| Código | Nombre |
|---|---|
| 1 | Impuestos nacionales |
| 2 | Impuestos provinciales |
| 3 | Tributos municipales |
| 4 | Impuestos internos |
| 5 | Ingresos Brutos (IIBB) |
| 6 | Percepción de IVA |
| 7 | Percepción de IIBB |
| 8 | Percepciones por tributos municipales |
| 9 | Otras percepciones |
| 10 | Impuesto interno a nivel ítem |
| 13 | Percepción de IVA a no categorizado |
| 14 | Retención IIGG - RG 830 |
| 15 | Retención IVA - RG 3873 |
| 16 | Pago a cuenta IVA - RG 3873 |
| 17 | Percepción IVA RG 3873 |
| 18 | Retención IVA - RG 2616/2009 |
| 19 | Retención Ganancias - RG 2616/2009 |
| 99 | Otros |

### 13.7 Provincias (stateId ARCA / código CM)

| ARCA | CM | Jurisdicción |
|---|---|---|
| 0 | 901 | Ciudad Autónoma de Buenos Aires |
| 1 | 902 | Buenos Aires |
| 2 | 903 | Catamarca |
| 3 | 904 | Córdoba |
| 4 | 905 | Corrientes |
| 5 | 906 | Entre Ríos |
| 6 | 907 | Jujuy |
| 7 | 908 | Mendoza |
| 8 | 909 | La Rioja |
| 9 | 910 | Salta |
| 10 | 911 | San Juan |
| 11 | 912 | San Luis |
| 12 | 913 | Santa Fe |
| 13 | 914 | Santiago del Estero |
| 14 | 915 | Tucumán |
| 16 | 916 | Chaco |
| 17 | 917 | Chubut |
| 18 | 918 | Formosa |
| 19 | 919 | Misiones |
| 20 | 920 | Neuquén |
| 21 | 921 | La Pampa |
| 22 | 922 | Río Negro |
| 23 | 923 | Santa Cruz |
| 24 | 924 | Tierra del Fuego |

> El código 15 no existe. Validar la tabla CM vigente antes de producción.

### 13.8 Fuentes consultadas

- MonedAPI: <https://monedapi.ar/docs>, <https://monedapi.ar/docs/currencies.html>, <https://monedapi.ar/docs/consulta-por-fecha.html>.
- ARCA/AFIP: tablas de tipos de comprobante, alícuotas, condiciones IVA, tipos de documento, monedas, tributos y provincias (documentación de WSFEv1 y Libro IVA Digital).
- Convenio Multilateral: códigos 901-924 (Comisión Arbitral).

---

## 14. Anexo B — Ejemplo de presupuesto mixto

| # | Ítem | Cantidad | Moneda | Precio | Cotización | Subtotal ARS | Subtotal USD |
|---|---|---|---|---|---|---|---|
| 1 | Producto A | 10 | ARS | 1.500,00 | 1.560,00 | 15.000,00 | 9,62 |
| 2 | Producto B | 2 | USD | 120,00 | 1.560,00 | 374.400,00 | 240,00 |
| 3 | Servicio C | 1 | ARS | 50.000,00 | 1.560,00 | 50.000,00 | 32,05 |

- `total_ars = 15.000 + 374.400 + 50.000 = 439.400,00`
- `total_usd = 9,62 + 240,00 + 32,05 = 281,67` (redondeo por línea)
- Si se fiscaliza en ARS: Factura A/B por `439.400,00`, con detalle interno de las líneas USD.
- Si se fiscaliza en USD: Factura en DOL con cotización oficial (no la blue), y los ítems ARS se convierten a USD con esa cotización fiscal. Las líneas originales quedan guardadas para trazabilidad.

---

## 15. Anexo C — Orden de implementación recomendado (checklist)

- [ ] Aprobar este documento y las 6 decisiones de §12.2.
- [ ] Crear `docs/bimonetario-arquitectura.md` (este archivo) y enlazarlo desde README/AGENTS.
- [ ] Implementar `Dinero`, `CotizacionService`, `Totalizador`, `money()`.
- [ ] Migración 062 (monedas/cotizaciones) + seeds.
- [ ] Endpoint y badge de cotización.
- [ ] Migración 063 (ventas) + backfill de ventas.
- [ ] Refactor Presupuestos/NP/Remitos/Devoluciones + PDFs + mails.
- [ ] Refactor Cobros/Ctacte + tests de saldos por moneda.
- [ ] Migración 064 (compras) + refactor OC/Ingresos/Facturas/OP/Gastos.
- [ ] Migración 065 (finanzas/contabilidad) + asientos duales.
- [ ] Migración 066 (catálogo/producción/SDCOMP).
- [ ] Migración 067/068 (fiscal ARCA) + PDFs + libros IVA.
- [ ] Regenerar `tenant_schema.sql` + ajustar `Tenant::createDatabase` + `schema_version`.
- [ ] Correr gates + pruebas manuales con los 3 tenants.
- [ ] Fase G (WSAA/WSFEv1) cuando haya certificados.

---

## 16. Estado de implementación (2026-12-09)

### 16.1 Hecho

- **Fundación de código**
  - `app/helpers/Dinero.php`: value object ARS/USD con BCMath (escala 6, redondeo a 2).
  - `app/helpers/money.php`: `money()`, `money_both()`, `fx()`, `moneda_simbolo()`, `moneda_label()`.
  - `app/helpers/Totalizador.php`: totales duales, IVA por alícuota, percepciones y retenciones.
  - `app/services/CotizacionService.php`: MonedAPI actual + histórica, caché en `cotizaciones`, fallback a última cotización (≤ 24 h) marcada `CACHE`.
  - `app/models/Moneda.php` y `app/models/Cotizacion.php`.
  - `app/helpers/backfill_bimonetario.php`: backfill histórico por fecha, idempotente, `--dry-run`/`--force`/`--desde`.
- **UI de cotización**
  - `app/controllers/CotizacionesController.php` (`index`, `actual` JSON, `update`).
  - `app/views/cotizaciones/index.php` con cards Blue/Oficial/MEP, configuración y últimas cotizaciones.
  - Badge en `app/views/layout/header.php` que consulta `/cotizaciones/actual`.
  - Permisos `cotizaciones.ver` / `cotizaciones.editar` en `app/config/permisos.php`.
- **Migraciones tenant 062-068**
  - `062_bimonetario_monedas_cotizaciones.sql`: ISO/AFIP en `monedas`, `cotizaciones`, `configuracion_monetaria`.
  - `063_bimonetario_ventas.sql`: presupuestos, NP, remitos, devoluciones (líneas y cabeceras, campos fiscales, totales duales).
  - `064_bimonetario_compras.sql`: OC, ingresos, facturas compra, órdenes pago, gastos.
  - `065_bimonetario_finanzas_contabilidad.sql`: pagos, cheques, ctactes, cajas, créditos, asientos.
  - `066_bimonetario_catalogo_produccion_sdcomp.sql`: productos, MP, costos, listas, historial, procesos de receta, SDCOMP, tablas legacy.
  - `067_fiscal_catalogos_arca.sql`: tipos de comprobante, condiciones IVA, tipos de documento, alícuotas, tributos, jurisdicciones, regímenes de retención, puntos de venta, credenciales ARCA, datos fiscales de clientes/proveedores.
  - `068_fiscal_comprobantes_tributos.sql`: `comprobantes_fiscales`, `comprobante_tributos`, `retenciones` y cuentas contables nuevas.
  - **Probadas** sobre una copia del schema real v61: 7/7 OK y **idempotentes** (segunda corrida sin errores).
- **Baseline de tenant**
  - `app/helpers/generar_tenant_schema.php` regenera `tenant_schema.sql` desde la base canónica.
  - `app/helpers/squemadb/tenant_schema.sql` nuevo: **96 tablas + 2 vistas + 1 trigger + semillas** (monedas, unidades, categorías, cliente 9999, impuestos, cuentas contables, numeradores, depósitos, listas, email templates, catálogos fiscales, configuración monetaria).
  - **Probado** creando una BD desde el archivo y desde `Tenant::createDatabase()`: 96 tablas, 2 vistas, 1 trigger, semillas OK.
- **Alta de tenants**
  - `Tenant::createDatabase()` ahora usa un splitter robusto (comillas + BEGIN/END), **no silencia errores**, borra la BD si la creó y falló, y valida el nombre.
  - `AdminController::create()` fija `tenants.schema_version` al último número de migración después de crear el tenant.
- **Backfill probado** con un documento del 2025-01-15: cotización histórica 1.240, `importe_ars` y `importe_usd` correctos.
- **Seguridad**: PHPMailer actualizado a 7.5.0 para que `composer audit --no-dev` no falle. Gates `php -l` (342 archivos), `check_escaping`, `test_rbac` y `check_seguridad` OK.

### 16.2 Pendiente (siguiente etapa)

- Refactor de **Presupuestos** (form con moneda por línea, totales duales, PDF).
- Refactor de **NP / Remitos / Devoluciones / Cobros / Ctacte** (subledger por moneda y cancelación cruzada).
- Refactor de **Compras** (OC, ingresos, facturas, órdenes de pago, gastos) y asientos duales con IVA/percepciones/retenciones.
- Refactor de **Tesorería** (cajas, cheques, créditos, cta cte empresa, SDCOMP).
- Refactor de **Catálogo/Producción** (precio nativo + dual, listas por moneda, costos de receta).
- **Fiscal ARCA**: UI de datos fiscales, determinación de letra/código, PDFs con letra/CAE, libros IVA, percepciones/retenciones/IIBB.
- **WSAA/WSFEv1** (Fase G) con certificados y punto de venta.
- Tests de integración con BD efímera y `check_bimonetario.php`.

### 16.3 Cómo desplegar esta primera etapa

1. **Backup** de master y tenants.
2. En **Admin → Migraciones**, ejecutar **062 a 068** en todos los tenants. Son aditivas: las columnas nuevas tienen defaults y el código viejo sigue funcionando.
3. Verificar en **Empresa → Cotizaciones / Dólar** que Blue/Oficial/MEP respondan y guardar la configuración (Blue interno, Oficial fiscal, Venta).
4. Correr el backfill por tenant:
   ```bash
   php app/helpers/backfill_bimonetario.php --tenant=2 --dry-run
   php app/helpers/backfill_bimonetario.php --tenant=2
   ```
5. Repetir para el resto. El script es idempotente: no vuelve a tocar filas ya completas salvo `--force`.
6. Los tenants nuevos ya no necesitan correr 003-068: nacen con el baseline y `schema_version` al día.

> **Estado transitorio:** el schema ya es bimonetario y la cotización funciona, pero los módulos todavía escriben/leen las columnas originales (`precio`, `monto`, `saldo`). Hasta completar el refactor de cada módulo, los importes duales de los registros nuevos no se completan automáticamente; el backfill completa los históricos. Las migraciones nuevas no rompen el comportamiento actual.

---

## 17. Segunda iteración (2026-12-09): módulos conectados

Además de la fundación, en esta iteración se conectaron los circuitos principales para que un tenant nuevo cargue importes ARS/USD desde el día uno:

### 17.1 Ventas

- **Presupuestos**: `Presupuesto::create/update` calculan con `DocumentoBimonetario`/`Totalizador`; guardan `moneda_codigo`, `cotizacion`, `precio_ars/usd`, `importe_ars/usd`, IVA y totales duales. El formulario tiene cotización de documento, selector de moneda por línea y preview de totales; la vista y el PDF muestran ambos totales. `letra = P`, `estado_fiscal = NO_FISCAL`.
- **Notas de Pedido**: mismo tratamiento (`letra = N`). La NP automática hereda moneda, cotización y alícuota de cada línea del presupuesto. El formulario, la vista y el PDF muestran ARS/USD.
- **Remitos**: `Remitosalida::create` toma la moneda/cotización de la línea de la NP, guarda el detalle dual, registra la ctacte en la moneda original y actualiza los totales de cabecera. `createManual` también calcula por línea y separa el subledger ARS/USD.
- **Devoluciones**: `Devolucion::create` guarda el detalle dual, acredita la ctacte en la moneda de la línea y guarda los reembolsos con equivalencia ARS/USD. Cabecera con `letra = X`.
- **Cobros**: `Cobro::registrar` acepta `moneda_codigo`/`cotizacion`, valida contra el saldo de esa moneda, guarda `pagos` dual y acredita el subledger correspondiente. El formulario de cobro tiene selector de moneda y cotización.
- **Ctacte clientes**: `CuentaCorrienteCliente::registrarDebito/registrarCredito` mantienen `monto`/`saldo` legacy en ARS y `monto_usd`/`saldo_usd` para el subledger USD. `saldoClienteUsd()` calcula solo movimientos en USD.

### 17.2 Compras

- **Órdenes de compra**: `OrdenCompra::addDetalle` normaliza la moneda legacy (`moneda` int) a `moneda_codigo`, calcula `precio_unitario_ars/usd` e `importe_ars/usd`, y recalcula `total_ars/usd` de la cabecera. El formulario ya no usa el ID 3 inexistente para el euro.
- **Facturas de compra**: `FacturaCompra::registrar` guarda `moneda_codigo`, `cotizacion`, montos base/IVA/total en ARS y USD, letra/código AFIP y relación con OCs con importes duales. El asiento usa los importes ARS.
- **Gastos**: `Gasto::create/update` guardan moneda, cotización, montos duales, letra/código AFIP y estado fiscal.
- **Órdenes de pago**: heredan la moneda/cotización de la factura y guardan `monto_ars/usd` y `neto_pagado_ars/usd`.

### 17.3 Finanzas y contabilidad

- **Cajas/bancos**: `CajaBanco::create` y `registrarMovimiento` guardan moneda nativa, cotización, importes y saldos duales; actualizan `saldo_actual_ars/usd`.
- **Asientos**: `AsientoContable::create` guarda `moneda_codigo`, `cotizacion`, `debe_usd`/`haber_usd` por línea y totales duales en la cabecera. `AsientoAutomatico` usa `monto_*_ars` cuando existe y las cuentas nuevas `1250` (IVA crédito) y `2450` (IVA débito).
- **Cta. cte. empresa**: `CuentaCorrienteEmpresa` guarda moneda/cotización y montos duales.

### 17.4 Fiscal

- `FiscalService` determina letra/código de factura/NC/ND según emisor y receptor, resuelve catálogos y marca documentos internos (`P`, `N`, `R`, `X`).
- `EmpresaController` y `views/empresa/edit.php` permiten cargar condición IVA, IIBB, inicio de actividades, provincia, domicilio fiscal, CP y ambiente ARCA.
- `arca_credenciales`, `puntos_venta`, `comprobantes_fiscales`, `comprobante_tributos` y `retenciones` quedan creados.
- `ArcaService` es un scaffold de WSAA/WSFEv1: no emite nada todavía, pero deja la interfaz y la validación de credenciales listas para la Fase G.

### 17.5 Pruebas funcionales ejecutadas

Sobre bases creadas desde `tenant_schema.sql` (96 tablas, 2 vistas, 1 trigger):

- Presupuesto mixto (ARS + USD) → totales ARS/USD e IVA correctos.
- NP mixta → ítems y totales duales.
- Remito desde NP mixta → detalle dual, cabecera dual y ctacte ARS/USD.
- Cobro en USD → descuenta el saldo USD y deja el ARS legacy consistente.
- Remito manual mixto → totales duales y subledger separado.
- OC en USD → factura de compra en USD → asiento y montos duales.
- Gasto y movimiento de caja → importes duales y saldos.
- Devolución de remito en USD → detalle, cabecera y crédito en ctacte.

Todas las pruebas pasaron y las bases de prueba se eliminaron al finalizar.

### 17.6 Pendiente para la próxima iteración

- Precio nativo + dual en **Productos**, **Materias Primas**, **Listas de precios** y **costos de recetas** (el schema ya tiene las columnas; falta el ABM y la actualización masiva por cotización).
- **Ingresos de mercadería**: guardar precio unitario dual en el detalle (hoy el ingreso impacta stock sin precio).
- **Cheques**: completar el flujo de estados (`DEPOSITADO`, `COBRADO`, `ENDOSADO`, `RECHAZADO`) usando `monto_ars`/`monto_usd`.
- **Créditos bancarios**, **conciliaciones** y **SDCOMP**: conectar los importes duales en ABM y pagos.
- **PDFs fiscales**: letra/código/CAE, IVA discriminado, percepciones y “IVA Contenido” en facturas B.
- **Libros IVA** y reportes por jurisdicción IIBB.
- **WSAA/WSFEv1** (Fase G) cuando existan certificados y punto de venta.

---

## 18. Módulo de Cobranzas (migración 069)

Se agregó un módulo específico para cobrar **una o varias deudas** con **uno o varios pagos/cheques**:

- `CobranzasController` + vistas `cobranzas/index|create|show`.
- `Cobranza` model:
  - `deudasCliente($clienteId)`: remitos pendientes agrupados por moneda, descontando aplicaciones, devoluciones y pagos legacy.
  - `registrar($data, $deudas, $pagos)`: crea la cabecera, registra cada pago con `Cobro::registrar()` (cheque incluido), aplica a las deudas seleccionadas y registra el excedente como `SALDO_FAVOR`.
  - `anular($id, $usuarioId, $motivo)`: anula cada pago/cheque/asiento y desactiva las aplicaciones.
- Tablas:
  - `cobranzas` (cabecera, totales ARS/USD, aplicado, saldo a favor, estado).
  - `cobranza_aplicaciones` (`REMITO` o `SALDO_FAVOR`, moneda, cotización, importes duales).
  - `pagos.cobranza_id`.
  - Numerador `COBRANZA`.
- UI:
  - Selección de cliente y carga AJAX de deudas.
  - Checkbox + monto a aplicar por remito/moneda (parcial o total).
  - Varias filas de pago: efectivo, transferencia o cheque, con moneda, cotización y datos completos del cheque.
  - Totales en vivo: cobrado, aplicado y saldo a favor.
- Comportamiento clave:
  - Se puede pagar **parcial** o **total** cada deuda.
  - Si el pago supera lo aplicado, el excedente queda como **saldo a favor** del cliente (la ctacte queda en negativo).
  - Si se anula la cobranza, se revierten pagos, cheques, caja/banco, asientos y aplicaciones.
- Migración **070**: siembra los numeradores base `REMITO` y `PRESUPUESTO` que faltaban en instalaciones nuevas.

### 18.1 Pendiente inmediato después de Cobranzas

- PDF propio de la cobranza (hoy cada pago genera su recibo).
- Aplicación automática del saldo a favor a futuras deudas (hoy queda como crédito en ctacte).
- Cheques: completar la UI de estados `DEPOSITADO/COBRADO/ENDOSADO/RECHAZADO` con importes duales.
- Fiscal: CAE/WSAA/WSFEv1. Los PDFs ya muestran la letra (`P`, `N`, `R`) y el **Libro IVA** básico de ventas/compras ya está disponible en `/contabilidad/libro-iva`.
- Precio dual en ABM de materias primas (el schema y el costo de recetas ya están; falta el campo de precio en el formulario de MP).

---

## 19. Cierre de la iteración (2026-12-09)

### 19.1 Lista de precios de Materias Primas

- Nueva pantalla **ABM → Precios MP** (`/materiasprimas/precios`).
- Lista todas las MP activas con precio nativo, equivalente ARS/USD y moneda.
- Permite editar precio y moneda por fila y aplicar un **ajuste porcentual masivo** al guardar.
- `MateriaPrima::actualizarPrecios()` actualiza `precio_actual`, `moneda_precio_codigo`, `precio_actual_ars/usd`, `cotizacion_actualizacion` y `precio_actualizado_at` sin registrar compras.
- Permiso: `materiasprimas.ver` para listar, `materiasprimas.editar` para guardar.

### 19.2 PDF de Cobranza

- `PdfService::generarCobranzaPdf()` + `views/pdf/cobranza.php`.
- Incluye: empresa, cliente, número/fecha, **pagos y cheques** (banco, número, vencimiento, estado), **aplicación a remitos/saldo a favor**, resumen cobrado/aplicado/saldo a favor y **retenciones/impuestos** informados.
- Botón **PDF** en `/cobranzas/show/{id}`.
- La cobranza permite cargar una retención/impuesto opcional (régimen, base, alícuota, importe, moneda, certificado). Se guarda en `retenciones` ligada al primer pago y se imprime en el PDF.

### 19.3 PDF fiscal preparado para ARCA

- Migración **071**: `comprobantes_fiscales_detalle` + `comprobantes_fiscales.jurisdiccion_id`.
- `ComprobanteFiscal` model + `PdfService::generarComprobanteFiscalPdf()` + `views/pdf/comprobante_fiscal.php`.
- El template imprime: letra, código ARCA, punto de venta/número, fecha, CAE/vencimiento (o “Pendiente”), datos del receptor y condición IVA, detalle con IVA por línea, resumen de IVA por alícuota, percepciones/tributos, total, **IVA Contenido** en facturas B y leyenda de “no discrimina IVA” en C.
- La emisión real de CAE (WSAA/WSFEv1) sigue siendo Fase G; el PDF queda listo para cuando se implemente.

### 19.4 Libro IVA e IIBB

- `/contabilidad/libro-iva`: ventas fiscales emitidas y compras registradas, con neto, IVA, percepciones y totales.
- `/contabilidad/iibb`: ventas y compras agrupadas por jurisdicción (cliente/proveedor), con cantidad y total ARS.
- Ambos usan `contabilidad_impuestos.ver`.

### 19.5 Estado de los puntos pedidos

| Punto | Estado |
|---|---|
| Precio nativo + dual en Productos, MP, Listas y costos de recetas | **OK** (MP ahora tiene listado editable; recetas/procesos guardan costo dual) |
| Ingresos de mercadería con precio unitario dual | **OK** |
| Cheques con estados y montos duales | **OK** (modelo y asientos; los estados existentes usan `monto_ars`) |
| Créditos, conciliaciones y SDCOMP duales | **OK** en datos/ABM; algunos reportes históricos siguen mostrando `$` |
| PDFs fiscales con letra/código/CAE/IVA/percepciones/IVA Contenido | **Preparado** (template y datos); CAE real es Fase G |
| Libros IVA y IIBB por jurisdicción | **OK** (versión básica) |
| Lista de precios de MP sin compras | **OK** |
| PDF de cobranza con cheques/impuestos/retenciones | **OK** |

### 19.6 Sobre el saldo a favor

El saldo a favor **hoy queda correctamente como crédito en la ctacte** (saldo negativo) y se registra en `cobranza_aplicaciones` como `SALDO_FAVOR`. Lo que **no** hace todavía es aplicarse automáticamente a un remito nuevo: el remito nuevo aparece como deuda y el crédito sigue disponible en la ctacte. Si querés, el próximo paso es agregar una regla de **aplicación automática del saldo a favor a la deuda más antigua** al crear un remito o al abrir una nueva cobranza. Es una mejora, no un error de cálculo.

---

## 20. IVA por producto/MP, moneda del precio y numeracion formateada (migracion 072)

### 20.1 Precio nativo, moneda e IVA

- `productos.alicuota_iva` y `materias_primas.alicuota_iva` (DECIMAL 5,2, default 21).
- El ABM de producto permite elegir **moneda del precio** (ARS/USD), precio e IVA. El formulario muestra el equivalente ARS/USD guardado.
- La lista **ABM -> Precios MP** (`/materiasprimas/precios`) permite editar precio, moneda e IVA de cada MP sin registrar una compra.
- Al agregar una linea a presupuesto, NP o remito, el sistema toma la moneda y el IVA del producto/MP. Si el POST no los trae, el backend los busca en `productos`/`materias_primas` antes de calcular.
- Si el usuario cambia la moneda de una linea, el formulario convierte el precio unitario con la cotizacion del documento (ARS->USD divide, USD->ARS multiplica).

### 20.2 Totales por moneda en el comprobante

- `Totalizador::resumenPorMoneda()` suma **subtotal, IVA y total nativos**: las lineas ARS solo alimentan ARS y las USD solo alimentan USD.
- El pie de presupuesto, NP, remito y sus PDF muestra solo las monedas presentes. Si hay lineas mixtas, aparecen dos bloques separados (ARS y USD) con subtotal, IVA y total cada uno.
- Los totales de cabecera (`total_ars`, `total_usd`, `total_neto_*`, `total_iva_*`) siguen guardando el equivalente dual para contabilidad y ctacte. La visualizacion del comprobante usa la suma nativa.

### 20.3 Numeradores con punto de venta

- `numeradores.punto_venta` (0..99999). El formato unico es `prefijo + PtoVenta(5) + "-" + Numero(8)`, por ejemplo `R-00001-00000023`.
- `Numerador::siguienteConFormato()` devuelve numero, punto de venta, prefijo y formateado en una sola operacion con `FOR UPDATE`. `siguiente()` y `siguienteFormateado()` delegan.
- Presupuesto y NP ahora consumen `PRESUPUESTO` y `NOTA_PEDIDO` y guardan `punto_venta` + `numero_comprobante`.
- Cobranza guarda `punto_venta` + `numero_formateado`; su PDF y sus vistas muestran el numero completo.
- Remito, devolucion, orden de pago y transferencia usan el helper `numero_comprobante()` para mostrar el formato completo en vistas y PDF.
- La semilla base incluye `REMITO`, `PRESUPUESTO`, `NOTA_PEDIDO`, `DEVOLUCION`, `TRANSFERENCIA`, `ORDEN_PAGO` y `COBRANZA`.

### 20.4 Ventas no cobradas -> Cobranza

- El boton **Cobrar** de `/cobros/ventas-no-cobradas` ya no abre el modal viejo: navega a `/cobranzas/create?cliente_id=...&remito_id=...` con el cliente preseleccionado y la deuda de ese remito marcada.
- La columna **Cobrado** suma `pagos` directos + `cobranza_aplicaciones` (`tipo = REMITO`). Antes solo miraba `pagos.remito_id`, por eso una cobranza aplicada mostraba 0.

### 20.5 Prueba formal

`php app/helpers/smoke_test_bimonetario.php` ahora valida ademas:

- resumen nativo ARS/USD (subtotal + IVA por separado),
- NP hereda el IVA del producto,
- remito guarda `alicuota_iva`/`iva_ars` en el detalle,
- cobranza con numero `COB-00000-00000000`,
- ventas no cobradas refleja el importe aplicado desde cobranzas.

Resultado de la ultima corrida: **PASS: 46 / FAIL: 0**. Incluye la generacion de los PDF de presupuesto, NP, remito, devolucion y cobranza, y valida que presupuesto/NP/cobranza usen el formato de numerador `PREFIJO-00000-00000000`.

---

## 21. Precios de compra y OC con IVA/proveedor prioritario (migracion 073)

### 21.1 Nueva pantalla Precios de compra

- Menu **Compras -> Precios de compra** (`/precioscompra`).
- Dos listas separadas:
  - **Productos**: precio de compra, moneda, IVA y proveedor prioritario opcional. Se guarda en `productos_costos`.
  - **Materias primas**: precio de compra (costo), moneda, IVA y proveedor prioritario opcional. Se guarda en `materias_primas`.
- Cada lista se guarda por separado con POST + CSRF.
- El precio de compra se guarda nativo y se calculan los equivalentes ARS/USD con la cotizacion actual.
- El proveedor prioritario es opcional y queda como camino para futuras compras automaticas.

### 21.2 Orden de compra

- El buscador de items de la OC trae, para productos y MP:
  - `precio_compra`
  - `moneda_compra`
  - `alicuota_iva` / `alicuota_iva_compra`
  - `proveedor_prioritario_id` y nombre
- Ya no usa el precio de venta para productos. Si el item no tiene precio de compra cargado, cae al ultimo precio de compra historico y, por ultimo, a 0.
- La fila de la OC muestra una columna **IVA** con selector (21, 10,5, 27, 5, 2,5, 0).
- Si el item tiene proveedor prioritario y la cabecera todavia no tiene proveedor, se preselecciona.
- `ordenes_compra_detalle` guarda `alicuota_iva`, `iva_ars` e `iva_usd`.
- La cabecera de la OC suma neto + IVA en `total_ars`/`total_usd`, y guarda `total_neto_*` y `total_iva_*`.
- La vista de la OC muestra el IVA por linea y el total con IVA.

### 21.3 Prueba formal

`php app/helpers/smoke_test_bimonetario.php` valida:

- guardado de precio de compra de producto y MP con moneda, IVA y proveedor,
- busquedas de producto/MP devolviendo el precio de compra,
- detalle de OC con IVA y total con IVA.

Resultado: **PASS: 53 / FAIL: 0**.

---

## 22. PDF y envio de Orden de Compra (migracion 074)

### 22.1 Resumen por moneda en la OC

- La vista de la OC muestra, para cada moneda presente en el detalle:
  - Subtotal
  - IVA
  - Total
- Si la OC solo tiene items en ARS, solo muestra ARS. Si solo tiene USD, solo USD. Si esta mezclada, muestra ambos bloques por separado.
- El PDF de la OC usa la misma logica de `Totalizador::resumenPorMoneda()`.

### 22.2 PDF de la Orden de Compra

- `OrdenCompra::generarYGuardarPdf()` renderiza `app/views/pdf/orden_compra.php` y guarda el archivo en `storage/empresa_{tenantId}/ordenes_compra/orden_compra_{id}.pdf`.
- El PDF incluye:
  - Datos de la empresa y del proveedor.
  - Fecha, entrega comprometida, estado y observaciones.
  - Detalle con tipo, item, cantidad, unidad, precio, moneda, IVA, subtotal e IVA.
  - Resumen por moneda: subtotal, IVA y total.
- Boton **Descargar PDF** en `/ordenescompra/show/{id}` y ruta `/ordenescompra/pdf/{id}`.

### 22.3 Envio por mail

- En la vista de la OC hay un formulario para enviar la orden al proveedor.
- El email se precarga con `proveedores.email`.
- `MailService::enviarOrdenCompra()` adjunta el PDF generado y usa el template `views/mails/orden_compra.php` (o el template configurable de tipo `ORDEN_COMPRA` si existe).
- La migracion **074** agrega `ORDEN_COMPRA` al ENUM de `mails_log.tipo` para que el envio quede registrado.

### 22.4 Prueba formal

`php app/helpers/smoke_test_bimonetario.php` valida ademas:

- PDF de Orden de Compra,
- `MailService::enviarOrdenCompra()` disponible y template presente,
- `mails_log` acepta el tipo `ORDEN_COMPRA`.

Resultado: **PASS: 57 / FAIL: 0**.

### 22.5 Cambio de moneda en la linea y regeneracion al editar

- En creacion y edicion de OC, al cambiar la moneda de una linea:
  - ARS -> USD divide el precio unitario por la cotizacion del dolar.
  - USD -> ARS multiplica el precio unitario por la cotizacion del dolar.
- La cotizacion usada es la disponible en el formulario (`DocumentoBimonetario::cotizacion()`); se muestra arriba del detalle.
- En edicion, el selector de moneda toma `moneda_codigo` del detalle (no el simbolo), por lo que los items USD se editan correctamente.
- Al guardar una edicion, `OrdenescompraController::edit()` regenera automaticamente el PDF de la OC. En el alta tambien se genera el PDF inicial.
- `OrdenCompra::update()` reconstruye el detalle con `addDetalle()`, conservando moneda, IVA y calculando los equivalentes con la cotizacion vigente.

---

## 23. Cotizacion por defecto, campo por comprobante y modal de ultimas cotizaciones

### 23.1 Cotizacion por defecto

- `DocumentoBimonetario::cotizacion()` ahora respeta `configuracion_monetaria` (`fuente_interna` y `lado`) configurada en `/cotizaciones`.
- Antes quedaba fijo en BLUE/VENTA por el valor por defecto de la firma; ahora usa la fuente y el lado elegidos.
- La pantalla `/cotizaciones` mantiene el selector de fuente por defecto, lado, refresco y override.

### 23.2 Campo cotizacion en PR, NP, OC y Remito Manual

- Se creo el partial compartido `app/views/cotizaciones/_campo.php`.
- Se usa en:
  - Presupuesto (crear y editar).
  - Nota de Pedido (crear y editar).
  - Orden de Compra (crear y editar).
  - Remito Manual.
- El campo trae la cotizacion por defecto (para edicion, la cotizacion guardada del comprobante) y es editable numericamente en cada comprobante.
- OC ahora toma la cotizacion posteada para `create`, `addDetalle` y `update`; Remito Manual la recibe en `createManual()`.
- El formulario de OC usa el valor del campo (no una constante fija) para convertir precios al cambiar la moneda.

### 23.3 Modal informativo

- La leyenda larga de fuente/origen/fecha se reemplazo por un boton con icono `!`.
- El boton abre `modalCotizacionesRecientes`, que lista las ultimas cotizaciones guardadas:
  - Fecha, hora, fuente, lado, compra, venta, valor usado y origen.
- Los datos se obtienen con `CotizacionService::recientes()`.
- El modal incluye un enlace a `/cotizaciones` para configurar la cotizacion por defecto.

### 23.4 Prueba formal

`php app/helpers/smoke_test_bimonetario.php` valida ademas:

- Que la cotizacion por defecto respete `configuracion_monetaria`.
- Que `CotizacionService::recientes()` devuelva filas para el modal.

Resultado: **PASS: 59 / FAIL: 0**.
