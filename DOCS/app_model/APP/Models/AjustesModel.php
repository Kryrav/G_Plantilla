<?php
declare(strict_types=1);

/**
 * Ajustes de inventario.
 *
 * El stock se recalcula dentro de una transaccion con SELECT ... FOR UPDATE,
 * de modo que dos ajustes simultaneos no se pisen.
 */
class AjustesModel extends Mysql
{
    /** Debe coincidir con el ENUM de movimiento_inventario.tipo. */
    private const TIPOS_AJUSTE = ['ajuste_entrada', 'ajuste_salida'];

    public function __construct()
    {
        parent::__construct();
    }

    public function productos(): array
    {
        return $this->select_all(
            'SELECT p.id_producto, p.nombre, COALESCE(s.cantidad_disponible, 0) stock
             FROM producto p
             LEFT JOIN stock_actual s ON s.id_producto = p.id_producto AND s.id_sucursal = 1
             WHERE p.activo = 1 AND p.eliminado_en IS NULL
             ORDER BY p.nombre'
        );
    }

    /**
     * Registra un ajuste de stock.
     *
     * @param string $tipo Solo 'ajuste_entrada' o 'ajuste_salida'. Cualquier
     *                     otro valor se rechaza: antes caia en la rama de
     *                     suma y era posible crear stock desde cero.
     * @param int    $q    Cantidad, siempre >= 1.
     */
    public function guardar($u, $p, $tipo, $q, $motivo): bool
    {
        if (!in_array($tipo, self::TIPOS_AJUSTE, true)) {
            return false;
        }
        $p = (int) $p;
        $q = (int) $q;
        if ($p <= 0 || $q < 1) {
            return false;
        }

        $producto = $this->select('SELECT id_producto FROM producto WHERE id_producto = ? AND eliminado_en IS NULL', [$p]);
        if (!$producto) {
            return false;
        }

        if (!$this->beginTransaction()) {
            return false;
        }

        try {
            Inventario::mover($p, (int)$u, $tipo, $q, null, $motivo);            $this->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollback();
            error_log('[AjustesModel] guardar: ' . $e->getMessage());
            return false;
        }
    }
}
