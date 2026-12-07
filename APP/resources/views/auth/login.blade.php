@extends('layouts.guest')
@section('title', 'Ingresar · NaraServices')
@section('content')
<section class="auth-shell"><div class="auth-card"><span class="eyebrow">BIENVENIDO A TU ORGANIZACIÓN</span><h1>Inicia sesión</h1><p>Usa la cuenta asignada por tu administrador.</p>@include('partials.messages')<form action="{{ route('login.store') }}" method="POST">@csrf<label>Usuario<input name="usuario" value="{{ old('usuario') }}" autocomplete="username" required autofocus maxlength="50"></label><label>Contraseña<input type="password" name="password" autocomplete="current-password" required></label><button class="button">Ingresar al sistema <span>↗</span></button></form><a class="text-link" href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a></div></section>
@endsection
