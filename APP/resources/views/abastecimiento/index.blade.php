@extends('layouts.panel')

@section('title', 'Abastecimiento')

@section('content')
<div class="mn-module" data-module="abastecimiento-operativo" data-commercial-theme="{{ $commercialTheme }}">
    <div class="page-heading">
        <div>
            <span class="eyebrow">INVENTARIO</span>
            <h1>Abastecimiento</h1>
            <p>Compras a proveedores y recepciones de inventario{{ $sucursal ? ' · '.$sucursal->nombre : '' }}</p>
        </div>
        @if($puedeCrear)
            <a class="button" href="{{ route('abastecimiento.create', $tipo) }}">{{ $tipo === 'compras' ? 'Registrar compra' : 'Recepción directa' }}</a>
        @endif
    </div>

    <nav class="catalog-tabs" aria-label="Secciones de abastecimiento">
        @foreach($secciones as $codigo => $etiqueta)
            <a href="{{ route('abastecimiento.index', ['seccion' => $codigo]) }}" @class(['catalog-tab', 'is-active' => $tipo === $codigo]) @if($tipo === $codigo) aria-current="page" @endif>{{ $etiqueta }}</a>
        @endforeach
        @can('module', ['catalogo-productos'])
            <a class="catalog-tab" href="{{ route('catalogo-productos.index', ['seccion' => 'proveedores']) }}">Proveedores</a>
        @endcan
        @if($puedeConsultarExistencias)
            <a class="catalog-tab" href="{{ route('catalogo-productos.index', ['seccion' => 'stock']) }}">Existencias</a>
        @endif
    </nav>

    @if(!$sucursal)
        <section class="card form-card"><h2>Selecciona una sucursal</h2><p>Elige una sucursal autorizada en el encabezado para consultar sus documentos.</p></section>
    @else
        <section class="card form-card ab-docs">
            <h2>{{ $secciones[$tipo] }}</h2>
            <form class="catalog-toolbar" method="GET" action="{{ route('abastecimiento.index') }}">
                <input type="hidden" name="seccion" value="{{ $tipo }}">
                <div class="catalog-toolbar-left">
                    <label>Buscar<input name="q" type="search" maxlength="200" placeholder="Folio, proveedor o documento" value="{{ $filtros['q'] ?? '' }}"></label>
                    <label>Estado
                        <select name="estado">
                            <option value="">Todos</option>
                            @foreach($estados as $estado => $nombre)
                                <option value="{{ $estado }}" @selected(($filtros['estado'] ?? null) === $estado)>{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Desde<input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}"></label>
                    <label>Hasta<input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}"></label>
                </div>
                <div class="actions">
                    <button class="button" type="submit">Filtrar</button>
                    <a class="button secondary" href="{{ route('abastecimiento.index', ['seccion' => $tipo]) }}">Limpiar</a>
                </div>
            </form>
            @include('abastecimiento._errores')
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Folio</th><th>Proveedor</th><th>Fecha</th><th>Estado</th><th>Total (Bs)</th><th>Detalle</th></tr></thead>
                    <tbody>
                        @forelse($documentos as $documento)
                            @php($esCompra = $tipo === 'compras')
                            @php($id = $esCompra ? $documento->id_compra : $documento->id_entrada)
                            <tr>
                                <td><strong>{{ $documento->folio ?? 'Entrada '.$id }}</strong>@if($documento->numero_documento)<small>{{ $documento->numero_documento }}</small>@endif</td>
                                <td>{{ $documento->proveedor }}</td>
                                <td>{{ $esCompra ? $documento->fecha_compra : $documento->fecha_entrada }}</td>
                                <td><span @class(['ab-status', 'ab-status--'.$documento->estado])>{{ $estados[$documento->estado] }}</span></td>
                                <td>{{ number_format($documento->total_compra, 2, ',', '.') }}</td>
                                <td><a href="{{ route('abastecimiento.show', [$tipo, $id]) }}" aria-label="Ver {{ $documento->folio ?? 'entrada '.$id }}">Ver detalle</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6">No hay documentos para los filtros seleccionados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($documentos->hasPages())<div class="ab-pagination">{{ $documentos->links() }}</div>@endif
        </section>
    @endif
</div>
@endsection
