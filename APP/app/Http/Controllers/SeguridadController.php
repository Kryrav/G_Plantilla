<?php

namespace App\Http\Controllers;

use App\Models\Modulo;
use App\Models\Persona;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\Terminal;
use App\Services\AccesoUsuario;
use App\Services\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class SeguridadController extends Controller
{
    private function authorizeGlobal(Request $request, string $module, string $flag): void
    {
        Gate::authorize('module', [$module, $flag]);
        abort_unless(app(AccesoUsuario::class)->alcance($request->user(), $module, $flag) === 'global', 403);
    }

    public function listing(Request $request, string $module)
    {
        $this->authorizeGlobal($request, $module, 'r');
        $isUsers = $module === 'usuarios';
        $states = $isUsers ? [1 => 'Activo', 2 => 'Pendiente', 0 => 'Inactivo'] : [1 => 'Activo', 0 => 'Inactivo'];
        $query = $isUsers ? Persona::with(['rol', 'sucursalPredeterminada']) : Rol::query();
        $counts = (clone $query)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $search = $request->query('q');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $state = $request->query('estado');
        $state = is_string($state) && array_key_exists($state, $states) ? $state : '';

        if ($search !== '') {
            $columns = $isUsers ? ['nombre', 'apellido', 'usuario', 'email'] : ['nombrerol', 'codigo', 'descripcion'];
            $query->whereAny($columns, 'like', '%'.$search.'%');
        }
        if ($state !== '') {
            $query->where('status', (int) $state);
        }
        $records = $query->latest($isUsers ? 'id_persona' : 'idrol')->paginate(20)->appends(['q' => $search, 'estado' => $state]);

        return view('panel.security-list', compact('module', 'isUsers', 'states', 'counts', 'search', 'state', 'records'));
    }

    public function userForm(Request $request, ?int $id = null)
    {
        $this->authorizeGlobal($request, 'usuarios', $id ? 'u' : 'w');
        $record = $id ? Persona::findOrFail($id) : new Persona;
        $roles = Rol::where('status', true)->orderBy('nombrerol')->get();
        $branches = Sucursal::where('activo', true)->orderBy('nombre')->get();
        $terminals = Terminal::where('activo', true)->whereIn('id_sucursal', $branches->modelKeys())->orderBy('nombre')->get()->groupBy('id_sucursal');
        $assignedBranches = $id ? $record->sucursales()->wherePivot('activo', true)->pluck('sucursal.id')->all() : [];
        $assignedTerminals = $id ? DB::table('terminal_usuario')->where('id_usuario', $id)->pluck('id_terminal')->all() : [];

        return view('panel.user', compact('record', 'roles', 'branches', 'terminals', 'assignedBranches', 'assignedTerminals'));
    }

    public function userSave(Request $request, ?int $id = null)
    {
        $this->authorizeGlobal($request, 'usuarios', $id ? 'u' : 'w');
        $data = $request->validate([
            'nombre' => 'required|string|max:80', 'apellido' => 'required|string|max:100',
            'usuario' => ['required', 'alpha_dash:ascii', 'lowercase', 'max:50', Rule::unique('persona')->ignore($id, 'id_persona')],
            'email' => ['required', 'email', 'max:255', Rule::unique('persona')->ignore($id, 'id_persona')],
            'id_rol' => ['required', Rule::exists('rol', 'idrol')->where('status', true)],
            'status' => ['required', Rule::in([0, 1, 2])],
            'password' => [$id ? 'nullable' : 'required', Password::min(12)->letters()->numbers()->mixedCase()],
            'sucursales' => 'required|array|min:1', 'sucursales.*' => ['integer', Rule::exists('sucursal', 'id')->where('activo', true)],
            'id_sucursal_default' => 'required|integer', 'terminales' => 'nullable|array',
            'terminales.*' => ['integer', Rule::exists('terminal', 'id')->where('activo', true)],
        ]);
        $branches = array_map('intval', $data['sucursales']);
        if (! in_array((int) $data['id_sucursal_default'], $branches, true)) {
            throw ValidationException::withMessages(['id_sucursal_default' => 'La sucursal predeterminada debe estar asignada.']);
        }
        $terminals = Terminal::whereIn('id', $data['terminales'] ?? [])->get();
        if ($terminals->contains(fn ($t) => ! in_array($t->id_sucursal, $branches, true))) {
            throw ValidationException::withMessages(['terminales' => 'La terminal debe pertenecer a una sucursal asignada.']);
        }
        DB::transaction(function () use ($request, $data, $branches, $terminals, $id) {
            Rol::query()->lockForUpdate()->get();
            $user = $id ? Persona::lockForUpdate()->findOrFail($id) : new Persona;
            if ($id && $id === (int) $request->user()->getKey()) {
                abort_if((int) $data['id_rol'] !== $user->id_rol || (int) $data['status'] !== $user->status, 403, 'No puedes modificar tus propios privilegios o estado.');
            }
            if ($id && (int) $data['status'] !== 1 && $user->status === 1) {
                Gate::authorize('module', ['usuarios', 'd']);
            }
            if ($id && $user->rol->codigo === 'administrador' && ((int) $data['id_rol'] !== $user->id_rol || (int) $data['status'] !== 1)) {
                abort_unless(Persona::where('id_rol', $user->id_rol)->where('status', 1)->whereKeyNot($id)->exists(), 422, 'Debe permanecer un administrador activo.');
            }
            $before = $user->toArray();
            $before['sucursales'] = $user->exists ? $user->sucursales()->wherePivot('activo', true)->pluck('sucursal.id')->all() : [];
            $before['terminales'] = $user->exists ? DB::table('terminal_usuario')->where('id_usuario', $user->getKey())->pluck('id_terminal')->all() : [];
            $values = collect($data)->except(['sucursales', 'terminales', 'password'])->all();
            if (! empty($data['password'])) {
                $values['password'] = $data['password'];
                $values['must_change_password'] = true;
            }
            $user->fill($values);
            $user->auth_version = ($user->auth_version ?? 0) + 1;
            $user->remember_token = null;
            $user->save();
            $user->sucursales()->sync(collect($branches)->mapWithKeys(fn ($b) => [$b => ['activo' => true]])->all());
            DB::table('terminal_usuario')->where('id_usuario', $user->getKey())->delete();
            foreach ($terminals as $terminal) {
                DB::table('terminal_usuario')->insert(['id_usuario' => $user->getKey(), 'id_terminal' => $terminal->id, 'created_at' => now(), 'updated_at' => now()]);
            }
            DB::table('sessions')->where('user_id', $user->getKey())->delete();
            app(Auditoria::class)->registrar('usuario.'.($id ? 'actualizar' : 'crear'), 'persona:'.$user->getKey(), ['antes' => $before, 'despues' => $user->toArray(), 'sucursales' => $branches, 'terminales' => $terminals->pluck('id')->all()]);
        });

        return redirect()->route('usuarios.index')->with('status', 'Usuario guardado. Se renovaron sus permisos y sesiones.')->with('status_type', 'success');
    }

    public function roleForm(Request $request, ?int $id = null)
    {
        $this->authorizeGlobal($request, 'roles', $id ? 'u' : 'w');
        $record = $id ? Rol::findOrFail($id) : new Rol;
        $catalog = config('plantilla.modules');
        $moduleGroups = Modulo::orderBy('idmodulo')->get()->groupBy(fn ($module) => $catalog[$module->codigo]['grupo'] ?? 'Otros módulos');
        $capabilities = DB::table('capacidad')->orderBy('descripcion')->get();
        $permissions = DB::table('permisos')->where('rolid', $id ?? 0)->get()->keyBy('moduloid');
        $scopes = DB::table('rol_capacidad')->where('id_rol', $id ?? 0)->pluck('alcance', 'capacidad');

        return view('panel.role', compact('record', 'moduleGroups', 'capabilities', 'permissions', 'scopes'));
    }

    public function roleSave(Request $request, ?int $id = null)
    {
        $this->authorizeGlobal($request, 'roles', $id ? 'u' : 'w');
        abort_if($id && $id === $request->user()->id_rol, 403, 'No puedes editar el rol que te concede acceso.');
        $data = $request->validate([
            'codigo' => ['required', 'alpha_dash:ascii', 'max:50', Rule::unique('rol')->ignore($id, 'idrol')],
            'nombrerol' => ['required', 'string', 'max:80', Rule::unique('rol')->ignore($id, 'idrol')],
            'descripcion' => 'nullable|string|max:1000', 'status' => 'required|boolean',
            'permisos' => 'nullable|array', 'permisos.*' => 'array:r,w,u,d', 'permisos.*.*' => 'boolean',
            'alcances' => 'nullable|array', 'alcances.*' => Rule::in(['', 'propio', 'sucursal', 'global']),
        ]);
        DB::transaction(function () use ($data, $id) {
            $role = $id ? Rol::lockForUpdate()->findOrFail($id) : new Rol;
            if ($role->codigo === 'administrador') {
                abort_if($data['codigo'] !== 'administrador' || ! $data['status'], 422, 'El rol administrador debe permanecer habilitado.');
                foreach (Modulo::whereIn('codigo', ['dashboard', 'usuarios', 'roles'])->get() as $core) {
                    foreach (['r', 'w', 'u', 'd'] as $flag) {
                        abort_unless($data['permisos'][$core->getKey()][$flag] ?? false, 422, 'El administrador debe conservar los permisos del núcleo de seguridad.');
                    }
                    abort_unless(($data['alcances'][$core->capacidad_base] ?? '') === 'global', 422, 'El administrador debe conservar alcance global en el núcleo.');
                }
            }
            if ($id && ! $data['status']) {
                Gate::authorize('module', ['roles', 'd']);
            }
            $role->fill(collect($data)->only(['codigo', 'nombrerol', 'descripcion', 'status'])->all());
            $role->version_permisos = ($role->version_permisos ?? 0) + 1;
            $role->save();
            DB::table('permisos')->where('rolid', $role->getKey())->delete();
            DB::table('rol_capacidad')->where('id_rol', $role->getKey())->delete();
            foreach (Modulo::all() as $module) {
                $flags = [];
                foreach (['r', 'w', 'u', 'd'] as $flag) {
                    $flags[$flag] = (bool) ($data['permisos'][$module->getKey()][$flag] ?? false);
                }
                DB::table('permisos')->insert(['rolid' => $role->getKey(), 'moduloid' => $module->getKey()] + $flags);
            }
            foreach (DB::table('capacidad')->pluck('codigo') as $capability) {
                $scope = $data['alcances'][$capability] ?? '';
                if ($scope !== '') {
                    DB::table('rol_capacidad')->insert(['id_rol' => $role->getKey(), 'capacidad' => $capability, 'alcance' => $scope]);
                }
            }
            app(Auditoria::class)->registrar('rol.actualizar_permisos', 'rol:'.$role->getKey(), $data);
        });

        return redirect()->route('roles.index')->with('status', 'Rol y matriz de permisos guardados.')->with('status_type', 'success');
    }

    public function profile(Request $request)
    {
        return view('panel.profile', [
            'record' => $request->user(),
            'sensitiveVerified' => time() - (int) $request->session()->get('auth.password_confirmed_at', 0) < config('auth.password_timeout', 10800),
        ]);
    }

    public function password(Request $request)
    {
        $data = $request->validate(['current_password' => 'required|current_password', 'password' => ['required', 'confirmed', 'different:current_password', Password::min(12)->letters()->numbers()->mixedCase()]]);
        DB::transaction(function () use ($request, $data) {
            $user = $request->user();
            $user->forceFill(['password' => $data['password'], 'must_change_password' => false, 'auth_version' => $user->auth_version + 1, 'remember_token' => null])->save();
            DB::table('sessions')->where('user_id', $user->getKey())->where('id', '!=', $request->session()->getId())->delete();
            $request->session()->put('auth_version', [$user->auth_version, $user->id_rol, $user->rol->version_permisos]);
            $request->session()->regenerate();
            app(Auditoria::class)->registrar('usuario.cambiar_password', 'persona:'.$user->getKey());
        });

        return redirect()->route('dashboard.index')->with('status', 'Contraseña actualizada.')->with('status_type', 'success');
    }
}
