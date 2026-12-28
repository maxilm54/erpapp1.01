<?php
/**
 * Catalogo central de permisos del ERP.
 *
 * Un permiso es "modulo.accion" (ej: presupuestos.crear).
 * Este archivo es la fuente de verdad para:
 *   - el menu dinamico (header.php)
 *   - la pantalla Empresa -> Roles (checkboxes)
 *   - el middleware de autorizacion del Router
 *   - los permisos por defecto de los roles de sistema
 *
 * Los modulos marcados con 'solo_admin' => true no se pueden asignar a
 * roles custom ni a USUARIO/GERENTE/VISITOR: solo el rol ADMIN los tiene.
 */

$abm = [
    'ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar', 'eliminar' => 'Dar de baja',
];
$abmImport = $abm + ['importar' => 'Importar', 'exportar' => 'Exportar'];

$modulos = [
    // ---------------------------------------------------------------- ABM
    'clientes' => ['label' => 'Clientes', 'grupo' => 'ABM', 'acciones' => $abm],
    'proveedores' => ['label' => 'Proveedores', 'grupo' => 'ABM', 'acciones' => $abm],
    'productos' => ['label' => 'Productos', 'grupo' => 'ABM', 'acciones' => $abmImport],
    'listasprecios' => ['label' => 'Listas de precios', 'grupo' => 'ABM', 'acciones' => $abmImport],
    'materiasprimas' => ['label' => 'Materias primas', 'grupo' => 'ABM', 'acciones' => $abmImport],
    'unidadmedida' => ['label' => 'Unidades de medida', 'grupo' => 'ABM', 'acciones' => $abm],
    'categoriamaterial' => ['label' => 'Categorias MP', 'grupo' => 'ABM', 'acciones' => $abm],
    'depositos' => ['label' => 'Depositos', 'grupo' => 'ABM', 'acciones' => $abm],
    'lotes' => ['label' => 'Lotes / Vencimientos', 'grupo' => 'ABM', 'acciones' => $abm],

    // ------------------------------------------------------------- Ventas
    'presupuestos' => ['label' => 'Presupuestos', 'grupo' => 'Ventas', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar', 'eliminar' => 'Dar de baja',
        'aprobar' => 'Aprobar', 'anular' => 'Anular', 'exportar' => 'Exportar/PDF',
    ]],
    'notaspedido' => ['label' => 'Notas de pedido', 'grupo' => 'Ventas', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar', 'aprobar' => 'Aprobar',
        'anular' => 'Anular', 'reservar' => 'Reservar stock', 'liberar' => 'Liberar reservas',
        'exportar' => 'Exportar/PDF',
    ]],
    'remitossalida' => ['label' => 'Remitos de salida', 'grupo' => 'Ventas', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear/Remitir', 'editar' => 'Revertir entrega',
        'confirmar' => 'Confirmar entrega', 'exportar' => 'Exportar/PDF',
    ]],
    'devoluciones' => ['label' => 'Devoluciones', 'grupo' => 'Ventas', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'anular' => 'Anular', 'exportar' => 'Exportar/PDF',
    ]],
    'fiscal' => ['label' => 'Facturacion fiscal ARCA', 'grupo' => 'Facturacion', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Emitir', 'editar' => 'Editar / CAE', 'anular' => 'Anular',
        'exportar' => 'Exportar libros', 'cerrar' => 'Cerrar / reabrir periodo IVA',
    ]],
    'ctacte' => ['label' => 'Cta. cte. clientes', 'grupo' => 'Ventas', 'acciones' => [
        'ver' => 'Ver', 'cobrar' => 'Registrar pago',
    ]],
    'cobros' => ['label' => 'Cobros', 'grupo' => 'Ventas', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'anular' => 'Anular', 'exportar' => 'Exportar/PDF',
    ]],
    'cobranzas' => ['label' => 'Cobranzas', 'grupo' => 'Ventas', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'anular' => 'Anular',
    ]],
    'cheques' => ['label' => 'Cheques / Cartera', 'grupo' => 'Ventas', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar',
        'depositar' => 'Depositar', 'cobrar' => 'Cobrar', 'endosar' => 'Endosar',
        'rechazar' => 'Rechazar', 'anular' => 'Anular',
    ]],

    // ------------------------------------------------------------ Compras
    'ordenescompra' => ['label' => 'Ordenes de compra', 'grupo' => 'Compras', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar',
        'aprobar' => 'Aprobar', 'anular' => 'Anular',
    ]],
    'precioscompra' => ['label' => 'Precios de compra', 'grupo' => 'Compras', 'acciones' => [
        'ver' => 'Ver', 'editar' => 'Editar',
    ]],
    'ingresosmercaderia' => ['label' => 'Ingresos de mercaderia', 'grupo' => 'Compras', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'anular' => 'Anular',
    ]],
    'facturascompra' => ['label' => 'Facturas de compra', 'grupo' => 'Compras', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar', 'anular' => 'Anular',
    ]],
    'ordenespago' => ['label' => 'Ordenes de pago', 'grupo' => 'Compras', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'aprobar' => 'Aprobar', 'anular' => 'Anular', 'pagar' => 'Pagar',
    ]],
    'gastos' => ['label' => 'Gastos', 'grupo' => 'Compras', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar',
        'aprobar' => 'Aprobar', 'anular' => 'Anular', 'pagar' => 'Pagar',
    ]],
    'cuentacorrienteempresa' => ['label' => 'Cta. cte. empresa', 'grupo' => 'Compras', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar', 'eliminar' => 'Anular',
    ]],

    // -------------------------------------------------------------- Stock
    'stock' => ['label' => 'Stock', 'grupo' => 'Stock', 'acciones' => ['ver' => 'Ver']],
    'ajustesstock' => ['label' => 'Ajustes de stock', 'grupo' => 'Stock', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Ajustar',
    ]],
    'transferencias' => ['label' => 'Transferencias', 'grupo' => 'Stock', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'recibir' => 'Recibir', 'anular' => 'Anular',
    ]],

    // --------------------------------------------------------- Produccion
    'recetas' => ['label' => 'Recetas', 'grupo' => 'Produccion', 'acciones' => $abm],
    'ordenproduccion' => ['label' => 'Ordenes de produccion', 'grupo' => 'Produccion', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar', 'aprobar' => 'Aprobar',
        'anular' => 'Cancelar', 'iniciar' => 'Iniciar proceso', 'mover' => 'Mover proceso',
        'finalizar' => 'Finalizar',
    ]],

    // --------------------------------------------------------- Contabilidad
    'contabilidad_asientos' => ['label' => 'Libro diario / Asientos', 'grupo' => 'Contabilidad', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'anular' => 'Anular',
    ]],
    'contabilidad_plan_cuentas' => ['label' => 'Plan de cuentas', 'grupo' => 'Contabilidad', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar',
    ]],
    'contabilidad_cajas' => ['label' => 'Cajas y bancos', 'grupo' => 'Contabilidad', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar',
        'mover' => 'Registrar movimiento / transferencia', 'anular' => 'Anular movimiento',
    ]],
    'contabilidad_conciliacion' => ['label' => 'Conciliacion', 'grupo' => 'Contabilidad', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Conciliar',
    ]],
    'contabilidad_reportes' => ['label' => 'Balance / Resultados', 'grupo' => 'Contabilidad', 'acciones' => [
        'ver' => 'Ver',
    ]],
    'contabilidad_impuestos' => ['label' => 'Impuestos', 'grupo' => 'Contabilidad', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar', 'eliminar' => 'Dar de baja',
    ]],
    'creditos' => ['label' => 'Creditos bancarios', 'grupo' => 'Contabilidad', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'anular' => 'Cancelar', 'pagar' => 'Pagar cuota',
    ]],
    'sdcomp' => ['label' => 'Comprobantes SDCOMP', 'grupo' => 'Contabilidad', 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'anular' => 'Anular', 'pagar' => 'Cobrar/Pagar',
    ]],

    // ------------------------------------------------------------- Empresa
    'empresa' => ['label' => 'Mi empresa', 'grupo' => 'Empresa', 'acciones' => [
        'ver' => 'Ver', 'editar' => 'Editar',
    ]],
    'usuarios' => ['label' => 'Usuarios', 'grupo' => 'Empresa', 'solo_admin' => true, 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar', 'eliminar' => 'Inactivar',
    ]],
    'roles' => ['label' => 'Roles y permisos', 'grupo' => 'Empresa', 'solo_admin' => true, 'acciones' => [
        'ver' => 'Ver', 'crear' => 'Crear', 'editar' => 'Editar', 'eliminar' => 'Eliminar',
    ]],
    'numeradores' => ['label' => 'Numeradores', 'grupo' => 'Empresa', 'acciones' => $abm],
    'configuraciones' => ['label' => 'Configuraciones', 'grupo' => 'Empresa', 'acciones' => [
        'ver' => 'Ver', 'editar' => 'Editar',
    ]],
    'cotizaciones' => ['label' => 'Cotizaciones / Dolar', 'grupo' => 'Empresa', 'acciones' => [
        'ver' => 'Ver', 'editar' => 'Configurar',
    ]],
    'email' => ['label' => 'Email / SMTP', 'grupo' => 'Empresa', 'acciones' => [
        'ver' => 'Ver', 'editar' => 'Configurar',
    ]],

    // ------------------------------------------------------------- Sistema
    'adjuntos' => ['label' => 'Adjuntos de documentos', 'grupo' => 'Sistema', 'acciones' => [
        'ver' => 'Descargar', 'crear' => 'Subir', 'eliminar' => 'Eliminar',
    ]],
];

$menu = [
    ['label' => 'ABM', 'items' => [
        ['label' => 'Clientes', 'url' => '/clientes', 'permiso' => 'clientes.ver'],
        ['label' => 'Proveedores', 'url' => '/proveedores', 'permiso' => 'proveedores.ver'],
        ['label' => 'Productos', 'url' => '/productos', 'permiso' => 'productos.ver'],
        ['label' => 'Listas de precios', 'url' => '/listasprecios', 'permiso' => 'listasprecios.ver'],
        ['label' => 'Materias primas', 'url' => '/materiasprimas', 'permiso' => 'materiasprimas.ver'],
        ['label' => 'Precios MP', 'url' => '/materiasprimas/precios', 'permiso' => 'materiasprimas.ver', 'icon' => 'bi bi-tags'],
        ['divider' => true],
        ['label' => 'Unidades de Medida', 'url' => '/unidadmedida', 'permiso' => 'unidadmedida.ver'],
        ['label' => 'Categorias MP', 'url' => '/categoriamaterial', 'permiso' => 'categoriamaterial.ver'],
    ]],
    ['label' => 'Ventas', 'items' => [
        ['label' => 'Nuevo PR', 'url' => '/presupuestos/create', 'permiso' => 'presupuestos.crear'],
        ['label' => 'Presupuestos', 'url' => '/presupuestos', 'permiso' => 'presupuestos.ver'],
        ['label' => 'Nueva NP', 'url' => '/notaspedido/create', 'permiso' => 'notaspedido.crear'],
        ['label' => 'Notas de Pedidos', 'url' => '/notaspedido', 'permiso' => 'notaspedido.ver'],
        ['label' => 'Remitos de Salida', 'url' => '/remitossalida', 'permiso' => 'remitossalida.ver'],
        ['label' => 'Remito Manual', 'url' => '/remitossalida/create-manual', 'permiso' => 'remitossalida.crear', 'icon' => 'bi bi-plus-lg'],
        ['divider' => true],
        ['label' => 'Devoluciones', 'url' => '/devoluciones', 'permiso' => 'devoluciones.ver', 'icon' => 'bi bi-arrow-return-left'],
    ]],
    ['label' => 'Compras', 'items' => [
        ['label' => 'Nueva OC', 'url' => '/ordenescompra/create', 'permiso' => 'ordenescompra.crear'],
        ['label' => 'Ordenes', 'url' => '/ordenescompra', 'permiso' => 'ordenescompra.ver'],
        ['label' => 'Precios de compra', 'url' => '/precioscompra', 'permiso' => 'precioscompra.ver', 'icon' => 'bi bi-cash-stack'],
        ['label' => 'Ingresos', 'url' => '/ingresosmercaderia', 'permiso' => 'ingresosmercaderia.ver'],
        ['label' => 'Historial Ingresos', 'url' => '/ingresosmercaderia/showhist', 'permiso' => 'ingresosmercaderia.ver'],
        ['divider' => true],
        ['label' => 'Facturas de compra', 'url' => '/facturascompra', 'permiso' => 'facturascompra.ver'],
        ['label' => 'Nueva Factura de Compra', 'url' => '/facturascompra/create', 'permiso' => 'facturascompra.crear', 'icon' => 'bi bi-plus-lg'],
        ['label' => 'Ordenes de pago', 'url' => '/ordenespago', 'permiso' => 'ordenespago.ver'],
    ]],
    ['label' => 'Stock', 'items' => [
        ['label' => 'Stock Productos', 'url' => '/stock/productos', 'permiso' => 'stock.ver'],
        ['label' => 'Stock Materias Primas', 'url' => '/stock/materiasprimas', 'permiso' => 'stock.ver'],
        ['label' => 'Movimientos', 'url' => '/ajustesstock', 'permiso' => 'ajustesstock.ver'],
        ['label' => 'Aj Producto', 'url' => '/ajustesstock/producto', 'permiso' => 'ajustesstock.crear'],
        ['label' => 'Aj Materia Prima', 'url' => '/ajustesstock/materiaprima', 'permiso' => 'ajustesstock.crear'],
        ['divider' => true],
        ['label' => 'Transferencias', 'url' => '/transferencias', 'permiso' => 'transferencias.ver'],
        ['label' => 'Depositos', 'url' => '/depositos', 'permiso' => 'depositos.ver'],
        ['divider' => true],
        ['label' => 'Lotes / Vencimientos', 'url' => '/lotes', 'permiso' => 'lotes.ver', 'icon' => 'bi bi-calendar-x'],
    ]],
    ['label' => 'Produccion', 'items' => [
        ['label' => 'Recetas', 'url' => '/recetas', 'permiso' => 'recetas.ver'],
        ['label' => 'Produccion', 'url' => '/ordenproduccion', 'permiso' => 'ordenproduccion.ver'],
        ['label' => 'NP pendientes de producir', 'url' => '/ordenproduccion/np-pendientes', 'permiso' => 'ordenproduccion.ver'],
    ]],
    ['label' => 'Movimientos', 'items' => [
        ['label' => 'Movimientos', 'url' => '/ctacte', 'permiso' => 'ctacte.ver'],
        ['label' => 'Mov Cliente', 'url' => '/ctacte/cliente', 'permiso' => 'ctacte.ver'],
    ]],
    ['label' => 'Cobros', 'items' => [
        ['label' => 'Cobranzas', 'url' => '/cobranzas', 'permiso' => 'cobranzas.ver', 'icon' => 'bi bi-cash-coin'],
        ['label' => 'Nueva Cobranza', 'url' => '/cobranzas/create', 'permiso' => 'cobranzas.crear', 'icon' => 'bi bi-plus-lg'],
        ['label' => 'Deudas Pendientes', 'url' => '/cobros/ventas-no-cobradas', 'permiso' => 'cobros.ver', 'icon' => 'bi bi-exclamation-triangle'],
        ['divider' => true],
        ['label' => 'Cobros', 'url' => '/cobros', 'permiso' => 'cobros.ver', 'icon' => 'bi bi-list-ul'],
        ['label' => 'Nuevo Cobro', 'url' => '/cobros/create', 'permiso' => 'cobros.crear', 'icon' => 'bi bi-plus-lg'],
        ['label' => 'Cheques / Cartera', 'url' => '/cheques', 'permiso' => 'cheques.ver', 'icon' => 'bi bi-wallet2'],
    ]],
    ['label' => 'Contabilidad', 'items' => [
        ['label' => 'Dashboard Gastos', 'url' => '/gastos/dashboard', 'permiso' => 'gastos.ver', 'icon' => 'bi bi-graph-up'],
        ['label' => 'Gastos', 'url' => '/gastos', 'permiso' => 'gastos.ver', 'icon' => 'bi bi-list-ul'],
        ['label' => 'Nuevo Gasto', 'url' => '/gastos/create', 'permiso' => 'gastos.crear', 'icon' => 'bi bi-plus-lg'],
        ['label' => 'Cta. Cte. Empresa', 'url' => '/cuentacorrienteempresa', 'permiso' => 'cuentacorrienteempresa.ver', 'icon' => 'bi bi-building'],
        ['divider' => true],
        ['label' => 'Libro Diario', 'url' => '/contabilidad/asientos', 'permiso' => 'contabilidad_asientos.ver', 'icon' => 'bi bi-journal-text'],
        ['label' => 'Nuevo Asiento', 'url' => '/contabilidad/asientos/create', 'permiso' => 'contabilidad_asientos.crear', 'icon' => 'bi bi-plus-circle'],
        ['label' => 'Plan de Cuentas', 'url' => '/contabilidad/plan-cuentas', 'permiso' => 'contabilidad_plan_cuentas.ver', 'icon' => 'bi bi-diagram-3'],
        ['divider' => true],
        ['label' => 'Cajas y Bancos', 'url' => '/contabilidad/cajas', 'permiso' => 'contabilidad_cajas.ver', 'icon' => 'bi bi-bank'],
        ['label' => 'Dashboard Creditos', 'url' => '/creditos/dashboard', 'permiso' => 'creditos.ver', 'icon' => 'bi bi-cash-stack'],
        ['label' => 'Creditos Bancarios', 'url' => '/creditos', 'permiso' => 'creditos.ver', 'icon' => 'bi bi-bank'],
        ['label' => 'Conciliacion', 'url' => '/contabilidad/conciliacion', 'permiso' => 'contabilidad_conciliacion.ver', 'icon' => 'bi bi-check2-all'],
        ['divider' => true],
        ['label' => 'Balance General', 'url' => '/contabilidad/balance', 'permiso' => 'contabilidad_reportes.ver', 'icon' => 'bi bi-balance-scale'],
        ['label' => 'Estado de Resultados', 'url' => '/contabilidad/resultados', 'permiso' => 'contabilidad_reportes.ver', 'icon' => 'bi bi-graph-up-arrow'],
        ['divider' => true],
        ['label' => 'Impuestos (IVA)', 'url' => '/contabilidad/impuestos', 'permiso' => 'contabilidad_impuestos.ver', 'icon' => 'bi bi-receipt'],
        ['label' => 'IIBB por jurisdicción', 'url' => '/contabilidad/iibb', 'permiso' => 'contabilidad_impuestos.ver', 'icon' => 'bi bi-geo-alt'],
    ]],
    ['label' => 'Facturacion', 'items' => [
        ['label' => 'Comprobantes fiscales', 'url' => '/fiscal', 'permiso' => 'fiscal.ver', 'icon' => 'bi bi-receipt-cutoff'],
        ['label' => 'Emitir comprobante', 'url' => '/fiscal/create', 'permiso' => 'fiscal.crear', 'icon' => 'bi bi-plus-circle'],
        ['divider' => true],
        ['label' => 'Libro IVA Ventas', 'url' => '/fiscal/libro-ventas', 'permiso' => 'fiscal.ver', 'icon' => 'bi bi-journal-check'],
        ['label' => 'Libro IVA Compras', 'url' => '/fiscal/libro-compras', 'permiso' => 'fiscal.ver', 'icon' => 'bi bi-journal-arrow-down'],
        ['label' => 'IVA Simple / F.2051', 'url' => '/fiscal/iva-simple', 'permiso' => 'fiscal.ver', 'icon' => 'bi bi-file-earmark-spreadsheet'],
        ['label' => 'Certificados de retención', 'url' => '/fiscal/certificados', 'permiso' => 'fiscal.ver', 'icon' => 'bi bi-shield-check'],
        ['divider' => true],
        ['label' => 'Configuracion fiscal', 'url' => '/fiscal/configuracion', 'permiso' => 'fiscal.ver', 'icon' => 'bi bi-gear'],
    ]],
    ['label' => 'Comprobantes', 'items' => [
        ['label' => 'Dashboard', 'url' => '/sdcomp/dashboard', 'permiso' => 'sdcomp.ver', 'icon' => 'bi bi-speedometer2'],
        ['label' => 'Comprobantes', 'url' => '/sdcomp', 'permiso' => 'sdcomp.ver', 'icon' => 'bi bi-list-ul'],
        ['label' => 'Nuevo Comprobante', 'url' => '/sdcomp/create', 'permiso' => 'sdcomp.crear', 'icon' => 'bi bi-plus-lg'],
    ]],
    ['label' => 'Empresa', 'items' => [
        ['label' => 'Mi Empresa', 'url' => '/empresa', 'permiso' => 'empresa.ver', 'icon' => 'bi bi-info-circle'],
        ['label' => 'Editar Empresa', 'url' => '/empresa/edit', 'permiso' => 'empresa.editar', 'icon' => 'bi bi-pencil'],
        ['divider' => true],
        ['label' => 'Usuarios de mi Empresa', 'url' => '/empresa/users', 'permiso' => 'usuarios.ver', 'icon' => 'bi bi-people'],
        ['label' => 'Nuevo Usuario', 'url' => '/empresa/create-user', 'permiso' => 'usuarios.crear', 'icon' => 'bi bi-person-plus'],
        ['label' => 'Roles y permisos', 'url' => '/roles', 'permiso' => 'roles.ver', 'icon' => 'bi bi-shield-lock'],
        ['divider' => true],
        ['label' => 'Numeradores', 'url' => '/numeradores', 'permiso' => 'numeradores.ver', 'icon' => 'bi bi-list-ol'],
        ['label' => 'Configuraciones', 'url' => '/configuraciones', 'permiso' => 'configuraciones.ver', 'icon' => 'bi bi-gear'],
        ['label' => 'Cotizaciones / Dolar', 'url' => '/cotizaciones', 'permiso' => 'cotizaciones.ver', 'icon' => 'bi bi-currency-dollar'],
        ['divider' => true],
        ['label' => 'Config Email (SMTP)', 'url' => '/email/config', 'permiso' => 'email.ver', 'icon' => 'bi bi-envelope-gear'],
        ['label' => 'Templates Email', 'url' => '/email/templates', 'permiso' => 'email.ver', 'icon' => 'bi bi-envelope-paper'],
        ['label' => 'Historial Envios', 'url' => '/email/historial', 'permiso' => 'email.ver', 'icon' => 'bi bi-clock-history'],
    ]],
];

$controladores = [
    'ClientesController' => 'clientes',
    'ProveedoresController' => 'proveedores',
    'ProductosController' => 'productos',
    'ListaspreciosController' => 'listasprecios',
    'MateriasprimasController' => 'materiasprimas',
    'UnidadmedidaController' => 'unidadmedida',
    'CategoriamaterialController' => 'categoriamaterial',
    'DepositosController' => 'depositos',
    'LotesController' => 'lotes',
    'PresupuestosController' => 'presupuestos',
    'NotaspedidoController' => 'notaspedido',
    'RemitossalidaController' => 'remitossalida',
    'DevolucionesController' => 'devoluciones',
    'CtacteController' => 'ctacte',
    'CobrosController' => 'cobros',
    'CobranzasController' => 'cobranzas',
    'ChequesController' => 'cheques',
    'OrdenescompraController' => 'ordenescompra',
    'PrecioscompraController' => 'precioscompra',
    'IngresosmercaderiaController' => 'ingresosmercaderia',
    'FacturascompraController' => 'facturascompra',
    'OrdenespagoController' => 'ordenespago',
    'GastosController' => 'gastos',
    'CuentacorrienteempresaController' => 'cuentacorrienteempresa',
    'StockController' => 'stock',
    'AjustesstockController' => 'ajustesstock',
    'TransferenciasController' => 'transferencias',
    'RecetasController' => 'recetas',
    'OrdenproduccionController' => 'ordenproduccion',
    'ContabilidadController' => 'contabilidad_asientos',
    'FiscalController' => 'fiscal',
    'ImpuestosController' => 'contabilidad_impuestos',
    'CreditosController' => 'creditos',
    'SdcompController' => 'sdcomp',
    'EmpresaController' => 'empresa',
    'ConfiguracionesController' => 'configuraciones',
    'CotizacionesController' => 'cotizaciones',
    'EmailController' => 'email',
    'NumeradoresController' => 'numeradores',
    'AdjuntosController' => 'adjuntos',
    'RolesController' => 'roles',
];

// Metodos que no siguen el modulo del controlador.
$controladoresMetodos = [
    'ContabilidadController' => [
        'index' => 'contabilidad_reportes',
        'asientos' => 'contabilidad_asientos',
        'asientoShow' => 'contabilidad_asientos',
        'asientoCreate' => 'contabilidad_asientos',
        'asientoAnular' => 'contabilidad_asientos',
        'balance' => 'contabilidad_reportes',
        'resultados' => 'contabilidad_reportes',
        'planCuentas' => 'contabilidad_plan_cuentas',
        'cuentaSave' => 'contabilidad_plan_cuentas',
        'cuentaToggle' => 'contabilidad_plan_cuentas',
        'cajas' => 'contabilidad_cajas',
        'cajaDetalle' => 'contabilidad_cajas',
        'cajaCreate' => 'contabilidad_cajas',
        'cajaSave' => 'contabilidad_cajas',
        'movimientoManualStore' => 'contabilidad_cajas',
        'transferenciaStore' => 'contabilidad_cajas',
        'movimientoAnular' => 'contabilidad_cajas',
        'transferenciaAnular' => 'contabilidad_cajas',
        'conciliacion' => 'contabilidad_conciliacion',
        'conciliacionDetalle' => 'contabilidad_conciliacion',
        'conciliacionStore' => 'contabilidad_conciliacion',
        'impuestos' => 'contabilidad_impuestos',
        'impuestoSave' => 'contabilidad_impuestos',
        'impuestoToggle' => 'contabilidad_impuestos',
        'libroIva' => 'contabilidad_impuestos',
        'iibb' => 'contabilidad_impuestos',
    ],
    'EmpresaController' => [
        'index' => 'empresa',
        'edit' => 'empresa',
        'update' => 'empresa',
        'users' => 'usuarios',
        'createUser' => 'usuarios',
        'editUser' => 'usuarios',
        'removeUser' => 'usuarios',
        'toggleUser' => 'usuarios',
    ],
    'CotizacionesController' => [
        'index' => 'cotizaciones',
        'actual' => 'cotizaciones',
        'historico' => 'cotizaciones',
        'update' => 'cotizaciones',
    ],
    'CobranzasController' => [
        'index' => 'cobranzas',
        'create' => 'cobranzas',
        'deudas' => 'cobranzas',
        'store' => 'cobranzas',
        'show' => 'cobranzas',
        'pdf' => 'cobranzas',
        'anular' => 'cobranzas',
    ],
    'FiscalController' => [
        'index' => 'fiscal',
        'create' => 'fiscal',
        'store' => 'fiscal',
        'show' => 'fiscal',
        'pdf' => 'fiscal',
        'registrarCae' => 'fiscal',
        'solicitarCae' => 'fiscal',
        'libroVentas' => 'fiscal',
        'libroCompras' => 'fiscal',
        'cerrarPeriodo' => 'fiscal',
        'reabrirPeriodo' => 'fiscal',
        'exportarLibro' => 'fiscal',
        'configuracion' => 'fiscal',
        'puntoVentaSave' => 'fiscal',
        'puntoVentaToggle' => 'fiscal',
        'arcaSave' => 'fiscal',
        'ivaSimple' => 'fiscal',
        'ivaSimpleConfig' => 'fiscal',
        'exportarIvaSimple' => 'fiscal',
        'regimenSave' => 'fiscal',
        'regimenToggle' => 'fiscal',
        'certificados' => 'fiscal',
        'certificadoPdf' => 'fiscal',
    ],
];

// Metodo -> accion.
$accionesMetodo = [
    'index' => 'ver', 'show' => 'ver', 'search' => 'ver', 'pdf' => 'ver', 'actual' => 'ver', 'deudas' => 'ver',
    'precios' => 'ver', 'preciosupdate' => 'editar',
    'exportar' => 'exportar', 'exportarpdf' => 'exportar', 'exportarxlsx' => 'exportar',
    'imprimir' => 'ver', 'dashboard' => 'ver', 'historial' => 'ver',
    'ajaxshow' => 'ver', 'resumen' => 'ver', 'saldos' => 'ver', 'deudas' => 'ver',
    'deudasocasional' => 'ver', 'ventasnocobradas' => 'ver', 'stockdeposito' => 'ver',
    'seriesdisponibles' => 'ver', 'lotesdisponibles' => 'ver', 'searchproducts' => 'ver', 'ocsproveedor' => 'ver',
    'preciocompra' => 'ver', 'stockdata' => 'ver', 'newbarcode' => 'ver',
    'updatebarcode' => 'editar', 'showhist' => 'ver', 'cliente' => 'ver',
    'porcliente' => 'ver', 'showajax' => 'ver', 'movimientostock' => 'ver',
    'generarpdf' => 'ver', 'regenerarpdf' => 'ver', 'reenviar' => 'ver', 'enviar' => 'ver',
    'avance' => 'ver', 'procesos' => 'ver', 'nppendientes' => 'ver',
    'producir' => 'ver', 'checkstock' => 'ver', 'stockproductos' => 'ver',
    'stockmateriasprimas' => 'ver', 'materiasprimas' => 'ver', 'productos' => 'ver',
    'cajas' => 'ver', 'conciliaciondetalle' => 'ver', 'cajadetalle' => 'ver',
    'asientos' => 'ver', 'asientoshow' => 'ver', 'plancuentas' => 'ver',
    'impuestos' => 'ver', 'conciliacion' => 'ver', 'balance' => 'ver', 'resultados' => 'ver',
    'create' => 'crear', 'store' => 'crear', 'guardar' => 'crear', 'save' => 'crear',
    'subir' => 'crear', 'descargar' => 'ver', 'import' => 'importar', 'importar' => 'importar',
    'buscarremito' => 'ver', 'itemsremito' => 'ver', 'deudascliente' => 'ver',
    'asientoanular' => 'anular',
    'agregarproducto' => 'editar', 'quitarvalor' => 'editar', 'volvernp' => 'editar',
    'actualizarvencimiento' => 'editar', 'guardarcampos' => 'editar',
    'addavance' => 'crear', 'creardesdenp' => 'crear', 'generardesdefaltantes' => 'crear',
    'generarproduccion' => 'crear',
    'edit' => 'editar', 'update' => 'editar', 'editar' => 'editar',
    'cuentasave' => 'editar', 'cajasave' => 'editar', 'impuestosave' => 'editar',
    'campoagregar' => 'editar', 'campoeditar' => 'editar', 'campoeliminar' => 'editar',
    'saveconfig' => 'editar', 'savetemplate' => 'editar', 'clonetemplate' => 'editar',
    'resettemplate' => 'editar', 'deletetemplate' => 'editar', 'testsmtp' => 'editar',
    'delete' => 'eliminar', 'activar' => 'eliminar', 'inactivar' => 'eliminar',
    'eliminar' => 'eliminar', 'reactivar' => 'editar', 'remove' => 'eliminar',
    'aprobar' => 'aprobar', 'approve' => 'aprobar',
    'anular' => 'anular', 'cancelar' => 'anular', 'cancelarproduccion' => 'anular',
    'confirmarentrega' => 'confirmar', 'recibir' => 'recibir', 'confirmar' => 'confirmar',
    'pagar' => 'pagar', 'pagarcuota' => 'pagar',
    'registrarpago' => 'cobrar',
    'iniciarproceso' => 'iniciar', 'moverproceso' => 'mover',
    'finalizarproceso' => 'finalizar', 'finalizarproduccion' => 'finalizar',
    'reservarproductos' => 'reservar', 'liberarreservas' => 'liberar',
    'depositar' => 'depositar', 'endosar' => 'endosar', 'rechazar' => 'rechazar',
    'registrarcae' => 'editar', 'solicitarcae' => 'editar',
    'cerrarperiodo' => 'cerrar', 'reabrirperiodo' => 'cerrar',
    'exportarlibro' => 'exportar',
    'puntoventasave' => 'editar', 'puntoventatoggle' => 'editar', 'arcasave' => 'editar',
    'configuracion' => 'ver', 'libroventas' => 'ver', 'librocompras' => 'ver',
    'ivasimple' => 'ver', 'ivasimpleconfig' => 'editar', 'exportarivasimple' => 'exportar',
    'regimensave' => 'editar', 'regimentoggle' => 'editar',
    'certificados' => 'ver', 'certificadopdf' => 'ver',
    'consultarcuit' => 'ver',
];

$defaults = [
    'USUARIO' => [
        'clientes' => ['ver', 'crear', 'editar', 'eliminar'],
        'proveedores' => ['ver', 'crear', 'editar', 'eliminar'],
        'productos' => ['ver', 'crear', 'editar', 'eliminar', 'importar', 'exportar'],
        'listasprecios' => ['ver'],
        'materiasprimas' => ['ver', 'crear', 'editar', 'eliminar', 'importar', 'exportar'],
        'unidadmedida' => ['ver', 'crear', 'editar', 'eliminar'],
        'categoriamaterial' => ['ver', 'crear', 'editar', 'eliminar'],
        'depositos' => ['ver', 'crear', 'editar', 'eliminar'],
        'lotes' => ['ver', 'crear', 'editar', 'eliminar'],
        'recetas' => ['ver', 'crear', 'editar', 'eliminar'],
        'presupuestos' => ['ver', 'crear', 'editar', 'eliminar', 'aprobar', 'anular', 'exportar'],
        'notaspedido' => ['ver', 'crear', 'editar', 'aprobar', 'anular', 'reservar', 'liberar', 'exportar'],
        'remitossalida' => ['ver', 'crear', 'editar', 'confirmar', 'exportar'],
        'devoluciones' => ['ver', 'crear', 'anular', 'exportar'],
        'ordenescompra' => ['ver', 'crear', 'editar', 'aprobar', 'anular'],
        'precioscompra' => ['ver', 'editar'],
        'ingresosmercaderia' => ['ver', 'crear', 'anular'],
        'stock' => ['ver'],
        'ajustesstock' => ['ver', 'crear'],
        'transferencias' => ['ver', 'crear', 'recibir', 'anular'],
        'ordenproduccion' => ['ver', 'crear', 'editar', 'aprobar', 'anular', 'iniciar', 'mover', 'finalizar'],
        'cotizaciones' => ['ver'],
        'adjuntos' => ['ver', 'crear', 'eliminar'],
    ],
    'GERENTE_FINANCIERO' => [
        'clientes' => ['ver'], 'proveedores' => ['ver'], 'productos' => ['ver'],
        'materiasprimas' => ['ver'], 'listasprecios' => ['ver'], 'stock' => ['ver'],
        'presupuestos' => ['ver'], 'notaspedido' => ['ver'], 'remitossalida' => ['ver'],
        'devoluciones' => ['ver'], 'ordenescompra' => ['ver'], 'precioscompra' => ['ver'], 'ingresosmercaderia' => ['ver'],
        'recetas' => ['ver'], 'ordenproduccion' => ['ver'], 'depositos' => ['ver'],
        'lotes' => ['ver'], 'unidadmedida' => ['ver'], 'categoriamaterial' => ['ver'],
        'transferencias' => ['ver'], 'ajustesstock' => ['ver'], 'adjuntos' => ['ver'],
        'ctacte' => ['ver', 'cobrar'],
        'cobros' => ['ver', 'crear', 'anular', 'exportar'],
        'fiscal' => ['ver', 'crear', 'editar', 'exportar', 'cerrar'],
        'cobranzas' => ['ver', 'crear', 'anular'],
        'cheques' => ['ver', 'crear', 'editar', 'depositar', 'cobrar', 'endosar', 'rechazar', 'anular'],
        'ordenespago' => ['ver', 'crear', 'aprobar', 'anular', 'pagar'],
        'gastos' => ['ver', 'crear', 'editar', 'aprobar', 'anular', 'pagar'],
        'facturascompra' => ['ver', 'crear', 'editar', 'anular'],
        'cuentacorrienteempresa' => ['ver', 'crear', 'editar', 'eliminar'],
        'contabilidad_asientos' => ['ver', 'crear', 'anular'],
        'contabilidad_plan_cuentas' => ['ver', 'crear', 'editar'],
        'contabilidad_cajas' => ['ver', 'crear', 'editar', 'mover', 'anular'],
        'contabilidad_conciliacion' => ['ver', 'crear'],
        'contabilidad_reportes' => ['ver'],
        'contabilidad_impuestos' => ['ver', 'crear', 'editar', 'eliminar'],
        'creditos' => ['ver', 'crear', 'anular', 'pagar'],
        'sdcomp' => ['ver', 'crear', 'anular', 'pagar'],
        'cotizaciones' => ['ver'],
    ],
    'VISITOR' => [
        'clientes' => ['ver'], 'proveedores' => ['ver'], 'productos' => ['ver'],
        'materiasprimas' => ['ver'], 'listasprecios' => ['ver'], 'stock' => ['ver'],
        'presupuestos' => ['ver'], 'notaspedido' => ['ver'], 'remitossalida' => ['ver'],
        'devoluciones' => ['ver'], 'ordenescompra' => ['ver'], 'precioscompra' => ['ver'], 'ingresosmercaderia' => ['ver'],
        'recetas' => ['ver'], 'ordenproduccion' => ['ver'], 'depositos' => ['ver'],
        'lotes' => ['ver'], 'unidadmedida' => ['ver'], 'categoriamaterial' => ['ver'],
        'transferencias' => ['ver'], 'ajustesstock' => ['ver'], 'adjuntos' => ['ver'],
        'fiscal' => ['ver'],
        'cotizaciones' => ['ver'],
    ],
];

return [
    'modulos' => $modulos,
    'menu' => $menu,
    'controladores' => $controladores,
    'controladores_metodos' => $controladoresMetodos,
    'acciones_metodo' => $accionesMetodo,
    'defaults' => $defaults,
];
