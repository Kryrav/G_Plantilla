@php
    $tecnico = $formato === 'catalogo-tecnico';
    $referencias = $referencias ?? collect(config('sitio_web.referencias'));
@endphp
<section @class(['site-container', 'site-hero', 'site-hero-compact' => $tecnico])>
    <div class="site-hero-copy">
        <h1>{{ $tecnico ? 'Catálogo técnico' : 'Explora el catálogo' }}</h1>
        <p>Contenido de referencia para previsualizar la tienda.</p>
        @unless($tecnico)
            <a class="site-action site-button" href="#catalogo">Ver selección <span aria-hidden="true">↓</span></a>
        @endunless
    </div>
    @unless($tecnico)
        <img class="site-hero-image" src="{{ asset('sitio-web/referencia/'.$estilo['portada']) }}" width="1200" height="800" alt="">
    @endunless
</section>

<section class="site-container site-section" id="catalogo">
    <h2>{{ $tecnico ? 'Productos de muestra' : 'Selección destacada' }}</h2>
    @if($tecnico)
        <form class="site-filter" action="{{ route('sitio-web.preview') }}" method="GET">
            <input type="hidden" name="tema" value="{{ $tema }}">
            <input type="hidden" name="formato" value="{{ $formato }}">
            <label>Buscar producto
                <input type="search" name="buscar" maxlength="100" value="{{ $buscar ?? '' }}">
            </label>
            <label>Categoría
                <select name="categoria">
                    <option value="">Todas</option>
                    @foreach(array_column(config('sitio_web.referencias'), 'categoria') as $opcion)
                        <option @selected(($categoria ?? '') === $opcion)>{{ $opcion }}</option>
                    @endforeach
                </select>
            </label>
            <button class="site-action site-button">Filtrar</button>
        </form>
    @endif
    <div @class(['site-catalog', 'site-catalog-technical' => $tecnico])>
        @forelse($referencias as $referencia)
            <article class="site-product">
                <img src="{{ asset('sitio-web/referencia/'.$referencia['imagen']) }}" width="720" height="480" alt="" loading="lazy">
                <div>
                    <p class="site-category">{{ $referencia['categoria'] }}</p>
                    <h3>{{ $referencia['nombre'] }}</h3>
                    @if($tecnico)
                        <p>{{ $referencia['presentacion'] }}</p>
                    @endif
                </div>
            </article>
        @empty
            <p>La búsqueda no coincide con los productos de muestra.</p>
        @endforelse
    </div>
</section>
