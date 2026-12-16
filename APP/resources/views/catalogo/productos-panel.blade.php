@php
    $contexto = \Illuminate\Support\Arr::only($filtrosFicha, ['por_pagina']);
    $baseRapida = \Illuminate\Support\Arr::only($filtrosFicha, ['q', 'categoria']) + $contexto;
    $estadoRapido = \Illuminate\Support\Arr::only($filtrosFicha, ['estado', 'foto', 'stock']);
    $filtrosRapidos = [
        ['Todos', 'total', []],
        ...($verStockCatalogo ? [['Con bajo stock', 'bajo_stock', ['stock' => 'bajo']]] : []),
        ['Sin foto', 'sin_foto', ['foto' => 'sin']],
        ['Activos', 'activos', ['estado' => 'activo']],
        ['Inactivos', 'inactivos', ['estado' => 'inactivo']],
    ];
    $tarjetas = [
        ['Total de productos', 'total', 'package', $sucursalCatalogo?->nombre ?? 'Sin sucursal activa', [], 'neutral'],
        ['Activos', 'activos', 'circle-check', 'Disponibles para operar', ['estado' => 'activo'], 'positive'],
        ...($verStockCatalogo
            ? [['Bajo stock', 'bajo_stock', 'triangle-alert', $sucursalCatalogo->nombre, ['stock' => 'bajo'], 'warning']]
            : [['Inactivos', 'inactivos', 'circle-minus', 'Fuera de operación', ['estado' => 'inactivo'], 'neutral']]),
        ['Sin foto', 'sin_foto', 'camera-off', 'Revisar imágenes', ['foto' => 'sin'], 'attention'],
        ...($verPresentaciones
            ? [['Presentaciones', 'presentaciones', 'package-open', 'De productos de la sucursal', [], 'neutral']]
            : []),
    ];
@endphp

<header class="product-module-header">
    <div class="product-module-title">
        <h1>{{ $tituloArea }}</h1>
        <p>
            @if($sucursalCatalogo)
                Productos y presentaciones de {{ $sucursalCatalogo->nombre }}.
            @else
                Selecciona una sucursal activa asignada en la barra superior.
            @endif
        </p>
    </div>
    @if($sucursalCatalogo || $puedeCrear)
        <div class="product-module-actions">
            @if($sucursalCatalogo && $puedeEditar)
                <a class="button secondary" href="{{ route('catalogo-productos.asignaciones') }}">Asignaciones por sucursal</a>
            @endif
            @if($sucursalCatalogo && ($puedeCrear || $puedeEditar))
                <a class="button secondary" href="{{ route('catalogo-productos.importar') }}">
                    <i data-lucide="upload" aria-hidden="true"></i>Importar
                </a>
            @endif
            @if($sucursalCatalogo)
                <a class="button secondary" href="{{ route('catalogo-productos.exportar', \Illuminate\Support\Arr::except($filtrosFicha, ['page', 'por_pagina'])) }}">
                    <i data-lucide="download" aria-hidden="true"></i>Exportar
                </a>
            @endif
            @if($puedeCrear)
                <button type="button" class="button secondary" aria-haspopup="dialog" data-product-dialog-open="producto-guia">
                    <i data-lucide="book-open-text" aria-hidden="true"></i>Ver ejemplo
                </button>
                <a class="button" href="{{ route($rutaRecurso.'.create', $parametrosRecurso + $filtrosFicha) }}" aria-haspopup="dialog"
                   data-product-dialog-open="producto-alta">
                    <i data-lucide="plus" aria-hidden="true"></i>Nuevo producto
                </a>
            @endif
        </div>
    @endif
</header>

<section class="catalog-kpis products-summary" aria-label="Resumen del catálogo">
    @foreach($tarjetas as [$etiqueta, $clave, $icono, $detalle, $destino, $tono])
        @php($cantidad = number_format($resumenProductos[$clave], 0, ',', '.'))
        <a class="catalog-kpi product-summary-card" data-tone="{{ $tono }}"
           href="{{ $clave === 'presentaciones' ? route('catalogo-presentaciones.index') : route($rutaIndice, $destino + $contexto) }}"
           aria-label="{{ $clave === 'sin_foto' ? 'Sin foto registrada' : $etiqueta }}: {{ $cantidad }}">
            <span>
                <span class="catalog-kpi-label">{{ $etiqueta }}</span>
                <strong class="catalog-kpi-value">{{ $cantidad }}</strong>
                <span class="product-summary-detail">{{ $detalle }}</span>
            </span>
            <span class="product-summary-symbol"><i data-lucide="{{ $icono }}" aria-hidden="true"></i></span>
        </a>
    @endforeach
</section>

<section class="card product-list-card" aria-label="Listado de productos">
    <form class="product-filters" method="GET" action="{{ route($rutaIndice) }}" aria-label="Filtros de productos">
        @if(isset($filtros['por_pagina']))
            <input type="hidden" name="por_pagina" value="{{ $registros->perPage() }}">
        @endif
        @if(($filtros['stock'] ?? null) === 'bajo')
            <input type="hidden" name="stock" value="bajo">
        @endif
        <div class="product-filter-search">
            <label for="producto-buscar">Buscar</label>
            <div>
                <i data-lucide="search" aria-hidden="true"></i>
                <input id="producto-buscar" name="q" type="search" value="{{ $filtros['q'] ?? '' }}" maxlength="150"
                       placeholder="Nombre o código de barras">
            </div>
        </div>
        <div>
            <label for="catalogo-filtro-categoria">Categoría</label>
            <select id="catalogo-filtro-categoria" name="categoria" data-catalogo-buscador>
                <option value="">Todas</option>
                @foreach($categorias as $clave => $categoria)
                    <option value="{{ $clave }}" @selected(($filtros['categoria'] ?? null) == $clave)>{{ $categoria }}</option>
                @endforeach
            </select>
        </div>
        <label>Estado
            <select name="estado">
                <option value="">Todos</option>
                <option value="activo" @selected(($filtros['estado'] ?? null) === 'activo')>Activos</option>
                <option value="inactivo" @selected(($filtros['estado'] ?? null) === 'inactivo')>Inactivos</option>
            </select>
        </label>

        <label>Foto
            <select name="foto">
                <option value="">Todas</option>
                <option value="con" @selected(($filtros['foto'] ?? null) === 'con')>Con foto</option>
                <option value="sin" @selected(($filtros['foto'] ?? null) === 'sin')>Sin foto</option>
            </select>
        </label>
        <div class="product-filter-actions">
            <button class="button" type="submit"><i data-lucide="list-filter" aria-hidden="true"></i>Filtrar</button>
            <a class="button secondary" href="{{ route($rutaIndice) }}">Limpiar</a>
        </div>
    </form>
    <nav class="product-quick-filters" aria-label="Filtros rápidos de productos">
        @foreach($filtrosRapidos as [$etiqueta, $clave, $valores])
            <a href="{{ route($rutaIndice, $valores + $baseRapida) }}"
               @if($valores == $estadoRapido) aria-current="true" @endif>
                {{ $etiqueta }} <span>({{ number_format($resumenProductos[$clave], 0, ',', '.') }})</span>
            </a>
        @endforeach
    </nav>

    @include('catalogo.productos-tabla')

    <footer class="product-list-footer">
        <p>
            @if($registros->count())
                Mostrando {{ $registros->firstItem() }}–{{ $registros->lastItem() }} de {{ $registros->total() }} {{ $registros->total() === 1 ? 'producto' : 'productos' }}
            @else
                {{ $registros->total() }} productos
            @endif
        </p>
        <div class="product-list-pagination">
            @if($registros->hasPages())
                <nav class="product-page-nav" aria-label="Páginas de productos">
                    @if($registros->previousPageUrl())
                        <a class="button secondary" href="{{ $registros->previousPageUrl() }}" rel="prev" aria-label="Página anterior">‹</a>
                    @endif
                    <span aria-current="page">{{ $registros->currentPage() }} de {{ $registros->lastPage() }}</span>
                    @if($registros->nextPageUrl())
                        <a class="button secondary" href="{{ $registros->nextPageUrl() }}" rel="next" aria-label="Página siguiente">›</a>
                    @endif
                </nav>
            @endif
            <form action="{{ route($rutaIndice) }}" method="GET" aria-label="Tamaño de página">
                @foreach(\Illuminate\Support\Arr::except($filtrosFicha, ['page', 'por_pagina']) as $campo => $valor)
                    <input type="hidden" name="{{ $campo }}" value="{{ $valor }}">
                @endforeach
                <select name="por_pagina" aria-label="Productos por página">
                    @foreach([10, 20, 50] as $cantidad)
                        <option value="{{ $cantidad }}" @selected($registros->perPage() === $cantidad)>{{ $cantidad }} por página</option>
                    @endforeach
                </select>
                <button class="button secondary" type="submit">Aplicar</button>
            </form>
        </div>
    </footer>
</section>

@if($modalProducto)
    @include('catalogo.producto-dialogos')
@endif
