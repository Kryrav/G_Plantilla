@extends('layouts.panel')
@section('title','Inventario y Almacén - Stock')
@section('content')
<div class="page-heading"><div><h1>Inventario y Almacén</h1><p>Stock por sucursal{{ $sucursal ? ' · '.$sucursal->nombre : '' }}</p></div>@if($puedeRegistrarMerma)<div class="actions"><a class="button secondary" href="{{ route('inventario-almacen.mermas.create') }}">Registrar merma</a></div>@endif</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'stock'])
@include('inventario-almacen.partials.flash')
@if(!$sucursal)
  <section class="card form-card"><h2>Selecciona una sucursal</h2><p class="ia-muted">Elige una sucursal autorizada para consultar existencias.</p></section>
@else
<section class="card form-card">
  <div class="ia-grid">
    <div class="ia-kpi"><span class="k">Productos</span><span class="v">{{ $resumen['productos'] }}</span></div>
    <div class="ia-kpi"><span class="k">Sin stock</span><span class="v">{{ $resumen['sin_stock'] }}</span></div>
    <div class="ia-kpi"><span class="k">Stock bajo</span><span class="v">{{ $resumen['bajo'] }}</span></div>
    <div class="ia-kpi"><span class="k">Categorías</span><span class="v">{{ $categorias->count() }}</span></div>
    <div class="ia-kpi"><span class="k">Mermas (confirmadas)</span><span class="v">{{ number_format((float)$mermasPorCategoria->sum('cantidad'), 3, ',', '.') }}</span></div>
  </div>

  <form class="ia-toolbar" method="GET" action="{{ route('inventario-almacen.stock') }}">
    <div class="ia-toolbar-left">
      <label>Buscar<input type="search" name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Producto, código o categoría"></label>
      <label>Categoría
        <select name="categoria">
          <option value="">Todas</option>
          @foreach($categorias as $c)<option value="{{ $c->id_categoria }}" @selected(($filtros['categoria'] ?? '') == $c->id_categoria)>{{ $c->nombre }}</option>@endforeach
        </select>
      </label>
      <label>Producto
        <select name="producto"><option value="">Todos</option>@foreach($productos as $p)<option value="{{ $p->id_producto }}" @selected(($filtros['producto'] ?? '') == $p->id_producto)>{{ $p->nombre }}</option>@endforeach</select>
      </label>
      <label>Stock
        <select name="stock">
          <option value="">Todos</option>
          <option value="con" @selected(($filtros['stock']??'')==='con')>Con stock</option>
          <option value="sin" @selected(($filtros['stock']??'')==='sin')>Sin stock</option>
          <option value="bajo" @selected(($filtros['stock']??'')==='bajo')>Bajo mínimo</option>
        </select>
      </label>
    </div>
    <div class="ia-toolbar-right">
      <a class="button secondary" href="#mermas-por-categoria">Ver mermas por categoría</a>
      <button class="button" type="submit">Filtrar</button>
      <a class="button secondary" href="{{ route('inventario-almacen.stock') }}">Limpiar</a>
    </div>
  </form>

  <div class="table-scroll">
    <table class="ia-table">
      <thead><tr><th>Producto</th><th>Categoría</th><th>Unidad</th><th>Disponible</th><th>Mínimo</th><th>Estado</th><th>Actualizado</th><th></th></tr></thead>
      <tbody>
        @php($categoriaActual = null)
        @forelse($registros as $r)
          @if($categoriaActual !== ($r->categoria ?? 'Sin categoría'))
            @php($categoriaActual = $r->categoria ?? 'Sin categoría')
            <tr class="ia-cat-row"><td colspan="8">{{ $categoriaActual }}</td></tr>
          @endif
          @php($disp = (float)$r->cantidad_disponible)
          @php($min = (float)$r->stock_minimo)
          @php($bajo = $disp <= $min)
          <tr>
            <td><strong>{{ $r->nombre }}</strong>@if($r->codigo_barras)<div class="ia-muted">{{ $r->codigo_barras }}</div>@endif</td>
            <td>{{ $r->categoria ?? 'Sin categoría' }}</td>
            <td>{{ $r->unidad_base }}</td>
            <td>{{ number_format($disp, 3, ',', '.') }}</td>
            <td>{{ number_format($min, 3, ',', '.') }}</td>
            <td>
              @if(!((int)($r->asignado_sucursal ?? 1)))<span class="ia-badge">No asignado</span>
          @elseif($disp <= 0)<span class="ia-badge danger">Sin stock</span>
              @elseif($bajo)<span class="ia-badge warn">Bajo mínimo</span>
              @else<span class="ia-badge">OK</span>@endif
            </td>
            <td>{{ $r->ultima_actualizacion ?? '-' }}</td>
            <td><a class="button secondary ia-link-btn" href="{{ route('inventario-almacen.kardex.producto', $r->id_producto) }}">Ver kardex</a></td>
          </tr>
        @empty
          <tr><td colspan="8">Sin resultados.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if(method_exists($registros,'hasPages') && $registros->hasPages())<div class="ab-pagination">{{ $registros->links() }}</div>@endif
</section>

<section class="card form-card" id="mermas-por-categoria" style="margin-top:16px">
  <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap">
    <h2 class="ia-section-title">Mermas por categoría de producto</h2>
    @if($puedeRegistrarMerma)<a class="button secondary ia-link-btn" href="{{ route('inventario-almacen.mermas.create') }}">Registrar merma</a>@endif
  </div>
  <p class="ia-muted">Solo mermas confirmadas; las anuladas no se muestran porque su salida fue revertida. @if(!empty($filtros['categoria']))<span class="ia-badge">Filtro de categoría aplicado</span>@endif</p>
  <div class="table-scroll">
    <table class="ia-table">
      <thead><tr><th>Categoría</th><th>Mermas</th><th>Productos</th><th>Unidades mermadas</th><th>Costo estimado</th><th>Última merma</th><th></th></tr></thead>
      <tbody>
        @forelse($mermasPorCategoria as $m)
          <tr>
            <td><strong>{{ $m->categoria }}</strong></td>
            <td>{{ (int)$m->mermas }}</td>
            <td>{{ (int)$m->productos }}</td>
            <td>{{ number_format((float)$m->cantidad, 3, ',', '.') }}</td>
            <td>{{ number_format((float)$m->costo, 2, ',', '.') }}</td>
            <td>{{ $m->ultima_merma ?? '-' }}</td>
            <td><a class="button secondary ia-link-btn" href="{{ route('inventario-almacen.mermas.index', ['categoria'=>$m->id_categoria, 'estado'=>'confirmada']) }}">Ver mermas</a></td>
          </tr>
        @empty
          <tr><td colspan="7">Sin mermas confirmadas para esta sucursal{{ !empty($filtros['categoria']) ? ' y categoría' : '' }}.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
@endif
@endsection
