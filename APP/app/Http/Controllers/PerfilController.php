<?php

namespace App\Http\Controllers;

use App\Models\Terminal;
use App\Services\FotoEmpleado;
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
        'empleado.crear' => 'Registraste una ficha laboral',
        'empleado.actualizar' => 'Actualizaste una ficha laboral',
        'empleado.baja' => 'Registraste una baja laboral',
        'empleado.reingreso' => 'Registraste un reingreso',
        'empleado.foto.cargada' => 'Agregaste una foto del personal',
        'empleado.foto.reemplazada' => 'Reemplazaste una foto del personal',
        'empleado.foto.retirada' => 'Retiraste una foto del personal',
    ];

    public function show(Request $request, FotoEmpleado $photos)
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
                ->get(['terminal.nombre', 'sucursal.nombre as sucursal']);

            $activity = DB::table('auditoria_operacion')
                ->where('id_usuario', $record->getKey())
                ->orderByDesc('fecha')->orderByDesc('id')
                ->simplePaginate(8, ['operacion', 'fecha'], 'actividad')
                ->fragment('actividad')
                ->through(fn ($event) => [
                    'label' => self::ACTIVIDAD[$event->operacion] ?? 'Registraste una operación',
                    'date' => Carbon::parse($event->fecha)->timezone($timezone),
                ]);

            $view += [
                'employee' => $employee,
                'photoUrl' => $employee && $photos->existe($employee->foto_path)
                    ? route('perfil.foto', ['v' => $employee->foto_version]) : null,
                'branches' => $branches,
                'branch' => $branch,
                'terminals' => $terminals,
                'activity' => $activity,
            ];
        }

        return response()->view('panel.profile', $view)->header('Cache-Control', 'private, no-store');
    }

    public function photo(Request $request, FotoEmpleado $photos)
    {
        $record = $request->user();
        abort_if($record->must_change_password, 403);

        return $photos->respuesta($record->datos->empleado?->foto_path);
    }
}
