@extends('layouts.panel')

@php
    $esRecepcion = $tipo === 'recepciones';
    $titulo = $compra ? 'Recepción de '.$compra->folio : ($esRecepcion ? 'Recepción directa' : 'Registrar compra');
    $puedeRegistrar = $presentaciones->isNotEmpty() && ($compra || $proveedores->isNotEmpty());
    $renglones = old('lineas', [[]]);
    if (!is_array($renglones) || !array_is_list($renglones) || !$renglones || count($renglones) > 50) {
        $renglones = [[]];
    }
@endphp
@section('title', $titulo)

@section('content')
<div class="mn-module" data-module="abastecimiento-operativo" data-commercial-theme="{{ $commercialTheme }}">
    <div class="page-heading">
        <div>
            <a class="ab-back" href="{{ $compra ? route('abastecimiento.show', ['compras', $compra->id_compra]) : route('abastecimiento.index', ['seccion' => $tipo]) }}">← {{ $compra ? $compra->folio : 'Abastecimiento' }}</a>
            <h1>{{ $titulo }}</h1>
            <p>{{ $sucursal->nombre }} · {{ $esRecepcion ? 'Los lotes se incorporan al inventario al confirmar.' : 'La recepción de mercadería se registra después de guardar la compra.' }}</p>
        </div>
    </div>

    @include('abastecimiento._errores')

    @if(!$puedeRegistrar)
        <section class="card form-card">
            <h2>Datos requeridos</h2>
            <p>{{ $compra ? 'Activa las presentaciones pendientes en el catálogo para recibir esta compra.' : 'Registra un proveedor y al menos una presentación de producto activa en el catálogo para continuar.' }}</p>
            @can('module', ['catalogo-productos'])
                <a class="button secondary" href="{{ route('catalogo-productos.index', ['seccion' => 'proveedores']) }}">Ir al catálogo</a>
            @endcan
        </section>
    @else
        <form method="POST" action="{{ route('abastecimiento.store', $tipo) }}" data-ab-form
              @if($esRecepcion) data-confirm-title="¿Aplicar recepción?" data-confirm-message="La confirmación registrará los lotes en inventario y generará movimientos en el kardex." data-confirm-button="Aplicar recepción" @endif>
            @csrf
            <input type="hidden" name="clave" value="{{ is_string(old('clave')) && \Illuminate\Support\Str::isUuid(old('clave')) ? old('clave') : $clave }}">
            <input type="hidden" name="sucursal" value="{{ $sucursal->id }}">
            @if($compra)<input type="hidden" name="id_compra" value="{{ $compra->id_compra }}">@endif

            <section class="card form-card ab-docs">
                <h2>Proveedor y referencia</h2>
                <div class="ab-fields">
                    @if($compra)
                        <div><strong>Proveedor</strong><p>{{ $compra->proveedor }}</p></div>
                    @else
                        <label>Proveedor
                            <select name="id_proveedor" required>
                                <option value="">Selecciona un proveedor</option>
                                @foreach($proveedores as $proveedor)
                                    <option value="{{ $proveedor->id_proveedor }}" @selected((string) old('id_proveedor') === (string) $proveedor->id_proveedor)>
                                        {{ $proveedor->razon_social }} · {{ $proveedor->ruc }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                    <label>Documento del proveedor <small>(opcional)</small>
                        <input name="numero_documento" value="{{ is_string(old('numero_documento')) ? old('numero_documento') : '' }}" maxlength="50" placeholder="Factura, remisión o referencia">
                    </label>
                </div>
                <label>Observaciones <small>(opcional)</small>
                    <textarea name="observaciones" rows="2" maxlength="2000">{{ is_string(old('observaciones')) ? old('observaciones') : '' }}</textarea>
                </label>
            </section>

            <section class="card form-card ab-docs">
                <div class="ab-summary-title">
                    <h2>{{ $esRecepcion ? 'Mercadería recibida' : 'Detalle de compra' }}</h2>
                    <button class="button secondary" type="button" data-ab-add hidden>Agregar renglón</button>
                </div>
                @if($esRecepcion)<p>Usa un renglón por cada lote. Selecciona una presentación para ver su unidad y requisitos.</p>@endif
                <div class="ab-lines" data-ab-lines>
                    @foreach($renglones as $indice => $valores)
                        @include('abastecimiento._renglon', ['indice' => $indice, 'valores' => is_array($valores) ? $valores : []])
                    @endforeach
                </div>
                <template data-ab-template>
                    @include('abastecimiento._renglon', ['indice' => 0, 'valores' => []])
                </template>
            </section>

            <div class="actions ab-submit">
                <a class="button secondary" href="{{ $compra ? route('abastecimiento.show', ['compras', $compra->id_compra]) : route('abastecimiento.index', ['seccion' => $tipo]) }}">Cancelar</a>
                <button class="button" type="submit">{{ $esRecepcion ? 'Aplicar recepción' : 'Guardar compra' }}</button>
            </div>
        </form>
    @endif
</div>
@endsection
