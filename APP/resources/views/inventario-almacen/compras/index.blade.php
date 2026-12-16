@extends('layouts.panel')
@section('title','Compras y recepciones')
@section('content')
<div class="page-heading">
  <div>
    <h1>Inventario y Almacén</h1>
    <p>Compras y recepciones{{ $sucursal ? ' · '.$sucursal->nombre : '' }}</p>
  </div>
  <div class="actions" style="display:flex;gap:8px;flex-wrap:wrap">
    @if($puedeCrear)<a class="button" href="{{ route('inventario-almacen.compras.create') }}">Nueva compra</a>@endif
    @if($puedeRecibir)<a class="button secondary" href="{{ route('inventario-almacen.recepciones.create') }}">Recepción directa</a>@endif
  </div>
</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'compras'])
@include('inventario-almacen.partials.flash')

@if(!$sucursal)
  <section class="card form-card"><p>Selecciona una sucursal autorizada para ver compras y recepciones.</p></section>
@else
<section class="card form-card">
  <form class="ia-toolbar" method="GET" action="{{ route('inventario-almacen.compras.index') }}">
    <div class="ia-toolbar-left">
      <label>Buscar
        <input type="search" name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Folio, documento o proveedor">
      </label>
      <label>Estado compra pendiente
        <select name="estado">
          <option value="">Pendientes (todas)</option>
          <option value="registrada" @selected(($filtros['estado'] ?? '')==='registrada')>Registrada</option>
          <option value="parcial" @selected(($filtros['estado'] ?? '')==='parcial')>Parcial</option>
        </select>
      </label>
    </div>
    <div class="ia-toolbar-right">
      <button class="button" type="submit">Filtrar</button>
      <a class="button secondary" href="{{ route('inventario-almacen.compras.index') }}">Limpiar</a>
    </div>
  </form>

  <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin:6px 0 10px">
    <div>
      <h3 style="margin:0">Pendientes por recepcionar</h3>
      <div class="ia-muted">Compras registradas/parciales. Puedes editar solo si aún no tienen recepción registrada.</div>
    </div>
    <span class="ia-badge warn">{{ method_exists($pendientes,'total') ? $pendientes->total() : $pendientes->count() }} pendientes</span>
  </div>
  <div class="table-scroll" style="margin-bottom:20px">
    <table class="ia-table">
      <thead>
        <tr>
          <th>Folio compra</th>
          <th>Proveedor</th>
          <th>Fecha</th>
          <th>Estado</th>
          <th>Total</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        @forelse($pendientes as $r)
          <tr>
            <td><strong>{{ $r->folio }}</strong></td>
            <td>{{ $r->proveedor_nombre ?? $r->proveedor_actual ?? '-' }}</td>
            <td>{{ $r->fecha_compra }}</td>
            <td>
              @if($r->estado === 'parcial')
                <span class="ia-badge warn">Parcial</span>
              @else
                <span class="ia-badge">Registrada</span>
              @endif
            </td>
            <td>{{ number_format((float)$r->total_compra, 2, ',', '.') }}</td>
            <td style="white-space:nowrap">
              <a class="button secondary ia-link-btn" href="{{ route('inventario-almacen.compras.show', $r->id_compra) }}">Ver</a>
              @if($puedeRecibir && in_array($r->estado, ['registrada','parcial'], true))
                <a class="button ia-link-btn" href="{{ route('inventario-almacen.recepciones.create', ['compra' => $r->id_compra]) }}">Recibir</a>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="6">No hay compras pendientes por recepcionar.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if(method_exists($pendientes,'hasPages') && $pendientes->hasPages())
    <div class="ab-pagination">{{ $pendientes->links() }}</div>
  @endif

  <hr style="margin:18px 0;border:none;border-top:1px solid #e5e7eb">

  <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin:6px 0 10px">
    <div>
      <h3 style="margin:0">Recepciónes realizadas</h3>
      <div class="ia-muted">Historial de entradas al almacén. Las recepciónes registradas no se editan; si hay error se anulan (con reversa).</div>
    </div>
    <span class="ia-badge ok">{{ method_exists($recepciones,'total') ? $recepciones->total() : $recepciones->count() }} recepciónes</span>
  </div>
  <div class="table-scroll">
    <table class="ia-table">
      <thead>
        <tr>
          <th>Folio recepción</th>
          <th>Compra</th>
          <th>Proveedor</th>
          <th>Fecha</th>
          <th>Estado</th>
          <th>Total</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @forelse($recepciones as $r)
          <tr>
            <td><strong>{{ $r->folio ?? ('Entrada #'.$r->id_entrada) }}</strong></td>
            <td>{{ $r->compra_folio ?? '-' }}</td>
            <td>{{ $r->proveedor_nombre ?? '-' }}</td>
            <td>{{ $r->fecha_entrada }}</td>
            <td>
              @if($r->estado === 'anulada')
                <span class="ia-badge danger">Anulada</span>
              @else
                <span class="ia-badge ok">Registrada</span>
              @endif
            </td>
            <td>{{ number_format((float)$r->total_compra, 2, ',', '.') }}</td>
            <td><a class="button secondary ia-link-btn" href="{{ route('inventario-almacen.recepciones.show', $r->id_entrada) }}">Ver</a></td>
          </tr>
        @empty
          <tr><td colspan="7">Sin recepciónes registradas.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if(method_exists($recepciones,'hasPages') && $recepciones->hasPages())
    <div class="ab-pagination">{{ $recepciones->links() }}</div>
  @endif
</section>
@endif
@endsection
