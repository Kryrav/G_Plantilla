<section class="op-panel{{ ($operacionTabActiva ?? '') === 'pos' ? ' is-active' : '' }}" id="op-panel-pos" data-op-panel="pos">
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
