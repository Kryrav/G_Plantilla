@php
    [$etiqueta, $icono, $ayuda, $atributos] = $definicion;
    $idCampo = 'presentacion-'.$campo;
    $atributos = new \Illuminate\View\ComponentAttributeBag($atributos + [
        'id' => $idCampo,
        'name' => $campo,
        'aria-describedby' => $idCampo.'-ayuda'.($errors->has($campo) ? ' '.$idCampo.'-error' : ''),
        'aria-invalid' => $errors->has($campo) ? 'true' : null,
    ]);
@endphp
<div @class(['presentation-wide' => $anchoCompleto]) @if($grupoModo) data-catalogo-campo-modo="{{ $grupoModo }}" @endif>
    <label for="{{ $idCampo }}"><i data-lucide="{{ $icono }}" aria-hidden="true"></i>{{ $etiqueta }}</label>
    <input {{ $atributos }} value="{{ $valor($campo) }}" @if($campo === 'nombre') data-dialog-initial-focus @endif>
    <small class="product-field-help" id="{{ $idCampo }}-ayuda">{{ $ayuda }}</small>
    @error($campo)<p class="presentation-field-error" id="{{ $idCampo }}-error">{{ $message }}</p>@enderror
</div>
