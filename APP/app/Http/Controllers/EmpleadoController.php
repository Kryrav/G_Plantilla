<?php

namespace App\Http\Controllers;

use App\Models\Empleado;
use App\Models\PersonaDatos;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use App\Services\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmpleadoController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('module', ['empleados']);
        $search = mb_substr(trim($request->string('q')->value()), 0, 100);
        $state = $request->string('estado')->value();
        $states = ['activo' => 'Activo', 'baja' => 'Baja', 'por_confirmar' => 'Por confirmar'];
        $query = Empleado::with(['datos.cuenta', 'sucursalLaboral']);
        if ($search !== '') {
            $pattern = '%'.$search.'%';
            $query->where(fn ($rows) => $rows->whereAny(['codigo_empleado', 'cargo'], 'like', $pattern)
                ->orWhereHas('datos', fn ($data) => $data->whereAny(['nombre', 'apellido', 'numero_documento'], 'like', $pattern)));
        }
        if (isset($states[$state])) {
            $query->where('estado_laboral', $state);
        }
        $employees = $query->latest('id')->paginate(20)->withQueryString();

        return view('empleados.index', compact('employees', 'search', 'state', 'states'));
    }

    public function create(Request $request)
    {
        Gate::authorize('module', ['empleados', 'w']);
        $identity = $request->integer('persona') ?: (int) old('id_persona_datos');
        $data = $identity ? PersonaDatos::whereDoesntHave('empleado')->findOrFail($identity) : new PersonaDatos;
        $search = mb_substr(trim($request->string('buscar_persona')->value()), 0, 100);
        $matches = $search === '' ? collect() : PersonaDatos::whereDoesntHave('empleado')
            ->whereAny(['nombre', 'apellido', 'numero_documento'], 'like', '%'.$search.'%')->orderBy('nombre')->limit(15)->get();
        $branches = $this->branches();

        return view('empleados.form', ['employee' => new Empleado, 'data' => $data, 'search' => $search, 'matches' => $matches, 'branches' => $branches]);
    }

    public function edit(Empleado $empleado)
    {
        Gate::authorize('module', ['empleados', 'u']);

        return view('empleados.form', ['employee' => $empleado, 'data' => $empleado->datos, 'branches' => $this->branches()]);
    }

    public function show(Empleado $empleado)
    {
        Gate::authorize('module', ['empleados']);
        $empleado->load('datos.cuenta.rol', 'sucursalLaboral');
        $history = DB::table('auditoria_operacion as audit')
            ->leftJoin('usuario_interno as account', 'account.id_persona', '=', 'audit.id_usuario')
            ->where('audit.referencia', 'empleado:'.$empleado->id)
            ->whereIn('audit.operacion', ['empleado.crear', 'empleado.actualizar', 'empleado.baja', 'empleado.reingreso',
                'empleado.foto.cargada', 'empleado.foto.reemplazada', 'empleado.foto.retirada'])
            ->latest('audit.id')->limit(20)->get(['audit.operacion', 'audit.fecha', 'account.usuario']);

        return view('empleados.show', ['employee' => $empleado, 'data' => $empleado->datos, 'account' => $empleado->datos->cuenta, 'history' => $history]);
    }

    public function store(Request $request)
    {
        Gate::authorize('module', ['empleados', 'w']);

        return $this->save($request, new Empleado);
    }

    public function update(Request $request, Empleado $empleado)
    {
        Gate::authorize('module', ['empleados', 'u']);

        return $this->save($request, $empleado);
    }

    private function save(Request $request, Empleado $employee)
    {
        $existingIdentity = ! $employee->exists && $request->filled('id_persona_datos');
        $document = Rule::unique('persona', 'numero_documento')->where('tipo_documento', $request->input('tipo_documento'))
            ->ignore($employee->id_persona_datos);
        $data = $request->validate([
            'id_persona_datos' => [$employee->exists ? 'prohibited' : 'nullable', 'integer', 'exists:persona,id'],
            'nombre' => [$existingIdentity ? 'prohibited' : 'required', 'string', 'max:80'],
            'apellido' => [$existingIdentity ? 'prohibited' : 'required', 'string', 'max:100'],
            'tipo_documento' => [$existingIdentity ? 'prohibited' : 'nullable', 'required_with:numero_documento', Rule::in(['CI', 'PASAPORTE', 'OTRO'])],
            'numero_documento' => [$existingIdentity ? 'prohibited' : 'nullable', 'required_with:tipo_documento', 'string', 'max:30', $document],
            'correo_contacto' => [$existingIdentity ? 'prohibited' : 'nullable', 'email', 'max:255'],
            'celular' => [$existingIdentity ? 'prohibited' : 'nullable', 'string', 'max:30'],
            'codigo_empleado' => ['required', 'alpha_dash:ascii', 'max:40', Rule::unique('empleado')->ignore($employee->getKey())],
            'cargo' => 'required|string|max:100',
            'id_sucursal_laboral' => ['required', 'integer', Rule::exists('sucursal', 'id')->where('activo', true)],
            'fecha_ingreso' => 'required|date_format:Y-m-d|before_or_equal:today',
        ]);

        $employee = DB::transaction(function () use ($data, $employee) {
            if ($employee->exists) {
                $employee = Empleado::lockForUpdate()->findOrFail($employee->getKey());
            }
            $identityId = $employee->id_persona_datos ?? $data['id_persona_datos'] ?? null;
            $identity = $identityId ? PersonaDatos::lockForUpdate()->findOrFail($identityId) : new PersonaDatos;
            if (! $employee->exists && $identity->exists && $identity->empleado()->exists()) {
                throw ValidationException::withMessages(['id_persona_datos' => 'La persona ya tiene una ficha laboral.']);
            }
            if ($employee->fecha_baja && $data['fecha_ingreso'] > $employee->fecha_baja->toDateString()) {
                throw ValidationException::withMessages(['fecha_ingreso' => 'La fecha de ingreso debe ser anterior o igual a la baja.']);
            }
            $identity->fill(Arr::only($data, ['nombre', 'apellido', 'tipo_documento', 'numero_documento', 'correo_contacto', 'celular']));
            $personalChanges = array_keys($identity->getDirty());
            $identity->save();
            $employee->datos()->associate($identity);
            $employee->fill(Arr::only($data, ['codigo_empleado', 'cargo', 'id_sucursal_laboral', 'fecha_ingreso']));
            if (! $employee->exists || $employee->estado_laboral === 'por_confirmar') {
                $employee->estado_laboral = 'activo';
            }
            $operation = $employee->exists ? 'empleado.actualizar' : 'empleado.crear';
            $laborChanges = array_keys($employee->getDirty());
            $employee->save();
            app(Auditoria::class)->registrar($operation, 'empleado:'.$employee->id, [
                'campos_personales' => $personalChanges, 'campos_laborales' => $laborChanges,
            ], $employee->id_sucursal_laboral);

            return $employee;
        });

        return redirect()->route('empleados.show', $employee)->with('status', 'Ficha de empleado guardada.')->with('status_type', 'success');
    }

    public function close(Request $request, Empleado $empleado)
    {
        Gate::authorize('module', ['empleados', 'd']);
        $data = $request->validate(['fecha_baja' => 'required|date_format:Y-m-d|before_or_equal:today', 'motivo_baja' => 'required|string|max:255']);
        DB::transaction(function () use ($request, $empleado, $data) {
            // Mismo orden que el guardado de accesos para serializar bajas y reactivaciones.
            Rol::query()->lockForUpdate()->get();
            $employee = Empleado::lockForUpdate()->findOrFail($empleado->id);
            if ($employee->estado_laboral !== 'activo' || $data['fecha_baja'] < $employee->fecha_ingreso?->toDateString()) {
                throw ValidationException::withMessages(['fecha_baja' => 'La baja requiere una ficha activa y una fecha igual o posterior al ingreso.']);
            }
            $account = $employee->datos->cuenta()->lockForUpdate()->first();
            if ($account && $account->status !== 0) {
                Gate::authorize('module', ['usuarios', 'd']);
                abort_if((int) $account->getKey() === (int) $request->user()->getKey(), 403, 'Otra persona autorizada debe registrar tu baja.');
                if ($account->status === 1 && $account->rol->codigo === 'administrador'
                    && ! UsuarioInterno::where('id_rol', $account->id_rol)->where('status', 1)->whereKeyNot($account->getKey())->exists()) {
                    throw ValidationException::withMessages(['fecha_baja' => 'Debe permanecer un administrador activo.']);
                }
                $account->update(['status' => 0, 'remember_token' => null, 'auth_version' => $account->auth_version + 1]);
                DB::table('sessions')->where('user_id', $account->getKey())->delete();
            }
            $employee->update($data + ['estado_laboral' => 'baja']);
            app(Auditoria::class)->registrar('empleado.baja', 'empleado:'.$employee->id, [
                'fecha_baja' => $data['fecha_baja'], 'motivo_baja' => $data['motivo_baja'],
                'id_usuario_interno' => $account?->getKey(),
            ], $employee->id_sucursal_laboral);
        });

        return back()->with('status', 'Baja registrada. Se cerró el acceso asociado, si existía.')->with('status_type', 'success');
    }

    public function reopen(Empleado $empleado)
    {
        Gate::authorize('module', ['empleados', 'u']);
        DB::transaction(function () use ($empleado) {
            $employee = Empleado::lockForUpdate()->findOrFail($empleado->id);
            if ($employee->estado_laboral !== 'baja' || ! $employee->sucursalLaboral?->activo) {
                throw ValidationException::withMessages(['estado_laboral' => 'El reingreso requiere una ficha de baja y una sucursal laboral activa.']);
            }
            $employee->update(['estado_laboral' => 'activo', 'fecha_baja' => null, 'motivo_baja' => null]);
            app(Auditoria::class)->registrar('empleado.reingreso', 'empleado:'.$employee->id, [], $employee->id_sucursal_laboral);
        });

        return back()->with('status', 'Reingreso registrado. Revisa el acceso en Usuarios.')->with('status_type', 'success');
    }

    private function branches()
    {
        return Sucursal::where('activo', true)->orderBy('nombre')->get();
    }
}
