@extends('layouts.panel')
@section('title','Registrar merma')
@section('content')
<div class="page-heading"><div><h1>Registrar merma</h1><p>{{ $sucursal->nombre }} · se crea en estado pendiente</p></div></div>
@include('inventario-almacen.partials.nav', ['seccion'=>'stock'])
@include('inventario-almacen.partials.flash')
<section class="card form-card">
<form method="POST" action="{{ route('inventario-almacen.mermas.store') }}">
@csrf
<label>Observación general<textarea name="observacion" rows="2">{{ old('observacion') }}</textarea></label>
<h3 style="margin-top:1rem">Detalle (lotes con disponible)</h3>
<div class="table-scroll"><table id="tabla-lineas"><thead><tr><th>Lote / Producto (FEFO)</th><th>Disponible</th><th>Cantidad merma</th><th>Causa</th><th>Obs.</th><th></th></tr></thead><tbody></tbody></table></div>
<div class="actions" style="margin:.75rem 0"><button type="button" class="button secondary" id="add-linea">Agregar renglón</button></div>
<div class="actions"><button class="button" type="submit">Guardar merma</button><a class="button secondary" href="{{ route('inventario-almacen.mermas.index') }}">Cancelar</a></div>
</form>
</section>
<template id="tpl-linea">
<tr>
  <td><select name="__NAME__[id_lote]" required class="lote-sel"><option value="">Seleccione lote...</option>@foreach($lotes as $l)<option value="{{ $l->id_lote }}" data-disp="{{ $l->cantidad_disponible }}">{{ $l->producto }} · Lote {{ $l->codigo_lote ?? '#'.$l->id_lote }} · vence {{ $l->fecha_vencimiento ?? 's/v' }} ({{ $l->unidad_base }})</option>@endforeach</select></td>
  <td class="disp">-</td>
  <td><input type="number" step="0.001" min="0.001" name="__NAME__[cantidad]" required></td>
  <td><select name="__NAME__[causa]" required>@foreach(['vencimiento'=>'Vencimiento','dano'=>'Daño','perdida'=>'Pérdida','contaminacion'=>'Contaminación','otro'=>'Otro'] as $k=>$v)<option value="{{$k}}">{{$v}}</option>@endforeach</select></td>
  <td><input name="__NAME__[observacion]" maxlength="500"></td>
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
