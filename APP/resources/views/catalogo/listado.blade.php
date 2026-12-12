@php
    $clave = \App\Services\CatalogoProductos::ENTIDADES[$seccion][1];
    $columnas = match ($seccion) {
        'productos' => ['nombre' => 'Producto', 'codigo_barras' => 'Código de barras', 'categoria' => 'Categoría', 'unidad_base' => 'Unidad base', 'precio_venta' => 'Precio de venta'],
        'categorias' => ['nombre' => 'Categoría', 'descripcion' => 'Descripción'],
        'unidades' => ['codigo' => 'Código', 'nombre' => 'Unidad', 'simbolo' => 'Símbolo'],
        'proveedores' => ['razon_social' => 'Razón social', 'ruc' => 'Documento fiscal', 'nombre_contacto' => 'Contacto', 'telefono' => 'Teléfono'],
        'presentaciones' => ['producto' => 'Producto', 'nombre' => 'Presentación', 'unidades_por_presentacion' => 'Unidades base', 'modo' => 'Precio'],
    };
    $acciones = $puedeEditar || $puedeDesactivar || $seccion === 'productos';
@endphp

<div class="catalog-table-wrap" tabindex="0" role="region" aria-label="Registros de {{ $secciones[$seccion] }}">
    <table class="catalog-table">
        <thead><tr>
            @foreach($columnas as $titulo)<th scope="col">{{ $titulo }}</th>@endforeach
            <th scope="col">Estado</th>
            @if($acciones)<th scope="col" class="actions">Acciones</th>@endif
        </tr></thead>
        <tbody>
        @forelse($registros as $registro)
            <tr>
                @foreach($columnas as $campo => $titulo)
                    <td>
                        @switch($campo)
                            @case('precio_venta') Bs {{ number_format((float) $registro->$campo, 2) }} @break
                            @case('unidades_por_presentacion') {{ number_format((float) $registro->$campo, 3) }} {{ $registro->unidad_base }} @break
                            @case('modo')
                                @switch($registro->modo)
                                    @case('independiente') Bs {{ number_format((float) $registro->precio, 2) }} @break
                                    @case('volumen') {{ number_format((float) $registro->descuento_pct, 2) }}% desde {{ number_format((float) $registro->umbral, 3) }} @break
                                    @default Según precio base
                                @endswitch
                                @break
                            @default
                                @if($loop->first)<strong>{{ $registro->$campo }}</strong>@else{{ filled($registro->$campo) ? $registro->$campo : '—' }}@endif
                        @endswitch
                    </td>
                @endforeach
                <td><span @class(['pill-status', 'off' => !$registro->activo])><span class="dot"></span>{{ $registro->activo ? 'Activo' : 'Inactivo' }}</span></td>
                @if($acciones)
                    <td class="actions">
                        @if($seccion === 'productos')
                            <a class="btn-sm" href="{{ route('catalogo-productos.index', ['seccion' => 'presentaciones', 'producto' => $registro->id_producto]) }}">Presentaciones</a>
                        @endif
                        @if($puedeEditar)
                            <a class="btn-sm" href="{{ route('catalogo-productos.edit', ['entidad' => $seccion, 'id' => $registro->$clave]) }}">Editar</a>
                        @endif
                        @if($registro->activo ? $puedeDesactivar : $puedeEditar)
                            <form method="POST" action="{{ route('catalogo-productos.estado', ['entidad' => $seccion, 'id' => $registro->$clave]) }}" class="inline-block"
                                @if($registro->activo)
                                    data-confirm-title="¿Desactivar este registro?"
                                    data-confirm-message="El registro dejará de estar disponible para nuevas operaciones. Se conservará su historial."
                                    data-confirm-button="Desactivar"
                                @endif>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="activo" value="{{ $registro->activo ? '0' : '1' }}">
                                <button class="btn-sm {{ $registro->activo ? 'warn' : 'primary' }}" type="submit">{{ $registro->activo ? 'Desactivar' : 'Activar' }}</button>
                            </form>
                        @endif
                    </td>
                @endif
            </tr>
        @empty
            <tr><td colspan="{{ count($columnas) + 1 + (int) $acciones }}">No hay registros para esta consulta.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
