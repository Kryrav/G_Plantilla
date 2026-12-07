@extends('layouts.panel')
@section('title', 'Institución')
@section('content')
<div class="page-heading"><div><span class="eyebrow">ORGANIZACIÓN INSTITUCIONAL</span><h1>Editar institución</h1><p>Completa la identidad de tu organización. Los campos con * son obligatorios.</p></div></div>
<form method="POST" action="{{ route('institucion.update', $record) }}" enctype="multipart/form-data" class="card form-card institution-form" data-confirm-when="remove-logo" data-confirm-title="¿Retirar el logo institucional?" data-confirm-message="Se retirará el logo actual y se guardarán los demás cambios de este formulario." data-confirm-button="Retirar y guardar">
    @csrf @method('PUT')
    <input type="hidden" name="version" value="{{ old('version', $record->version) }}">
    @error('version')<div class="notice error" role="alert">{{ $message }} <a class="text-link" href="{{ route('institucion.edit', $record) }}">Recargar formulario</a></div>@enderror
    <fieldset><legend>Identidad institucional</legend><div class="form-grid">
        @include('institucion.fields', ['fields' => ['codigo', 'nombre', 'sigla', 'razon_social', 'identificacion_tributaria', 'eslogan']])
    </div></fieldset>
    <fieldset><legend>Contacto y ubicación</legend><div class="form-grid">
        @include('institucion.fields', ['fields' => ['direccion', 'telefono', 'email', 'sitio_web', 'maps_url', 'horario_atencion']])
    </div></fieldset>
    <fieldset><legend>Presentación</legend><div class="form-grid">
        @include('institucion.fields', ['fields' => ['descripcion', 'mision', 'vision']])
    </div></fieldset>
    <fieldset data-logo-editor><legend>Logo institucional</legend>
        @php($hasLogo = app(\App\Services\LogoInstitucional::class)->existe($record->logo_path))
        <div class="logo-editor">
            <div class="logo-preview"><img data-logo-preview @if($hasLogo) src="{{ route('institucion.logo', ['v' => $record->version]) }}" @else hidden @endif alt="Vista previa del logo"><span data-logo-placeholder @if($hasLogo) hidden @endif>Sin logo</span></div>
            <div class="grow">
                <label for="institution-logo">Seleccionar logo</label><input id="institution-logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" aria-describedby="logo-help" data-logo-input>
                <p id="logo-help" class="muted small">PNG, JPG o WEBP. Máximo 2 MB; entre 32 y 2000 píxeles por lado. Seleccionar un archivo no lo guarda hasta confirmar los cambios.</p>
                <p data-logo-message class="field-error" role="status"></p>
                @error('logo')<p class="field-error">{{ $message }}</p>@enderror
                @if($hasLogo)<label class="check remove-logo"><input type="checkbox" name="eliminar_logo" value="1" @checked(old('eliminar_logo'))>Retirar el logo actual</label>@endif
            </div>
        </div>
    </fieldset>
    <div class="form-actions"><a class="button secondary" href="{{ route('institucion.index') }}">Cancelar</a><button class="button" type="submit">Guardar institución</button></div>
</form>
@endsection
