@php
    $campos = match ($entidad) {
        'categorias' => ['nombre' => ['Nombre', 'text', 100], 'descripcion' => ['Descripción', 'textarea', 2000]],
        'unidades' => ['codigo' => ['Código', 'text', 24], 'nombre' => ['Nombre', 'text', 80], 'simbolo' => ['Símbolo', 'text', 24]],
        'proveedores' => [
            'razon_social' => ['Razón social', 'text', 200], 'ruc' => ['Documento fiscal', 'text', 20],
            'nombre_contacto' => ['Persona de contacto', 'text', 100], 'telefono' => ['Teléfono', 'tel', 20],
            'correo' => ['Correo', 'email', 100], 'direccion' => ['Dirección', 'textarea', 2000],
        ],
        'productos' => [
            'nombre' => ['Nombre', 'text', 150], 'codigo_barras' => ['Código de barras de la unidad base', 'text', 50],
            'id_categoria' => ['Categoría', 'select'], 'id_proveedor_preferente' => ['Proveedor preferente', 'select'],
            'unidad_base' => ['Unidad base', 'select'], 'precio_compra' => ['Precio de compra (Bs)', 'money'],
            'precio_venta' => ['Precio de venta (Bs)', 'money'], 'descripcion' => ['Descripción', 'textarea', 2000],
        ],
        'presentaciones' => [
            'id_producto' => ['Producto', 'select'], 'nombre' => ['Nombre de la presentación', 'text', 100],
            'unidades_por_presentacion' => ['Unidades base por presentación', 'decimal'],
            'codigo_barras' => ['Código de barras de la presentación', 'text', 50],
            'modo' => ['Forma de calcular el precio', 'select'],
            'precio' => ['Precio independiente (Bs)', 'money', null, 'independiente'],
            'umbral' => ['Cantidad mínima de presentaciones', 'decimal', null, 'volumen'],
            'descuento_pct' => ['Descuento (%)', 'percent', null, 'volumen'],
        ],
    };
    $opciones['modo'] = ['automatico' => 'Según precio base', 'independiente' => 'Precio independiente', 'volumen' => 'Descuento por volumen'];
    $valores = ['unidad_base' => 'unidad', 'precio_compra' => '0.00', 'precio_venta' => '0.00', 'modo' => 'automatico', 'id_producto' => $producto?->id_producto];
    $opcionales = ['descripcion', 'codigo_barras', 'id_proveedor_preferente', 'nombre_contacto', 'telefono', 'correo', 'direccion'];
    $idProducto = $producto?->id_producto;
    $esProducto = $entidad === 'productos';
    $altaCompacta = $esProducto && !$registro;
    $iconosProducto = [
        'nombre' => 'package', 'codigo_barras' => 'scan-barcode', 'id_categoria' => 'tags',
        'id_proveedor_preferente' => 'truck', 'descripcion' => 'text',
        'unidad_base' => 'ruler', 'precio_compra' => 'coins', 'precio_venta' => 'tag',
    ];
    $grupos = $esProducto ? [
        'Ficha del producto' => ['nombre', 'codigo_barras', 'id_categoria', 'id_proveedor_preferente', 'descripcion'],
        'Unidad y precios' => ['unidad_base', 'precio_compra', 'precio_venta'],
    ] : ['' => array_keys($campos)];
    $ayudasProducto = [
        'nombre' => 'Por ejemplo, Coca-Cola Original lata 355 ml.',
        'codigo_barras' => 'Opcional. Código de la unidad individual. El del empaque va en Presentaciones.',
        'id_categoria' => 'Por ejemplo, Bebidas o Gaseosas.',
        'id_proveedor_preferente' => 'Opcional. Proveedor al que compras habitualmente.',
        'descripcion' => 'Opcional. Por ejemplo, sabor cola en envase retornable.',
        'unidad_base' => 'Así se cuenta el stock. Por ejemplo, unidad o kg.',
        'precio_compra' => 'Costo de referencia. Por ejemplo, Bs 5,00 por lata.',
        'precio_venta' => 'Por unidad base. Debe ser igual o mayor al costo referencial.',
    ];
    $controlesProducto = [
        'requiere_lote' => ['Exigir lote', 'Identifica la partida al recibir mercadería.'],
        'requiere_vencimiento' => ['Exigir vencimiento y lote', 'Pide ambos datos en la recepción, por ejemplo para bebidas y lácteos.'],
        'publicado_web' => ['Marcar para catálogo web', 'Marca los productos que quieras ofrecer en la tienda. El sitio actual muestra fichas de referencia.'],
    ];
@endphp
<form @class(['products-form' => $esProducto, 'card product-create-form' => $altaCompacta, 'card form-card' => !$esProducto])
      method="POST" data-catalogo-form
      @if($esProducto) enctype="multipart/form-data" @endif action="{{ $registro ? route($rutaRecurso.'.update', $parametrosRecurso + ['id' => $id]) : route($rutaRecurso.'.store', $parametrosRecurso) }}">
    @csrf
    @if($registro)@method('PUT')@endif
    @if($esProducto && $errors->any())
        <div class="notice error" role="alert">Revisa los campos marcados para guardar el producto.</div>
    @endif
    @foreach($grupos as $grupo => $nombres)
        @if($esProducto)
            <section @class(['product-section', 'card form-card' => !$altaCompacta])>
                <h2 @class(['sr-only' => $altaCompacta && $loop->first])>{{ $grupo }}</h2>
                @if($loop->first)<div class="product-intro">@endif
        @endif
        <div @class(['form-grid', 'product-pricing-fields' => $esProducto && !$loop->first])>
        @foreach($nombres as $campo)
            @php
                [$label, $tipo] = $campos[$campo];
                $largo = $campos[$campo][2] ?? null;
                $modo = $campos[$campo][3] ?? null;
                $valor = old($campo, $registro->$campo ?? $valores[$campo] ?? '');
                $requerido = !$modo && !in_array($campo, $opcionales, true);
                $codigoFijo = $entidad === 'unidades' && $registro && $campo === 'codigo';
                $productoFijo = $entidad === 'presentaciones' && $registro && $campo === 'id_producto';
                $idCampo = 'catalogo-'.$campo;
                $ayuda = match (true) {
                    $campo === 'unidad_base' && $unidadFija => 'La unidad base se conserva porque el producto tiene historial operativo.',
                    $esProducto => $ayudasProducto[$campo] ?? null,
                    $campo === 'codigo_barras' => 'Opcional. Usa el código impreso en este empaque o asigna un código interno único.',
                    $campo === 'codigo' && !$registro => 'Usa letras minúsculas, números, guiones o guiones bajos.',
                    $modo === 'independiente' => 'Se usa con la opción Precio independiente.',
                    $modo === 'volumen' => 'Se usa con la opción Descuento por volumen.',
                    default => null,
                };
                $errorCampo = $errors->has($campo);
                $descripcionCampo = trim(($ayuda ? $idCampo.'-ayuda' : '').($errorCampo ? ' '.$idCampo.'-error' : ''));
                $atributosCampo = new \Illuminate\View\ComponentAttributeBag(array_filter([
                    'id' => $idCampo,
                    'aria-describedby' => $descripcionCampo,
                    'aria-invalid' => $errorCampo ? 'true' : null,
                ]));
            @endphp
            <div @class(['product-field-wide' => $esProducto && ($campo === 'nombre' || (!$altaCompacta && $campo === 'descripcion'))])
                 @if($modo) data-catalogo-campo-modo="{{ $modo }}" @endif>
                <label for="{{ $idCampo }}">
                    @if($altaCompacta)<i data-lucide="{{ $iconosProducto[$campo] }}" aria-hidden="true"></i>@endif
                    {{ $label }}
                </label>
                @if($codigoFijo || $productoFijo || ($campo === 'unidad_base' && $unidadFija))
                    <input {{ $atributosCampo }} value="{{ $codigoFijo ? $registro->codigo : ($productoFijo ? $producto->nombre : $registro->unidad_base) }}" readonly>
                    @if($campo === 'unidad_base')
                        <input type="hidden" name="unidad_base" value="{{ $registro->unidad_base }}">
                    @endif
                @elseif($tipo === 'select')
                    <select {{ $atributosCampo }} name="{{ $campo }}" @required($requerido)
                            @if(in_array($campo, ['id_categoria', 'id_proveedor_preferente', 'id_producto'], true)) data-catalogo-buscador @endif>
                        <option value="">{{ $requerido ? 'Seleccionar' : 'Sin asignar' }}</option>
                        @foreach($opciones[$campo] as $clave => $opcion)
                            <option value="{{ $clave }}" @selected((string) $valor === (string) $clave)>{{ $opcion }}</option>
                        @endforeach
                    </select>
                @elseif($tipo === 'textarea')
                    <textarea {{ $atributosCampo }} name="{{ $campo }}" maxlength="{{ $largo }}" rows="{{ $altaCompacta ? 2 : 3 }}">{{ $valor }}</textarea>
                @elseif(in_array($tipo, ['money', 'decimal', 'percent'], true))
                    <input {{ $atributosCampo }} type="number" name="{{ $campo }}" value="{{ $valor }}"
                        step="{{ $tipo === 'decimal' ? '0.001' : '0.01' }}"
                        min="{{ match ($tipo) { 'decimal' => '0.001', 'percent' => '0.01', default => '0' } }}"
                        max="{{ match ($tipo) { 'decimal' => '999999999999.999', 'percent' => '100', default => '9999999999.99' } }}"
                        @required($requerido)>
                @else
                    <input {{ $atributosCampo }} type="{{ $tipo }}" name="{{ $campo }}" value="{{ $valor }}" maxlength="{{ $largo }}" @required($requerido)>
                @endif
                @if($ayuda)<small id="{{ $idCampo }}-ayuda" @class(['product-field-help' => $esProducto])>{{ $ayuda }}</small>@endif
                @error($campo)<p id="{{ $idCampo }}-error" class="text-red-700">{{ $message }}</p>@enderror
            </div>
        @endforeach
        </div>
        @if($esProducto)
                @if($loop->first)
                    @include('catalogo.producto-foto')
                    </div>
                @else
                    <details class="product-pricing-example">
                        <summary>Ejemplo de costo por unidad</summary>
                        <p>Si compras una caja de 24 latas por <strong>Bs 120,00</strong>, el costo de referencia es <strong>Bs 5,00 por lata</strong> (120 ÷ 24). En Abastecimiento, selecciona <strong>Caja de 24</strong> e ingresa <strong>Bs 120,00 por caja</strong>. La recepción calcula el costo por lata del lote.</p>
                    </details>
                @endif
            </section>
        @endif
    @endforeach
    @if($esProducto)
        <section @class(['product-section', 'card form-card' => !$altaCompacta])>
            <h2>Inventario y publicación</h2>
            <fieldset class="checkbox-grid product-controls">
                <legend class="sr-only">Controles de inventario y visibilidad</legend>
                @foreach($controlesProducto as $campo => [$label, $ayuda])
                    <div class="product-control">
                        <input type="hidden" name="{{ $campo }}" value="0">
                        <label class="product-switch" for="catalogo-{{ $campo }}">
                            <span class="product-switch-control">
                                <input id="catalogo-{{ $campo }}" type="checkbox" role="switch" name="{{ $campo }}" value="1"
                                       aria-describedby="catalogo-{{ $campo }}-ayuda" @checked((bool) old($campo, $registro->$campo ?? false))>
                                <span class="product-switch-track" aria-hidden="true"></span>
                            </span>
                            {{ $label }}
                        </label>
                        <small class="product-field-help" id="catalogo-{{ $campo }}-ayuda">{{ $ayuda }}</small>
                        @error($campo)<p class="text-red-700">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </fieldset>
        </section>
    @endif
    <div class="form-actions">
        <a class="button secondary" href="{{ $urlCancelar ?? route($rutaIndice, $entidad === 'presentaciones' && $idProducto ? ['producto' => $idProducto] : []) }}"
           @if(isset($urlCancelar)) data-product-dialog-close @endif>Cancelar</a>
        <button class="button" type="submit">
            @if($altaCompacta)<i data-lucide="save" aria-hidden="true"></i>@endif
            {{ $esProducto ? 'Guardar producto' : 'Guardar cambios' }}
        </button>
    </div>
</form>
