<?php
declare(strict_types=1);

class CategoriasModel extends Mysql
{
    public function __construct()
    {
        parent::__construct();
    }

    public function selectCategorias(): array
    {
        return $this->select_all(
            'SELECT id_categoria, nombre, descripcion, activo, fecha_reg
             FROM categoria
             WHERE eliminado_en IS NULL
             ORDER BY nombre ASC'
        );
    }

    public function selectCategoria(int $idCategoria)
    {
        return $this->select(
            'SELECT id_categoria, nombre, descripcion, activo
             FROM categoria
             WHERE id_categoria = ? AND eliminado_en IS NULL',
            [$idCategoria]
        );
    }

    public function saveCategoria(int $idCategoria, string $nombre, string $descripcion, int $activo)
    {
        $exists = $this->select(
            'SELECT id_categoria FROM categoria WHERE nombre = ? AND id_categoria != ? LIMIT 1',
            [$nombre, $idCategoria]
        );
        if ($exists) {
            return RESPONSE_EXISTS;
        }

        try {
            if ($idCategoria === 0) {
                return $this->insert(
                    'INSERT INTO categoria (nombre, descripcion, activo) VALUES (?, ?, ?)',
                    [$nombre, $descripcion !== '' ? $descripcion : null, $activo]
                );
            }

            return $this->update(
                'UPDATE categoria SET nombre = ?, descripcion = ?, activo = ?
                 WHERE id_categoria = ? AND eliminado_en IS NULL',
                [$nombre, $descripcion !== '' ? $descripcion : null, $activo, $idCategoria]
            );
        } catch (Exception $e) {
            error_log('[CategoriasModel] saveCategoria: ' . $e->getMessage());
            return false;
        }
    }

    public function deleteCategoria(int $idCategoria): bool
    {
        return $this->update(
            'UPDATE categoria SET eliminado_en = NOW(), activo = 0
             WHERE id_categoria = ? AND eliminado_en IS NULL',
            [$idCategoria]
        );
    }

    public function getStats(): array
    {
        $row = $this->select(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN activo = 1 THEN 1 ELSE 0 END) AS activos,
                    SUM(CASE WHEN activo = 0 THEN 1 ELSE 0 END) AS inactivos
             FROM categoria WHERE eliminado_en IS NULL'
        ) ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'activos' => (int) ($row['activos'] ?? 0),
            'inactivos' => (int) ($row['inactivos'] ?? 0),
        ];
    }
}