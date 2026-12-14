@extends('layouts.panel')

@section('title', 'Exportar categorías')

@section('content')
<div class="mn-module product-transfer" data-commercial-theme="{{ $commercialTheme }}">
    <header class="page-heading">
        <div>
            <a class="product-list-link" href="{{ route('catalogo-categorias.index', $filtros) }}">← Volver a Categorías</a>
            <h1>Exportar categorías</h1>
            <p>Catálogo institucional · Archivo CSV</p>
        </div>
    </header>

    @if($errors->any())
        <div class="notice error" role="alert">
            <ul>@foreach($errors->all() as $mensaje)<li>{{ $mensaje }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="card form-card product-transfer-form" action="{{ route('catalogo-categorias.exportar.descargar') }}" method="GET">
        @foreach($filtros as $nombre => $valor)
            <input type="hidden" name="{{ $nombre }}" value="{{ $valor }}">
        @endforeach
        <div class="form-grid">
            <label>Categorías a exportar
                <select name="alcance">
                    @if($filtros)
                        <option value="filtrados" @selected(old('alcance') !== 'todos')>Con los filtros actuales</option>
                    @endif
                    <option value="todos" @selected(old('alcance') === 'todos')>Todas las categorías</option>
                </select>
            </label>
            <label>Separador
                <select name="separador">
                    <option value="punto_coma" @selected(old('separador') === 'punto_coma')>Punto y coma (;)</option>
                    <option value="coma" @selected(old('separador') === 'coma')>Coma (,)</option>
                </select>
            </label>
        </div>
        @php($elegidas = (array) old('columnas', ['id_categoria', 'nombre', 'descripcion', 'activo']))
        <fieldset>
            <legend>Columnas del archivo</legend>
            <div class="product-transfer-fields">
                @foreach($columnasDisponibles as $campo => $etiqueta)
                    <label class="check">
                        <input type="checkbox" name="columnas[]" value="{{ $campo }}" @checked(in_array($campo, $elegidas, true))>
                        {{ $etiqueta }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        <div class="form-actions">
            <button class="button" type="submit"><i data-lucide="download" aria-hidden="true"></i>Descargar CSV</button>
        </div>
    </form>
</div>
@endsection
