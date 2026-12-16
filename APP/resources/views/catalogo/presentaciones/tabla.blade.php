@php
    $acciones = $puedeEditar || $puedeDesactivar;
    $verProducto = \Illuminate\Support\Facades\Gate::allows('module', ['catalogo-productos']);
@endphp
<div class="catalog-table-wrap" tabindex="0" role="region" aria-label="Registros de presentaciones">
    <table class="catalog-table product-table presentation-table">
        <thead><tr>
            <th scope="col">Presentación y producto</th>
            <th scope="col">Equivalencia</th>
            <th scope="col">Código de barras</th>
            <th scope="col">Precio de venta</th>
            <th scope="col">Estado</th>
            @if($acciones)<th scope="col" class="actions">Acciones</th>@endif
        </tr></thead>
        <tbody>
        @forelse($registros as $registro)
            <tr>
                <td>
                    <span class="product-table-code"><i data-lucide="package-open" aria-hidden="true"></i><strong>{{ $registro->nombre }}</strong></span>
                    @if($verProducto)
                        <a class="product-list-link" href="{{ route('catalogo-productos.show', $registro->id_producto) }}">{{ $registro->producto }}</a>
                    @else
                        <small>{{ $registro->producto }}</small>
                    @endif
                </td>
                <td>{{ rtrim(rtrim(number_format((float) $registro->unidades_por_presentacion, 3, ',', '.'), '0'), ',') }} × {{ $registro->unidad_base }}</td>
                <td>
                    @if(filled($registro->codigo_barras))
                        <span class="product-table-code mono"><i data-lucide="scan-barcode" aria-hidden="true"></i>{{ $registro->codigo_barras }}</span>
                    @else
                        <small>Sin código</small>
                    @endif
                </td>
                <td>
                    @include('catalogo.precio-presentacion', ['presentacion' => $registro])
                    @if($registro->modo === 'independiente')<small>Por presentación</small>@endif
                </td>
                <td><span @class(['pill-status', 'off' => !$registro->activo])>
                    <span class="dot"></span>{{ $registro->activo ? 'Activa' : 'Inactiva' }}
                </span></td>
                @if($acciones)
                    <td class="actions">
                        <div class="product-table-actions">
                            @if($puedeEditar)
                                <a class="btn-sm" aria-haspopup="dialog" href="{{ route($rutaRecurso.'.edit', ['id' => $registro->id] + $contexto) }}">
                                    <i data-lucide="pencil" aria-hidden="true"></i>Editar
                                </a>
                            @endif
                            @if($registro->activo ? $puedeDesactivar : $puedeEditar)
                                @include('catalogo.accion-estado', ['clave' => 'id', 'parametrosRecurso' => $contexto, 'mostrarIconoEstado' => true])
                            @endif
                        </div>
                    </td>
                @endif
            </tr>
        @empty
            <tr><td class="product-table-empty" colspan="{{ 5 + (int) $acciones }}">No se encontraron presentaciones.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
