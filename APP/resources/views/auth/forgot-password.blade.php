@extends('layouts.guest')
@section('title', 'Recuperar acceso · NaraServices')
@section('content')
<section class="auth-shell"><div class="auth-card"><span class="eyebrow">RECUPERACIÓN DE ACCESO</span><h1>Recupera tu cuenta</h1><p>Ingresa el correo asociado a tu usuario.</p>@include('partials.messages')<form action="{{ route('password.email') }}" method="POST">@csrf<label>Correo<input name="email" type="email" value="{{ old('email') }}" autocomplete="email" required></label><button class="button">Enviar enlace de recuperación</button></form><a class="text-link" href="{{ route('login') }}">Volver al acceso</a></div></section>
@endsection
