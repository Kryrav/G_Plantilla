@php
    $claveRenglon = $compra ? 'id_detalle_compra' : 'id_presentacion';
    $valor = fn (string $campo) => is_scalar($valores[$campo] ?? null) ? (string) $valores[$campo] : '';
@endphp
<fieldset class="ab-line" data-ab-line>
    <legend>Renglón <span data-ab-number>{{ $indice + 1 }}</span></legend>
    <div class="ab-line-fields">
        <label class="ab-product">Producto y presentación
            <select name="lineas[{{ $indice }}][{{ $claveRenglon }}]" data-ab-field="{{ $claveRenglon }}" data-ab-product required>
                <option value="">Selecciona una presentación</option>
                @if($compra)
                    @foreach($pendientes as $detalle)
                        @if($presentacion = $presentaciones->get($detalle->id_producto_presentacion))
                            <option value="{{ $detalle->id_detalle_compra }}" @selected($valor($claveRenglon) === (string) $detalle->id_detalle_compra)
                                    data-factor="{{ $detalle->unidades_por_paquete }}" data-unidad="{{ $detalle->unidad_base }}"
                                    data-lote="{{ (int) $presentacion->requiere_lote }}" data-vencimiento="{{ (int) $presentacion->requiere_vencimiento }}"
                                    @if($puedeVerCostos) data-costo="{{ $detalle->costo_por_paquete }}" @endif
                                    data-pendiente="{{ $detalle->pendiente }}">
                                {{ $detalle->producto_nombre }} · {{ $detalle->presentacion_nombre }} · {{ $detalle->pendiente }} pendientes
                            </option>
                        @endif
                    @endforeach
                @else
                    @foreach($presentaciones as $presentacion)
                        <option value="{{ $presentacion->id }}" @selected($valor($claveRenglon) === (string) $presentacion->id)
                                data-factor="{{ $presentacion->unidades_por_presentacion }}" data-unidad="{{ $presentacion->unidad_base }}"
                                data-lote="{{ (int) $presentacion->requiere_lote }}" data-vencimiento="{{ (int) $presentacion->requiere_vencimiento }}">
                            {{ $presentacion->producto_nombre }} · {{ $presentacion->presentacion_nombre }}
                        </option>
                    @endforeach
                @endif
            </select>
            <small data-ab-product-info hidden></small>
        </label>
        <label>Cantidad de presentaciones
            <input type="number" min="0.001" step="0.001" max="999999999999.999" required
                   name="lineas[{{ $indice }}][cantidad]" data-ab-field="cantidad" value="{{ $valor('cantidad') }}">
        </label>
        @unless($compra)
            <label>Costo por presentación (Bs)
                <input type="number" min="0" step="0.01" max="9999999999.99" required
                       name="lineas[{{ $indice }}][costo]" data-ab-field="costo" value="{{ $valor('costo') }}">
            </label>
        @endunless
        @if($esRecepcion)
            <label>Lote <small data-ab-required="lote"></small>
                <input name="lineas[{{ $indice }}][lote]" data-ab-field="lote" value="{{ $valor('lote') }}" maxlength="50">
            </label>
            <label>Vencimiento <small data-ab-required="vencimiento"></small>
                <input type="date" min="{{ $hoy }}" name="lineas[{{ $indice }}][vencimiento]" data-ab-field="vencimiento" value="{{ $valor('vencimiento') }}">
            </label>
        @endif
        <button class="button secondary" type="button" data-ab-remove hidden>Quitar renglón</button>
    </div>
</fieldset>
