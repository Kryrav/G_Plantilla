@extends('layouts.panel')

@section('title', 'Catálogo de productos')

@section('content')
<div class="mn-module" data-module="catalogo-operativo" data-commercial-theme="{{ $commercialTheme }}">
    <div class="page-heading">
        <div>
            <span class="eyebrow">INVENTARIO</span>
            <h1>Catálogo de productos</h1>
            <p>{{ $esCatalogo ? 'Gestiona los datos de catálogo para las sucursales.' : 'Consulta inventario y movimientos de la sucursal activa.' }}</p>
        </div>
        @if($esCatalogo && $puedeCrear)
            <a class="button" href="{{ route('catalogo-productos.create', ['entidad' => $seccion] + ($seccion === 'presentaciones' && $productoFiltrado ? ['producto' => $filtros['producto']] : [])) }}">
                {{ match ($seccion) {
                    'productos' => 'Nuevo producto', 'categorias' => 'Nueva categoría', 'unidades' => 'Nueva unidad',
                    'proveedores' => 'Nuevo proveedor', 'presentaciones' => 'Nueva presentación'
                } }}
            </a>
        @endif
    </div>

    <nav class="catalog-tabs" aria-label="Secciones del catálogo">
        @foreach($secciones as $codigo => $etiqueta)
            <a href="{{ route('catalogo-productos.index', ['seccion' => $codigo]) }}" @class(['catalog-tab', 'is-active' => $seccion === $codigo]) @if($seccion === $codigo) aria-current="page" @endif>{{ $etiqueta }}</a>
        @endforeach
    </nav>

    @if(!$esCatalogo && !$sucursal)
        <section class="card form-card"><h2>{{ $secciones[$seccion] }}</h2><p>Selecciona una sucursal autorizada para consultar sus datos.</p></section>
    @else
        <section class="card" aria-labelledby="catalogo-section-title">
            <div class="catalog-section-head">
                <div>
                    <h2 id="catalogo-section-title">{{ $secciones[$seccion] }}</h2>
                    @if($productoFiltrado)<p>Presentaciones de {{ $productoFiltrado }}</p>@endif
                    @if($sucursal)<p>{{ $sucursal->nombre }}</p>@endif
                </div>
            </div>
            <form class="catalog-toolbar" method="GET" action="{{ route('catalogo-productos.index') }}">
                <input type="hidden" name="seccion" value="{{ $seccion }}">
                @if($seccion === 'presentaciones' && isset($filtros['producto']))
                    <input type="hidden" name="producto" value="{{ $filtros['producto'] }}">
                @endif
                <div class="catalog-toolbar-left">
                    <label>Buscar<input name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="150"></label>
                    @if($esCatalogo)
                        <label>Estado
                            <select name="estado">
                                <option value="">Todos</option>
                                <option value="activo" @selected(($filtros['estado'] ?? '') === 'activo')>Activos</option>
                                <option value="inactivo" @selected(($filtros['estado'] ?? '') === 'inactivo')>Inactivos</option>
                            </select>
                        </label>
                    @endif
                    @if($seccion === 'productos')
                        <label>Categoría
                            <select name="categoria">
                                <option value="">Todas</option>
                                @foreach($categorias as $clave => $categoria)
                                    <option value="{{ $clave }}" @selected(($filtros['categoria'] ?? null) == $clave)>{{ $categoria }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                    @if($seccion === 'kardex')
                        <label>Movimiento
                            <select name="tipo">
                                <option value="">Todos</option>
                                @foreach($tiposMovimiento as $clave => $tipo)
                                    <option value="{{ $clave }}" @selected(($filtros['tipo'] ?? '') === $clave)>{{ $tipo }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Desde<input name="desde" type="date" value="{{ $filtros['desde'] ?? '' }}"></label>
                        <label>Hasta<input name="hasta" type="date" value="{{ $filtros['hasta'] ?? '' }}"></label>
                    @endif
                </div>
                <div class="catalog-toolbar-right">
                    <a class="button secondary" href="{{ route('catalogo-productos.index', ['seccion' => $seccion]) }}">Limpiar</a>
                    <button class="button" type="submit">Filtrar</button>
                </div>
            </form>

            @if($esCatalogo)
                @include('catalogo.listado')
            @else
                @include('catalogo.inventario')
            @endif

            @if($registros->hasPages())
                <div class="catalog-toolbar">{{ $registros->links() }}</div>
            @endif
        </section>
    @endif
</div>
@endsection
