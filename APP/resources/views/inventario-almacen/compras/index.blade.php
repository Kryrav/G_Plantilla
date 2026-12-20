@extends('layouts.panel')
@section('title','Compras y recepciones')
@section('content')
<div class="page-heading">
  <div>
    <h1>Compras y recepciones</h1>
    <p>{{ $sucursal ? $sucursal->nombre : 'Selecciona una sucursal' }}</p>
  </div>
  <div class="actions">
    @if($puedeCrear ?? false)
      <a class="button" href="{{ route('inventario-almacen.compras.create') }}">Nueva compra</a>
      <a class="button secondary" href="{{ route('inventario-almacen.recepciones.create') }}">Recibir compra</a>
    @endif
  </div>
</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'compras'])
@include('inventario-almacen.partials.flash')

@if(!$sucursal)
  <section class="card form-card"><p>Selecciona una sucursal autorizada para operar.</p></section>
@else
<section class="card form-card">
  <form method="GET" action="{{ route('inventario-almacen.compras.index') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:end">
    <label>Buscar
      <input name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Folio, documento, proveedor">
    </label>
    <label>Estado
      <select name="estado">
        <option value="">Todos</option>
        @foreach(['registrada'=>'Registrada','parcial'=>'Parcial','recibida'=>'Recibida','anulada'=>'Anulada'] as $k=>$v)
          <option value="{{ $k }}" @selected(($filtros['estado'] ?? '')===$k)>{{ $v }}</option>
        @endforeach
      </select>
    </label>
    <div class="actions"><button class="button" type="submit">Filtrar</button><a class="button secondary" href="{{ route('inventario-almacen.compras.index') }}">Limpiar</a></div>
  </form>
</section>

<section class="card form-card" style="margin-top:1rem">
  <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;margin-bottom:10px">
    <h2 style="margin:0">Compras</h2>
    <span class="ia-badge warn">{{ method_exists($compras,'total') ? $compras->total() : $compras->count() }} registros</span>
  </div>
  <p class="ia-muted">Compras por proveedor. Si hubo un error y no tiene recepciones, anulala y crea una nueva (no se edita para conservar historial).</p>
  <div class="table-scroll" style="margin-top:10px">
    <table class="ia-table">
      <thead><tr>
        <th>Folio</th><th>Fecha</th><th>Proveedor</th><th>Documento</th>@if($puedeVerCostos ?? false)<th>Total</th>@endif<th>Estado</th><th>Registro</th><th></th>
      </tr></thead>
      <tbody>
      @forelse($compras as $r)
        @php
          $estado = $r->estado;
          $clase = $estado==='recibida' ? 'badge-ok' : ($estado==='anulada' ? 'badge-danger' : ($estado==='parcial' ? 'badge-info' : 'badge-warn'));
        @endphp
        <tr>
          <td>{{ $r->folio }}</td>
          <td>{{ \Carbon\Carbon::parse($r->fecha_compra)->format('d/m/Y') }}</td>
          <td>{{ $r->proveedor_actual }}</td>
          <td>{{ $r->numero_documento ?? '-' }}</td>
          @if($puedeVerCostos ?? false)<td>{{ number_format((float)$r->total_compra, 2, ',', '.') }}</td>@endif
          <td><span class="ia-badge {{ $clase }}">{{ ucfirst($estado) }}</span></td>
          <td>{{ $r->registrado_usuario ?? '-' }}</td>
          <td class="actions" style="white-space:nowrap">
            <a class="button secondary" href="{{ route('inventario-almacen.compras.show', $r->id_compra) }}">Ver</a>
            @if(in_array($r->estado, ['registrada','parcial'], true) && ($puedeCrear ?? false))
              <a class="button secondary" href="{{ route('inventario-almacen.recepciones.create', ['compra'=>$r->id_compra]) }}">Recibir</a>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="{{ ($puedeVerCostos ?? false) ? 8 : 7 }}">No hay compras para los filtros seleccionados.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @if(method_exists($compras, 'links'))
    <div style="margin-top:10px">{{ $compras->links() }}</div>
  @endif
</section>
@endif
@endsection