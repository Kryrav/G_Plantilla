@extends('layouts.panel')

@section('title', 'Compras por recibir')

@section('content')
<div class="mn-module" data-module="abastecimiento-operativo" data-commercial-theme="{{ $commercialTheme }}">
    <div class="page-heading">
        <div>
            <a class="ab-back" href="{{ route('almacen.index') }}">← Almacén</a>
            <h1>Compras por recibir</h1>
            <p>{{ $sucursal->nombre }} · Selecciona el folio de la mercadería recibida.</p>
        </div>
    </div>

    <section class="card form-card ab-docs">
        <form class="catalog-toolbar" method="GET" action="{{ route('almacen.pendientes') }}">
            <div class="catalog-toolbar-left">
                <label>Buscar por folio<input name="q" type="search" maxlength="50" value="{{ $filtro['q'] ?? '' }}"></label>
            </div>
            <div class="actions">
                <button class="button" type="submit">Buscar</button>
                <a class="button secondary" href="{{ route('almacen.pendientes') }}">Limpiar</a>
            </div>
        </form>
        @include('abastecimiento._errores')
        <div class="table-scroll">
            <table>
                <thead><tr><th scope="col">Folio</th><th scope="col">Proveedor</th><th scope="col">Fecha</th><th scope="col">Estado</th><th scope="col">Acción</th></tr></thead>
                <tbody>
                    @forelse($compras as $compra)
                        <tr>
                            <td><strong>{{ $compra->folio }}</strong></td>
                            <td>{{ $compra->proveedor }}</td>
                            <td>{{ $compra->fecha_compra }}</td>
                            <td><span class="ab-status ab-status--{{ $compra->estado }}">{{ $estados[$compra->estado] }}</span></td>
                            <td><a href="{{ route('abastecimiento.create', ['tipo' => 'recepciones', 'compra' => $compra->id_compra]) }}">Registrar recepción</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No hay compras pendientes para esta consulta.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($compras->hasPages())<div class="ab-pagination">{{ $compras->links() }}</div>@endif
    </section>
</div>
@endsection
