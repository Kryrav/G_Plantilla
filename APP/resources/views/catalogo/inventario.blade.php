@php
    $columnas = match ($seccion) {
        'stock' => ['Producto', 'Unidad', 'Saldo físico', 'Reservado', 'Vendible', 'Mínimo', 'Último movimiento'],
        'lotes' => ['Producto', 'Lote', 'Vencimiento', 'Saldo físico', 'Reservado', 'Vendible', 'Estado'],
        'kardex' => ['Fecha', 'Producto', 'Lote', 'Tipo', 'Cantidad', 'Unidad', 'Referencia'],
    };
@endphp
<div class="catalog-table-wrap" tabindex="0" role="region" aria-label="{{ $secciones[$seccion] }} de la sucursal">
    <table class="catalog-table">
        <thead><tr>@foreach($columnas as $titulo)<th scope="col">{{ $titulo }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse($registros as $registro)
            <tr @class([
                'stock-critical' => $seccion === 'stock' && $registro->vendible <= 0,
                'stock-low' => $seccion === 'stock' && $registro->vendible > 0 && $registro->vendible < $registro->stock_minimo,
            ])>
                @switch($seccion)
                    @case('stock')
                        <td><strong>{{ $registro->nombre }}</strong></td>
                        <td>{{ $registro->unidad_base }}</td>
                        <td>{{ number_format((float) $registro->fisico, 3) }}</td>
                        <td>{{ number_format((float) $registro->reservado, 3) }}</td>
                        <td><strong>{{ number_format((float) $registro->vendible, 3) }}</strong></td>
                        <td>{{ number_format((float) $registro->stock_minimo, 3) }}</td>
                        <td>{{ $registro->ultima_actualizacion }}</td>
                        @break
                    @case('lotes')
                        <td><strong>{{ $registro->nombre }}</strong><br><small>{{ $registro->unidad_base }}</small></td>
                        <td>{{ $registro->codigo_lote ?? '—' }}</td>
                        <td>{{ $registro->fecha_vencimiento ?? '—' }}</td>
                        <td>{{ number_format((float) $registro->fisico, 3) }}</td>
                        <td>{{ number_format((float) $registro->reservado, 3) }}</td>
                        <td>{{ number_format((float) $registro->vendible, 3) }}</td>
                        <td><span @class(['pill-status', 'off' => !$registro->vendible])>{{ $registro->bloqueado ? 'Bloqueado' : ($registro->vendible > 0 ? 'Vendible' : 'Sin disponible') }}</span></td>
                        @break
                    @default
                        <td>{{ $registro->fecha_movimiento }}</td>
                        <td><strong>{{ $registro->nombre }}</strong></td>
                        <td>{{ $registro->codigo_lote ?? '—' }}</td>
                        <td>{{ $tiposMovimiento[$registro->tipo] }}</td>
                        <td>{{ in_array($registro->tipo, ['entrada', 'ajuste_entrada'], true) ? '+' : '−' }}{{ number_format((float) $registro->cantidad, 3) }}</td>
                        <td>{{ $registro->unidad_base }}</td>
                        <td>{{ $registro->referencia ?? '—' }} @if($registro->reversa_de)<small>Reversión #{{ $registro->reversa_de }}</small>@endif</td>
                @endswitch
            </tr>
        @empty
            <tr><td colspan="{{ count($columnas) }}">No hay registros para esta consulta en {{ $sucursal->nombre }}.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
