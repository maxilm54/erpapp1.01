# Especificación funcional y técnica: Maestros, circuito fiscal, cuentas corrientes y contabilidad argentina

**Documento para agente de IA de desarrollo / auditoría de ERP**  
**Jurisdicción principal:** República Argentina  
**Organismo fiscal nacional:** ARCA (ex AFIP)  
**Estado:** Especificación de referencia para auditar y completar una implementación existente  
**Fecha de referencia normativa:** 10/12/2026  
**Stack de referencia:** Node.js + PostgreSQL + Docker  
**Arquitectura de referencia:** monolito modular REST, multiempresa, transacciones ACID, integridad referencial, auditoría e idempotencia.

> **Instrucción crítica para el agente:** este documento define objetivos funcionales, conceptos y controles. No presupongas que el código existente está mal ni reemplaces estructuras sin inspeccionarlas. Primero relevá el repositorio, la base de datos, migraciones, endpoints, pantallas, permisos, pruebas y flujos reales. Elaborá un diagnóstico con evidencia antes de proponer o ejecutar cambios.

---

# 0. Modo de trabajo obligatorio del agente

## 0.1. Objetivo de la tarea

Auditar y completar los módulos existentes de:

- Clientes y proveedores.
- Personas y entidades comerciales.
- Condiciones fiscales y registraciones tributarias.
- Comprobantes de compra y venta.
- Facturación electrónica ARCA.
- Notas de crédito y débito.
- Remitos, órdenes y documentos no fiscales.
- Cuentas corrientes de clientes y proveedores.
- Cobranzas, pagos, anticipos e imputaciones.
- Retenciones y percepciones sufridas y practicadas.
- Impuestos nacionales, provinciales y municipales.
- Libro IVA compras y ventas / registración para IVA Simple.
- Liquidaciones y declaraciones impositivas.
- Plan de cuentas, asientos, diario, mayor y balances.
- Auditoría, conciliaciones y trazabilidad.

La implementación debe ser apta para empresas argentinas y permitir parametrización por empresa, actividad, jurisdicción, condición fiscal y vigencia normativa.

## 0.2. Primera etapa: inspección sin modificar

Antes de programar:

1. Identificar estructura del repositorio y convenciones del proyecto.
2. Identificar versión de Node.js, framework, ORM/query builder, librerías, autenticación y autorización.
3. Inspeccionar `package.json`, variables de entorno de ejemplo, Docker y configuración.
4. Inspeccionar todas las migraciones y el esquema real PostgreSQL.
5. Relevar tablas, columnas, claves, índices, constraints, triggers, vistas y funciones.
6. Relevar módulos, rutas, controladores, servicios, repositorios, jobs y endpoints.
7. Relevar pantallas ABM y formularios existentes.
8. Relevar relaciones actuales entre clientes, proveedores, comprobantes, pagos, stock y contabilidad.
9. Buscar cálculos de saldos realizados en frontend o duplicados en distintos servicios.
10. Identificar datos fiscales guardados como texto libre o códigos hardcodeados.
11. Identificar estados que se pisan o se modifican sin historial.
12. Revisar pruebas automatizadas, logs y mecanismos de auditoría.

**No ejecutar migraciones destructivas ni eliminar/recrear tablas durante el diagnóstico.** No renombrar campos ni modificar APIs públicas sin identificar dependencias y preparar compatibilidad/migración.

## 0.3. Entregable inicial obligatorio: informe de auditoría

Crear un informe con:

| Área | Qué existe | Evidencia (archivo/tabla/endpoint) | Qué falta | Riesgo | Propuesta |
|---|---|---|---|---|---|
| Clientes | | | | | |
| Proveedores | | | | | |
| Condición fiscal | | | | | |
| Comprobantes | | | | | |
| Cuenta corriente clientes | | | | | |
| Cuenta corriente proveedores | | | | | |
| Cobranzas | | | | | |
| Pagos | | | | | |
| Retenciones/percepciones | | | | | |
| IVA compras | | | | | |
| IVA ventas | | | | | |
| Contabilidad | | | | | |
| ARCA | | | | | |
| Auditoría | | | | | |

Clasificar cada punto como:

- `IMPLEMENTADO_CORRECTO`
- `IMPLEMENTADO_INCOMPLETO`
- `IMPLEMENTADO_INCORRECTO`
- `NO_IMPLEMENTADO`
- `REQUIERE_VALIDACION_NORMATIVA`
- `NO_APLICA`

No declarar una función implementada solamente porque existe una tabla o pantalla. Verificar el circuito de punta a punta y la persistencia de datos.

## 0.4. Segunda etapa: propuesta y aprobación

Después de auditar:

1. Presentar mapa del flujo actual y mapa objetivo.
2. Presentar diferencias y riesgos.
3. Proponer cambios de modelo de datos.
4. Proponer migraciones incrementales.
5. Proponer APIs y contratos.
6. Proponer pruebas.
7. Separar correcciones urgentes de mejoras futuras.

No cambiar reglas contables/fiscales sin documentar el fundamento y el impacto histórico.

---

# 1. Principios de dominio y arquitectura

## 1.1. Separación de conceptos

No confundir:

- **Tercero:** persona humana o jurídica.
- **Cliente:** tercero al que se le venden bienes/servicios o que mantiene una relación comercial deudora.
- **Proveedor:** tercero al que se compran bienes/servicios o que mantiene una relación acreedora.
- **Comprobante fiscal:** documento que respalda una operación conforme a normativa fiscal.
- **Documento comercial:** presupuesto, pedido, orden de compra, contrato, remito, recepción, etc.
- **Movimiento financiero:** cobro, pago, transferencia, depósito, cheque, tarjeta, etc.
- **Movimiento de cuenta corriente:** débito/crédito que modifica el saldo exigible de un cliente/proveedor.
- **Movimiento de tesorería:** entrada/salida/transferencia de fondos.
- **Asiento contable:** registración de doble partida en el libro diario.
- **Movimiento de stock:** movimiento físico/valorizado de inventario.
- **Impuesto:** obligación o componente tributario con reglas propias.
- **Retención/percepción:** pago a cuenta o recaudación anticipada; no es descuento comercial.

Un documento puede originar uno o varios efectos, pero cada efecto debe ser trazable y no duplicarse.

## 1.2. Multiempresa y separación de operaciones

Todas las entidades operativas deben tener alcance de empresa (`company_id`) cuando corresponda.

Considerar también:

- Sucursales y establecimientos.
- Depósitos.
- Puntos de venta fiscales.
- Centros de costo.
- Actividades económicas.
- Jurisdicciones.
- Monedas.
- Ejercicios y períodos fiscales.
- Usuarios y permisos por empresa/sucursal.

No asumir que un tercero pertenece exclusivamente a una empresa. Un mismo CUIT puede ser cliente de una sociedad y proveedor de otra. Definir claramente si el maestro de terceros es global y las relaciones comerciales son por empresa.

## 1.3. Fuente de verdad

- Los documentos confirmados y sus aplicaciones son fuente de verdad de las cuentas corrientes.
- Los cobros y pagos confirmados son fuente de verdad de tesorería.
- Los movimientos son fuente de verdad del stock.
- Los asientos confirmados son fuente de verdad de contabilidad.
- Los saldos visibles son derivados/materializados y deben poder reconstruirse desde movimientos.
- No guardar un saldo editable como única fuente de verdad.
- No permitir que una factura impacte dos veces en cuenta corriente o contabilidad.
- No modificar operaciones contabilizadas: corregir mediante reversa, nota de crédito/débito o asiento de ajuste autorizado.

## 1.4. Estados independientes

No utilizar un único estado genérico para todo. Separar:

- Estado comercial.
- Estado logístico.
- Estado fiscal/ARCA.
- Estado de cuenta corriente.
- Estado financiero.
- Estado contable.
- Estado de conciliación.
- Estado de autorización.

Ejemplo: una factura puede estar autorizada por ARCA, pendiente de entrega, parcialmente cobrada y todavía no contabilizada si la política contable permite contabilización por lote. Cada dimensión tiene su propio estado.

## 1.5. Auditoría e inmutabilidad

Registrar como mínimo:

- Usuario/actor.
- Empresa.
- Fecha y hora.
- Acción.
- Entidad y clave primaria.
- Valores anteriores y nuevos, o diff estructurado.
- Origen (UI, API, integración, proceso automático).
- Motivo obligatorio para operaciones sensibles.
- Correlation ID / request ID.
- IP o metadatos técnicos cuando la política de privacidad lo permita.

No guardar contraseñas, tokens, claves privadas ni secretos en logs.

---

# 2. Maestro de terceros: clientes y proveedores

## 2.1. Modelo recomendado

Separar el registro de identidad de las funciones comerciales.

Entidades sugeridas (adaptar a convenciones existentes):

- `parties`: identidad general de persona/organización.
- `party_identifications`: CUIT, CUIL, CDI, DNI, pasaporte u otros identificadores.
- `party_addresses`: domicilios múltiples y tipificados.
- `party_contacts`: personas de contacto, teléfonos y correos.
- `party_tax_profiles`: perfil tributario por jurisdicción y vigencia.
- `party_tax_registrations`: altas de impuestos/regímenes.
- `party_activities`: actividades económicas.
- `party_bank_accounts`: cuentas bancarias.
- `customers`: extensión comercial cliente.
- `suppliers`: extensión comercial proveedor.
- `party_relationships`: relaciones entre entidades (representante, grupo económico, casa matriz/sucursal, etc.).
- `party_documents`: constancias y documentación respaldatoria.
- `party_status_history`: historial de cambios y validaciones.

Si el proyecto actual tiene tablas `clients`, `customers`, `providers` o `suppliers`, no duplicar maestros sin justificarlo. Evaluar una entidad común `party` y extensiones por rol.

## 2.2. Identificación de persona

Campos comunes:

| Campo | Tipo conceptual | Reglas |
|---|---|---|
| `party_type` | enum | `INDIVIDUAL`, `LEGAL_ENTITY`, `FOREIGN_ENTITY`, `OTHER` |
| `legal_name` | texto | Denominación legal |
| `first_name` | texto | Persona humana |
| `last_name` | texto | Persona humana |
| `trade_name` | texto | Nombre de fantasía |
| `tax_id_type` | catálogo | CUIT/CUIL/CDI/DNI/PASAPORTE/OTRO |
| `tax_id_number` | texto | Conservar ceros/formatos; normalizar para búsqueda |
| `country_code` | ISO | País |
| `nationality` | catálogo/texto | Cuando aplique |
| `birth_or_constitution_date` | fecha | Según tipo |
| `company_registration_data` | JSON/relación | Registro, matrícula, tomo, folio, etc. |
| `legal_form` | catálogo | SA, SAS, SRL, asociación, cooperativa, persona humana, etc. |
| `status` | enum | Activo, inactivo, bloqueado, pendiente revisión |
| `notes` | texto | Notas internas no fiscales |

No exigir DNI para una persona jurídica. No exigir CUIT a consumidor final cuando el régimen permita identificación alternativa. No usar el nombre como clave única.

### CUIT

- Almacenar como cadena de 11 dígitos.
- Validar formato y dígito verificador.
- No confundir validación matemática con constancia de inscripción vigente.
- Permitir identificación extranjera y sujetos sin CUIT según el tipo de operación y reglas vigentes.
- No modificar un CUIT histórico en comprobantes emitidos.

## 2.3. Domicilios

Permitir varios domicilios por tercero, con:

- Tipo: fiscal nacional, fiscal provincial, legal, real, comercial, entrega, cobranza, sucursal, establecimiento, postal, exterior, otro.
- Calle, número, piso, departamento, localidad, municipio, provincia, código postal, país.
- Código de provincia ARCA cuando corresponda.
- Jurisdicción tributaria.
- Desde/hasta.
- Principal (por tipo, no global).
- Estado de validación.
- Fuente de información.
- Observaciones.

El domicilio fiscal nacional puede diferir del domicilio fiscal provincial. Convenio Multilateral puede requerir domicilios y caracterizaciones específicas (sede, principal de actividades, fiscal jurisdiccional, otros domicilios).

## 2.4. Contactos

Permitir contactos múltiples, no solo un email/teléfono en la ficha:

- Nombre y apellido.
- Cargo/área.
- Email.
- Teléfono fijo.
- Celular.
- WhatsApp.
- Preferencia de contacto.
- Contacto de administración/cuentas a pagar/cuentas a cobrar/compras/ventas.
- Permisos para recibir facturas, estados de cuenta y avisos.
- Vigencia y estado.

No usar datos de contacto como identificadores fiscales.

## 2.5. Datos fiscales completos

El perfil tributario debe ser temporal y jurisdiccional. No guardar una única `tax_condition` permanente en el tercero.

Campos/relaciones:

- Condición frente al IVA:
  - Responsable inscripto.
  - Monotributista.
  - Exento.
  - No alcanzado.
  - Consumidor final.
  - Sujeto no categorizado (cuando corresponda a normativa).
  - Sujeto del exterior.
  - Otra condición parametrizada.
- Impuesto a las Ganancias: inscripto, exento, no inscripto/no corresponde, según padrón y situación.
- Monotributo:
  - Categoría vigente.
  - Actividad (venta de cosas muebles / servicios u otra categoría oficial aplicable).
  - Fecha de alta.
  - Fecha de baja/renuncia/exclusión.
  - Condición previsional cuando sea necesaria.
- Empleador: sí/no y vigencia.
- Autónomos: condición cuando corresponda.
- Ingresos Brutos:
  - Local o Convenio Multilateral.
  - Número de inscripción.
  - Jurisdicciones activas.
  - Actividades por jurisdicción.
  - Coeficientes cuando correspondan.
  - Exenciones y certificados.
- Regímenes de retención/percepción:
  - Sujeto pasible o agente.
  - Impuesto y régimen.
  - Alícuota aplicable.
  - Mínimos.
  - Certificados de exclusión/no retención/no percepción.
  - Vigencia.
- Registros especiales: aduanero, sectorial, agropecuario u otros si aplican.
- Actividades económicas:
  - Código ARCA/CLAE/NAES u otro nomenclador aplicable.
  - Descripción.
  - Actividad principal/secundaria.
  - Fecha desde/hasta.
  - Jurisdicción.

**Importante:** los estados fiscales cambian. Guardar historia de cada condición, inscripción, alícuota y certificado con `valid_from` / `valid_to`, fecha de consulta y fuente.

## 2.6. Datos comerciales de cliente

- Código interno único por empresa.
- Vendedor/responsable comercial.
- Lista de precios.
- Moneda habitual.
- Condición de venta.
- Plazo de pago.
- Límite de crédito.
- Saldo máximo vencido permitido.
- Días de tolerancia.
- Descuento general y por producto/categoría.
- Recargo financiero autorizado.
- Transporte habitual.
- Dirección de entrega por defecto.
- Zona/ruta.
- Sucursal.
- Centro de costo/proyecto/establecimiento.
- Canal de venta.
- Segmento/rubro.
- Estado comercial.
- Bloqueo de ventas y motivo.
- Requiere orden de compra.
- Requiere recepción/conformidad.
- Email de envío de facturas.
- Email de estado de cuenta.
- Observaciones.

## 2.7. Datos comerciales de proveedor

- Código interno por empresa.
- Rubros y categorías de suministro.
- Comprador/responsable interno.
- Condición de compra.
- Plazo y calendario de pago.
- Moneda.
- CBU/alias/cuenta bancaria validada.
- Titular de la cuenta y CUIT titular.
- Condiciones de entrega.
- Transporte y logística.
- Retenciones habituales/configuradas, siempre recalculadas según norma y vigencia.
- Certificados de exclusión.
- Requiere orden de compra.
- Requiere recepción y control de calidad.
- Documentación obligatoria.
- Evaluación de proveedor.
- Estado habilitado/bloqueado y motivo.
- Email de recepción de órdenes y comprobantes.

## 2.8. Bancos y medios de pago

Permitir múltiples cuentas bancarias por tercero:

- CBU (22 dígitos) / CVU cuando corresponda.
- Alias.
- Banco/proveedor de cuenta.
- Tipo de cuenta.
- Moneda.
- Titular.
- CUIT/CUIL del titular.
- Fecha de validación.
- Estado y documentación.
- Cuenta preferida.
- Vigencia.

No permitir pagos automáticos a una cuenta no validada cuando la política de la empresa lo prohíba. No almacenar credenciales bancarias.

## 2.9. Documentación adjunta

- Constancia de inscripción ARCA.
- Constancia de IIBB/Convenio Multilateral.
- Certificados de exclusión.
- Constancia de CBU.
- Estatuto/contrato social.
- Poderes/representaciones.
- Certificados sectoriales.
- Contratos comerciales.
- Otros documentos.

Cada archivo debe guardar tipo, fecha de emisión, fecha de vencimiento, emisor, empresa, estado de validación y hash/checksum. Aplicar controles de acceso y antivirus según infraestructura.

## 2.10. Validación de terceros

El sistema debe distinguir:

1. Validación sintáctica de CUIT.
2. Validación de identidad/datos registrales.
3. Consulta de condición fiscal.
4. Validación de inscripción por impuesto.
5. Validación de jurisdicciones.
6. Validación de certificados y exclusiones.
7. Validación comercial interna.

No inventar una API pública de ARCA para consultar todo el padrón. Si no existe un servicio oficial habilitado para la consulta requerida, permitir carga de constancia, importación autorizada o validación manual documentada. Registrar fecha y fuente de cada verificación.

---

# 3. Catálogos fiscales y normativa

## 3.1. Catálogos parametrizables

Crear catálogos independientes, versionados y con vigencia:

- Tipos de comprobantes ARCA.
- Clases/letras y variantes.
- Tipos de documento del receptor.
- Condiciones frente al IVA / tipos de responsable.
- Conceptos incluidos (productos, servicios, ambos).
- Tipos de IVA/alícuotas.
- Tipos de moneda y cotizaciones.
- Países y códigos de país.
- Provincias.
- Unidades de medida.
- Tipos de tributos adicionales.
- Datos opcionales.
- Incoterms.
- Actividades económicas.
- Impuestos.
- Regímenes de retención/percepción.
- Jurisdicciones.
- Motivos de notas de crédito/débito y anulaciones.
- Tipos de autorización y puntos de venta.

No cargar catálogos a mano a partir de listas copiadas en documentación anterior. Descargar/consultar las tablas oficiales y registrar fecha, versión, origen y hash.

## 3.2. IVA: tratamientos que no deben confundirse

Como mínimo diferenciar:

- Gravado.
- No gravado.
- Exento.
- Alícuota cero, cuando corresponda.
- No computable/no genera crédito fiscal.
- Exportación y tratamientos específicos.
- Importación de bienes.
- Importación de servicios.
- Ajustes al débito fiscal.
- Ajustes al crédito fiscal.

En WSFEv1 los códigos de IVA se consultan mediante `FEParamGetTiposIva`; no fijar el catálogo por intuición. El conjunto de códigos y sus descripciones debe sincronizarse con ARCA.

En documentos de compra, guardar por separado el tratamiento de IVA del proveedor y el tratamiento fiscal del renglón. La condición del proveedor no determina por sí sola el tratamiento de cada producto/operación.

## 3.3. Impuestos

El catálogo debe contemplar, según actividad y alcance del ERP:

### Nacionales
- IVA.
- Ganancias.
- Impuestos internos.
- Impuesto sobre créditos y débitos bancarios.
- Impuestos sobre combustibles y dióxido de carbono.
- Monotributo (componentes según régimen vigente).
- Seguridad Social: aportes y contribuciones.
- Derechos y tributos aduaneros.
- Otros impuestos/regímenes que correspondan.

### Provinciales
- Ingresos Brutos local.
- Convenio Multilateral.
- Sellos.
- Regímenes de recaudación provinciales.
- Otros tributos provinciales.

### Municipales
- Seguridad e higiene / comercio e industria.
- Tasas y contribuciones locales.
- Otros conceptos municipales.

No todos estos conceptos se liquidan en una factura. Distinguir:
- Tributo trasladado en comprobante.
- Impuesto propio determinado por declaración jurada.
- Retención/percepción como pago a cuenta.
- Impuesto no recuperable que integra costo/gasto.
- Retención a depositar por la empresa como agente.

## 3.4. Datos de definición de impuesto

Cada impuesto debe poder tener:

- Código interno.
- Código oficial ARCA/jurisdicción.
- Nombre.
- Nivel: nacional/provincial/municipal/aduanero.
- Jurisdicción.
- Tipo: IVA, impuesto, tasa, contribución, retención, percepción, pago a cuenta.
- Base imponible.
- Método de cálculo.
- Alícuota fija/variable/escala.
- Mínimo no imponible / mínimo de retención.
- Máximo/tope.
- Reducciones/exclusiones.
- Redondeo y precisión.
- Moneda.
- Momento de devengamiento.
- Momento de percepción/retención.
- Cuenta contable asociada por naturaleza.
- Código de régimen.
- Norma legal.
- Fecha de vigencia desde/hasta.
- Estado.
- Fuente y fecha de actualización.

La fórmula fiscal debe ser versionada y explicable. Guardar base, alícuota y resultado realmente aplicados en el documento.

---

# 4. Comprobantes: modelo y datos

## 4.1. Familias documentales

Distinguir, como mínimo:

### Comprobantes de venta/compra
- Facturas A, B, C, E y variantes habilitadas.
- Notas de débito y crédito.
- Recibos fiscales cuando correspondan.
- Comprobantes de exportación.
- Comprobantes de importación y documentación aduanera.
- Facturas de Crédito Electrónicas MiPyMEs.
- Comprobantes T para los supuestos regulados.
- Comprobantes sectoriales.

### Otros documentos
- Remitos.
- Órdenes de compra.
- Pedidos.
- Presupuestos.
- Recibos internos/no fiscales.
- Liquidaciones.
- Certificados.
- Documentos de transporte.
- Documentos de depósito/transferencia de mercadería.

No tratar un remito o recibo de pago como sustituto de factura cuando la normativa exige factura.

## 4.2. Código oficial y vigencia

- El código numérico ARCA debe almacenarse como dato de catálogo, no deducirse del nombre.
- La letra visible (A/B/C/E/M/T, cuando aplique) no reemplaza el código de tipo de comprobante.
- La clase autorizada depende de condición del emisor, receptor, autorización, punto de venta y régimen.
- Conservar catálogos históricos para interpretar comprobantes antiguos.
- No considerar vigente un tipo solo porque aparece en una tabla histórica.
- No asumir que el código 051 o los códigos M mantienen la misma interpretación histórica después de cambios normativos.
- La RG 5762, vigente desde 01/12/2025, modificó el esquema de autorización de comprobantes A: contempla A, A con leyenda “Pago en CBU informada” y A con leyenda “Operación sujeta a retención”; la antigua clase M de RG 1575 fue reemplazada en el esquema indicado por A sujeta a retención. Verificar norma y tabla actual antes de implementar.

## 4.3. Encabezado de documento

Campos recomendados:

- `company_id`
- `branch_id`
- `document_type_id`
- `document_number` (número interno)
- `fiscal_document_code`
- `letter`
- `point_of_sale`
- `fiscal_number`
- `issue_date`
- `service_from_date`
- `service_to_date`
- `due_date`
- `concept_code` (productos/servicios/ambos según catálogo)
- `issuer_party_id`
- `receiver_party_id`
- Snapshot fiscal del emisor y receptor al momento de emisión:
  - CUIT/tipo documento.
  - Razón social.
  - Domicilio.
  - Condición IVA.
  - País/provincia.
- `currency_code`
- `exchange_rate`
- `exchange_rate_date`
- `net_taxed_amount`
- `net_untaxed_amount`
- `exempt_amount`
- `vat_amount`
- `other_taxes_amount`
- `discount_amount`
- `surcharge_amount`
- `total_amount`
- `observations`
- `external_reference`
- `related_document_id` o relación N:N
- `authorization_type` (CAE/CAEA/COE/otro)
- `authorization_code`
- `authorization_expiry`
- `fiscal_status`
- `accounting_status`
- `current_account_status`
- `created_by`, `created_at`, `updated_by`, `updated_at`

Los snapshots son esenciales: la condición fiscal actual del tercero no debe reescribir la información de facturas históricas.

## 4.4. Renglones del documento

Cada ítem debe contemplar:

- Producto/servicio.
- SKU/código interno.
- Descripción impresa.
- Cantidad.
- Unidad de medida.
- Precio unitario.
- Moneda.
- Descuento por línea.
- Recargo por línea.
- Neto de línea.
- Código de tratamiento IVA.
- Alícuota.
- Base imponible.
- IVA.
- Otros tributos.
- Total de línea.
- Depósito/centro de costo/proyecto cuando corresponda.
- Cuenta de ingreso/compra/costo.
- Actividad económica cuando aplique.

La descripción fiscal debe conservarse como snapshot; no cambiar facturas antiguas al editar la descripción del producto.

## 4.5. Desglose de impuestos

Una factura puede tener varias alícuotas y tributos. No guardar un único `iva_rate` en el encabezado.

Por cada impuesto:

- Tipo de impuesto.
- Código oficial.
- Régimen.
- Jurisdicción.
- Base imponible.
- Alícuota.
- Importe.
- Moneda.
- Condición recuperable/no recuperable.
- Cuenta contable.
- Vigencia normativa aplicada.
- Referencia al renglón o al documento completo.

Para WSFEv1, los arrays `IVA`, `Tributos`, `CbtesAsoc`, `Opcionales`, `PeriodoAsoc` y `Actividades` tienen estructuras y obligatoriedades propias. Seguir el manual vigente, no inventar campos ni enviar arrays vacíos si no corresponden.

## 4.6. Comprobantes asociados

Notas de crédito/débito deben permitir asociar uno o varios comprobantes cuando la normativa y servicio lo admitan:

- Tipo.
- Punto de venta.
- Número.
- CUIT emisor.
- Fecha.
- Motivo.
- Importe imputado.
- Relación con la operación original.

Validar que una NC no supere el saldo/importe disponible según reglas aplicables, salvo excepciones autorizadas. Evitar duplicar la reversión de IVA, cuenta corriente y stock.

## 4.7. Autorización electrónica

Guardar la solicitud y respuesta completas (con secretos excluidos):

- Ambiente homologación/producción.
- Servicio.
- Método.
- Identificador de operación.
- Request/response sanitizados.
- Resultado.
- CAE/CAEA y vencimiento.
- Errores y observaciones.
- Reintentos.
- Fecha/hora.
- Usuario/proceso.
- Correlation ID.

Estados sugeridos:
`DRAFT`, `PENDING_AUTHORIZATION`, `AUTHORIZED`, `REJECTED`, `OBSERVED`, `CANCELLED` (solo si el servicio/proceso permite ese estado), `REVERSED`.

**Idempotencia:** no repetir una autorización por timeout sin consultar antes el estado/último comprobante autorizado. Usar clave idempotente y control de punto de venta + tipo + número.

---

# 5. Cuentas corrientes de clientes y proveedores

## 5.1. Concepto

La cuenta corriente es el submayor auxiliar por tercero. No es simplemente un campo `balance` dentro de clientes/proveedores.

Debe poder reconstruirse con movimientos y aplicaciones.

Separar:
- Saldo contable.
- Saldo comercial.
- Saldo vencido.
- Saldo no vencido.
- Saldo en disputa.
- Saldo en moneda original.
- Saldo convertido a moneda funcional.
- Saldo por empresa/sucursal.
- Saldo por documento.
- Saldo por vencimiento.

## 5.2. Movimientos de cuenta corriente

Tabla conceptual `current_account_entries`:

- Empresa.
- Tercero.
- Rol: cliente/proveedor.
- Cuenta corriente.
- Documento origen.
- Tipo de movimiento.
- Fecha de emisión.
- Fecha de vencimiento.
- Fecha de imputación.
- Moneda.
- Importe débito.
- Importe crédito.
- Saldo abierto.
- Importe original.
- Importe aplicado.
- Estado.
- Período.
- Centro de costo/proyecto si aplica.
- Usuario/origen.
- Referencia de reversa.

Ejemplos de movimientos:
- Factura de venta: débito a cliente.
- Nota de crédito de venta: crédito a cliente.
- Recibo/cobro: crédito a cliente, sujeto a imputación.
- Factura de compra: crédito a proveedor.
- Nota de crédito de proveedor: débito a proveedor.
- Pago: débito a proveedor.
- Anticipo entregado: crédito/posición a favor del proveedor, separado de factura.
- Anticipo recibido: posición a favor de la empresa, separado de factura.
- Diferencia de cambio: ajuste separado, según política contable.

No registrar dos veces un recibo como movimiento de cuenta corriente y como pago sin una relación de aplicación coherente.

## 5.3. Imputaciones

Tabla conceptual `document_settlements` o `account_allocations`:

- Documento origen (factura/NC/ND/anticipo).
- Movimiento de pago/cobro.
- Importe aplicado.
- Moneda origen y destino.
- Tipo de cambio utilizado.
- Fecha de aplicación.
- Usuario.
- Estado.
- Reversa de aplicación.

Permitir:
- Un pago aplicado a varias facturas.
- Varias cobranzas aplicadas a una factura.
- Pago parcial.
- Cobro parcial.
- Anticipos sin factura.
- Saldos a favor.
- Aplicaciones futuras.
- Reimputación auditada.
- Compensaciones entre documentos cuando sean legal/contractualmente procedentes.

Validar que el total aplicado no exceda el importe disponible, salvo mecanismos expresos de saldo a favor.

## 5.4. Vencimientos y aging

Calcular por documento:
- Fecha de emisión.
- Fecha de vencimiento.
- Días vencidos.
- Saldo pendiente.
- Tramos de antigüedad configurables (ejemplo: no vencido, 1–30, 31–60, 61–90, más de 90).
- Moneda.
- Sucursal.
- Vendedor/comprador.
- Estado de cobranza/pago.

Los tramos deben ser configurables y no fijarse como lógica irreversible.

## 5.5. Cuenta corriente de clientes: funcionalidades

- Estado de cuenta por período.
- Detalle cronológico.
- Facturas abiertas.
- Facturas parcialmente cobradas.
- Facturas vencidas.
- Notas de crédito pendientes de aplicar.
- Anticipos recibidos.
- Recibos.
- Retenciones sufridas.
- Percepciones.
- Diferencias de cambio.
- Saldos a favor.
- Compensaciones.
- Exportación PDF/Excel.
- Envío al cliente.
- Conciliación con cuenta contable de deudores.

## 5.6. Cuenta corriente de proveedores

- Estado de cuenta.
- Facturas pendientes.
- Facturas vencidas.
- Notas de crédito de proveedor.
- Pagos parciales/totales.
- Anticipos entregados.
- Retenciones practicadas.
- Certificados emitidos.
- Percepciones sufridas.
- Diferencias de cambio.
- Vencimientos próximos.
- Propuesta de pagos.
- Conciliación con mayor de proveedores.

## 5.7. Regla de conciliación

La suma de saldos de submayores por tercero debe conciliar con las cuentas de control del mayor contable, considerando partidas en tránsito y diferencias documentadas.

No permitir modificar el saldo de un tercero manualmente. Las correcciones se hacen con:
- Ajuste documentado.
- Nota de crédito/débito.
- Recibo/pago.
- Reversión y nueva imputación.
- Asiento contable auxiliar solo si la política lo permite y queda conciliado.

---

# 6. Cobranzas, pagos y tesorería

## 6.1. Recibo de cobranza

Debe incluir:
- Empresa y sucursal.
- Cliente.
- Fecha.
- Número interno.
- Punto de caja.
- Moneda.
- Importe total.
- Medios de cobro.
- Retenciones/percepciones recibidas.
- Documentos cancelados.
- Anticipos.
- Diferencias de cambio.
- Observaciones.
- Usuario.
- Estado.

Medios:
- Efectivo.
- Transferencia.
- Depósito.
- Cheque propio/tercero.
- Tarjeta.
- Billetera virtual.
- Retención fiscal.
- Compensación.
- Otros configurables.

Un recibo interno no es automáticamente un comprobante fiscal de venta. La factura documenta la operación; el recibo documenta el pago.

## 6.2. Orden de pago

Debe incluir:
- Proveedor.
- Fecha.
- Importe.
- Medio de pago.
- Cuenta bancaria/caja origen.
- Facturas y documentos imputados.
- Retenciones practicadas.
- Certificados emitidos.
- Anticipos.
- Diferencias de cambio.
- Usuario aprobador.
- Estado de autorización y ejecución.

## 6.3. Tesorería

Entidades sugeridas:
- `cash_accounts`
- `bank_accounts`
- `cash_movements`
- `bank_movements`
- `payment_methods`
- `collections`
- `payments`
- `payment_allocations`
- `bank_reconciliations`
- `checks`
- `cash_closings`

Una transferencia entre cuentas propias genera salida y entrada vinculadas, no ingreso/egreso operativo.

## 6.4. Retenciones en pagos

Calcular retenciones según:
- Empresa agente.
- Proveedor/sujeto pasible.
- Impuesto.
- Régimen.
- Jurisdicción.
- Fecha de pago/hecho imponible según régimen.
- Base definida por norma.
- Mínimo.
- Exclusión.
- Certificado vigente.
- Alícuota vigente.

Guardar cálculo reproducible y la norma aplicada. El usuario autorizado debe poder revisar y confirmar la retención antes de ejecutar el pago.

---

# 7. Retenciones y percepciones

## 7.1. Diferenciar roles

La empresa puede actuar como:
- Sujeto pasible: le retienen o perciben impuestos.
- Agente de retención.
- Agente de percepción.
- Sujeto excluido o con tratamiento especial.

El mismo impuesto/régimen debe contemplar ambos sentidos.

## 7.2. Datos de retención/percepción

- Empresa agente.
- Sujeto retenido/percibido.
- Impuesto.
- Código de régimen oficial.
- Jurisdicción.
- Norma legal.
- Comprobante/operación relacionada.
- Fecha de operación.
- Fecha de pago/cobro.
- Fecha de retención/percepción.
- Período fiscal.
- Base imponible.
- Alícuota.
- Mínimo aplicado.
- Importe.
- Moneda.
- Certificado.
- Sistema de origen (SIRE, SICORE, provincia, sistema propio).
- Estado de emisión.
- Estado de presentación.
- Estado de pago/depósito.
- Cuenta contable.
- Reversa/rectificativa.
- Usuario y auditoría.

## 7.3. Tratamiento contable

Retención sufrida:
- Generalmente representa crédito/pago a cuenta tributario, según impuesto y posibilidad de cómputo.
- No debe registrarse automáticamente como gasto.
- Debe conciliar con certificado y declaración.

Retención practicada:
- Genera una obligación a depositar/informar al fisco.
- Reduce el neto pagado al proveedor o cobrado al cliente según operación.
- No es ingreso de la empresa.

Percepción sufrida:
- Normalmente genera pago a cuenta/crédito tributario, según régimen y sujeto.

Percepción practicada:
- Genera importe a ingresar/declarar como agente, según régimen.

No tratar toda percepción como IVA ni toda retención como un porcentaje universal.

## 7.4. SIRE y SICORE

Mantener soporte histórico para ambos sistemas. Según ARCA, SIRE emite certificados:
- F.2003: retención de Ganancias a beneficiarios del exterior.
- F.2004: retención/percepción de Seguridad Social.
- F.2005: retención/percepción de IVA.

**Actualización importante al 10/12/2026:** desde 01/12/2026 ciertos agentes pueden optar por SIRE para todos los regímenes de retención de IVA y percepciones RG 2459, 3873 y 4199; desde 01/04/2027 será obligatorio para los regímenes incluidos en el cronograma oficial. La opción puede implicar obligación integral para esos regímenes y no permite volver a SICORE para ellos. Las presentaciones originales/rectificativas de períodos anteriores siguen el sistema que corresponda al período.

El agente debe verificar vigencia exacta, impuesto y código de régimen en ARCA antes de desarrollar exportaciones/importaciones.

---

# 8. Libro IVA compras y ventas / IVA Simple

## 8.1. Marco vigente

No diseñar el módulo pensando exclusivamente en el antiguo Libro IVA Digital. ARCA implementó **IVA Simple** mediante RG 5705/2025, aplicable a responsables inscriptos desde noviembre de 2025 inclusive, según la información oficial vigente.

La registración es mensual y debe respetar integridad, correlatividad y consecutividad. Debe contemplar operaciones aunque no generen débito/crédito fiscal. La registración confirmada tiene carácter de declaración jurada. Cuando no hay operaciones, puede requerirse informar “SIN MOVIMIENTO”.

El sistema debe conservar la capacidad de generar estructuras históricas del Libro IVA Digital si se necesita consultar/exportar períodos anteriores o migrar información.

## 8.2. Libro/registro de IVA ventas

Registrar cada comprobante emitido:
- Fecha.
- Tipo de comprobante.
- Punto de venta.
- Número desde/hasta.
- Número de CAE/CAEA y vencimiento.
- Tipo y número de documento del receptor.
- CUIT receptor.
- Razón social.
- Condición IVA.
- Moneda y cotización.
- Neto gravado por alícuota.
- Neto no gravado.
- Exento.
- IVA por alícuota.
- Otros tributos.
- Percepciones.
- Total.
- Comprobante asociado.
- Operación de exportación cuando aplique.
- Estado de autorización.
- Estado de registración.
- Ajustes.

Debe incluir notas de crédito y débito, descuentos, bonificaciones, quitas, devoluciones y rescisiones documentadas independientemente.

## 8.3. Libro/registro de IVA compras

Registrar cada comprobante recibido:
- Fecha emisión.
- Fecha recepción/registración.
- Fecha de contabilización.
- Tipo.
- Punto de venta.
- Número.
- CUIT proveedor.
- Razón social.
- Tipo/número documento.
- Condición IVA proveedor.
- Moneda/cotización.
- Neto gravado por alícuota.
- No gravado.
- Exento.
- IVA discriminado por alícuota.
- IVA computable.
- IVA no computable.
- Crédito fiscal sujeto a prorrateo.
- Otros tributos.
- Percepciones de IVA.
- Percepciones de IIBB.
- Retenciones sufridas.
- Total.
- Comprobante asociado.
- Fecha de pago cuando relevante.
- Importación de bienes/servicios.
- Despacho/importación.
- Estado de validación.

No asumir que todo IVA discriminado es computable. El crédito fiscal depende de requisitos legales, afectación a operaciones gravadas, prorrateos, límites y demás condiciones.

## 8.4. Ajustes al débito y crédito fiscal

Soportar:
- Ajustes de débito fiscal.
- Ajustes de crédito fiscal.
- Devoluciones.
- Descuentos/bonificaciones.
- Quitas.
- Rescisiones.
- Prorrateo.
- Reintegros.
- Importaciones.
- Operaciones sin movimiento fiscal pero que deban registrarse.

Cada ajuste debe tener motivo, importe, período, soporte, cuenta contable y vínculo con comprobante original si existe.

## 8.5. IVA Simple: determinación

El sistema debe preparar información para la determinación mensual:
- Débito fiscal por alícuota.
- Crédito fiscal computable por alícuota.
- Ajustes de débito/crédito.
- Retenciones sufridas.
- Percepciones sufridas.
- Pagos a cuenta.
- Saldos a favor técnicos.
- Saldos a favor de libre disponibilidad, según corresponda.
- Saldo a ingresar.
- Arrastre de períodos.
- Rectificativas.
- Perfil fiscal aplicable.

La declaración jurada vigente de IVA Simple es F.2051 según ARCA. No afirmar que el ERP presenta la DDJJ si solo prepara un archivo/reporte.

## 8.6. Controles del libro IVA

- Período mensual cerrado.
- No duplicar comprobantes.
- Validar numeración/punto de venta.
- Diferenciar fecha del comprobante y período de cómputo.
- Comparar totales de comprobantes con desglose impositivo.
- Conciliar libro con cuentas contables de IVA.
- Conciliar retenciones/percepciones con certificados.
- Detectar comprobantes recibidos no registrados.
- Detectar comprobantes emitidos no autorizados.
- Registrar ajustes manuales con auditoría.
- Permitir rectificar sin borrar la versión anterior.
- Guardar versión/cierre del período y usuario que confirmó.

## 8.7. Importaciones

Separar:
- Importación definitiva de bienes.
- Importación de servicios.
- Importación de bienes usados/material reciclable, si aplica.
- Regímenes especiales como TURIVA, cuando corresponda.

La estructura de importación de IVA Simple contempla archivos/categorías específicos. No forzar todos los casos a una factura doméstica estándar.

---

# 9. Contabilidad general y plan de cuentas

## 9.1. Plan de cuentas

Debe ser configurable por empresa y ejercicio. Estructura jerárquica con:
- Código.
- Nombre.
- Nivel.
- Cuenta padre.
- Tipo: activo, pasivo, patrimonio neto, ingreso, costo, gasto, orden.
- Naturaleza de saldo.
- Moneda.
- Requiere tercero.
- Requiere centro de costo.
- Requiere proyecto/establecimiento.
- Requiere comprobante.
- Acepta imputación manual.
- Estado.
- Vigencia.
- Cuenta de control.
- Mapeo fiscal.

Ejemplo orientativo:

**Activo**
- Caja y bancos.
- Créditos por ventas.
- Deudores varios.
- IVA crédito fiscal.
- Retenciones/percepciones sufridas.
- Bienes de cambio.
- Bienes de uso.

**Pasivo**
- Proveedores.
- Documentos a pagar.
- IVA débito fiscal / IVA a pagar.
- Impuestos a pagar.
- Retenciones a depositar.
- Cargas sociales.
- Anticipos de clientes.

**Patrimonio neto**
- Capital.
- Reservas.
- Resultados acumulados.
- Resultado del ejercicio.

**Ingresos**
- Ventas gravadas.
- Ventas exentas/no gravadas.
- Exportaciones.
- Servicios.
- Otros ingresos.

**Costos**
- Costo de mercadería vendida.
- Materias primas.
- Producción.
- Mano de obra directa.
- Costos indirectos.

**Gastos**
- Administración.
- Comercialización.
- Financieros.
- Impuestos no recuperables.
- Personal.
- Logística.

**Cuentas de orden**
- Mercadería de terceros.
- Bienes en consignación.
- Garantías y contingencias.

Este ejemplo no es un plan legal obligatorio ni reemplaza la revisión profesional.

## 9.2. Asientos

Tablas conceptuales:
- `accounting_accounts`
- `accounting_journals`
- `accounting_entries`
- `accounting_entry_lines`
- `accounting_periods`
- `accounting_posting_rules`
- `accounting_cost_centers`
- `accounting_dimensions`
- `accounting_reversals`

Cada asiento:
- Empresa.
- Ejercicio/período.
- Número.
- Fecha contable.
- Fecha documento.
- Origen/módulo.
- Documento origen.
- Concepto.
- Moneda.
- Tipo de cambio.
- Total debe.
- Total haber.
- Estado: borrador, confirmado, revertido.
- Usuario.
- Fecha.
- Asiento reversor/original.

Cada línea:
- Cuenta.
- Debe.
- Haber.
- Moneda.
- Tipo de cambio.
- Tercero.
- Centro de costo.
- Proyecto/establecimiento.
- Documento.
- Impuesto.
- Dimensiones analíticas.

Reglas:
- Debe = Haber por asiento.
- No contabilizar dos veces el mismo evento.
- Período abierto para contabilizar.
- No modificar asiento confirmado.
- Reversa mediante asiento inverso vinculado.
- Mantener vínculo con documento fuente.
- Permitir cierre y reapertura con permisos y auditoría.

## 9.3. Reglas de contabilización

`accounting_posting_rules` debe permitir definir:
- Empresa.
- Tipo de operación.
- Tipo de documento.
- Clase.
- Impuesto.
- Régimen.
- Condición fiscal.
- Cuenta debe/haber.
- Fórmula/base.
- Prioridad.
- Vigencia.
- Centro de costo por defecto.
- Estado.

No codificar la cuenta contable directamente en controladores ni en el frontend.

## 9.4. Ejemplos conceptuales

Factura de venta gravada:
- Debe: Clientes (total).
- Haber: Ventas (neto).
- Haber: IVA débito fiscal.
- Haber: otros tributos trasladados, si corresponde.

Factura de compra:
- Debe: Compras/bienes de cambio/gasto (neto).
- Debe: IVA crédito fiscal computable.
- Debe: impuestos/percepciones recuperables.
- Haber: Proveedores (total).

Cobranza con retención sufrida:
- Debe: Banco/valores por neto recibido.
- Debe: Retenciones sufridas (crédito tributario).
- Haber: Clientes (total cancelado).

Pago a proveedor con retención practicada:
- Debe: Proveedores (total cancelado).
- Haber: Banco (neto pagado).
- Haber: Retenciones a depositar (importe retenido).

Son ejemplos simplificados. La imputación exacta depende del tipo de operación, recuperabilidad del impuesto, jurisdicción y normas vigentes.

---

# 10. Notas de crédito, débito, devoluciones y ajustes

- Una nota de crédito debe reducir el saldo de cliente o proveedor según el rol.
- Una nota de débito debe incrementar el saldo correspondiente.
- Deben ajustar impuestos de acuerdo con la operación original y las normas vigentes.
- Deben poder referenciar comprobantes originales.
- La devolución física de mercadería debe ser un flujo logístico/stock separado del ajuste fiscal.
- Una NC comercial no debe revertir automáticamente el stock si no hay devolución física.
- Una devolución física puede ocurrir antes o después de la NC, pero ambas deben relacionarse.
- Las anulaciones de documentos autorizados deben seguir el mecanismo fiscal permitido; no borrar la fila.
- Guardar motivo, usuario, fecha, autorización y trazabilidad.

---

# 11. Factura de Crédito Electrónica MiPyMEs (FCE)

Si el ERP opera con empresas alcanzadas, considerar módulo específico:

- Tipo de FCE.
- CUIT emisor/receptor.
- Punto de venta/número.
- Fecha de emisión.
- Fecha de vencimiento.
- CBU del emisor.
- Importe.
- Notas de crédito/débito asociadas.
- Fecha de puesta a disposición.
- Aceptación expresa/tácita.
- Rechazo y motivo.
- Cancelación.
- Retenciones/percepciones.
- Cesión/negociación.
- Entidad de depósito/custodia cuando aplique.
- Estado de circulación.
- Saldo negociable.
- Pago parcial/total.
- Historial de eventos.

No tratar FCE como una factura común con solo un campo adicional. Revisar Ley 27.440, RG aplicables y manuales vigentes.

---

# 12. Integración ARCA

## 12.1. Servicios de facturación

Evaluar el servicio según tipo de operación:

- WSFEv1: facturación electrónica general A/B/C/M dentro del alcance del servicio y parámetros vigentes.
- WSMTXCA: comprobantes con detalle de ítems y alcance específico.
- WSFEXv1: exportación.
- WSCT: comprobantes T.
- WSBFEv1: bono fiscal electrónico, si aplica.
- WSSEG: seguros de caución, si aplica.
- Otros servicios específicos publicados por ARCA.

No asumir que un único Web Service cubre todos los comprobantes, industrias y regímenes.

## 12.2. Métodos de consulta de parámetros WSFEv1

Entre otros, revisar:
- `FEParamGetTiposCbte`
- `FEParamGetTiposDoc`
- `FEParamGetTiposIva`
- `FEParamGetTiposMonedas`
- `FEParamGetTiposTributos`
- `FEParamGetTiposOpcional`
- `FEParamGetPtosVenta`
- `FEParamGetCotizacion`

La lista no es exhaustiva. Consultar el manual vigente y el WSDL del servicio.

## 12.3. Ambientes y credenciales

- Homologación/testing y producción separados.
- Certificados por CUIT/representación según procedimiento ARCA.
- WSAA para autenticación cuando corresponda.
- TA con vencimiento; renovar de manera segura.
- Claves privadas fuera del repositorio.
- Secretos mediante variables/secret manager.
- No registrar TA ni private keys.
- Registrar CUIT representado y ambiente.
- Restringir permisos de emisión.

## 12.4. Manejo de errores

Distinguir:
- Error de autenticación.
- Error de autorización.
- Error de formato.
- Error de negocio.
- Comprobante rechazado.
- Servicio no disponible.
- Timeout con resultado desconocido.
- Error recuperable/no recuperable.

No reintentar ciegamente una autorización si el resultado puede haberse generado en ARCA. Consultar el último autorizado o el estado según manual.

---

# 13. Actividad agropecuaria y documentos sectoriales (si el ERP se utiliza en agro)

El ERP puede requerir circuitos sectoriales que no son equivalentes a factura común:

- Carta de Porte Electrónica de granos.
- Liquidación Primaria de Granos (LPG).
- Liquidación Secundaria de Granos (LSG).
- Certificación electrónica primaria de granos.
- Certificado de depósito, retiro o transferencia.
- Contratos de compraventa.
- Registro de contratos.
- Registro de movimientos y existencias.
- Stock propio y de terceros.
- Cartas de porte automotor/ferroviaria.
- Intervinientes y roles de la operación.

Separar:
- Titularidad del grano.
- Tenencia física.
- Ubicación.
- Operador de planta.
- Productor.
- Remitente.
- Destinatario.
- Comprador/vendedor.
- Corredor/acopiador.
- Contrato.
- Liquidación.
- Certificado.
- Carta de porte.
- Viajes y pesadas.

La cosecha se registra por partes y viajes vinculados, evitando duplicación. El stock disminuye al despachar y pasa a mercadería en tránsito; diferencias de recepción quedan pendientes de conciliación/reconciliación autorizada. Mantener titularidad multiempresa y stock de terceros.

Los movimientos físicos, comerciales, contractuales, fiscales y financieros son estados distintos relacionados mediante identificadores y eventos.

---

# 14. Reportes y consultas obligatorias

## 14.1. Clientes

- Saldos por cliente.
- Cuenta corriente detallada.
- Vencidos y por vencer.
- Aging.
- Facturas abiertas/parciales/canceladas.
- Cobranzas por período.
- Retenciones sufridas.
- Percepciones sufridas.
- Saldos a favor.
- Límite de crédito y exposición.
- Conciliación con mayor.

## 14.2. Proveedores

- Saldos por proveedor.
- Cuenta corriente detallada.
- Facturas vencidas/por vencer.
- Proyección de pagos.
- Pagos realizados.
- Anticipos.
- Retenciones practicadas.
- Certificados emitidos.
- Percepciones sufridas.
- Conciliación con mayor.

## 14.3. Fiscal

- IVA compras por período.
- IVA ventas por período.
- Débito fiscal por alícuota.
- Crédito fiscal por alícuota.
- IVA no computable.
- Retenciones y percepciones.
- Otros tributos.
- Comprobantes faltantes.
- Comprobantes duplicados.
- Diferencias entre comprobantes y libros.
- Declaraciones preparadas/presentadas.
- Saldos a favor y arrastres.
- Períodos cerrados/rectificativos.

## 14.4. Contable

- Libro diario.
- Libro mayor.
- Balance de sumas y saldos.
- Balance general.
- Estado de resultados.
- Auxiliares por tercero.
- Conciliación submayor/mayor.
- Asientos pendientes.
- Asientos reversados.
- Períodos abiertos/cerrados.
- Centros de costo.

---

# 15. Reglas de integridad, validaciones y seguridad

## 15.1. Integridad financiera

- Usar `NUMERIC`, no `FLOAT/REAL`, para importes y tasas.
- Definir precisión y escala según moneda y normativa.
- Guardar moneda original y moneda funcional.
- Guardar cotización utilizada.
- Evitar redondeos intermedios innecesarios.
- Definir método de redondeo y aplicarlo consistentemente.
- Validar suma de renglones, impuestos y total.
- Validar debe/haber.
- Usar transacciones de base de datos en operaciones que generan múltiples efectos.

## 15.2. Integridad documental

- Unicidad por empresa + punto de venta + tipo + número cuando corresponda.
- Evitar duplicados por CUIT + tipo + punto de venta + número en compras.
- No borrar documentos fiscales confirmados.
- Mantener originales y rectificativas.
- Mantener asociación entre NC/ND y origen.
- Verificar autorización y vencimiento de CAE/CAEA.
- Separar numeración interna y numeración fiscal.

## 15.3. Permisos

Permisos separados para:
- Alta/modificación de terceros.
- Cambiar condición fiscal.
- Cambiar límite de crédito.
- Autorizar ventas a crédito.
- Emitir factura.
- Anular/revertir.
- Registrar cobranzas/pagos.
- Confirmar retenciones.
- Cerrar libro IVA.
- Contabilizar.
- Reabrir período.
- Modificar reglas contables.
- Administrar certificados y credenciales ARCA.

Aplicar mínimo privilegio y segregación de funciones.

---

# 16. Pruebas de aceptación funcional

El agente debe implementar pruebas unitarias, integración y end-to-end según la arquitectura existente.

## 16.1. Terceros

- Crear persona humana con CUIT válido.
- Crear persona jurídica.
- Rechazar CUIT con dígito verificador inválido.
- Permitir consumidor final con identificación permitida por norma.
- Guardar varias direcciones.
- Guardar diferentes condiciones fiscales históricas.
- Cambiar condición fiscal sin alterar comprobantes históricos.
- Asociar cliente y proveedor al mismo tercero.
- Guardar varias jurisdicciones IIBB.
- Registrar certificado de exclusión con vigencia.

## 16.2. Facturación

- Factura con una alícuota.
- Factura con múltiples alícuotas.
- Factura con exento y gravado.
- Factura con no gravado.
- Nota de crédito asociada.
- Nota de débito asociada.
- Factura en moneda extranjera.
- Factura de servicios con período.
- Rechazo ARCA.
- Timeout de autorización y recuperación idempotente.
- Numeración duplicada.
- Punto de venta no habilitado.
- Comprobante con condición fiscal incompatible.

## 16.3. Cuenta corriente

- Factura genera débito de cliente.
- Factura proveedor genera crédito de proveedor.
- Cobro parcial.
- Pago parcial.
- Un pago cancela varias facturas.
- Varias cobranzas cancelan una factura.
- Anticipo sin factura.
- Aplicar anticipo posteriormente.
- NC reduce saldo.
- Retención sufrida reduce saldo de cliente y genera crédito fiscal.
- Retención practicada reduce pago neto y genera pasivo fiscal.
- Revertir imputación.
- Conciliar saldo auxiliar con mayor.

## 16.4. IVA

- Compra con IVA 21%.
- Compra con IVA 10,5%.
- Compra con IVA no computable.
- Compra exenta.
- Compra no gravada.
- Venta con múltiples alícuotas.
- NC de venta.
- ND de compra.
- Percepción sufrida.
- Retención sufrida.
- Importación de bienes/servicios.
- Ajuste de crédito/débito.
- Mes sin movimiento.
- Cierre y rectificación.
- Comparación libro vs mayor.

## 16.5. Contabilidad

- Asiento balanceado.
- Bloqueo de asiento desbalanceado.
- Bloqueo de contabilización en período cerrado.
- Idempotencia al contabilizar documento.
- Reversa auditada.
- Reconciliación de auxiliares.
- Cálculo de saldo histórico reproducible.

---

# 17. Propuesta de entidades/tablas (orientativa, no mandato de duplicación)

El agente debe mapear primero las tablas actuales y luego proponer equivalencias. Nombres posibles:

## Maestros
- `parties`
- `party_identifications`
- `party_addresses`
- `party_contacts`
- `party_bank_accounts`
- `party_documents`
- `customers`
- `suppliers`
- `party_tax_profiles`
- `party_tax_registrations`
- `party_activities`
- `party_jurisdictions`
- `party_tax_certificates`

## Catálogos fiscales
- `fiscal_document_types`
- `fiscal_document_classes`
- `fiscal_document_statuses`
- `fiscal_tax_types`
- `fiscal_tax_rates`
- `fiscal_tax_jurisdictions`
- `fiscal_regimes`
- `fiscal_regime_rates`
- `fiscal_exemptions`
- `fiscal_currency_types`
- `fiscal_document_concepts`
- `fiscal_document_optional_fields`
- `fiscal_units`
- `fiscal_countries`
- `fiscal_provinces`
- `fiscal_activity_codes`

## Documentos
- `documents`
- `document_items`
- `document_taxes`
- `document_tax_breakdowns`
- `document_associations`
- `document_events`
- `document_authorizations`
- `document_attachments`

## Cuenta corriente
- `current_accounts`
- `current_account_entries`
- `account_allocations`
- `account_due_dates`
- `account_adjustments`

## Tesorería
- `collections`
- `collection_methods`
- `payments`
- `payment_methods`
- `payment_allocations`
- `cash_accounts`
- `bank_accounts`
- `cash_movements`
- `bank_movements`
- `bank_reconciliations`

## Retenciones/percepciones
- `withholdings`
- `perceptions`
- `tax_certificates`
- `tax_agent_registrations`
- `tax_filing_batches`
- `tax_filing_details`

## IVA
- `vat_periods`
- `vat_sales_register`
- `vat_purchases_register`
- `vat_register_adjustments`
- `vat_tax_breakdowns`
- `vat_period_closures`
- `vat_filing_snapshots`

## Contabilidad
- `accounting_accounts`
- `accounting_periods`
- `accounting_journals`
- `accounting_entries`
- `accounting_entry_lines`
- `accounting_posting_rules`
- `accounting_cost_centers`
- `accounting_dimensions`
- `accounting_reversals`

## Infraestructura transversal
- `audit_logs`
- `integration_events`
- `idempotency_keys`
- `catalog_sync_runs`
- `normative_sources`
- `normative_versions`

El modelo definitivo debe evitar duplicar información y respetar normalización, constraints e índices.

---

# 18. Enlaces oficiales y fuentes de consulta

**Prioridad de fuentes:** ARCA, Boletín Oficial, Biblioteca Electrónica ARCA, Comisión Arbitral del Convenio Multilateral y organismos tributarios provinciales/municipales. Usar blogs o foros solo como orientación, nunca como fundamento normativo final.

## 18.1. Facturación electrónica y desarrollo

- [ARCA - Ayuda de factura electrónica / Web Services](https://arca.gob.ar/fe/ayuda/webservice.asp)
- [ARCA - Documentación de Web Services de factura electrónica](https://www.arca.gob.ar/ws/documentacion/ws-factura-electronica.asp)
- [ARCA - Homologación externa y manuales](https://www.arca.gob.ar/ws/documentacion/homologacion-externa.asp)
- [ARCA - Tablas oficiales del sistema](https://www.arca.gob.ar/fe/ayuda/tablas.asp)
- [ARCA - Datos que deben contener los comprobantes](https://www.arca.gob.ar/fe/emision-autorizacion/datos-comprobantes.asp)
- [ARCA - Comprobantes y tipos](https://www.arca.gob.ar/facturacion/comprobantes/tipos.asp)
- [ARCA - Régimen general: comprobantes A/B/C/E y variantes](https://www.arca.gob.ar/facturacion/regimen-general/comprobantes.asp)
- [ARCA - Solicitud de autorización de comprobantes](https://www.arca.gob.ar/fe/emision-autorizacion/)
- [ARCA - Puntos de venta](https://www.arca.gob.ar/fe/emision-autorizacion/puntos-venta.asp)
- [ARCA - Entorno de homologación](https://www.arca.gob.ar/fe/ayuda/homologacion_externa.asp)
- [ARCA - Constatación de comprobantes](https://serviciosweb.afip.gob.ar/genericos/comprobantes/)

## 18.2. Normativa y comprobantes

- [Biblioteca Electrónica ARCA](https://biblioteca.arca.gob.ar/)
- [RG 1415/2003 - Régimen de emisión, registración e información de comprobantes](https://biblioteca.arca.gob.ar/)
- [RG 4290/2018 - Régimen de facturación](https://biblioteca.arca.gob.ar/)
- [RG 5762/2025 - Modificaciones al régimen de comprobantes clase A](https://biblioteca.arca.gob.ar/)
- [Boletín Oficial de la República Argentina](https://www.boletinoficial.gob.ar/)
- [ARCA - Facturación](https://www.arca.gob.ar/facturacion/)

**Instrucción:** las páginas de Biblioteca Electrónica permiten buscar por número/año. Verificar texto actualizado, modificaciones, derogaciones y vigencia antes de aplicar una norma.

## 18.3. IVA Simple y registración

- [ARCA - IVA Simple](https://www.arca.gob.ar/iva/iva-simple/)
- [ARCA - Especificaciones especiales de IVA Simple](https://www.arca.gob.ar/iva/iva-simple/especificaciones-especiales.asp)
- [ARCA - Confección de declaración jurada IVA Simple](https://www.arca.gob.ar/iva/iva-simple/confeccion-declaracion.asp)
- [ARCA - Portal IVA](https://www.arca.gob.ar/iva/)
- [ARCA - Especificaciones históricas Libro IVA Digital (útiles para períodos anteriores y migración)](https://arca.gob.ar/iva/documentos/Libro-IVA-Digital-Especificaciones.pdf)

## 18.4. Retenciones y percepciones

- [ARCA - SIRE](https://www.arca.gob.ar/sire/)
- [ARCA - SIRE: retenciones y percepciones](https://www.arca.gob.ar/sire/percepciones-retenciones/)
- [ARCA - SIRE: vigencia y cronograma](https://www.arca.gob.ar/sire/percepciones-retenciones/vigencia.asp)
- [ARCA - SIRE: certificados](https://www.arca.gob.ar/sire/percepciones-retenciones/certificados.asp)
- [ARCA - SICORE](https://www.arca.gob.ar/aplicativos/oProgramasImpositivos/sistControlRetenciones.asp)
- [Biblioteca Electrónica ARCA - normativa SIRE](https://biblioteca.arca.gob.ar/)

## 18.5. Datos registrales, clientes y proveedores

- [ARCA - Registro Único Tributario](https://www.arca.gob.ar/registro-unico-tributario/)
- [ARCA - Datos del Registro Único Tributario](https://www.arca.gob.ar/registro-unico-tributario/tus-datos/default.asp)
- [ARCA - Funcionalidades del Registro Único Tributario](https://arca.gob.ar/registro-unico-tributario/funcionalidades/funcionalidades.asp)
- [ARCA - Tipos de domicilios y jurisdicciones](https://arca.gob.ar/registro-unico-tributario/funcionalidades/tipos-domicilios.asp)
- [ARCA - Alta, modificación y baja de actividades, impuestos y domicilios](https://www.arca.gob.ar/inscripcion/abm/)
- [ARCA - Nomenclador de actividades](https://www.arca.gob.ar/actividades/)
- [ARCA - Constancia de inscripción](https://www.arca.gob.ar/)

## 18.6. Factura de Crédito Electrónica MiPyMEs

- [ARCA - Factura de Crédito Electrónica](https://www.arca.gob.ar/facturadecreditoelectronica/)
- [Ministerio de Economía - Factura de Crédito Electrónica MiPyMEs](https://www.argentina.gob.ar/produccion/financiamiento/factura-de-credito-electronica)
- [Biblioteca Electrónica ARCA - RG 4367 y normas complementarias](https://biblioteca.arca.gob.ar/)

## 18.7. Agro y granos (si aplica)

- [ARCA - Sector agropecuario](https://www.arca.gob.ar/actividadesAgropecuarias/)
- [ARCA - Operaciones de compraventa de granos](https://www.arca.gob.ar/actividadesAgropecuarias/sector-agro/operaciones-compraventa-granos/)
- [ARCA - Guías para registración de compraventa de granos](https://www.arca.gob.ar/actividadesAgropecuarias/sector-agro/operaciones-compraventa-granos/ayuda/guias.asp)
- [ARCA - Carta de Porte Electrónica de granos](https://www.arca.gob.ar/actividadesAgropecuarias/sector-agro/carta-porte-electronica/)
- [ARCA - Web Service de Liquidación Primaria/Secundaria de Granos (manual)](https://www.arca.gob.ar/ws/WSLiquiGranos/manual_wslpg_1.18.pdf)

## 18.8. Ingresos Brutos y Convenio Multilateral

- [Comisión Arbitral del Convenio Multilateral](https://www.ca.gov.ar/)
- [SIFERE Web](https://www.sifereweb.gov.ar/)
- [Padrón Federal / Registro Único Tributario](https://www.ca.gov.ar/)
- [ARBA - Provincia de Buenos Aires](https://www.arba.gov.ar/)
- [Rentas Córdoba](https://www.rentascordoba.gob.ar/)
- [AGIP - Ciudad Autónoma de Buenos Aires](https://www.agip.gob.ar/)
- [ATM Mendoza](https://www.atm.mendoza.gov.ar/)
- [API Santa Fe](https://www.santafe.gov.ar/api/)
- [DGR Entre Ríos](https://www.ater.gob.ar/)
- [DGR Tucumán](https://www.rentastucuman.gob.ar/)

Para cualquier otra jurisdicción, identificar el organismo oficial correspondiente y consultar sus padrones, regímenes, alícuotas y resoluciones vigentes. No reutilizar una alícuota provincial para otra jurisdicción.

## 18.9. Identificación, sociedades y documentación

- [RENAPER](https://www.argentina.gob.ar/interior/renaper)
- [Inspección General de Justicia](https://www.argentina.gob.ar/justicia/igj)
- [Registro Público / organismos provinciales correspondientes](https://www.argentina.gob.ar/)
- [Boletín Oficial](https://www.boletinoficial.gob.ar/)

---

# 19. Reglas de investigación normativa para el agente

Cada vez que el agente necesite completar un dato fiscal:

1. Buscar primero en la documentación oficial ARCA correspondiente al servicio o régimen.
2. Buscar la resolución general aplicable en Biblioteca Electrónica.
3. Confirmar si está vigente, modificada, complementada o derogada.
4. Revisar fecha de entrada en vigencia y período fiscal de aplicación.
5. Confirmar el código en la tabla oficial/servicio, no en una lista secundaria.
6. Diferenciar norma nacional, provincial y municipal.
7. Registrar URL, nombre de la fuente, fecha de consulta, número de norma y versión.
8. Si hay contradicción, prevalece el texto normativo vigente y la documentación técnica oficial del servicio para el contrato técnico, dejando asentada la discrepancia.
9. Si no puede confirmar el dato, marcar `PENDIENTE_VALIDACION`; no inventarlo.
10. No modificar operaciones históricas al actualizar catálogos.

Crear una tabla `normative_sources` con:
- Organismo.
- Norma/documento.
- Número y año.
- URL.
- Fecha de publicación.
- Fecha de vigencia desde/hasta.
- Fecha de consulta.
- Hash/versión del documento.
- Módulos afectados.
- Observaciones.
- Estado de revisión.

---

# 20. Errores de diseño que deben evitarse

- Una sola tabla de clientes y proveedores con datos duplicados sin modelo de identidad.
- Una única condición fiscal sin vigencia.
- CUIT almacenado como número que pierde ceros/formato.
- Un solo domicilio por tercero.
- Una sola alícuota IVA por factura.
- Guardar solo el total y no el desglose tributario.
- Usar IVA 0%, exento y no gravado como sinónimos.
- Hardcodear códigos ARCA en frontend/controladores.
- Copiar catálogos históricos y asumir que siguen vigentes.
- Confundir recibo con factura.
- Confundir remito con comprobante fiscal de venta.
- Calcular saldo de cuenta corriente desde un campo editable.
- Registrar cobros/pagos sin imputación.
- Mezclar tesorería con cuenta corriente.
- Considerar retenciones como descuentos comerciales o gastos automáticos.
- Considerar todas las percepciones como IVA.
- No guardar certificado y régimen de la retención.
- No guardar la condición fiscal histórica al emitir.
- Permitir borrar comprobantes confirmados.
- Recalcular documentos antiguos con alícuotas nuevas.
- Contabilizar dos veces un documento al reintentar un proceso.
- Permitir asientos descuadrados.
- Cerrar un libro IVA sin conciliación.
- Usar `FLOAT` para importes.
- No registrar auditoría de cambios fiscales.
- Suponer que ARCA cubre tributos provinciales y municipales.
- Implementar la presentación de DDJJ sin verificar el mecanismo oficial habilitado.

---

# 21. Orden de implementación recomendado

La prioridad final debe surgir del diagnóstico del sistema actual. Como orden de referencia:

1. Auditoría del repositorio y modelo actual.
2. Normalización del maestro de terceros y datos fiscales.
3. Catálogos fiscales versionados.
4. Modelo documental único con snapshots fiscales.
5. Compras y ventas con desglose tributario.
6. Cuenta corriente y asignación de pagos/cobros.
7. Tesorería y conciliación.
8. Retenciones/percepciones y certificados.
9. Libros de IVA / registración IVA Simple.
10. Plan de cuentas y reglas de contabilización.
11. Asientos automáticos y conciliación submayor/mayor.
12. Integración ARCA y servicios especiales.
13. Reportes, cierres, rectificativas y auditoría avanzada.
14. Regímenes provinciales/municipales y sectores especiales.

No avanzar a la etapa siguiente si las pruebas de integridad de la anterior fallan.

---

# 22. Instrucción final para el agente de IA

Tu primera respuesta después de leer este documento debe ser un **diagnóstico del ERP existente**, no código.

Entregá:

1. Arquitectura real detectada.
2. Mapa de módulos y flujos.
3. Inventario de tablas y relaciones relevantes.
4. Inventario de endpoints y pantallas.
5. Flujo actual de alta/modificación de clientes y proveedores.
6. Flujo actual de compras y ventas.
7. Flujo actual de cuenta corriente.
8. Flujo actual de cobranzas y pagos.
9. Flujo actual de impuestos y retenciones.
10. Flujo actual de libros IVA.
11. Flujo actual de contabilización.
12. Problemas, duplicaciones, riesgos y datos faltantes.
13. Matriz de cumplimiento respecto de esta especificación.
14. Propuesta de cambios incrementales con archivos/migraciones afectados.
15. Pruebas necesarias para validar cada cambio.

Para cada conclusión técnica, citar archivo, función, endpoint, tabla o migración concreta. No afirmar que algo existe si no se encontró evidencia.

**No reescribir el ERP. No reemplazar módulos completos por preferencia personal. No crear tablas paralelas sin analizar las existentes. No borrar datos. No alterar saldos históricos. No emitir comprobantes reales ni ejecutar operaciones productivas durante la auditoría.**

Después del diagnóstico, esperar aprobación para implementar el plan por etapas.

---

# 23. Nota de alcance y responsabilidad

Este documento es una especificación de ingeniería de software y control interno. No reemplaza el asesoramiento de un contador público ni constituye una certificación de cumplimiento fiscal.

La normativa argentina cambia. La implementación debe validarse con:
- Contador responsable de la empresa.
- Normativa vigente.
- Manual técnico vigente del Web Service.
- Tablas oficiales vigentes.
- Reglas provinciales y municipales aplicables.
- Pruebas de homologación de ARCA.

**Regla final:** ante cualquier duda normativa o código no confirmado, el sistema debe bloquear la automatización riesgosa, conservar el dato de origen y solicitar revisión; nunca inventar un código, alícuota, régimen o asiento.
