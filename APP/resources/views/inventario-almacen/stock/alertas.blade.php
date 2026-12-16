@extends('layouts.panel')
@section('title','Alertas de inventario')
@section('content')
<div class="page-heading"><div><h1>Inventario y Almacén</h1><p>Alertas de reposición y vencimientos{{ $sucursal ? ' · '.$sucursal->nombre : '' }}</p></div></div>
@include('inventario-almacen.partials.nav', ['seccion'=>'alertas'])
@include('inventario-almacen.partials.flash')
@if(!$sucursal)
  <section class="card form-card"><h2>Selecciona una sucursal</h2><p class="ia-muted">Elige una sucursal autorizada para ver alertas.</p></section>
@else
<section class="card form-card">
  <div class="ia-grid">
    <div class="ia-kpi"><span class="k">Productos para reponer</span><span class="v">{{ $reposicion->count() }}</span><span class="ia-muted">Stock actual <= stock mínimo</span></div>
    <div class="ia-kpi"><span class="k">Lotes vencidos</span><span class="v">{{ $vencidos->count() }}</span><span class="ia-muted">Con disponible > 0</span></div>
    <div class="ia-kpi"><span class="k">Por vencer ({{ $dias }} días)</span><span class="v">{{ $porVencer->count() }}</span><span class="ia-muted">Hasta {{ $limite }}</span></div>
  </div>

  <form class="ia-toolbar" method="GET" action="{{ route('inventario-almacen.alertas') }}">
    <div class="ia-toolbar-left">
      <label>Días por vencer<input type="number" name="dias" min="1" max="365" value="{{ $dias }}"></label>
    </div>
    <div class="ia-toolbar-right">
      <button class="button" type="submit">Aplicar</button>
      <a class="button secondary" href="{{ route('inventario-almacen.alertas') }}">Limpiar</a>
    </div>
  </form>

  <h3 class="ia-section-title">Reposición (stock bajo / sin stock)</h3>
  <div class="table-scroll" style="margin-bottom:18px">
    <table class="ia-table">
      <thead><tr><th>Producto</th><th>Categoría</th><th>Unidad</th><th>Disponible</th><th>Mínimo</th><th>Estado</th><th></th></tr></thead>
      <tbody>
        @forelse($reposicion as $r)
          @php($disp=(float)$r->cantidad_disponible)
          <tr>
            <td><strong>{{ $r->nombre }}</strong></td>
            <td>{{ $r->categoria ?? 'Sin categoría' }}</td>
            <td>{{ $r->unidad_base }}</td>
            <td>{{ number_format($disp,3,',','.') }}</td>
            <td>{{ number_format((float)$r->stock_minimo,3,',','.') }}</td>
            <td>@if($disp<=0)<span class="ia-badge danger">Sin stock</span>@else<span class="ia-badge warn">Bajo mínimo</span>@endif</td>
            <td><a class="button secondary ia-link-btn" href="{{ route('inventario-almacen.kardex.producto',$r->id_producto) }}">Ver kardex</a></td>
          </tr>
        @empty
          <tr><td colspan="7">Sin productos en alerta de reposición.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <h3 class="ia-section-title">Lotes vencidos</h3>
  <div class="table-scroll" style="margin-bottom:18px">
    <table class="ia-table">
      <thead><tr><th>Producto</th><th>Lote</th><th>Vence</th><th>Disponible</th></tr></thead>
      <tbody>
        @forelse($vencidos as $l)
          <tr>
            <td>{{ $l->producto }}</td>
            <td>{{ $l->codigo_lote ?? '#'.$l->id_lote }}</td>
            <td><span class="ia-badge danger">{{ $l->fecha_vencimiento }}</span></td>
            <td>{{ number_format((float)$l->cantidad_disponible,3,',','.') }} {{ $l->unidad_base }}</td>
          </tr>
        @empty
          <tr><td colspan="4">Sin lotes vencidos con disponible.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <h3 class="ia-section-title">Lotes por vencer</h3>
  <div class="table-scroll">
    <table class="ia-table">
      <thead><tr><th>Producto</th><th>Lote</th><th>Vence</th><th>Disponible</th></tr></thead>
      <tbody>
        @forelse($porVencer as $l)
          <tr>
            <td>{{ $l->producto }}</td>
            <td>{{ $l->codigo_lote ?? '#'.$l->id_lote }}</td>
            <td><span class="ia-badge warn">{{ $l->fecha_vencimiento }}</span></td>
            <td>{{ number_format((float)$l->cantidad_disponible,3,',','.') }} {{ $l->unidad_base }}</td>
          </tr>
        @empty
          <tr><td colspan="4">Sin lotes por vencer en el rango.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
@endif
@endsection
