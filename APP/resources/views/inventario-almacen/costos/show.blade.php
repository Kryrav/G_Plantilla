@extends('layouts.panel')
@section('title','Costos - '.$producto->nombre)
@section('content')
<div class="page-heading">
  <div><h1>Costos del producto</h1><p>{{ $producto->nombre }}{{ $sucursal ? ' — '.$sucursal->nombre : '' }}</p></div>
  <div class="actions">
    <a class="button secondary" href="{{ route('inventario-almacen.costos.index') }}">Volver</a>
    <a class="button secondary" href="{{ route('inventario-almacen.kardex.producto', $producto->id_producto) }}">Ver kardex</a>
  </div>
</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'costos'])
@include('inventario-almacen.partials.flash')

<section class="card form-card">
  <div class="ia-grid">
    <div class="ia-kpi"><span class="k">Producto</span><span class="v" style="font-size:18px">{{ $producto->nombre }}</span><span class="ia-muted">{{ $producto->codigo_barras ?? 'Sin código' }} · {{ $producto->categoria ?? 'Sin categoría' }} · {{ $producto->unidad_base }}</span></div>
    <div class="ia-kpi"><span class="k">Stock actual (sucursal)</span><span class="v">{{ rtrim(rtrim(number_format((float)$resumen['stock'], 3, ',', '.'),'0'),',') }}</span><span class="ia-muted">{{ $producto->unidad_base }}</span></div>
    @if($puedeVerCostos)
      <div class="ia-kpi"><span class="k">Último costo real (recepción)</span><span class="v">{{ $resumen['ultimo_costo'] !== null ? number_format((float)$resumen['ultimo_costo'], 4, ',', '.') : '-' }}</span><span class="ia-muted">{{ $resumen['ultimo_proveedor'] ?? 'Sin recepciones' }}{{ $resumen['ultimo_folio'] ? ' · '.$resumen['ultimo_folio'] : '' }}</span></div>
      <div class="ia-kpi"><span class="k">Costo promedio (lotes disponibles)</span><span class="v">{{ $resumen['costo_promedio'] !== null ? number_format((float)$resumen['costo_promedio'], 4, ',', '.') : '-' }}</span><span class="ia-muted">Valorizado: {{ number_format((float)$resumen['valorizado'], 2, ',', '.') }}</span></div>
    @else
      <div class="ia-kpi"><span class="k">Precio de venta</span><span class="v">{{ number_format((float)$producto->precio_venta, 2, ',', '.') }}</span><span class="ia-muted">Precio base del producto</span></div>
      <div class="ia-kpi"><span class="k">Proveedor preferente</span><span class="v" style="font-size:18px">{{ $producto->proveedor_preferente ?? '-' }}</span></div>
    @endif
  </div>
</section>

<section class="card form-card" style="margin-top:1rem">
  <h2 style="margin-bottom:6px">Precio de venta y costo referencial</h2>
  <p class="ia-muted">El <strong>precio de venta</strong> lo define el negocio (no depende del proveedor). El <strong>costo referencial</strong> es manual/global del producto; el costo real de adquisición se toma de compras/recepciones/lotes.</p>
  <form method="POST" action="{{ route('inventario-almacen.costos.precio', $producto->id_producto) }}" style="margin-top:12px;display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;align-items:end">
    @csrf
    @method('PUT')
    <label>Costo referencial (producto)
      <input type="number" step="0.01" min="0" name="precio_compra" value="{{ old('precio_compra', (string)$producto->precio_compra) }}" {{ $puedeEditar ? '' : 'readonly' }} required>
    </label>
    <label>Precio de venta (base)
      <input type="number" step="0.01" min="0" name="precio_venta" value="{{ old('precio_venta', (string)$producto->precio_venta) }}" {{ $puedeEditar ? '' : 'readonly' }} required>
    </label>
    <div>
      @if($puedeEditar)
        <button class="button" type="submit">Guardar precio</button>
      @else
        <span class="ia-muted">Solo lectura (sin permiso de edición).</span>
      @endif
    </div>
  </form>
  @if($puedeVerCostos)
    @php
      $venta = (float)$producto->precio_venta; $ref = (float)$producto->precio_compra; $real = $resumen['ultimo_costo'] ?? $resumen['costo_promedio'];
      $margenRef = $ref > 0 ? (($venta-$ref)/$ref*100) : null;
      $margenReal = $real !== null && (float)$real > 0 ? (($venta-(float)$real)/(float)$real*100) : null;
    @endphp
    <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap">
      <span class="ia-badge">Margen vs ref: {{ $margenRef !== null ? number_format($margenRef,2,',','.').'%' : '-' }}</span>
      <span class="ia-badge {{ $margenReal !== null && $margenReal < 0 ? 'danger' : ($margenReal !== null && $margenReal < 10 ? 'warn' : '') }}">Margen vs costo real: {{ $margenReal !== null ? number_format($margenReal,2,',','.').'%' : '-' }}</span>
    </div>
  @endif
</section>

<section class="card form-card" style="margin-top:1rem">
  <h2 style="margin-bottom:6px">Presentaciones (precio configurado)</h2>
  <p class="ia-muted">Referencia de venta por presentación. La edición detallada de presentaciones sigue en Catálogo (no se modifica desde aquí).</p>
  <div class="table-scroll" style="margin-top:10px">
    <table class="ia-table">
      <thead><tr><th>Presentación</th><th class="num">Unid. por presentación</th><th>Modo</th><th class="num">Precio</th><th>Estado</th></tr></thead>
      <tbody>
      @forelse($presentaciones as $pr)
        <tr>
          <td>{{ $pr->nombre }}@if($pr->codigo_barras)<div class="ia-muted">{{ $pr->codigo_barras }}</div>@endif</td>
          <td class="num">{{ rtrim(rtrim(number_format((float)$pr->unidades_por_presentacion, 3, ',', '.'),'0'),',') }}</td>
          <td>{{ $pr->modo }}</td>
          <td class="num">{{ $pr->precio !== null ? number_format((float)$pr->precio, 2, ',', '.') : '-' }}</td>
          <td>{{ $pr->activo ? 'Activo' : 'Inactivo' }}</td>
        </tr>
      @empty
        <tr><td colspan="5" class="ia-muted">Sin presentaciones registradas.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</section>

@if($puedeVerCostos)
<section class="card form-card" style="margin-top:1rem">
  <h2 style="margin-bottom:6px">Historial de adquisición por proveedor (compras)</h2>
  <p class="ia-muted">Datos reales de compras (excluye anuladas en comparativas; aquí se muestra el estado). El mismo producto puede tener distinto costo según proveedor/compra.</p>
  <form method="GET" action="{{ route('inventario-almacen.costos.show', $producto->id_producto) }}" class="ia-toolbar" style="padding-top:8px">
    <div class="ia-toolbar-left">
      <label>Proveedor
        <select name="proveedor">
          <option value="">Todos</option>
          @foreach($proveedores as $prov)<option value="{{ $prov->id_proveedor }}" @selected($proveedorId == $prov->id_proveedor)>{{ $prov->proveedor }}</option>@endforeach
        </select>
      </label>
    </div>
    <div class="ia-toolbar-right">
      <button class="button secondary" type="submit">Filtrar</button>
      @if($proveedorId)<a class="button secondary" href="{{ route('inventario-almacen.costos.show', $producto->id_producto) }}">Quitar filtro</a>@endif
    </div>
  </form>
  <div class="table-scroll">
    <table class="ia-table">
      <thead><tr><th>Fecha</th><th>Compra</th><th>Proveedor</th><th>Presentación</th><th class="num">Paquetes</th><th class="num">Costo/paquete</th><th class="num">Costo/unid. base</th><th class="num">Subtotal</th><th>Estado</th></tr></thead>
      <tbody>
      @forelse($adquisiciones as $a)
        @php $costoUnidad = ((float)$a->unidades_por_paquete > 0) ? ((float)$a->costo_por_paquete / (float)$a->unidades_por_paquete) : 0; @endphp
        <tr>
          <td>{{ \Carbon\Carbon::parse($a->fecha_compra)->format('d/m/Y') }}</td>
          <td>{{ $a->folio }}</td>
          <td>{{ $a->proveedor }}</td>
          <td>{{ $a->presentacion_nombre }}<div class="ia-muted">{{ $a->unidad_base }}</div></td>
          <td class="num">{{ rtrim(rtrim(number_format((float)$a->cantidad_paquetes, 3, ',', '.'),'0'),',') }}</td>
          <td class="num">{{ number_format((float)$a->costo_por_paquete, 2, ',', '.') }}</td>
          <td class="num">{{ number_format($costoUnidad, 6, ',', '.') }}</td>
          <td class="num">{{ number_format((float)$a->subtotal, 2, ',', '.') }}</td>
          <td><span class="ia-badge {{ $a->compra_estado === 'anulada' ? 'muted' : ($a->compra_estado === 'recibida' ? '' : 'warn') }}">{{ $a->compra_estado }}</span></td>
        </tr>
      @empty
        <tr><td colspan="9" class="ia-muted">Sin compras registradas para este producto.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</section>

<section class="card form-card" style="margin-top:1rem">
  <h2 style="margin-bottom:6px">Recepciones reales (ingresos a inventario)</h2>
  <p class="ia-muted">Estas recepciones son las que generan lote/stock y costo real por unidad base en la sucursal.</p>
  <div class="table-scroll" style="margin-top:10px">
    <table class="ia-table">
      <thead><tr><th>Fecha</th><th>Recepción</th><th>Proveedor</th><th>Presentación</th><th class="num">Cantidad base</th><th class="num">Costo/unid. base</th><th class="num">Subtotal</th><th>Lote</th></tr></thead>
      <tbody>
      @forelse($recepciones as $r)
        <tr>
          <td>{{ \Carbon\Carbon::parse($r->fecha_entrada)->format('d/m/Y H:i') }}</td>
          <td>{{ $r->folio ?? ('#'.$r->id_entrada) }}</td>
          <td>{{ $r->proveedor }}</td>
          <td>{{ $r->presentacion_nombre }}</td>
          <td class="num">{{ rtrim(rtrim(number_format((float)$r->total_unidades_base, 3, ',', '.'),'0'),',') }} {{ $r->unidad_base }}</td>
          <td class="num">{{ number_format((float)$r->costo_por_unidad_base, 6, ',', '.') }}</td>
          <td class="num">{{ number_format((float)$r->subtotal, 2, ',', '.') }}</td>
          <td>{{ $r->lote ?? '-' }}@if($r->fecha_vencimiento)<div class="ia-muted">Vence: {{ $r->fecha_vencimiento }}</div>@endif</td>
        </tr>
      @empty
        <tr><td colspan="8" class="ia-muted">Sin recepciones registradas para este producto en esta sucursal.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</section>
@endif
@endsection
