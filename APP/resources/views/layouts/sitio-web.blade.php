<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $marca)</title>
    @vite('resources/css/sitio-web.css')
</head>
<body class="public-site" data-tema="{{ $tema }}">
    <a class="site-skip" href="#contenido">Saltar al contenido</a>
    <header class="site-header">
        <div class="site-container site-header-inner">
            <a class="site-brand" href="{{ ($vistaPrevia ?? false) ? '#contenido' : route('home') }}">
                @if($logoUrl ?? null)
                    <img src="{{ $logoUrl }}" alt="" width="44" height="44">
                @else
                    <span class="site-monogram" aria-hidden="true">{{ mb_strtoupper(mb_substr($marca, 0, 1)) }}</span>
                @endif
                {{ $marca }}
            </a>
            @unless(($vistaPrevia ?? false) || ($respaldo ?? false))
                <a class="site-action site-login" href="{{ route('dashboard.index') }}">Ingresar al sistema <span aria-hidden="true">↗</span></a>
            @endunless
        </div>
    </header>
    <main id="contenido">
        @yield('content')
    </main>
    <footer class="site-footer">
        <div class="site-container">{{ $marca }}</div>
    </footer>
</body>
</html>
