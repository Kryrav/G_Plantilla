@extends('layouts.panel')

@section('title', 'Importar categorías')

@section('content')
<div class="mn-module product-transfer" data-commercial-theme="{{ $commercialTheme }}">
    <header class="page-heading">
        <div>
            <a class="product-list-link" href="{{ route('catalogo-categorias.index') }}">← Volver a Categorías</a>
            <h1>Importar categorías</h1>
            <p>Catálogo institucional · Archivo CSV UTF-8</p>
        </div>
    </header>

    @if($errors->any())
        <div class="notice error" role="alert">
            <ul>@foreach($errors->all() as $mensaje)<li>{{ $mensaje }}</li>@endforeach</ul>
        </div>
    @endif

    @if(isset($total))
        <section class="card form-card product-transfer-form" aria-labelledby="revision-categorias">
            <h2 id="revision-categorias">Revisión del archivo</h2>
            <p>{{ $modos[$modoSeleccionado] }} · {{ $total }} {{ $total === 1 ? 'fila' : 'filas' }} revisadas</p>
            @if($erroresRevision)
                <div class="notice error" role="alert">
                    <p>Corrige las filas indicadas y vuelve a revisar el archivo.</p>
                    <ul>
                        @foreach(array_slice($erroresRevision, 0, 20, true) as $fila => $mensajes)
                            <li><strong>Fila {{ $fila }}.</strong> {{ implode(' ', $mensajes) }}</li>
                        @endforeach
                    </ul>
                    @if(count($erroresRevision) > 20)<p>Se muestran 20 de {{ count($erroresRevision) }} filas con errores.</p>@endif
                </div>
            @endif
            @if($muestras)
                <div class="catalog-table-wrap" tabindex="0" role="region" aria-label="Muestra del archivo">
                    <table class="catalog-table">
                        <caption>Primeras {{ count($muestras) }} filas válidas</caption>
                        <thead>
                            <tr><th scope="col">Fila</th>
                                @foreach(['id_categoria', 'nombre', 'descripcion'] as $campo)
                                    <th scope="col">{{ \App\Services\IntercambioCategorias::COLUMNAS[$campo] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($muestras as $fila => $producto)
                                <tr><td>{{ $fila }}</td>
                                    @foreach(['id_categoria', 'nombre', 'descripcion'] as $campo)
                                        <td>{{ $producto[$campo] ?? '—' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @if($revision)
                <form class="form-actions" method="POST" action="{{ route('catalogo-categorias.importar.confirmar') }}">
                    @csrf
                    <input type="hidden" name="revision" value="{{ $revision }}">
                    <button class="button" type="submit">Confirmar importación</button>
                </form>
            @endif
        </section>
    @endif

    <form class="card form-card product-transfer-form" method="POST" enctype="multipart/form-data"
          action="{{ route('catalogo-categorias.importar.revisar') }}">
        @csrf
        <div class="form-grid">
            <label>Modo de importación
                <select name="modo">
                    @foreach($modos as $modo => $etiqueta)
                        <option value="{{ $modo }}" @selected(old('modo', $modoSeleccionado ?? null) === $modo)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </label>
            <label>Separador
                <select name="separador">
                    <option value="punto_coma" @selected(old('separador', $separadorSeleccionado ?? null) === 'punto_coma')>Punto y coma (;)</option>
                    <option value="coma" @selected(old('separador', $separadorSeleccionado ?? null) === 'coma')>Coma (,)</option>
                </select>
            </label>
            <label class="product-transfer-file">Archivo CSV
                <input type="file" name="archivo" accept=".csv,.txt,text/csv,text/plain" aria-describedby="limite-importacion" required>
                <small id="limite-importacion">Hasta 500 categorías y 512 KB por archivo.</small>
            </label>
        </div>

        <details class="product-transfer-guide">
            <summary>Plantillas y campos del CSV</summary>
            <div class="product-transfer-template">
                @foreach($modos as $modo => $etiqueta)
                    <a class="button secondary" href="{{ route('catalogo-categorias.importar.plantilla', ['modo' => $modo]) }}">{{ $etiqueta }} · Descargar CSV</a>
                @endforeach
            </div>
            <ul>
                <li>Las plantillas usan punto y coma. Conserva los encabezados al editar el archivo.</li>
                @if(isset($modos['crear']))
                    <li>Para crear, completa <code>nombre</code>. La <code>descripcion</code> es opcional.</li>
                @endif
                @if(isset($modos['actualizar']))
                    <li>Para actualizar, indica <code>id_categoria</code> y agrega <code>nombre</code>, <code>descripcion</code> o ambos. Las columnas omitidas conservan su valor.</li>
                @endif
                <li>El estado se administra con Activar o Desactivar en el listado de Categorías.</li>
            </ul>
        </details>
        <div class="form-actions">
            <button class="button" type="submit"><i data-lucide="upload" aria-hidden="true"></i>Revisar archivo</button>
        </div>
    </form>
</div>
@endsection
