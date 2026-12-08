<?php

namespace App\Providers;

use App\Actions\ResetPassword;
use App\Models\UsuarioInterno;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn ($request) => view('auth.reset-password', ['request' => $request]));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));
        Fortify::resetUserPasswordsUsing(ResetPassword::class);
        Fortify::authenticateUsing(function ($request) {
            $user = UsuarioInterno::where('usuario', Str::lower(trim($request->string('usuario'))))->first();
            if ($user && $user->status === 1 && $user->rol?->status && Hash::check($request->input('password', ''), $user->password)) {
                if (Hash::needsRehash($user->password)) {
                    $user->forceFill(['password' => $request->input('password')])->save();
                }

                return $user;
            }

            return null;
        });
        RateLimiter::for('login', fn ($request) => [
            Limit::perMinute(5)->by(Str::lower(trim($request->input('usuario', ''))).'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);
        RateLimiter::for('two-factor', fn ($request) => Limit::perMinute(5)->by($request->session()->get('login.id').'|'.$request->ip()));
    }
}
