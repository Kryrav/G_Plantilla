<?php

namespace App\Http\Controllers;

use App\Models\Institucion;
use App\Models\MenuItem;
use App\Models\Persona;
use App\Models\Sucursal;
use App\Services\AccesoUsuario;
use App\Services\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PanelController extends Controller
{
    public function dashboard(Request $request)
    {
        Gate::authorize('module', ['dashboard']);
        $access = app(AccesoUsuario::class);
        $dashboardScope = $access->alcance($request->user(), 'dashboard');
        $global = $dashboardScope === 'global';
        $branches = Sucursal::query()->when(! $global, fn ($q) => $q->where('id', session('sucursal_id')))->get();
        $users = Persona::where('status', 1)->when(! $global, fn ($q) => $q->whereHas('sucursales', fn ($q) => $q->where('sucursal.id', session('sucursal_id'))->where('persona_sucursal.activo', true)))->count();
        if ($dashboardScope === 'propio') {
            $users = 1;
        }
        $events = collect();
        if ($access->alcance($request->user(), 'auditoria')) {
            $auditScope = $access->alcance($request->user(), 'auditoria');
            $events = DB::table('auditoria_operacion')->when($auditScope !== 'global', fn ($q) => $q->where('id_sucursal', session('sucursal_id')))
                ->when($auditScope === 'propio', fn ($q) => $q->where('id_usuario', $request->user()->getKey()))->latest('id')->limit(5)->get();
        }

        return view('panel.dashboard', compact('branches', 'users', 'events', 'global'));
    }

    public function resource(Request $request, string $module)
    {
        Gate::authorize('module', [$module]);
        $meta = config('recursos.'.$module);
        abort_unless($meta, 404);
        $scope = app(AccesoUsuario::class)->alcance($request->user(), $module);
        abort_if(in_array($module, ['institucion', 'contactos']) && $scope !== 'global', 403);
        $query = $meta['model']::query();
        if ($scope !== 'global') {
            abort_unless(session('sucursal_id'), 403);
            $query->where($module === 'sucursales' ? 'id' : 'id_sucursal', session('sucursal_id'));
        }
        if ($request->filled('q')) {
            $query->where('nombre', 'like', '%'.$request->string('q').'%');
        }
        $records = $query->orderBy((new $meta['model'])->getKeyName())->paginate(15)->withQueryString();

        return view('panel.resources', compact('module', 'meta', 'records'));
    }

    public function form(Request $request, string $module, ?int $id = null)
    {
        $meta = config('recursos.'.$module);
        abort_unless($meta, 404);
        $record = $id ? $meta['model']::findOrFail($id) : new $meta['model'];
        if ($id) {
            Gate::authorize('update', $record);
        } else {
            Gate::authorize('module', [$module, 'w']);
            abort_unless($meta['create'] && app(AccesoUsuario::class)->alcance($request->user(), $module, 'w') === 'global', 403);
        }

        return view('panel.form', compact('module', 'meta', 'record'));
    }

    public function save(Request $request, string $module, ?int $id = null)
    {
        $meta = config('recursos.'.$module);
        abort_unless($meta, 404);
        $record = $id ? $meta['model']::findOrFail($id) : new $meta['model'];
        $scope = app(AccesoUsuario::class)->alcance($request->user(), $module, $id ? 'u' : 'w');
        if ($id) {
            Gate::authorize('update', $record);
        } else {
            abort_unless($meta['create'] && $scope === 'global', 403);
        }
        $rules = array_map(fn ($f) => explode('|', $f[1]), $meta['fields']);
        if (isset($rules['codigo'])) {
            $unique = Rule::unique($record->getTable(), 'codigo')->ignore($id, $record->getKeyName());
            if ($module === 'sucursales') {
                $unique->where('id_institucion', Institucion::firstOrFail()->getKey());
            } elseif ($module === 'terminales') {
                $unique->where('id_sucursal', $request->input('id_sucursal'));
            }
            $rules['codigo'][] = $unique;
        }
        if ($module === 'terminales') {
            $rules['nombre'][] = Rule::unique('terminal', 'nombre')->where('id_sucursal', $request->input('id_sucursal'))->ignore($id);
        }
        $data = $request->validate($rules);
        if ($module === 'terminales') {
            abort_unless(app(AccesoUsuario::class)->permite($request->user(), $module, $id ? 'u' : 'w', (int) $data['id_sucursal']), 403);
        }
        if ($id && isset($data['activo']) && ! $data['activo'] && $record->activo) {
            Gate::authorize('module', [$module, 'd']);
        }
        DB::transaction(function () use ($record, $data, $module, $request, $id) {
            $before = $record->toArray();
            $record->fill($data);
            if (in_array($module, ['sucursales', 'contactos']) && ! $id) {
                $record->id_institucion = Institucion::firstOrFail()->getKey();
            }
            $record->save();
            if ($module === 'sucursales' && ! $id) {
                $request->user()->sucursales()->syncWithoutDetaching([$record->getKey() => ['activo' => true]]);
                $request->user()->increment('auth_version');
            }
            app(Auditoria::class)->registrar($module.($id ? '.actualizar' : '.crear'), $record->getTable().':'.$record->getKey(), ['antes' => $before, 'despues' => $record->toArray()], $module === 'sucursales' ? $record->getKey() : $record->id_sucursal);
        });

        return redirect()->route($module.'.index')->with('status', 'Cambios guardados correctamente.')->with('status_type', 'success');
    }

    public function listing(Request $request, string $module)
    {
        Gate::authorize('module', [$module]);
        $scope = app(AccesoUsuario::class)->alcance($request->user(), $module);
        if (in_array($module, ['usuarios', 'roles', 'modulos', 'menu', 'sesiones', 'accesos']) && $scope !== 'global') {
            abort(403);
        }
        [$table, $columns, $order] = match ($module) {
            'usuarios' => ['persona', ['usuario' => 'Usuario', 'nombre' => 'Nombre', 'apellido' => 'Apellido', 'email' => 'Correo', 'status' => 'Estado'], 'id_persona'],
            'roles' => ['rol', ['nombrerol' => 'Rol', 'codigo' => 'Código', 'descripcion' => 'Descripción', 'status' => 'Estado'], 'idrol'],
            'modulos' => ['modulo', ['codigo' => 'Código', 'titulo' => 'Módulo', 'capacidad_base' => 'Capacidad', 'ruta_nombre' => 'Ruta', 'status' => 'Estado'], 'idmodulo'],
            'menu' => ['menu_item', ['titulo' => 'Opción', 'ruta_nombre' => 'Ruta', 'parent_id' => 'Grupo', 'orden' => 'Orden', 'visible' => 'Visible'], 'idmenu_item'],
            'sesiones' => ['sessions', ['user_id' => 'Usuario', 'ip_address' => 'IP', 'last_activity' => 'Última actividad'], 'last_activity'],
            'accesos' => ['login_intentos', ['usuario' => 'Usuario', 'exitoso' => 'Éxito', 'ip_address' => 'IP', 'fecha_intento' => 'Fecha'], 'id_intento'],
            'auditoria' => ['auditoria_operacion', ['operacion' => 'Operación', 'referencia' => 'Referencia', 'id_usuario' => 'Usuario', 'id_sucursal' => 'Sucursal', 'ip_address' => 'IP', 'fecha' => 'Fecha'], 'id'],
            'gestiones' => ['gestion_sucursal', ['gestion' => 'Gestión', 'id_sucursal' => 'Sucursal', 'cerrada' => 'Cerrada', 'cerrada_en' => 'Fecha de cierre'], 'gestion'],
            default => abort(404),
        };
        $query = DB::table($table);
        if ($scope !== 'global') {
            abort_unless(session('sucursal_id'), 403);
            $query->where('id_sucursal', session('sucursal_id'));
            if ($scope === 'propio') {
                abort_unless($module === 'auditoria', 403);
                $query->where('id_usuario', $request->user()->getKey());
            }
        }
        if ($module === 'auditoria') {
            foreach (['id_usuario', 'id_sucursal'] as $filter) {
                if ($request->filled($filter)) {
                    $request->validate([$filter => 'integer|min:1']);
                    $query->where($filter, $request->input($filter));
                }
            }
            foreach (['operacion', 'referencia'] as $filter) {
                if ($request->filled($filter)) {
                    $query->where($filter, 'like', '%'.$request->string($filter)->limit(100).'%');
                }
            }
            if ($request->filled('desde')) {
                $request->validate(['desde' => 'date']);
                $query->whereDate('fecha', '>=', $request->input('desde'));
            }
            if ($request->filled('hasta')) {
                $request->validate(['hasta' => 'date']);
                $query->whereDate('fecha', '<=', $request->input('hasta'));
            }
        }
        $records = $query->orderByDesc($order)->paginate(20)->withQueryString();

        return view('panel.listing', compact('module', 'columns', 'records'));
    }

    public function switchBranch(Request $request)
    {
        $data = $request->validate(['sucursal_id' => 'required|integer']);
        abort_unless(app(AccesoUsuario::class)->pertenece($request->user(), (int) $data['sucursal_id']), 403);
        $request->session()->put('sucursal_id', (int) $data['sucursal_id']);
        app(Auditoria::class)->registrar('contexto.cambiar_sucursal', 'sucursal:'.$data['sucursal_id'], [], (int) $data['sucursal_id']);

        return redirect()->route('dashboard.index');
    }

    public function revoke(Request $request, string $id)
    {
        Gate::authorize('module', ['sesiones', 'u']);
        abort_unless(app(AccesoUsuario::class)->alcance($request->user(), 'sesiones', 'u') === 'global', 403);
        DB::transaction(function () use ($id) {
            $session = DB::table('sessions')->where('id', $id)->first();
            abort_unless($session, 404);
            DB::table('sessions')->where('id', $id)->delete();
            app(Auditoria::class)->registrar('sesion.revocar', 'persona:'.$session->user_id);
        });
        if ($id === $request->session()->getId()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Tu sesión se cerró correctamente.')->with('status_type', 'success');
        }

        return back()->with('status', 'Sesión revocada.')->with('status_type', 'success');
    }

    public function menu(Request $request, int $id)
    {
        Gate::authorize('module', ['menu', 'u']);
        abort_unless(app(AccesoUsuario::class)->alcance($request->user(), 'menu', 'u') === 'global', 403);
        $record = MenuItem::findOrFail($id);
        $data = $request->validate(['titulo' => 'required|string|max:100', 'orden' => 'required|integer|min:0|max:9999', 'visible' => 'required|boolean', 'parent_id' => 'nullable|integer|exists:menu_item,idmenu_item']);
        if ($data['parent_id']) {
            $parent = MenuItem::findOrFail($data['parent_id']);
            abort_if($parent->parent_id || $parent->getKey() === $record->getKey() || MenuItem::where('parent_id', $record->getKey())->exists(), 422, 'Solo se permiten grupos y opciones, sin ciclos.');
        }
        DB::transaction(function () use ($record, $data) {
            $before = $record->toArray();
            $record->update($data);
            app(Auditoria::class)->registrar('menu.actualizar', 'menu_item:'.$record->getKey(), ['antes' => $before, 'despues' => $record->toArray()]);
        });

        return back()->with('status', 'Navegación actualizada.')->with('status_type', 'success');
    }
}
