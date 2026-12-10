<?php

namespace App\Http\Controllers;

use App\Models\Autorizacion;
use App\Models\Institucion;
use App\Models\Parametro;
use App\Models\UsuarioInterno;
use App\Services\AccesoUsuario;
use App\Services\Auditoria;
use App\Services\Parametros;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ParametrosController extends Controller
{
    public function index(Request $request, Parametros $parameters, AccesoUsuario $access)
    {
        Gate::authorize('module', ['parametros']);
        $global = $access->alcance($request->user(), 'parametros') === 'global';
        $records = Parametro::whereIn('clave', array_keys(config('plantilla.parameters')))
            ->when(! $global, fn ($q) => $q->where(fn ($q) => $q->whereNull('id_sucursal')->orWhere('id_sucursal', session('sucursal_id'))))
            ->orderBy('clave')->get();

        $commercialTheme = $parameters->valor('interfaz.tema_comercial');
        $canChangeCommercialTheme = $access->alcance($request->user(), 'parametros', 'u') === 'global';
        $commercialModules = $canChangeCommercialTheme ? array_filter(
            config('plantilla.modules'),
            fn ($definition, $code) => ($definition['consulta'] ?? false) && Gate::allows('module', [$code]),
            ARRAY_FILTER_USE_BOTH,
        ) : [];

        return view('panel.parameters', compact('records', 'global', 'commercialTheme', 'canChangeCommercialTheme', 'commercialModules'));
    }

    public function save(Request $request)
    {
        $data = $request->validate(['clave' => 'required|string|max:100', 'valor' => 'required|string|max:500', 'id_sucursal' => 'nullable|integer|exists:sucursal,id', 'motivo' => 'nullable|string|max:255']);
        $def = config('plantilla.parameters')[$data['clave']] ?? null;
        abort_unless($def, 422);
        $branch = isset($data['id_sucursal']) ? (int) $data['id_sucursal'] : null;
        $access = app(AccesoUsuario::class);
        abort_unless($access->alcance($request->user(), 'parametros', 'u') !== 'propio' && $access->permite($request->user(), 'parametros', 'u', $branch), 403);
        abort_if(! $branch && $access->alcance($request->user(), 'parametros', 'u') !== 'global', 403);
        abort_if($branch && ! $def['override'], 422, 'Este parámetro no admite valores por sucursal.');
        $value = app(Parametros::class)->validar($data['clave'], $data['valor']);
        DB::transaction(function () use ($data, $def, $branch, $value, $request) {
            $record = Parametro::where('clave', $data['clave'])->where('id_sucursal', $branch)->lockForUpdate()->first();
            if ($def['protected']) {
                abort_unless($record, 422);
                $request->validate(['motivo' => 'required|string|min:8|max:255']);
                $payload = ['id_config' => $record->getKey(), 'version' => $record->version, 'valor' => $value];
                Autorizacion::create(['id_sucursal' => null, 'solicitante' => $request->user()->getKey(), 'accion' => 'configuration.update', 'documento' => 'configuracion:'.$record->getKey(), 'motivo' => $data['motivo'], 'payload' => $payload, 'huella' => hash('sha256', json_encode(Arr::sortRecursive($payload), JSON_THROW_ON_ERROR)), 'expira_en' => now()->addDay()]);
                app(Auditoria::class)->registrar('parametro.solicitar_cambio', 'configuracion:'.$record->getKey(), $payload);

                return;
            }
            $before = $record?->toArray();
            $record ??= new Parametro(['id_institucion' => Institucion::firstOrFail()->getKey(), 'id_sucursal' => $branch, 'clave' => $data['clave'], 'grupo' => explode('.', $data['clave'])[0], 'tipo_dato' => $def['tipo'], 'permite_sobrescritura' => $def['override'], 'protegido' => false]);
            $record->valor = $value;
            $record->version = ($record->version ?? 0) + 1;
            $record->save();
            app(Auditoria::class)->registrar('parametro.actualizar', 'configuracion:'.$record->getKey(), ['antes' => $before, 'despues' => $record->toArray()], $branch);
        });

        return back()->with('status', $def['protected'] ? 'Solicitud registrada. Otro administrador debe aprobarla.' : 'Parámetro guardado.')
            ->with('status_type', $def['protected'] ? 'info' : 'success');
    }

    public function approvals(Request $request)
    {
        Gate::authorize('module', ['autorizaciones']);
        $query = Autorizacion::query();
        if (app(AccesoUsuario::class)->alcance($request->user(), 'autorizaciones') !== 'global') {
            $query->where('solicitante', $request->user()->getKey());
        }

        return view('panel.approvals', ['records' => $query->latest('id')->paginate(15)]);
    }

    public function approve(Request $request, int $id)
    {
        Gate::authorize('module', ['autorizaciones', 'u']);
        abort_unless(app(AccesoUsuario::class)->capacidad($request->user(), 'configuration.approve'), 403);
        $request->validate(['decision' => 'required|in:aprobar,rechazar']);
        DB::transaction(function () use ($request, $id) {
            $approval = Autorizacion::lockForUpdate()->findOrFail($id);
            abort_if($approval->solicitante === $request->user()->getKey(), 403, 'No puedes aprobar tu propia solicitud.');
            if ($approval->estado === 'ejecutada' && $request->input('decision') === 'aprobar') {
                return;
            }
            abort_unless($approval->estado === 'solicitada' && $approval->expira_en->isFuture() && $approval->accion === 'configuration.update', 422, 'Solicitud vencida o ya resuelta.');
            abort_unless(app(AccesoUsuario::class)->alcance(UsuarioInterno::findOrFail($approval->solicitante), 'parametros', 'u') === 'global', 422, 'El solicitante ya no tiene autorización.');
            $payload = $approval->payload;
            abort_unless(hash_equals($approval->huella, hash('sha256', json_encode(Arr::sortRecursive($payload), JSON_THROW_ON_ERROR))), 422);
            $record = Parametro::lockForUpdate()->findOrFail($payload['id_config']);
            abort_unless($record->version === $payload['version'] && $record->id_sucursal === null, 422, 'El parámetro cambió. Es necesaria otra solicitud.');
            $before = $record->toArray();
            if ($request->input('decision') === 'aprobar') {
                $value = app(Parametros::class)->validar($record->clave, is_bool($payload['valor']) ? ($payload['valor'] ? 'true' : 'false') : (string) $payload['valor']);
                $record->update(['valor' => $value, 'version' => $record->version + 1]);
                $approval->ejecutor = $request->user()->getKey();
                $approval->fecha_ejecucion = now();
                $approval->resultado = ['id_config' => $record->getKey(), 'version' => $record->version];
            }
            $approval->aprobador = $request->user()->getKey();
            $approval->fecha_aprobacion = now();
            $approval->estado = $request->input('decision') === 'aprobar' ? 'ejecutada' : 'rechazada';
            $approval->save();
            DB::table('operacion_idempotente')->insert(['id_usuario' => $request->user()->getKey(), 'id_sucursal' => null, 'operacion' => 'configuration.update', 'clave' => 'autorizacion:'.$id, 'huella' => $approval->huella, 'resultado' => json_encode(['estado' => $approval->estado]), 'fecha' => now()]);
            app(Auditoria::class)->registrar('autorizacion.'.$approval->estado, 'autorizacion:'.$id, ['antes' => $before, 'despues' => $record->toArray()]);
        });

        return back()->with('status', 'Solicitud procesada.')->with('status_type', 'success');
    }
}
