@extends($commercialPreview ? 'layouts.commercial-preview' : 'layouts.panel')
@section('title', 'Catálogo de productos')
@section('content')
<div class="mn-module" data-module="catalogo-productos" data-commercial-theme="{{ $commercialTheme }}">
@include('panel.commercial.preview-notice')
<div class="page-heading">
    <div>
        <span class="eyebrow">CATÁLOGO E INVENTARIO</span>
        <h1>Catálogo de productos</h1>
        <p>Administra categorías, unidades, proveedores, productos, presentaciones y control de stock.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <button type="button" class="button secondary" data-open-mock="modal-producto">Nuevo producto</button>
        <button type="button" class="button" data-open-mock="modal-presentacion">Nueva presentación</button>
    </div>
</div>

<div class="catalog-kpis">
    <article class="catalog-kpi"><div><span class="catalog-kpi-label">Productos activos</span><strong class="catalog-kpi-value">142</strong></div><span class="catalog-kpi-icon">PRD</span></article>
    <article class="catalog-kpi"><div><span class="catalog-kpi-label">Categorías</span><strong class="catalog-kpi-value">8</strong></div><span class="catalog-kpi-icon">CAT</span></article>
    <article class="catalog-kpi"><div><span class="catalog-kpi-label">Proveedores</span><strong class="catalog-kpi-value">12</strong></div><span class="catalog-kpi-icon">PRO</span></article>
    <article class="catalog-kpi"><div><span class="catalog-kpi-label">Alertas de stock</span><strong class="catalog-kpi-value">2</strong></div><span class="catalog-kpi-icon warm">!</span></article>
</div>

<div class="catalog-tabs" role="tablist" aria-label="Secciones del catálogo">
    <button type="button" class="catalog-tab is-active" role="tab" aria-selected="true" data-catalog-tab="categorias">Categorías y unidades</button>
    <button type="button" class="catalog-tab" role="tab" aria-selected="false" data-catalog-tab="proveedores">Proveedores</button>
    <button type="button" class="catalog-tab" role="tab" aria-selected="false" data-catalog-tab="productos">Productos y presentaciones</button>
    <button type="button" class="catalog-tab" role="tab" aria-selected="false" data-catalog-tab="stock">Stock y kardex</button>
</div>

<section id="tab-categorias" class="catalog-panel is-active" role="tabpanel">
    <div class="catalog-split">
        <article data-demo-filter class="card" style="margin:0">
            <div class="catalog-section-head">
                <div><h2>Categorías</h2><p>Familias para organizar el catálogo de productos.</p></div>
                <button type="button" class="button secondary" data-open-mock="modal-categoria">Nueva categoría</button>
            </div>
            <div class="catalog-toolbar">
                <div class="catalog-toolbar-left"><label>Buscar<input type="search" data-filter-column="any" placeholder="Nombre o abreviatura"></label></div>
                <div class="catalog-toolbar-right"><label>Estado<select data-filter-column="3"><option value="">Todos</option><option value="Activo">Activos</option><option value="Inactivo">Inactivos</option></select></label></div>
            </div>
            <div class="catalog-table-wrap">
                <table class="catalog-table">
                    <thead><tr><th>Nombre</th><th>Abreviatura</th><th class="num">Factor base</th><th>Estado</th><th class="actions">Acciones</th></tr></thead>
                    <tbody>
                        <tr><td><strong>Granos y Cereales</strong></td><td><span class="mono">GRN</span></td><td class="num">1.0000</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-categoria">Editar</button></td></tr>
                        <tr><td><strong>Aceites y Condimentos</strong></td><td><span class="mono">ACE</span></td><td class="num">1.0000</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-categoria">Editar</button></td></tr>
                        <tr><td><strong>Lácteos y Huevos</strong></td><td><span class="mono">LAC</span></td><td class="num">1.0000</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-categoria">Editar</button></td></tr>
                        <tr><td><strong>Bebidas y Refrescos</strong></td><td><span class="mono">BEB</span></td><td class="num">1.0000</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-categoria">Editar</button></td></tr>
                        <tr><td><strong>Limpieza del Hogar</strong></td><td><span class="mono">LIM</span></td><td class="num">1.0000</td><td><span class="pill-status off"><span class="dot"></span>Inactivo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-categoria">Editar</button></td></tr>
                    </tbody>
                </table>
            </div>
        </article>

        <article class="card" style="margin:0">
            <div class="catalog-section-head">
                <div><h2>Unidades de medida</h2><p>Base para conversiones y presentaciones.</p></div>
                <button type="button" class="button secondary" data-open-mock="modal-unidad">Nueva unidad</button>
            </div>
            <div class="catalog-table-wrap">
                <table class="catalog-table">
                    <thead><tr><th>Nombre</th><th>Abrev.</th><th class="num">Factor</th><th>Estado</th><th class="actions">Acción</th></tr></thead>
                    <tbody>
                        <tr><td><strong>Unidad</strong></td><td><span class="mono">UND</span></td><td class="num">1.0000</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-unidad">Editar</button></td></tr>
                        <tr><td><strong>Kilogramo</strong></td><td><span class="mono">KG</span></td><td class="num">1.0000</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-unidad">Editar</button></td></tr>
                        <tr><td><strong>Gramo</strong></td><td><span class="mono">GR</span></td><td class="num">0.0010</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-unidad">Editar</button></td></tr>
                        <tr><td><strong>Litro</strong></td><td><span class="mono">LT</span></td><td class="num">1.0000</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-unidad">Editar</button></td></tr>
                        <tr><td><strong>Saco (50 kg)</strong></td><td><span class="mono">SCO</span></td><td class="num">50.0000</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-unidad">Editar</button></td></tr>
                    </tbody>
                </table>
            </div>
        </article>
    </div>
</section>
<section id="tab-proveedores" class="catalog-panel" role="tabpanel">
    <article data-demo-filter class="card" style="margin:0">
        <div class="catalog-section-head">
            <div><h2>Proveedores</h2><p>Directorio de distribuidores y mayoristas vinculados a compras y productos.</p></div>
            <button type="button" class="button secondary" data-open-mock="modal-proveedor">Nuevo proveedor</button>
        </div>
        <div class="catalog-toolbar">
            <div class="catalog-toolbar-left">
                <label>Buscar<input type="search" data-filter-column="any" placeholder="RUC, razón social o contacto"></label>
            </div>
            <div class="catalog-toolbar-right">
                <label>Estado<select data-filter-column="5"><option value="">Todos</option><option value="Activo">Activos</option><option value="Inactivo">Inactivos</option></select></label>
                <button type="button" class="button secondary" data-filter-apply>Filtrar</button>
            </div>
        </div>
        <div class="catalog-table-wrap">
            <table class="catalog-table">
                <thead><tr><th>RUC</th><th>Razón social</th><th>Contacto</th><th>Teléfono</th><th>Correo</th><th>Estado</th><th class="actions">Acciones</th></tr></thead>
                <tbody>
                    <tr><td><span class="mono">20481928371</span></td><td><strong>Distribuidora San Marcos S.A.C.</strong></td><td>Carlos Paredes</td><td>0984512301</td><td>ventas@sanmarcos.com</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-proveedor">Editar</button></td></tr>
                    <tr><td><span class="mono">1792045123001</span></td><td><strong>Lácteos del Valle Cía. Ltda.</strong></td><td>Lucía Zambrano</td><td>0991234876</td><td>pedidos@lacteosvalle.ec</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-proveedor">Editar</button></td></tr>
                    <tr><td><span class="mono">0991458721001</span></td><td><strong>Alicorp Mayorista Centro</strong></td><td>Jorge Mendoza</td><td>0978823190</td><td>jmendoza@alicorp.com</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-proveedor">Editar</button></td></tr>
                    <tr><td><span class="mono">1790081234001</span></td><td><strong>Embotelladora del Sur</strong></td><td>Ana Torres</td><td>0963341209</td><td>atorres@embotelladorasur.com</td><td><span class="pill-status off"><span class="dot"></span>Inactivo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-proveedor">Editar</button></td></tr>
                </tbody>
            </table>
        </div>
    </article>
</section>

<section id="tab-productos" class="catalog-panel" role="tabpanel">
    <article data-demo-filter class="card" style="margin-bottom:20px">
        <div class="catalog-section-head">
            <div><h2>Productos</h2><p>Catálogo general con categoría, unidad, proveedor y precios base.</p></div>
            <button type="button" class="button secondary" data-open-mock="modal-producto">Nuevo producto</button>
        </div>
        <div class="catalog-toolbar">
            <div class="catalog-toolbar-left">
                <label>Buscar<input type="search" data-filter-column="any" placeholder="Código de barras o nombre"></label>
                <label>Categoría<select data-filter-column="2"><option value="">Todas</option><option>Granos y Cereales</option><option>Aceites y Condimentos</option><option>Lácteos y Huevos</option></select></label>
            </div>
            <div class="catalog-toolbar-right"><button type="button" class="button secondary" data-filter-apply>Buscar</button></div>
        </div>
        <div class="catalog-table-wrap">
            <table class="catalog-table">
                <thead><tr><th>Código</th><th>Producto</th><th>Categoría</th><th>Unidad</th><th>Proveedor</th><th class="num">P. compra</th><th class="num">P. venta</th><th>Estado</th><th class="actions">Acciones</th></tr></thead>
                <tbody>
                    <tr><td><span class="mono">7750101001234</span></td><td><strong>Arroz Costeño Extra 1 kg</strong></td><td>Granos y Cereales</td><td>KG</td><td>Dist. San Marcos</td><td class="num">Bs 1.45</td><td class="num">Bs 1.85</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm primary" data-open-product="Arroz Costeño Extra 1 kg">Ver detalle</button> <button type="button" class="btn-sm" data-open-mock="modal-producto">Editar</button></td></tr>
                    <tr><td><span class="mono">7750202004512</span></td><td><strong>Aceite Vegetal Primor 1 L</strong></td><td>Aceites y Condimentos</td><td>LT</td><td>Alicorp Mayorista</td><td class="num">Bs 2.70</td><td class="num">Bs 3.40</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm primary" data-open-product="Aceite Vegetal Primor 1 L">Ver detalle</button> <button type="button" class="btn-sm" data-open-mock="modal-producto">Editar</button></td></tr>
                    <tr><td><span class="mono">7750303008891</span></td><td><strong>Leche Evaporada Gloria 400 g</strong></td><td>Lácteos y Huevos</td><td>UND</td><td>Lácteos del Valle</td><td class="num">Bs 1.05</td><td class="num">Bs 1.35</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm primary" data-open-product="Leche Evaporada Gloria 400 g">Ver detalle</button> <button type="button" class="btn-sm" data-open-mock="modal-producto">Editar</button></td></tr>
                    <tr><td><span class="mono">7750404002109</span></td><td><strong>Gaseosa Inca Kola 1.5 L</strong></td><td>Bebidas y Refrescos</td><td>UND</td><td>Embotelladora del Sur</td><td class="num">Bs 1.60</td><td class="num">Bs 2.10</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm primary" data-open-product="Gaseosa Inca Kola 1.5 L">Ver detalle</button> <button type="button" class="btn-sm" data-open-mock="modal-producto">Editar</button></td></tr>
                </tbody>
            </table>
        </div>
    </article>

    <article class="card" style="margin:0">
        <div class="catalog-section-head">
            <div><h2>Presentaciones</h2><p id="presentaciones-subtitle">Formatos de venta por producto (unidad, paquete, saco).</p></div>
            <button type="button" class="button secondary" data-open-mock="modal-presentacion">Nueva presentación</button>
        </div>
        <div class="catalog-toolbar">
            <div class="catalog-toolbar-left">
                <label>Producto<select id="presentacion-product-filter"><option value="">Todos los productos</option><option>Arroz Costeño Extra 1 kg</option><option>Leche Evaporada Gloria 400 g</option><option>Aceite Vegetal Primor 1 L</option></select></label>
            </div>
        </div>
        <div class="catalog-table-wrap">
            <table class="catalog-table">
                <thead><tr><th>Producto</th><th>Presentación</th><th class="num">Factor</th><th>Modo</th><th class="num">Precio</th><th class="num">Umbral</th><th class="num">Descuento</th><th>Estado</th><th class="actions">Acción</th></tr></thead>
                <tbody>
                    <tr data-product-row="Arroz Costeño Extra 1 kg"><td><strong>Arroz Costeño Extra 1 kg</strong></td><td>Bolsa 1 kg</td><td class="num">1.00</td><td>Minorista</td><td class="num">Bs 1.85</td><td class="num">1</td><td class="num">0%</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-presentacion">Editar</button></td></tr>
                    <tr data-product-row="Arroz Costeño Extra 1 kg"><td><strong>Arroz Costeño Extra 1 kg</strong></td><td>Saco 50 kg</td><td class="num">50.00</td><td>Mayorista</td><td class="num">Bs 82.50</td><td class="num">1</td><td class="num">10.8%</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-presentacion">Editar</button></td></tr>
                    <tr data-product-row="Leche Evaporada Gloria 400 g"><td><strong>Leche Evaporada Gloria 400 g</strong></td><td>Sixpack (6 latas)</td><td class="num">6.00</td><td>Paquete</td><td class="num">Bs 7.60</td><td class="num">1</td><td class="num">6.2%</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-presentacion">Editar</button></td></tr>
                    <tr data-product-row="Aceite Vegetal Primor 1 L"><td><strong>Aceite Vegetal Primor 1 L</strong></td><td>Botella 1 L</td><td class="num">1.00</td><td>Minorista</td><td class="num">Bs 3.40</td><td class="num">1</td><td class="num">0%</td><td><span class="pill-status"><span class="dot"></span>Activo</span></td><td class="actions"><button type="button" class="btn-sm" data-open-mock="modal-presentacion">Editar</button></td></tr>
                </tbody>
            </table>
        </div>
    </article>
</section>
<section id="tab-stock" class="catalog-panel" role="tabpanel">
    <div class="catalog-note">
        <span class="catalog-note-icon">!</span>
        <div><strong>2 productos requieren atención</strong><p>Aceite Vegetal Primor 1 L tiene stock bajo (6.000 disponible) y Azúcar Rubia Cartavio 1 kg está en nivel crítico (4.000 disponible).</p></div>
    </div>

    <article data-demo-filter class="card" style="margin-bottom:20px">
        <div class="catalog-section-head">
            <div><h2>Stock actual</h2><p>Existencias disponibles y reservadas por producto y sucursal.</p></div>
            <button type="button" class="button secondary" data-catalog-go="kardex">Ver kardex</button>
        </div>
        <div class="catalog-toolbar">
            <div class="catalog-toolbar-left"><label>Buscar producto<input type="search" data-filter-column="any" placeholder="Nombre o código"></label></div>
            <div class="catalog-toolbar-right"><label>Sucursal<select data-filter-column="1"><option>Sucursal Principal</option><option value="">Todas</option></select></label></div>
        </div>
        <div class="catalog-table-wrap">
            <table class="catalog-table">
                <thead><tr><th>Producto</th><th>Sucursal</th><th class="num">Disponible</th><th class="num">Reservado</th><th>Estado</th><th>Última actualización</th></tr></thead>
                <tbody>
                    <tr><td><strong>Arroz Costeño Extra 1 kg</strong></td><td>Sucursal Principal</td><td class="num">84.000</td><td class="num">10.000</td><td><span class="pill-status"><span class="dot"></span>Óptimo</span></td><td><span class="mono">08/12/2026 10:42</span></td></tr>
                    <tr class="stock-low"><td><strong>Aceite Vegetal Primor 1 L</strong></td><td>Sucursal Principal</td><td class="num"><strong>6.000</strong></td><td class="num">2.000</td><td><span class="pill-status warn"><span class="dot"></span>Stock bajo</span></td><td><span class="mono">08/12/2026 11:15</span></td></tr>
                    <tr><td><strong>Leche Evaporada Gloria 400 g</strong></td><td>Sucursal Principal</td><td class="num">120.000</td><td class="num">12.000</td><td><span class="pill-status"><span class="dot"></span>Óptimo</span></td><td><span class="mono">08/12/2026 09:30</span></td></tr>
                    <tr class="stock-critical"><td><strong>Azúcar Rubia Cartavio 1 kg</strong></td><td>Sucursal Principal</td><td class="num"><strong>4.000</strong></td><td class="num">0.000</td><td><span class="pill-status danger"><span class="dot"></span>Crítico</span></td><td><span class="mono">08/12/2026 11:40</span></td></tr>
                </tbody>
            </table>
        </div>
    </article>

    <article class="card">
        <div class="catalog-section-head">
            <div><h2>Existencias por lote</h2><p>Ejemplo de saldos físicos y fechas de vencimiento.</p></div>
        </div>
        <div class="catalog-table-wrap">
            <table class="catalog-table">
                <thead><tr><th>Producto</th><th>Lote</th><th>Sucursal de ejemplo</th><th>Vencimiento</th><th class="num">Saldo físico</th><th>Estado</th></tr></thead>
                <tbody>
                    <tr><td>Leche Evaporada Gloria 400 g</td><td class="mono">LE-2026-12</td><td>Sucursal Principal</td><td>31/05/2027</td><td class="num">72.000</td><td><span class="pill-status">Habilitado</span></td></tr>
                    <tr><td>Arroz Costeño Extra 1 kg</td><td class="mono">AR-2026-12</td><td>Sucursal Principal</td><td>—</td><td class="num">84.000</td><td><span class="pill-status">Habilitado</span></td></tr>
                </tbody>
            </table>
        </div>
    </article>
    <article class="card" id="kardex-panel" data-demo-filter style="margin:0">
        <div class="catalog-section-head">
            <div><h2>Kardex / Movimiento de inventario</h2><p>Trazabilidad de entradas, salidas y ajustes por producto.</p></div>
        </div>
        <div class="kardex-filters">
            <label>Producto<select data-filter-column="1"><option value="">Todos los productos</option><option>Arroz Costeño Extra 1 kg</option><option>Aceite Vegetal Primor 1 L</option></select></label>
            <label>Fecha<input type="date" data-filter-column="0" value="2026-12-08"></label>
            <label>Tipo de movimiento<select data-filter-column="2"><option value="">Todos</option><option>Entrada</option><option>Salida</option><option>Ajuste</option></select></label>
            <button type="button" class="button" data-filter-apply>Aplicar filtros</button>
        </div>
        <div class="catalog-table-wrap">
            <table class="catalog-table">
                <thead><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th class="num">Cantidad</th><th class="num">Saldo ant.</th><th class="num">Saldo post.</th><th>Referencia</th><th>Motivo</th></tr></thead>
                <tbody>
                    <tr><td><span class="mono">08/12/2026 08:15</span></td><td><strong>Arroz Costeño Extra 1 kg</strong></td><td><span class="mov in">Entrada</span></td><td class="num delta-pos">+50.000</td><td class="num">38.000</td><td class="num">88.000</td><td><span class="mono">ENT-00412</span></td><td>Compra a proveedor</td></tr>
                    <tr><td><span class="mono">08/12/2026 10:42</span></td><td><strong>Arroz Costeño Extra 1 kg</strong></td><td><span class="mov out">Salida</span></td><td class="num delta-neg">-4.000</td><td class="num">88.000</td><td class="num">84.000</td><td><span class="mono">TCK-00984</span></td><td>Venta en mostrador</td></tr>
                    <tr><td><span class="mono">08/12/2026 11:15</span></td><td><strong>Aceite Vegetal Primor 1 L</strong></td><td><span class="mov adj">Ajuste</span></td><td class="num delta-neg">-1.000</td><td class="num">7.000</td><td class="num">6.000</td><td><span class="mono">AJ-00019</span></td><td>Botella dañada en percha</td></tr>
                    <tr><td><span class="mono">08/12/2026 11:40</span></td><td><strong>Azúcar Rubia Cartavio 1 kg</strong></td><td><span class="mov out">Salida</span></td><td class="num delta-neg">-2.000</td><td class="num">6.000</td><td class="num">4.000</td><td><span class="mono">TCK-00991</span></td><td>Venta en mostrador</td></tr>
                </tbody>
            </table>
        </div>
    </article>
</section>

<div class="modal-mock" id="modal-categoria" hidden>
    <div class="modal-mock-head"><h3>Maqueta: registrar / editar categoría</h3><button type="button" class="btn-sm" data-close-mock>Cerrar</button></div>
    <div class="modal-mock-body"><div class="modal-mock-grid">
        <label>Nombre<input type="text" placeholder="Ej. Abarrotes secos"></label>
        <label>Abreviatura<input type="text" placeholder="ABR"></label>
        <label>Factor base<input type="number" step="0.0001" value="1.0000"></label>
        <label>Estado<select><option>Activo</option><option>Inactivo</option></select></label>
    </div></div>
    <div class="modal-mock-foot"><button type="button" class="button secondary" data-close-mock>Cancelar</button><button type="button" class="button" disabled>Guardar categoría</button></div>
</div>

<div class="modal-mock" id="modal-unidad" hidden>
    <div class="modal-mock-head"><h3>Maqueta: registrar / editar unidad de medida</h3><button type="button" class="btn-sm" data-close-mock>Cerrar</button></div>
    <div class="modal-mock-body"><div class="modal-mock-grid">
        <label>Nombre<input type="text" placeholder="Ej. Caja (24 unidades)"></label>
        <label>Abreviatura<input type="text" placeholder="CJA"></label>
        <label>Factor base<input type="number" step="0.0001" value="1.0000"><small class="hint">Cantidad equivalente en la unidad base.</small></label>
        <label>Estado<select><option>Activo</option><option>Inactivo</option></select></label>
    </div></div>
    <div class="modal-mock-foot"><button type="button" class="button secondary" data-close-mock>Cancelar</button><button type="button" class="button" disabled>Guardar unidad</button></div>
</div>

<div class="modal-mock" id="modal-proveedor" hidden>
    <div class="modal-mock-head"><h3>Maqueta: registrar / editar proveedor</h3><button type="button" class="btn-sm" data-close-mock>Cerrar</button></div>
    <div class="modal-mock-body"><div class="modal-mock-grid">
        <label>RUC<input type="text" placeholder="1792045123001"></label>
        <label>Estado<select><option>Activo</option><option>Inactivo</option></select></label>
        <label class="full">Razón social<input type="text" placeholder="Distribuidora San Marcos S.A.C."></label>
        <label>Nombre de contacto<input type="text" placeholder="Carlos Paredes"></label>
        <label>Teléfono<input type="text" placeholder="0984512301"></label>
        <label>Correo electrónico<input type="email" placeholder="ventas@proveedor.com"></label>
        <label>Dirección<input type="text" placeholder="Av. Industrial 412"></label>
    </div></div>
    <div class="modal-mock-foot"><button type="button" class="button secondary" data-close-mock>Cancelar</button><button type="button" class="button" disabled>Guardar proveedor</button></div>
</div>

<div class="modal-mock" id="modal-producto" hidden>
    <div class="modal-mock-head"><h3>Maqueta: registrar / editar producto</h3><button type="button" class="btn-sm" data-close-mock>Cerrar</button></div>
    <div class="modal-mock-body"><div class="modal-mock-grid">
        <label>Código de barras<input type="text" placeholder="7750101001234"></label>
        <label>Categoría<select><option>Granos y Cereales</option><option>Aceites y Condimentos</option><option>Lácteos y Huevos</option></select></label>
        <label class="full">Nombre del producto<input type="text" placeholder="Arroz Costeño Extra 1 kg"></label>
        <label>Unidad de medida<select><option>KG — Kilogramo</option><option>UND — Unidad</option><option>LT — Litro</option></select></label>
        <label>Proveedor preferente<select><option>Distribuidora San Marcos S.A.C.</option><option>Alicorp Mayorista Centro</option></select></label>
        <label>Precio compra<input type="number" step="0.01" value="0.00"></label>
        <label>Precio venta<input type="number" step="0.01" value="0.00"></label>
        <label>IVA<select><option>0%</option><option>12%</option><option>15%</option></select></label>
        <label>Estado<select><option>Activo</option><option>Inactivo</option></select></label>
    </div></div>
    <div class="modal-mock-foot"><button type="button" class="button secondary" data-close-mock>Cancelar</button><button type="button" class="button" disabled>Guardar producto</button></div>
</div>

<div class="modal-mock" id="modal-presentacion" hidden>
    <div class="modal-mock-head"><h3>Maqueta: registrar / editar presentación</h3><button type="button" class="btn-sm" data-close-mock>Cerrar</button></div>
    <div class="modal-mock-body"><div class="modal-mock-grid">
        <label class="full">Producto<select><option>Arroz Costeño Extra 1 kg</option><option>Leche Evaporada Gloria 400 g</option><option>Aceite Vegetal Primor 1 L</option></select></label>
        <label>Nombre de presentación<input type="text" placeholder="Saco 50 kg"></label>
        <label>Modo<select><option>Minorista</option><option>Paquete</option><option>Mayorista</option></select></label>
        <label>Factor<input type="number" step="0.01" value="1.00"></label>
        <label>Precio<input type="number" step="0.01" value="0.00"></label>
        <label>Umbral<input type="number" step="1" value="1"></label>
        <label>Descuento (%)<input type="number" step="0.1" value="0.0"></label>
    </div></div>
    <div class="modal-mock-foot"><button type="button" class="button secondary" data-close-mock>Cancelar</button><button type="button" class="button" disabled>Guardar presentación</button></div>
</div>
</div>
@endsection

