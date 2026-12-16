@extends('layouts.panel')
@section('title','Mermas')
@section('content')
<div class="page-heading"><div><h1>Inventario y Almacén</h1><p>Mermas{{ $sucursal ? ' · '.$sucursal->nombre : '' }}</p></div>
  <div class="actions"><a class="button secondary" href="{{ route('inventario-almacen.stock') }}">Volver a stock</a>@if($puedeCrear)<a class="button" href="{{ route('inventario-almacen.mermas.create') }}">Registrar merma</a>@endif</div>
</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'stock'])
@include('inventario-almacen.partials.flash')
@if(!$sucursal)<section class="card form-card"><p>Selecciona una sucursal autorizada.</p></section>
@else
<section class="card form-card">
  <form class="catalog-toolbar" method="GET" action="{{ route('inventario-almacen.mermas.index') }}">
    <div class="catalog-toolbar-left">
      <label>Estado<select name="estado"><option value="">Todos</option>@foreach(['pendiente'=>'Pendiente','confirmada'=>'Confirmada','rechazada'=>'Rechazada','anulada'=>'Anulada'] as $k=>$v)<option value="{{$k}}" @selected(($filtros['estado']??'')===$k)>{{$v}}</option>@endforeach</select></label>
      <label>Categoría<select name="categoria"><option value="">Todas</option>@foreach($categorias as $c)<option value="{{ $c->id_categoria }}" @selected(($filtros['categoria']??'')==$c->id_categoria)>{{ $c->nombre }}</option>@endforeach</select></label>
    </div>
    <div class="actions"><button class="button">Filtrar</button><a class="button secondary" href="{{ route('inventario-almacen.mermas.index') }}">Limpiar</a></div>
  </form>
  <div class="table-scroll"><table><thead><tr><th>#</th><th>Fecha</th><th>Estado</th><th>Solicitó</th><th>Aprobó</th><th>Observación</th><th></th></tr></thead><tbody>
    @forelse($registros as $r)
      <tr><td>{{ $r->id_merma }}</td><td>{{ $r->created_at }}</td><td><span class="ab-status ab-status--{{ $r->estado }}">{{ $r->estado }}</span></td><td>{{ $r->solicitado_usuario ?? '-' }}</td><td>{{ $r->aprobado_usuario ?? '-' }}</td><td>{{ \Illuminate\Support\Str::limit($r->observacion, 60) }}</td><td><a href="{{ route('inventario-almacen.mermas.show',$r->id_merma) }}">Ver</a></td></tr>
    @empty<tr><td colspan="7">Sin mermas.</td></tr>@endforelse
  </tbody></table></div>
  @if(method_exists($registros,'hasPages') && $registros->hasPages())<div class="ab-pagination">{{ $registros->links() }}</div>@endif
</section>
@endif
@endsection
