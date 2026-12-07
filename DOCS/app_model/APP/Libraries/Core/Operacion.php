<?php
declare(strict_types=1);

/** Operaciones monetarias y de inventario de la sucursal local. */
final class Operacion
{
    public const SUCURSAL = 1;

    public static function sql(string $sql, array $values = []): PDOStatement
    {
        $statement = Conexion::conect()->prepare($sql);
        $statement->execute($values);
        return $statement;
    }

    public static function dinero($value): int
    {
        if (is_float($value)) {
            if (!is_finite($value) || abs($value - round($value, 2)) > 0.000001) {
                throw new DomainException('Importe inválido: use como máximo dos decimales.');
            }
            $value = number_format($value, 2, '.', '');
        }
        if (!is_string($value) && !is_int($value)) throw new DomainException('Importe inválido.');
        $value = str_replace(',', '.', trim((string)$value));
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $value)) {
            throw new DomainException('Importe inválido: no use separadores de miles.');
        }
        $parts = explode('.', $value);
        return (int)$parts[0] * 100 + (int)str_pad($parts[1] ?? '', 2, '0');
    }

    public static function decimal(int $cents): string
    {
        if ($cents < 0 || $cents > 999999999999) throw new DomainException('Importe fuera de rango.');
        return intdiv($cents, 100) . '.' . str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function entero($value): int
    {
        $n = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 9999999]]);
        if ($n === false) throw new DomainException('Producto o cantidad inválida.');
        return $n;
    }

    public static function clave($value): string
    {
        if (!is_string($value) || !preg_match('/^[a-zA-Z0-9_-]{16,80}$/D', $value)) {
            throw new DomainException('Recargue el formulario para obtener una clave de operación válida.');
        }
        return $value;
    }

    public static function transaccion(callable $work)
    {
        $guard = new Mysql();
        $guard->beginTransaction();
        try {
            $result = $work();
            if (!$guard->commit()) throw new RuntimeException('No se pudo confirmar la operación.');
            return $result;
        } catch (Throwable $e) {
            if ($guard->inTransaction()) $guard->rollback();
            throw $e;
        }
    }

    public static function unica(int $user, string $operation, $key, array $payload, callable $work)
    {
        $key = self::clave($key);
        $hash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
        return self::transaccion(function () use ($user, $operation, $key, $hash, $work) {
            self::sql('INSERT INTO operacion_idempotente(id_usuario,operacion,clave,huella) VALUES(?,?,?,?)
                ON DUPLICATE KEY UPDATE clave=clave', [$user, $operation, $key, $hash]);
            $row = self::sql('SELECT huella,resultado FROM operacion_idempotente
                WHERE id_usuario=? AND operacion=? AND clave=? FOR UPDATE', [$user, $operation, $key])->fetch(PDO::FETCH_ASSOC);
            if (!hash_equals($row['huella'], $hash)) throw new DomainException('La clave ya pertenece a otra operación. Consulte su resultado.');
            if ($row['resultado'] !== null) return json_decode($row['resultado'], true, 512, JSON_THROW_ON_ERROR);
            $result = $work();
            self::sql('UPDATE operacion_idempotente SET resultado=? WHERE id_usuario=? AND operacion=? AND clave=?',
                [json_encode($result, JSON_THROW_ON_ERROR), $user, $operation, $key]);
            return $result;
        });
    }

    public static function cliente(int $id): void
    {
        if (!self::sql('SELECT id_cliente FROM cliente WHERE id_cliente=? AND activo=1 AND eliminado_en IS NULL', [$id])->fetch()) {
            throw new DomainException('Seleccione un cliente activo.');
        }
    }

    public static function medio(int $id): array
    {
        $row = self::sql('SELECT id_forma_pago,nombre,es_efectivo FROM forma_pago WHERE id_forma_pago=? AND activo=1', [$id])->fetch(PDO::FETCH_ASSOC);
        if (!$row || $row['es_efectivo'] === null) throw new DomainException('Forma de pago no disponible o sin configurar.');
        if (mb_strtolower(trim($row['nombre'])) === 'crédito' || mb_strtolower(trim($row['nombre'])) === 'credito') {
            throw new DomainException('Crédito requiere un proceso de cuenta por cobrar; seleccione otro medio.');
        }
        return $row;
    }

    public static function cambio(int $amount, int $received, array $method): int
    {
        if ($amount <= 0 || $received < $amount) throw new DomainException('El recibido debe cubrir el importe a cobrar.');
        if (!(int)$method['es_efectivo'] && $received !== $amount) {
            throw new DomainException('El pago electrónico debe coincidir con el importe; no genera cambio en efectivo.');
        }
        return $received - $amount;
    }

    /** Debe llamarse dentro de la misma transacción del cobro o cierre. */
    public static function caja(int $user): array
    {
        $box = self::sql("SELECT * FROM caja_sesion WHERE id_usuario=? AND estado='abierta' AND (id_sucursal=? OR id_sucursal IS NULL) FOR UPDATE", [$user, self::SUCURSAL])->fetch(PDO::FETCH_ASSOC);
        if (!$box) throw new DomainException('Abra caja en la sucursal actual antes de cobrar.');
        return $box;
    }

    public static function movimientoCaja(array $box, int $user, array $method, string $type, int $amount, string $origin): void
    {
        self::sql('INSERT INTO caja_movimiento(id_sesion,id_usuario,id_forma_pago,tipo,monto,efectivo,origen) VALUES(?,?,?,?,?,?,?)',
            [$box['id_sesion'], $user, $method['id_forma_pago'], $type, self::decimal($amount), (int)$method['es_efectivo'], $origin]);
        if ($type === 'venta') self::sql('UPDATE caja_sesion SET total_ventas=total_ventas+? WHERE id_sesion=?', [self::decimal($amount), $box['id_sesion']]);
    }
}
