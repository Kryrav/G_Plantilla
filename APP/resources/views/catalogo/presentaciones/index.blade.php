@extends('layouts.panel')

@section('title', 'Presentaciones')

@section('content')
@php
    $rutaRecurso = 'catalogo-presentaciones';
    $urlListado = route($rutaRecurso.'.index', $contexto);

    $tarjetas = [
        ['total', 'Total de presentaciones', null, 'package-open', 'neutral'],
        ['activas', 'Activas', 'activo', 'circle-check', 'positive'],
        ['inactivas', 'Inactivas', 'inactivo', 'circle-minus', 'neutral'],
    ];
@endphp
<div class="mn-module" data-module="catalogo-operativo" data-commercial-theme="{{ $commercialTheme }}">
    <header class="product-module-header">
        <div class="product-module-title">
            <h1>Presentaciones</h1>
            <p>Configura empaques, sus equivalencias en inventario y su precio de venta.</p>
        </div>
        @if($puedeCrear)
            <div class="product-module-actions">
                <a class="button" aria-haspopup="dialog" href="{{ route($rutaRecurso.'.create', $contexto) }}">
                    <i data-lucide="plus" aria-hidden="true"></i>Nueva presentación
                </a>
            </div>
        @endif
    </header>

    <section class="catalog-kpis products-summary" aria-label="Resumen de presentaciones">
        @foreach($tarjetas as [$clave, $etiqueta, $estado, $icono, $tono])
            <a class="catalog-kpi product-summary-card" data-tone="{{ $tono }}"
               href="{{ route($rutaRecurso.'.index', array_filter(['estado' => $estado] + \Illuminate\Support\Arr::only($filtros, ['q', 'producto']))) }}">
                <span>
                    <span class="catalog-kpi-label">{{ $etiqueta }}</span>
                    <strong class="catalog-kpi-value">{{ number_format($resumen[$clave], 0, ',', '.') }}</strong>
                </span>
                <span class="product-summary-symbol"><i data-lucide="{{ $icono }}" aria-hidden="true"></i></span>
            </a>
        @endforeach
    </section>

    @if(!$modal && $errors->any())
        <p class="notice error" role="alert">{{ $errors->first() }}</p>
    @endif

    <section class="card product-list-card" aria-label="Listado de presentaciones">
        <form class="product-filters presentation-filters" action="{{ route($rutaRecurso.'.index') }}" method="GET" aria-label="Filtros de presentaciones">
            <div class="product-filter-search">
                <label for="presentacion-buscar">Buscar</label>
                <div>
                    <i data-lucide="search" aria-hidden="true"></i>
                    <input id="presentacion-buscar" name="q" type="search" value="{{ $filtros['q'] ?? '' }}"
                           maxlength="150" placeholder="Presentación, producto o código">
                </div>
            </div>
            <div>
                <label for="presentacion-producto-filtro">Producto</label>
                <select id="presentacion-producto-filtro" name="producto" data-catalogo-buscador>
                    <option value="">Todos los productos</option>
                    @foreach($productosFiltro as $clave => $nombre)
                        <option value="{{ $clave }}" @selected((string) ($filtros['producto'] ?? '') === (string) $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
            <label>Estado
                <select name="estado">
                    <option value="">Todas</option>
                    <option value="activo" @selected(($filtros['estado'] ?? null) === 'activo')>Activas</option>
                    <option value="inactivo" @selected(($filtros['estado'] ?? null) === 'inactivo')>Inactivas</option>
                </select>
            </label>
            <label>Tipo de precio
                <select name="modo">
                    <option value="">Todos</option>
                    @foreach($modos as $clave => $etiqueta)
                        <option value="{{ $clave }}" @selected(($filtros['modo'] ?? null) === $clave)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </label>
            <div class="product-filter-actions">
                <button class="button" type="submit"><i data-lucide="list-filter" aria-hidden="true"></i>Filtrar</button>
                <a class="button secondary" href="{{ route($rutaRecurso.'.index') }}">Limpiar</a>
            </div>
        </form>

        @include('catalogo.presentaciones.tabla')

        <footer class="product-list-footer">
            <p>
                @if($registros->count())
                    Mostrando {{ $registros->firstItem() }}–{{ $registros->lastItem() }} de {{ $registros->total() }} presentaciones
                @else
                    0 presentaciones
                @endif
            </p>
            @if($registros->hasPages())
                <nav class="product-page-nav" aria-label="Páginas de presentaciones">
                    @if($registros->previousPageUrl())
                        <a class="button secondary" href="{{ $registros->previousPageUrl() }}" rel="prev" aria-label="Página anterior">‹</a>
                    @endif
                    <span aria-current="page">{{ $registros->currentPage() }} de {{ $registros->lastPage() }}</span>
                    @if($registros->nextPageUrl())
                        <a class="button secondary" href="{{ $registros->nextPageUrl() }}" rel="next" aria-label="Página siguiente">›</a>
                    @endif
                </nav>
            @endif
        </footer>
    </section>

    @if($modal)
        <dialog id="presentacion-modal" class="product-dialog presentation-dialog" aria-labelledby="presentacion-modal-titulo"
                data-catalog-dialog-return="{{ $urlListado }}" open>
            <header class="product-dialog-heading">
                <h2 id="presentacion-modal-titulo"><i data-lucide="package-open" aria-hidden="true"></i>{{ $modal['registro'] ? 'Editar presentación' : 'Nueva presentación' }}</h2>
                <a class="product-dialog-close" href="{{ $urlListado }}" data-product-dialog-close aria-label="Cerrar formulario de presentación">
                    <i data-lucide="x" aria-hidden="true"></i>
                </a>
            </header>
            <div class="product-dialog-body">
                @include('catalogo.presentaciones.formulario', $modal)
            </div>
        </dialog>
    @endif
</div>
@endsection
