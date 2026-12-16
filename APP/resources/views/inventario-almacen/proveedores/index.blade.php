@extends('layouts.panel')
@section('title','Proveedores (Inventario y Almacén)')
@section('content')
<div class="page-heading"><div><h1>Inventario y Almacén</h1><p>Proveedores</p></div>
  @if($puedeCrear)<div class="actions"><a class="button" href="{{ route('inventario-almacen.proveedores.create') }}">Nuevo proveedor</a></div>@endif
</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'proveedores'])
@include('inventario-almacen.partials.flash')
<section class="card form-card">
  <form class="catalog-toolbar" method="GET" action="{{ route('inventario-almacen.proveedores.index') }}">
    <div class="catalog-toolbar-left">
      <label>Buscar<input type="search" name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Razón social, RUC o contacto"></label>
      <label>Estado<select name="estado"><option value="">Todos</option><option value="activo" @selected(($filtros['estado']??'')==='activo')>Activo</option><option value="inactivo" @selected(($filtros['estado']??'')==='inactivo')>Inactivo</option></select></label>
    </div>
    <div class="actions"><button class="button" type="submit">Filtrar</button><a class="button secondary" href="{{ route('inventario-almacen.proveedores.index') }}">Limpiar</a></div>
  </form>
  <div class="table-scroll"><table>
    <thead><tr><th>RUC</th><th>Razón social</th><th>Contacto</th><th>Teléfono</th><th>Estado</th><th></th></tr></thead>
    <tbody>
      @forelse($registros as $r)
      <tr>
        <td>{{ $r->ruc }}</td><td>{{ $r->razon_social }}</td><td>{{ $r->nombre_contacto ?? '-' }}</td><td>{{ $r->telefono ?? '-' }}</td>
        <td>@if($r->activo)<span class="ab-status ab-status--recibida">Activo</span>@else<span class="ab-status ab-status--anulada">Inactivo</span>@endif</td>
        <td><a href="{{ route('inventario-almacen.proveedores.show',$r->id_proveedor) }}">Ver</a> @if($puedeEditar)| <a href="{{ route('inventario-almacen.proveedores.edit',$r->id_proveedor) }}">Editar</a>@endif</td>
      </tr>
      @empty<tr><td colspan="6">Sin proveedores.</td></tr>@endforelse
    </tbody>
  </table></div>
  @if($registros->hasPages())<div class="ab-pagination">{{ $registros->links() }}</div>@endif
</section>
@endsection
