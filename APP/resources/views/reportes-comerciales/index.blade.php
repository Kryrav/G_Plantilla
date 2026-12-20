@extends('layouts.panel')
@section('title', 'Reportes comerciales')
@section('content')
<div class="page-heading">
    <div><h1>Reportes comerciales</h1><p>{{ $sucursal?->nombre ?? 'Selecciona la sucursal que quieres consultar.' }}</p></div>
</div>
@if($datos)
    <form method="GET" class="filter-bar">
        <label>Reporte<select name="tipo">
            @foreach($tipos as $codigo => $nombre)
                <option value="{{ $codigo }}" @selected($tipo === $codigo)>{{ $nombre }}</option>
            @endforeach
        </select></label>
        <label>Desde<input type="date" name="desde" value="{{ $desde }}"></label>
        <label>Hasta<input type="date" name="hasta" value="{{ $hasta }}"></label>
        <button type="submit" class="button">Aplicar</button>
    </form>
    <section class="op-card">
        <div class="op-card-head">
            <div>
                <h2>{{ $tipos[$tipo] }}</h2>
                @if($tipo === 'existencias') <p>Saldo actual de la sucursal.</p> @endif
                @if($tipo === 'caja') <p>Sesiones abiertas dentro del periodo seleccionado.</p> @endif
                @if(isset($datos['resumen'])) <p>{{ $datos['resumen'] }}</p> @endif
            </div>
        </div>
        <div class="op-table-wrap">
            <table class="op-table">
                <thead><tr>@foreach($datos['columnas'] as $columna)<th>{{ $columna }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse($datos['filas'] as $fila)
                        <tr>@foreach($fila as $valor)<td>{{ $valor ?? '—' }}</td>@endforeach</tr>
                    @empty
                        <tr><td colspan="{{ count($datos['columnas']) }}">No hay registros para la consulta.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $datos['filas']->links() }}
    </section>
@elseif($sucursal)
    <p class="notice">Tu rol no tiene acceso a los datos de los módulos que alimentan estos reportes.</p>
@endif
@endsection
