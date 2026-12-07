<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title', 'NaraServices · Organización')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="guest-body">
    <header class="public-header"><a href="{{ route('home') }}" class="brand"><span class="brand-mark">N</span><span>Nara<span class="brand-light">Services</span></span></a><span class="muted small">Plantilla organizacional</span></header>
    <main>@yield('content')</main>
    <footer class="public-footer"><span>Organización · Seguridad · Trazabilidad</span><span>Primera entrega · {{ date('Y') }}</span></footer>
</body>
</html>
