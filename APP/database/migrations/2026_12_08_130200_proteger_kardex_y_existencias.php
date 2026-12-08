<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $reglas = [
            'producto' => [['NEW.precio_compra < 0 OR NEW.precio_venta < 0', 'Los precios del producto no pueden ser negativos.']],
            'producto_presentacion' => [[
                'NEW.unidades_por_presentacion <= 0 OR NEW.descuento_pct NOT BETWEEN 0 AND 100 OR NEW.precio < 0 OR NEW.umbral <= 0',
                'La conversión, el precio, el umbral o el descuento de la presentación son inválidos.',
            ]],
            'entrada_inventario' => [['NEW.total_compra < 0', 'El total de compra no puede ser negativo.']],
            'detalle_entrada_inventario' => [[
                'NEW.cantidad_paquetes <= 0 OR NEW.unidades_por_paquete <= 0 OR NEW.total_unidades_base <= 0'
                    .' OR NEW.total_unidades_base <> ROUND(NEW.cantidad_paquetes * NEW.unidades_por_paquete, 3)'
                    .' OR NEW.costo_por_paquete < 0 OR NEW.costo_por_unidad_base < 0 OR NEW.subtotal < 0',
                'El detalle contiene cantidades, conversión o costos inválidos.',
            ]],
            'lote_inventario' => [
                ['NEW.cantidad_disponible < 0 OR NEW.costo_unitario < 0', 'El lote quedaría con un saldo o costo negativo.'],
                [
                    "NEW.id_detalle_entrada IS NOT NULL AND NOT EXISTS (
                        SELECT 1 FROM detalle_entrada_inventario detalle
                        WHERE detalle.id_detalle_entrada = NEW.id_detalle_entrada
                        AND COALESCE(detalle.lote, '') = COALESCE(NEW.codigo_lote, '')
                        AND COALESCE(detalle.fecha_vencimiento, '') = COALESCE(NEW.fecha_vencimiento, '')
                        AND detalle.costo_por_unidad_base = NEW.costo_unitario
                    )",
                    'El código, vencimiento y costo del lote deben coincidir con el detalle de entrada.',
                ],
            ],
            'stock_actual' => [['NEW.cantidad_disponible < 0 OR NEW.stock_minimo < 0', 'El stock quedaría por debajo de cero.']],
            'detalle_merma_inventario' => [
                ['NEW.cantidad <= 0 OR NEW.costo_unitario < 0', 'La cantidad o el costo de la merma es inválido.'],
                [
                    'NOT EXISTS (SELECT 1 FROM lote_inventario WHERE id_lote = NEW.id_lote
                        AND COALESCE(costo_unitario, -1) = COALESCE(NEW.costo_unitario, -1))',
                    'Registra el costo unitario del lote en la merma.',
                ],
            ],
            'merma_inventario' => [[
                "NEW.estado = 'confirmada' AND (NEW.aprobado_por IS NULL OR NEW.confirmado_en IS NULL)",
                'Registra el responsable y la fecha antes de confirmar la merma.',
            ]],
        ];

        foreach ($reglas as $tabla => $condiciones) {
            $creacion = $condiciones;
            $edicion = $condiciones;
            if ($tabla === 'lote_inventario') {
                $creacion[] = ['NEW.cantidad_disponible <> 0', 'Registra el saldo inicial con un movimiento de inventario.'];
                $edicion[] = [
                    "(COALESCE(OLD.id_detalle_entrada, 0) <> COALESCE(NEW.id_detalle_entrada, 0)
                        OR COALESCE(OLD.codigo_lote, '') <> COALESCE(NEW.codigo_lote, '')
                        OR COALESCE(OLD.fecha_vencimiento, '') <> COALESCE(NEW.fecha_vencimiento, '')
                        OR COALESCE(OLD.costo_unitario, -1) <> COALESCE(NEW.costo_unitario, -1))
                    AND EXISTS (SELECT 1 FROM movimiento_inventario WHERE id_lote = OLD.id_lote)",
                    'Los datos de origen de un lote con movimientos son históricos.',
                ];
            }
            if ($tabla === 'detalle_entrada_inventario') {
                $edicion[] = [
                    'EXISTS (SELECT 1 FROM lote_inventario WHERE id_detalle_entrada = OLD.id_detalle_entrada)',
                    'El detalle ya tiene un lote. Usa una reversión para corregir la entrada.',
                ];
            }
            if ($tabla === 'detalle_merma_inventario') {
                $edicion[] = [
                    'EXISTS (SELECT 1 FROM movimiento_inventario WHERE id_detalle_merma = OLD.id_detalle_merma)',
                    'La merma ya tiene un movimiento registrado.',
                ];
            }
            if ($tabla === 'entrada_inventario') {
                array_push($edicion, ...$this->reversionDocumento('entrada'));
            }
            if ($tabla === 'merma_inventario') {
                array_push($edicion, ...$this->reversionDocumento('merma'));
                $edicion[] = [
                    "OLD.estado = 'confirmada' AND NEW.estado NOT IN ('confirmada', 'anulada')",
                    'Una merma confirmada solo puede mantenerse o anularse.',
                ];
            }
            $this->trigger($tabla.'_validar_alta', 'BEFORE INSERT', $tabla, $this->validar($creacion));
            $this->trigger($tabla.'_validar_cambio', 'BEFORE UPDATE', $tabla, $this->validar($edicion));
        }

        $this->trigger('movimiento_validar_alta', 'BEFORE INSERT', 'movimiento_inventario', $this->validar($this->reglasMovimiento()));
        $this->trigger('movimiento_prohibir_cambio', 'BEFORE UPDATE', 'movimiento_inventario',
            $this->validar([['1 = 1', 'El kardex se corrige con un movimiento de reversión.']]));
        $this->trigger('movimiento_prohibir_borrado', 'BEFORE DELETE', 'movimiento_inventario',
            $this->validar([['1 = 1', 'El kardex se corrige con un movimiento de reversión.']]));
        $this->trigger('movimiento_proyectar_saldos', 'AFTER INSERT', 'movimiento_inventario', $this->proyeccion());
    }

    private function reglasMovimiento(): array
    {
        return [
            ['NEW.cantidad <= 0', 'La cantidad del movimiento debe ser mayor que cero.'],
            [
                'NEW.id_detalle_entrada IS NOT NULL AND NOT EXISTS (
                    SELECT 1 FROM lote_inventario
                    WHERE id_lote = NEW.id_lote AND id_detalle_entrada = NEW.id_detalle_entrada
                )',
                'El detalle indicado no corresponde al lote del movimiento.',
            ],
            [
                "NEW.tipo = 'entrada' AND NOT EXISTS (
                    SELECT 1 FROM detalle_entrada_inventario detalle
                    JOIN entrada_inventario entrada ON entrada.id_entrada = detalle.id_entrada
                    JOIN producto producto ON producto.id_producto = detalle.id_producto
                    JOIN lote_inventario lote ON lote.id_lote = NEW.id_lote
                    WHERE detalle.id_detalle_entrada = NEW.id_detalle_entrada
                    AND entrada.estado = 'registrada' AND detalle.total_unidades_base = NEW.cantidad
                    AND (producto.requiere_lote = 0 OR NULLIF(TRIM(lote.codigo_lote), '') IS NOT NULL)
                    AND (producto.requiere_vencimiento = 0 OR lote.fecha_vencimiento IS NOT NULL)
                )",
                'La recepción requiere su detalle, la cantidad total y las condiciones de lote del producto.',
            ],
            [
                "NEW.tipo = 'salida' AND EXISTS (
                    SELECT 1 FROM lote_inventario lote
                    JOIN producto producto ON producto.id_producto = lote.id_producto
                    WHERE lote.id_lote = NEW.id_lote AND (
                        lote.bloqueado = 1 OR producto.activo = 0 OR producto.eliminado_en IS NOT NULL
                        OR lote.fecha_vencimiento < DATE(NEW.fecha_movimiento)
                        OR (producto.requiere_lote = 1 AND NULLIF(TRIM(lote.codigo_lote), '') IS NULL)
                        OR (producto.requiere_vencimiento = 1 AND lote.fecha_vencimiento IS NULL)
                    )
                )",
                'El lote está vencido, bloqueado o carece de la información obligatoria para la venta.',
            ],
            [
                "NEW.id_detalle_merma IS NOT NULL AND (NEW.tipo <> 'ajuste_salida' OR NEW.reversa_de IS NOT NULL OR NOT EXISTS (
                    SELECT 1 FROM detalle_merma_inventario detalle
                    JOIN merma_inventario merma ON merma.id_merma = detalle.id_merma
                    WHERE detalle.id_detalle_merma = NEW.id_detalle_merma AND detalle.cantidad = NEW.cantidad
                    AND merma.estado = 'confirmada'
                ))",
                'El ajuste debe corresponder a la cantidad de una merma confirmada.',
            ],
            [
                "NEW.reversa_de IS NOT NULL AND NOT EXISTS (
                    SELECT 1 FROM movimiento_inventario original
                    WHERE original.id_movimiento = NEW.reversa_de AND original.id_lote = NEW.id_lote
                    AND original.cantidad = NEW.cantidad AND original.reversa_de IS NULL
                    AND NEW.tipo = CASE WHEN original.tipo IN ('entrada', 'ajuste_entrada')
                        THEN 'ajuste_salida' ELSE 'ajuste_entrada' END
                )",
                'La reversión debe compensar exactamente el movimiento original del mismo lote.',
            ],
        ];
    }

    private function reversionDocumento(string $documento): array
    {
        if ($documento === 'entrada') {
            $origen = "detalle_entrada_inventario detalle ON detalle.id_detalle_entrada = movimiento.id_detalle_entrada
                WHERE detalle.id_entrada = OLD.id_entrada AND movimiento.tipo = 'entrada'";
        } else {
            $origen = 'detalle_merma_inventario detalle ON detalle.id_detalle_merma = movimiento.id_detalle_merma
                WHERE detalle.id_merma = OLD.id_merma';
        }

        return [
            ["OLD.estado = 'anulada' AND NEW.estado <> 'anulada'", 'El documento anulado conserva su estado.'],
            [
                "NEW.estado = 'anulada' AND OLD.estado <> 'anulada' AND EXISTS (
                    SELECT 1 FROM movimiento_inventario movimiento JOIN $origen
                    AND NOT EXISTS (SELECT 1 FROM movimiento_inventario reverso WHERE reverso.reversa_de = movimiento.id_movimiento)
                )",
                'Revierte los movimientos del documento antes de anularlo.',
            ],
        ];
    }

    private function proyeccion(): string
    {
        $delta = "CASE WHEN NEW.tipo IN ('entrada', 'ajuste_entrada') THEN NEW.cantidad ELSE -NEW.cantidad END";
        $insertar = DB::getDriverName() === 'sqlite'
            ? 'ON CONFLICT (id_producto, id_sucursal) DO NOTHING'
            : 'ON DUPLICATE KEY UPDATE id_producto = stock_actual.id_producto';

        return "UPDATE lote_inventario SET cantidad_disponible = ROUND(cantidad_disponible + ($delta), 3),
                    updated_at = CURRENT_TIMESTAMP WHERE id_lote = NEW.id_lote;
                INSERT INTO stock_actual (id_producto, id_sucursal, cantidad_disponible, stock_minimo)
                    VALUES (NEW.id_producto, NEW.id_sucursal, 0, 0) $insertar;
                UPDATE stock_actual SET cantidad_disponible = ROUND(cantidad_disponible + ($delta), 3),
                    ultima_actualizacion = CURRENT_TIMESTAMP
                    WHERE id_producto = NEW.id_producto AND id_sucursal = NEW.id_sucursal;";
    }

    private function validar(array $reglas): string
    {
        $sqlite = DB::getDriverName() === 'sqlite';

        return implode("\n", array_map(function (array $regla) use ($sqlite) {
            [$condicion, $mensaje] = $regla;
            $mensaje = str_replace("'", "''", $mensaje);

            return $sqlite
                ? "SELECT RAISE(ABORT, '$mensaje') WHERE $condicion;"
                : "IF $condicion THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '$mensaje'; END IF;";
        }, $reglas));
    }

    private function trigger(string $nombre, string $evento, string $tabla, string $cuerpo): void
    {
        DB::unprepared("CREATE TRIGGER $nombre $evento ON $tabla FOR EACH ROW BEGIN $cuerpo END");
    }

    public function down(): void
    {
        throw new LogicException('El kardex conserva sus controles al actualizar. Restaura el respaldo para volver al esquema anterior.');
    }
};
