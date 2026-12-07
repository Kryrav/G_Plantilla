@extends('layouts.panel')
@section('title', 'Institución')
@section('content')
<div class="page-heading">
    <div><span class="eyebrow">ORGANIZACIÓN INSTITUCIONAL</span><h1>Institución</h1><p>Identidad, información de contacto y presentación de tu organización.</p></div>
    @can('update', $record)<a class="button" href="{{ route('institucion.edit', $record) }}">Editar institución <span>↗</span></a>@endcan
</div>
<section class="card institution-identity">
    <x-institution-logo :institution="$record" :large="true" />
    <div class="grow"><span class="eyebrow">{{ $record->codigo }} @if($record->sigla) · {{ $record->sigla }} @endif</span><h2>{{ $record->nombre }}</h2><p>{{ $record->eslogan ?: 'Identidad institucional' }}</p></div>
    <span class="badge">{{ $record->status ? 'Activa' : 'Inactiva' }}</span>
</section>
<div class="institution-columns">
    <section class="card form-card">
        <h2>Datos de la institución</h2>
        <dl class="institution-details">
            @foreach(['razon_social' => 'Razón social', 'identificacion_tributaria' => 'Identificación tributaria', 'descripcion' => 'Descripción'] as $key => $label)
                <div><dt>{{ $label }}</dt><dd>{{ $record->$key ?: 'Por configurar' }}</dd></div>
            @endforeach
        </dl>
    </section>
    <section class="card form-card">
        <h2>Contacto y ubicación</h2>
        <dl class="institution-details">
            @foreach(['direccion' => 'Dirección', 'telefono' => 'Teléfono', 'email' => 'Correo', 'sitio_web' => 'Sitio web', 'maps_url' => 'Ubicación en el mapa', 'horario_atencion' => 'Horario de atención'] as $key => $label)
                <div><dt>{{ $label }}</dt><dd>{{ $record->$key ?: 'Por configurar' }}</dd></div>
            @endforeach
        </dl>
        @can('module', ['contactos'])<a class="text-link" href="{{ route('contactos.index') }}">Administrar contactos institucionales ↗</a>@endcan
    </section>
</div>
<div class="institution-columns">
    @foreach(['mision' => 'Misión', 'vision' => 'Visión'] as $key => $label)
        <section class="card form-card"><h2>{{ $label }}</h2><p class="institution-copy">{{ $record->$key ?: 'Por configurar' }}</p></section>
    @endforeach
</div>
<div class="scope-note"><span>◎</span><div><strong>Identidad compartida por todas las sucursales.</strong><p>Los cambios se aplican a esta institución y quedan registrados en auditoría.</p></div></div>
@endsection
