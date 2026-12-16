@extends('layouts.panel')

@section('title', $tituloArea)

@section('content')
<div class="mn-module" data-module="catalogo-operativo" data-commercial-theme="{{ $commercialTheme }}">
@php
    $filtrosCategoria = \Illuminate\Support\Arr::except($contextoCategoria, ['page']);
    $urlListadoCategoria = route($rutaIndice, $contextoCategoria);
    $acciones = $sucursalCategorias || $puedeEditar || $puedeDesactivar;
    $estados = [
        'total' => ['Total de categorías', null, 'tags', 'neutral'],
        'activas' => ['Activas', 'activo', 'circle-check', 'positive'],
        'inactivas' => ['Inactivas', 'inactivo', 'circle-minus', 'neutral'],
    ];
@endphp

<header class="product-module-header">
    <div class="product-module-title">
        <h1>{{ $tituloArea }}</h1>
        <p>Organiza el catálogo y consulta los productos vinculados a cada categoría.</p>
    </div>
    <div class="product-module-actions">
        @if($puedeCrear || $puedeEditar)
            <a class="button secondary" href="{{ route('catalogo-categorias.importar') }}"><i data-lucide="upload" aria-hidden="true"></i>Importar</a>
        @endif
        <a class="button secondary" href="{{ route('catalogo-categorias.exportar', $filtrosCategoria) }}"><i data-lucide="download" aria-hidden="true"></i>Exportar</a>
        @if($puedeCrear)
            <a class="button" aria-haspopup="dialog" href="{{ route($rutaRecurso.'.create', $contextoCategoria) }}">
                <i data-lucide="plus" aria-hidden="true"></i>Nueva categoría
            </a>
        @endif
    </div>
</header>

<section class="catalog-kpis products-summary" aria-label="Resumen de categorías">
    @foreach($estados as $clave => [$etiqueta, $estado, $icono, $tono])
        <a class="catalog-kpi product-summary-card" data-tone="{{ $tono }}"
           href="{{ route($rutaIndice, array_filter(['estado' => $estado, 'q' => $filtrosCategoria['q'] ?? null], fn ($valor) => filled($valor))) }}">
            <span>
                <span class="catalog-kpi-label">{{ $etiqueta }}</span>
                <strong class="catalog-kpi-value">{{ number_format($resumenCategorias[$clave], 0, ',', '.') }}</strong>
            </span>
            <span class="product-summary-symbol"><i data-lucide="{{ $icono }}" aria-hidden="true"></i></span>
        </a>
    @endforeach
</section>

@if($errors->has('activo'))
    <p class="notice error" role="alert">{{ $errors->first('activo') }}</p>
@endif

<section class="card product-list-card" aria-label="Listado de categorías">
    <form class="product-filters" action="{{ route($rutaIndice) }}" method="GET" aria-label="Filtros de categorías">
        <div class="product-filter-search">
            <label for="categoria-buscar">Buscar</label>
            <div>
                <i data-lucide="search" aria-hidden="true"></i>
                <input id="categoria-buscar" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="150" placeholder="Nombre o descripción">
            </div>
        </div>
        <label>Estado
            <select name="estado">
                <option value="">Todas</option>
                <option value="activo" @selected(($filtros['estado'] ?? null) === 'activo')>Activas</option>
                <option value="inactivo" @selected(($filtros['estado'] ?? null) === 'inactivo')>Inactivas</option>
            </select>
        </label>
        <div class="product-filter-actions">
            <button class="button" type="submit"><i data-lucide="list-filter" aria-hidden="true"></i>Filtrar</button>
            <a class="button secondary" href="{{ route($rutaIndice) }}">Limpiar</a>
        </div>
    </form>


    <div class="catalog-table-wrap" tabindex="0" role="region" aria-label="Registros de categorías">
        <table class="catalog-table product-table category-table">
            <thead><tr>
                <th scope="col">Categoría</th>
                <th scope="col">Descripción</th>
                @if($sucursalCategorias)<th scope="col">Productos en {{ $sucursalCategorias->nombre }}</th>@endif
                <th scope="col">Estado</th>
                @if($acciones)<th scope="col" class="actions">Acciones</th>@endif
            </tr></thead>
            <tbody>
                @forelse($registros as $registro)
                    @php
                        $clave = 'id_categoria';
                        $id = $registro->id_categoria;
                        $enUso = in_array($id, $categoriasEnUso, true);
                    @endphp
                    <tr>
                        <td><span class="product-table-code"><i data-lucide="tag" aria-hidden="true"></i><strong>{{ $registro->nombre }}</strong></span></td>
                        <td class="category-description">{{ filled($registro->descripcion) ? $registro->descripcion : '—' }}</td>
                        @if($sucursalCategorias)<td>{{ number_format($productosPorCategoria[$id] ?? 0, 0, ',', '.') }}</td>@endif
                        <td>
                            <span @class(['pill-status', 'off' => !$registro->activo])>
                                <span class="dot"></span>{{ $registro->activo ? 'Activa' : 'Inactiva' }}
                            </span>
                        </td>
                        @if($acciones)
                            <td class="actions">
                                <div class="product-table-actions">
                                    @if($sucursalCategorias)
                                        <a class="btn-sm" href="{{ route('catalogo-productos.index', ['categoria' => $id]) }}">
                                            <i data-lucide="package" aria-hidden="true"></i>Ver productos
                                        </a>
                                    @endif
                                    @if($puedeEditar)
                                        <a class="btn-sm" aria-haspopup="dialog" href="{{ route($rutaRecurso.'.edit', ['id' => $id] + $contextoCategoria) }}">
                                            <i data-lucide="pencil" aria-hidden="true"></i>Editar
                                        </a>
                                    @endif
                                    @if($registro->activo ? $puedeDesactivar : $puedeEditar)
                                        @if($registro->activo && $enUso)
                                            <button class="btn-sm warn" type="button" disabled aria-describedby="categoria-en-uso-{{ $id }}">Desactivar</button>
                                        @else
                                            @include('catalogo.accion-estado', ['parametrosRecurso' => $contextoCategoria])
                                        @endif
                                    @endif
                                </div>
                                @if($registro->activo && $enUso)
                                    <small id="categoria-en-uso-{{ $id }}">Reasigna o desactiva los productos activos vinculados.</small>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td class="product-table-empty" colspan="{{ 3 + (int) (bool) $sucursalCategorias + (int) $acciones }}">No se encontraron categorías.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <footer class="product-list-footer">
        <p>
            @if($registros->count())
                Mostrando {{ $registros->firstItem() }}–{{ $registros->lastItem() }} de {{ $registros->total() }} {{ $registros->total() === 1 ? 'categoría' : 'categorías' }}
            @else
                0 categorías
            @endif
        </p>
        @if($registros->hasPages())
            <nav class="product-page-nav" aria-label="Páginas de categorías">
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

@if($categoriaModal)
    <dialog id="categoria-modal" class="product-dialog category-dialog" aria-labelledby="categoria-modal-titulo"
            data-category-return="{{ $urlListadoCategoria }}" open>
        <header class="product-dialog-heading">
            <div class="category-dialog-title">
                <span class="category-dialog-icon"><i data-lucide="tags" aria-hidden="true"></i></span>
                <h2 id="categoria-modal-titulo">{{ $categoriaModal['registro'] ? 'Editar categoría' : 'Nueva categoría' }}</h2>
            </div>
            <a class="product-dialog-close" href="{{ $urlListadoCategoria }}" data-product-dialog-close aria-label="Cerrar formulario de categoría">
                <i data-lucide="x" aria-hidden="true"></i>
            </a>
        </header>
        <div class="product-dialog-body">
            @include('catalogo.categorias.formulario', ['categoria' => $categoriaModal['registro']])
        </div>
    </dialog>
@endif
</div>
@endsection
