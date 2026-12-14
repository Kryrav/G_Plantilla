<div class="catalog-table-wrap" tabindex="0" role="region" aria-label="Registros de productos">
    <table class="catalog-table product-table">
        <thead>
            <tr>
                <th scope="col">Producto</th>
                <th scope="col">Código de barras</th>
                <th scope="col">Categoría</th>
                @if($verPresentaciones)<th scope="col">Presentaciones</th>@endif
                @if($verStockCatalogo)<th scope="col">Stock vendible</th>@endif
                <th scope="col">Precio de venta</th>
                <th scope="col">Estado</th>
                <th scope="col" class="actions">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse($registros as $registro)
                @php
                    $clave = 'id_producto';
                    $id = $registro->id_producto;
                    $ficha = ['id' => $id] + $filtrosFicha;
                    $presentaciones = $presentacionesPorProducto->get($id, collect());
                @endphp
                <tr>
                    <td>
                        <div class="product-list-name">
                            <span class="product-list-thumb" aria-hidden="true">
                                @if($registro->foto_url)
                                    <img src="{{ $registro->foto_url }}" alt="" width="44" height="44" loading="lazy" decoding="async">
                                @else
                                    <i data-lucide="image" aria-hidden="true"></i>
                                @endif
                            </span>
                            <div>
                                <a class="product-list-link" href="{{ route('catalogo-productos.show', $ficha) }}">{{ $registro->nombre }}</a>
                                <small>ID {{ $id }} · {{ $registro->unidad_base }}</small>
                            </div>
                        </div>
                    </td>
                    <td>
                        @if(filled($registro->codigo_barras))
                            <span class="product-table-code"><i data-lucide="scan-barcode" aria-hidden="true"></i>{{ $registro->codigo_barras }}</span>
                        @else
                            <span class="product-table-muted">Sin código</span>
                        @endif
                    </td>
                    <td><span class="product-table-category">{{ $registro->categoria }}</span></td>
                    @if($verPresentaciones)
                        <td>
                            <div class="product-table-tags">
                                @forelse($presentaciones->take(2) as $presentacion)
                                    <span>{{ $presentacion->nombre }}</span>
                                @empty
                                    <span class="product-table-muted">Sin presentaciones</span>
                                @endforelse
                                @if($presentaciones->count() > 2)
                                    <a href="{{ route('catalogo-presentaciones.index', ['producto' => $id]) }}"
                                       aria-label="Ver las {{ $presentaciones->count() }} presentaciones de {{ $registro->nombre }}">
                                        +{{ $presentaciones->count() - 2 }}
                                    </a>
                                @endif
                            </div>
                        </td>
                    @endif
                    @if($verStockCatalogo)
                        <td class="product-table-stock">
                            <strong>{{ rtrim(rtrim(number_format((float) $registro->vendible, 3, ',', '.'), '0'), ',') }} {{ $registro->unidad_base }}</strong>
                            @if($registro->bajo_stock)<span class="product-stock-warning">Bajo stock</span>@endif
                        </td>
                    @endif
                    <td class="product-table-price"><strong>Bs {{ number_format((float) $registro->precio_venta, 2) }}</strong></td>
                    <td>
                        <span @class(['pill-status', 'off' => !$registro->activo])>
                            <span class="dot"></span>{{ $registro->activo ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td class="actions">
                        <div class="product-table-actions">
                            <a class="btn-sm" href="{{ route('catalogo-productos.show', $ficha) }}">
                                <i data-lucide="eye" aria-hidden="true"></i>Ver ficha
                            </a>
                            @if($verPresentaciones)
                                <a class="btn-sm" href="{{ route('catalogo-presentaciones.index', ['producto' => $id]) }}">
                                    <i data-lucide="package-open" aria-hidden="true"></i>Presentaciones
                                </a>
                            @endif
                            @if($puedeEditar)
                                <a class="btn-sm" href="{{ route($rutaRecurso.'.edit', $parametrosRecurso + ['id' => $id]) }}">
                                    <i data-lucide="pencil" aria-hidden="true"></i>Editar
                                </a>
                            @endif
                            <a class="btn-sm" href="{{ route('catalogo-productos.historial', $ficha) }}">
                                <i data-lucide="history" aria-hidden="true"></i>Historial de precios
                            </a>
                            @if($registro->activo ? $puedeDesactivar : $puedeEditar)
                                @include('catalogo.accion-estado')
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td class="product-table-empty" colspan="{{ 6 + (int) $verPresentaciones + (int) $verStockCatalogo }}">
                        No se encontraron productos para esta consulta.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
