@extends('layouts.panel')

@section('title', $tituloArea)

@section('content')
<div class="mn-module" data-module="catalogo-operativo" data-commercial-theme="{{ $commercialTheme }}">
    @if($seccion === 'productos')
        @include('catalogo.productos-panel')

    @else
        <div class="page-heading">
            <div>
                <h1>{{ $tituloArea }}</h1>
                <p>{{ match ($moduloNavegacion) {
                    'proveedores' => 'Directorio de proveedores para las compras.',
                    'inventario' => $sucursal ? 'Existencias y movimientos · '.$sucursal->nombre : 'Selecciona la sucursal que quieres consultar.',
                    'catalogo-categorias' => 'Clasifica los productos del catálogo.',
                    'catalogo-presentaciones' => 'Gestiona empaques, conversiones y precios por presentación.',
                    'catalogo-unidades' => 'Gestiona las unidades de medida que utilizan los productos.',
                } }}</p>
            </div>
            @if($esCatalogo && $puedeCrear)
                <a class="button" href="{{ route($rutaRecurso.'.create', $parametrosRecurso + ($seccion === 'presentaciones' && $productoFiltrado ? ['producto' => $filtros['producto']] : [])) }}">
                    {{ match ($seccion) {
                        'categorias' => 'Nueva categoría', 'unidades' => 'Nueva unidad',
                        'proveedores' => 'Nuevo proveedor', 'presentaciones' => 'Nueva presentación'
                    } }}
                </a>
            @endif
        </div>

        @if(count($secciones) > 1)
            <nav class="catalog-tabs" aria-label="Secciones de {{ $tituloArea }}">
                @foreach($secciones as $codigo => $etiqueta)
                    <a href="{{ route($rutaIndice, ['seccion' => $codigo] + \Illuminate\Support\Arr::only($filtros, ['producto'])) }}" @class(['catalog-tab', 'is-active' => $seccion === $codigo]) @if($seccion === $codigo) aria-current="page" @endif>{{ $etiqueta }}</a>
                @endforeach
            </nav>
        @endif

        @if(!$esCatalogo && !$sucursal)
            <section class="card form-card"><h2>{{ $secciones[$seccion] }}</h2><p>Selecciona una sucursal autorizada para consultar sus datos.</p></section>
        @else
            <section class="card" aria-labelledby="catalogo-section-title">
                <div class="catalog-section-head">
                    <div>
                        <h2 id="catalogo-section-title">{{ $esCatalogo ? 'Listado' : $secciones[$seccion] }}</h2>
                        @if($productoFiltrado)<p>Presentaciones de {{ $productoFiltrado }}</p>@endif
                        @if($sucursal)<p>{{ $sucursal->nombre }}</p>@endif
                    </div>
                </div>
                <form class="catalog-toolbar" method="GET"
                      action="{{ route($rutaIndice) }}">
                    @unless($esCatalogo)<input type="hidden" name="seccion" value="{{ $seccion }}">@endunless
                    @if((!$esCatalogo || $seccion === 'presentaciones') && isset($filtros['producto']))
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
                        <a class="button secondary" href="{{ route($rutaIndice, $esCatalogo ? [] : ['seccion' => $seccion]) }}">Limpiar</a>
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
    @endif
</div>
@endsection
