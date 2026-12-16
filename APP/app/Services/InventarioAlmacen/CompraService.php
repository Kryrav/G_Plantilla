<?php

namespace App\Services\InventarioAlmacen;

use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use App\Services\Correlativos;
use Brick\Math\RoundingMode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompraService extends InventarioAlmacenBase
{
    public function listar(Sucursal $sucursal, array $filtros): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $q = DB::table('compra as c')
            ->join('proveedor as p', 'p.id_proveedor', '=', 'c.id_proveedor')
            ->leftJoin('usuario_interno as u', 'u.id_persona', '=', 'c.registrado_por')
            ->where('c.id_sucursal', $sucursal->id)
            ->select('c.*', 'p.razon_social as proveedor_actual', 'u.usuario as registrado_usuario');

        if (! empty($filtros['q'])) {
            $t = '%'.$filtros['q'].'%';
            $q->where(fn ($w) => $w->where('c.folio', 'like', $t)->orWhere('c.numero_documento', 'like', $t)->orWhere('p.razon_social', 'like', $t));
        }
        if (($filtros['solo_pendientes'] ?? '') === '1') {
            $q->whereIn('c.estado', ['registrada', 'parcial']);
        } elseif (! empty($filtros['estado'])) {
            $q->where('c.estado', $filtros['estado']);
        }
        return $q->orderByDesc('c.fecha_compra')->orderByDesc('c.id_compra')->paginate(20)->withQueryString();
    }

    public function obtener(Sucursal $sucursal, int $id): object
    {
        $compra = DB::table('compra as c')
            ->join('proveedor as p', 'p.id_proveedor', '=', 'c.id_proveedor')
            ->leftJoin('usuario_interno as u', 'u.id_persona', '=', 'c.registrado_por')
            ->where('c.id_sucursal', $sucursal->id)
            ->where('c.id_compra', $id)
            ->select('c.*', 'p.razon_social as proveedor_actual', 'p.ruc', 'u.usuario as registrado_usuario')
            ->first();
        if (! $compra) {
            abort(404);
        }
        return $compra;
    }

    public function detalles(int $compraId): Collection
    {
        return DB::table('detalle_compra')->where('id_compra', $compraId)->orderBy('id_detalle_compra')->get();
    }

    public function proveedoresActivos(): Collection
    {
        return DB::table('proveedor')->where('activo', 1)->whereNull('eliminado_en')->orderBy('razon_social')->get(['id_proveedor', 'razon_social', 'ruc']);
    }

    public function presentacionesActivas(): Collection
    {
        return DB::table('producto_presentacion as pp')
            ->join('producto as p', 'p.id_producto', '=', 'pp.id_producto')
            ->where('pp.activo', 1)->where('p.activo', 1)->whereNull('p.eliminado_en')
            ->orderBy('p.nombre')->orderBy('pp.nombre')
            ->get(['pp.id', 'pp.id_producto', 'pp.nombre as presentacion', 'pp.unidades_por_presentacion', 'p.nombre as producto', 'p.unidad_base', 'p.requiere_lote', 'p.requiere_vencimiento']);
    }

    public function crear(array $datos, Sucursal $sucursal, UsuarioInterno $actor): int
    {
        return $this->ejecutar(function () use ($datos, $sucursal, $actor) {
            return DB::transaction(function () use ($datos, $sucursal, $actor) {
                $fecha = $datos['fecha_compra'];
                $gestion = $this->bloquearGestion($sucursal, $fecha);
                $proveedor = DB::table('proveedor')->where('id_proveedor', $datos['id_proveedor'])->where('activo', 1)->whereNull('eliminado_en')->first();
                if (! $proveedor) {
                    $this->fallar('id_proveedor', 'Proveedor no válido o inactivo.');
                }

                $lineas = $this->prepararLineas($datos['lineas']);
                $total = '0.00';
                foreach ($lineas as $l) { $total = (string) $this->decimal($total)->plus($l['subtotal']); }
                $total = $this->dinero($total);

                $folio = $this->folioCompra($sucursal->id, $gestion);
                $id = DB::table('compra')->insertGetId([
                    'id_sucursal' => $sucursal->id,
                    'gestion' => $gestion,
                    'id_proveedor' => $proveedor->id_proveedor,
                    'registrado_por' => $actor->getKey(),
                    'folio' => $folio,
                    'numero_documento' => $datos['numero_documento'] ?? null,
                    'proveedor_nombre' => $proveedor->razon_social,
                    'fecha_compra' => $fecha.' 00:00:00',
                    'estado' => 'registrada',
                    'total_compra' => $total,
                    'observaciones' => $datos['observaciones'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($lineas as $l) {
                    DB::table('detalle_compra')->insert([
                        'id_compra' => $id,
                        'id_producto' => $l['id_producto'],
                        'id_producto_presentacion' => $l['id_producto_presentacion'],
                        'producto_nombre' => $l['producto_nombre'],
                        'presentacion_nombre' => $l['presentacion_nombre'],
                        'unidad_base' => $l['unidad_base'],
                        'cantidad_paquetes' => $l['cantidad_paquetes'],
                        'unidades_por_paquete' => $l['unidades_por_paquete'],
                        'costo_por_paquete' => $l['costo_por_paquete'],
                        'subtotal' => $l['subtotal'],
                    ]);
                }

                return $id;
            }, 3);
        });
    }

    public function actualizar(int $id, array $datos, Sucursal $sucursal, UsuarioInterno $actor): void
    {
        $this->ejecutar(function () use ($id, $datos, $sucursal) {
            DB::transaction(function () use ($id, $datos, $sucursal) {
                $compra = DB::table('compra')->where('id_compra', $id)->where('id_sucursal', $sucursal->id)->lockForUpdate()->first();
                if (! $compra) abort(404);
                if ($compra->estado !== 'registrada') {
                    $this->fallar('compra', 'Solo se puede editar una compra registrada sin recepción.');
                }
                $tieneRecepcion = DB::table('entrada_inventario')->where('id_compra', $id)->where('estado', 'registrada')->exists();
                if ($tieneRecepcion) {
                    $this->fallar('compra', 'La compra ya tiene recepciones registradas; no se puede editar.');
                }

                $fecha = $datos['fecha_compra'];
                $this->bloquearGestion($sucursal, $fecha);
                $proveedor = DB::table('proveedor')->where('id_proveedor', $datos['id_proveedor'])->where('activo', 1)->whereNull('eliminado_en')->first();
                if (! $proveedor) {
                    $this->fallar('id_proveedor', 'Proveedor no válido o inactivo.');
                }

                $lineas = $this->prepararLineas($datos['lineas']);
                $total = '0.00';
                foreach ($lineas as $l) { $total = (string) $this->decimal($total)->plus($l['subtotal']); }
                $total = $this->dinero($total);

                DB::table('compra')->where('id_compra', $id)->update([
                    'id_proveedor' => $proveedor->id_proveedor,
                    'proveedor_nombre' => $proveedor->razon_social,
                    'fecha_compra' => $fecha.' 00:00:00',
                    'numero_documento' => $datos['numero_documento'] ?? null,
                    'observaciones' => $datos['observaciones'] ?? null,
                    'total_compra' => $total,
                    'updated_at' => now(),
                ]);

                DB::table('detalle_compra')->where('id_compra', $id)->delete();
                foreach ($lineas as $l) {
                    DB::table('detalle_compra')->insert([
                        'id_compra' => $id,
                        'id_producto' => $l['id_producto'],
                        'id_producto_presentacion' => $l['id_producto_presentacion'],
                        'producto_nombre' => $l['producto_nombre'],
                        'presentacion_nombre' => $l['presentacion_nombre'],
                        'unidad_base' => $l['unidad_base'],
                        'cantidad_paquetes' => $l['cantidad_paquetes'],
                        'unidades_por_paquete' => $l['unidades_por_paquete'],
                        'costo_por_paquete' => $l['costo_por_paquete'],
                        'subtotal' => $l['subtotal'],
                    ]);
                }
            }, 3);
        });
    }

    public function anular(int $id, Sucursal $sucursal, UsuarioInterno $actor, string $motivo): void
    {
        $this->ejecutar(function () use ($id, $sucursal, $actor, $motivo) {
            DB::transaction(function () use ($id, $sucursal, $actor, $motivo) {
                $compra = DB::table('compra')->where('id_compra', $id)->where('id_sucursal', $sucursal->id)->lockForUpdate()->first();
                if (! $compra) abort(404);
                if ($compra->estado === 'anulada') {
                    $this->fallar('estado', 'La compra ya está anulada.');
                }
                $tieneRecepciones = DB::table('entrada_inventario')->where('id_compra', $id)->where('estado', 'registrada')->exists();
                if ($tieneRecepciones) {
                    $this->fallar('estado', 'Anula primero las recepciones aplicadas de la compra.');
                }
                DB::table('compra')->where('id_compra', $id)->update([
                    'estado' => 'anulada',
                    'anulado_en' => $this->ahora($sucursal),
                    'anulado_por' => $actor->getKey(),
                    'motivo_anulacion' => $motivo,
                    'updated_at' => now(),
                ]);
            }, 3);
        });
    }

    private function prepararLineas(array $lineas): array
    {
        $ids = collect($lineas)->pluck('id_producto_presentacion')->map(fn ($v) => (int) $v)->all();
        $presentaciones = DB::table('producto_presentacion as pp')
            ->join('producto as p', 'p.id_producto', '=', 'pp.id_producto')
            ->whereIn('pp.id', $ids)
            ->get(['pp.id', 'pp.id_producto', 'pp.nombre as presentacion', 'pp.unidades_por_presentacion', 'pp.activo as pp_activo', 'p.nombre as producto', 'p.unidad_base', 'p.activo as p_activo', 'p.eliminado_en'])
            ->keyBy('id');

        $out = [];
        $vistos = [];
        foreach ($lineas as $i => $linea) {
            $pid = (int) ($linea['id_producto_presentacion'] ?? 0);
            if (isset($vistos[$pid])) {
                $this->fallar("lineas.$i.id_producto_presentacion", 'Consolida la misma presentación en un solo renglón.');
            }
            $vistos[$pid] = true;
            $p = $presentaciones->get($pid);
            if (! $p || (int) $p->pp_activo !== 1 || (int) $p->p_activo !== 1 || $p->eliminado_en !== null) {
                $this->fallar("lineas.$i.id_producto_presentacion", 'La presentación seleccionada no es válida o está inactiva.');
            }
            $cantidad = $this->decimal($linea['cantidad_paquetes']);
            $costo = $this->decimal($linea['costo_por_paquete']);
            $unidades = $this->decimal($p->unidades_por_presentacion);
            if ($cantidad->isLessThanOrEqualTo(0) || $unidades->isLessThanOrEqualTo(0)) {
                $this->fallar("lineas.$i.cantidad_paquetes", 'Cantidad/unidades por paquete inválidas.');
            }
            if ($costo->isLessThan(0)) {
                $this->fallar("lineas.$i.costo_por_paquete", 'El costo no puede ser negativo.');
            }
            $subtotal = $cantidad->multipliedBy($costo)->toScale(2, RoundingMode::HalfUp);
            $out[] = [
                'id_producto' => (int) $p->id_producto,
                'id_producto_presentacion' => $pid,
                'producto_nombre' => $p->producto,
                'presentacion_nombre' => $p->presentacion,
                'unidad_base' => $p->unidad_base,
                'cantidad_paquetes' => $this->cantidad($cantidad),
                'unidades_por_paquete' => $this->cantidad($unidades),
                'costo_por_paquete' => $this->dinero($costo),
                'subtotal' => (string) $subtotal,
            ];
        }
        if ($out === []) {
            $this->fallar('lineas', 'Agrega al menos un renglón.');
        }
        return $out;
    }

    private function folioCompra(int $sucursal, int $gestion): string
    {
        $n = $this->correlativos->siguienteCompra($sucursal, $gestion);
        return 'CMP-'.$gestion.'-'.str_pad((string) $n, 6, '0', STR_PAD_LEFT);
    }
}
