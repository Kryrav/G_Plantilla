@extends('layouts.guest')
@section('title', 'Confirmar identidad · NaraServices')
@section('content')
<section class="auth-shell"><div class="auth-card"><span class="eyebrow">CONFIRMACIÓN DE IDENTIDAD</span><h1>Confirma tu contraseña</h1><p>Esta acción requiere verificar tu identidad.</p>@include('partials.messages')<form action="{{ url('/user/confirm-password') }}" method="POST">@csrf<label>Contraseña actual<input type="password" name="password" autocomplete="current-password" required></label><button class="button">Continuar</button></form></div></section>
@endsection
