<?php

namespace App\Http\Controllers;

use App\Models\Autorizacion;
use App\Models\Terminal;
use App\Models\UsuarioInterno;
use App\Services\AccesoUsuario;
use App\Services\FotoEmpleado;
use App\Services\NavegacionPanel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PerfilController extends Controller
{
    private const ACTIVIDAD = [
        'sesion.iniciar' => 'Iniciaste sesión',
        'sesion.cerrar' => 'Cerraste sesión',
        'sesion.revocar' => 'Revocaste una sesión',
        'contexto.cambiar_sucursal' => 'Cambiaste de sucursal',
        'usuario.cambiar_password' => 'Cambiaste tu contraseña',
        'usuario.password_restablecido' => 'Restableciste la contraseña',
        'usuario.crear' => 'Creaste una cuenta interna',
        'usuario.actualizar' => 'Actualizaste una cuenta interna',
        'rol.actualizar_permisos' => 'Actualizaste los permisos de un rol',
        'seguridad.TwoFactorAuthenticationEnabled' => 'Comenzaste a configurar el segundo factor',
        'seguridad.TwoFactorAuthenticationConfirmed' => 'Activaste el segundo factor',
        'seguridad.TwoFactorAuthenticationDisabled' => 'Desactivaste el segundo factor',
        'institucion.actualizar' => 'Actualizaste los datos institucionales',
        'parametro.actualizar' => 'Actualizaste un parámetro',
        'parametro.solicitar_cambio' => 'Solicitaste un cambio de parámetro',
        'autorizacion.ejecutada' => 'Aprobaste una solicitud',
        'empleado.crear' => 'Registraste una ficha laboral',
        'empleado.actualizar' => 'Actualizaste una ficha laboral',
        'empleado.baja' => 'Registraste una baja laboral',
        'empleado.reingreso' => 'Registraste un reingreso',
        'empleado.foto.cargada' => 'Agregaste una foto del personal',
        'empleado.foto.reemplazada' => 'Reemplazaste una foto del personal',
        'empleado.foto.retirada' => 'Retiraste una foto del personal',
    ];

    private const DESCRIPCIONES = [
        'empleados' => 'Consulta fichas y gestiona al personal.',
        'usuarios' => 'Revisa cuentas y asignaciones de acceso.',
        'roles' => 'Consulta los roles y su matriz de permisos.',
        'sucursales' => 'Consulta la información de tu sucursal.',
        'terminales' => 'Revisa los puestos de trabajo disponibles.',
        'parametros' => 'Consulta los ajustes del sistema.',
    ];

    public function show(Request $request, FotoEmpleado $photos, NavegacionPanel $navigation, AccesoUsuario $access)
    {
        $record = $request->user()->loadMissing('datos');
        $view = [
            'record' => $record,
            'sensitiveVerified' => time() - (int) $request->session()->get('auth.password_confirmed_at', 0) < config('auth.password_timeout', 10800),
        ];

        if (! $record->must_change_password) {
            $record->loadMissing('datos.empleado.sucursalLaboral');
            $employee = $record->datos->empleado;
            $branches = $record->sucursales()->where('sucursal.activo', true)->wherePivot('activo', true)->orderBy('sucursal.nombre')->get();
            $branch = $branches->find($request->session()->get('sucursal_id'));
            $timezone = $branch?->zona_horaria ?? config('app.timezone');
            $terminals = Terminal::query()
                ->join('terminal_usuario as asignacion', 'asignacion.id_terminal', '=', 'terminal.id')
                ->join('sucursal', 'sucursal.id', '=', 'terminal.id_sucursal')
                ->where('asignacion.id_usuario', $record->getKey())
                ->where('terminal.activo', true)
                ->whereIn('terminal.id_sucursal', $branches->modelKeys())
                ->orderBy('sucursal.nombre')->orderBy('terminal.nombre')
                ->get(['terminal.nombre', 'terminal.id_sucursal', 'sucursal.nombre as sucursal']);

            $timeline = DB::table('auditoria_operacion')
                ->where('id_usuario', $record->getKey())
                ->orderByDesc('fecha')->orderByDesc('id');
            $formatActivity = fn ($event) => [
                'label' => self::ACTIVIDAD[$event->operacion] ?? 'Registraste una operación',
                'date' => Carbon::parse($event->fecha)->timezone($timezone),
            ];
            $activity = (clone $timeline)->simplePaginate(8, ['operacion', 'fecha'], 'actividad')
                ->fragment('actividad')
                ->through($formatActivity);
            $recentActivity = $activity->onFirstPage() ? $activity->getCollection()->take(3)
                : $timeline->limit(3)->get(['operacion', 'fecha'])->map($formatActivity);
            $groups = $navigation->para($record);
            $links = collect($groups)->pluck('items')->collapse()->keyBy('codigo');

            $view += [
                'employee' => $employee,
                'photoUrl' => $employee && $photos->existe($employee->foto_path)
                    ? route('perfil.foto', ['v' => $employee->foto_version]) : null,
                'branches' => $branches,
                'branch' => $branch,
                'terminals' => $terminals,
                'activity' => $activity,
                'recentActivity' => $recentActivity,
                'navigation' => $groups,
                'shortcuts' => $this->shortcuts($record, $links->all()),
                'approvals' => isset($links['autorizaciones']) ? $this->pendingApprovals($record, $access) : null,
            ];
        }

        return response()->view('panel.profile', $view)->header('Cache-Control', 'private, no-store');
    }

    private function shortcuts(UsuarioInterno $user, array $links): array
    {
        $priority = config('plantilla.profile_shortcuts', [])[$user->rol->codigo] ?? [];
        if (count($links) > 1) {
            unset($links['dashboard']);
        }
        $ordered = array_intersect($priority, array_keys($links));
        $ordered = array_slice(array_unique(array_merge($ordered, array_keys($links))), 0, 3);

        return array_map(fn ($code) => $links[$code] + ['descripcion' => self::DESCRIPCIONES[$code] ?? null], $ordered);
    }

    private function pendingApprovals(UsuarioInterno $user, AccesoUsuario $access): ?int
    {
        if ($access->alcance($user, 'autorizaciones') !== 'global'
            || ! $access->permite($user, 'autorizaciones', 'u')
            || ! $access->capacidad($user, 'configuration.approve')) {
            return null;
        }

        return Autorizacion::where('estado', 'solicitada')
            ->where('accion', 'configuration.update')
            ->where('solicitante', '!=', $user->getKey())
            ->where('expira_en', '>', now())
            ->count();
    }

    public function photo(Request $request, FotoEmpleado $photos)
    {
        $record = $request->user();
        abort_if($record->must_change_password, 403);

        return $photos->respuesta($record->datos->empleado?->foto_path);
    }
}
