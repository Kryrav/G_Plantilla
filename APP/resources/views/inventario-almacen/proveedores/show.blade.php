@extends('layouts.panel')
@section('title','Proveedor')
@section('content')
<div class="page-heading"><div><h1>Proveedor</h1><p>{{ $registro->razon_social }}</p></div>
  <div class="actions"><a class="button secondary" href="{{ route('inventario-almacen.proveedores.index') }}">Volver</a></div>
</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'proveedores'])
@include('inventario-almacen.partials.flash')

<section class="card form-card">
  <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem">
    <div><dt><strong>RUC</strong></dt><dd>{{ $registro->ruc }}</dd></div>
    <div><dt><strong>Razon social</strong></dt><dd>{{ $registro->razon_social }}</dd></div>
    <div><dt><strong>Contacto</strong></dt><dd>{{ $registro->nombre_contacto ?? '-' }}</dd></div>
    <div><dt><strong>Telefono</strong></dt><dd>{{ $registro->telefono ?? '-' }}</dd></div>
    <div><dt><strong>Correo</strong></dt><dd>{{ $registro->correo ?? '-' }}</dd></div>
    <div><dt><strong>Estado</strong></dt><dd>{{ $registro->activo ? 'Activo':'Inactivo' }}</dd></div>
    <div style="grid-column:1/-1"><dt><strong>Direccion</strong></dt><dd>{{ $registro->direccion ?? '-' }}</dd></div>
  </dl>
</section>

<section class="card form-card" style="margin-top:1rem">
  <h2 style="margin-bottom:10px">Resumen de compras</h2>
  <div class="ia-kpis">
    <div class="ia-kpi"><span class="k">Compras vigentes</span><span class="v">{{ $resumen['compras_vigentes'] }}</span></div>
    <div class="ia-kpi"><span class="k">Recepciones vigentes</span><span class="v">{{ $resumen['recepciones_vigentes'] }}</span></div>
    <div class="ia-kpi"><span class="k">Productos distintos</span><span class="v">{{ $resumen['productos_distintos'] }}</span></div>
    @if($puedeVerCostos ?? false)
      <div class="ia-kpi"><span class="k">Total comprado</span><span class="v">{{ number_format((float)$resumen['total_comprado'], 2, ',', '.') }}</span></div>
    @endif
  </div>
  <p class="ia-muted" style="margin-top:8px">
    Ultima compra:
    @if($resumen['ultima_compra'])
      {{ $resumen['ultima_compra']->folio }} - {{ \Carbon\Carbon::parse($resumen['ultima_compra']->fecha_compra)->format('d/m/Y') }}@if($puedeVerCostos ?? false) - {{ number_format((float)$resumen['ultima_compra']->total_compra, 2, ',', '.') }}@endif
    @else
      Sin compras registradas.
    @endif
  </p>
</section>

<section class="card form-card" style="margin-top:1rem">
  <h2 style="margin-bottom:6px">Productos adquiridos a este proveedor</h2>
  <p class="ia-muted">Cantidades normalizadas a <strong>unidad base</strong>. Se excluyen compras anuladas.@if($puedeVerCostos ?? false) Los costos tambien se muestran por unidad base para comparar.@endif</p>
  <div class="table-scroll" style="margin-top:10px">
    <table class="ia-table">
      <thead>
        <tr>
          <th>Producto</th>
          <th>Ultima compra</th>
          <th class="num">Compras</th>
          <th class="num">Cant. total (base)</th>
          @if($puedeVerCostos ?? false)
            <th class="num">Ultimo costo / unidad</th>
            <th class="num">Costo promedio / unidad</th>
            <th class="num">Total comprado</th>
            <th>Tendencia</th>
          @endif
        </tr>
      </thead>
      <tbody>
      @forelse($productos as $p)
        @php
          $t = $p->tendencia;
          $clase = $t === 'subio' ? 'badge-danger' : ($t === 'bajo' ? 'badge-ok' : ($t === 'igual' ? 'badge-info' : 'badge-warn'));
          $texto = 'Solo 1 compra';
          if ($t === 'subio') $texto = 'Subio +' . number_format((float)$p->diferencia, 4, ',', '.') . ' (' . number_format((float)$p->porcentaje, 2, ',', '.') . '%)';
          elseif ($t === 'bajo') $texto = 'Bajo ' . number_format((float)$p->diferencia, 4, ',', '.') . ' (' . number_format((float)$p->porcentaje, 2, ',', '.') . '%)';
          elseif ($t === 'igual') $texto = 'Sin cambio';
        @endphp
        <tr>
          <td><strong>{{ $p->producto }}</strong><div class="ia-muted">{{ $p->presentacion_ultima }} - {{ $p->unidad_base }}</div></td>
          <td>{{ $p->ultimo_folio }}<div class="ia-muted">{{ \Carbon\Carbon::parse($p->ultima_fecha)->format('d/m/Y') }}</div></td>
          <td class="num">{{ $p->compras }}</td>
          <td class="num">{{ number_format((float)$p->cantidad_base, 3, ',', '.') }} {{ $p->unidad_base }}</td>
          @if($puedeVerCostos ?? false)
            <td class="num">{{ number_format((float)$p->ultimo_costo, 4, ',', '.') }}</td>
            <td class="num">{{ number_format((float)$p->promedio_costo, 4, ',', '.') }}</td>
            <td class="num">{{ number_format((float)$p->total_comprado, 2, ',', '.') }}</td>
            <td><span class="ia-badge {{ $clase }}">{{ $texto }}</span></td>
          @endif
        </tr>
      @empty
        <tr><td colspan="{{ ($puedeVerCostos ?? false) ? 8 : 4 }}" class="ia-muted">Este proveedor aun no tiene compras vigentes registradas.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</section>

@if($puedeVerCostos ?? false)
<section class="card form-card" style="margin-top:1rem">
  <h2 style="margin-bottom:6px">Comparativa vs mejor precio registrado</h2>
  <p class="ia-muted">Compara el ultimo costo por unidad base de este proveedor contra el mejor precio vigente encontrado en compras (cualquier proveedor). Sirve para decidir si conviene seguir o cambiar.</p>
  <div class="table-scroll" style="margin-top:10px">
    <table class="ia-table">
      <thead>
        <tr>
          <th>Producto</th>
          <th class="num">Este proveedor</th>
          <th class="num">Mejor precio</th>
          <th>Mejor proveedor</th>
          <th class="num">Diferencia</th>
          <th>Evaluacion</th>
        </tr>
      </thead>
      <tbody>
      @forelse($comparativa as $c)
        @php
          $dif = (float) $c->diferencia;
          $esMejor = (bool) $c->mejor_es_este || abs($dif) < 0.000001;
          $clase = $esMejor ? 'badge-ok' : 'badge-danger';
          $label = $esMejor ? 'Mejor opcion / igual' : ('Mas caro +' . number_format($dif, 4, ',', '.') . ' (' . number_format((float)$c->porcentaje, 2, ',', '.') . '%)');
        @endphp
        <tr>
          <td><strong>{{ $c->producto }}</strong><div class="ia-muted">{{ $c->unidad_base }}</div></td>
          <td class="num">{{ number_format((float)$c->mi_costo, 4, ',', '.') }}</td>
          <td class="num">{{ number_format((float)$c->mejor_costo, 4, ',', '.') }}</td>
          <td>{{ $c->mejor_proveedor }}</td>
          <td class="num">{{ number_format($dif, 4, ',', '.') }}</td>
          <td><span class="ia-badge {{ $clase }}">{{ $label }}</span></td>
        </tr>
      @empty
        <tr><td colspan="6" class="ia-muted">Sin datos para comparar.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</section>

<section class="card form-card" style="margin-top:1rem">
  <h2 style="margin-bottom:6px">Stock actual comprado a este proveedor</h2>
  <p class="ia-muted">Lotes disponibles en inventario que ingresaron por recepciones de este proveedor. Valorizacion = cantidad disponible x costo unitario del lote.</p>
  <div class="table-scroll" style="margin-top:10px">
    <table class="ia-table">
      <thead>
        <tr>
          <th>Producto</th>
          <th>Lote</th>
          <th>Vencimiento</th>
          <th class="num">Disponible</th>
          <th class="num">Costo unit.</th>
          <th class="num">Valorizado</th>
        </tr>
      </thead>
      <tbody>
      @forelse($stockValorizado as $s)
        <tr>
          <td>{{ $s->producto }}</td>
          <td>{{ $s->codigo_lote ?: '-' }}</td>
          <td>{{ $s->fecha_vencimiento ? \Carbon\Carbon::parse($s->fecha_vencimiento)->format('d/m/Y') : 's/v' }}</td>
          <td class="num">{{ number_format((float)$s->cantidad_disponible, 3, ',', '.') }} {{ $s->unidad_base }}</td>
          <td class="num">{{ number_format((float)$s->costo_unitario, 4, ',', '.') }}</td>
          <td class="num">{{ number_format((float)$s->valorizado, 2, ',', '.') }}</td>
        </tr>
      @empty
        <tr><td colspan="6" class="ia-muted">No hay stock disponible actualmente comprado a este proveedor.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</section>
@endif
@endsection