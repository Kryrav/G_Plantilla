@php
    $valor = static function ($campo, $predeterminado = '') use ($registro) {
        $actual = old($campo, $registro->$campo ?? $predeterminado);
        return is_scalar($actual) ? $actual : '';
    };
    $idProducto = $valor('id_producto', $producto?->id_producto);
    $modo = $valor('modo', 'automatico');
    $camposEmpaque = [
        'nombre' => ['Nombre de la presentación', 'package-open', 'Por ejemplo, Pack de 6 latas.', ['type' => 'text', 'maxlength' => 100, 'required' => true]],
        'unidades_por_presentacion' => ['Unidades base por presentación', 'ruler', 'Si el pack contiene 6 latas, ingresa 6. Si 500 g equivalen a 0,5 kg, ingresa 0,5.',
            ['type' => 'number', 'step' => '0.001', 'min' => '0.001', 'max' => '999999999999.999', 'required' => true, 'inputmode' => 'decimal']],
        'codigo_barras' => ['Código de barras del empaque', 'scan-barcode', 'Opcional. Usa un código propio del empaque y conserva los ceros iniciales.',
            ['type' => 'text', 'maxlength' => 50, 'autocomplete' => 'off']],
    ];
    $camposPrecio = [
        'precio' => ['Precio independiente (Bs)', 'tag', 'Ingresa el precio de venta del empaque completo.',
            ['type' => 'number', 'step' => '0.01', 'min' => '0', 'max' => '9999999999.99', 'inputmode' => 'decimal']],
        'umbral' => ['Cantidad mínima de presentaciones', 'package-open', 'Indica cuántos empaques se deben comprar para aplicar el descuento.',
            ['type' => 'number', 'step' => '0.001', 'min' => '0.001', 'max' => '999999999999.999', 'inputmode' => 'decimal']],
        'descuento_pct' => ['Descuento (%)', 'tag', 'Por ejemplo, 10 para descontar el 10 % del precio de cada empaque.',
            ['type' => 'number', 'step' => '0.01', 'min' => '0.01', 'max' => '100', 'inputmode' => 'decimal']],
    ];
@endphp
<form class="presentation-form" method="POST" data-catalogo-form data-presentation-form
      @if($registro) data-base-unit="{{ $producto->unidad_base }}" data-base-price="{{ $producto->precio_venta }}" @endif
      action="{{ $registro ? route($rutaRecurso.'.update', ['id' => $registro->id] + $contexto) : route($rutaRecurso.'.store', $contexto) }}">
    @csrf
    @if($registro) @method('PUT') @endif
    <div class="presentation-form-content">
        @if($errors->any())
            <p class="notice error" role="alert">Revisa los campos marcados para guardar la presentación.</p>
        @endif
        <section aria-labelledby="presentacion-empaque">
            <h3 id="presentacion-empaque">Producto y empaque</h3>
            <div class="form-grid">
                <div class="presentation-wide">
                    <label for="presentacion-producto"><i data-lucide="package" aria-hidden="true"></i>Producto</label>
                    @if($registro)
                        <input id="presentacion-producto" type="text" value="{{ $producto->nombre }}" readonly
                               aria-describedby="presentacion-producto-ayuda @error('id_producto') presentacion-producto-error @enderror"
                               @error('id_producto') aria-invalid="true" @enderror>
                    @else
                        <select id="presentacion-producto" name="id_producto" required data-catalogo-buscador
                                aria-describedby="presentacion-producto-ayuda @error('id_producto') presentacion-producto-error @enderror"
                                @error('id_producto') aria-invalid="true" @enderror>
                            <option value="">Selecciona un producto activo</option>
                            @foreach($productos as $opcion)
                                <option value="{{ $opcion->id_producto }}" data-base-unit="{{ $opcion->unidad_base }}"
                                        data-base-price="{{ $opcion->precio_venta }}"
                                        @selected((string) $idProducto === (string) $opcion->id_producto)>{{ $opcion->nombre }}</option>
                            @endforeach
                        </select>
                    @endif
                    <small id="presentacion-producto-ayuda" class="product-field-help">
                        {{ $registro ? 'El producto queda vinculado a la presentación después de crearla.' : 'Selecciona el producto cuya unidad base usarás para contar el inventario.' }}
                    </small>
                    @error('id_producto')<p class="presentation-field-error" id="presentacion-producto-error">{{ $message }}</p>@enderror
                </div>
                @foreach($camposEmpaque as $campo => $definicion)
                    @include('catalogo.presentaciones.campo', ['grupoModo' => null, 'anchoCompleto' => $campo === 'nombre'])
                @endforeach
            </div>
        </section>

        <section aria-labelledby="presentacion-venta">
            <h3 id="presentacion-venta">Precio de venta</h3>
            <div class="form-grid">
                <div class="presentation-wide">
                    <label for="presentacion-modo"><i data-lucide="coins" aria-hidden="true"></i>Forma de calcular el precio</label>
                    <select id="presentacion-modo" name="modo" required
                            aria-describedby="presentacion-modo-ayuda @error('modo') presentacion-modo-error @enderror"
                            @error('modo') aria-invalid="true" @enderror>
                        @foreach($modos as $clave => $etiqueta)
                            <option value="{{ $clave }}" @selected($modo === $clave)>{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                    <small id="presentacion-modo-ayuda" class="product-field-help">El precio por presentación debe cubrir el costo referencial de las unidades que contiene.</small>
                    @error('modo')<p class="presentation-field-error" id="presentacion-modo-error">{{ $message }}</p>@enderror
                </div>
                @foreach($camposPrecio as $campo => $definicion)
                    @include('catalogo.presentaciones.campo', ['grupoModo' => $campo === 'precio' ? 'independiente' : 'volumen', 'anchoCompleto' => false])
                @endforeach
            </div>
            <p class="presentation-preview" data-presentation-preview aria-live="polite" hidden></p>
            <details class="product-pricing-example">
                <summary><i data-lucide="book-open-text" aria-hidden="true"></i>Ver ejemplo de un pack de 6 latas</summary>
                <p>Selecciona <strong>Coca-Cola Original lata 355 ml</strong>, escribe <strong>Pack de 6 latas</strong> y declara <strong>6</strong> unidades base. Si cada lata cuesta Bs 5,00 y se vende a Bs 7,00, el costo referencial del pack es Bs 30,00.</p>
                <ul>
                    <li><strong>Según precio base.</strong> Caja cobra Bs 42,00 por pack (6 × Bs 7,00).</li>
                    <li><strong>Precio independiente.</strong> Registras Bs 39,00 como precio fijo del pack.</li>
                    <li><strong>Descuento por volumen.</strong> Con un umbral de 3 packs y un descuento del 10 %, Caja cobra Bs 37,80 por pack al alcanzar ese umbral.</li>
                </ul>
                <p>En Abastecimiento registras el costo de compra por pack. La recepción calcula el costo por lata del lote.</p>
            </details>
        </section>
    </div>

    <div class="form-actions presentation-form-actions">
        <a class="button secondary" href="{{ $urlListado }}" data-product-dialog-close>Cancelar</a>
        <button class="button" type="submit"><i data-lucide="save" aria-hidden="true"></i>Guardar presentación</button>
    </div>
</form>
