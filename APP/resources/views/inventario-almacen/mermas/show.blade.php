@extends('layouts.panel')
@section('title','Merma #'.$merma->id_merma)
@section('content')
<div class="page-heading"><div><h1>Merma #{{ $merma->id_merma }}</h1><p>{{ $sucursal->nombre }}</p></div>
  <div class="actions"><a class="button secondary" href="{{ route('inventario-almacen.stock') }}">Volver a stock</a><a class="button secondary" href="{{ route('inventario-almacen.mermas.index') }}">Ver listado</a></div>
</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'stock'])
@include('inventario-almacen.partials.flash')
@php
  $clase = $merma->estado==='confirmada' ? 'badge-ok' : ($merma->estado==='anulada' || $merma->estado==='rechazada' ? 'badge-danger' : 'badge-warn');
@endphp
<section class="card form-card">
  <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem">
    <div><dt><strong>Estado</strong></dt><dd><span class="ia-badge {{ $clase }}">{{ ucfirst($merma->estado) }}</span></dd></div>
    <div><dt><strong>Registrada</strong></dt><dd>{{ $merma->created_at ?? '-' }}</dd></div>
    <div><dt><strong>Solicito</strong></dt><dd>{{ $merma->solicitado_usuario ?? '-' }}</dd></div>
    <div><dt><strong>Aprobo / confirmo</strong></dt><dd>{{ $merma->aprobado_usuario ?? '-' }}</dd></div>
    <div><dt><strong>Confirmada en</strong></dt><dd>{{ $merma->confirmado_en ?? '-' }}</dd></div>
    <div style="grid-column:1/-1"><dt><strong>Observacion / motivo</strong></dt><dd>{{ $merma->observacion ?? '-' }}</dd></div>
  </dl>
</section>
<section class="card form-card" style="margin-top:1rem"><h2>Detalle</h2>
  <div class="table-scroll"><table class="ia-table"><thead><tr><th>Producto</th><th>Lote</th><th>Cantidad</th><th>Causa</th>@if($puedeVerCostos ?? false)<th>Costo unit. ref.</th>@endif</tr></thead><tbody>
    @foreach($detalles as $d)
      <tr>
        <td>{{ $d->producto }}</td>
        <td>{{ $d->codigo_lote ?? '#'.$d->id_lote }}</td>
        <td>{{ number_format((float)$d->cantidad,3,',','.') }} {{ $d->unidad_base }}</td>
        <td>{{ $d->causa ?? '-' }}</td>
        @if($puedeVerCostos ?? false)<td>{{ $d->costo_unitario !== null ? number_format((float)$d->costo_unitario,6,',','.') : ($d->costo_unitario_ref !== null ? number_format((float)$d->costo_unitario_ref,6,',','.') : '-') }}</td>@endif
      </tr>
    @endforeach
  </tbody></table></div>
</section>
@if($puedeConfirmar)
<section class="card form-card" style="margin-top:1rem"><h2>Confirmar merma</h2>
  <p class="ia-muted">Al confirmar se genera movimiento <code>ajuste_salida</code> por cada detalle. El stock/lote se proyecta por trigger.</p>
  <form method="POST" action="{{ route('inventario-almacen.mermas.confirmar',$merma->id_merma) }}" onsubmit="return confirm('Confirmar merma? Esto afectara el stock.')">@csrf
    <div class="actions"><button class="button" type="submit">Confirmar merma</button></div>
  </form>
</section>
@endif
@if($puedeAnular)
<section class="card form-card" style="margin-top:1rem"><h2>Anular merma</h2>
  <p class="ia-muted">@if($merma->estado==='confirmada')Esta confirmada: se crearan movimientos de reversa (ajuste_entrada) antes de anular.@else Esta pendiente: se anulara sin afectar stock.@endif</p>
  <form method="POST" action="{{ route('inventario-almacen.mermas.anular',$merma->id_merma) }}" onsubmit="return confirm('Anular merma?')">@csrf
    <label>Motivo<input name="motivo" required maxlength="250" value="{{ old('motivo') }}"></label>
    <div class="actions" style="margin-top:.75rem"><button class="button secondary" type="submit">Anular</button></div>
  </form>
</section>
@endif
@endsection