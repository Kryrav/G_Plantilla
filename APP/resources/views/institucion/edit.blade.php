@extends('layouts.panel')
@section('title', 'Institución')
@section('content')
<div class="page-heading institution-edit-heading">
    <div><a class="institution-back" href="{{ route('institucion.index') }}"><span aria-hidden="true">←</span> Volver a la institución</a><h1>Editar institución</h1><p>Un perfil que cuenta quiénes son y cómo encontrarlos.</p></div>
</div>
@php($hasLogo = app(\App\Services\LogoInstitucional::class)->existe($record->logo_path))
@php($logoUrl = $hasLogo ? route('institucion.logo', ['v' => $record->version]) : '')
<form method="POST" action="{{ route('institucion.update', $record) }}" enctype="multipart/form-data" class="institution-form institution-profile-form" data-institution-editor data-has-old-input="{{ session()->hasOldInput() ? 'true' : 'false' }}" data-confirm-when="remove-logo" data-confirm-title="¿Retirar el logo institucional?" data-confirm-message="Se retirará el logo actual y se guardarán los demás cambios de este formulario." data-confirm-button="Retirar y guardar">
    @csrf @method('PUT')
    <input type="hidden" name="version" value="{{ old('version', $record->version) }}">
    @error('version')<div class="notice error" role="alert">{{ $message }} <a class="text-link" href="{{ route('institucion.edit', $record) }}">Recargar formulario</a></div>@enderror
    <section class="institution-profile-card" aria-label="Logo institucional" data-logo-editor>
        <div class="institution-cover" aria-hidden="true"><span class="cover-orbit"></span><span class="cover-orbit cover-orbit-small"></span><span class="cover-caption">UN MISMO EQUIPO. UNA MISMA IDENTIDAD.</span></div>
        <div class="institution-profile-body">
            <div class="institution-profile-avatar logo-preview" data-logo-original-src="{{ $logoUrl }}">
                <img data-logo-preview @if($hasLogo && !old('eliminar_logo')) src="{{ $logoUrl }}" @else hidden @endif alt="Vista previa del logo">
                <span data-logo-placeholder @if($hasLogo && !old('eliminar_logo')) hidden @endif>{{ mb_strtoupper(mb_substr(old('sigla', $record->sigla) ?: old('nombre', $record->nombre), 0, 2)) }}</span>
            </div>
            <div class="institution-profile-name">
                <span class="profile-kicker">PERFIL INSTITUCIONAL</span>
                <h2 data-profile-name>{{ old('nombre', $record->nombre) }}</h2>
                <p data-profile-tagline>{{ old('eslogan', $record->eslogan) ?: 'La identidad de tu organización, en un solo lugar.' }}</p>
            </div>
            <label class="button secondary profile-logo-upload">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 7h4l2-3h4l2 3h4v13H4z" stroke-linejoin="round"/><circle cx="12" cy="13" r="3.5"/></svg>
                Cambiar logo
                <input id="institution-logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" aria-label="Seleccionar logo" aria-describedby="logo-help logo-message" class="sr-only" data-logo-input @error('logo') aria-invalid="true" @enderror>
            </label>
        </div>
        <div class="institution-profile-options">
            <div><p data-logo-filename class="profile-file-name">Elige una imagen que represente a tu institución.</p><p id="logo-help">PNG, JPG o WEBP · Hasta 2 MB · De 32 a 2000 px por lado.</p><p id="logo-message" data-logo-message class="field-error" role="status"></p>@error('logo')<p class="field-error">{{ $message }}</p>@enderror</div>
            @if($hasLogo)<label class="check profile-remove-logo"><input type="checkbox" name="eliminar_logo" value="1" @checked(old('eliminar_logo'))>Retirar el logo actual</label>@endif
        </div>
        <div class="profile-preview-note"><span aria-hidden="true">◉</span> Vista previa · Los cambios aparecerán en el sistema cuando los guardes.</div>
    </section>

    <div class="institution-editor-layout">
        <aside class="institution-editor-aside">
            <nav class="institution-section-nav" aria-label="Secciones de información institucional">
                <p>EDITAR INFORMACIÓN</p>
                <a href="#institution-identity" aria-current="location"><span aria-hidden="true">01</span><span>Identidad<small>Nombre y datos generales</small></span><span class="section-arrow" aria-hidden="true">›</span></a>
                <a href="#institution-contact"><span aria-hidden="true">02</span><span>Contacto y ubicación<small>Cómo encontrarlos</small></span><span class="section-arrow" aria-hidden="true">›</span></a>
                <a href="#institution-about"><span aria-hidden="true">03</span><span>Presentación<small>Su historia y propósito</small></span><span class="section-arrow" aria-hidden="true">›</span></a>
            </nav>
            <div class="institution-edit-tip"><span aria-hidden="true">✦</span><p><strong>Hazlo tuyo</strong>Un logo reconocible y datos actualizados ayudan a identificar a tu organización.</p></div>
        </aside>
        <div class="institution-editor-sections">
            <section id="institution-identity" class="institution-editor-section" aria-labelledby="identity-title" tabindex="-1">
                <header class="institution-section-heading"><span class="institution-section-number" aria-hidden="true">01</span><div><h2 id="identity-title">Identidad institucional</h2><p>Comienza por lo esencial. Los campos con <span aria-hidden="true">*</span> son obligatorios.</p></div></header>
                <div class="form-grid">@include('institucion.fields', ['fields' => ['nombre', 'sigla', 'codigo', 'razon_social', 'identificacion_tributaria', 'eslogan']])</div>
            </section>
            <section id="institution-contact" class="institution-editor-section" aria-labelledby="contact-title" tabindex="-1">
                <header class="institution-section-heading"><span class="institution-section-number" aria-hidden="true">02</span><div><h2 id="contact-title">Contacto y ubicación</h2><p>Facilita que las personas se comuniquen con ustedes.</p></div></header>
                <div class="form-grid">@include('institucion.fields', ['fields' => ['telefono', 'email', 'direccion', 'horario_atencion', 'sitio_web', 'maps_url']])</div>
            </section>
            <section id="institution-about" class="institution-editor-section" aria-labelledby="about-title" tabindex="-1">
                <header class="institution-section-heading"><span class="institution-section-number" aria-hidden="true">03</span><div><h2 id="about-title">Presentación</h2><p>Comparte qué hacen, qué los inspira y hacia dónde van.</p></div></header>
                <div class="form-grid">@include('institucion.fields', ['fields' => ['descripcion', 'mision', 'vision']])</div>
            </section>
        </div>
    </div>
    <div class="institution-savebar" data-editor-savebar>
        <div class="institution-save-status"><span class="save-status-dot" aria-hidden="true"></span><div><strong data-editor-status role="status" aria-live="polite">Los cambios se aplican al guardar.</strong><small>Actualiza tu perfil a tu ritmo.</small></div></div>
        <div class="institution-save-actions"><a class="button secondary" href="{{ route('institucion.index') }}">Cancelar</a><button class="button" type="submit">Guardar institución</button></div>
    </div>
</form>
@endsection
