@extends('layouts.panel')
@section('title', 'Ventas y comprobantes')
@section('content')
<div class="page-heading">
    <div><h1>Ventas y comprobantes</h1><p>{{ $sucursal->nombre }}</p></div>
    <a class="button secondary" href="{{ route('operacion-comercial.index') }}#pos">Ir al POS</a>
</div>
<form method="GET" class="filter-bar">
    <label>Folio<input type="search" name="folio" maxlength="30" value="{{ request('folio') }}" placeholder="POS-00000001"></label>
    <button type="submit" class="button">Buscar</button>
</form>
<section class="op-card">
    <div class="op-table-wrap">
        <table class="op-table">
            <thead><tr><th>Folio</th><th>Fecha</th><th>Cliente</th><th>Total (Bs)</th><th>Comprobante</th></tr></thead>
            <tbody>
                @forelse($ventas as $venta)
                    <tr><td>{{ $venta->numero_ticket }}</td><td>{{ $venta->fecha_venta->format('d/m/Y H:i') }}</td>
                        <td>{{ $venta->snapshot_cliente ?: 'Mostrador' }}</td><td>{{ $venta->total }}</td>
                        <td><a href="{{ route('pos.ventas.comprobante', $venta) }}">Ver comprobante</a></td></tr>
                @empty
                    <tr><td colspan="5">No hay ventas cobradas para esta consulta.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $ventas->links() }}
</section>
@endsection
