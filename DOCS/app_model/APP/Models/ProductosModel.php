<?php
declare(strict_types=1);

class ProductosModel extends Mysql
{
    public function __construct()
    {
        parent::__construct();
    }

    public function selectProductos(): array
    {
        return $this->select_all(
            'SELECT p.id_producto, p.codigo_barras, p.nombre, p.descripcion,
                    p.precio_compra, p.precio_venta, p.stock_minimo, p.activo,
                    p.id_unidad_medida,
                    COALESCE(s.cantidad_disponible, 0) AS stock_actual,
                    c.nombre AS categoria, pr.razon_social AS proveedor,
                    um.nombre AS unidad_nombre, um.abreviatura AS unidad_abreviatura
             FROM producto p
             INNER JOIN categoria c ON c.id_categoria = p.id_categoria
             LEFT JOIN proveedor pr ON pr.id_proveedor = p.id_proveedor_preferente
             LEFT JOIN unidad_medida um ON um.id = p.id_unidad_medida
             LEFT JOIN stock_actual s ON s.id_producto = p.id_producto AND s.id_sucursal = 1
             WHERE p.eliminado_en IS NULL
             ORDER BY p.nombre ASC'
        );
    }

    public function selectProducto(int $idProducto)
    {
        return $this->select(
            'SELECT p.id_producto, p.codigo_barras, p.nombre, p.descripcion, p.id_categoria,
                    p.id_proveedor_preferente, p.precio_compra, p.precio_venta,
                    p.stock_minimo, p.activo, p.id_unidad_medida,
                    COALESCE(s.cantidad_disponible, 0) AS stock_actual
             FROM producto p
             LEFT JOIN stock_actual s ON s.id_producto = p.id_producto AND s.id_sucursal = 1
             WHERE p.id_producto = ? AND p.eliminado_en IS NULL',
            [$idProducto]
        );
    }

    public function selectCategoriasActivas(): array
    {
        return $this->select_all(
            'SELECT id_categoria, nombre FROM categoria
             WHERE activo = 1 AND eliminado_en IS NULL ORDER BY nombre ASC'
        );
    }

    public function selectProveedoresActivos(): array
    {
        return $this->select_all(
            'SELECT id_proveedor, razon_social FROM proveedor
             WHERE activo = 1 AND eliminado_en IS NULL ORDER BY razon_social ASC'
        );
    }

    public function selectUnidadesActivas(): array
    {
        return $this->select_all(
            'SELECT id, nombre, abreviatura, valor FROM unidad_medida
             WHERE activo = 1 AND eliminado_en IS NULL ORDER BY nombre ASC'
        );
    }

    public function saveProducto(int $idProducto, array $data, int $usuario = 0)
    {
        $categoria = $this->select(
            'SELECT id_categoria FROM categoria WHERE id_categoria = ? AND activo = 1 AND eliminado_en IS NULL',
            [$data['id_categoria']]
        );
        if (!$categoria) {
            return 'invalid_category';
        }

        if ($data['id_proveedor_preferente'] !== null) {
            $proveedor = $this->select(
                'SELECT id_proveedor FROM proveedor WHERE id_proveedor = ? AND activo = 1 AND eliminado_en IS NULL',
                [$data['id_proveedor_preferente']]
            );
            if (!$proveedor) {
                return 'invalid_supplier';
            }
        }

        if ($data['id_unidad_medida'] !== null) {
            $unidad = $this->select(
                'SELECT id FROM unidad_medida WHERE id = ? AND activo = 1 AND eliminado_en IS NULL',
                [$data['id_unidad_medida']]
            );
            if (!$unidad) {
                return 'invalid_unit';
            }
        }

        if ($data['codigo_barras'] !== null) {
            $exists = $this->select(
                'SELECT id_producto FROM producto WHERE codigo_barras = ? AND id_producto != ? LIMIT 1',
                [$data['codigo_barras'], $idProducto]
            );
            if ($exists) {
                return RESPONSE_EXISTS;
            }
        }

        $this->beginTransaction();
        try {
            $values = [
                $data['codigo_barras'], $data['nombre'], $data['descripcion'],
                $data['id_categoria'], $data['id_unidad_medida'], $data['id_proveedor_preferente'],
                $data['precio_compra'], $data['precio_venta'],
                $data['stock_minimo'], $data['activo']
            ];
            if ($idProducto === 0) {
                $newId = $this->insert(
                    'INSERT INTO producto (codigo_barras, nombre, descripcion, id_categoria, id_unidad_medida, id_proveedor_preferente, precio_compra, precio_venta, stock_minimo, activo)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    $values
                );
                if ($newId === false) throw new RuntimeException('Producto no registrado.');
                $idProducto = (int) $newId;
                // Crea la fila de stock desde el inicio: sin ella el catálogo lo
                // pintaba como "Agotado" en rojo.
                if (!$this->setStock($idProducto, (int)$data['stock_inicial'], false, $usuario)) throw new RuntimeException('Stock inicial no registrado.');
            } else {
                if (!Operacion::sql('SELECT id_producto FROM producto WHERE id_producto=? AND eliminado_en IS NULL FOR UPDATE', [$idProducto])->fetch()) throw new DomainException('Producto no disponible.');
                $values[] = $idProducto;
                $this->update(
                    'UPDATE producto SET codigo_barras = ?, nombre = ?, descripcion = ?, id_categoria = ?, id_unidad_medida = ?, id_proveedor_preferente = ?, precio_compra = ?, precio_venta = ?, stock_minimo = ?, activo = ?
                     WHERE id_producto = ? AND eliminado_en IS NULL',
                    $values
                );
                if ($data['stock_inicial'] > 0) {
                    if (!$this->setStock($idProducto, (int)$data['stock_inicial'], true, $usuario)) throw new RuntimeException('Stock no registrado.');
                }
            }
            $this->commit(); return true;
        } catch (Throwable $e) {
            if ($this->inTransaction()) $this->rollback();
            error_log('[ProductosModel] saveProducto: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Fija el stock de un producto.
     * @param bool $sumar true = suma la cantidad al stock actual (aumentar stock).
     */
    public function setStock(int $idProducto, int $cantidad, bool $sumar = true, int $usuario = 0): bool
    {
        $usuario = $usuario ?: (int)($_SESSION['idUser'] ?? 0);
        try {
            return Operacion::transaccion(function() use ($idProducto,$cantidad,$sumar,$usuario) {
                if ($cantidad < 0 || ($sumar && $cantidad === 0)) throw new DomainException('Cantidad inválida.');
                Inventario::asegurar($idProducto);
                if (!$sumar) {
                    $actual=Operacion::sql('SELECT cantidad_disponible FROM stock_actual WHERE id_producto=? AND id_sucursal=? FOR UPDATE',[$idProducto,Operacion::SUCURSAL])->fetchColumn();
                    if ((float)$actual !== 0.0) throw new DomainException('El saldo inicial ya existe; registre una entrada o ajuste.');
                }
                if ($cantidad > 0) Inventario::mover($idProducto,$usuario,'ajuste_entrada',$cantidad,($sumar?'PROD-':'INICIAL-').$idProducto,$sumar?'Ingreso desde Productos':'Saldo inicial documentado al crear producto');
                return true;
            });
        } catch (Throwable $e) { error_log('[Productos stock] '.$e->getMessage()); return false; }
    }
    public function deleteProducto(int $idProducto): bool
    {
        return $this->update(
            'UPDATE producto SET eliminado_en = NOW(), activo = 0 WHERE id_producto = ? AND eliminado_en IS NULL',
            [$idProducto]
        );
    }

    public function getStats(): array
    {
        $row = $this->select(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN activo = 1 THEN 1 ELSE 0 END) AS activos,
                    SUM(CASE WHEN activo = 0 THEN 1 ELSE 0 END) AS inactivos,
                    SUM(CASE WHEN COALESCE(s.cantidad_disponible, 0) <= p.stock_minimo THEN 1 ELSE 0 END) AS stock_bajo
             FROM producto p
             LEFT JOIN stock_actual s ON s.id_producto = p.id_producto AND s.id_sucursal = 1
             WHERE p.eliminado_en IS NULL'
        ) ?: [];
        return [
            'total' => (int) ($row['total'] ?? 0),
            'activos' => (int) ($row['activos'] ?? 0),
            'inactivos' => (int) ($row['inactivos'] ?? 0),
            'stock_bajo' => (int) ($row['stock_bajo'] ?? 0),
        ];
    }
}