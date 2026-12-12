<?php

namespace App\Services;

use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Abastecimiento
{
    public const MODULO = 'abastecimiento';

    public const ESTADOS = [
        'registrada' => 'Registrada', 'parcial' => 'Recepción parcial',
        'recibida' => 'Recibida', 'anulada' => 'Anulada',
    ];

    private const DOCUMENTOS = [
        'compras' => ['compra', 'id_compra', 'registrado_por', 'fecha_compra'],
        'recepciones' => ['entrada_inventario', 'id_entrada', 'id_persona', 'fecha_entrada'],
    ];

    public function __construct(private Correlativos $correlativos, private Auditoria $auditoria) {}

    public function consulta(string $tipo, Sucursal $sucursal, UsuarioInterno $actor, string $alcance): Builder
    {
        [$tabla, , $responsable] = self::DOCUMENTOS[$tipo];

        return DB::table($tabla.' as d')->join('proveedor as p', 'p.id_proveedor', '=', 'd.id_proveedor')
            ->leftJoin('usuario_interno as u', 'u.id_persona', '=', 'd.'.$responsable)
            ->where('d.id_sucursal', $sucursal->id)
            ->when($alcance === 'propio', fn (Builder $q) => $q->where('d.'.$responsable, $actor->getKey()))
            ->select('d.*', 'u.usuario as responsable')->selectRaw('COALESCE(d.proveedor_nombre, p.razon_social) as proveedor');
    }

    public function listado(string $tipo, Sucursal $sucursal, UsuarioInterno $actor, string $alcance, array $filtros)
    {
        [, $id, , $fecha] = self::DOCUMENTOS[$tipo];

        return $this->consulta($tipo, $sucursal, $actor, $alcance)
            ->when($filtros['q'] ?? null, function (Builder $query, string $texto) {
                $like = '%'.$texto.'%';
                $query->where(fn (Builder $q) => $q->where('d.folio', 'like', $like)
                    ->orWhere('d.numero_documento', 'like', $like)
                    ->orWhereRaw('COALESCE(d.proveedor_nombre, p.razon_social) LIKE ?', [$like]));
            })
            ->when($filtros['estado'] ?? null, fn (Builder $q, string $estado) => $q->where('d.estado', $estado))
            ->when($filtros['desde'] ?? null, fn (Builder $q, string $desde) => $q->whereDate('d.'.$fecha, '>=', $desde))
            ->when($filtros['hasta'] ?? null, fn (Builder $q, string $hasta) => $q->whereDate('d.'.$fecha, '<=', $hasta))
            ->orderByDesc('d.'.$fecha)->orderByDesc('d.'.$id)->paginate(20)->withQueryString();
    }

    public function documento(string $tipo, int $id, Sucursal $sucursal, UsuarioInterno $actor, string $alcance): object
    {
        [, $clave] = self::DOCUMENTOS[$tipo];
        $documento = $this->consulta($tipo, $sucursal, $actor, $alcance)->where('d.'.$clave, $id)->first();
        abort_unless($documento, 404);

        return $documento;
    }

    public function lineasCompra(int $compra): Collection
    {
        $recibidas = DB::table('detalle_entrada_inventario as r')
            ->join('entrada_inventario as e', 'e.id_entrada', '=', 'r.id_entrada')
            ->where('e.id_compra', $compra)->where('e.estado', 'registrada')
            ->groupBy('r.id_detalle_compra')->selectRaw('r.id_detalle_compra, SUM(r.cantidad_paquetes) as recibido');

        return DB::table('detalle_compra as d')->where('d.id_compra', $compra)
            ->leftJoinSub($recibidas, 'r', 'r.id_detalle_compra', '=', 'd.id_detalle_compra')
            ->select('d.*')->selectRaw('COALESCE(r.recibido, 0) as recibido')
            ->orderBy('d.id_detalle_compra')->get()
            ->each(function (object $linea) {
                $linea->pendiente = $this->decimal($linea->cantidad_paquetes)->minus($this->decimal($linea->recibido))->toScale(3, RoundingMode::HalfUp);
            });
    }

    public function lineasRecepcion(int $entrada): Collection
    {
        return DB::table('detalle_entrada_inventario as d')->where('d.id_entrada', $entrada)
            ->join('producto as p', 'p.id_producto', '=', 'd.id_producto')
            ->leftJoin('producto_presentacion as pp', 'pp.id', '=', 'd.id_producto_presentacion')
            ->leftJoin('lote_inventario as l', 'l.id_detalle_entrada', '=', 'd.id_detalle_entrada')
            ->select('d.*', 'l.id_lote')
            ->selectRaw('COALESCE(d.producto_nombre, p.nombre) as producto, COALESCE(d.presentacion_nombre, pp.nombre, d.tipo_empaque_llegada) as presentacion, COALESCE(d.unidad_base_recepcion, p.unidad_base) as unidad_base')
            ->orderBy('d.id_detalle_entrada')->get();
    }

    public function proveedores(): Builder
    {
        return DB::table('proveedor')->where('activo', true)->whereNull('eliminado_en');
    }

    public function presentaciones(): Builder
    {
        return DB::table('producto_presentacion as pp')->join('producto as p', 'p.id_producto', '=', 'pp.id_producto')
            ->where('pp.activo', true)->where('p.activo', true)->whereNull('p.eliminado_en')
            ->select('pp.id', 'pp.id_producto', 'pp.nombre as presentacion_nombre', 'p.nombre as producto_nombre',
                'p.unidad_base', 'p.requiere_lote', 'p.requiere_vencimiento', 'pp.unidades_por_presentacion');
    }

    public function registrar(string $tipo, array $datos, Sucursal $sucursal, UsuarioInterno $actor, string $alcance): int
    {
        return DB::transaction(function () use ($tipo, $datos, $sucursal, $actor, $alcance) {
            $this->bloquearSucursal($sucursal);
            $operacion = [
                'id_usuario' => $actor->getKey(), 'id_sucursal' => $sucursal->id,
                'operacion' => 'abastecimiento.'.$tipo, 'clave' => $datos['clave'],
            ];
            $huella = hash('sha256', json_encode(Arr::sortRecursive($datos), JSON_THROW_ON_ERROR));
            $existente = DB::table('operacion_idempotente')->where($operacion)->first();
            if ($existente) {
                abort_unless(hash_equals($existente->huella, $huella), 409, 'Este formulario ya registró un documento con otros datos.');

                return (int) json_decode($existente->resultado, true, flags: JSON_THROW_ON_ERROR)['id'];
            }

            $fecha = now($sucursal->zona_horaria)->toDateTimeString();
            $gestion = $this->gestion($sucursal, substr($fecha, 0, 10));
            $compra = isset($datos['id_compra']) ? $this->documento('compras', (int) $datos['id_compra'], $sucursal, $actor, $alcance) : null;
            if ($compra && ! in_array($compra->estado, ['registrada', 'parcial'], true)) {
                $this->error('id_compra', 'La compra debe tener cantidades pendientes.');
            }
            $proveedor = $this->proveedores()->where('id_proveedor', $compra->id_proveedor ?? $datos['id_proveedor'])->lockForUpdate()->first();
            if (! $proveedor) {
                $this->error('id_proveedor', $compra ? 'Activa al proveedor asociado antes de recibir la compra.' : 'Selecciona un proveedor activo.');
            }

            $recepcion = $tipo === 'recepciones';
            $lineas = $this->prepararLineas($datos['lineas'], $recepcion, $compra, substr($fecha, 0, 10));
            $total = array_reduce($lineas, fn (BigDecimal $total, array $linea) => $total->plus($linea['subtotal']), BigDecimal::of('0.00'));
            if ($total->isGreaterThan('9999999999.99')) {
                $this->error('lineas', 'El total excede el importe máximo del documento.');
            }

            $numero = $recepcion ? $this->correlativos->siguienteRecepcion($sucursal->id, $gestion)
                : $this->correlativos->siguienteCompra($sucursal->id, $gestion);
            $folio = sprintf('%s-%d-%06d', $recepcion ? 'REC' : 'COM', $gestion, $numero);
            $cabecera = [
                'id_sucursal' => $sucursal->id, 'gestion' => $gestion, 'id_proveedor' => $proveedor->id_proveedor,
                'proveedor_nombre' => $compra->proveedor_nombre ?? $proveedor->razon_social, 'folio' => $folio,
                'numero_documento' => $datos['numero_documento'] ?? null, 'observaciones' => $datos['observaciones'] ?? null,
                'total_compra' => (string) $total,
            ];
            if ($recepcion) {
                $id = $this->insertarRecepcion($cabecera, $lineas, $fecha, $actor, $compra);
            } else {
                $id = DB::table('compra')->insertGetId($cabecera + [
                    'registrado_por' => $actor->getKey(), 'fecha_compra' => $fecha, 'created_at' => $fecha, 'updated_at' => $fecha,
                ], 'id_compra');
                DB::table('detalle_compra')->insert(array_map(fn (array $linea) => $linea + ['id_compra' => $id], $lineas));
            }

            $this->auditoria->registrar($recepcion ? 'recepcion.registrar' : 'compra.registrar',
                ($recepcion ? 'entrada_inventario:' : 'compra:').$id,
                ['folio' => $folio, 'total' => (string) $total, 'id_compra' => $compra->id_compra ?? null], $sucursal->id);
            DB::table('operacion_idempotente')->insert($operacion + [
                'huella' => $huella, 'resultado' => json_encode(['id' => $id], JSON_THROW_ON_ERROR),
            ]);

            return $id;
        }, 3);
    }

    public function anular(string $tipo, int $id, string $motivo, Sucursal $sucursal, UsuarioInterno $actor, string $alcance): void
    {
        DB::transaction(function () use ($tipo, $id, $motivo, $sucursal, $actor, $alcance) {
            $this->bloquearSucursal($sucursal);
            $documento = $this->documento($tipo, $id, $sucursal, $actor, $alcance);
            if ($documento->estado === 'anulada') {
                return;
            }
            $fecha = now($sucursal->zona_horaria)->toDateTimeString();
            $this->gestion($sucursal, substr($fecha, 0, 10));
            $datos = ['estado' => 'anulada', 'motivo_anulacion' => $motivo, 'anulado_en' => $fecha, 'anulado_por' => $actor->getKey()];
            if ($tipo === 'compras') {
                if (DB::table('entrada_inventario')->where('id_compra', $id)->where('estado', 'registrada')->exists()) {
                    $this->error('motivo', 'Anula primero las recepciones aplicadas de la compra.');
                }
                DB::table('compra')->where('id_compra', $id)->update($datos + ['updated_at' => $fecha]);
            } else {
                $this->revertirRecepcion($id, $motivo, $actor, $sucursal, $fecha);
                DB::table('entrada_inventario')->where('id_entrada', $id)->update($datos);
                if ($documento->id_compra) {
                    $this->actualizarCompra((int) $documento->id_compra, $fecha);
                }
            }
            $tabla = self::DOCUMENTOS[$tipo][0];
            $this->auditoria->registrar($tipo === 'compras' ? 'compra.anular' : 'recepcion.anular',
                $tabla.':'.$id, ['motivo' => $motivo], $sucursal->id);
        }, 3);
    }

    private function prepararLineas(array $datos, bool $recepcion, ?object $compra, string $hoy): array
    {
        $lineasCompra = $compra ? $this->lineasCompra((int) $compra->id_compra)->keyBy('id_detalle_compra') : collect();
        $ids = $compra ? $lineasCompra->pluck('id_producto_presentacion') : array_column($datos, 'id_presentacion');
        $catalogo = $this->presentaciones()->whereIn('pp.id', $ids)->lockForUpdate()->get()->keyBy('id');
        $lineas = [];
        foreach ($datos as $i => $dato) {
            $orden = $compra ? $lineasCompra->get($dato['id_detalle_compra']) : null;
            $actual = $catalogo->get($orden->id_producto_presentacion ?? ($dato['id_presentacion'] ?? null));
            $campo = 'lineas.'.$i;
            if (! $actual || ($compra && ! $orden)) {
                $this->error($campo.($compra ? '.id_detalle_compra' : '.id_presentacion'), 'Selecciona una presentación activa que corresponda al documento.');
            }
            $cantidad = $this->decimal($dato['cantidad'])->toScale(3);
            if ($orden) {
                if ($orden->unidad_base !== $actual->unidad_base) {
                    $this->error($campo.'.id_detalle_compra', 'La unidad base cambió. Revisa el producto y la compra antes de recibirlo.');
                }
                if ($cantidad->isGreaterThan($orden->pendiente)) {
                    $this->error($campo.'.cantidad', 'La cantidad supera el saldo pendiente de la compra.');
                }
                $orden->pendiente = $orden->pendiente->minus($cantidad);
            }
            $factor = $this->decimal($orden->unidades_por_paquete ?? $actual->unidades_por_presentacion);
            $costo = $this->decimal($orden->costo_por_paquete ?? $dato['costo'])->toScale(2);
            $unidades = $cantidad->multipliedBy($factor)->toScale(3, RoundingMode::HalfUp);
            $subtotal = $cantidad->multipliedBy($costo)->toScale(2, RoundingMode::HalfUp);
            if ($unidades->isLessThanOrEqualTo(0) || $unidades->isGreaterThan('999999999999.999') || $subtotal->isGreaterThan('9999999999.99')) {
                $this->error($campo.'.cantidad', 'La cantidad o su importe exceden la precisión del inventario.');
            }
            $linea = [
                'id_producto' => $actual->id_producto, 'id_producto_presentacion' => $actual->id,
                'producto_nombre' => $orden->producto_nombre ?? $actual->producto_nombre,
                'presentacion_nombre' => $orden->presentacion_nombre ?? $actual->presentacion_nombre,
                'cantidad_paquetes' => (string) $cantidad, 'unidades_por_paquete' => (string) $factor,
                'costo_por_paquete' => (string) $costo, 'subtotal' => (string) $subtotal,
            ];
            if (! $recepcion) {
                $lineas[] = $linea + ['unidad_base' => $actual->unidad_base];

                continue;
            }

            $lote = $dato['lote'] ?? null;
            $vencimiento = $dato['vencimiento'] ?? null;
            if (($actual->requiere_lote || $actual->requiere_vencimiento) && $lote === null) {
                $this->error($campo.'.lote', 'El producto requiere un código de lote.');
            }
            if (($actual->requiere_vencimiento && ! $vencimiento) || ($vencimiento && $vencimiento < $hoy)) {
                $this->error($campo.'.vencimiento', 'Indica una fecha de vencimiento vigente.');
            }
            $costoBase = $costo->dividedBy($factor, 6, RoundingMode::HalfUp);
            if ($costoBase->isGreaterThan('999999999.999999')) {
                $this->error($campo.'.costo', 'El costo por unidad base excede la precisión del inventario.');
            }
            $lineas[] = $linea + [
                'id_detalle_compra' => $orden->id_detalle_compra ?? null,
                'unidad_base_recepcion' => $orden->unidad_base ?? $actual->unidad_base,
                'total_unidades_base' => (string) $unidades, 'costo_por_unidad_base' => (string) $costoBase,
                'lote' => $lote, 'fecha_vencimiento' => $vencimiento,
            ];
        }

        return $lineas;
    }

    private function insertarRecepcion(array $cabecera, array $lineas, string $fecha, UsuarioInterno $actor, ?object $compra): int
    {
        $contexto = ['id_sucursal' => $cabecera['id_sucursal'], 'id_persona' => $actor->getKey()];
        $entrada = DB::table('entrada_inventario')->insertGetId($cabecera + $contexto + [
            'id_compra' => $compra->id_compra ?? null, 'fecha_entrada' => $fecha,
        ], 'id_entrada');

        foreach ($lineas as $i => $linea) {
            $lote = $linea['lote'] ?? $cabecera['folio'].'-'.($i + 1);
            $linea['lote'] = $lote;
            $detalle = DB::table('detalle_entrada_inventario')->insertGetId($linea + [
                'id_entrada' => $entrada, 'id_sucursal' => $contexto['id_sucursal'],
            ], 'id_detalle_entrada');
            $idLote = DB::table('lote_inventario')->insertGetId([
                'id_producto' => $linea['id_producto'], 'id_sucursal' => $contexto['id_sucursal'],
                'id_detalle_entrada' => $detalle, 'codigo_lote' => $lote, 'fecha_vencimiento' => $linea['fecha_vencimiento'],
                'costo_unitario' => $linea['costo_por_unidad_base'], 'created_at' => $fecha, 'updated_at' => $fecha,
            ], 'id_lote');
            DB::table('movimiento_inventario')->insert($contexto + [
                'id_producto' => $linea['id_producto'], 'id_detalle_entrada' => $detalle, 'id_lote' => $idLote,
                'tipo' => 'entrada', 'cantidad' => $linea['total_unidades_base'], 'referencia' => $cabecera['folio'],
                'fecha_movimiento' => $fecha,
            ]);
        }
        if ($compra) {
            $this->actualizarCompra((int) $compra->id_compra, $fecha);
        }

        return $entrada;
    }

    private function revertirRecepcion(int $entrada, string $motivo, UsuarioInterno $actor, Sucursal $sucursal, string $fecha): void
    {
        $lineas = $this->lineasRecepcion($entrada);
        if ($lineas->isEmpty()) {
            $this->error('motivo', 'La recepción requiere renglones con movimientos para anularla.');
        }
        foreach ($lineas as $linea) {
            $lote = DB::table('lote_inventario')->where('id_lote', $linea->id_lote)->lockForUpdate()->first();
            if (! $lote) {
                $this->error('motivo', 'La recepción tiene un renglón sin un lote trazable.');
            }

            $movimientos = DB::table('movimiento_inventario')->where('id_lote', $lote->id_lote)->lockForUpdate();
            $original = (clone $movimientos)->where('id_detalle_entrada', $linea->id_detalle_entrada)->where('tipo', 'entrada')->first();
            $reserva = DB::table('reserva_inventario')->where('id_lote', $lote->id_lote)->where('estado', 'activa')
                ->lockForUpdate()->first(['id_reserva']);
            if (! $original || $reserva || (clone $movimientos)->where('id_movimiento', '<>', $original->id_movimiento)->first(['id_movimiento'])
                || $this->decimal($lote->cantidad_disponible)->isLessThan($this->decimal($original->cantidad))) {
                $this->error('motivo', 'El lote '.$linea->lote.' tiene actividad o reservas y requiere una revisión de inventario.');
            }
            DB::table('movimiento_inventario')->insert([
                'id_producto' => $original->id_producto, 'id_persona' => $actor->getKey(), 'id_sucursal' => $sucursal->id,
                'id_lote' => $lote->id_lote, 'tipo' => 'ajuste_salida', 'cantidad' => $original->cantidad,
                'reversa_de' => $original->id_movimiento, 'referencia' => $original->referencia,
                'motivo' => $motivo, 'fecha_movimiento' => $fecha,
            ]);
        }
    }

    private function actualizarCompra(int $compra, string $fecha): void
    {
        $lineas = $this->lineasCompra($compra);
        $estado = match (true) {
            $lineas->every(fn (object $linea) => $linea->pendiente->isZero()) => 'recibida',
            $lineas->contains(fn (object $linea) => $this->decimal($linea->recibido)->isPositive()) => 'parcial',
            default => 'registrada',
        };
        DB::table('compra')->where('id_compra', $compra)->update(['estado' => $estado, 'updated_at' => $fecha]);
    }

    private function bloquearSucursal(Sucursal $sucursal): void
    {
        abort_unless(Sucursal::query()->whereKey($sucursal->id)->where('activo', true)->lockForUpdate()->first(), 404);
    }

    private function gestion(Sucursal $sucursal, string $fecha): int
    {
        $gestion = DB::table('gestion_sucursal as gs')->join('gestion as g', 'g.gestion', '=', 'gs.gestion')
            ->where('gs.id_sucursal', $sucursal->id)->where('gs.cerrada', false)->where('g.status', true)
            ->where('g.fecha_inicio', '<=', $fecha)->where('g.fecha_fin', '>=', $fecha)
            ->orderByDesc('gs.gestion')->lockForUpdate()->first(['gs.gestion']);
        if (! $gestion) {
            $this->error('gestion', 'La sucursal requiere una gestión abierta para la fecha actual.');
        }

        return (int) $gestion->gestion;
    }

    private function decimal(mixed $numero): BigDecimal
    {
        return BigDecimal::of((string) $numero);
    }

    private function error(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }
}
