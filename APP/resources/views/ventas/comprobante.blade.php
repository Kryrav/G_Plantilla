<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Comprobante {{ $venta->numero_ticket }}</title>
    <style>
        body { font: 15px/1.5 system-ui, sans-serif; color: #17232e; margin: 2rem auto; padding: 0 1rem; max-width: 44rem; }
        table { border-collapse: collapse; width: 100%; margin-block: 1rem; }
        th, td { padding: .5rem; border-bottom: 1px solid #b9c3ca; text-align: left; }
        th:last-child, td:last-child { text-align: right; }
        button { margin-right: 1rem; }
        @media print { body { margin: 0; } .acciones { display: none; } }
    </style>
</head>
<body>
    <main>
        <h1>Comprobante interno</h1>
        <p><strong>{{ $sucursal->nombre }}</strong><br>{{ $venta->numero_ticket }} · {{ $venta->fecha_venta->format('d/m/Y H:i') }}<br>{{ $venta->snapshot_cliente ?: 'Cliente de mostrador' }}</p>
        <table>
            <thead><tr><th>Producto</th><th>Cantidad</th><th>Precio (Bs)</th><th>Subtotal (Bs)</th></tr></thead>
            <tbody>
                @foreach($venta->detalles as $detalle)
                    <tr><td>{{ $detalle->descripcion }} @if($detalle->presentacion) · {{ $detalle->presentacion }} @endif</td>
                        <td>{{ $detalle->cantidad }} {{ $detalle->presentacion ? '' : $detalle->unidad_base }}</td>
                        <td>{{ $detalle->precio_unitario }}</td><td>{{ $detalle->subtotal }}</td></tr>
                @endforeach
            </tbody>
            <tfoot><tr><th colspan="3">Total</th><td>Bs {{ $venta->total }}</td></tr></tfoot>
        </table>
        @foreach($pagos as $pago)
            <p>{{ $pago->forma }} · Bs {{ $pago->monto }} @if($pago->cambio > 0) · Cambio Bs {{ $pago->cambio }} @endif</p>
        @endforeach
        <p>Documento interno sin valor fiscal.</p>
        <div class="acciones">
            <button type="button" onclick="window.print()">Imprimir comprobante</button>
            <a href="{{ route('pos.ventas.index') }}">Volver a ventas</a>
        </div>
    </main>
</body>
</html>
