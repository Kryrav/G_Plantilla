@extends('layouts.panel')
@section('title', 'Mi perfil y seguridad')
@section('content')
<div class="page-heading"><div><span class="eyebrow">TU CUENTA</span><h1>{{ $record->name }}</h1><p>{{ $record->usuario }} · {{ $record->rol->nombrerol }}</p></div></div>
<form class="card form-card" method="POST" action="{{ route('perfil.password') }}">@csrf<h2>Cambiar contraseña</h2><div class="form-grid"><label>Contraseña actual<input type="password" name="current_password" autocomplete="current-password" required></label><label>Nueva contraseña<input type="password" name="password" aria-label="Nueva contraseña" aria-describedby="password-help" autocomplete="new-password" minlength="12" required><small id="password-help">Mínimo 12 caracteres, mayúsculas, minúsculas y números.</small></label><label>Confirmar nueva contraseña<input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required></label></div><button class="button">Actualizar contraseña</button></form>
@unless($record->must_change_password)
<section class="card form-card">
    <h2>Autenticación de dos factores</h2><p class="muted">Protege tu cuenta con una aplicación autenticadora.</p>
    @if(!$record->two_factor_secret)
        <form method="POST" action="{{ url('/user/two-factor-authentication') }}">@csrf<button class="button">Configurar segundo factor</button></form>
    @elseif(!$sensitiveVerified)
        <a class="button secondary" href="{{ route('perfil.confirmar') }}">Confirmar contraseña para gestionar el segundo factor</a>
    @elseif(!$record->two_factor_confirmed_at)
        <div class="qr-code">{!! $record->twoFactorQrCodeSvg() !!}</div>
        <form class="mini-form" method="POST" action="{{ url('/user/confirmed-two-factor-authentication') }}">@csrf<label>Código de la aplicación<input name="code" inputmode="numeric" autocomplete="one-time-code" required></label><button class="button">Confirmar activación</button></form>
    @else
        <div class="notice">Segundo factor activo.</div>
        <details><summary>Ver códigos de recuperación</summary><p class="muted small">Guárdalos en un lugar privado. Cada código puede usarse una vez.</p><pre>{{ implode("\n", $record->recoveryCodes()) }}</pre></details>
        <form method="POST" action="{{ url('/user/two-factor-authentication') }}" data-confirm-title="¿Desactivar el segundo factor?" data-confirm-message="Tu cuenta dejará de solicitar el código de la aplicación autenticadora al iniciar sesión." data-confirm-button="Desactivar segundo factor">@csrf @method('DELETE')<button class="button secondary">Desactivar segundo factor</button></form>
    @endif
</section>
@endunless
@endsection
