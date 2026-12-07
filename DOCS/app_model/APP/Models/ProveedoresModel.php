<?php
declare(strict_types=1);

class ProveedoresModel extends Mysql
{
    public function __construct()
    {
        parent::__construct();
    }

    public function selectProveedores(): array
    {
        return $this->select_all(
            'SELECT id_proveedor, ruc, razon_social, nombre_contacto, telefono, correo, direccion, activo
             FROM proveedor WHERE eliminado_en IS NULL ORDER BY razon_social ASC'
        );
    }

    public function selectProveedor(int $idProveedor)
    {
        return $this->select(
            'SELECT id_proveedor, ruc, razon_social, nombre_contacto, telefono, correo, direccion, activo
             FROM proveedor WHERE id_proveedor = ? AND eliminado_en IS NULL',
            [$idProveedor]
        );
    }

    public function saveProveedor(int $idProveedor, array $data)
    {
        $exists = $this->select(
            'SELECT id_proveedor FROM proveedor WHERE ruc = ? AND id_proveedor != ? LIMIT 1',
            [$data['ruc'], $idProveedor]
        );
        if ($exists) {
            return RESPONSE_EXISTS;
        }

        try {
            if ($idProveedor === 0) {
                return $this->insert(
                    'INSERT INTO proveedor (ruc, razon_social, nombre_contacto, telefono, correo, direccion, activo)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$data['ruc'], $data['razon_social'], $data['nombre_contacto'], $data['telefono'], $data['correo'], $data['direccion'], $data['activo']]
                );
            }
            return $this->update(
                'UPDATE proveedor SET ruc = ?, razon_social = ?, nombre_contacto = ?, telefono = ?, correo = ?, direccion = ?, activo = ?
                 WHERE id_proveedor = ? AND eliminado_en IS NULL',
                [$data['ruc'], $data['razon_social'], $data['nombre_contacto'], $data['telefono'], $data['correo'], $data['direccion'], $data['activo'], $idProveedor]
            );
        } catch (Exception $e) {
            error_log('[ProveedoresModel] saveProveedor: ' . $e->getMessage());
            return false;
        }
    }

    public function deleteProveedor(int $idProveedor): bool
    {
        return $this->update(
            'UPDATE proveedor SET eliminado_en = NOW(), activo = 0 WHERE id_proveedor = ? AND eliminado_en IS NULL',
            [$idProveedor]
        );
    }

    public function getStats(): array
    {
        $row = $this->select(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN activo = 1 THEN 1 ELSE 0 END) AS activos,
                    SUM(CASE WHEN activo = 0 THEN 1 ELSE 0 END) AS inactivos
             FROM proveedor WHERE eliminado_en IS NULL'
        ) ?: [];
        return ['total' => (int) ($row['total'] ?? 0), 'activos' => (int) ($row['activos'] ?? 0), 'inactivos' => (int) ($row['inactivos'] ?? 0)];
    }
}