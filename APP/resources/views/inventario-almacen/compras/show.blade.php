@extends('layouts.panel')
@section('title','Compra '.$compra->folio)
@section('content')
<div class="page-heading">
  <div>
    <h1>Compra {{ $compra->folio }}</h1>
    <p>{{ $compra->proveedor_actual }} · {{ $sucursal->nombre }}</p>
  </div>
  <div class="actions" style="display:flex;gap:8px;flex-wrap:wrap">
    <a class="button secondary" href="{{ route('inventario-almacen.compras.index') }}">Volver</a>
    @if($puedeEditar ?? false)
      <a class="button secondary" href="{{ route('inventario-almacen.compras.edit', $compra->id_compra) }}">Editar</a>
    @endif
    @if($puedeRecibir)
      <a class="button" href="{{ route('inventario-almacen.recepciones.create', ['compra' => $compra->id_compra]) }}">Recibir mercadería</a>
    @endif
  </div>
</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'compras'])
@include('inventario-almacen.partials.flash')

<section class="card form-card">
  <div class="ia-grid" style="margin-bottom:14px">
    <div class="ia-kpi"><span class="k">Estado</span>
      <span class="v" style="font-size:1rem;margin-top:6px">
        @php($estado = $compra->estado)
        @if($estado === 'recibida') <span class="ia-badge ok">Recibida</span>
        @elseif($estado === 'parcial') <span class="ia-badge warn">Parcial</span>
        @elseif($estado === 'anulada') <span class="ia-badge danger">Anulada</span>
        @else <span class="ia-badge">Registrada</span>
        @endif
      </span>
    </div>
    <div class="ia-kpi"><span class="k">Fecha</span><span class="v" style="font-size:1.05rem">{{ \Illuminate\Support\Str::of($compra->fecha_compra)->substr(0,10) }}</span></div>
    <div class="ia-kpi"><span class="k">Total</span><span class="v" style="font-size:1.2rem">{{ number_format((float)$compra->total_compra, 2, ',', '.') }}</span></div>
  </div>

  <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin:0">
    <div><dt><strong>Proveedor</strong></dt><dd>{{ $compra->proveedor_actual }}</dd></div>
    <div><dt><strong>Documento</strong></dt><dd>{{ $compra->numero_documento ?: '-' }}</dd></div>
    <div><dt><strong>Registró</strong></dt><dd>{{ $compra->registrado_usuario ?? '-' }}</dd></div>
    <div style="grid-column:1/-1"><dt><strong>Observaciónes</strong></dt><dd>{{ $compra->observaciones ?: '-' }}</dd></div>
    @if($compra->estado === 'anulada')
      <div style="grid-column:1/-1"><dt><strong>Motivo anulación</strong></dt><dd>{{ $compra->motivo_anulacion ?? '-' }}</dd></div>
    @endif
  </dl>
</section>

<section class="card form-card" style="margin-top:1rem">
  <h2 style="margin-bottom:10px">Detalle de la compra</h2>
  <div class="table-scroll">
    <table class="ia-table">
      <thead><tr><th>Producto</th><th>Presentación</th><th>Paquetes</th><th>Unid. por paquete</th><th>Costo por paquete</th><th>Subtotal</th></tr></thead>
      <tbody>
        @foreach($detalles as $d)
          <tr>
            <td>{{ $d->producto_nombre }}</td>
            <td>{{ $d->presentacion_nombre }}</td>
            <td>{{ number_format((float)$d->cantidad_paquetes, 3, ',', '.') }}</td>
            <td>{{ number_format((float)$d->unidades_por_paquete, 3, ',', '.') }} {{ $d->unidad_base }}</td>
            <td>{{ number_format((float)$d->costo_por_paquete, 2, ',', '.') }}</td>
            <td>{{ number_format((float)$d->subtotal, 2, ',', '.') }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @if(($compra->estado ?? '') === 'registrada')
    <p class="ia-muted" style="margin-top:10px">Esta compra aún no tiene recepciónes registradas. Puedes editarla o recibirla.</p>
  @elseif(($compra->estado ?? '') === 'parcial')
    <p class="ia-muted" style="margin-top:10px">Esta compra tiene recepciónes parciales. Para corregir, registra otra recepción pendiente o anula la recepción con error (reversa automática).</p>
  @endif
</section>

@if($puedeAnular)
<section class="card form-card" style="margin-top:1rem">
  <h2 style="margin-bottom:8px">Anular compra</h2>
  <p class="ia-muted" style="margin-bottom:10px">Solo se puede anular si no tiene recepciónes registradas.</p>
  <form method="POST" action="{{ route('inventario-almacen.compras.anular', $compra->id_compra) }}" onsubmit="return confirm('¿Anular esta compra?')">
    @csrf
    <label>Motivo
      <input name="motivo" required maxlength="250" value="{{ old('motivo') }}" placeholder="Motivo de anulación">
    </label>
    <div class="actions" style="margin-top:.75rem">
      <button class="button secondary" type="submit">Anular compra</button>
    </div>
  </form>
</section>
@endif
@endsection
