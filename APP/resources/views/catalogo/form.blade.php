@extends('layouts.panel')

@section('title', $titulo)

@section('content')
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
            'nombre' => ['Nombre', 'text', 150], 'codigo_barras' => ['Código de barras', 'text', 50],
            'id_categoria' => ['Categoría', 'select'], 'id_proveedor_preferente' => ['Proveedor preferente', 'select'],
            'unidad_base' => ['Unidad base', 'select'], 'precio_compra' => ['Precio de compra (Bs)', 'money'],
            'precio_venta' => ['Precio de venta (Bs)', 'money'], 'descripcion' => ['Descripción', 'textarea', 2000],
        ],
        'presentaciones' => [
            'id_producto' => ['Producto', 'select'], 'nombre' => ['Nombre de la presentación', 'text', 100],
            'unidades_por_presentacion' => ['Unidades base por presentación', 'decimal'],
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
@endphp
<div class="mn-module" data-module="catalogo-operativo" data-commercial-theme="{{ $commercialTheme }}">
    <div class="page-heading">
        <div>
            <span class="eyebrow">CATÁLOGO</span>
            <h1>{{ $registro ? 'Editar' : 'Registrar' }} {{ mb_strtolower($titulo) }}</h1>
            @if($registro)<p>Estado actual: {{ $registro->activo ? 'activo' : 'inactivo' }}.</p>@endif
        </div>
    </div>

    <form class="card form-card" method="POST" data-catalogo-form action="{{ $registro ? route('catalogo-productos.update', [$entidad, $id]) : route('catalogo-productos.store', $entidad) }}">
        @csrf
        @if($registro)@method('PUT')@endif
        <div class="form-grid">
            @foreach($campos as $campo => [$label, $tipo])
                @php
                    $largo = $campos[$campo][2] ?? null;
                    $modo = $campos[$campo][3] ?? null;
                    $valor = old($campo, $registro->$campo ?? $valores[$campo] ?? '');
                    $requerido = !$modo && !in_array($campo, $opcionales, true);
                    $codigoFijo = $entidad === 'unidades' && $registro && $campo === 'codigo';
                    $productoFijo = $entidad === 'presentaciones' && $registro && $campo === 'id_producto';
                    $idCampo = 'catalogo-'.$campo;
                @endphp
                <div @if($modo) data-catalogo-campo-modo="{{ $modo }}" @endif>
                    <label for="{{ $idCampo }}">{{ $label }}</label>
                    @if($codigoFijo || $productoFijo || ($campo === 'unidad_base' && $unidadFija))
                        <input id="{{ $idCampo }}" value="{{ $codigoFijo ? $registro->codigo : ($productoFijo ? $producto->nombre : $registro->unidad_base) }}" readonly>
                        @if($campo === 'unidad_base')
                            <input type="hidden" name="unidad_base" value="{{ $registro->unidad_base }}">
                            <small>La unidad base se conserva porque el producto tiene historial operativo.</small>
                        @endif
                    @elseif($tipo === 'select')
                        <select id="{{ $idCampo }}" name="{{ $campo }}" @required($requerido)>
                            <option value="">{{ $requerido ? 'Seleccionar' : 'Sin asignar' }}</option>
                            @foreach($opciones[$campo] as $clave => $opcion)
                                <option value="{{ $clave }}" @selected((string) $valor === (string) $clave)>{{ $opcion }}</option>
                            @endforeach
                        </select>
                    @elseif($tipo === 'textarea')
                        <textarea id="{{ $idCampo }}" name="{{ $campo }}" maxlength="{{ $largo }}" rows="3">{{ $valor }}</textarea>
                    @elseif(in_array($tipo, ['money', 'decimal', 'percent'], true))
                        <input id="{{ $idCampo }}" type="number" name="{{ $campo }}" value="{{ $valor }}"
                            step="{{ $tipo === 'decimal' ? '0.001' : '0.01' }}"
                            min="{{ match ($tipo) { 'decimal' => '0.001', 'percent' => '0.01', default => '0' } }}"
                            max="{{ match ($tipo) { 'decimal' => '999999999999.999', 'percent' => '100', default => '9999999999.99' } }}"
                            @required($requerido)>
                    @else
                        <input id="{{ $idCampo }}" type="{{ $tipo }}" name="{{ $campo }}" value="{{ $valor }}" maxlength="{{ $largo }}" @required($requerido)>
                    @endif
                    @if($campo === 'codigo' && !$registro)<small>Usa letras minúsculas, números, guiones o guiones bajos.</small>@endif
                    @if($modo === 'independiente')<small>Se usa con la opción Precio independiente.</small>@endif
                    @if($modo === 'volumen')<small>Se usa con la opción Descuento por volumen.</small>@endif
                    @error($campo)<p class="text-red-700">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
        @if($entidad === 'productos')
            <fieldset class="checkbox-grid" style="margin-top:1rem">
                <legend>Control de inventario y catálogo web</legend>
                @foreach(['requiere_lote' => 'Exigir lote', 'requiere_vencimiento' => 'Exigir vencimiento y lote', 'publicado_web' => 'Marcar para catálogo web'] as $campo => $label)
                    <label class="check">
                        <input type="hidden" name="{{ $campo }}" value="0">
                        <input type="checkbox" name="{{ $campo }}" value="1" @checked((bool) old($campo, $registro->$campo ?? false))>
                        {{ $label }}
                    </label>
                    @error($campo)<p class="text-red-700">{{ $message }}</p>@enderror
                @endforeach
            </fieldset>
        @endif
        <div class="form-actions">
            <a class="button secondary" href="{{ route('catalogo-productos.index', ['seccion' => $entidad] + ($entidad === 'presentaciones' && $idProducto ? ['producto' => $idProducto] : [])) }}">Cancelar</a>
            <button class="button" type="submit">Guardar cambios</button>
        </div>
    </form>
</div>
@endsection
