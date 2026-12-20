@extends('layouts.panel')
@section('title','Recepciones')
@section('content')
<div class="page-heading">
  <div><h1>Recepciones</h1><p>{{ $sucursal ? $sucursal->nombre : 'Selecciona una sucursal' }}</p></div>
  <div class="actions">
    <a class="button secondary" href="{{ route('inventario-almacen.compras.index') }}">Ver compras</a>
    @if($puedeCrear ?? false)<a class="button" href="{{ route('inventario-almacen.recepciones.create') }}">Nueva recepcion</a>@endif
  </div>
</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'compras'])
@include('inventario-almacen.partials.flash')
@if(!$sucursal)
  <section class="card form-card"><p>Selecciona una sucursal autorizada para operar.</p></section>
@else
<section class="card form-card">
  <form method="GET" action="{{ route('inventario-almacen.recepciones.index') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:end">
    <label>Buscar<input name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Folio, documento, proveedor, compra"></label>
    <label>Estado
      <select name="estado">
        <option value="">Todas</option>
        @foreach(['registrada'=>'Registrada','anulada'=>'Anulada'] as $k=>$v)
          <option value="{{ $k }}" @selected(($filtros['estado'] ?? '')===$k)>{{ $v }}</option>
        @endforeach
      </select>
    </label>
    <div class="actions"><button class="button" type="submit">Filtrar</button><a class="button secondary" href="{{ route('inventario-almacen.recepciones.index') }}">Limpiar</a></div>
  </form>
</section>
<section class="card form-card" style="margin-top:1rem">
  <div class="table-scroll"><table class="ia-table">
    <thead><tr><th>Folio</th><th>Fecha</th><th>Proveedor</th><th>Compra</th><th>Documento</th>@if($puedeVerCostos ?? false)<th>Total</th>@endif<th>Estado</th><th>Recibio</th><th></th></tr></thead>
    <tbody>
    @forelse($recepciones as $r)
      @php $clase = $r->estado==='registrada' ? 'badge-ok' : 'badge-danger'; @endphp
      <tr>
        <td>{{ $r->folio }}</td>
        <td>{{ \Carbon\Carbon::parse($r->fecha_entrada)->format('d/m/Y H:i') }}</td>
        <td>{{ $r->proveedor_actual }}</td>
        <td>{{ $r->compra_folio ?? '-' }}</td>
        <td>{{ $r->numero_documento ?? '-' }}</td>
        @if($puedeVerCostos ?? false)<td>{{ number_format((float)$r->total_compra, 2, ',', '.') }}</td>@endif
        <td><span class="ia-badge {{ $clase }}">{{ ucfirst($r->estado) }}</span></td>
        <td>{{ $r->recibido_por ?? '-' }}</td>
        <td><a class="button secondary" href="{{ route('inventario-almacen.recepciones.show', $r->id_entrada) }}">Ver</a></td>
      </tr>
    @empty
      <tr><td colspan="{{ ($puedeVerCostos ?? false) ? 9 : 8 }}" class="ia-muted">No hay recepciones.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  @if(method_exists($recepciones, 'links'))<div style="margin-top:10px">{{ $recepciones->links() }}</div>@endif
</section>
@endif
@endsection