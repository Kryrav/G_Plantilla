@extends('layouts.panel')

@section('title', $tipo === 'compras' ? 'Compras' : 'Almacén')

@section('content')
<div class="mn-module" data-module="abastecimiento-operativo" data-commercial-theme="{{ $commercialTheme }}">
    <div class="page-heading">
        <div>
            <h1>{{ $tipo === 'compras' ? 'Compras' : 'Almacén' }}</h1>
            <p>{{ $tipo === 'compras' ? 'Órdenes y seguimiento de entregas' : 'Recepción de mercadería por lote' }}{{ $sucursal ? ' · '.$sucursal->nombre : '' }}</p>
        </div>
        @if($puedeCrear)
            <div class="actions ab-submit">
                @if($tipo === 'compras')
                    <a class="button" href="{{ route('abastecimiento.create', $tipo) }}">Registrar compra</a>
                @else
                    <a class="button" href="{{ route('almacen.pendientes') }}">Recibir compra</a>
                    @if($puedeRecepcionDirecta)
                        <a class="button secondary" href="{{ route('abastecimiento.create', $tipo) }}">Recepción directa</a>
                    @endif
                @endif
            </div>
        @endif
    </div>

    @if($tipo === 'compras')
        @can('module', ['proveedores'])
            <nav class="catalog-tabs" aria-label="Secciones de compras">
                <a class="catalog-tab is-active" href="{{ route('abastecimiento.index') }}" aria-current="page">Órdenes de compra</a>
                <a class="catalog-tab" href="{{ route('proveedores.index') }}">Proveedores</a>
            </nav>
        @endcan
    @endif

    @if(!$sucursal)
        <section class="card form-card"><h2>Selecciona una sucursal</h2><p>Elige una sucursal autorizada en el encabezado para consultar sus documentos.</p></section>
    @else
        <section class="card form-card ab-docs">
            <h2>{{ $tipo === 'compras' ? 'Órdenes de compra' : 'Historial de recepciones' }}</h2>
            <form class="catalog-toolbar" method="GET" action="{{ route($moduloNavegacion.'.index') }}">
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
                    <a class="button secondary" href="{{ route($moduloNavegacion.'.index') }}">Limpiar</a>
                </div>
            </form>
            @include('abastecimiento._errores')
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Folio</th><th>Proveedor</th><th>Fecha</th><th>Estado</th>@if($puedeVerCostos)<th>Total (Bs)</th>@endif<th>Detalle</th></tr></thead>
                    <tbody>
                        @forelse($documentos as $documento)
                            @php($esCompra = $tipo === 'compras')
                            @php($id = $esCompra ? $documento->id_compra : $documento->id_entrada)
                            <tr>
                                <td><strong>{{ $documento->folio ?? 'Entrada '.$id }}</strong>@if($documento->numero_documento)<small>{{ $documento->numero_documento }}</small>@endif</td>
                                <td>{{ $documento->proveedor }}</td>
                                <td>{{ $esCompra ? $documento->fecha_compra : $documento->fecha_entrada }}</td>
                                <td><span @class(['ab-status', 'ab-status--'.$documento->estado])>{{ $estados[$documento->estado] }}</span></td>
                                @if($puedeVerCostos)<td>{{ number_format($documento->total_compra, 2, ',', '.') }}</td>@endif
                                <td><a href="{{ route('abastecimiento.show', [$tipo, $id]) }}" aria-label="Ver {{ $documento->folio ?? 'entrada '.$id }}">Ver detalle</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $puedeVerCostos ? 6 : 5 }}">No hay documentos para los filtros seleccionados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($documentos->hasPages())<div class="ab-pagination">{{ $documentos->links() }}</div>@endif
        </section>
    @endif
</div>
@endsection
