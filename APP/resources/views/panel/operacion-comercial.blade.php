@extends($commercialPreview ? 'layouts.commercial-preview' : 'layouts.panel')
@section('title', 'Operación comercial')
@section('content')
<div class="mn-module" data-module="operacion-comercial" data-commercial-theme="{{ $commercialTheme }}">
@include('panel.commercial.preview-notice')
<div class="page-heading">
    <div>
        <span class="eyebrow">OPERACIÓN COMERCIAL</span>
        <h1>Operación comercial</h1>
        <p>Consulta clientes, ventas, pedidos y devoluciones, y accede al punto de venta.</p>
    </div>
    <span class="date-chip">Sesión de ejemplo · Caja 1</span>
</div>

<div class="op-kpis">
    <article class="op-kpi"><div><span class="op-kpi-label">Ventas del día</span><strong class="op-kpi-value">Bs 1,180.50</strong></div><span class="op-kpi-icon">POS</span></article>
    <article class="op-kpi"><div><span class="op-kpi-label">Tickets emitidos</span><strong class="op-kpi-value">38</strong></div><span class="op-kpi-icon">TCK</span></article>
    <article class="op-kpi"><div><span class="op-kpi-label">Pedidos pendientes</span><strong class="op-kpi-value">3</strong></div><span class="op-kpi-icon warm">PED</span></article>
    <article class="op-kpi"><div><span class="op-kpi-label">Devoluciones por revisar</span><strong class="op-kpi-value">1</strong></div><span class="op-kpi-icon warm">!</span></article>
</div>

<div class="op-tabs" role="tablist" aria-label="Secciones de operación comercial">
    <button type="button" class="op-tab is-active" data-op-tab="caja">Caja y movimientos</button>
    <button type="button" class="op-tab" data-op-tab="clientes">Clientes</button>
    <button type="button" class="op-tab" data-op-tab="pos">Punto de venta (POS)</button>
    <button type="button" class="op-tab" data-op-tab="ventas">Ventas y pagos</button>
    <button type="button" class="op-tab" data-op-tab="pedidos">Pedidos y reservas</button>
    <button type="button" class="op-tab" data-op-tab="devoluciones">Devoluciones</button>
</div>
<section class="op-panel is-active" id="op-panel-caja" data-op-panel="caja">
    @if($commercialPreview)
    <div class="op-card">
        <div class="op-card-head">
            <div>
                <h2>Sesión de caja</h2>
                <p>Abre, controla y cierra la sesión del punto de venta. Base: <span class="mono">caja_sesion</span>.</p>
            </div>
            <span class="pill-status"><span class="dot"></span>ABIERTA</span>
        </div>
        <div class="op-card-body">
            <div class="op-grid">
                <label>Usuario / Cajero <select><option>Ana López (id_usuario = 8)</option><option>Carlos Ruiz</option></select></label>
                <label>Caja / Punto de venta <select><option>Caja 1 - Mostrador</option><option>Caja 2</option></select></label>
                <label>Fecha apertura <input type="datetime-local" value="2026-04-04T08:00"></label>
                <label>Monto inicial (apertura) <input type="number" step="0.01" value="150.00"></label>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px">
                <button type="button" class="primary" style="padding:11px 18px" disabled>Abrir caja</button>
                <button type="button" class="btn-sm" disabled>Actualizar</button>
                <button type="button" class="btn-sm warn" disabled>Cerrar caja</button>
            </div>
        </div>
    </div>

    <div class="op-card">
        <div class="op-card-head">
            <div>
                <h2>Control de cierre</h2>
                <p>Resumen calculado de la sesión actual (referencia visual de cuadre).</p>
            </div>
        </div>
        <div class="op-card-body">
            <div class="op-stat-row">
                <div class="op-stat"><span>Monto inicial</span><strong>Bs 150.00</strong></div>
                <div class="op-stat"><span>Total ingresos</span><strong class="teal">Bs 1,245.00</strong></div>
                <div class="op-stat"><span>Total egresos</span><strong>Bs 65.00</strong></div>
                <div class="op-stat"><span>Total esperado</span><strong>Bs 1,330.00</strong></div>
                <div class="op-stat"><span>Diferencia</span><strong>Bs 0.00</strong></div>
            </div>
        </div>
    </div>

    <div class="op-split">
        <div class="op-card">
            <div class="op-card-head">
                <div>
                    <h2>Movimientos de caja</h2>
                    <p>Ingresos y egresos registrados. Base: <span class="mono">caja_movimiento</span>.</p>
                </div>
                <button type="button" class="btn-sm primary" id="opAddMov">+ Registrar movimiento</button>
            </div>
            <div class="op-toolbar" style="padding-top:14px">
                <div class="op-toolbar-left">
                    <label>Buscar <input id="opMovSearch" type="search" placeholder="Descripción, referencia, tipo..."></label>
                    <label>Tipo <select id="opMovTipo"><option value="">Todos</option><option value="INGRESO">Ingreso</option><option value="EGRESO">Egreso</option></select></label>
                </div>
                <div class="op-toolbar-right"><span class="op-muted" id="opMovCount">3 movimientos</span></div>
            </div>
            <div class="op-table-wrap">
                <table class="op-table">
                    <thead><tr><th>ID</th><th>Fecha/Hora</th><th>Tipo</th><th>Descripción</th><th>Referencia</th><th class="num">Monto</th><th>Estado</th></tr></thead>
                    <tbody id="opMovBody">
                        <tr data-tipo="INGRESO"><td class="mono">#001</td><td>2026-04-04 08:15</td><td><span class="pill-status">INGRESO</span></td><td><strong>Venta mostrador TCK-00045</strong></td><td class="mono">TICKET-45</td><td class="num">Bs 85.00</td><td><span class="pill-status">VIGENTE</span></td></tr>
                        <tr data-tipo="INGRESO"><td class="mono">#002</td><td>2026-04-04 09:30</td><td><span class="pill-status">INGRESO</span></td><td><strong>Cobro pedido PED-0012</strong></td><td class="mono">PEDIDO-12</td><td class="num">Bs 40.00</td><td><span class="pill-status">VIGENTE</span></td></tr>
                        <tr data-tipo="EGRESO"><td class="mono">#003</td><td>2026-04-04 11:00</td><td><span class="pill-status danger">EGRESO</span></td><td><strong>Compra de bolsas y suministros</strong></td><td class="mono">—</td><td class="num">Bs 25.00</td><td><span class="pill-status">VIGENTE</span></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="op-card">
            <div class="op-card-head">
                <div>
                    <h2>Registrar movimiento</h2>
                    <p>Ingreso/egreso manual (mock visual).</p>
                </div>
            </div>
            <div class="op-card-body">
                <div class="op-grid" style="grid-template-columns:1fr 1fr">
                    <label>Tipo movimiento <select id="opMovFormTipo"><option value="INGRESO">Ingreso</option><option value="EGRESO">Egreso</option></select></label>
                    <label>Monto <input id="opMovFormMonto" type="number" step="0.01" min="0" placeholder="0.00"></label>
                    <label class="span-2">Descripción <input id="opMovFormDesc" type="text" placeholder="Ej. Pago a proveedor menor"></label>
                    <label class="span-2">Referencia (opcional) <input id="opMovFormRef" type="text" placeholder="Nro. documento / ticket"></label>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px">
                    <button type="button" class="primary" style="padding:11px 18px" id="opSaveMov">Guardar movimiento</button>
                    <button type="button" class="btn-sm" id="opClearMov">Limpiar</button>
                </div>
            </div>
        </div>
    </div>
    @else
        <div class="op-card">
            <div class="op-card-head"><h2>Caja y movimientos</h2></div>
            <div class="op-card-body">
                @can('module', ['caja'])
                    <a class="button" href="{{ route('caja.index') }}">Ir a Caja</a>
                @else
                    <p>Tu rol requiere acceso a Caja para consultar una sesión.</p>
                @endcan
            </div>
        </div>
    @endif
</section>

<section class="op-panel" id="op-panel-clientes" data-op-panel="clientes">
    <div class="op-card">
        <div class="op-card-head">
            <div>
                <h2>Registro de cliente</h2>
                <p>Gestiona clientes para ventas, pedidos y reservas. Base: <span class="mono">cliente</span>.</p>
            </div>
            <span class="pill-status info"><span class="dot"></span>Maqueta</span>
        </div>
        <div class="op-card-body">
            <div class="op-grid">
                <label>Tipo documento <select><option>DNI</option><option>RUC</option><option>CE</option><option>Pasaporte</option></select></label>
                <label>Nro. documento <input type="text" placeholder="Ej. 45678912"></label>
                <label class="span-2">Nombres / Razón social <input type="text" placeholder="Nombre completo o razón social"></label>
                <label>Teléfono <input type="text" placeholder="Ej. 987654321"></label>
                <label>Correo <input type="email" placeholder="cliente@correo.com"></label>
                <label class="span-2">Dirección <input type="text" placeholder="Dirección del cliente"></label>
                <label>Estado <select><option value="ACTIVO">Activo</option><option value="INACTIVO">Inactivo</option></select></label>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px">
                <button type="button" class="primary" style="padding:11px 18px" disabled>Guardar cliente</button>
                <button type="button" class="btn-sm" disabled>Limpiar</button>
            </div>
        </div>
    </div>

    <div class="op-card">
        <div class="op-toolbar">
            <div class="op-toolbar-left">
                <label>Buscar cliente <input id="opCliSearch" type="search" placeholder="Nombre, documento, teléfono..."></label>
                <label>Estado <select id="opCliEstado"><option value="">Todos</option><option value="ACTIVO">Activo</option><option value="INACTIVO">Inactivo</option></select></label>
            </div>
            <div class="op-toolbar-right"><span class="op-muted" id="opCliCount">3 clientes</span></div>
        </div>
        <div class="op-table-wrap">
            <table class="op-table">
                <thead><tr><th>ID</th><th>Documento</th><th>Cliente</th><th>Teléfono</th><th>Correo</th><th>Dirección</th><th>Estado</th><th class="actions">Acciones</th></tr></thead>
                <tbody id="opCliBody">
                    <tr><td class="mono">#001</td><td>DNI 45678912</td><td><strong>María Torres</strong></td><td>987654321</td><td>maria.torres@mail.com</td><td>Av. Principal 123</td><td><span class="pill-status">ACTIVO</span></td><td class="actions"><button type="button" class="btn-sm" disabled>Editar</button></td></tr>
                    <tr><td class="mono">#002</td><td>RUC 20456789123</td><td><strong>Comercial Los Andes SAC</strong></td><td>014567890</td><td>contacto@losandes.pe</td><td>Jr. Comercio 450</td><td><span class="pill-status">ACTIVO</span></td><td class="actions"><button type="button" class="btn-sm" disabled>Editar</button></td></tr>
                    <tr><td class="mono">#003</td><td>DNI 72145698</td><td><strong>Juan Pérez</strong></td><td>912345678</td><td>juan.perez@mail.com</td><td>Calle Las Flores 77</td><td><span class="pill-status neutral">INACTIVO</span></td><td class="actions"><button type="button" class="btn-sm" disabled>Editar</button></td></tr>
                </tbody>
            </table>
        </div>
    </div>
</section>
<section class="op-panel" id="op-panel-pos" data-op-panel="pos">
    <div class="pos-layout">
        <div class="op-card">
            <div class="op-card-head">
                <div>
                    <h2>Punto de Venta (POS)</h2>
                    <p>Registra tickets rápidos. Base: <span class="mono">ticket</span> / <span class="mono">detalle_ticket</span> / <span class="mono">venta</span>.</p>
                </div>
                <span class="pill-status"><span class="dot"></span>Caja abierta</span>
            </div>
            <div class="op-card-body" style="padding-bottom:0">
                <div class="op-grid">
                    <label>Cliente <select id="posCliente"><option>Consumidor final</option><option>María Torres (DNI 45678912)</option><option>Comercial Los Andes SAC</option></select></label>
                    <label>Tipo comprobante <select id="posComprobante"><option>Boleta</option><option>Factura</option><option>Ticket interno</option></select></label>
                    <label>Medio de pago <select id="posMedio"><option>Efectivo</option><option>Tarjeta</option><option>Yape / Plin</option><option>Transferencia</option></select></label>
                    <label>Moneda <select><option>PEN (S/)</option><option>USD (Bs)</option></select></label>
                </div>
            </div>
            @unless($commercialPreview)
                @can('module', ['operacion-comercial'])
                    <form class="op-toolbar" method="GET" action="{{ route('pos.codigo') }}" id="posScan">
                        <div class="op-toolbar-left">
                            <label for="posScanCode">Código de barras
                                <input id="posScanCode" name="codigo" maxlength="50" required autocomplete="off" autocapitalize="off" spellcheck="false"
                                       placeholder="Escanea o escribe el código">
                            </label>
                            <button type="submit" class="btn-sm primary">Agregar por código</button>
                        </div>
                        <p class="op-muted" id="posScanStatus" role="status"></p>
                    </form>
                @endcan
            @endunless
            <div class="op-toolbar" style="border-bottom:0;padding-bottom:0">
                <div class="op-toolbar-left">
                    <label style="min-width:260px">Buscar producto <input id="posSearch" type="search" placeholder="Código o nombre..."></label>
                </div>
                <div class="op-toolbar-right"><span class="op-muted">Click en “Agregar” para sumar al carrito</span></div>
            </div>
            <div class="op-table-wrap" style="padding:0 0 6px">
                <table class="op-table">
                    <thead><tr><th>Producto</th><th>Presentación</th><th class="num">Precio</th><th class="num">Stock</th><th class="actions">Acción</th></tr></thead>
                    <tbody id="posCatalog">
                        <tr data-name="Arroz Superior" data-pres="Bolsa 1 kg" data-price="5.50"><td><strong>Arroz Superior</strong><div class="op-muted">P-001</div></td><td>Bolsa 1 kg</td><td class="num">Bs 5.50</td><td class="num">48</td><td class="actions"><button type="button" class="btn-sm primary" data-pos-add>Agregar</button></td></tr>
                        <tr data-name="Aceite Vegetal" data-pres="Botella 1 L" data-price="12.00"><td><strong>Aceite Vegetal</strong><div class="op-muted">P-002</div></td><td>Botella 1 L</td><td class="num">Bs 12.00</td><td class="num">30</td><td class="actions"><button type="button" class="btn-sm primary" data-pos-add>Agregar</button></td></tr>
                        <tr data-name="Leche Entera" data-pres="Lata 400 g" data-price="4.20"><td><strong>Leche Entera</strong><div class="op-muted">P-003</div></td><td>Lata 400 g</td><td class="num">Bs 4.20</td><td class="num">65</td><td class="actions"><button type="button" class="btn-sm primary" data-pos-add>Agregar</button></td></tr>
                        <tr data-name="Azúcar Rubia" data-pres="Bolsa 1 kg" data-price="4.80"><td><strong>Azúcar Rubia</strong><div class="op-muted">P-004</div></td><td>Bolsa 1 kg</td><td class="num">Bs 4.80</td><td class="num">52</td><td class="actions"><button type="button" class="btn-sm primary" data-pos-add>Agregar</button></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="op-card">
            <div class="op-card-head">
                <div>
                    <h2>Carrito / Ticket actual</h2>
                    <p>Carrito de referencia para revisar cantidades y precios.</p>
                </div>
                <span class="mono" id="posTicketNo">TCK-00046</span>
            </div>
            <div class="op-table-wrap">
                <table class="op-table">
                    <thead><tr><th>Producto</th><th class="num">Cant.</th><th class="num">P.U.</th><th class="num">Importe</th><th></th></tr></thead>
                    <tbody id="posCartBody">
                        <tr data-key="demo:Arroz Superior" data-price="5.50"><td><strong>Arroz Superior</strong><div class="op-muted">Bolsa 1 kg</div></td><td class="num"><input class="pos-qty" type="number" min="1" value="2" style="width:72px;margin:0"></td><td class="num">Bs 5.50</td><td class="num pos-line">Bs 11.00</td><td class="actions"><button type="button" class="btn-sm danger" data-pos-del>Quitar</button></td></tr>
                        <tr data-key="demo:Leche Entera" data-price="4.20"><td><strong>Leche Entera</strong><div class="op-muted">Lata 400 g</div></td><td class="num"><input class="pos-qty" type="number" min="1" value="1" style="width:72px;margin:0"></td><td class="num">Bs 4.20</td><td class="num pos-line">Bs 4.20</td><td class="actions"><button type="button" class="btn-sm danger" data-pos-del>Quitar</button></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="op-card-body">
                <div class="op-summary">
                    <div class="op-summary-row"><span>Subtotal</span><strong id="posSubtotal">Bs 15.20</strong></div>
                    <div class="op-summary-row"><span>Impuesto (ejemplo 0%)</span><strong id="posIgv">Bs 0.00</strong></div>
                    <div class="op-summary-row total"><span>Total a cobrar</span><strong id="posTotal">Bs 15.20</strong></div>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px">
                    <button type="button" class="primary" style="padding:12px 18px;flex:1" disabled>Cobrar / Registrar venta</button>
                    <button type="button" class="btn-sm" id="posClear">Vaciar</button>
                </div>
                <p class="op-muted" style="margin-top:12px">Al cobrar se genera ticket, venta y pago (flujo de referencia).</p>
            </div>
        </div>
    </div>
</section>
<section class="op-panel" id="op-panel-ventas" data-op-panel="ventas">
    <div class="op-card">
        <div class="op-toolbar">
            <div class="op-toolbar-left">
                <label>Buscar <input id="vSearch" type="search" placeholder="Cliente, comprobante, ticket..."></label>
                <label>Estado <select id="vEstado"><option value="">Todos</option><option value="PAGADA">Pagada</option><option value="PENDIENTE">Pendiente</option><option value="ANULADA">Anulada</option></select></label>
                <label>Desde <input type="date" value="2026-04-01"></label>
                <label>Hasta <input type="date" value="2026-04-04"></label>
            </div>
            <div class="op-toolbar-right">
                <button type="button" class="btn-sm primary" id="vNewBtn">+ Nueva venta</button>
            </div>
        </div>
        <div class="op-card-body" id="vFormWrap" style="display:none;border-bottom:1px solid var(--border);background:#fbfefd">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px;flex-wrap:wrap">
                <div><h2 style="font-size:16px">Registrar venta</h2><p class="op-muted" style="margin-top:4px">Maqueta basada en <span class="mono">venta</span> / <span class="mono">detalle_venta</span> / <span class="mono">pago_venta</span>.</p></div>
                <button type="button" class="btn-sm" id="vCloseForm">Cerrar</button>
            </div>
            <div class="op-grid">
                <label>Cliente <select><option>Consumidor final</option><option>María Torres</option><option>Comercial Los Andes SAC</option></select></label>
                <label>Origen venta <select><option value="MOSTRADOR">Mostrador</option><option value="PEDIDO">Pedido</option></select></label>
                <label>Tipo comprobante <select><option>Boleta</option><option>Factura</option></select></label>
                <label>Fecha emisión <input type="datetime-local" value="2026-04-04T10:30"></label>
                <label class="span-2">Observación <input type="text" placeholder="Nota opcional"></label>
                <label>Medio de pago <select><option>Efectivo</option><option>Tarjeta</option><option>Transferencia</option></select></label>
                <label>Estado <select><option>PAGADA</option><option>PENDIENTE</option></select></label>
            </div>
            <div class="op-table-wrap" style="margin-top:16px;border:1px solid var(--border);border-radius:9px">
                <table class="op-table">
                    <thead><tr><th>Producto / Presentación</th><th class="num">Cantidad</th><th class="num">Precio unit.</th><th class="num">Descuento</th><th class="num">Subtotal</th></tr></thead>
                    <tbody>
                        <tr><td><strong>Arroz Superior</strong> <span class="op-muted">Bolsa 1 kg</span></td><td class="num">3</td><td class="num">Bs 5.50</td><td class="num">Bs 0.00</td><td class="num">Bs 16.50</td></tr>
                        <tr><td><strong>Aceite Vegetal</strong> <span class="op-muted">Botella 1 L</span></td><td class="num">1</td><td class="num">Bs 12.00</td><td class="num">Bs 0.00</td><td class="num">Bs 12.00</td></tr>
                    </tbody>
                </table>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:24px;flex-wrap:wrap;margin-top:14px;font-size:13px;color:#5d6d7d">
                <span>Subtotal: <strong style="color:#24374a">Bs 28.50</strong></span>
                <span>IGV: <strong style="color:#24374a">Bs 0.00</strong></span>
                <span>Total: <strong style="color:var(--teal);font-size:20px">Bs 28.50</strong></span>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px">
                <button type="button" class="primary" style="padding:11px 18px" disabled>Guardar venta</button>
                <button type="button" class="btn-sm" id="vCancelForm">Cancelar</button>
            </div>
        </div>
        <div class="op-table-wrap">
            <table class="op-table">
                <thead><tr><th>ID</th><th>Fecha</th><th>Cliente</th><th>Origen</th><th>Comprobante</th><th class="num">Total</th><th>Estado</th><th class="actions">Acciones</th></tr></thead>
                <tbody id="vBody">
                    <tr><td class="mono">#V-102</td><td>2026-04-04 10:15</td><td><strong>María Torres</strong></td><td><span class="pill-status info">MOSTRADOR</span></td><td class="mono">B001-000245</td><td class="num">Bs 28.50</td><td><span class="pill-status">PAGADA</span></td><td class="actions"><button type="button" class="btn-sm" data-v-view="V-102">Ver</button></td></tr>
                    <tr><td class="mono">#V-101</td><td>2026-04-04 09:40</td><td><strong>Comercial Los Andes SAC</strong></td><td><span class="pill-status warn">PEDIDO</span></td><td class="mono">F001-000089</td><td class="num">Bs 156.00</td><td><span class="pill-status warn">PENDIENTE</span></td><td class="actions"><button type="button" class="btn-sm" data-v-view="V-101">Ver</button></td></tr>
                    <tr><td class="mono">#V-100</td><td>2026-04-03 18:05</td><td><strong>Consumidor final</strong></td><td><span class="pill-status info">MOSTRADOR</span></td><td class="mono">TCK-00044</td><td class="num">Bs 12.00</td><td><span class="pill-status danger">ANULADA</span></td><td class="actions"><button type="button" class="btn-sm" data-v-view="V-100">Ver</button></td></tr>
                </tbody>
            </table>
        </div>
        <div class="op-total-bar">
            <span class="op-total-label">Total mostrado (referencial)</span>
            <span class="op-total-value" id="vTotal">Bs 196.50</span>
        </div>
    </div>

    <div class="op-split">
        <div class="op-card" id="vDetalleCard">
            <div class="op-card-head">
                <div>
                    <h2>Detalle de venta <span class="mono" id="vDetId">#V-102</span></h2>
                    <p>Productos vendidos (base <span class="mono">detalle_venta</span>).</p>
                </div>
            </div>
            <div class="op-table-wrap">
                <table class="op-table">
                    <thead><tr><th>Producto</th><th>Presentación</th><th class="num">Cant.</th><th class="num">P. Unit.</th><th class="num">Dscto.</th><th class="num">Subtotal</th></tr></thead>
                    <tbody id="vDetBody">
                        <tr><td><strong>Arroz Superior</strong></td><td>Bolsa 1 kg</td><td class="num">3</td><td class="num">Bs 5.50</td><td class="num">Bs 0.00</td><td class="num">Bs 16.50</td></tr>
                        <tr><td><strong>Aceite Vegetal</strong></td><td>Botella 1 L</td><td class="num">1</td><td class="num">Bs 12.00</td><td class="num">Bs 0.00</td><td class="num">Bs 12.00</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="op-card">
            <div class="op-card-head">
                <div>
                    <h2>Pagos de la venta</h2>
                    <p>Base <span class="mono">pago_venta</span> (permite pagos parciales).</p>
                </div>
                <button type="button" class="btn-sm primary" disabled>+ Agregar pago</button>
            </div>
            <div class="op-table-wrap">
                <table class="op-table">
                    <thead><tr><th>Fecha</th><th>Medio</th><th class="num">Monto</th><th>Estado</th></tr></thead>
                    <tbody>
                        <tr><td>2026-04-04 10:16</td><td>Efectivo</td><td class="num">Bs 28.50</td><td><span class="pill-status">CONFIRMADO</span></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="op-card-body" style="padding-top:14px">
                <div class="op-summary">
                    <div class="op-summary-row"><span>Total venta</span><strong>Bs 28.50</strong></div>
                    <div class="op-summary-row"><span>Total pagado</span><strong style="color:#3f8a63">Bs 28.50</strong></div>
                    <div class="op-summary-row"><span>Saldo</span><strong style="color:var(--teal)">Bs 0.00</strong></div>
                </div>
            </div>
        </div>
    </div>
</section>
<section class="op-panel" id="op-panel-pedidos" data-op-panel="pedidos">
    <div class="op-card">
        <div class="op-card-head">
            <div>
                <h2>Pedidos y reservas</h2>
                <p>Gestiona pedidos, anticipos, programación, entrega y reservas. Base: <span class="mono">pedido</span> y relacionadas.</p>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <span class="pill-status warn"><span class="dot"></span>3 pendientes</span>
                <button type="button" class="btn-sm primary" disabled>+ Nuevo pedido</button>
            </div>
        </div>
        <div class="op-card-body" style="padding-bottom:10px">
            <div class="op-subtabs" role="tablist" aria-label="Subsecciones de pedidos">
                <button type="button" class="op-subtab is-active" data-ped-tab="lista">Pedidos</button>
                <button type="button" class="op-subtab" data-ped-tab="pagos">Pagos de pedido</button>
                <button type="button" class="op-subtab" data-ped-tab="programacion">Programación</button>
                <button type="button" class="op-subtab" data-ped-tab="entrega">Entrega</button>
                <button type="button" class="op-subtab" data-ped-tab="reservas">Reservas de stock</button>
            </div>
        </div>

        <div class="op-subpanel is-active" id="ped-panel-lista" data-ped-panel="lista">
            <div class="op-toolbar" style="padding-top:0">
                <div class="op-toolbar-left">
                    <label>Buscar <input id="pedSearch" type="search" placeholder="Cliente, código pedido..."></label>
                    <label>Estado <select id="pedEstado"><option value="">Todos</option><option value="PENDIENTE">Pendiente</option><option value="CONFIRMADO">Confirmado</option><option value="ENTREGADO">Entregado</option><option value="CANCELADO">Cancelado</option></select></label>
                </div>
                <div class="op-toolbar-right"><span class="op-muted" id="pedCount">3 pedidos</span></div>
            </div>
            <div class="op-table-wrap">
                <table class="op-table">
                    <thead><tr><th>ID</th><th>Fecha pedido</th><th>Cliente</th><th>Fecha compromiso</th><th class="num">Total</th><th class="num">A cuenta</th><th class="num">Saldo</th><th>Estado</th><th class="actions">Acciones</th></tr></thead>
                    <tbody id="pedBody">
                        <tr><td class="mono">#PED-012</td><td>2026-04-04</td><td><strong>María Torres</strong></td><td>2026-04-05 10:00</td><td class="num">Bs 120.00</td><td class="num">Bs 40.00</td><td class="num">Bs 80.00</td><td><span class="pill-status warn">PENDIENTE</span></td><td class="actions"><button type="button" class="btn-sm" data-ped-ver="PED-012">Ver</button></td></tr>
                        <tr><td class="mono">#PED-011</td><td>2026-04-03</td><td><strong>Comercial Los Andes SAC</strong></td><td>2026-04-04 16:00</td><td class="num">Bs 350.00</td><td class="num">Bs 150.00</td><td class="num">Bs 200.00</td><td><span class="pill-status info">CONFIRMADO</span></td><td class="actions"><button type="button" class="btn-sm" data-ped-ver="PED-011">Ver</button></td></tr>
                        <tr><td class="mono">#PED-010</td><td>2026-04-01</td><td><strong>Juan Pérez</strong></td><td>2026-04-02 12:00</td><td class="num">Bs 64.00</td><td class="num">Bs 64.00</td><td class="num">Bs 0.00</td><td><span class="pill-status">ENTREGADO</span></td><td class="actions"><button type="button" class="btn-sm" data-ped-ver="PED-010">Ver</button></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="op-subpanel" id="ped-panel-pagos" data-ped-panel="pagos">
            <div class="op-card-body" style="padding-top:0">
                <p class="op-muted" style="margin-bottom:14px">Pagos / anticipos del pedido seleccionado (<span class="mono" id="pedSelPago">#PED-012</span>). Base: <span class="mono">pago_pedido</span>.</p>
                <div class="op-grid" style="margin-bottom:16px">
                    <label>Fecha pago <input type="datetime-local" value="2026-04-04T09:30"></label>
                    <label>Medio de pago <select><option>Efectivo</option><option>Transferencia</option><option>Tarjeta</option><option>Yape / Plin</option></select></label>
                    <label>Monto <input type="number" step="0.01" placeholder="0.00"></label>
                    <label>Referencia <input type="text" placeholder="Nro. operación"></label>
                </div>
                <button type="button" class="btn-sm primary" style="margin-bottom:14px" disabled>Registrar pago</button>
                <div class="op-table-wrap" style="border:1px solid var(--border);border-radius:9px">
                    <table class="op-table">
                        <thead><tr><th>ID</th><th>Fecha</th><th>Medio</th><th>Referencia</th><th class="num">Monto</th><th>Estado</th></tr></thead>
                        <tbody>
                            <tr><td class="mono">#PP-031</td><td>2026-04-04 09:30</td><td>Efectivo</td><td class="mono">—</td><td class="num">Bs 40.00</td><td><span class="pill-status">CONFIRMADO</span></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="op-subpanel" id="ped-panel-programacion" data-ped-panel="programacion">
            <div class="op-card-body" style="padding-top:0">
                <p class="op-muted" style="margin-bottom:14px">Programación del pedido (<span class="mono">programacion_pedido</span>).</p>
                <div class="op-grid">
                    <label>Fecha programada <input type="date" value="2026-04-05"></label>
                    <label>Hora programada <input type="time" value="10:00"></label>
                    <label>Estado programación <select><option>PENDIENTE</option><option>CONFIRMADA</option><option>REPROGRAMADA</option></select></label>
                    <label>Responsable <input type="text" value="Ana López" placeholder="Usuario responsable"></label>
                    <label class="span-4">Observación <input type="text" placeholder="Indicaciones para la entrega / preparación"></label>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px"><button type="button" class="primary" style="padding:11px 18px" disabled>Guardar programación</button></div>
            </div>
        </div>

        <div class="op-subpanel" id="ped-panel-entrega" data-ped-panel="entrega">
            <div class="op-card-body" style="padding-top:0">
                <p class="op-muted" style="margin-bottom:14px">Registro de entrega / recojo (<span class="mono">entrega_pedido</span>).</p>
                <div class="op-grid">
                    <label>Fecha entrega <input type="datetime-local" value="2026-04-05T10:20"></label>
                    <label>Tipo entrega <select><option>RECOJO_EN_TIENDA</option><option>DELIVERY</option></select></label>
                    <label>Entregado por <input type="text" value="Carlos Ruiz"></label>
                    <label>Recibido por <input type="text" placeholder="Nombre de quien recibe"></label>
                    <label class="span-4">Observación <input type="text" placeholder="Nota de entrega"></label>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px"><button type="button" class="primary" style="padding:11px 18px" disabled>Confirmar entrega</button></div>
            </div>
        </div>

        <div class="op-subpanel" id="ped-panel-reservas" data-ped-panel="reservas">
            <div class="op-card-body" style="padding-top:0">
                <p class="op-muted" style="margin-bottom:14px">Stock reservado por pedido (<span class="mono">reserva_stock_pedido</span>). Se libera al entregar o cancelar.</p>
                <div class="op-table-wrap" style="border:1px solid var(--border);border-radius:9px">
                    <table class="op-table">
                        <thead><tr><th>ID</th><th>Pedido</th><th>Producto</th><th>Presentación</th><th class="num">Cantidad reservada</th><th>Estado</th><th>Fecha reserva</th></tr></thead>
                        <tbody>
                            <tr><td class="mono">#RS-021</td><td class="mono">#PED-012</td><td><strong>Arroz Superior</strong></td><td>Bolsa 1 kg</td><td class="num">10</td><td><span class="pill-status warn">RESERVADO</span></td><td>2026-04-04 09:31</td></tr>
                            <tr><td class="mono">#RS-022</td><td class="mono">#PED-012</td><td><strong>Aceite Vegetal</strong></td><td>Botella 1 L</td><td class="num">5</td><td><span class="pill-status warn">RESERVADO</span></td><td>2026-04-04 09:31</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
<section class="op-panel" id="op-panel-devoluciones" data-op-panel="devoluciones">
    <div class="op-card">
        <div class="op-card-head">
            <div>
                <h2>Devoluciones (maker-checker-executor)</h2>
                <p>Flujo controlado: solicitante registra, supervisor aprueba/rechaza y caja ejecuta. Base: <span class="mono">devolucion</span>.</p>
            </div>
            <span class="pill-status warn"><span class="dot"></span>1 pendiente</span>
        </div>
        <div class="op-toolbar" style="padding-top:14px">
            <div class="op-toolbar-left">
                <label>Buscar <input id="devSearch" type="search" placeholder="Venta, motivo, solicitante..."></label>
                <label>Estado <select id="devEstado"><option value="">Todos</option><option value="SOLICITADA">Solicitada</option><option value="APROBADA">Aprobada</option><option value="RECHAZADA">Rechazada</option><option value="EJECUTADA">Ejecutada</option></select></label>
            </div>
            <div class="op-toolbar-right"><span class="op-muted" id="devCount">3 devoluciones</span></div>
        </div>
        <div class="op-table-wrap">
            <table class="op-table">
                <thead><tr><th>ID</th><th>Venta</th><th>Fecha solicitud</th><th>Motivo</th><th class="num">Monto</th><th>Solicitante</th><th>Estado</th><th class="actions">Acciones</th></tr></thead>
                <tbody id="devBody">
                    <tr data-id="DEV-015" data-venta="#V-100 · TCK-00044" data-fecha="2026-04-04 11:20" data-motivo="Producto en mal estado (lata abollada)" data-monto="Bs 12.00" data-solicitante="Ana López" data-estado="SOLICITADA" data-aprobador="—" data-ejecutor="—">
                        <td class="mono">#DEV-015</td><td class="mono">#V-100</td><td>2026-04-04 11:20</td><td><strong>Producto en mal estado</strong><div class="op-muted">Lata abollada</div></td><td class="num">Bs 12.00</td><td>Ana López</td><td><span class="pill-status warn">SOLICITADA</span></td><td class="actions"><button type="button" class="btn-sm" data-dev-ver>Ver</button></td></tr>
                    <tr data-id="DEV-014" data-venta="#V-098 · B001-000240" data-fecha="2026-04-03 16:10" data-motivo="Cliente se arrepintió antes de salir" data-monto="Bs 24.00" data-solicitante="Carlos Ruiz" data-estado="APROBADA" data-aprobador="María Supervisor" data-ejecutor="—">
                        <td class="mono">#DEV-014</td><td class="mono">#V-098</td><td>2026-04-03 16:10</td><td><strong>Arrepentimiento de compra</strong><div class="op-muted">Antes de salir</div></td><td class="num">Bs 24.00</td><td>Carlos Ruiz</td><td><span class="pill-status info">APROBADA</span></td><td class="actions"><button type="button" class="btn-sm" data-dev-ver>Ver</button></td></tr>
                    <tr data-id="DEV-013" data-venta="#V-095 · B001-000237" data-fecha="2026-04-02 12:45" data-motivo="Cobro duplicado en POS" data-monto="Bs 8.50" data-solicitante="Ana López" data-estado="EJECUTADA" data-aprobador="María Supervisor" data-ejecutor="Ana López">
                        <td class="mono">#DEV-013</td><td class="mono">#V-095</td><td>2026-04-02 12:45</td><td><strong>Cobro duplicado</strong><div class="op-muted">Error en POS</div></td><td class="num">Bs 8.50</td><td>Ana López</td><td><span class="pill-status">EJECUTADA</span></td><td class="actions"><button type="button" class="btn-sm" data-dev-ver>Ver</button></td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="op-split">
        <div class="op-card">
            <div class="op-card-head">
                <div>
                    <h2>Solicitud de devolución (maker)</h2>
                    <p>El solicitante registra la devolución. Queda en estado <span class="mono">SOLICITADA</span>.</p>
                </div>
            </div>
            <div class="op-card-body">
                <div class="op-grid">
                    <label class="span-2">Venta / Ticket <select><option>#V-100 · Consumidor final · Bs 12.00</option><option>#V-099 · María Torres · Bs 28.50</option></select></label>
                    <label>Fecha solicitud <input type="datetime-local" value="2026-04-04T11:20"></label>
                    <label>Monto devolución <input type="number" step="0.01" value="12.00"></label>
                    <label class="span-2">Motivo <input type="text" placeholder="Describe el motivo de la devolución"></label>
                    <label class="span-2">Solicitante <input type="text" value="Ana López" placeholder="Usuario solicitante"></label>
                </div>
                <p class="op-muted" style="margin-top:14px">Regla: el solicitante no puede aprobar ni ejecutar su propia devolución.</p>
                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px">
                    <button type="button" class="primary" style="padding:11px 18px" disabled>Registrar solicitud</button>
                    <button type="button" class="btn-sm" disabled>Limpiar</button>
                </div>
            </div>
        </div>

        <div class="op-card">
            <div class="op-card-head">
                <div>
                    <h2>Revisión / ejecución</h2>
                    <p>Detalle de la devolución seleccionada.</p>
                </div>
                <span class="pill-status warn" id="devDetEstado">SOLICITADA</span>
            </div>
            <div class="op-card-body">
                <div class="op-summary" style="margin-bottom:18px">
                    <div class="op-summary-row"><span>Devolución</span><strong id="devDetId">#DEV-015</strong></div>
                    <div class="op-summary-row"><span>Venta</span><strong id="devDetVenta">#V-100 · TCK-00044</strong></div>
                    <div class="op-summary-row"><span>Solicitante</span><strong id="devDetSolic">Ana López</strong></div>
                    <div class="op-summary-row"><span>Monto</span><strong id="devDetMonto" style="color:var(--teal)">Bs 12.00</strong></div>
                    <div class="op-summary-row"><span>Motivo</span><strong id="devDetMotivo" style="font-size:12px;text-align:right;max-width:60%">Producto en mal estado (lata abollada)</strong></div>
                    <div class="op-summary-row"><span>Aprobador</span><strong id="devDetApr">—</strong></div>
                    <div class="op-summary-row"><span>Ejecutor</span><strong id="devDetEje">—</strong></div>
                </div>
                <label>Comentario de revisión <textarea rows="3" placeholder="Motivo de aprobación/rechazo (mock)"></textarea></label>
                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px">
                    <button type="button" class="btn-sm primary" disabled>Aprobar (checker)</button>
                    <button type="button" class="btn-sm danger" disabled>Rechazar</button>
                    <button type="button" class="btn-sm warn" disabled>Ejecutar devolución</button>
                </div>
                <p class="op-muted" style="margin-top:12px">Ejecutar: registra egreso en caja, anula/ajusta venta y devuelve stock (referencia de flujo).</p>
            </div>
        </div>
    </div>
</section>
</div>
@endsection
