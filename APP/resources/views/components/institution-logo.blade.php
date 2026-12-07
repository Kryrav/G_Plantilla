@props(['institution', 'large' => false])
<span {{ $attributes->class(['institution-logo', 'institution-logo-large' => $large]) }}>
    @if(app(\App\Services\LogoInstitucional::class)->existe($institution?->logo_path))
        <img src="{{ route('institucion.logo', ['v' => $institution->version]) }}" alt="Logo de {{ $institution->nombre }}">
    @else
        <span aria-hidden="true">{{ mb_substr($institution?->sigla ?: ($institution?->nombre ?? 'IN'), 0, 2) }}</span>
    @endif
</span>
