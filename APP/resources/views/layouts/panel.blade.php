<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · NaraServices</title>
    @vite(['resources/css/app.css', 'resources/js/app.js']) @livewireStyles
</head>
@php
    $sessionRole = auth()->user()->rol;
    $roleAccent = config('plantilla.role_accents')[$sessionRole->codigo] ?? 'slate';
@endphp
<body class="panel-body" data-role-accent="{{ $roleAccent }}">
    <aside class="sidebar" id="sidebar">
        <a href="{{ route('dashboard.index') }}" class="brand"><span class="brand-mark">N</span><span>Nara<span class="brand-light">Services</span></span></a>
        <div class="workspace"><x-institution-logo :institution="$institution" class="workspace-logo" /><div class="workspace-name"><strong>{{ $institution?->nombre }}</strong><small>Espacio institucional</small></div><span class="workspace-dot"></span></div>
        @include('panel.sidebar-navigation')
        <div class="sidebar-bottom"><span class="pill">Fase 01</span><p>Una base para crecer.</p><small>Organización y acceso seguro</small></div>
    </aside>
    <div class="app-main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-toggle" data-menu-toggle aria-label="Abrir menú" aria-expanded="false" aria-controls="sidebar">☰</button>
                <span class="breadcrumb">Administración <span>/</span> <strong>@yield('title', 'Resumen general')</strong></span>
            </div>
            <span class="session-role"><span class="session-role-dot" aria-hidden="true"></span><span>Rol activo <strong>{{ $sessionRole->nombrerol }}</strong></span></span>
            <div class="topbar-right">
                <livewire:selector-sucursal :en-productos="request()->routeIs('catalogo-productos.index') && request()->query('seccion', 'productos') === 'productos'" />
                <a href="{{ route('perfil.edit') }}" class="avatar" title="Mi perfil" aria-label="Abrir mi perfil">{{ mb_substr(auth()->user()->name, 0, 1) }}</a>
                <form action="{{ route('logout') }}" method="POST">@csrf<button class="text-button" type="submit">Salir</button></form>
            </div>
        </header>
        <main class="page-content">@include('partials.messages') @yield('content')</main>
        <footer class="panel-footer"><span>{{ $institution?->nombre }} · Gestión institucional</span><span>Primera entrega · {{ date('Y') }}</span></footer>
    </div>
    @livewireScripts
</body>
</html>
