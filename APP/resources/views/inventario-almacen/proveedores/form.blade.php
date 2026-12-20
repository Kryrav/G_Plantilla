@extends('layouts.panel')
@section('title', ($registro ? 'Editar':'Nuevo').' proveedor')
@section('content')
<div class="page-heading"><div><h1>{{ $registro ? 'Editar proveedor':'Nuevo proveedor' }}</h1></div></div>
@include('inventario-almacen.partials.nav', ['seccion'=>'proveedores'])
@include('inventario-almacen.partials.flash')
<section class="card form-card">
  <form method="POST" action="{{ $registro ? route('inventario-almacen.proveedores.update',$registro->id_proveedor) : route('inventario-almacen.proveedores.store') }}">
    @csrf @if($registro) @method('PUT') @endif
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1rem">
      <label>RUC<input name="ruc" required maxlength="20" value="{{ old('ruc',$registro->ruc ?? '') }}"></label>
      <label>Razón social<input name="razon_social" required maxlength="200" value="{{ old('razon_social',$registro->razon_social ?? '') }}"></label>
      <label>Nombre contacto<input name="nombre_contacto" maxlength="100" value="{{ old('nombre_contacto',$registro->nombre_contacto ?? '') }}"></label>
      <label>Teléfono<input name="telefono" maxlength="20" value="{{ old('telefono',$registro->telefono ?? '') }}"></label>
      <label>Correo<input name="correo" type="email" maxlength="100" value="{{ old('correo',$registro->correo ?? '') }}"></label>
      <label style="grid-column:1/-1">Dirección<textarea name="direccion" rows="2">{{ old('direccion',$registro->direccion ?? '') }}</textarea></label>
      <label><input type="checkbox" name="activo" value="1" @checked(old('activo', $registro->activo ?? 1))> Activo</label>
    </div>
    <div class="actions" style="margin-top:1rem"><button class="button" type="submit">Guardar</button><a class="button secondary" href="{{ route('inventario-almacen.proveedores.index') }}">Cancelar</a></div>
  </form>
</section>
@endsection
