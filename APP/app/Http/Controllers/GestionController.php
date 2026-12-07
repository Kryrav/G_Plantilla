<?php

namespace App\Http\Controllers;

use App\Services\AccesoUsuario;
use App\Services\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class GestionController extends Controller
{
    public function save(Request $request)
    {
        Gate::authorize('module', ['gestiones', 'w']);
        abort_unless(app(AccesoUsuario::class)->alcance($request->user(), 'gestiones', 'w') === 'global', 403);
        $data = $request->validate(['gestion' => 'required|integer|min:2000|max:2200', 'fecha_inicio' => 'required|date', 'fecha_fin' => 'required|date|after_or_equal:fecha_inicio']);
        DB::transaction(function () use ($data) {
            DB::table('gestion')->insertOrIgnore($data);
            foreach (DB::table('sucursal')->where('activo', true)->pluck('id') as $branch) {
                DB::table('gestion_sucursal')->insertOrIgnore(['id_sucursal' => $branch, 'gestion' => $data['gestion']]);
                DB::table('correlativo')->insertOrIgnore(['id_sucursal' => $branch, 'gestion' => $data['gestion'], 'clave' => 'PRUEBA_ADMINISTRATIVA', 'ultimo' => 0]);
            }
            app(Auditoria::class)->registrar('gestion.habilitar', 'gestion:'.$data['gestion'], $data);
        });

        return back()->with('status', 'Gestión habilitada en las sucursales activas.')->with('status_type', 'success');
    }

    public function close(Request $request)
    {
        Gate::authorize('module', ['gestiones', 'u']);
        $data = $request->validate(['gestion' => 'required|integer', 'id_sucursal' => 'required|integer', 'cerrada' => 'required|boolean']);
        abort_unless(app(AccesoUsuario::class)->alcance($request->user(), 'gestiones', 'u') !== 'propio' && app(AccesoUsuario::class)->permite($request->user(), 'gestiones', 'u', (int) $data['id_sucursal']), 403);
        DB::transaction(function () use ($data) {
            $query = DB::table('gestion_sucursal')->where('gestion', $data['gestion'])->where('id_sucursal', $data['id_sucursal']);
            abort_unless($query->lockForUpdate()->exists(), 404);
            $query->update(['cerrada' => $data['cerrada'], 'cerrada_en' => $data['cerrada'] ? now() : null, 'cerrada_por' => $data['cerrada'] ? auth()->id() : null]);
            app(Auditoria::class)->registrar('gestion.cambiar_estado', 'gestion:'.$data['gestion'], $data, (int) $data['id_sucursal']);
        });

        return back()->with('status', 'Estado administrativo actualizado.')->with('status_type', 'success');
    }
}
