@extends('layouts.panel')

@section('title', 'Asignaciones de productos')

@section('content')
<div class="mn-module" data-commercial-theme="{{ $commercialTheme }}">
    <header class="product-module-header">
        <div class="product-module-title">
            <h1>Asignaciones de productos</h1>
            <p>{{ $sucursal->nombre }} · {{ $resumen->sin_asignar }} productos activos sin asignar
                @if($verSaldo) · {{ $resumen->saldo_cero }} asignados con saldo cero @endif
            </p>
        </div>
        <a class="button secondary" href="{{ route('catalogo-productos.index') }}">Volver a Productos</a>
    </header>
    <section class="card product-list-card" aria-label="Productos por asignación">
        <form class="catalog-toolbar" method="GET" action="{{ route('catalogo-productos.asignaciones') }}">
            <label>Buscar producto <input name="q" value="{{ $buscar }}" type="search" maxlength="150"></label>
            <button class="button" type="submit">Buscar</button>
        </form>
        <div class="catalog-table-wrap" tabindex="0" role="region" aria-label="Lista de asignaciones">
            <table class="catalog-table">
                <thead><tr><th scope="col">Producto</th><th scope="col">Código de barras</th><th scope="col">Situación</th><th scope="col">Acción</th></tr></thead>
                <tbody>
                @forelse($registros as $producto)
                    <tr>
                        <td>{{ $producto->nombre }}</td>
                        <td>{{ $producto->codigo_barras ?: '—' }}</td>
                        <td>{{ $producto->id_sucursal ? ($verSaldo && (float) $producto->cantidad_disponible === 0.0 ? 'Asignado con saldo cero' : 'Asignado') : 'Sin asignar' }}</td>
                        <td>
                            @unless($producto->id_sucursal)
                                <form method="POST" action="{{ route('catalogo-productos.asignaciones.store', $producto->id_producto) }}">
                                    @csrf
                                    <input name="sucursal" type="hidden" value="{{ $sucursal->id }}">
                                    <input name="q" type="hidden" value="{{ $buscar }}">
                                    <input name="page" type="hidden" value="{{ $registros->currentPage() }}">
                                    <button class="btn-sm primary" type="submit">Asignar a la sucursal</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">No se encontraron productos.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($registros->hasPages())<div class="catalog-toolbar">{{ $registros->links() }}</div>@endif
    </section>
</div>
@endsection
