@php($sec = $seccion ?? '')
<style>
  .ia-tabs{display:flex;flex-wrap:wrap;gap:6px;padding:6px;background:#f4f7f6;border:1px solid #e3e7eb;border-radius:10px;margin-bottom:18px}
  .ia-tab{border:0;background:transparent;color:#647587;padding:10px 14px;border-radius:7px;font-size:12px;font-weight:600;text-decoration:none}
  .ia-tab.is-active{background:#137c74;color:#fff;box-shadow:0 4px 12px #137c7422}
  .ia-tab:hover:not(.is-active){background:#fff;color:#2a3d4f}
  .ia-toolbar{display:flex;align-items:flex-end;justify-content:space-between;gap:14px;padding:16px 0;border-bottom:1px solid #e9ecef;flex-wrap:wrap;margin-bottom:12px}
  .ia-toolbar-left,.ia-toolbar-right{display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap}
  .ia-toolbar label{min-width:160px;font-size:12px;color:#5b6777}
  .ia-toolbar input,.ia-toolbar select{margin-top:6px}
  .ia-badge{display:inline-flex;align-items:center;padding:4px 9px;border-radius:999px;font-size:10px;font-weight:700;border:1px solid #daede4;background:#eff8f3;color:#4b8d71;white-space:nowrap}
  .ia-badge.warn{color:#9a6518;background:#fff7e8;border-color:#f2dfb2}
  .ia-badge.danger{color:#b34b4b;background:#fff3f3;border-color:#f0d6d6}
  .ia-badge.muted{color:#6b7280;background:#f6f7f9;border-color:#e5e7eb}
  .ia-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:16px}
  .ia-kpi{background:#f8faf9;border:1px solid #e6ece9;border-radius:10px;padding:14px 16px}
  .ia-kpi .k{font-size:11px;color:#6b7a8a;display:block}
  .ia-kpi .v{font-size:24px;font-weight:700;color:#223247;display:block;margin-top:4px}
  .ia-muted{color:#7b8794;font-size:12px}
  .ia-section-title{font-size:14px;margin:0 0 10px 0;color:#24374a}
  .ia-table td,.ia-table th{vertical-align:middle}
  .ia-cat-row td{background:#f7faf9;font-weight:700;color:#2a3d4f}
  .ia-link-btn{font-size:12px}
</style>
<nav class="ia-tabs" aria-label="Inventario y Almacén">
  <a class="ia-tab {{ $sec==='stock'?'is-active':'' }}" href="{{ route('inventario-almacen.stock') }}">Stock</a>
  <a class="ia-tab {{ $sec==='compras'?'is-active':'' }}" href="{{ route('inventario-almacen.compras.index') }}">Compras y recepciones</a>
  <a class="ia-tab {{ $sec==='proveedores'?'is-active':'' }}" href="{{ route('inventario-almacen.proveedores.index') }}">Proveedores</a>
  <a class="ia-tab {{ $sec==='costos'?'is-active':'' }}" href="{{ route('inventario-almacen.costos.index') }}">Costos</a>
  <a class="ia-tab {{ $sec==='alertas'?'is-active':'' }}" href="{{ route('inventario-almacen.alertas') }}">Alertas</a>
</nav>
