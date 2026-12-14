@extends('layouts.panel')

@section('title', $producto->nombre)

@section('content')
@php
    $id = $producto->id_producto;
    $urlEdicion = $puedeEditar ? route('catalogo-productos.edit', ['entidad' => 'productos', 'id' => $id]) : null;
    $controlInventario = $producto->requiere_vencimiento ? 'Lote y vencimiento' : ($producto->requiere_lote ? 'Lote' : 'Sin lote ni vencimiento');
@endphp

<div class="mn-module product-detail" data-module="catalogo-operativo" data-commercial-theme="{{ $commercialTheme }}">
    <header class="product-detail-header">
        <a class="product-list-link product-detail-back" href="{{ $urlListado }}">← Volver a Productos</a>
        <div class="product-detail-toolbar">
            <div>
                <h1>{{ $producto->nombre }}</h1>
                <div class="product-detail-badges">
                    <span class="product-table-category">{{ $producto->categoria }}</span>
                    <span @class(['pill-status', 'off' => !$producto->activo])>
                        <span class="dot"></span>{{ $producto->activo ? 'Activo' : 'Inactivo' }}
                    </span>
                </div>
            </div>
            <div class="product-actions">
                <a class="button secondary" href="{{ $urlHistorial }}"><i data-lucide="history" aria-hidden="true"></i>Historial de precios</a>
                @if($urlEdicion)
                    <a class="button" href="{{ $urlEdicion }}"><i data-lucide="pencil" aria-hidden="true"></i>Editar producto</a>
                @endif
            </div>
        </div>
    </header>

    <div class="product-detail-layout">
        <aside class="card product-detail-card product-detail-identity" aria-label="Foto e identificación">
            <div class="product-photo-preview">
                @if($fotoUrl)
                    <img src="{{ $fotoUrl }}" alt="Foto de {{ $producto->nombre }}" decoding="async">
                @else
                    <span class="product-detail-no-photo"><i data-lucide="image" aria-hidden="true"></i>Sin foto</span>
                @endif
            </div>
            @if($urlEdicion)
                <a class="button secondary product-detail-photo-link" href="{{ $urlEdicion }}#foto-producto">
                    <i data-lucide="camera" aria-hidden="true"></i>{{ $fotoUrl ? 'Cambiar foto' : 'Agregar foto' }}
                </a>
            @endif
            <dl class="product-detail-identifiers">
                <div>
                    <dt>Código de barras</dt>
                    <dd>{{ filled($producto->codigo_barras) ? $producto->codigo_barras : 'Sin código' }}</dd>
                </div>
                <div>
                    <dt>ID del producto</dt>
                    <dd>{{ $id }}</dd>
                </div>
            </dl>
        </aside>

        <div class="product-detail-main">
            <section class="card product-detail-card" aria-labelledby="producto-datos">
                <h2 id="producto-datos">Datos del producto</h2>
                @if(filled($producto->descripcion))
                    <p class="product-detail-description">{{ $producto->descripcion }}</p>
                @endif

                <dl class="product-detail-fields">
                    @if($puedeEditar)
                        <div>
                            <dt>Precio de compra</dt>
                            <dd><strong>Bs {{ number_format((float) $producto->precio_compra, 2) }}</strong></dd>
                        </div>
                    @endif
                    <div class="product-detail-emphasis">
                        <dt>Precio de venta</dt>
                        <dd><strong>Bs {{ number_format((float) $producto->precio_venta, 2) }}</strong></dd>
                    </div>
                    <div>
                        <dt>Unidad base</dt>
                        <dd><strong>{{ $producto->unidad_base }}</strong></dd>
                    </div>
                </dl>
                <dl class="product-detail-fields">
                    <div>
                        <dt>Control de inventario</dt>
                        <dd>{{ $controlInventario }}</dd>
                    </div>
                    <div>
                        <dt>Catálogo web</dt>
                        <dd>{{ $producto->publicado_web ? 'Marcado para publicación' : 'No marcado para publicación' }}</dd>
                    </div>
                </dl>
            </section>

            @if($sucursalInventario)
                <section class="card product-detail-card" aria-labelledby="producto-inventario">
                    <div class="product-detail-heading">
                        <h2 id="producto-inventario">Inventario en {{ $sucursalInventario->nombre }}</h2>
                        @if($resumenInventario['vendible'] <= 0)
                            <span class="pill-status warn">Sin stock vendible</span>
                        @elseif($resumenInventario['vendible'] < $resumenInventario['minimo'])
                            <span class="pill-status warn">Stock bajo</span>
                        @endif
                        @if($resumenInventario['vencidos'])
                            <span class="pill-status danger">{{ $resumenInventario['vencidos'] }} {{ $resumenInventario['vencidos'] === 1 ? 'lote vencido' : 'lotes vencidos' }}</span>
                        @endif
                    </div>

                    <dl class="product-detail-fields">
                        @foreach([
                            'fisico' => ['Saldo físico', 'package'],
                            'reservado' => ['Reservado', 'clipboard-list'],
                            'vendible' => ['Stock vendible', 'circle-check'],
                        ] as $campo => [$etiqueta, $icono])
                            <div @class(['product-detail-metric', 'product-detail-emphasis' => $campo === 'vendible'])>
                                <dt><span class="product-detail-metric-icon"><i data-lucide="{{ $icono }}" aria-hidden="true"></i></span>{{ $etiqueta }}</dt>
                                <dd><strong>{{ number_format((float) $resumenInventario[$campo], 3, ',', '.') }} {{ $producto->unidad_base }}</strong></dd>
                            </div>
                        @endforeach
                    </dl>

                    @if($resumenInventario['proximo'])
                        <p class="product-detail-expiry">
                            Próximo vencimiento <strong>{{ \Illuminate\Support\Carbon::parse($resumenInventario['proximo'])->format('d/m/Y') }}</strong>
                            @if($resumenInventario['vence_pronto'])<span class="pill-status warn">En 30 días o menos</span>@endif
                        </p>
                    @endif

                    <div class="product-actions product-stock-links">
                        @foreach(['stock' => ['Existencias', 'warehouse'], 'lotes' => ['Lotes', 'package-open'], 'kardex' => ['Kardex', 'clipboard-list']] as $seccion => [$etiqueta, $icono])
                            <a class="button secondary" href="{{ route('inventario.index', ['seccion' => $seccion, 'producto' => $id]) }}">
                                <i data-lucide="{{ $icono }}" aria-hidden="true"></i>{{ $etiqueta }}
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if($presentaciones !== null)
                <section class="card product-detail-presentations" aria-labelledby="producto-presentaciones">
                    <div class="product-detail-heading product-presentations-head">
                        <h2 id="producto-presentaciones">Presentaciones ({{ $presentaciones->count() }})</h2>
                        <a class="button secondary" href="{{ route('catalogo-presentaciones.index', ['producto' => $id]) }}">Abrir Presentaciones</a>
                    </div>
                    @if($presentaciones->isEmpty())
                        <p class="product-presentations-empty">Este producto todavía no tiene presentaciones registradas.</p>
                    @else
                        <div class="catalog-table-wrap" tabindex="0" role="region" aria-labelledby="producto-presentaciones">
                            <table class="catalog-table product-table">
                                <thead><tr>
                                    <th scope="col">Presentación</th>
                                    <th scope="col">Código de barras</th>
                                    <th scope="col">Unidades base</th>
                                    <th scope="col">Precio por presentación</th>
                                    <th scope="col">Estado</th>
                                </tr></thead>
                                <tbody>
                                    @foreach($presentaciones as $presentacion)
                                        <tr>
                                            <td><span class="product-table-code"><i data-lucide="package-open" aria-hidden="true"></i><strong>{{ $presentacion->nombre }}</strong></span></td>
                                            <td>{{ filled($presentacion->codigo_barras) ? $presentacion->codigo_barras : '—' }}</td>
                                            <td>{{ number_format((float) $presentacion->unidades_por_presentacion, 3) }} {{ $producto->unidad_base }}</td>
                                            <td>@include('catalogo.precio-presentacion')</td>
                                            <td>
                                                <span @class(['pill-status', 'off' => !$presentacion->activo])>
                                                    <span class="dot"></span>{{ $presentacion->activo ? 'Activa' : 'Inactiva' }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @endif
        </div>
    </div>
</div>
@endsection
