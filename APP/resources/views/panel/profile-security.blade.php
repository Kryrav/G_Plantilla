<section id="seguridad" class="my-profile-security" data-profile-section aria-labelledby="seguridad-propia-titulo" tabindex="-1">
    <h2 id="seguridad-propia-titulo">Seguridad de mi cuenta</h2>
    <div class="my-profile-security-cards">
        <form class="my-profile-card" method="POST" action="{{ route('perfil.password') }}">
            @csrf
            <h3>Cambiar contraseña</h3>
            <div class="form-grid">
                <label>Contraseña actual<input type="password" name="current_password" autocomplete="current-password" required></label>
                <label>Nueva contraseña
                    <input type="password" name="password" aria-label="Nueva contraseña" aria-describedby="password-help" autocomplete="new-password" minlength="12" required>
                    <small id="password-help">Mínimo 12 caracteres, mayúsculas, minúsculas y números.</small>
                </label>
                <label>Confirmar nueva contraseña<input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required></label>
            </div>
            <button class="button" type="submit">Actualizar contraseña</button>
        </form>

        @unless($record->must_change_password)
            <div class="my-profile-card my-profile-second-factor">
                <h3>Autenticación de dos factores</h3>
                <p>Protege tu cuenta con una aplicación autenticadora.</p>
                @if(!$record->two_factor_secret)
                    <form method="POST" action="{{ url('/user/two-factor-authentication') }}">
                        @csrf
                        <button class="button" type="submit">Configurar segundo factor</button>
                    </form>
                @elseif(!$sensitiveVerified)
                    <a class="button secondary" href="{{ route('perfil.confirmar') }}">Confirmar contraseña para gestionar el segundo factor</a>
                @elseif(!$record->two_factor_confirmed_at)
                    <div class="qr-code">{!! $record->twoFactorQrCodeSvg() !!}</div>
                    <form class="mini-form" method="POST" action="{{ url('/user/confirmed-two-factor-authentication') }}">
                        @csrf
                        <label>Código de la aplicación<input name="code" inputmode="numeric" autocomplete="one-time-code" required></label>
                        <button class="button" type="submit">Confirmar activación</button>
                    </form>
                @else
                    <p class="notice">Segundo factor activo.</p>
                    <details>
                        <summary>Ver códigos de recuperación</summary>
                        <p class="muted small">Guárdalos en un lugar privado. Cada código puede usarse una vez.</p>
                        <pre>{{ implode("\n", $record->recoveryCodes()) }}</pre>
                    </details>
                    <form method="POST" action="{{ url('/user/two-factor-authentication') }}" data-confirm-title="¿Desactivar el segundo factor?" data-confirm-message="Tu cuenta dejará de solicitar el código de la aplicación autenticadora al iniciar sesión." data-confirm-button="Desactivar segundo factor">
                        @csrf
                        @method('DELETE')
                        <button class="button secondary" type="submit">Desactivar segundo factor</button>
                    </form>
                @endif
            </div>
        @endunless
    </div>
</section>
