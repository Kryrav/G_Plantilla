@extends('layouts.panel')
@section('title','Proveedor')
@section('content')
<div class="page-heading"><div><h1>Proveedor</h1><p>{{ $registro->razon_social }}</p></div>
  <div class="actions"><a class="button secondary" href="{{ route('inventario-almacen.proveedores.index') }}">Volver</a></div>
</div>
@include('inventario-almacen.partials.nav', ['seccion'=>'proveedores'])
<section class="card form-card">
  <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem">
    <div><dt><strong>RUC</strong></dt><dd>{{ $registro->ruc }}</dd></div>
    <div><dt><strong>Razón social</strong></dt><dd>{{ $registro->razon_social }}</dd></div>
    <div><dt><strong>Contacto</strong></dt><dd>{{ $registro->nombre_contacto ?? '-' }}</dd></div>
    <div><dt><strong>Teléfono</strong></dt><dd>{{ $registro->telefono ?? '-' }}</dd></div>
    <div><dt><strong>Correo</strong></dt><dd>{{ $registro->correo ?? '-' }}</dd></div>
    <div><dt><strong>Estado</strong></dt><dd>{{ $registro->activo ? 'Activo':'Inactivo' }}</dd></div>
    <div style="grid-column:1/-1"><dt><strong>Dirección</strong></dt><dd>{{ $registro->direccion ?? '-' }}</dd></div>
  </dl>
</section>
@endsection
