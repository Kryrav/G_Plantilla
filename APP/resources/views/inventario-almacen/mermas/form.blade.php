@extends('layouts.panel')
@section('title','Registrar merma')
@section('content')
<div class="page-heading"><div><h1>Registrar merma</h1><p>{{ $sucursal->nombre }} - se crea como pendiente y luego se confirma</p></div>
  <div class="actions"><a class="button secondary" href="{{ route('inventario-almacen.stock') }}">Volver a stock</a></div>
</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'stock'])
@include('inventario-almacen.partials.flash')
<section class="card form-card">
<form method="POST" action="{{ route('inventario-almacen.mermas.store') }}">
@csrf
<input type="hidden" name="clave" value="{{ old('clave', $clave ?? (string) \Illuminate\Support\Str::uuid()) }}">
<label>Motivo / observacion<textarea name="motivo" rows="2" maxlength="500">{{ old('motivo') }}</textarea></label>
<h3 style="margin-top:1rem">Detalle (lotes con disponible)</h3>
<div class="table-scroll"><table id="tabla-lineas" class="ia-table"><thead><tr><th style="min-width:320px">Lote / Producto (FEFO)</th><th>Disponible</th><th style="width:160px">Cantidad merma</th><th style="width:90px"></th></tr></thead><tbody></tbody></table></div>
<div class="actions" style="margin:.75rem 0"><button type="button" class="button secondary" id="add-linea">Agregar renglon</button></div>
<div class="actions"><button class="button" type="submit">Guardar merma pendiente</button><a class="button secondary" href="{{ route('inventario-almacen.stock') }}">Cancelar</a></div>
</form>
</section>
<template id="tpl-linea">
<tr>
  <td><select name="__NAME__[id_lote]" required class="lote-sel"><option value="">Seleccione lote...</option>@foreach($lotes as $l)<option value="{{ $l->id_lote }}" data-disp="{{ $l->cantidad_disponible }}">{{ $l->producto }} - Lote {{ $l->codigo_lote ?? '#'.$l->id_lote }} - vence {{ $l->fecha_vencimiento ?? 's/v' }} ({{ $l->unidad_base }})</option>@endforeach</select></td>
  <td class="disp">-</td>
  <td><input type="number" step="0.001" min="0.001" name="__NAME__[cantidad]" required></td>
  <td><button type="button" class="button secondary btn-quitar">Quitar</button></td>
</tr>
</template>
<script>
(function(){
  const tbody=document.querySelector('#tabla-lineas tbody'); const tpl=document.getElementById('tpl-linea').innerHTML; let i=0;
  function add(){ tbody.insertAdjacentHTML('beforeend', tpl.replaceAll('__NAME__', `lineas[${i++}]`)); }
  document.getElementById('add-linea').addEventListener('click', add);
  tbody.addEventListener('change', e=>{ if(e.target.classList.contains('lote-sel')){ const o=e.target.selectedOptions[0]; e.target.closest('tr').querySelector('.disp').textContent=o?.dataset.disp||'-'; }});
  tbody.addEventListener('click', e=>{ if(e.target.classList.contains('btn-quitar')) e.target.closest('tr').remove(); });
  add();
})();
</script>
@endsection