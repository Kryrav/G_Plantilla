@extends('layouts.panel')
@section('title', ($compra ? 'Editar compra' : 'Nueva compra'))
@section('content')
@php($esEdicion = (bool) $compra)
<div class="page-heading">
  <div>
    <h1>{{ $esEdicion ? 'Editar compra' : 'Nueva orden de compra' }}</h1>
    <p>{{ $sucursal->nombre }}{{ $esEdicion ? ' · '.$compra->folio : '' }}</p>
  </div>
  <div class="actions">
    <a class="button secondary" href="{{ $esEdicion ? route('inventario-almacen.compras.show', $compra->id_compra) : route('inventario-almacen.compras.index') }}">Volver</a>
  </div>
</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'compras'])
@include('inventario-almacen.partials.flash')

<section class="card form-card">
  <form method="POST" action="{{ $esEdicion ? route('inventario-almacen.compras.update', $compra->id_compra) : route('inventario-almacen.compras.store') }}" id="form-compra">
    @csrf
    @if($esEdicion) @method('PUT') @endif

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem">
      <label>Proveedor
        <select name="id_proveedor" required>
          <option value="">Seleccione...</option>
          @foreach($proveedores as $p)
            <option value="{{ $p->id_proveedor }}" @selected((string)old('id_proveedor', $compra->id_proveedor ?? '') === (string)$p->id_proveedor)>
              {{ $p->razon_social }} ({{ $p->ruc }})
            </option>
          @endforeach
        </select>
      </label>
      <label>Fecha
        <input type="date" name="fecha_compra" required value="{{ old('fecha_compra', $compra ? \Illuminate\Support\Str::of($compra->fecha_compra)->substr(0,10) : $hoy) }}">
      </label>
      <label>N° documento
        <input name="numero_documento" maxlength="50" value="{{ old('numero_documento', $compra->numero_documento ?? '') }}" placeholder="Factura / guía / referencia">
      </label>
      <label style="grid-column:1/-1">Observaciónes
        <textarea name="observaciones" rows="2" placeholder="Opcional">{{ old('observaciones', $compra->observaciones ?? '') }}</textarea>
      </label>
    </div>

    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin:16px 0 8px">
      <h3 style="margin:0">Detalle</h3>
      <button type="button" class="button secondary" id="add-linea">Agregar renglón</button>
    </div>

    <div class="table-scroll">
      <table class="ia-table" id="tabla-lineas">
        <thead>
          <tr>
            <th style="min-width:320px">Presentación (producto)</th>
            <th style="min-width:140px">Cant. paquetes</th>
            <th style="min-width:160px">Costo por paquete</th>
            <th style="width:90px"></th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>

    <p class="ia-muted" style="margin-top:10px">El stock no se mueve al guardar la compra. Se mueve cuando registres la recepción.</p>

    <div class="actions" style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap">
      <button class="button" type="submit">{{ $esEdicion ? 'Guardar cambios' : 'Registrar compra' }}</button>
      <a class="button secondary" href="{{ $esEdicion ? route('inventario-almacen.compras.show', $compra->id_compra) : route('inventario-almacen.compras.index') }}">Cancelar</a>
    </div>
  </form>
</section>

<template id="tpl-linea">
<tr>
  <td>
    <select name="__NAME__[id_producto_presentacion]" required>
      <option value="">Seleccione...</option>
      @foreach($presentaciones as $pr)
        <option value="{{ $pr->id }}">{{ $pr->producto }} — {{ $pr->presentacion }} ({{ rtrim(rtrim(number_format((float)$pr->unidades_por_presentacion,3,'.',''),'0'),'.') }} {{ $pr->unidad_base }})</option>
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
  @php($lineasPrevias = old('lineas', $previas))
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

  document.getElementById('add-linea').addEventListener('click', function () { add(null); });
  tbody.addEventListener('click', function (e) {
    if (e.target.classList.contains('btn-quitar')) {
      const rows = tbody.querySelectorAll('tr');
      if (rows.length <= 1) return;
      e.target.closest('tr').remove();
    }
  });

  if (Array.isArray(previas) && previas.length) {
    previas.forEach(function (r) { add(r); });
  } else {
    add(null);
  }
})();
</script>
@endsection
