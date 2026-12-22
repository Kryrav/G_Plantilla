@extends('layouts.panel')
@section('title','Nueva recepción')
@section('content')
<div class="page-heading">
  <div>
    <h1>Nueva recepción</h1>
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
        <option value="">-- Recepción directa --</option>
        @foreach($comprasPendientes as $c)
          <option value="{{ $c->id_compra }}" @selected((string)request('compra')===(string)$c->id_compra)>{{ $c->folio }} - {{ $c->proveedor ?? $c->proveedor_actual ?? '' }} ({{ $c->estado }})</option>
        @endforeach
      </select>
    </label>
  </form>
@endif

<form method="POST" action="{{ route('inventario-almacen.recepciones.store') }}" id="form-recepcion">
@csrf
<input type="hidden" name="clave" value="{{ old('clave', $clave ?? (string) \Illuminate\Support\Str::uuid()) }}">
@if($compra)<input type="hidden" name="id_compra" value="{{ $compra->id_compra }}">@endif
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem">
  @if($compra)
    <label>Proveedor<input value="{{ $compra->proveedor_actual ?? $compra->proveedor ?? '' }}" disabled></label>
  @else
    <label>Proveedor
      <select name="id_proveedor" id="proveedor-select" required>
        <option value="">Seleccione...</option>
        @foreach($proveedores as $p)
          <option value="{{ $p->id_proveedor }}" @selected((string)old('id_proveedor', $proveedorId ?? '')===(string)$p->id_proveedor)>{{ $p->razon_social }} ({{ $p->ruc }})</option>
        @endforeach
      </select>
    </label>
  @endif
  <label>Fecha recepción<input type="date" name="fecha_entrada" required value="{{ old('fecha_entrada',$hoy) }}"></label>
  <label>N. documento<input name="numero_documento" maxlength="50" value="{{ old('numero_documento') }}" placeholder="Guía / factura / referencia"></label>
  <label style="grid-column:1/-1">Observaciones<textarea name="observaciones" rows="2">{{ old('observaciones') }}</textarea></label>
</div>

<div style="display:flex;justify-content:space-between;gap:1rem;align-items:flex-end;flex-wrap:wrap;margin-top:1rem">
  <h3 style="margin:0">Detalle a recibir</h3>
  @if(!$compra)
    <label style="display:flex;gap:.5rem;align-items:center;font-size:13px;color:#5b6777;user-select:none">
      <input type="checkbox" id="solo-habituales" checked> Mostrar solo habituales del proveedor (si existen)
    </label>
  @endif
</div>
@if(!$compra)
  <p class="ia-muted" style="margin:.35rem 0 0">El costo por paquete se sugiere según el proveedor (última compra) y puedes ajustarlo si el proveedor cambió de precio. El stock se registra en unidad base automáticamente.</p>
@endif

<div class="table-scroll" style="margin-top:.75rem">
<table class="ia-table" id="tabla-lineas">
  <thead><tr>
    @if($compra)
      <th>Renglón compra</th><th>Pendiente</th><th>Cant. paquetes a recibir</th><th>Total unidades</th><th>Costo/paq. compra</th><th>Lote</th><th>Vencimiento</th>
    @else
      <th style="min-width:320px">Presentación (producto)</th><th style="width:130px">Cant. paquetes</th><th style="width:160px">Total unidades</th><th style="width:170px">Costo por paquete</th><th style="width:150px">Costo / unidad base</th><th style="width:150px">Lote</th><th style="width:150px">Vencimiento</th><th style="width:90px"></th>
    @endif
  </tr></thead>
  <tbody>
    @if($compra)
      @forelse($lineasCompra as $i => $l)
      @php($pend = (float)$l->cantidad_pendiente)
      <tr class="linea-compra" data-unidades="{{ (float)$l->unidades_por_paquete }}" data-unidad-base="{{ $l->unidad_base }}">
        <td>
          <input type="hidden" name="lineas[{{ $i }}][id_detalle_compra]" value="{{ $l->id_detalle_compra }}">
          <strong>{{ $l->producto_nombre }}</strong><br>
          <span class="ia-muted">{{ $l->presentacion_nombre }} ({{ rtrim(rtrim(number_format((float)$l->unidades_por_paquete,3,'.',''),'0'),'.') }} {{ $l->unidad_base }})</span>
        </td>
        <td>{{ number_format($pend,3,',','.') }} paq.</td>
        <td><input type="number" step="1" min="1" max="{{ (float)$l->cantidad_pendiente }}" class="inp-cant-compra" name="lineas[{{ $i }}][cantidad_paquetes]" value="{{ old("lineas.$i.cantidad_paquetes", rtrim(rtrim(number_format((float)$l->cantidad_pendiente,3,'.',''),'0'),'.')) }}" required inputmode="numeric"></td>
        <td><div class="calc-unidades-compra" style="font-weight:600">-</div></td>
        <td>{{ number_format((float)$l->costo_por_paquete,2,',','.') }}</td>
        <td><input name="lineas[{{ $i }}][lote]" maxlength="80" value="{{ old("lineas.$i.lote") }}" placeholder="{{ $l->requiere_lote ? 'Requerido' : 'Opcional' }}" {{ $l->requiere_lote ? 'required' : '' }}></td>
        <td><input type="date" name="lineas[{{ $i }}][fecha_vencimiento]" value="{{ old("lineas.$i.fecha_vencimiento") }}" {{ $l->requiere_vencimiento ? 'required' : '' }}></td>
      </tr>
      @empty
      <tr><td colspan="7">Esta compra no tiene renglones pendientes por recibir.</td></tr>
      @endforelse
    @endif
  </tbody>
</table>
</div>

@if(!$compra)
<div class="actions" style="margin:.75rem 0;display:flex;gap:.75rem;align-items:center;flex-wrap:wrap">
  <button type="button" class="button secondary" id="add-linea">Agregar renglón</button>
  <span class="ia-muted" id="ayuda-proveedor"></span>
</div>
<template id="tpl-linea">
<tr>
  <td>
    <select name="__NAME__[id_producto_presentacion]" class="sel-presentacion" required>
      <option value="">Seleccione presentación...</option>
    </select>
    <div class="ia-muted pres-meta" style="margin-top:4px;font-size:11px"></div>
  </td>
  <td><input type="number" step="1" min="1" name="__NAME__[cantidad_paquetes]" class="inp-cant" required placeholder="0" inputmode="numeric"></td>
  <td><div class="calc-unidades" style="font-weight:600">-</div><div class="ia-muted calc-unidades-det" style="font-size:11px"></div></td>
  <td>
    <input type="number" step="0.01" min="0" name="__NAME__[costo_por_paquete]" class="inp-costo" required placeholder="0.00">
    <div class="ia-muted costo-origen" style="font-size:11px;margin-top:4px"></div>
  </td>
  <td><div class="calc-costo-unit">-</div></td>
  <td><input name="__NAME__[lote]" class="inp-lote" maxlength="80" placeholder="Opcional / según producto"></td>
  <td><input type="date" name="__NAME__[fecha_vencimiento]" class="inp-venc"></td>
  <td><button type="button" class="button secondary btn-quitar">Quitar</button></td>
</tr>
</template>
@endif

<div style="margin-top:1rem">
  <button class="button" type="submit" @if($compra && $lineasCompra->isEmpty()) disabled @endif>Registrar recepción</button>
</div>
</form>
</section>

<script>
(function(){
  function fmtNum(v){ const n=Number(v); return Number.isFinite(n)? n.toLocaleString('es-PE',{minimumFractionDigits:0,maximumFractionDigits:3}) : (v ?? ''); }
  function fmtUnit(v){ const n=Number(v); return Number.isFinite(n)? n.toLocaleString('es-PE',{minimumFractionDigits:2,maximumFractionDigits:6}) : '-'; }
  function fmtMoney(v){ const n=Number(v); return Number.isFinite(n)? n.toLocaleString('es-PE',{minimumFractionDigits:2,maximumFractionDigits:2}) : '-'; }

  // compra vinculada: solo cálculo visual
  document.querySelectorAll('tr.linea-compra').forEach(row => {
    const inp = row.querySelector('.inp-cant-compra');
    const out = row.querySelector('.calc-unidades-compra');
    const u = Number(row.dataset.unidades || 0);
    const ub = row.dataset.unidadBase || '';
    function calc(){ const c=Number(inp.value||0); out.textContent = (c>0&&u>0)? (fmtNum(c*u)+' '+ub) : '-'; }
    inp.addEventListener('input', calc); calc();
  });

  const tbody=document.querySelector('#tabla-lineas tbody');
  const tpl=document.getElementById('tpl-linea');
  if(!tpl) return; // recepción vinculada

  const proveedorSel = document.getElementById('proveedor-select');
  const soloHabituales = document.getElementById('solo-habituales');
  const ayudaProveedor = document.getElementById('ayuda-proveedor');
  const datosUrl = @json(route('inventario-almacen.recepciones.datos-proveedor'));
  let i=0;
  const previas = @json(old('lineas', []));
  const inicial = @json($datosProveedor ?? null);
  let state = {
    presentaciones: @json($presentacionesJs),
    habituales: [],
    costos: {},
    productos_proveedor: []
  };
  function aplicarDatosProveedor(data){ if(!data) return; if(Array.isArray(data.presentaciones)&&data.presentaciones.length) state.presentaciones=data.presentaciones; state.habituales=(data.habituales||[]).map(Number); state.costos=data.costos||{}; state.productos_proveedor=(data.productos_proveedor||[]).map(Number); }
  aplicarDatosProveedor(inicial);
  function mapa(){ const m=new Map(); state.presentaciones.forEach(p=>m.set(Number(p.id),p)); return m; }
  function origenTexto(o){ if(o==='proveedor') return 'Último costo con este proveedor (editable).'; if(o==='otro_proveedor') return 'Último costo de otro proveedor (ajusta si aplica).'; if(o==='referencial') return 'Sugerido desde costo referencial (editable).'; return ''; }
  function buildSelectOptions(select, selectedId){
    const current = selectedId ?? select.value; select.innerHTML=''; const ph=document.createElement('option'); ph.value=''; ph.textContent='Seleccione presentación...'; select.appendChild(ph);
    const hab=new Set(state.habituales), prods=new Set(state.productos_proveedor); const solo=soloHabituales.checked && (hab.size>0||prods.size>0);
    const a=[],b=[],c=[]; state.presentaciones.forEach(p=>{ const id=Number(p.id), pid=Number(p.id_producto); if(hab.has(id)) a.push(p); else if(prods.has(pid)) b.push(p); else c.push(p); });
    function grp(label,items){ if(!items.length) return; const g=document.createElement('optgroup'); g.label=label; items.forEach(p=>{ const o=document.createElement('option'); o.value=p.id; o.textContent=`${p.producto} — ${p.presentacion} (${fmtNum(p.unidades_por_presentacion)} ${p.unidad_base})`; o.dataset.lote=p.requiere_lote?'1':'0'; o.dataset.vence=p.requiere_vencimiento?'1':'0'; if(String(current)===String(p.id)) o.selected=true; g.appendChild(o); }); select.appendChild(g); }
    if(solo){ grp('Habituales de este proveedor',a); grp('Otros del mismo proveedor',b); grp('Otros productos (disponibles)',c); ayudaProveedor.textContent = hab.size ? 'Se priorizan presentaciones habituales de este proveedor.' : (proveedorSel.value?'Proveedor sin historial: mostrando todos.':'Selecciona proveedor para sugerir costos.'); }
    else { grp('Productos / presentaciones', state.presentaciones); ayudaProveedor.textContent = proveedorSel.value ? 'Mostrando todas las presentaciones.' : 'Selecciona un proveedor para autocompletar costos habituales.'; }
    if(current && !select.value){ const p=mapa().get(Number(current)); if(p){ const o=document.createElement('option'); o.value=p.id; o.textContent=`${p.producto} — ${p.presentacion} (${fmtNum(p.unidades_por_presentacion)} ${p.unidad_base})`; o.selected=true; select.appendChild(o);} }
  }
  function sugerencia(id){ const info=state.costos[String(id)]||state.costos[Number(id)]; return info && info.costo_por_paquete!=null && info.costo_por_paquete!=='' ? info : null; }
  function aplicarSugerencia(row, force){ const sel=row.querySelector('.sel-presentacion'); const costo=row.querySelector('.inp-costo'); const origen=row.querySelector('.costo-origen'); const info=sugerencia(sel.value); if(!info){ if(force) origen.textContent='Sin historial. Ingresa costo del proveedor.'; return; } if(force || costo.value==='' || costo.dataset.autofill==='1'){ costo.value=Number(info.costo_por_paquete).toFixed(2); costo.dataset.autofill='1'; } origen.textContent=origenTexto(info.origen); }
  function recalc(row){ const sel=row.querySelector('.sel-presentacion'); const p=mapa().get(Number(sel.value)); const cant=Number(row.querySelector('.inp-cant').value||0); const costo=Number(row.querySelector('.inp-costo').value||0); const meta=row.querySelector('.pres-meta'); const uEl=row.querySelector('.calc-unidades'); const dEl=row.querySelector('.calc-unidades-det'); const cuEl=row.querySelector('.calc-costo-unit');
    if(!p){ meta.textContent=''; uEl.textContent='-'; dEl.textContent=''; cuEl.textContent='-'; return; }
    const up=Number(p.unidades_por_presentacion||0); const total=cant>0&&up>0?cant*up:0; meta.textContent=`1 ${p.presentacion} = ${fmtNum(up)} ${p.unidad_base}`; uEl.textContent=total>0?fmtNum(total)+' '+p.unidad_base:'-'; dEl.textContent=cant>0?`${fmtNum(cant)} paquete(s) × ${fmtNum(up)}`:''; cuEl.textContent=(costo>0&&up>0)?(fmtUnit(costo/up)+' / '+p.unidad_base):'-';
  }
  function add(data){ const name=`lineas[${i++}]`; tbody.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__NAME__', name)); const row=tbody.lastElementChild; const sel=row.querySelector('.sel-presentacion'); buildSelectOptions(sel, data?.id_producto_presentacion||''); if(data){ if(data.cantidad_paquetes!=null) row.querySelector('.inp-cant').value=data.cantidad_paquetes; if(data.costo_por_paquete!=null){ row.querySelector('.inp-costo').value=data.costo_por_paquete; row.querySelector('.inp-costo').dataset.autofill='0'; } if(data.lote!=null) row.querySelector('.inp-lote').value=data.lote; if(data.fecha_vencimiento!=null) row.querySelector('.inp-venc').value=data.fecha_vencimiento; }
    if(sel.value){ aplicarSugerencia(row, !data || data.costo_por_paquete==null || data.costo_por_paquete===''); const opt=sel.selectedOptions[0]; if(opt){ row.querySelector('.inp-lote').required=opt.dataset.lote==='1'; row.querySelector('.inp-venc').required=opt.dataset.vence==='1'; } }
    recalc(row);
  }
  function wireLoteVence(row){ const sel=row.querySelector('.sel-presentacion'); const lote=row.querySelector('.inp-lote'); const vence=row.querySelector('.inp-venc'); const opt=sel.selectedOptions[0]; if(lote){ lote.required=opt?.dataset.lote==='1'; lote.placeholder=lote.required?'Requerido':'Opcional / según producto'; } if(vence) vence.required=opt?.dataset.vence==='1'; }

  document.getElementById('add-linea').addEventListener('click', ()=>add());
  tbody.addEventListener('click', e=>{ if(e.target.classList.contains('btn-quitar')) { const rows=tbody.querySelectorAll('tr'); if(rows.length>1) e.target.closest('tr').remove(); }});
  tbody.addEventListener('input', e=>{ if(e.target.classList.contains('inp-costo')) e.target.dataset.autofill='0'; recalc(e.target.closest('tr')); });
  tbody.addEventListener('change', e=>{ if(e.target.classList.contains('sel-presentacion')){ const row=e.target.closest('tr'); aplicarSugerencia(row,true); wireLoteVence(row); recalc(row);} });
  soloHabituales.addEventListener('change', ()=>{ tbody.querySelectorAll('tr').forEach(row=>{ const sel=row.querySelector('.sel-presentacion'); buildSelectOptions(sel, sel.value); }); });

  async function cargarProveedor(id){ if(!id){ aplicarDatosProveedor({presentaciones:state.presentaciones,habituales:[],costos:{},productos_proveedor:[]}); tbody.querySelectorAll('tr').forEach(row=>{ buildSelectOptions(row.querySelector('.sel-presentacion'), row.querySelector('.sel-presentacion').value); recalc(row); }); ayudaProveedor.textContent='Selecciona un proveedor para autocompletar costos habituales.'; return; }
    ayudaProveedor.textContent='Cargando historial del proveedor...';
    try{ const res=await fetch(datosUrl+'?proveedor='+encodeURIComponent(id), {headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}}); const data=await res.json(); aplicarDatosProveedor(data); tbody.querySelectorAll('tr').forEach(row=>{ const sel=row.querySelector('.sel-presentacion'); buildSelectOptions(sel, sel.value); aplicarSugerencia(row, row.querySelector('.inp-costo').dataset.autofill!=='0'); wireLoteVence(row); recalc(row); }); }
    catch(e){ ayudaProveedor.textContent='No se pudo cargar historial del proveedor. Puedes continuar manualmente.'; }
  }
  proveedorSel.addEventListener('change', e=>cargarProveedor(e.target.value));
  if(Array.isArray(previas)&&previas.length){ previas.forEach(v=>add(v)); } else { add(); }
  if(proveedorSel.value && !inicial) cargarProveedor(proveedorSel.value);
  if(!proveedorSel.value) ayudaProveedor.textContent='Selecciona un proveedor para autocompletar costos habituales.';
})();
</script>
@endsection
