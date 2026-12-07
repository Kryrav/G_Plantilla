@extends('layouts.panel')
@section('title', 'Institución')
@section('content')
<div class="page-heading institution-edit-heading"><div><span class="eyebrow">NUESTRA ORGANIZACIÓN</span><h1>Institución</h1><p>Conoce la identidad y el propósito que comparten todas tus sucursales.</p></div></div>
<div class="institution-profile-view">
    <section class="institution-profile-card" aria-label="Perfil institucional">
        @include('institucion.cover')
        <div class="institution-profile-body">
            <x-institution-logo :institution="$record" :large="true" class="institution-public-avatar" />
            <div class="institution-profile-name"><span class="profile-kicker">PERFIL INSTITUCIONAL</span><h2>{{ $record->nombre }}</h2><p>{{ $record->eslogan ?: 'La identidad de tu organización, en un solo lugar.' }}</p><span @class(['badge', 'inactive' => !$record->status])><span class="profile-state-dot" aria-hidden="true"></span> Institución {{ $record->status ? 'activa' : 'inactiva' }}</span></div>
            @can('update', $record)<a class="button institution-profile-edit" href="{{ route('institucion.edit', $record) }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m16 3 5 5-12 12-6 1 1-6zM13 6l5 5" stroke-linejoin="round"/></svg>Editar institución</a>@endcan
        </div>
        <nav class="institution-profile-nav" aria-label="Información de la institución"><a href="#profile-general">Información general</a><a href="#profile-contact">Contacto y ubicación</a><a href="#profile-about">Presentación</a></nav>
    </section>

    <div class="institution-profile-columns">
        <div class="institution-profile-sidebar">
            <section id="profile-general" class="institution-info-card" aria-labelledby="profile-general-title" tabindex="-1">
                <header class="profile-card-heading"><div><span class="profile-card-kicker">IDENTIDAD</span><h2 id="profile-general-title">Información general</h2></div>@can('update', $record)<a class="profile-section-edit" href="{{ route('institucion.edit', $record) }}#institution-identity" aria-label="Editar información general">Editar</a>@endcan</header>
                <dl class="profile-facts">@foreach(['codigo' => 'Código institucional', 'sigla' => 'Sigla', 'razon_social' => 'Razón social', 'identificacion_tributaria' => 'Identificación tributaria'] as $key => $label)<div><dt>{{ $label }}</dt><dd>{{ $record->$key ?: 'Por configurar' }}</dd></div>@endforeach</dl>
            </section>
            <section id="profile-contact" class="institution-info-card" aria-labelledby="profile-contact-title" tabindex="-1">
                <header class="profile-card-heading"><div><span class="profile-card-kicker">CERCA DE TI</span><h2 id="profile-contact-title">Contacto y ubicación</h2></div>@can('update', $record)<a class="profile-section-edit" href="{{ route('institucion.edit', $record) }}#institution-contact" aria-label="Editar contacto y ubicación">Editar</a>@endcan</header>
                <dl class="profile-facts">@foreach(['direccion' => 'Dirección', 'telefono' => 'Teléfono', 'email' => 'Correo', 'sitio_web' => 'Sitio web', 'maps_url' => 'Ubicación en el mapa', 'horario_atencion' => 'Horario de atención'] as $key => $label)
                    <div><dt>{{ $label }}</dt><dd>@if(in_array($key, ['sitio_web', 'maps_url'], true) && in_array(strtolower((string) parse_url($record->$key ?? '', PHP_URL_SCHEME)), ['http', 'https'], true))<a class="profile-contact-link" href="{{ $record->$key }}" target="_blank" rel="noopener noreferrer">{{ $key === 'maps_url' ? 'Ver ubicación en el mapa' : $record->$key }} <span aria-hidden="true">↗</span><span class="sr-only"> (abre en una pestaña nueva)</span></a>@else{{ $record->$key ?: 'Por configurar' }}@endif</dd></div>
                @endforeach</dl>
                @can('module', ['contactos'])<a class="profile-contacts-action" href="{{ route('contactos.index') }}">Administrar contactos institucionales <span aria-hidden="true">↗</span></a>@endcan
            </section>
        </div>
        <div id="profile-about" class="institution-profile-story" tabindex="-1" aria-label="Presentación institucional">
            <section class="institution-info-card institution-about-card" aria-labelledby="profile-about-title">
                <header class="profile-card-heading"><div><span class="profile-card-kicker">QUIÉNES SOMOS</span><h2 id="profile-about-title">Acerca de la institución</h2></div>@can('update', $record)<a class="profile-section-edit" href="{{ route('institucion.edit', $record) }}#institution-about" aria-label="Editar presentación">Editar</a>@endcan</header>
                <p class="profile-story-copy">{{ $record->descripcion ?: 'Por configurar' }}</p>
            </section>
            @foreach(['mision' => ['Misión', 'LO QUE NOS MUEVE', '01'], 'vision' => ['Visión', 'HACIA DÓNDE VAMOS', '02']] as $key => [$label, $caption, $number])
                <section class="institution-info-card profile-purpose-card" aria-labelledby="profile-{{ $key }}-title"><div class="profile-purpose-icon" aria-hidden="true">{{ $number }}</div><div class="profile-purpose-content"><span class="profile-card-kicker">{{ $caption }}</span><h2 id="profile-{{ $key }}-title">{{ $label }}</h2><p class="profile-story-copy">{{ $record->$key ?: 'Por configurar' }}</p></div></section>
            @endforeach
            <div class="institution-profile-note"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 3 3 8l9 5 9-5-9-5ZM3 12l9 5 9-5M3 16l9 5 9-5" stroke-linejoin="round"/></svg><div><strong>Una identidad que nos conecta</strong><p>Esta información es compartida por todas las sucursales de la institución.</p></div></div>
        </div>
    </div>
</div>
@endsection
