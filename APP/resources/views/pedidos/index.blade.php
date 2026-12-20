@extends('layouts.panel')
@section('title', 'Pedidos anticipados')
@section('content')
<div class="page-heading">
    <div><h1>Pedidos anticipados</h1><p>Registra encargos, reserva mercadería y verifica las entregas.</p></div>
    @if($sucursal && Gate::allows('module', ['pedidos', 'w']))
        <a class="button" href="{{ route('pedidos.crear') }}">Nuevo pedido</a>
    @endif
</div>
@if($pedidos)
    <form method="GET" class="filter-bar">
        <label>Estado<select name="estado">
            <option value="">Todos</option>
            @foreach($estados as $estado)
                <option value="{{ $estado->codigo }}" @selected(request('estado') === $estado->codigo)>{{ $estado->nombre }}</option>
            @endforeach
        </select></label>
        <button class="button" type="submit">Filtrar</button>
    </form>
    <section class="op-card">
        <div class="op-table-wrap">
            <table class="op-table">
                <thead><tr><th>Folio</th><th>Cliente</th><th>Recojo programado</th><th>Total (Bs)</th><th>Estado</th><th>Detalle</th></tr></thead>
                <tbody>
                    @forelse($pedidos as $pedido)
                        <tr>
                            <td>{{ $pedido->numero_pedido }}</td><td>{{ $pedido->snapshot_cliente }}</td>
                            <td>{{ $pedido->programacion?->fecha_programada }} {{ $pedido->programacion?->hora_programada }}</td>
                            <td>{{ number_format((float) $pedido->total, 2, ',', '.') }}</td><td>{{ $pedido->estado->nombre }}</td>
                            <td><a href="{{ route('pedidos.ver', $pedido) }}">Ver pedido</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No hay pedidos para el filtro seleccionado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $pedidos->links() }}
    </section>
@else
    <p class="notice">Selecciona una sucursal para consultar sus pedidos.</p>
@endif
@endsection
