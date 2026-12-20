@extends('layouts.panel')
@section('title', 'Nueva compra')
@section('content')
<div class="page-heading">
  <div>
    <h1>Nueva orden de compra</h1>
    <p>{{ $sucursal->nombre }}</p>
  </div>
  <div class="actions">
    <a class="button secondary" href="{{ route('inventario-almacen.compras.index') }}">Volver</a>
  </div>
</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'compras'])
@include('inventario-almacen.partials.flash')

<section class="card form-card">
  <form method="POST" action="{{ route('inventario-almacen.compras.store') }}" id="form-compra">
    @csrf
    <input type="hidden" name="clave" value="{{ old('clave', $clave ?? (string) \Illuminate\Support\Str::uuid()) }}">

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem">
      <label>Proveedor
        <select name="id_proveedor" required>
          <option value="">Seleccione...</option>
          @foreach($proveedores as $p)
            <option value="{{ $p->id_proveedor }}" @selected(old('id_proveedor') == $p->id_proveedor)>{{ $p->razon_social }} ({{ $p->ruc }})</option>
          @endforeach
        </select>
      </label>
      <label>Fecha compra
        <input type="date" name="fecha_compra" required value="{{ old('fecha_compra', $hoy) }}">
      </label>
      <label>N. documento (opcional)
        <input name="numero_documento" maxlength="50" value="{{ old('numero_documento') }}" placeholder="OC / factura / referencia">
      </label>
    </div>

    <label style="display:block;margin-top:1rem">Observaciones
      <textarea name="observaciones" rows="2" style="width:100%">{{ old('observaciones') }}</textarea>
    </label>

    <h3 style="margin:1.25rem 0 .5rem">Renglones</h3>
    <p class="ia-muted">Registra el costo por paquete tal como lo cotiza el proveedor. Las compras no se editan despues de guardadas; si hay un error, anulala y crea una nueva.</p>
    <div class="table-scroll">
      <table class="ia-table" id="tabla-lineas">
        <thead><tr><th style="min-width:320px">Presentacion (producto)</th><th style="width:160px">Cant. paquetes</th><th style="width:170px">Costo por paquete</th><th style="width:90px"></th></tr></thead>
        <tbody></tbody>
      </table>
    </div>
    <div style="margin-top:.75rem;display:flex;gap:.75rem;align-items:center">
      <button type="button" class="button secondary" id="add-linea">+ Agregar renglon</button>
      <span class="ia-muted" id="total-estimado"></span>
    </div>

    <div style="margin-top:1.25rem;display:flex;gap:.75rem">
      <button class="button" type="submit">Registrar compra</button>
      <a class="button secondary" href="{{ route('inventario-almacen.compras.index') }}">Cancelar</a>
    </div>
  </form>
</section>

<template id="tpl-linea">
<tr>
  <td>
    <select name="__NAME__[id_producto_presentacion]" required>
      <option value="">Seleccione presentacion...</option>
      @foreach($presentaciones as $pr)
        <option value="{{ $pr->id }}">{{ $pr->producto }} - {{ $pr->presentacion }} ({{ rtrim(rtrim(number_format((float)$pr->unidades_por_presentacion,3,'.',''),'0'),'.') }} {{ $pr->unidad_base }})</option>
      @endforeach
    </select>
  </td>
  <td><input type="number" step="0.001" min="0.001" name="__NAME__[cantidad_paquetes]" required placeholder="0.000"></td>
  <td><input type="number" step="0.01" min="0" name="__NAME__[costo_por_paquete]" required placeholder="0.00"></td>
  <td><button type="button" class="button secondary btn-quitar">Quitar</button></td>
</tr>
</template>

<script>
(function () {
  const tbody = document.querySelector('#tabla-lineas tbody');
  const tpl = document.getElementById('tpl-linea').innerHTML;
  let i = 0;
  @php($lineasPrevias = old('lineas', $previas ?? []))
  const previas = @json($lineasPrevias);

  function add(data) {
    const name = `lineas[${i++}]`;
    tbody.insertAdjacentHTML('beforeend', tpl.replaceAll('__NAME__', name));
    const row = tbody.lastElementChild;
    if (data) {
      const sel = row.querySelector('select');
      const cant = row.querySelector('input[name$="[cantidad_paquetes]"]');
      const costo = row.querySelector('input[name$="[costo_por_paquete]"]');
      if (sel && data.id_producto_presentacion) sel.value = String(data.id_producto_presentacion);
      if (cant && data.cantidad_paquetes != null) cant.value = data.cantidad_paquetes;
      if (costo && data.costo_por_paquete != null) costo.value = data.costo_por_paquete;
    }
  }

  function total() {
    let t = 0;
    tbody.querySelectorAll('tr').forEach(tr => {
      const c = parseFloat(tr.querySelector('input[name$="[cantidad_paquetes]"]')?.value || 0);
      const p = parseFloat(tr.querySelector('input[name$="[costo_por_paquete]"]')?.value || 0);
      t += c * p;
    });
    document.getElementById('total-estimado').textContent = t > 0 ? ('Total estimado: ' + t.toFixed(2)) : '';
  }

  document.getElementById('add-linea').addEventListener('click', () => add());
  tbody.addEventListener('click', e => { if (e.target.classList.contains('btn-quitar')) { e.target.closest('tr').remove(); total(); } });
  tbody.addEventListener('input', total);

  if (Array.isArray(previas) && previas.length) { previas.forEach(v => add(v)); } else { add(); }
  total();
})();
</script>
@endsection