<section class="op-panel{{ ($operacionTabActiva ?? '') === 'pos' ? ' is-active' : '' }}" id="op-panel-pos" data-op-panel="pos" data-pos-real data-url-comprobante="{{ route('pos.ventas.comprobante', 0) }}">
    <div class="op-split">
        <section class="op-card" aria-labelledby="pos-operativo-titulo">
            <div class="op-card-head">
                <div>
                    <h2 id="pos-operativo-titulo">Punto de venta</h2>
                    @if($sucursalPos)<p>{{ $sucursalPos->nombre }}</p>@endif
                </div>
                @if($cajaPos)<span class="pill-status"><span class="dot"></span>Caja abierta #{{ $cajaPos->id_sesion }}</span>@endif
            </div>
            @if($sucursalPos)
                <form class="op-toolbar" method="GET" action="{{ route('pos.codigo') }}" id="posScan">
                    <div class="op-toolbar-left">
                        <label for="posScanCode">Código de barras
                            <input id="posScanCode" name="codigo" maxlength="50" required autocomplete="off"
                                   autocapitalize="off" spellcheck="false" placeholder="Escanea o escribe el código">
                        </label>
                        <button class="btn-sm primary" type="submit">Agregar por código</button>
                    </div>
                    <p class="op-muted" id="posScanStatus" role="status"></p>
                </form>
                <form class="op-toolbar" action="{{ route('pos.productos') }}" method="GET" data-pos-buscar>
                    <label>Buscar por nombre<input type="search" name="q" minlength="2" maxlength="80" required autocomplete="off"></label>
                    <button class="btn-sm" type="submit">Buscar productos</button>
                </form>
                <p data-pos-busqueda-estado role="status"></p>
                <ul class="actions" data-pos-resultados aria-label="Productos vendibles"></ul>
            @else
                <div class="op-card-body"><p>Selecciona una sucursal activa para consultar productos.</p></div>
            @endif
        </section>

        <section class="op-card" aria-labelledby="pos-carrito-titulo">
            <div class="op-card-head">
                <h2 id="pos-carrito-titulo">Carrito</h2>
                <button class="btn-sm" type="button" id="posClear">Vaciar</button>
            </div>
            <div class="op-table-wrap" tabindex="0" role="region" aria-label="Artículos del carrito">
                <table class="op-table">
                    <thead><tr><th scope="col">Producto</th><th scope="col" class="num">Cantidad</th><th scope="col" class="num">Precio estimado</th><th scope="col" class="num">Importe estimado</th><th scope="col">Acción</th></tr></thead>
                    <tbody id="posCartBody"></tbody>
                </table>
            </div>
            <div class="op-card-body">
                <div class="op-summary">
                    <div class="op-summary-row"><span>Estimado</span><strong id="posTotal">Bs 0.00</strong></div>
                    <div class="op-summary-row total" data-pos-cotizacion hidden><span>Total confirmado</span><strong></strong></div>
                </div>
                @if($cajaPos && $formasDePagoPos->isNotEmpty())
                    <form method="POST" action="{{ route('pos.ventas.registrar') }}" data-pos-cobro
                          data-cotizar="{{ route('pos.ventas.cotizar') }}"
                          data-sesion="{{ $cajaPos->id_sesion }}" data-sucursal="{{ $sucursalPos->id }}"
                          data-usuario="{{ auth()->id() }}">
                        @csrf
                        <div class="form-grid">
                            <label>Forma de pago
                                <select name="forma" required>
                                    @foreach($formasDePagoPos as $forma)
                                        <option value="{{ $forma->id_forma_pago }}" data-cambio="{{ $forma->es_efectivo && $forma->requiere_cambio ? '1' : '0' }}">{{ $forma->nombre }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label data-pos-efectivo hidden>Monto recibido (Bs)
                                <input name="recibido" type="number" min="0.01" step="0.01" max="9999999999.99" inputmode="decimal">
                            </label>
                        </div>
                        <div class="form-actions">
                            <button class="button secondary" type="button" data-pos-confirmar-total disabled>Confirmar total</button>
                            <button class="button" type="submit" disabled>Cobrar / Registrar venta</button>
                        </div>
                    </form>
                    <p class="op-muted" data-pos-estado role="status"></p>
                    <p data-pos-ticket role="status" hidden></p>
                    <a class="button secondary" data-pos-comprobante hidden>Ver comprobante</a>
                @elseif($cajaPos)
                    <p class="notice">Activa una forma de pago para registrar ventas.</p>
                @elseif($puedeCobrarPos)
                    <p class="notice">Abre una caja en esta sucursal para cobrar.</p>
                    @can('module', ['caja'])
                        <a class="button secondary" href="{{ route('caja.index') }}">Ir a Caja</a>
                    @endcan
                @elseif($sucursalPos)
                    <p class="notice">Tu rol permite consultar el carrito. Para cobrar necesitas permiso de venta.</p>
                @endif
            </div>
        </section>
    </div>
</section>
