@extends($commercialPreview ? 'layouts.commercial-preview' : 'layouts.panel')
@section('title', 'Abastecimiento')
@section('content')
<div class="mn-module" data-module="abastecimiento" data-commercial-theme="{{ $commercialTheme }}">
@include('panel.commercial.preview-notice')
<div class="page-heading">
    <div>
        <span class="eyebrow">ABASTECIMIENTO</span>
        <h1>Compras y entradas de inventario</h1>
        <p>Registra compras a proveedores y controla la recepción física de mercadería en bodega.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <button type="button" class="button secondary" data-ab-main="entradas" id="btn-ir-entradas">Ver entradas</button>
        <button type="button" class="button" data-ab-main="compras" data-ab-compra="nueva">Registrar compra</button>
    </div>
</div>

<div class="ab-kpis">
    <article class="ab-kpi"><div><span class="ab-kpi-label">Compras del mes</span><strong class="ab-kpi-value">12</strong></div><span class="ab-kpi-icon">CMP</span></article>
    <article class="ab-kpi"><div><span class="ab-kpi-label">Pendientes de recepción</span><strong class="ab-kpi-value">2</strong></div><span class="ab-kpi-icon warm">!</span></article>
    <article class="ab-kpi"><div><span class="ab-kpi-label">Entradas registradas</span><strong class="ab-kpi-value">9</strong></div><span class="ab-kpi-icon">ENT</span></article>
    <article class="ab-kpi"><div><span class="ab-kpi-label">Total comprado (mes)</span><strong class="ab-kpi-value">Bs 3,240</strong></div><span class="ab-kpi-icon">$</span></article>
</div>

<div class="ab-tabs" role="tablist" aria-label="Secciones de abastecimiento">
    <button type="button" class="ab-tab is-active" role="tab" aria-selected="true" data-ab-main="compras">Compras y detalle</button>
    <button type="button" class="ab-tab" role="tab" aria-selected="false" data-ab-main="entradas">Entradas de inventario</button>
</div>
<section id="ab-main-compras" class="ab-panel is-active" role="tabpanel">
    <div class="ab-subtabs" role="tablist" aria-label="Vistas de compras">
        <button type="button" class="ab-subtab is-active" data-ab-compra="nueva">Registrar compra y detalle</button>
        <button type="button" class="ab-subtab" data-ab-compra="lista">Compras registradas</button>
    </div>

    <div id="ab-compra-nueva" class="ab-subpanel is-active">
        <article class="ab-card">
            <div class="ab-card-head">
                <div><h2>Datos generales de la compra</h2><p>Cabecera del documento de compra (`compra`).</p></div>
                <span class="ab-muted">Sucursal: Sucursal Principal</span>
            </div>
            <div class="ab-card-body">
                <div class="ab-grid">
                    <label class="span-2">Proveedor
                        <select><option>Distribuidora San Marcos S.A.C.</option><option>Alicorp Mayorista Centro</option><option>Lácteos del Valle Cía. Ltda.</option><option>Embotelladora del Sur</option></select>
                    </label>
                    <label>Número de documento<input type="text" value="FAC-001-04892" class="mono"></label>
                    <label>Fecha<input type="date" value="2026-12-08"></label>
                    <label>Estado
                        <select><option value="pendiente">Pendiente</option><option value="recibida" selected>Recibida</option><option value="cancelada">Cancelada</option></select>
                    </label>
                    <label class="span-3">Observación (opcional)<input type="text" placeholder="Nota general de la compra"></label>
                </div>
            </div>
        </article>

        <article class="ab-card">
            <div class="ab-card-head">
                <div><h2>Agregar producto al detalle</h2><p>Línea de compra (`compra_detalle`). La cantidad base y el costo base se calculan por factor.</p></div>
            </div>
            <div class="ab-card-body">
                <div class="ab-grid">
                    <label class="span-2">Producto
                        <select id="cmp-prod"><option>Arroz Costeño Extra 1 kg</option><option>Aceite Vegetal Primor 1 L</option><option>Leche Evaporada Gloria 400 g</option><option>Gaseosa Inca Kola 1.5 L</option></select>
                    </label>
                    <label>Presentación
                        <select id="cmp-pres"><option value="50">Saco 50 kg (Factor 50)</option><option value="1">Bolsa 1 kg (Factor 1)</option><option value="24">Caja 24 und (Factor 24)</option><option value="6">Sixpack 6 und (Factor 6)</option></select>
                    </label>
                    <label>Cantidad<input id="cmp-cant" type="number" min="1" step="0.001" value="2"></label>
                    <label>Factor<input id="cmp-factor" type="number" value="50" readonly></label>
                    <label>Cantidad base<input id="cmp-base" type="number" value="100.000" readonly></label>
                    <label>Costo unitario (Bs)<input id="cmp-costo" type="number" min="0" step="0.01" value="68.50"></label>
                    <label>Costo base (Bs)<input id="cmp-costobase" type="number" value="1.3700" readonly></label>
                    <label class="span-3">Descripción / observación de línea<input type="text" placeholder="Ej. Lote diciembre 2026"></label>
                    <div style="display:flex;align-items:flex-end"><button type="button" class="button" style="width:100%" id="cmp-add-line">Agregar línea</button></div>
                </div>
            </div>
        </article>

        <article class="ab-card">
            <div class="ab-card-head">
                <div><h2>Detalle de la compra</h2><p>Productos agregados antes de guardar la compra.</p></div>
                <span class="ab-muted" id="cmp-line-count">2 líneas</span>
            </div>
            <div class="ab-table-wrap">
                <table class="ab-table">
                    <thead><tr><th>Producto</th><th>Presentación</th><th class="num">Cantidad</th><th class="num">Factor</th><th class="num">Cant. base</th><th class="num">Costo unit.</th><th class="num">Costo base</th><th>Descripción</th><th class="num">Subtotal</th><th class="actions">Acción</th></tr></thead>
                    <tbody id="cmp-lines-body">
                        <tr><td><strong>Arroz Costeño Extra 1 kg</strong></td><td>Saco 50 kg</td><td class="num">2.000</td><td class="num">50.00</td><td class="num">100.000</td><td class="num">Bs 68.50</td><td class="num">Bs 1.3700</td><td>Lote 12-2026</td><td class="num"><strong>Bs 137.00</strong></td><td class="actions"><button type="button" class="btn-sm" data-remove-line>Quitar</button></td></tr>
                        <tr><td><strong>Leche Evaporada Gloria 400 g</strong></td><td>Caja 24 latas</td><td class="num">3.000</td><td class="num">24.00</td><td class="num">72.000</td><td class="num">Bs 24.00</td><td class="num">Bs 1.0000</td><td>Reposición semanal</td><td class="num"><strong>Bs 72.00</strong></td><td class="actions"><button type="button" class="btn-sm" data-remove-line>Quitar</button></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="ab-total-bar">
                <div><span class="ab-total-label">Total de la compra</span><div class="ab-muted">Se recalcula según las líneas agregadas.</div></div>
                <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
                    <strong class="ab-total-value" id="cmp-total">Bs 209.00</strong>
                    <button type="button" class="button" disabled>Guardar compra</button>
                </div>
            </div>
        </article>
    </div>

    <div id="ab-compra-lista" class="ab-subpanel">
        <article class="ab-card" style="margin-bottom:0">
            <div class="ab-card-head">
                <div><h2>Compras registradas</h2><p>Historial de compras (`compra`) con acceso al detalle.</p></div>
            </div>
            <div class="ab-toolbar">
                <div class="ab-toolbar-left">
                    <label>Buscar<input type="search" data-filter-column="any" placeholder="Proveedor o documento"></label>
                    <label>Estado<select data-filter-column="3"><option value="">Todos</option><option>Recibida</option><option>Pendiente</option><option>Cancelada</option></select></label>
                </div>
                <div class="ab-toolbar-right"><button type="button" class="button secondary" data-filter-apply>Filtrar</button></div>
            </div>
            <div class="ab-table-wrap">
                <table class="ab-table">
                    <thead><tr><th>Proveedor</th><th>Documento</th><th>Fecha</th><th>Estado</th><th class="num">Total</th><th class="actions">Acciones</th></tr></thead>
                    <tbody>
                        <tr><td><strong>Distribuidora San Marcos S.A.C.</strong></td><td><span class="mono">FAC-001-04892</span></td><td><span class="mono">08/12/2026 08:10</span></td><td><span class="pill-status"><span class="dot"></span>Recibida</span></td><td class="num"><strong>Bs 209.00</strong></td><td class="actions"><button type="button" class="btn-sm primary" data-view-compra="FAC-001-04892">Ver detalle</button></td></tr>
                        <tr><td><strong>Alicorp Mayorista Centro</strong></td><td><span class="mono">FAC-002-01944</span></td><td><span class="mono">07/12/2026 16:40</span></td><td><span class="pill-status warn"><span class="dot"></span>Pendiente</span></td><td class="num"><strong>Bs 340.50</strong></td><td class="actions"><button type="button" class="btn-sm primary" data-view-compra="FAC-002-01944">Ver detalle</button></td></tr>
                        <tr><td><strong>Embotelladora del Sur</strong></td><td><span class="mono">FAC-008-00311</span></td><td><span class="mono">05/12/2026 11:20</span></td><td><span class="pill-status danger"><span class="dot"></span>Cancelada</span></td><td class="num"><strong>Bs 96.00</strong></td><td class="actions"><button type="button" class="btn-sm primary" data-view-compra="FAC-008-00311">Ver detalle</button></td></tr>
                    </tbody>
                </table>
            </div>
        </article>
    </div>
    <div id="compra-resumen" class="ab-card ab-card-body" tabindex="-1" hidden>
        <h3></h3>
        <p></p>
    </div>
</section>
<section id="ab-main-entradas" class="ab-panel" role="tabpanel">
    <article class="ab-card">
        <div class="ab-card-head">
            <div><h2>Registrar entrada de inventario</h2><p>Recepción física de mercadería (`entrada_inventario`). Puede vincularse a una compra.</p></div>
        </div>
        <div class="ab-card-body">
            <div class="ab-grid">
                <label class="span-2">Proveedor / compra asociada
                    <select><option>Alicorp Mayorista Centro (Compra pendiente FAC-002-01944)</option><option>Distribuidora San Marcos S.A.C. (FAC-001-04892)</option><option>Proveedor sin compra registrada</option></select>
                </label>
                <label>Número de documento<input type="text" value="ENT-00413" class="mono"></label>
                <label>Fecha de entrada<input type="date" value="2026-12-08"></label>
                <label>Estado<select><option selected>Registrada</option><option>Anulada</option></select></label>
                <label class="span-3">Observaciones<input type="text" placeholder="Notas de recepción en bodega..."></label>
                <label>Producto recibido
                    <select id="entry-product">
                        <option data-requires-lot data-requires-expiration>Leche evaporada</option>
                        <option data-requires-lot>Arroz en saco</option>
                        <option>Bolsa reutilizable</option>
                    </select>
                </label>
                <label>Lote<input id="entry-lot" type="text" placeholder="Ej. LE-2026-12" maxlength="80" required><small>Obligatorio</small></label>
                <label>Vencimiento<input id="entry-expiration" type="date" required><small>Obligatoria</small></label>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:20px;flex-wrap:wrap">
                <button type="reset" class="button secondary" disabled>Cancelar</button>
                <button type="button" class="button" disabled>Registrar entrada</button>
            </div>
        </div>
    </article>

    <article class="ab-card">
        <div class="ab-card-head">
            <div><h2>Entradas registradas</h2><p>Historial de ingresos físicos (`entrada_inventario`). Selecciona una fila para consultar su detalle.</p></div>
        </div>
        <div class="ab-table-wrap">
            <table class="ab-table">
                <thead><tr><th>Proveedor</th><th>Nro. documento</th><th>Fecha de entrada</th><th>Estado</th><th class="num">Total</th><th>Observaciones</th><th class="actions">Acciones</th></tr></thead>
                <tbody id="entrada-rows">
                    <tr class="ab-row-selected" data-entry="ENT-00412" data-entry-status="Registrada" data-entry-status-class="pill-status">
                        <td><strong>Distribuidora San Marcos S.A.C.</strong></td><td><span class="mono">ENT-00412</span></td><td><span class="mono">08/12/2026 08:15</span></td><td><span class="pill-status"><span class="dot"></span>Registrada</span></td><td class="num"><strong>Bs 209.00</strong></td><td>Recibido conforme en bodega</td><td class="actions"><button type="button" class="btn-sm primary" data-view-entry="ENT-00412">Consultar detalle</button></td>
                    </tr>
                    <tr data-entry="ENT-00411" data-entry-status="Registrada" data-entry-status-class="pill-status">
                        <td><strong>Lácteos del Valle Cía. Ltda.</strong></td><td><span class="mono">ENT-00411</span></td><td><span class="mono">06/12/2026 14:20</span></td><td><span class="pill-status"><span class="dot"></span>Registrada</span></td><td class="num"><strong>Bs 144.00</strong></td><td>Ingreso directo a cámara fría</td><td class="actions"><button type="button" class="btn-sm primary" data-view-entry="ENT-00411">Consultar detalle</button></td>
                    </tr>
                    <tr data-entry="ENT-00410" data-entry-status="Anulada" data-entry-status-class="pill-status danger">
                        <td><strong>Embotelladora del Sur</strong></td><td><span class="mono">ENT-00410</span></td><td><span class="mono">04/12/2026 09:50</span></td><td><span class="pill-status danger"><span class="dot"></span>Anulada</span></td><td class="num"><strong>Bs 96.00</strong></td><td>Error en factura del proveedor</td><td class="actions"><button type="button" class="btn-sm primary" data-view-entry="ENT-00410">Consultar detalle</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </article>

    <article class="ab-card" style="margin-bottom:0">
        <div class="ab-detail-head">
            <div>
                <h2 id="entry-detail-title">Detalle de entrada: ENT-00412</h2>
                <p class="ab-muted" style="margin-top:4px">Productos ingresados (`detalle_entrada_inventario`).</p>
            </div>
            <span id="entry-detail-status" class="pill-status"><span class="dot"></span>Registrada</span>
        </div>
        <div class="ab-table-wrap">
            <table class="ab-table">
                <thead><tr><th>Producto</th><th>Presentación</th><th class="num">Cantidad</th><th class="num">Factor</th><th class="num">Cantidad base</th><th class="num">Costo unitario</th><th class="num">Costo base</th><th class="num">Subtotal</th></tr></thead>
                <tbody id="entry-detail-body">
                    <tr><td><strong>Arroz Costeño Extra 1 kg</strong></td><td>Saco 50 kg</td><td class="num">2.000</td><td class="num">50.00</td><td class="num">100.000</td><td class="num">Bs 68.50</td><td class="num">Bs 1.3700</td><td class="num"><strong>Bs 137.00</strong></td></tr>
                    <tr><td><strong>Leche Evaporada Gloria 400 g</strong></td><td>Caja 24 latas</td><td class="num">3.000</td><td class="num">24.00</td><td class="num">72.000</td><td class="num">Bs 24.00</td><td class="num">Bs 1.0000</td><td class="num"><strong>Bs 72.00</strong></td></tr>
                </tbody>
            </table>
        </div>
    </article>
</section>
</div>
@endsection

