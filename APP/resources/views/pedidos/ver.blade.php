@extends('layouts.panel')
@section('title', 'Detalle de pedido')
@section('content')
<div class="page-heading">
    <div><h1>{{ $pedido->numero_pedido }}</h1><p>{{ $pedido->snapshot_cliente }} · {{ $sucursal->nombre }} · {{ $pedido->estado->nombre }}</p></div>
    <a class="button secondary" href="{{ route('pedidos.index') }}">Volver a pedidos</a>
</div>
<section class="op-card">
    <div class="op-card-body">
        <p>Recojo programado {{ $pedido->programacion?->fecha_programada ?? 'Sin fecha' }} {{ $pedido->programacion?->hora_programada }}</p>
        @if($pedido->observaciones) <p>{{ $pedido->observaciones }}</p> @endif
    </div>
    <div class="op-table-wrap">
        <table class="op-table">
            <thead><tr><th>Producto</th><th>Presentación</th><th>Cantidad</th><th>Unidad base</th><th>Subtotal (Bs)</th></tr></thead>
            <tbody>
            @foreach($pedido->detalles as $detalle)
                <tr><td>{{ $detalle->descripcion }}</td><td>{{ $detalle->presentacion ?? 'Unidad base' }}</td>
                    <td>{{ $detalle->cantidad }}</td><td>{{ $detalle->cantidad_base }} {{ $detalle->unidad_base }}</td><td>{{ $detalle->subtotal }}</td></tr>
            @endforeach
            </tbody>
            <tfoot><tr><th colspan="4">Total</th><td>Bs {{ number_format((float) $pedido->total, 2, ',', '.') }}</td></tr></tfoot>
        </table>
    </div>
</section>
<div class="op-grid">
    @if($pedido->estado->codigo === 'pendiente' && $puedeReservar)
        <form action="{{ route('pedidos.reserva', $pedido) }}" method="POST" class="op-card op-card-body">
            @csrf
            <label>Reservar hasta<input type="datetime-local" name="vence_en" value="{{ old('vence_en', $pedido->programacion?->fecha_programada && $pedido->programacion?->hora_programada ? $pedido->programacion->fecha_programada.'T'.substr($pedido->programacion->hora_programada, 0, 5) : '') }}" required></label>
            <button type="submit" class="button">Confirmar reserva</button>
        </form>
    @endif
    @if($pedido->estado->codigo === 'confirmado' && $puedePreparar)
        <form action="{{ route('pedidos.listo', $pedido) }}" method="POST" class="op-card op-card-body">
            @csrf <button type="submit" class="button">Marcar listo</button>
        </form>
    @endif
    @if(in_array($pedido->estado->codigo, ['confirmado', 'listo'], true) && $puedePreparar)
        <section class="op-card op-card-body">
            <h2>Entrega y cobro</h2>
            @if($caja && $formas->isNotEmpty())
                <form action="{{ route('pedidos.entregar', $pedido) }}" method="POST">
                    @csrf
                    <input name="id_sesion" type="hidden" value="{{ $caja->getKey() }}">
                    <label>Forma de pago<select name="id_forma_pago" required>
                        @foreach($formas as $forma)<option value="{{ $forma->id_forma_pago }}">{{ $forma->nombre }}</option>@endforeach
                    </select></label>
                    <label>Efectivo recibido<input name="recibido" type="number" min="0.01" step="0.01" value="{{ old('recibido') }}" placeholder="Opcional si el importe es exacto"></label>
                    <button type="submit" class="button">Cobrar y entregar</button>
                </form>
            @else
                <p class="notice">Se necesita una caja abierta y una forma de pago activa para entregar.</p>
            @endif
        </section>
    @endif
    @if(in_array($pedido->estado->codigo, ['pendiente', 'confirmado', 'listo', 'no_recogido'], true) && $puedePreparar)
        <form action="{{ route('pedidos.cancelacion', $pedido) }}" method="POST" class="op-card op-card-body">
            @csrf <button type="submit" class="button secondary">Cancelar pedido y liberar reserva</button>
        </form>
    @endif
</div>
@if($pedido->id_venta && Gate::allows('module', ['operacion-comercial']))
    <p><a class="button" href="{{ route('pos.ventas.comprobante', $pedido->id_venta) }}">Ver comprobante</a></p>
@endif
@endsection
