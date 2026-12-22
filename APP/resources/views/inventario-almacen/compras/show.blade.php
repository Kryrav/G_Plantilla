@extends('layouts.panel')
@section('title','Compra '.$compra->folio)
@section('content')
<div class="page-heading">
  <div><h1>Compra {{ $compra->folio }}</h1><p>{{ $sucursal->nombre }} - {{ $compra->proveedor_actual }}</p></div>
  <div class="actions">
    <a class="button secondary" href="{{ route('inventario-almacen.compras.index') }}">Volver</a>
    @if($puedeRecibir ?? false)
      <a class="button" href="{{ route('inventario-almacen.recepciones.create', ['compra'=>$compra->id_compra]) }}">Recibir mercaderia</a>
    @endif
  </div>
</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'compras'])
@include('inventario-almacen.partials.flash')

@php
  $estado = $compra->estado;
  $clase = $estado==='recibida' ? 'badge-ok' : ($estado==='anulada' ? 'badge-danger' : ($estado==='parcial' ? 'badge-info' : 'badge-warn'));
@endphp

<section class="card form-card">
  <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem">
    <div><dt><strong>Estado</strong></dt><dd><span class="ia-badge {{ $clase }}">{{ ucfirst($estado) }}</span></dd></div>
    <div><dt><strong>Fecha</strong></dt><dd>{{ \Carbon\Carbon::parse($compra->fecha_compra)->format('d/m/Y') }}</dd></div>
    <div><dt><strong>Proveedor</strong></dt><dd>{{ $compra->proveedor_actual }}</dd></div>
    <div><dt><strong>N. documento</strong></dt><dd>{{ $compra->numero_documento ?? '-' }}</dd></div>
    @if($puedeVerCostos ?? false)<div><dt><strong>Total</strong></dt><dd>{{ number_format((float)$compra->total_compra, 2, ',', '.') }}</dd></div>@endif
    <div><dt><strong>Registrado por</strong></dt><dd>{{ $compra->registrado_usuario ?? '-' }}</dd></div>
    <div style="grid-column:1/-1"><dt><strong>Observaciones</strong></dt><dd>{{ $compra->observaciones ?: '-' }}</dd></div>
  </dl>
</section>

<section class="card form-card" style="margin-top:1rem">
  <h2 style="margin-bottom:10px">Detalle</h2>
  <div class="table-scroll"><table class="ia-table">
    <thead><tr><th>Producto</th><th>Presentacion</th><th>Paquetes</th><th>Unid. por paquete</th>@if($puedeVerCostos ?? false)<th>Costo por paquete</th><th>Subtotal</th>@endif</tr></thead>
    <tbody>
      @foreach($detalles as $d)
      <tr>
        <td>{{ $d->producto_nombre }}</td>
        <td>{{ $d->presentacion_nombre }}</td>
        <td>{{ rtrim(rtrim(number_format((float)$d->cantidad_paquetes, 3, ',', '.'),'0'),',') }}</td>
        <td>{{ rtrim(rtrim(number_format((float)$d->unidades_por_paquete, 3, ',', '.'),'0'),',') }} {{ $d->unidad_base }}</td>
        @if($puedeVerCostos ?? false)<td>{{ number_format((float)$d->costo_por_paquete, 2, ',', '.') }}</td>
        <td>{{ number_format((float)$d->subtotal, 2, ',', '.') }}</td>@endif
      </tr>
      @endforeach
    </tbody>
  </table></div>

  @if($compra->estado === 'registrada')
    <p class="ia-muted" style="margin-top:10px">Esta compra aun no tiene recepciones registradas. Puedes recibirla o anularla; si hubo un error en los datos, anula y crea una nueva (las compras no se editan para conservar el historial).</p>
  @endif
</section>

@if($puedeAnular)
<section class="card form-card" style="margin-top:1rem">
  <h2 style="margin-bottom:8px">Anular compra</h2>
  <p class="ia-muted">Solo se permite si no tiene recepciones registradas. Si ya hubo recepciones, anula primero la recepcion.</p>
  <form method="POST" action="{{ route('inventario-almacen.compras.anular', $compra->id_compra) }}" class="form-actions" style="display:flex;gap:8px;flex-wrap:wrap">
    @csrf
    <input name="motivo" required maxlength="255" placeholder="Motivo de anulacion" style="min-width:320px">
    <button class="button secondary" type="submit" onclick="return confirm('Se anulara la compra. Continuar?')">Anular compra</button>
  </form>
</section>
@endif
@endsection