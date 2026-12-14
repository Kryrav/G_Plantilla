@extends('layouts.panel')

@section('title', 'Importar productos')

@section('content')
<div class="mn-module product-transfer" data-commercial-theme="{{ $commercialTheme }}">
    <header class="page-heading">
        <div>
            <a class="product-list-link" href="{{ route('catalogo-productos.index') }}">← Volver a Productos</a>
            <h1>Importar productos</h1>
            <p>{{ $sucursal->nombre }} · Archivo CSV UTF-8</p>
        </div>
    </header>

    @if($errors->any())
        <div class="notice error" role="alert">
            <ul>@foreach($errors->all() as $mensaje)<li>{{ $mensaje }}</li>@endforeach</ul>
        </div>
    @endif

    @if(isset($total))
        <section class="card form-card product-transfer-form" aria-labelledby="revision-productos">
            <h2 id="revision-productos">Revisión del archivo</h2>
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
                                @foreach($columnasRevision as $campo)
                                    <th scope="col">{{ \App\Services\IntercambioProductos::CAMPOS[$campo] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($muestras as $fila => $producto)
                                <tr><td>{{ $fila }}</td>
                                    @foreach($columnasRevision as $campo)
                                        <td>{{ $producto[$campo] ?? '—' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @if($revision)
                <form class="form-actions" method="POST" action="{{ route('catalogo-productos.importar.confirmar') }}">
                    @csrf
                    <input type="hidden" name="revision" value="{{ $revision }}">
                    <button class="button" type="submit">Confirmar importación</button>
                </form>
            @endif
        </section>
    @endif

    <form class="card form-card product-transfer-form" method="POST" enctype="multipart/form-data"
          action="{{ route('catalogo-productos.importar.revisar') }}">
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
                <small id="limite-importacion">Hasta 500 productos y 512 KB por archivo.</small>
            </label>
        </div>

        <details class="product-transfer-guide">
            <summary>Plantillas y valores del catálogo</summary>
            <div class="product-transfer-template">
                @foreach($modos as $modo => $etiqueta)
                    <a class="button secondary" href="{{ route('catalogo-productos.importar.plantilla', ['modo' => $modo]) }}">{{ $etiqueta }} · Descargar CSV</a>
                @endforeach
            </div>
            <ul>
                <li>Las plantillas usan punto y coma. Conserva los encabezados y configura la columna de códigos de barras como texto para mantener los ceros iniciales.</li>
                @if(isset($modos['crear']))
                    <li>Para crear, completa <code>nombre</code>, <code>id_categoria</code>, <code>unidad_base</code>, <code>precio_venta</code> y <code>precio_compra</code>. El saldo inicial es cero.</li>
                @endif
                @if(isset($modos['actualizar']))
                    <li>Para actualizar, indica <code>codigo_barras</code> y agrega las columnas que quieras cambiar. Una columna opcional vacía borra su valor. Las columnas omitidas conservan sus datos.</li>
                @endif
                <li>El precio de venta debe ser igual o mayor al costo referencial del producto.</li>
                <li>Usa 1 o 0 en los controles de lote, vencimiento y publicación.</li>
            </ul>
            <div class="product-transfer-fields">
                <div>
                    <h3>IDs de categoría</h3>
                    <ul>@foreach($categorias as $id => $nombre)<li><code>{{ $id }}</code> {{ $nombre }}</li>@endforeach</ul>
                </div>
                <div>
                    <h3>Códigos de unidad base</h3>
                    <ul>@foreach($unidades as $codigo => $nombre)<li><code>{{ $codigo }}</code> {{ $nombre }}</li>@endforeach</ul>
                </div>
            </div>
        </details>
        <div class="form-actions">
            <button class="button" type="submit"><i data-lucide="upload" aria-hidden="true"></i>Revisar archivo</button>
        </div>
    </form>
</div>
@endsection
