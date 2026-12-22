@extends('layouts.panel')
@section('title','Kardex - '.$producto->nombre)
@section('content')
<div class="page-heading">
  <div><h1>Kardex del producto</h1><p>{{ $producto->nombre }}{{ $sucursal ? ' - '.$sucursal->nombre : '' }}</p></div>
  <div class="actions"><a class="button secondary" href="{{ route('inventario-almacen.stock') }}">Volver a Kardex</a></div>
</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'stock'])
@include('inventario-almacen.partials.flash')
@if(!$sucursal)
  <section class="card form-card"><h2>Selecciona una sucursal</h2></section>
@else
<section class="card form-card">
  <div class="ia-grid">
    <div class="ia-kpi"><span class="k">Producto</span><span class="v" style="font-size:18px">{{ $producto->nombre }}</span><span class="ia-muted">{{ $producto->codigo_barras ?? 'Sin codigo' }} - {{ $producto->categoria ?? 'Sin categoria' }}</span></div>
    <div class="ia-kpi"><span class="k">Stock actual</span><span class="v">{{ rtrim(rtrim(number_format((float)($resumen->cantidad_disponible ?? 0),3,',','.'),'0'),',') }}</span><span class="ia-muted">Unidad: {{ $producto->unidad_base }}</span></div>
    <div class="ia-kpi"><span class="k">Entradas</span><span class="v">{{ number_format((float)($resumen->entradas ?? 0),3,',','.') }}</span></div>
    <div class="ia-kpi"><span class="k">Salidas / Ajustes salida</span><span class="v">{{ number_format((float)($resumen->salidas ?? 0),3,',','.') }}</span></div>
  </div>

  <form class="ia-toolbar" method="GET" action="{{ route('inventario-almacen.kardex.producto', $producto->id_producto) }}">
    <div class="ia-toolbar-left">
      <label>Tipo
        <select name="tipo">
          <option value="">Todos</option>
          @foreach(['entrada'=>'Entrada','salida'=>'Salida','ajuste_entrada'=>'Ajuste entrada','ajuste_salida'=>'Ajuste salida'] as $k=>$v)
            <option value="{{ $k }}" @selected(($filtros['tipo']??'')===$k)>{{ $v }}</option>
          @endforeach
        </select>
      </label>
      <label>Desde<input type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}"></label>
      <label>Hasta<input type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}"></label>
    </div>
    <div class="ia-toolbar-right">
      <button class="button" type="submit">Filtrar</button>
      <a class="button secondary" href="{{ route('inventario-almacen.kardex.producto', $producto->id_producto) }}">Limpiar</a>
    </div>
  </form>

  <div class="table-scroll">
    <table class="ia-table">
      <thead><tr><th>Fecha</th><th>Tipo</th><th>Cantidad</th><th>Lote</th><th>Referencia</th><th>Responsable</th><th>Motivo</th></tr></thead>
      <tbody>
        @forelse($registros as $r)
          <tr>
            <td>{{ $r->fecha_movimiento }}</td>
            <td>{{ $r->tipo }}@if($r->reversa_de)<div class="ia-muted">reversa de #{{ $r->reversa_de }}</div>@endif</td>
            <td>{{ number_format((float)$r->cantidad, 3, ',', '.') }} {{ $producto->unidad_base }}</td>
            <td>{{ $r->codigo_lote ?? ('#'.$r->id_lote) }}@if($r->fecha_vencimiento)<div class="ia-muted">Vence: {{ $r->fecha_vencimiento }}</div>@endif</td>
            <td>{{ $r->referencia ?? ($r->recepcion_folio ?? '-') }}</td>
            <td>{{ $r->responsable ?? '-' }}</td>
            <td>{{ $r->motivo ?? '-' }}</td>
          </tr>
        @empty
          <tr><td colspan="7">Sin movimientos para este producto.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if(method_exists($registros,'hasPages') && $registros->hasPages())<div class="ab-pagination">{{ $registros->links() }}</div>@endif
</section>
@endif
@endsection