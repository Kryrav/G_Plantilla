<?php

namespace App\Http\Middleware;

use App\Models\Institucion;
use App\Services\AccesoUsuario;
use App\Services\Parametros;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ValidarContexto
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }
        $user->load('rol');
        $version = [$user->auth_version, $user->id_rol, $user->rol?->version_permisos];
        if ($user->status !== 1 || ! $user->rol?->status || ! Institucion::where('status', true)->exists()
            || ($request->session()->has('auth_version') && $request->session()->get('auth_version') !== $version)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['usuario' => 'Tu acceso cambió. Vuelve a iniciar sesión.']);
        }
        $request->session()->put('auth_version', $version);
        if (! $request->session()->has('sucursal_id')) {
            $branch = $user->sucursales()->where('sucursal.activo', true)->wherePivot('activo', true)
                ->orderByRaw('sucursal.id = ? desc', [$user->id_sucursal_default ?? 0])->first();
            $request->session()->put('sucursal_id', $branch?->id);
        }
        $branch = $request->session()->get('sucursal_id');
        if ($branch && ! app(AccesoUsuario::class)->pertenece($user, (int) $branch)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['usuario' => 'La sucursal asignada ya no está disponible.']);
        }
        $minutes = app(Parametros::class)->valor('seguridad.sesion_minutos');
        if ($request->session()->has('ultima_actividad') && now()->timestamp - $request->session()->get('ultima_actividad') > $minutes * 60) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }
        $request->session()->put('ultima_actividad', now()->timestamp);
        if ($user->must_change_password && ! $request->routeIs('perfil.*', 'logout')) {
            return redirect()->route('perfil.edit')->with('status', 'Debes cambiar tu contraseña inicial para continuar.')->with('status_type', 'warning');
        }

        return $next($request);
    }
}
