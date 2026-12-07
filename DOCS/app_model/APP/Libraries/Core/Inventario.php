<?php
declare(strict_types=1);

/** Única escritura de stock del código de aplicación. El llamador conserva la transacción. */
final class Inventario
{
    public static function asegurar(int $product): void
    {
        if (!Conexion::conect()->inTransaction()) throw new LogicException('Inventario requiere transacción.');
        $p = Operacion::sql('SELECT id_producto FROM producto WHERE id_producto=? AND eliminado_en IS NULL FOR UPDATE', [$product])->fetch();
        if (!$p) throw new DomainException('Producto no disponible.');
        Operacion::sql('INSERT INTO stock_actual(id_producto,id_sucursal,cantidad_disponible) VALUES(?,?,0)
            ON DUPLICATE KEY UPDATE id_producto=id_producto', [$product, Operacion::SUCURSAL]);
    }

    public static function mover(int $product, int $user, string $type, $quantity, ?string $reference, string $reason): void
    {
        if ($user <= 0 || !in_array($type, ['entrada','salida','ajuste_entrada','ajuste_salida'], true)) throw new DomainException('Movimiento inválido.');
        $quantity = (string)$quantity;
        if (!preg_match('/^\d{1,12}(?:\.\d{1,3})?$/D', $quantity) || (float)$quantity <= 0) throw new DomainException('Cantidad inválida.');
        self::asegurar($product);
        $out = in_array($type, ['salida','ajuste_salida'], true);
        $sql = $out
            ? 'UPDATE stock_actual SET cantidad_disponible=cantidad_disponible-? WHERE id_producto=? AND id_sucursal=? AND cantidad_disponible>=?'
            : 'UPDATE stock_actual SET cantidad_disponible=cantidad_disponible+? WHERE id_producto=? AND id_sucursal=?';
        $args = [$quantity, $product, Operacion::SUCURSAL];
        if ($out) $args[] = $quantity;
        if (Operacion::sql($sql, $args)->rowCount() !== 1) throw new DomainException('Stock insuficiente.');
        Operacion::sql('INSERT INTO movimiento_inventario(id_producto,id_usuario,id_sucursal,tipo,cantidad,referencia,motivo) VALUES(?,?,?,?,?,?,?)',
            [$product, $user, Operacion::SUCURSAL, $type, $quantity, $reference, $reason]);
    }
}
