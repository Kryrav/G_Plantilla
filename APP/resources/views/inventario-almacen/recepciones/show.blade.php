@extends('layouts.panel')

@section('title','Recepcion '.($doc->folio ?? ('#'.$doc->id_entrada)))

@section('content')

<div class="page-heading">

  <div><h1>Recepcion {{ $doc->folio ?? ('#'.$doc->id_entrada) }}</h1><p>{{ $doc->proveedor_nombre ?? '-' }} - {{ $sucursal->nombre }}</p></div>

  <div class="actions" style="display:flex;gap:8px;flex-wrap:wrap">

    <a class="button secondary" href="{{ route('inventario-almacen.compras.index') }}">Volver</a>

    @if(!empty($doc->id_compra))

      <a class="button secondary" href="{{ route('inventario-almacen.compras.show',$doc->id_compra) }}">Ver compra</a>

    @endif

  </div>

</div>

@include('inventario-almacen.partials.nav', ['seccion'=>'compras'])

@include('inventario-almacen.partials.flash')



<section class="card form-card">

  <div class="ia-grid" style="margin-bottom:14px">

    <div class="ia-kpi"><span class="k">Estado</span><span class="v" style="font-size:1rem;margin-top:6px">@if($doc->estado==='anulada')<span class="ia-badge danger">Anulada</span>@else<span class="ia-badge ok">Registrada</span>@endif</span></div>

    <div class="ia-kpi"><span class="k">Fecha</span><span class="v" style="font-size:1.05rem">{{ \Illuminate\Support\Str::of($doc->fecha_entrada)->substr(0,10) }}</span></div>

    @if($puedeVerCostos ?? false)
    <div class="ia-kpi"><span class="k">Total</span><span class="v" style="font-size:1.2rem">{{ number_format((float)$doc->total_compra,2,',','.') }}</span></div>
    @endif

  </div>

  <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin:0">

    <div><dt><strong>Compra</strong></dt><dd>{{ $doc->compra_folio ?? '-' }}</dd></div>

    <div><dt><strong>Documento</strong></dt><dd>{{ $doc->numero_documento ?: '-' }}</dd></div>

    <div><dt><strong>Registro</strong></dt><dd>{{ $doc->registrado_usuario ?? '-' }}</dd></div>

    <div style="grid-column:1/-1"><dt><strong>Observaciones</strong></dt><dd>{{ $doc->observaciones ?: '-' }}</dd></div>

    @if($doc->estado==='anulada')

      <div style="grid-column:1/-1"><dt><strong>Motivo anulacion</strong></dt><dd>{{ $doc->motivo_anulacion ?? '-' }}</dd></div>

    @endif

  </dl>

</section>



<section class="card form-card" style="margin-top:1rem">

  <h2 style="margin-bottom:10px">Detalle recibido</h2>

  <div class="table-scroll"><table class="ia-table">

    <thead><tr><th>Producto</th><th>Presentacion</th><th>Paquetes</th><th>Unid. por paquete</th>@if($puedeVerCostos ?? false)<th>Costo por paquete</th><th>Subtotal</th>@endif</tr></thead>

    <tbody>

      @foreach($detalles as $d)

      <tr>

        <td>{{ $d->producto_nombre }}</td>

        <td>{{ $d->presentacion_nombre }}</td>

        <td>{{ number_format((float)$d->cantidad_paquetes,3,',','.') }}</td>

        <td>{{ number_format((float)$d->unidades_por_paquete,3,',','.') }} {{ $d->unidad_base_recepcion ?? '' }}</td>

        @if($puedeVerCostos ?? false)
        <td>{{ number_format((float)$d->costo_por_paquete,2,',','.') }}</td>

        <td>{{ number_format((float)$d->subtotal,2,',','.') }}</td>
        @endif

      </tr>

      @endforeach

    </tbody>

  </table></div>

  <p class="ia-muted" style="margin-top:10px">Las recepciones registradas no se editan. Si hubo error, anulala: el sistema genera movimientos de reversa y recompone stock.</p>

</section>



@if($puedeAnular)

<section class="card form-card" style="margin-top:1rem">

  <h2 style="margin-bottom:8px">Anular recepcion</h2>

  <form method="POST" action="{{ route('inventario-almacen.recepciones.anular', $doc->id_entrada) }}" onsubmit="return confirm('Anular esta recepcion? Se crearan movimientos de reversa.')">

    @csrf

    <label>Motivo<input name="motivo" required maxlength="250" value="{{ old('motivo') }}" placeholder="Motivo de anulacion"></label>

    <div class="actions" style="margin-top:.75rem"><button class="button secondary" type="submit">Anular recepcion</button></div>

  </form>

</section>

@endif

@endsection