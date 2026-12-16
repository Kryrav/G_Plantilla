@extends('layouts.panel')

@section('title', 'Historial de precios · '.$producto->nombre)

@section('content')
@php
    $campos = [
        'unidad_base' => 'Unidad base',
        'precio_compra' => 'Costo referencial',
        'precio_venta' => 'Precio de venta',
        'modo' => 'Modo de precio',
        'unidades_por_presentacion' => 'Unidades base por presentación',
        'precio' => 'Precio independiente',
        'umbral' => 'Cantidad mínima',
        'descuento_pct' => 'Descuento',
    ];
    $modos = ['automatico' => 'Según precio base', 'independiente' => 'Precio independiente', 'volumen' => 'Descuento por volumen'];
    $origenes = ['migracion' => 'Registro inicial', 'alta' => 'Alta', 'edicion' => 'Edición'];
    $formato = static fn ($campo, $valor) => match (true) {
        $valor === null => '—',
        in_array($campo, ['precio', 'precio_venta', 'precio_compra'], true) => 'Bs '.number_format((float) $valor, 2, ',', '.'),
        $campo === 'modo' => $modos[$valor] ?? $valor,
        $campo === 'descuento_pct' => number_format((float) $valor, 2, ',', '.').' %',
        default => $valor,
    };
@endphp
<div class="mn-module" data-module="catalogo-operativo" data-commercial-theme="{{ $commercialTheme }}">
    <div class="page-heading">
        <div>
            <a class="product-list-link" href="{{ route('catalogo-productos.show', ['id' => $producto->id_producto] + $filtrosFicha) }}">← Volver a la ficha</a>
            <h1>Historial de precios</h1>
            <p>{{ $producto->nombre }}</p>
        </div>
    </div>

    <section class="card" aria-label="Cambios de precio">
        @if(count($opciones) > 1)
            <form class="catalog-toolbar" method="GET">
                @foreach($filtrosFicha as $campo => $valor)
                    <input type="hidden" name="{{ $campo }}" value="{{ $valor }}">
                @endforeach
                <label for="historial-presentacion">Presentación
                    <select id="historial-presentacion" name="presentacion">
                        <option value="">Producto base y presentaciones</option>
                        @foreach($opciones as $id => $nombre)
                            <option value="{{ $id }}" @selected((string) $presentacion === (string) $id)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="button" type="submit">Filtrar</button>
            </form>
        @endif
        <div class="catalog-table-wrap" tabindex="0" role="region" aria-label="Historial de precios de {{ $producto->nombre }}">
            <table class="catalog-table">
                <thead><tr>
                    <th scope="col">Fecha y responsable</th>
                    <th scope="col">Producto o presentación</th>
                    <th scope="col">Cambio</th>
                </tr></thead>
                <tbody>
                    @forelse($historial as $evento)
                        <tr>
                            <td>
                                <strong>{{ \Illuminate\Support\Carbon::parse($evento->registrado_en)->format('d/m/Y H:i:s') }}</strong>
                                <br><small>{{ $evento->usuario ?: $origenes[$evento->origen] }}</small>
                            </td>
                            <td><strong>{{ $evento->presentacion ?? 'Producto base' }}</strong><br><small>{{ $origenes[$evento->origen] }}</small></td>
                            <td>
                                <ul class="product-price-changes">
                                    @foreach($evento->valores as $campo => $valores)
                                        <li><strong>{{ $campos[$campo] }}</strong>
                                            @if($evento->origen === 'edicion')
                                                <span>Antes {{ $formato($campo, $valores['anterior']) }}</span>
                                                <span>Ahora {{ $formato($campo, $valores['nuevo']) }}</span>
                                            @else
                                                <span>{{ $formato($campo, $valores['nuevo']) }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3">Todavía no hay cambios de precio para esta consulta.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($historial->hasPages())<div class="catalog-toolbar">{{ $historial->links() }}</div>@endif
    </section>
</div>
@endsection
