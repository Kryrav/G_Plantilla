@extends('layouts.panel')
@section('title','Nueva recepcion')
@section('content')
<div class="page-heading">
  <div>
    <h1>Nueva recepcion</h1>
    <p>{{ $sucursal->nombre }}@if($compra) - Compra {{ $compra->folio }}@endif</p>
  </div>
  <div class="actions"><a class="button secondary" href="{{ route('inventario-almacen.compras.index') }}">Volver</a></div>
</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'compras'])
@include('inventario-almacen.partials.flash')

<section class="card form-card">
@if(!$compra)
  <form method="GET" action="{{ route('inventario-almacen.recepciones.create') }}" style="margin-bottom:1rem;max-width:520px">
    <label>Vincular compra pendiente (opcional)
      <select name="compra" onchange="this.form.submit()">
        <option value="">-- Recepcion directa --</option>
        @foreach($comprasPendientes as $c)
          <option value="{{ $c->id_compra }}" @selected((string)request('compra')===(string)$c->id_compra)>{{ $c->folio }} - {{ $c->proveedor ?? $c->proveedor_actual ?? '' }} ({{ $c->estado }})</option>
        @endforeach
      </select>
    </label>
  </form>
@endif

<form method="POST" action="{{ route('inventario-almacen.recepciones.store') }}">
@csrf
<input type="hidden" name="clave" value="{{ old('clave', $clave ?? (string) \Illuminate\Support\Str::uuid()) }}">
@if($compra)<input type="hidden" name="id_compra" value="{{ $compra->id_compra }}">@endif
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem">
  @if($compra)
    <label>Proveedor<input value="{{ $compra->proveedor_actual ?? $compra->proveedor ?? '' }}" disabled></label>
  @else
    <label>Proveedor
      <select name="id_proveedor" required>
        <option value="">Seleccione...</option>
        @foreach($proveedores as $p)
          <option value="{{ $p->id_proveedor }}" @selected((string)old('id_proveedor')===(string)$p->id_proveedor)>{{ $p->razon_social }} ({{ $p->ruc }})</option>
        @endforeach
      </select>
    </label>
  @endif
  <label>Fecha recepcion<input type="date" name="fecha_entrada" required value="{{ old('fecha_entrada',$hoy) }}"></label>
  <label>N. documento<input name="numero_documento" maxlength="50" value="{{ old('numero_documento') }}" placeholder="Guia / factura / referencia"></label>
  <label style="grid-column:1/-1">Observaciones<textarea name="observaciones" rows="2">{{ old('observaciones') }}</textarea></label>
</div>

<h3 style="margin:16px 0 8px">Detalle a recibir</h3>
<div class="table-scroll">
<table class="ia-table" id="tabla-lineas">
  <thead><tr>
    @if($compra)
      <th>Renglon compra</th><th>Pendiente</th>
    @else
      <th style="min-width:300px">Presentacion (producto)</th><th>Costo por paquete</th>
    @endif
    <th>Cant. paquetes a recibir</th><th>Lote</th><th>Vencimiento</th>@if(!$compra)<th></th>@endif
  </tr></thead>
  <tbody>
    @if($compra)
      @forelse($lineasCompra as $i => $l)
      <tr>
        <td>
          <input type="hidden" name="lineas[{{ $i }}][id_detalle_compra]" value="{{ $l->id_detalle_compra }}">
          <strong>{{ $l->producto_nombre }}</strong><br>
          <span class="ia-muted">{{ $l->presentacion_nombre }}</span>
        </td>
        <td>{{ number_format((float)$l->cantidad_pendiente,3,',','.') }} paq.</td>
        <td><input type="number" step="0.001" min="0.001" max="{{ $l->cantidad_pendiente }}" name="lineas[{{ $i }}][cantidad_paquetes]" value="{{ old("lineas.$i.cantidad_paquetes", $l->cantidad_pendiente) }}" required></td>
        <td><input name="lineas[{{ $i }}][lote]" maxlength="80" value="{{ old("lineas.$i.lote") }}" placeholder="{{ $l->requiere_lote ? 'Requerido' : 'Opcional' }}" {{ $l->requiere_lote ? 'required' : '' }}></td>
        <td><input type="date" name="lineas[{{ $i }}][fecha_vencimiento]" value="{{ old("lineas.$i.fecha_vencimiento") }}" {{ $l->requiere_vencimiento ? 'required' : '' }}></td>
      </tr>
      @empty
      <tr><td colspan="5">Esta compra no tiene renglones pendientes por recibir.</td></tr>
      @endforelse
    @else
      {{-- filas JS --}}
    @endif
  </tbody>
</table>
</div>

@if(!$compra)
<div class="actions" style="margin:.75rem 0"><button type="button" class="button secondary" id="add-linea">Agregar renglon</button></div>
<template id="tpl-linea">
<tr>
  <td>
    <select name="__NAME__[id_producto_presentacion]" required>
      <option value="">Seleccione...</option>
      @foreach($presentaciones as $pr)
        <option value="{{ $pr->id }}" data-lote="{{ (int)$pr->requiere_lote }}" data-vence="{{ (int)$pr->requiere_vencimiento }}">{{ $pr->producto }} - {{ $pr->presentacion }} ({{ rtrim(rtrim(number_format((float)$pr->unidades_por_presentacion,3,'.',''),'0'),'.') }} {{ $pr->unidad_base }})</option>
      @endforeach
    </select>
  </td>
  <td><input type="number" step="0.01" min="0" name="__NAME__[costo_por_paquete]" required placeholder="0.00"></td>
  <td><input type="number" step="0.001" min="0.001" name="__NAME__[cantidad_paquetes]" required placeholder="0.000"></td>
  <td><input name="__NAME__[lote]" maxlength="80" placeholder="Opcional / segun producto"></td>
  <td><input type="date" name="__NAME__[fecha_vencimiento]"></td>
  <td><button type="button" class="button secondary btn-quitar">Quitar</button></td>
</tr>
</template>
<script>
(function(){
  const tbody=document.querySelector('#tabla-lineas tbody');
  const tpl=document.getElementById('tpl-linea').innerHTML;
  let i=0;
  function add(){ tbody.insertAdjacentHTML('beforeend', tpl.replaceAll('__NAME__', `lineas[${i++}]`)); }
  document.getElementById('add-linea').addEventListener('click', add);
  tbody.addEventListener('click', e=>{ if(e.target.classList.contains('btn-quitar')) { const rows=tbody.querySelectorAll('tr'); if(rows.length>1) e.target.closest('tr').remove(); }});
  tbody.addEventListener('change', e=>{
    if (!e.target.matches('select[name$="[id_producto_presentacion]"]')) return;
    const opt = e.target.selectedOptions[0];
    const row = e.target.closest('tr');
    const lote = row.querySelector('input[name$="[lote]"]');
    const vence = row.querySelector('input[name$="[fecha_vencimiento]"]');
    if (lote) { lote.required = opt?.dataset.lote === '1'; lote.placeholder = lote.required ? 'Requerido' : 'Opcional / segun producto'; }
    if (vence) vence.required = opt?.dataset.vence === '1';
  });
  add();
})();
</script>
@endif

<p class="ia-muted" style="margin-top:10px">Al registrar la recepcion se crean los lotes (disponibles en 0) y luego los movimientos de entrada; el trigger proyecta el stock. Las recepciones registradas no se editan: si hay error, se anulan con reversa.</p>

<div class="actions" style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap">
  <button class="button" type="submit">Registrar recepcion</button>
  <a class="button secondary" href="{{ route('inventario-almacen.compras.index') }}">Cancelar</a>
</div>
</form>
</section>
@endsection