<?php

namespace App\Services;

use App\Models\CajaSesion;
use App\Models\Sucursal;
use App\Models\UsuarioInterno;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;

class ReportesComerciales
{
    public const MODULO = 'reportes-comerciales';

    public function __construct(private AccesoUsuario $acceso, private ConsultaCatalogoInventario $inventario) {}

    public function secciones(UsuarioInterno $actor, Sucursal $sucursal): array
    {
        $secciones = [];
        if ($this->acceso->permite($actor, ContextoComercial::VENTAS, 'r', $sucursal->id, $actor->getKey())) {
            $secciones['ventas'] = 'Ventas';
        }
        if ($this->acceso->permite($actor, 'inventario', 'r', $sucursal->id, $actor->getKey())
            && $this->acceso->alcance($actor, self::MODULO) !== 'propio') {
            $secciones['movimientos'] = 'Kardex';
            $secciones['existencias'] = 'Existencias actuales';
        }
        if ($this->acceso->permite($actor, 'caja', 'r', $sucursal->id, $actor->getKey())) {
            $secciones['caja'] = 'Caja';
        }

        return $secciones;
    }

    public function ventas(UsuarioInterno $actor, Sucursal $sucursal, array $fechas): array
    {
        $base = Venta::where('id_sucursal', $sucursal->id)->where('estado', 'pagada')
            ->whereBetween('fecha_venta', $fechas)
            ->when($this->soloPropio($actor, ContextoComercial::VENTAS), fn ($q) => $q->where('id_usuario', $actor->getKey()));
        $total = (clone $base)->sum('total');
        $registros = $base->latest('fecha_venta')->latest('id_venta')->paginate(25)->withQueryString();

        return [
            'columnas' => ['Folio', 'Fecha', 'Cliente', 'Total (Bs)'],
            'resumen' => 'Ventas cobradas · Bs '.number_format((float) $total, 2, ',', '.'),
            'filas' => $registros->through(fn ($v) => [$v->numero_ticket, $v->fecha_venta->format('d/m/Y H:i'), $v->snapshot_cliente ?: 'Mostrador', $v->total]),
        ];
    }

    public function caja(UsuarioInterno $actor, Sucursal $sucursal, array $fechas): array
    {
        $base = CajaSesion::where('caja_sesion.id_sucursal', $sucursal->id)->whereBetween('fecha_apertura', $fechas)
            ->when($this->soloPropio($actor, 'caja'), fn ($q) => $q->where('caja_sesion.id_usuario', $actor->getKey()));
        $movimientos = DB::table('caja_movimiento')->whereIn('id_sesion', (clone $base)->select('id_sesion'))
            ->where('efectivo', true)->groupBy('id_sesion')->select('id_sesion')
            ->selectRaw("SUM(CASE WHEN tipo IN ('retiro', 'devolucion') THEN monto ELSE 0 END) as egresos")
            ->selectRaw("SUM(CASE WHEN tipo NOT IN ('retiro', 'devolucion') THEN monto ELSE 0 END) as ingresos");
        $registros = $base->leftJoinSub($movimientos, 'efectivo', 'efectivo.id_sesion', '=', 'caja_sesion.id_sesion')
            ->select(['caja_sesion.*', 'efectivo.ingresos', 'efectivo.egresos'])->latest('fecha_apertura')->latest('caja_sesion.id_sesion')
            ->paginate(25)->withQueryString();

        return [
            'columnas' => ['Sesión', 'Apertura', 'Operador', 'Inicial', 'Ingresos efectivo', 'Egresos efectivo', 'Esperado al cierre', 'Contado', 'Diferencia', 'Estado'],
            'filas' => $registros->through(fn ($c) => [
                $c->id_sesion, $c->fecha_apertura, $c->id_usuario, $c->monto_inicial, $c->ingresos ?? '0.00',
                $c->egresos ?? '0.00', $c->efectivo_esperado, $c->monto_final_declarado, $c->diferencia, $c->estado,
            ]),
        ];
    }

    public function existencias(Sucursal $sucursal): array
    {
        $registros = $this->inventario->stockCatalogo($sucursal)->orderBy('p.nombre')->orderBy('p.id_producto')->paginate(25)->withQueryString();

        return [
            'columnas' => ['Producto', 'Unidad', 'Físico', 'Reservado', 'Vendible', 'Mínimo'],
            'filas' => $registros->through(fn ($p) => [$p->nombre, $p->unidad_base, $p->fisico, $p->reservado, $p->vendible, $p->stock_minimo]),
        ];
    }

    public function movimientos(Sucursal $sucursal, array $fechas): array
    {
        $registros = DB::table('movimiento_inventario as m')->join('producto as p', 'p.id_producto', '=', 'm.id_producto')
            ->leftJoin('lote_inventario as l', 'l.id_lote', '=', 'm.id_lote')
            ->where('m.id_sucursal', $sucursal->id)->whereBetween('m.fecha_movimiento', $fechas)
            ->latest('m.fecha_movimiento')->latest('m.id_movimiento')
            ->paginate(25, ['p.nombre', 'm.fecha_movimiento', 'm.tipo', 'm.cantidad', 'm.referencia', 'l.codigo_lote'])->withQueryString();

        return [
            'columnas' => ['Producto', 'Fecha', 'Movimiento', 'Lote', 'Cantidad', 'Referencia'],
            'filas' => $registros->through(fn ($m) => [$m->nombre, $m->fecha_movimiento, $m->tipo, $m->codigo_lote, $m->cantidad, $m->referencia]),
        ];
    }

    private function soloPropio(UsuarioInterno $actor, string $modulo): bool
    {
        return $this->acceso->alcance($actor, self::MODULO) === 'propio'
            || $this->acceso->alcance($actor, $modulo) === 'propio';
    }
}
