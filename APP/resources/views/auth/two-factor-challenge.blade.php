@extends('layouts.guest')
@section('title', 'Verificar acceso · NaraServices')
@section('content')
<section class="auth-shell"><div class="auth-card"><span class="eyebrow">SEGUNDO FACTOR</span><h1>Verifica tu acceso</h1><p>Ingresa el código de tu aplicación o un código de recuperación.</p>@include('partials.messages')<form action="{{ url('/two-factor-challenge') }}" method="POST">@csrf<label>Código de la aplicación<input name="code" inputmode="numeric" autocomplete="one-time-code"></label><label>Código de recuperación (alternativo)<input name="recovery_code" autocomplete="off"></label><button class="button">Verificar</button></form></div></section>
@endsection
