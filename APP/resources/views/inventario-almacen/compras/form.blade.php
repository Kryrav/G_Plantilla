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
        <select name="id_proveedor" id="proveedor-select" required>
          <option value="">Seleccione...</option>
          @foreach($proveedores as $p)
            <option value="{{ $p->id_proveedor }}" @selected((string)old('id_proveedor', $proveedorId ?? '') === (string)$p->id_proveedor)>{{ $p->razon_social }} ({{ $p->ruc }})</option>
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

    <div style="display:flex;justify-content:space-between;gap:1rem;align-items:flex-end;flex-wrap:wrap;margin-top:1.25rem">
      <div>
        <h3 style="margin:0 0 .25rem">Renglones</h3>
        <p class="ia-muted" style="margin:0">Selecciona la presentación (unidad/paquete/caja). El costo se sugiere por proveedor y puedes ajustarlo. Las compras no se editan: para corregir, anula y crea otra.</p>
      </div>
      <label style="display:flex;gap:.5rem;align-items:center;font-size:13px;color:#5b6777;user-select:none">
        <input type="checkbox" id="solo-habituales" checked>
        Mostrar solo habituales del proveedor (si existen)
      </label>
    </div>

    <div class="table-scroll" style="margin-top:.75rem">
      <table class="ia-table" id="tabla-lineas">
        <thead><tr>
          <th style="min-width:320px">Presentación (producto)</th>
          <th style="width:130px">Cant. paquetes</th>
          <th style="width:170px">Total unidades</th>
          <th style="width:170px">Costo por paquete</th>
          <th style="width:150px">Costo / unidad base</th>
          <th style="width:130px">Subtotal</th>
          <th style="width:90px"></th>
        </tr></thead>
        <tbody></tbody>
        <tfoot>
          <tr>
            <td colspan="5" style="text-align:right"><strong>Total estimado</strong></td>
            <td id="total-estimado" style="font-weight:700">0.00</td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>
    <div style="margin-top:.75rem;display:flex;gap:.75rem;align-items:center;flex-wrap:wrap">
      <button type="button" class="button secondary" id="add-linea">+ Agregar renglón</button>
      <span class="ia-muted" id="ayuda-proveedor"></span>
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
    <select name="__NAME__[id_producto_presentacion]" class="sel-presentacion" required>
      <option value="">Seleccione presentación...</option>
    </select>
    <div class="ia-muted pres-meta" style="margin-top:4px;font-size:11px"></div>
  </td>
  <td>
    <input type="number" step="1" min="1" name="__NAME__[cantidad_paquetes]" class="inp-cant" required placeholder="0" inputmode="numeric">
  </td>
  <td>
    <div class="calc-unidades" style="font-weight:600">-</div>
    <div class="ia-muted calc-unidades-det" style="font-size:11px"></div>
  </td>
  <td>
    <input type="number" step="0.01" min="0" name="__NAME__[costo_por_paquete]" class="inp-costo" required placeholder="0.00">
    <div class="ia-muted costo-origen" style="font-size:11px;margin-top:4px"></div>
  </td>
  <td>
    <div class="calc-costo-unit">-</div>
  </td>
  <td>
    <div class="calc-subtotal" style="font-weight:600">0.00</div>
  </td>
  <td><button type="button" class="button secondary btn-quitar">Quitar</button></td>
</tr>
</template>

<script>
(function () {
  const tbody = document.querySelector('#tabla-lineas tbody');
  const tpl = document.getElementById('tpl-linea').innerHTML;
  const proveedorSel = document.getElementById('proveedor-select');
  const soloHabituales = document.getElementById('solo-habituales');
  const ayudaProveedor = document.getElementById('ayuda-proveedor');
  const datosUrl = @json(route('inventario-almacen.compras.datos-proveedor'));
  let i = 0;
  const previas = @json(old('lineas', $previas ?? []));
  const inicial = @json($datosProveedor);
  let state = {
    presentaciones: @json($presentacionesJs),
    habituales: [],
    costos: {},
    productos_proveedor: []
  };

  function aplicarDatosProveedor(data) {
    if (!data) { state.habituales = []; state.costos = {}; state.productos_proveedor = []; return; }
    if (Array.isArray(data.presentaciones) && data.presentaciones.length) state.presentaciones = data.presentaciones;
    state.habituales = (data.habituales || []).map(Number);
    state.costos = data.costos || {};
    state.productos_proveedor = (data.productos_proveedor || []).map(Number);
  }
  aplicarDatosProveedor(inicial);

  function mapaPresentaciones() {
    const m = new Map();
    state.presentaciones.forEach(p => m.set(Number(p.id), p));
    return m;
  }

  function labelPresentacion(p) {
    const u = fmtNum(p.unidades_por_presentacion);
    return `${p.producto} — ${p.presentacion} (${u} ${p.unidad_base})`;
  }

  function fmtNum(v) {
    const n = Number(v);
    if (!Number.isFinite(n)) return String(v ?? '');
    return n.toLocaleString('es-PE', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
  }
  function fmtMoney(v) {
    const n = Number(v);
    if (!Number.isFinite(n)) return '-';
    return n.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function fmtUnit(v) {
    const n = Number(v);
    if (!Number.isFinite(n)) return '-';
    return n.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 6 });
  }

  function opcion(p, selectedId) {
    const opt = document.createElement('option');
    opt.value = p.id;
    opt.textContent = labelPresentacion(p);
    opt.dataset.unidades = p.unidades_por_presentacion;
    opt.dataset.unidadBase = p.unidad_base;
    opt.dataset.producto = p.id_producto;
    if (String(selectedId) === String(p.id)) opt.selected = true;
    return opt;
  }

  function buildSelectOptions(select, selectedId) {
    const current = selectedId ?? select.value;
    select.innerHTML = '';
    const ph = document.createElement('option');
    ph.value = '';
    ph.textContent = 'Seleccione presentación...';
    select.appendChild(ph);

    const habitualesSet = new Set(state.habituales.map(Number));
    const productosProv = new Set(state.productos_proveedor.map(Number));
    const soloHab = soloHabituales.checked && (habitualesSet.size > 0 || productosProv.size > 0);

    const habituales = [];
    const otrosProv = [];
    const resto = [];
    state.presentaciones.forEach(p => {
      const id = Number(p.id);
      const pid = Number(p.id_producto);
      if (habitualesSet.has(id)) habituales.push(p);
      else if (productosProv.has(pid)) otrosProv.push(p);
      else resto.push(p);
    });

    function appendGroup(label, items) {
      if (!items.length) return;
      const og = document.createElement('optgroup');
      og.label = label;
      items.forEach(p => og.appendChild(opcion(p, current)));
      select.appendChild(og);
    }

    if (soloHab) {
      appendGroup('Habituales de este proveedor', habituales);
      appendGroup('Otros del mismo proveedor', otrosProv);
      appendGroup('Otros productos (disponibles)', resto);
      if (!habituales.length && !otrosProv.length && resto.length) {
        ayudaProveedor.textContent = 'Este proveedor no tiene historial aún: se muestran todos los productos. El costo se sugiere por referencia/historial global.';
      } else {
        ayudaProveedor.textContent = habituales.length ? 'Se priorizan presentaciones que ya compraste a este proveedor. Puedes elegir igual cualquier otro producto.' : 'Sin compras previas a este proveedor: se muestran productos de otros proveedores/referenciales.';
      }
    } else {
      appendGroup('Productos / presentaciones', state.presentaciones);
      ayudaProveedor.textContent = state.habituales.length ? 'Mostrando todas las presentaciones.' : (proveedorSel.value ? 'Proveedor sin historial: mostrando todos los productos.' : 'Selecciona un proveedor para autocompletar costos habituales.');
    }

    // ensure selected value remains even if not in filtered groups (shouldn't happen)
    if (current && !select.value) {
      const p = mapaPresentaciones().get(Number(current));
      if (p) { select.appendChild(opcion(p, current)); select.value = String(current); }
    }
  }

  function sugerenciaCosto(presentacionId) {
    const info = state.costos[String(presentacionId)] || state.costos[Number(presentacionId)];
    if (!info || info.costo_por_paquete === null || info.costo_por_paquete === undefined || info.costo_por_paquete === '') return null;
    return info;
  }

  function origenTexto(origen) {
    if (origen === 'proveedor') return 'Último costo con este proveedor (editable).';
    if (origen === 'otro_proveedor') return 'Último costo registrado (otro proveedor), ajusta si este proveedor cobra diferente.';
    if (origen === 'referencial') return 'Sugerido desde costo referencial del producto (editable).';
    return '';
  }

  function recalcularFila(row) {
    const sel = row.querySelector('.sel-presentacion');
    const cant = row.querySelector('.inp-cant');
    const costo = row.querySelector('.inp-costo');
    const p = mapaPresentaciones().get(Number(sel.value));
    const unidadesEl = row.querySelector('.calc-unidades');
    const unidadesDet = row.querySelector('.calc-unidades-det');
    const costoUnitEl = row.querySelector('.calc-costo-unit');
    const subtotalEl = row.querySelector('.calc-subtotal');
    const meta = row.querySelector('.pres-meta');

    if (!p) {
      unidadesEl.textContent = '-'; unidadesDet.textContent = ''; costoUnitEl.textContent = '-'; subtotalEl.textContent = '0.00'; meta.textContent = '';
      total(); return;
    }

    const unidadesPorPaquete = Number(p.unidades_por_presentacion || 0);
    const cantidad = Number(cant.value || 0);
    const costoPaquete = Number(costo.value || 0);
    const totalUnidades = cantidad > 0 && unidadesPorPaquete > 0 ? cantidad * unidadesPorPaquete : 0;
    const costoUnit = unidadesPorPaquete > 0 ? (costoPaquete / unidadesPorPaquete) : 0;
    const subtotal = cantidad * costoPaquete;

    meta.textContent = `1 ${p.presentacion} = ${fmtNum(unidadesPorPaquete)} ${p.unidad_base}`;
    unidadesEl.textContent = totalUnidades > 0 ? fmtNum(totalUnidades) + ' ' + p.unidad_base : '-';
    unidadesDet.textContent = cantidad > 0 ? `${fmtNum(cantidad)} paquete(s) × ${fmtNum(unidadesPorPaquete)}` : '';
    costoUnitEl.textContent = costoPaquete > 0 && unidadesPorPaquete > 0 ? fmtUnit(costoUnit) + ' / ' + p.unidad_base : '-';
    subtotalEl.textContent = fmtMoney(subtotal);
    total();
  }

  function aplicarSugerencia(row, force) {
    const sel = row.querySelector('.sel-presentacion');
    const costo = row.querySelector('.inp-costo');
    const origenEl = row.querySelector('.costo-origen');
    const info = sugerenciaCosto(sel.value);
    if (!info) { if (force) { origenEl.textContent = 'Sin historial de costo. Ingresa el costo del proveedor.'; } return; }
    const debe = force || costo.value === '' || costo.dataset.autofill === '1';
    if (debe) {
      costo.value = Number(info.costo_por_paquete).toFixed(2);
      costo.dataset.autofill = '1';
    }
    origenEl.textContent = origenTexto(info.origen);
  }

  function add(data) {
    const name = `lineas[${i++}]`;
    tbody.insertAdjacentHTML('beforeend', tpl.replaceAll('__NAME__', name));
    const row = tbody.lastElementChild;
    const sel = row.querySelector('.sel-presentacion');
    buildSelectOptions(sel, data?.id_producto_presentacion || '');
    if (data) {
      if (data.cantidad_paquetes != null) row.querySelector('.inp-cant').value = data.cantidad_paquetes;
      if (data.costo_por_paquete != null) {
        row.querySelector('.inp-costo').value = data.costo_por_paquete;
        row.querySelector('.inp-costo').dataset.autofill = '0';
      }
    }
    if (sel.value) aplicarSugerencia(row, !data || data.costo_por_paquete == null || data.costo_por_paquete === '');
    recalcularFila(row);
  }

  function total() {
    let t = 0;
    tbody.querySelectorAll('tr').forEach(tr => {
      const c = parseFloat(tr.querySelector('.inp-cant')?.value || 0);
      const p = parseFloat(tr.querySelector('.inp-costo')?.value || 0);
      t += c * p;
    });
    document.getElementById('total-estimado').textContent = fmtMoney(t);
  }

  document.getElementById('add-linea').addEventListener('click', () => add());
  tbody.addEventListener('click', e => {
    if (e.target.classList.contains('btn-quitar')) {
      const rows = tbody.querySelectorAll('tr');
      if (rows.length > 1) e.target.closest('tr').remove();
      total();
    }
  });
  tbody.addEventListener('input', e => {
    if (e.target.classList.contains('inp-costo')) e.target.dataset.autofill = '0';
    recalcularFila(e.target.closest('tr'));
  });
  tbody.addEventListener('change', e => {
    if (e.target.classList.contains('sel-presentacion')) {
      const row = e.target.closest('tr');
      aplicarSugerencia(row, true);
      recalcularFila(row);
    }
  });

  soloHabituales.addEventListener('change', () => {
    tbody.querySelectorAll('tr').forEach(row => {
      const sel = row.querySelector('.sel-presentacion');
      buildSelectOptions(sel, sel.value);
    });
  });

  async function cargarProveedor(id) {
    if (!id) {
      aplicarDatosProveedor({presentaciones: state.presentaciones, habituales: [], costos: {}, productos_proveedor: []});
      tbody.querySelectorAll('tr').forEach(row => { buildSelectOptions(row.querySelector('.sel-presentacion'), row.querySelector('.sel-presentacion').value); recalcularFila(row); });
      ayudaProveedor.textContent = 'Selecciona un proveedor para autocompletar costos habituales.';
      return;
    }
    ayudaProveedor.textContent = 'Cargando historial del proveedor...';
    try {
      const res = await fetch(datosUrl + '?proveedor=' + encodeURIComponent(id), {headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}});
      const data = await res.json();
      aplicarDatosProveedor(data);
      tbody.querySelectorAll('tr').forEach(row => {
        const sel = row.querySelector('.sel-presentacion');
        buildSelectOptions(sel, sel.value);
        aplicarSugerencia(row, row.querySelector('.inp-costo').dataset.autofill !== '0');
        recalcularFila(row);
      });
    } catch (e) {
      ayudaProveedor.textContent = 'No se pudo cargar el historial del proveedor. Puedes continuar manualmente.';
    }
  }

  proveedorSel.addEventListener('change', e => cargarProveedor(e.target.value));

  if (Array.isArray(previas) && previas.length) { previas.forEach(v => add(v)); } else { add(); }
  if (proveedorSel.value && !inicial) cargarProveedor(proveedorSel.value);
  if (!proveedorSel.value) ayudaProveedor.textContent = 'Selecciona un proveedor para autocompletar costos habituales.';
  total();
})();
</script>
@endsection
