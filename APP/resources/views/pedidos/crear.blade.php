@extends('layouts.panel')
@section('title', 'Nuevo pedido')
@section('content')
<div class="page-heading">
    <div><h1>Nuevo pedido</h1><p>Registra productos y fecha de recojo en {{ $sucursal->nombre }}.</p></div>
    <a class="button secondary" href="{{ route('pedidos.index') }}">Volver a pedidos</a>
</div>
<form action="{{ route('pedidos.guardar') }}" method="POST" class="op-card" data-pedido-form>
    @csrf
    <input type="hidden" name="clave" value="{{ old('clave', \Illuminate\Support\Str::uuid()->toString()) }}">
    <div class="op-card-body">
        <div class="op-grid">
            <label>Recojo programado<input type="datetime-local" name="entrega" min="{{ $fechaMinima }}" value="{{ old('entrega', $fechaMinima) }}" required></label>
            <label>Cliente existente<select name="id_cliente">
                <option value="">Mostrador o nuevo cliente</option>
                @foreach($clientes as $cliente)
                    <option value="{{ $cliente->getKey() }}" @selected(old('id_cliente') == $cliente->getKey())>{{ $cliente->nombreCompleto() }} · {{ $cliente->numero_documento }}</option>
                @endforeach
            </select></label>
        </div>
        <details @if(old('documento') || $errors->has('documento')) open @endif>
            <summary>Identificar a un cliente nuevo</summary>
            <div class="op-grid">
                <label>CI<input name="documento" maxlength="30" value="{{ old('documento') }}"></label>
                <label>Nombre completo<input name="nombre_cliente" maxlength="100" value="{{ old('nombre_cliente') }}"></label>
                <label>Teléfono<input type="tel" name="telefono" maxlength="30" value="{{ old('telefono') }}"></label>
            </div>
        </details>
        <label>Observaciones<textarea name="observaciones" maxlength="500">{{ old('observaciones') }}</textarea></label>
    </div>
    <div class="op-card-body">
        <h2>Productos</h2>
        <div data-pedido-lineas>
            @foreach(old('lineas', [[]]) as $indice => $linea)
                @include('pedidos.linea', ['indice' => $indice, 'linea' => $linea])
            @endforeach
        </div>
        <template data-pedido-plantilla>
            @include('pedidos.linea', ['indice' => '__INDICE__', 'linea' => []])
        </template>
        <div class="actions">
            <button class="button secondary" type="button" data-pedido-agregar>Agregar producto</button>
            <button class="button" type="submit" @disabled($productos->isEmpty())>Guardar pedido</button>
        </div>
        @if($productos->isEmpty()) <p class="notice">Asigna productos a esta sucursal antes de registrar pedidos.</p> @endif
    </div>
</form>
@endsection
