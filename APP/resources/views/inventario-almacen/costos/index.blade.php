@extends('layouts.panel')
@section('title','Inventario y Almacén - Costos')
@section('content')
<div class="page-heading">
  <div><h1>Inventario y Almacén</h1><p>Costos de adquisición y precio de venta{{ $sucursal ? ' — '.$sucursal->nombre : '' }}</p></div>
</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'costos'])
@include('inventario-almacen.partials.flash')
@if(!$sucursal)
  <section class="card form-card"><h2>Selecciona una sucursal</h2><p class="ia-muted">Elige una sucursal autorizada para consultar costos.</p></section>
@else
<section class="card form-card">
  <p class="ia-muted" style="margin-bottom:10px">El <strong>último costo</strong> y el <strong>promedio</strong> salen de recepciones/lotes reales (costo de adquisición). El precio de venta se define por producto y no depende del proveedor.</p>
  <form class="ia-toolbar" method="GET" action="{{ route('inventario-almacen.costos.index') }}">
    <div class="ia-toolbar-left">
      <label>Buscar<input type="search" name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Producto, código o categoría"></label>
      <label>Categoría
        <select name="categoria">
          <option value="">Todas</option>
          @foreach($categorias as $c)<option value="{{ $c->id_categoria }}" @selected(($filtros['categoria'] ?? '') == $c->id_categoria)>{{ $c->nombre }}</option>@endforeach
        </select>
      </label>
      <label>Estado
        <select name="estado">
          <option value="">Todos</option>
          <option value="activo" @selected(($filtros['estado']??'')==='activo')>Activos</option>
          <option value="inactivo" @selected(($filtros['estado']??'')==='inactivo')>Inactivos</option>
        </select>
      </label>
      <label>Precio venta
        <select name="precio">
          <option value="">Todos</option>
          <option value="sin_venta" @selected(($filtros['precio']??'')==='sin_venta')>Sin precio de venta</option>
          <option value="con_venta" @selected(($filtros['precio']??'')==='con_venta')>Con precio de venta</option>
        </select>
      </label>
    </div>
    <div class="ia-toolbar-right">
      <button class="button" type="submit">Filtrar</button>
      <a class="button secondary" href="{{ route('inventario-almacen.costos.index') }}">Limpiar</a>
    </div>
  </form>

  <div class="table-scroll">
    <table class="ia-table">
      <thead>
        <tr>
          <th>Producto</th>
          <th>Categoría</th>
          <th class="num">Stock</th>
          @if($puedeVerCostos)
            <th class="num">Costo ref.</th>
            <th class="num">Último costo</th>
            <th class="num">Costo prom. sucursal</th>
          @endif
          <th class="num">Precio venta</th>
          @if($puedeVerCostos)
            <th class="num">Margen (real)</th>
          @endif
          <th></th>
        </tr>
      </thead>
      <tbody>
      @forelse($registros as $r)
        @php
          $venta = (float) ($r->precio_venta ?? 0);
          $costoReal = $r->ultimo_costo ?? $r->costo_promedio;
          $margen = ($costoReal !== null && (float)$costoReal > 0) ? (($venta - (float)$costoReal) / (float)$costoReal * 100) : null;
        @endphp
        <tr>
          <td>
            <strong>{{ $r->nombre }}</strong>
            <div class="ia-muted">{{ $r->codigo_barras ?? 'Sin código' }} · {{ $r->unidad_base }} @if(!$r->activo)<span class="ia-badge muted">Inactivo</span>@endif</div>
          </td>
          <td>{{ $r->categoria ?? 'Sin categoría' }}</td>
          <td class="num">{{ rtrim(rtrim(number_format((float)$r->cantidad_disponible, 3, ',', '.'),'0'),',') }}</td>
          @if($puedeVerCostos)
            <td class="num">{{ number_format((float)$r->precio_compra, 2, ',', '.') }}</td>
            <td class="num">
              @if($r->ultimo_costo !== null)
                {{ number_format((float)$r->ultimo_costo, 4, ',', '.') }}
                <div class="ia-muted">{{ $r->ultimo_proveedor ?? '-' }}</div>
              @else
                <span class="ia-muted">Sin recepción</span>
              @endif
            </td>
            <td class="num">{{ $r->costo_promedio !== null ? number_format((float)$r->costo_promedio, 4, ',', '.') : '-' }}</td>
          @endif
          <td class="num">
            @if($venta > 0)
              <strong>{{ number_format($venta, 2, ',', '.') }}</strong>
            @else
              <span class="ia-badge warn">Sin precio</span>
            @endif
          </td>
          @if($puedeVerCostos)
            <td class="num">
              @if($margen !== null)
                <span class="ia-badge {{ $margen < 0 ? 'danger' : ($margen < 10 ? 'warn' : '') }}">{{ number_format($margen, 2, ',', '.') }}%</span>
              @else
                <span class="ia-muted">-</span>
              @endif
            </td>
          @endif
          <td><a class="button secondary ia-link-btn" href="{{ route('inventario-almacen.costos.show', $r->id_producto) }}">Ver / definir</a></td>
        </tr>
      @empty
        <tr><td colspan="{{ $puedeVerCostos ? 9 : 6 }}">Sin resultados.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @if(method_exists($registros,'hasPages') && $registros->hasPages())<div class="ab-pagination">{{ $registros->links() }}</div>@endif
</section>
@endif
@endsection
