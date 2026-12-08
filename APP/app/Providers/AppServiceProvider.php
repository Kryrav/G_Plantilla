<?php

namespace App\Providers;

use App\Models\Contacto;
use App\Models\Institucion;
use App\Models\MenuItem;
use App\Models\Modulo;
use App\Models\Parametro;
use App\Models\Sucursal;
use App\Models\Terminal;
use App\Models\UsuarioInterno;
use App\Policies\RegistroPolicy;
use App\Services\AccesoUsuario;
use App\Services\Auditoria;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('module', fn (UsuarioInterno $user, string $module, string $flag = 'r') => app(AccesoUsuario::class)->permite($user, $module, $flag));
        Gate::define('imprimir-credencial-empleado', function (UsuarioInterno $user) {
            $access = app(AccesoUsuario::class);

            return $access->permite($user, 'empleados') && $access->capacidad($user, 'staff.credential');
        });
        foreach ([Contacto::class, Institucion::class, Parametro::class, Sucursal::class, Terminal::class] as $model) {
            Gate::policy($model, RegistroPolicy::class);
        }
        Event::listen(Login::class, function (Login $event) {
            request()->session()->put('auth_version', [$event->user->auth_version, $event->user->id_rol, $event->user->rol->version_permisos]);
            $this->loginAttempt($event->user->usuario, true);
            app(Auditoria::class)->registrar('sesion.iniciar', 'persona:'.$event->user->getKey());
        });
        Event::listen(Failed::class, fn (Failed $event) => $this->loginAttempt((string) ($event->credentials['usuario'] ?? request()->input('usuario', '')), false));
        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user) {
                app(Auditoria::class)->registrar('sesion.cerrar', 'persona:'.$event->user->getKey());
            }
        });
        foreach (['TwoFactorAuthenticationEnabled', 'TwoFactorAuthenticationDisabled', 'TwoFactorAuthenticationConfirmed'] as $eventName) {
            Event::listen('Laravel\\Fortify\\Events\\'.$eventName, function ($event) use ($eventName) {
                app(Auditoria::class)->registrar('seguridad.'.$eventName, 'persona:'.$event->user->getKey());
            });
        }
        View::composer('layouts.panel', function ($view) {
            $user = auth()->user();
            $access = app(AccesoUsuario::class);
            $modules = Modulo::all()->keyBy('idmodulo');
            $visible = MenuItem::where('visible', true)->where('status', true)->where('implemented', true)->orderBy('orden')->get();
            $groups = [];
            foreach ($visible->whereNull('parent_id') as $parent) {
                $children = $visible->where('parent_id', $parent->getKey())->filter(function ($item) use ($modules, $user, $access) {
                    $module = $modules->get($item->modulo_id);

                    return $module && $module->status && $module->implemented && $item->ruta_nombre === $module->ruta_nombre && $access->permite($user, $module->codigo);
                });
                if ($children->isNotEmpty()) {
                    $groups[] = ['titulo' => $parent->titulo, 'items' => $children];
                }
            }
            $view->with(['navigation' => $groups, 'institution' => Institucion::first(), 'activeBranch' => Sucursal::find(session('sucursal_id'))]);
        });
    }

    private function loginAttempt(string $usuario, bool $success): void
    {
        DB::table('login_intentos')->insert(['usuario' => mb_substr($usuario, 0, 100), 'exitoso' => $success, 'ip_address' => request()->ip(), 'user_agent' => mb_substr(request()->userAgent() ?? '', 0, 255), 'fecha_intento' => now()]);
    }
}
