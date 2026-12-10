<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $engine = DB::getDriverName();
        if (! in_array($engine, ['mysql', 'sqlite'], true)) {
            throw new LogicException('La integridad comercial requiere MySQL o SQLite.');
        }

        $static = $this->reglasDeContexto();
        foreach ($static as $table => $rules) {
            foreach ($rules as [$condition, $message]) {
                if (DB::table($table.' as fila')->whereRaw(str_replace('NEW.', 'fila.', $condition))->exists()) {
                    throw new LogicException("Conciliar {$table} antes de actualizar: {$message}");
                }
            }
        }

        $alta = $this->reglasDeAlta();
        $edicion = $this->reglasDeEdicion();
        foreach ($static as $table => $rules) {
            $this->guard($table, 'INSERT', [...$rules, ...($alta[$table] ?? [])]);
            $this->guard($table, 'UPDATE', [...$rules, ...($edicion[$table] ?? [])]);
        }
        foreach (array_diff_key($edicion, $static) as $table => $rules) {
            $this->guard($table, 'UPDATE', $rules);
        }

        foreach (['venta', 'detalle_venta', 'pago_venta', 'pedido', 'detalle_pedido', 'pedido_pago', 'caja_sesion', 'caja_movimiento', 'devolucion', 'movimiento_origen', 'reserva_inventario'] as $table) {
            $this->guard($table, 'DELETE', [['1 = 1', 'Conserva el registro comercial y usa su transición de anulación o liberación.']]);
        }

        $this->guard('lote_inventario', 'UPDATE', [[
            'NEW.cantidad_disponible < OLD.cantidad_disponible
                AND NEW.cantidad_disponible < ROUND(COALESCE((SELECT SUM(r.cantidad) FROM reserva_inventario r
                    WHERE r.id_lote = OLD.id_lote AND r.estado = \'activa\'), 0), 3)',
            'El descuento de stock invadiría cantidades reservadas. Libera o consume la reserva en su operación.',
        ]]);
    }

    private function reglasDeContexto(): array
    {
        $detalle = 'NEW.cantidad <= 0 OR NEW.factor <= 0 OR NEW.cantidad_base <= 0
            OR ROUND(NEW.cantidad_base, 3) <> ROUND(NEW.cantidad * NEW.factor, 3)
            OR NEW.precio_unitario < 0 OR NEW.descuento < 0 OR NEW.costo_unitario < 0
            OR NEW.costo_total < 0 OR NEW.subtotal < 0
            OR ROUND(NEW.subtotal, 2) <> ROUND(ROUND(NEW.cantidad * NEW.precio_unitario, 2) - NEW.descuento, 2)';
        $monto = 'NEW.monto <= 0 OR NEW.monto_recibido < 0 OR NEW.cambio < 0 OR NEW.cambio > NEW.monto_recibido';
        $documentoDevolucion = DB::getDriverName() === 'sqlite' ? "('devolucion:' || NEW.id_devolucion)" : "CONCAT('devolucion:', NEW.id_devolucion)";

        return [
            'pedido_estado' => [['NEW.es_inicial = 1 AND NEW.es_final = 1', 'El estado inicial no puede ser final.']],
            'turno_asignacion' => [[
                'NOT EXISTS (SELECT 1 FROM turno t WHERE t.id_turno = NEW.id_turno AND t.id_sucursal = NEW.id_sucursal)',
                'El turno debe pertenecer a la sucursal asignada.',
            ]],
            'caja_sesion' => [
                ['NEW.id_terminal IS NOT NULL AND NOT EXISTS (SELECT 1 FROM terminal t WHERE t.id = NEW.id_terminal AND t.id_sucursal = NEW.id_sucursal)', 'La terminal debe pertenecer a la sucursal de caja.'],
                ["NEW.monto_inicial < 0 OR NEW.monto_final_declarado < 0 OR (NEW.estado = 'cerrada' AND (NEW.fecha_cierre IS NULL OR NEW.fecha_cierre < NEW.fecha_apertura OR NEW.monto_final_declarado IS NULL OR NEW.efectivo_esperado IS NULL OR NEW.diferencia IS NULL)) OR (NEW.estado = 'abierta' AND NEW.fecha_cierre IS NOT NULL)", 'Los importes o fechas de cierre de caja son inválidos.'],
            ],
            'caja_movimiento' => [
                ['NEW.monto <= 0 OR TRIM(NEW.origen) = \'\'', 'El movimiento de caja requiere monto positivo y origen.'],
                ["(NEW.tipo IN ('venta', 'abono', 'devolucion') AND NEW.id_forma_pago IS NULL)
                    OR NOT EXISTS (SELECT 1 FROM caja_sesion c WHERE c.id_sesion = NEW.id_sesion AND c.id_usuario = NEW.id_usuario
                        AND (NEW.id_forma_pago IS NULL OR EXISTS (SELECT 1 FROM forma_pago f
                            WHERE f.id_forma_pago = NEW.id_forma_pago AND f.id_institucion = c.id_institucion AND f.es_efectivo = NEW.efectivo)))",
                    'El responsable, la forma de pago y el efectivo deben corresponder a la caja.'],
            ],
            'venta' => [
                ['NEW.subtotal < 0 OR NEW.total < 0', 'Los importes de venta no pueden ser negativos.'],
                ['NOT EXISTS (SELECT 1 FROM caja_sesion c WHERE c.id_sesion = NEW.id_sesion AND c.id_usuario = NEW.id_usuario AND c.id_sucursal = NEW.id_sucursal)', 'La venta debe corresponder a la caja del responsable en la sucursal.'],
            ],
            'detalle_venta' => [[$detalle, 'La cantidad, conversión o subtotal del detalle de venta es inválido.']],
            'pago_venta' => [
                [$monto.' OR NOT EXISTS (SELECT 1 FROM venta v JOIN forma_pago f ON f.id_forma_pago = NEW.id_forma_pago
                    WHERE v.id_venta = NEW.id_venta AND v.id_institucion = f.id_institucion AND v.id_sesion = NEW.id_sesion
                    AND ((f.es_efectivo = 1 AND ROUND(NEW.monto_recibido - NEW.cambio, 2) = NEW.monto)
                        OR (f.es_efectivo = 0 AND NEW.cambio = 0 AND NEW.monto_recibido IN (0, NEW.monto))))',
                    'El pago de venta debe cuadrar y corresponder a la caja e institución de la venta.'],
            ],
            'pedido' => [
                ['NEW.subtotal < 0 OR NEW.total < 0', 'Los importes de pedido no pueden ser negativos.'],
                ['NEW.id_venta IS NOT NULL AND NOT EXISTS (SELECT 1 FROM venta v WHERE v.id_venta = NEW.id_venta
                    AND v.id_institucion = NEW.id_institucion AND v.id_sucursal = NEW.id_sucursal AND v.gestion = NEW.gestion
                    AND v.id_cliente = NEW.id_cliente)', 'La venta vinculada debe corresponder al cliente, sucursal y gestión del pedido.'],
            ],
            'detalle_pedido' => [[$detalle, 'La cantidad, conversión o subtotal del detalle de pedido es inválido.']],
            'pedido_pago' => [
                [$monto." OR NOT EXISTS (SELECT 1 FROM pedido p JOIN forma_pago f ON f.id_forma_pago = NEW.id_forma_pago
                    JOIN pedido_pago_estado e ON e.id_estado_pago = NEW.id_estado_pago WHERE p.id_pedido = NEW.id_pedido
                    AND p.id_institucion = f.id_institucion AND e.codigo IN ('pendiente', 'pagado', 'devuelto', 'cancelado')
                    AND ((f.es_efectivo = 1 AND ROUND(NEW.monto_recibido - NEW.cambio, 2) = NEW.monto)
                        OR (f.es_efectivo = 0 AND NEW.cambio = 0 AND NEW.monto_recibido IN (0, NEW.monto)))
                    AND ((NEW.id_sesion IS NULL AND e.codigo = 'pendiente') OR EXISTS (SELECT 1 FROM caja_sesion c
                        WHERE c.id_sesion = NEW.id_sesion AND c.id_sucursal = p.id_sucursal AND c.id_usuario = NEW.usuario_registra)))",
                    'El abono debe cuadrar y usar una forma de pago y un estado válidos en el ámbito del pedido.'],
            ],
            'reserva_inventario' => [
                ["NEW.cantidad <= 0 OR (NEW.estado = 'activa' AND NEW.resuelta_en IS NOT NULL)
                    OR (NEW.estado <> 'activa' AND NEW.resuelta_en IS NULL)
                    OR NOT EXISTS (SELECT 1 FROM detalle_pedido d JOIN pedido p ON p.id_pedido = d.id_pedido
                        WHERE d.id_detalle_pedido = NEW.id_detalle_pedido AND d.id_producto = NEW.id_producto AND p.id_sucursal = NEW.id_sucursal)",
                    'La reserva debe corresponder al producto y sucursal del renglón.'],
            ],
            'devolucion' => [
                ['NEW.monto <= 0 OR NEW.cantidad_base <= 0 OR (NEW.id_venta IS NULL) = (NEW.id_pedido IS NULL)
                    OR (NEW.id_venta IS NOT NULL AND NOT EXISTS (SELECT 1 FROM venta v JOIN pago_venta pv ON pv.id_venta = v.id_venta
                        WHERE v.id_venta = NEW.id_venta AND v.id_sucursal = NEW.id_sucursal AND pv.id_pago_venta = NEW.id_pago_venta
                        AND pv.id_forma_pago = NEW.id_forma_pago AND NEW.id_pago_pedido IS NULL))
                    OR (NEW.id_pedido IS NOT NULL AND NOT EXISTS (SELECT 1 FROM pedido p JOIN pedido_pago pp ON pp.id_pedido = p.id_pedido
                        WHERE p.id_pedido = NEW.id_pedido AND p.id_sucursal = NEW.id_sucursal AND pp.id_pago_pedido = NEW.id_pago_pedido
                        AND pp.id_forma_pago = NEW.id_forma_pago AND NEW.id_pago_venta IS NULL AND NEW.id_detalle_venta IS NULL))',
                    'La devolución necesita un pago de origen de su mismo documento, forma de pago y sucursal.'],
                ['(NEW.id_detalle_venta IS NOT NULL AND NOT EXISTS (SELECT 1 FROM detalle_venta d WHERE d.id_detalle_venta = NEW.id_detalle_venta
                    AND d.id_venta = NEW.id_venta AND d.id_producto = NEW.id_producto AND NEW.cantidad_base <= d.cantidad_base))
                    OR (NEW.id_lote IS NOT NULL AND NOT EXISTS (SELECT 1 FROM lote_inventario l WHERE l.id_lote = NEW.id_lote
                    AND l.id_sucursal = NEW.id_sucursal AND l.id_producto = NEW.id_producto))
                    OR (NEW.mercancia_recibida = 1 AND (NEW.id_detalle_venta IS NULL OR NEW.id_lote IS NULL OR NEW.cantidad_base IS NULL OR NEW.destino IS NULL))
                    OR (NEW.mercancia_recibida = 0 AND (NEW.destino IS NOT NULL OR NEW.cantidad_base IS NOT NULL))',
                    'El reintegro de mercancía requiere el renglón vendido, su lote y un destino.'],
                ["NEW.solicitante = NEW.autorizador OR NEW.solicitante = NEW.ejecutor OR NEW.autorizador = NEW.ejecutor
                    OR (NEW.estado IN ('autorizada', 'ejecutada') AND NOT EXISTS (SELECT 1 FROM autorizacion_operacion a
                        WHERE a.id = NEW.id_autorizacion AND a.accion = 'comercial.devolucion' AND a.id_sucursal = NEW.id_sucursal
                        AND a.documento = {$documentoDevolucion}
                        AND a.solicitante = NEW.solicitante AND a.aprobador = NEW.autorizador AND NEW.fecha_autorizacion IS NOT NULL
                        AND ((NEW.estado = 'autorizada' AND a.estado = 'autorizada')
                            OR (NEW.estado = 'ejecutada' AND a.estado = 'ejecutada' AND a.ejecutor = NEW.ejecutor
                                AND NEW.fecha_ejecucion IS NOT NULL AND NEW.id_sesion IS NOT NULL))))",
                    'La devolución requiere solicitante, aprobador y ejecutor distintos y una autorización vinculada.'],
            ],
            'movimiento_origen' => [
                ["((NEW.id_detalle_venta IS NOT NULL) + (NEW.id_detalle_pedido IS NOT NULL) + (NEW.id_devolucion IS NOT NULL)) <> 1
                    OR (NEW.id_detalle_venta IS NOT NULL AND NOT EXISTS (SELECT 1 FROM detalle_venta d JOIN venta v ON v.id_venta = d.id_venta
                        JOIN movimiento_inventario m ON m.id_movimiento = NEW.id_movimiento WHERE d.id_detalle_venta = NEW.id_detalle_venta
                        AND d.id_producto = m.id_producto AND v.id_sucursal = m.id_sucursal AND m.tipo = 'salida'))
                    OR (NEW.id_detalle_pedido IS NOT NULL AND NOT EXISTS (SELECT 1 FROM detalle_pedido d JOIN pedido p ON p.id_pedido = d.id_pedido
                        JOIN movimiento_inventario m ON m.id_movimiento = NEW.id_movimiento WHERE d.id_detalle_pedido = NEW.id_detalle_pedido
                        AND d.id_producto = m.id_producto AND p.id_sucursal = m.id_sucursal AND m.tipo = 'salida'))
                    OR (NEW.id_devolucion IS NOT NULL AND NOT EXISTS (SELECT 1 FROM devolucion d
                        JOIN movimiento_inventario m ON m.id_movimiento = NEW.id_movimiento WHERE d.id_devolucion = NEW.id_devolucion
                        AND d.id_producto = m.id_producto AND d.id_sucursal = m.id_sucursal AND d.id_lote = m.id_lote
                        AND d.estado = 'ejecutada' AND d.destino = 'stock' AND d.cantidad_base = m.cantidad AND m.tipo = 'ajuste_entrada'))",
                    'El movimiento requiere un solo origen comercial coherente en producto, lote y sucursal.'],
            ],
        ];
    }

    private function reglasDeAlta(): array
    {
        return [
            'caja_sesion' => [[
                "NEW.estado <> 'abierta' OR NOT EXISTS (SELECT 1 FROM turno_asignacion t JOIN turno tt ON tt.id_turno = t.id_turno
                    WHERE t.id_asignacion = NEW.id_turno_asignacion AND tt.activo = 1 AND t.estado IN ('programado', 'en_curso')
                    AND t.fecha = DATE(NEW.fecha_apertura))
                    OR (NEW.id_terminal IS NOT NULL AND NOT EXISTS (SELECT 1 FROM terminal t WHERE t.id = NEW.id_terminal AND t.activo = 1))",
                'Abre la caja en su turno vigente y en una terminal activa.',
            ]],
            'caja_movimiento' => [['NOT EXISTS (SELECT 1 FROM caja_sesion c WHERE c.id_sesion = NEW.id_sesion AND c.estado = \'abierta\')', 'La caja debe estar abierta al mover dinero.']],
            'venta' => [[
                "NEW.estado <> 'pendiente' OR NOT EXISTS (SELECT 1 FROM caja_sesion c WHERE c.id_sesion = NEW.id_sesion AND c.estado = 'abierta')
                    OR NOT EXISTS (SELECT 1 FROM gestion_sucursal s JOIN gestion g ON g.gestion = s.gestion WHERE s.id_sucursal = NEW.id_sucursal
                        AND s.gestion = NEW.gestion AND s.cerrada = 0 AND g.status = 1 AND DATE(NEW.fecha_venta) BETWEEN g.fecha_inicio AND g.fecha_fin)",
                'La venta comienza pendiente con caja abierta y gestión vigente.',
            ]],
            'detalle_venta' => [['NOT EXISTS (SELECT 1 FROM venta v WHERE v.id_venta = NEW.id_venta AND v.estado = \'pendiente\')', 'Agrega renglones antes de cerrar la venta.']],
            'pago_venta' => [[
                "NOT EXISTS (SELECT 1 FROM venta v JOIN caja_sesion c ON c.id_sesion = v.id_sesion JOIN forma_pago f ON f.id_forma_pago = NEW.id_forma_pago
                    WHERE v.id_venta = NEW.id_venta AND v.estado = 'pendiente' AND c.estado = 'abierta' AND f.activo = 1)
                    OR ROUND(COALESCE((SELECT SUM(p.monto) FROM pago_venta p WHERE p.id_venta = NEW.id_venta), 0) + NEW.monto, 2)
                        > (SELECT total FROM venta WHERE id_venta = NEW.id_venta)",
                'El pago requiere caja abierta, forma de pago activa y saldo pendiente suficiente.',
            ]],
            'reserva_inventario' => [[
                "NEW.estado <> 'activa' OR NEW.vence_en <= NEW.created_at
                    OR NOT EXISTS (SELECT 1 FROM lote_inventario l JOIN producto p ON p.id_producto = l.id_producto WHERE l.id_lote = NEW.id_lote
                        AND p.activo = 1 AND p.eliminado_en IS NULL AND l.bloqueado = 0
                        AND (l.fecha_vencimiento IS NULL OR l.fecha_vencimiento >= DATE(NEW.vence_en))
                        AND (p.requiere_lote = 0 OR NULLIF(TRIM(l.codigo_lote), '') IS NOT NULL)
                        AND (p.requiere_vencimiento = 0 OR l.fecha_vencimiento IS NOT NULL)
                        AND l.cantidad_disponible >= ROUND(NEW.cantidad + COALESCE((SELECT SUM(r.cantidad) FROM reserva_inventario r
                            WHERE r.id_lote = NEW.id_lote AND r.estado = 'activa'), 0), 3))
                    OR ROUND(NEW.cantidad + COALESCE((SELECT SUM(r.cantidad) FROM reserva_inventario r
                        WHERE r.id_detalle_pedido = NEW.id_detalle_pedido AND r.estado IN ('activa', 'consumida')), 0), 3)
                        > (SELECT d.cantidad_base FROM detalle_pedido d WHERE d.id_detalle_pedido = NEW.id_detalle_pedido)",
                'La reserva requiere saldo vendible suficiente y fecha anterior al vencimiento del lote.',
            ]],
            'devolucion' => [['NEW.estado <> \'solicitada\'', 'La devolución debe empezar con una solicitud.']],
        ];
    }

    private function reglasDeEdicion(): array
    {
        $immutable = [['1 = 1', 'El registro aplicado es inmutable.']];
        $oldSalePayment = DB::getDriverName() === 'sqlite' ? "('pago_venta:' || p.id_pago_venta)" : "CONCAT('pago_venta:', p.id_pago_venta)";

        return [
            'caja_sesion' => [
                ["OLD.estado = 'cerrada' OR NEW.id_sucursal <> OLD.id_sucursal OR NEW.id_usuario <> OLD.id_usuario
                    OR NEW.id_turno_asignacion <> OLD.id_turno_asignacion OR COALESCE(NEW.id_terminal, 0) <> COALESCE(OLD.id_terminal, 0)
                    OR NEW.monto_inicial <> OLD.monto_inicial OR NEW.fecha_apertura <> OLD.fecha_apertura", 'La apertura y el cierre de caja conservan su contexto.'],
            ],
            'caja_movimiento' => $immutable,
            'pago_venta' => $immutable,
            'movimiento_origen' => $immutable,
            'detalle_venta' => $immutable,
            'terminal' => [[
                'NEW.id_sucursal <> OLD.id_sucursal AND EXISTS (SELECT 1 FROM caja_sesion c WHERE c.id_terminal = OLD.id)',
                'Una terminal con historial de caja conserva su sucursal.',
            ]],
            'turno' => [[
                'NEW.id_sucursal <> OLD.id_sucursal AND EXISTS (SELECT 1 FROM turno_asignacion t WHERE t.id_turno = OLD.id_turno)',
                'Un turno asignado conserva su sucursal.',
            ]],
            'turno_asignacion' => [[
                '(NEW.id_turno <> OLD.id_turno OR NEW.fecha <> OLD.fecha OR NEW.id_sucursal <> OLD.id_sucursal OR NEW.id_usuario <> OLD.id_usuario)
                    AND EXISTS (SELECT 1 FROM caja_sesion c WHERE c.id_turno_asignacion = OLD.id_asignacion)',
                'Una asignación con historial de caja conserva turno, fecha, usuario y sucursal.',
            ]],
            'forma_pago' => [[
                '(NEW.id_institucion <> OLD.id_institucion OR NEW.es_efectivo <> OLD.es_efectivo)
                    AND (EXISTS (SELECT 1 FROM pago_venta p WHERE p.id_forma_pago = OLD.id_forma_pago)
                        OR EXISTS (SELECT 1 FROM caja_movimiento c WHERE c.id_forma_pago = OLD.id_forma_pago)
                        OR EXISTS (SELECT 1 FROM pedido_pago p WHERE p.id_forma_pago = OLD.id_forma_pago))',
                'Una forma de pago utilizada conserva la institución y su naturaleza de efectivo.',
            ]],
            'pedido' => [
                ['NEW.id_institucion <> OLD.id_institucion OR NEW.id_sucursal <> OLD.id_sucursal OR NEW.gestion <> OLD.gestion
                    OR NEW.id_cliente <> OLD.id_cliente OR NEW.numero_pedido <> OLD.numero_pedido OR NEW.eliminado_en IS NOT NULL',
                    'El pedido conserva su contexto y folio. Los pedidos se cancelan por estado.'],
                ["NEW.id_estado_pedido <> OLD.id_estado_pedido AND EXISTS (SELECT 1 FROM pedido_estado e
                    WHERE e.id_estado_pedido = NEW.id_estado_pedido AND e.codigo = 'confirmado')
                    AND (NOT EXISTS (SELECT 1 FROM detalle_pedido d WHERE d.id_pedido = NEW.id_pedido)
                        OR EXISTS (SELECT 1 FROM detalle_pedido d WHERE d.id_pedido = NEW.id_pedido
                            AND d.cantidad_base <> ROUND(COALESCE((SELECT SUM(r.cantidad) FROM reserva_inventario r
                                WHERE r.id_detalle_pedido = d.id_detalle_pedido AND r.estado = 'activa'), 0), 3)))",
                    'Para confirmar el pedido se deben reservar todas sus unidades.'],
            ],
            'detalle_pedido' => [[
                'EXISTS (SELECT 1 FROM reserva_inventario r WHERE r.id_detalle_pedido = OLD.id_detalle_pedido)
                    OR EXISTS (SELECT 1 FROM pedido_pago p WHERE p.id_pedido = OLD.id_pedido)',
                'Un detalle con reservas o abonos conserva su historial.',
            ]],
            'venta' => [
                ["OLD.estado <> 'pendiente' OR (NEW.estado NOT IN ('pendiente','pagada'))
                    OR NEW.id_usuario <> OLD.id_usuario OR NEW.id_sesion <> OLD.id_sesion OR NEW.id_sucursal <> OLD.id_sucursal
                    OR NEW.gestion <> OLD.gestion OR NEW.numero_ticket <> OLD.numero_ticket OR NEW.eliminado_en IS NOT NULL", 'Conserva el contexto y los documentos de venta aplicados.'],
                ["NEW.estado = 'pagada' AND (
                    NOT EXISTS (SELECT 1 FROM caja_sesion c WHERE c.id_sesion = NEW.id_sesion AND c.estado = 'abierta')
                    OR NEW.total <= 0 OR NEW.subtotal <> NEW.total
                    OR NEW.total <> ROUND(COALESCE((SELECT SUM(p.monto) FROM pago_venta p WHERE p.id_venta = NEW.id_venta), 0), 2)
                    OR NEW.subtotal <> ROUND(COALESCE((SELECT SUM(d.subtotal) FROM detalle_venta d WHERE d.id_venta = NEW.id_venta), 0), 2)
                    OR EXISTS (SELECT 1 FROM pago_venta p WHERE p.id_venta = NEW.id_venta AND NOT EXISTS (SELECT 1 FROM caja_movimiento m
                        WHERE m.id_sesion = NEW.id_sesion AND m.origen = {$oldSalePayment} AND m.tipo = 'venta'
                        AND m.id_forma_pago = p.id_forma_pago AND m.monto = p.monto))
                    OR EXISTS (SELECT 1 FROM detalle_venta d WHERE d.id_venta = NEW.id_venta AND d.cantidad_base <>
                        ROUND(COALESCE((SELECT SUM(m.cantidad) FROM movimiento_origen o JOIN movimiento_inventario m ON m.id_movimiento = o.id_movimiento
                            WHERE o.id_detalle_venta = d.id_detalle_venta), 0), 3)))",
                    'Para cobrar la venta deben conciliar sus renglones, pagos, caja y salidas de inventario.'],
            ],
            'reserva_inventario' => [[
                "OLD.estado <> 'activa' OR NEW.estado = 'activa' OR NEW.id_detalle_pedido <> OLD.id_detalle_pedido
                    OR NEW.id_lote <> OLD.id_lote OR NEW.id_producto <> OLD.id_producto OR NEW.id_sucursal <> OLD.id_sucursal
                    OR NEW.cantidad <> OLD.cantidad OR NEW.vence_en <> OLD.vence_en OR NEW.id_usuario <> OLD.id_usuario
                    OR (NEW.estado = 'consumida' AND NEW.resuelta_en > OLD.vence_en) OR (NEW.estado = 'vencida' AND NEW.resuelta_en <= OLD.vence_en)",
                'Una reserva conserva sus datos de origen y solo puede resolverse una vez.',
            ]],
            'devolucion' => [
                ["OLD.estado IN ('ejecutada', 'rechazada')
                    OR (OLD.estado = 'solicitada' AND NEW.estado NOT IN ('autorizada', 'rechazada'))
                    OR (OLD.estado = 'autorizada' AND NEW.estado NOT IN ('ejecutada', 'rechazada'))
                    OR COALESCE(NEW.id_pago_venta, 0) <> COALESCE(OLD.id_pago_venta, 0)
                    OR COALESCE(NEW.id_pago_pedido, 0) <> COALESCE(OLD.id_pago_pedido, 0)
                    OR NEW.solicitante <> OLD.solicitante OR NEW.monto <> OLD.monto", 'La devolución debe seguir su aprobación y conservar el pago de origen.'],
                ["NEW.estado = 'ejecutada' AND (
                    NEW.monto + COALESCE((SELECT SUM(d.monto) FROM devolucion d WHERE d.estado = 'ejecutada'
                        AND (d.id_pago_venta = NEW.id_pago_venta OR d.id_pago_pedido = NEW.id_pago_pedido)), 0)
                        > COALESCE((SELECT p.monto FROM pago_venta p WHERE p.id_pago_venta = NEW.id_pago_venta),
                            (SELECT p.monto FROM pedido_pago p WHERE p.id_pago_pedido = NEW.id_pago_pedido))
                    OR (NEW.cantidad_base IS NOT NULL AND NOT EXISTS (SELECT 1 FROM movimiento_origen o JOIN movimiento_inventario m ON m.id_movimiento = o.id_movimiento
                        WHERE o.id_detalle_venta = NEW.id_detalle_venta AND m.id_lote = NEW.id_lote
                        GROUP BY o.id_detalle_venta HAVING SUM(m.cantidad) >= NEW.cantidad_base +
                            COALESCE((SELECT SUM(dd.cantidad_base) FROM devolucion dd WHERE dd.estado = 'ejecutada'
                                AND dd.id_detalle_venta = NEW.id_detalle_venta AND dd.id_lote = NEW.id_lote), 0))))",
                    'El reintegro acumulado no puede superar el pago ni las unidades vendidas del lote.'],
            ],
        ];
    }

    private function guard(string $table, string $event, array $rules): void
    {
        $sqlite = DB::getDriverName() === 'sqlite';
        $statements = implode("\n", array_map(function (array $rule) use ($sqlite): string {
            [$condition, $message] = $rule;
            $message = str_replace("'", "''", $message);

            return $sqlite ? "SELECT RAISE(ABORT, '{$message}') WHERE {$condition};"
                : "IF {$condition} THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$message}'; END IF;";
        }, $rules));
        $name = 'cm_'.strtolower($event).'_'.$table;
        DB::unprepared("CREATE TRIGGER {$name} BEFORE {$event} ON {$table} FOR EACH ROW BEGIN {$statements} END");
    }

    public function down(): void
    {
        throw new LogicException('Restaura el respaldo previo para conservar los controles de integridad comercial.');
    }
};
