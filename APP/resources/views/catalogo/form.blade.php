@extends('layouts.panel')

@section('title', $titulo)

@section('content')
@php($esProducto = $entidad === 'productos')
<div class="mn-module" data-module="catalogo-operativo" data-commercial-theme="{{ $commercialTheme }}">
    <div class="page-heading">
        <div>
            @if($esProducto)
                <a class="product-list-link" href="{{ route($rutaIndice) }}">← Volver a Productos</a>
            @else
                <span class="eyebrow">{{ $entidad === 'proveedores' ? 'COMPRAS' : 'CATÁLOGO MAESTRO' }}</span>
            @endif
            <h1>{{ $registro ? 'Editar' : 'Registrar' }} {{ mb_strtolower($titulo) }}</h1>
            @if($registro)<p>Estado actual: {{ $registro->activo ? 'activo' : 'inactivo' }}.</p>@endif
        </div>
    </div>

    @include('catalogo.formulario')
</div>
@endsection
