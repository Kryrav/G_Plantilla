<section class="site-container site-hero">
    <div class="site-hero-copy">
        <h1>{{ $apariencia['titulo_portada'] ?? (($mostrarIdentidad ? $institucion?->eslogan : null) ?: 'Tu organización, en un solo lugar.') }}</h1>
        <p>{{ $apariencia['descripcion_portada'] ?? (($mostrarIdentidad ? $institucion?->descripcion : null) ?: 'Conecta tu institución y sus sucursales con las herramientas que necesita tu equipo.') }}</p>
        @if($apariencia['mostrar_contacto'] && ($institucion?->telefono || $institucion?->email || $institucion?->direccion))
            <a class="site-action site-button" href="#contacto">Contacto <span aria-hidden="true">↓</span></a>
        @elseif(! ($vistaPrevia ?? false))
            <a class="site-action site-button" href="{{ route('dashboard.index') }}">Ingresar al sistema <span aria-hidden="true">↗</span></a>
        @endif
    </div>
    @php($imagenPortada = config('sitio_web.temas')[$apariencia['imagen_portada'] ?? $tema]['portada'])
    <img class="site-hero-image" src="{{ asset('sitio-web/referencia/'.$imagenPortada) }}" width="1200" height="800" alt="">
</section>

@if($apariencia['mostrar_mision_vision'] && $mostrarIdentidad && ($institucion?->mision || $institucion?->vision))
    <div class="site-container site-purpose">
        @if($institucion->mision)
            <section class="site-card"><h2>Misión</h2><p>{{ $institucion->mision }}</p></section>
        @endif
        @if($institucion->vision)
            <section class="site-card"><h2>Visión</h2><p>{{ $institucion->vision }}</p></section>
        @endif
    </div>
@endif

@if($apariencia['mostrar_muestra_publica'])
    <section class="site-container site-section">
        <div class="site-example">
            <img src="{{ asset('sitio-web/referencia/'.$estilo['muestra']) }}" width="720" height="480" alt="" loading="lazy">
            <div>
                <h2>Contenido de referencia</h2>
                <p>Una muestra visual del estilo {{ $estilo['nombre'] }}.</p>
            </div>
        </div>
    </section>
@endif

@if($apariencia['mostrar_contacto'] && ($institucion?->telefono || $institucion?->email || $institucion?->direccion))
    <section class="site-container site-section" id="contacto">
        <div class="site-card">
            <h2>Contacto</h2>
            <address>
                @if($institucion->direccion)<p>{{ $institucion->direccion }}</p>@endif
                @if($institucion->telefono)<p><a href="tel:{{ preg_replace('/[^+0-9]/', '', $institucion->telefono) }}">{{ $institucion->telefono }}</a></p>@endif
                @if($institucion->email)<p><a href="mailto:{{ rawurlencode($institucion->email) }}">{{ $institucion->email }}</a></p>@endif
            </address>
        </div>
    </section>
@endif
