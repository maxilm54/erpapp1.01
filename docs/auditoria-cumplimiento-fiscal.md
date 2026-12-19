# Auditoría de cumplimiento fiscal ARCA y plan ejecutado

**Fecha:** 16/12/2026
**Alcance:** ERP PHP 8.2 / MariaDB 10.4 multi-tenant (este repositorio), módulos de clientes, proveedores, empresa, comprobantes, compras, libros IVA e integración ARCA.
**Base normativa consultada:** ARCA (ex AFIP) — Régimen general de comprobantes, Monotributo, manual WSFEv1 RG 4291 v4.8 (01/12/2026), RG 5616/2024, RG 5003/2021 y Ley 27.618, RG 5866/2026, RG 5762/2025.

> Esta auditoría es técnica y no reemplaza la revisión del contador ni la homologación formal de ARCA.

## 1. Diagnóstico inicial (antes de los cambios)

| Área | Estado previo | Evidencia | Riesgo |
|---|---|---|---|
| Datos fiscales de clientes/proveedores | Parcial: columnas creadas en migración 067, pero los ABM/controladores/modelos no las leían ni escribían | `Cliente.php`, `Proveedor.php`, `views/clientes/form.php`, `views/proveedores/form.php` | Facturación con receptor sin condición IVA/documento válido |
| Validación CUIT | No existía | — | Cualquier texto se aceptaba como CUIT |
| Condición de la empresa | Columnas en master (migración 014) y formulario, sin validación de CUIT ni bloqueo para facturar | `EmpresaController.php`, `Tenant.php` | Emisión con datos incompletos |
| Matriz de letras | `FiscalService` existía pero no se usaba en ningún flujo; regla desactualizada (RI a monotributista devolvía B) | `services/FiscalService.php` | Letra incorrecta y rechazo de ARCA |
| Emisión de comprobantes | No había pantalla ni flujo para emitir facturas/NC/ND; existían tablas y PDF | `models/ComprobanteFiscal.php` sin `emitir`; sin controlador | No se podía facturar |
| Compras | `FacturaCompra::registrar` aceptaba letra libre sin validar condición del proveedor/empresa, sin detalle ni desglose por alícuota | `models/Facturacompra.php` | IVA compras sin trazabilidad, comprobantes incompatibles |
| Libro IVA | Consultas básicas sin NC en negativo, sin apertura por alícuota, sin cierre de período ni exportación | `ContabilidadController::libroIva` | Libro no confiable para IVA Simple |
| ARCA / CAE | `ArcaService` era solo placeholder | `services/ArcaService.php` | Imposible obtener CAE |
| Puntos de venta / credenciales | Tablas creadas sin ABM | migración 067 | No se podía configurar numeración fiscal |

## 2. Qué se implementó (migración tenant 075)

Archivo: `app/helpers/migrations/075_fiscal_modulo_completo.sql`
Baseline regenerado: `app/helpers/squemadb/tenant_schema.sql`

### 2.1 Maestros fiscales
- ABM de clientes y proveedores con:
  - Condición frente al IVA (catálogo ARCA 1/4/5/6/7/8/9/10/13/15/16).
  - Tipo de documento ARCA (CUIT/CUIL/CDI/DNI/pasaporte/etc.) y número normalizado.
  - Validación de dígito verificador de CUIT/CUIL.
  - Ingresos Brutos, jurisdicción IIBB, agente de percepción y agente de retención.
- La empresa valida CUIT y condición IVA; el ambiente ARCA sigue en `tenants`.

### 2.2 Reglas fiscales (`app/helpers/Fiscal.php`)
- Normalización y validación de CUIT/CUIL y documentos.
- Matriz oficial emisor/receptor:

| Emisor | Receptor | Comprobante |
|---|---|---|
| Responsable Inscripto | RI o Monotributo (6/13/16) | Factura A |
| Responsable Inscripto | Consumidor Final, Exento, No alcanzado, etc. | Factura B |
| Monotributista o Exento | Cualquier receptor local | Factura C |

- Leyenda obligatoria **Ley 27.618** en Factura A a monotributista.
- “IVA Contenido” en Factura B; Factura C no discrimina IVA.
- Validación de condición del receptor contra la letra (tabla `FEParamGetCondicionIvaReceptor`).
- Validación de identificación del comprador en consumidor final desde $10.000.000 (RG 5866/2026).
- Mapeo de alícuotas a códigos ARCA (0/2,5/5/10,5/21/27).

**Aclaración normativa importante:** desde julio de 2021 (Ley 27.618 / RG 5003/2021), el Responsable Inscripto emite **Factura A** a un monotributista (con leyenda especial), no Factura B. Un monotributista **recibe A** de proveedores RI y **C** de otros monotributistas/exentos. La creencia de “recibe B y C” corresponde a la regla anterior a 2021 y el web service actual rechaza Factura B a receptor monotributo. El sistema implementa la regla vigente.

### 2.3 Emisión de comprobantes (`ComprobanteFiscal`, `FiscalController`)
- Emisión de Factura A/B/C, Nota de Crédito y Nota de Débito.
- Snapshots fiscales de emisor y receptor (CUIT, razón social, domicilio, condición IVA, documento).
- Detalle por línea con tratamiento IVA (`GRAVADO`, `EXENTO`, `NO_GRAVADO`), alícuota, descuento y conversión ARS/USD.
- Desglose de IVA por alícuota, percepciones/tributos y totales duales.
- Numeración correlativa por punto de venta + tipo de comprobante dentro de transacción con bloqueo `FOR UPDATE`.
- Bloqueo de emisión en períodos IVA cerrados.
- NC/ND asociadas a comprobante original, misma letra/cliente y control de saldo no superado.
- Estados: `PENDIENTE` (sin CAE), `EMITIDO` (con CAE), `RECHAZADO`; el Libro IVA solo toma `EMITIDO`.
- PDF fiscal con letra, código ARCA, CAE/vencimiento, IVA discriminado/contenido, leyendas y marca de “no autorizado” si falta CAE.
- Emisión desde Remito de Salida o Nota de Pedido, o carga manual con líneas; botón “Facturar” en el remito.
- Configuración fiscal: puntos de venta y carga de certificado/clave ARCA en `storage/empresa_{id}/arca/`.

### 2.4 Compras (`FacturaCompra`)
- Valida letra recibida contra condición del proveedor y de la empresa:
  - Empresa RI: recibe Factura A de proveedor RI y Factura C de monotributista/exento.
  - Empresa Monotributo/Exento: recibe Factura A de proveedor RI (con leyenda) y Factura C de monotributista/exento.
  - Rechaza Factura B a RI/monotributo, letras incompatibles y Factura C con IVA discriminado.
- Exige punto de venta y número numérico, CUIT de proveedor válido y período IVA abierto.
- Control de duplicados por proveedor y por CUIT emisor + letra + punto de venta + número.
- Detalle por línea (`facturas_compra_detalle`) con base, IVA y tratamiento; percepciones IVA/IIBB en `comprobante_tributos`.
- Guarda condición IVA del emisor/receptor y CAE/vencimiento.
- Asiento contable con IVA crédito (1250), percepciones (1260) y proveedores (2100).
- Bloqueo de anulación en período cerrado.

### 2.5 Libros IVA (`LibroIvaService`, `FiscalController`)
- Libro IVA Ventas y Libro IVA Compras por período mensual, en ARS.
- Notas de crédito restadas y notas de débito sumadas en el libro correspondiente.
- Resumen por alícuota (base y débito/crédito fiscal) y saldo IVA del período.
- Exportación CSV con BOM UTF-8.
- Cierre mensual con snapshot JSON versionado, hash SHA-256 e historial de rectificativas.
- Reapertura con motivo obligatorio y auditoría (`AuditLog`), manteniendo versiones anteriores.
- Bloqueo de emisión/registro/anulación en períodos cerrados.

### 2.6 Integración ARCA (`ArcaService`)
- WSAA: generación de TRA, firma CMS con OpenSSL y cache de token/sign en `arca_credenciales`.
- WSFEv1 vía SOAP 1.1:
  - `FECompUltimoAutorizado`
  - `FECompConsultar` (recuperación idempotente ante timeout)
  - `FECAESolicitar` con `FeCAEReq`, `CondicionIVAReceptorId`, `Iva`, `Tributos`, `CbtesAsoc`.
- Homologación y producción seleccionables por ambiente.
- Si ARCA no está configurado, el comprobante queda `PENDIENTE` y se puede registrar CAE/CAEA manualmente o reintentar.
- Certificados/claves fuera del webroot; no se loguean secretos.

## 3. Matriz de cumplimiento actual

| Requisito | Estado | Nota |
|---|---|---|
| Datos fiscales de clientes/proveedores | `IMPLEMENTADO_CORRECTO` | Condición IVA, documento validado, IIBB, jurisdicción, agentes |
| Configuración fiscal de la empresa | `IMPLEMENTADO_CORRECTO` | CUIT validado, condición IVA, domicilio, ambiente |
| Validación CUIT/dígito verificador | `IMPLEMENTADO_CORRECTO` | `Fiscal::validarCuit` |
| Matriz de letras A/B/C | `IMPLEMENTADO_CORRECTO` | Regla vigente 2026, incluye leyenda Ley 27.618 |
| Emisión Factura A/B/C | `IMPLEMENTADO_CORRECTO` | Multialícuota, exento/no gravado, ARS/USD |
| NC/ND de venta | `IMPLEMENTADO_CORRECTO` | Asociación, saldo, letra heredada, neteo en libro |
| Numeración por punto de venta/tipo | `IMPLEMENTADO_CORRECTO` | Correlativa y bloqueada en transacción |
| CAE/CAEA y homologación | `IMPLEMENTADO_INCOMPLETO` | Implementado WSAA/WSFEv1; requiere probar en homologación con certificados reales |
| Compras: validación de letra y condición | `IMPLEMENTADO_CORRECTO` | Rechaza combinaciones incompatibles |
| Compras: detalle/IVA por alícuota/percepciones | `IMPLEMENTADO_CORRECTO` | `facturas_compra_detalle` + `comprobante_tributos` |
| NC/ND de compra (proveedor) | `IMPLEMENTADO_CORRECTO` | Imputación a factura original, control de saldo, asiento inverso y neteo en libro compras |
| Libro IVA Ventas/Compras | `IMPLEMENTADO_CORRECTO` | Por período, alícuota, NC netas, cierre/reversión, CSV |
| IVA Simple (determinación/DDJJ) | `IMPLEMENTADO_INCOMPLETO` | Genera los 4 CSV de apertura de conceptos para Portal IVA; no presenta la DDJJ F.2051 |
| Retenciones/percepciones practicadas | `IMPLEMENTADO_CORRECTO` | Órdenes de pago, neto pagado, asiento y certificados PDF |
| FCE MiPyME | `NO_IMPLEMENTADO` | Fuera del alcance actual |
| Exportación (Factura E / WSFEX) | `NO_IMPLEMENTADO` | Requiere circuito específico |
| Agro/granos (LPG, carta de porte) | `NO_IMPLEMENTADO` | No aplica al alcance actual |
| Multi-domicilio y cuentas bancarias por tercero | `NO_IMPLEMENTADO` | Hoy un domicilio/dirección por tercero |
| Contabilidad de ventas (asiento factura) | `REQUIERE_VALIDACION_NORMATIVA` | El remito ya genera ctacte/asiento; la factura fiscal no duplica para evitar doble registro |
| Auditoría de eventos fiscales | `IMPLEMENTADO_INCOMPLETO` | Eventos principales en `AuditLog` master; falta historial de cambios de maestros |

## 4. Cómo operar

1. Aplicar migración tenant **075** (`Admin → Migraciones` o `MigrationManager`). El baseline ya está regenerado para tenants nuevos.
2. En **Mi Empresa** completar CUIT, condición IVA, domicilio fiscal, IIBB, inicio de actividades y ambiente ARCA.
3. En **Clientes** y **Proveedores** completar condición IVA y CUIT/CUIL/DNI válido.
4. En **Configuración fiscal** revisar el punto de venta (por defecto se crea el 1; debe coincidir con ARCA) y cargar certificado/clave si se emite por WSFEv1.
5. Emitir desde **Facturación → Emitir comprobante** o desde el botón **Facturar** del remito. Sin CAE queda PENDIENTE (no entra al libro).
6. Consultar **Libro IVA Ventas/Compras**, exportar CSV y cerrar el período al finalizar el mes.

## 5. Pruebas automáticas

- `php app/helpers/smoke_test_fiscal.php`: crea una BD temporal desde el baseline y valida CUIT, matriz de letras, clientes/proveedores, emisión A/B/C, multialícuota, NC, compras A/C, rechazos, libros, cierre y reapertura. Resultado actual: **53/53 OK**.
- `php app/helpers/smoke_test_bimonetario.php`: circuito integral existente. Resultado actual: **60/60 OK**.
- `php app/helpers/test_rbac.php`, `check_escaping.php`, `check_seguridad.php`: OK.

## 6. Próximos pasos recomendados

1. Probar WSAA/WSFEv1 en homologación con un certificado real y un punto de venta de prueba.
2. Definir con el contador la clasificación por actividad/tipo de operación de IVA Simple y validar los CSV en Portal IVA.
3. Completar retenciones/percepciones sufridas (certificados de terceros) para la determinación del F.2051.
4. Evaluar FCE MiPyME, exportación E y multi-domicilio/cuentas bancarias si el negocio lo requiere.

## 7. Ampliación posterior: compras NC/ND, retenciones, IVA Simple e IDFiscal

### 7.1 Notas de crédito/débito de compras
- `facturas_compra.factura_original_id` + `motivo_ajuste` (migración 076).
- La nota debe imputarse a una factura REGISTRADA del mismo proveedor, misma letra y misma moneda.
- Se valida que la NC no supere el crédito disponible de la factura original (total - NC + ND).
- Asiento inverso para NC (DEBE 2100 / HABER 5100 + 1250 + 1260) y asiento normal para ND.
- El saldo de la factura original en compras y órdenes de pago descuenta NC y suma ND.
- Las NC/ND no se pagan con orden de pago: se imputan a la factura original. El Libro IVA Compras ya las netea.

### 7.2 Retenciones/percepciones practicadas y certificados
- Al marcar una orden de pago como PAGADA se pueden cargar retenciones/percepciones por régimen.
- Se calcula base menos mínimo no imponible, alícuota e importe; el usuario puede ajustar el importe.
- Se guardan en `retenciones` con snapshot de régimen, tipo (`RETENCION`/`PERCEPCION`), jurisdicción y certificado.
- Se emite un certificado por cada retención/percepción en `certificados_retencion` con numerador `CERTIFICADO_RETENCION`.
- El neto pagado al proveedor = total de la orden - retenciones/percepciones. Asiento:
  - Debe 2100 Proveedores (total orden)
  - Haber Caja/Banco (neto)
  - Haber 2461 Retenciones a Depositar y/o 2460 Percepciones a Depositar.
- La anulación del pago revierte asiento/caja y marca retenciones/certificados como ANULADOS, sin borrarlos.
- Los certificados se pueden listar en Facturación → Certificados y descargar en PDF.
- Los regímenes (código, nombre, tipo, jurisdicción, alícuota, mínimo, base) se administran desde Configuración fiscal.

### 7.3 IVA Simple / F.2051
- Se generan los **4 CSV de apertura de otros conceptos** definidos por ARCA (RG 5705/2025):
  - Débito Fiscal (ventas)
  - Restitución de Débito Fiscal (NC/ND de venta)
  - Crédito Fiscal (compras)
  - Restitución de Crédito Fiscal (NC/ND de compra)
- Separador `;`, decimal `,`, sin encabezados, importes en ARS; NC/ND van en los archivos de restitución (no negativas).
- Configuración mínima: código de actividad ARCA (6 dígitos), tipo de operación de venta y concepto de compra.
- La pantalla muestra advertencias por comprobantes sin detalle por alícuota, actividad faltante y permite descargar cada archivo.
- **No presenta la DDJJ F.2051**: prepara los archivos de importación y el contador confirma la declaración en Portal IVA.

### 7.4 Consulta de padrón IDFiscal
- Servicio `app/services/IdFiscalService.php` contra `https://idfiscal.com/v1/ar/cuit/{cuit}` usando la clave del `.env` `IDFISCALAPI`.
- Se ejecuta desde el botón **Consultar CUIT (IDFiscal)** en los ABM de clientes y proveedores; autocompleta razón social, condición IVA, tipo y número de documento.
- Validación local del dígito verificador antes de consultar.
- Cache local en `padron_consultas` por 7 días (tabla creada en migración 076); si IDFiscal falla, usa el último dato cacheado y avisa.
- La API key nunca se expone al navegador: la consulta sale del backend.
- Verificado contra la API real con el CUIT de prueba 30500010912 (BANCO DE LA NACION ARGENTINA).

### 7.5 Evaluación de otros circuitos
| Circuito | Estado | Recomendación |
|---|---|---|
| FCE MiPyME | No implementado | Evaluar solo si la empresa es MiPyME y sus clientes exigen FCE; requiere tipos 201/206/211, CBU, aceptación/rechazo y cesión. |
| Factura E / WSFEX | No implementado | Necesario solo para exportación; usar WSFEXv1 y datos de cliente del exterior. |
| Agro / granos (LPG, LSG, carta de porte) | No implementado | Solo si el ERP opera acopio/granos; es un circuito sectorial independiente. |
| Multi-domicilio y cuentas bancarias por tercero | No implementado | Recomendado para empresas con sucursales o pagos por CBU; hoy hay un domicilio y no hay cuentas bancarias por tercero. |
| Retenciones/percepciones sufridas | Parcial | Las practicadas ya están operativas; para F.2051 falta importar certificados de terceros (sufridas) y conciliarlos. |

