@extends('layouts.guest')
@section('title', 'Nueva contraseña · NaraServices')
@section('content')
<section class="auth-shell"><div class="auth-card"><span class="eyebrow">RECUPERACIÓN DE ACCESO</span><h1>Crea una contraseña</h1><p>Usa al menos 12 caracteres, mayúsculas, minúsculas y números.</p>@include('partials.messages')<form action="{{ route('password.update') }}" method="POST">@csrf<input type="hidden" name="token" value="{{ $request->route('token') }}"><label>Correo<input name="email" type="email" value="{{ old('email',$request->email) }}" required></label><label>Nueva contraseña<input name="password" type="password" autocomplete="new-password" minlength="12" required></label><label>Confirmar contraseña<input name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required></label><button class="button">Restablecer contraseña</button></form></div></section>
@endsection
