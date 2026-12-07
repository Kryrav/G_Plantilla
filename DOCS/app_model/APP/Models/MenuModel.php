<?php
/**
 * MenuModel.php - Modelo de gestión del menú lateral
 * Sistema CleanMVC - Menú independiente de módulos
 *
 * Gestiona la tabla `menu_item` que define la estructura del sidebar.
 * Permite reorganizar el menú sin modificar la tabla `modulo`.
 *
 * Convención: Controllers/Menu.php -> Models/MenuModel.php
 *
 * Relaciones:
 *   - modulo (menu_item.modulo_id -> modulo.idmodulo) opcional
 *   - menu_item (menu_item.parent_id -> menu_item.idmenu_item) jerarquía
 *
 * v1.0 (2026-09-05): Creación del modelo con CRUD completo.
 */

class MenuModel extends BaseModel
{
    protected $table = 'menu_item';
    protected $primaryKey = 'idmenu_item';

    protected $allowedFields = [
        'modulo_id', 'parent_id', 'titulo', 'icono',
        'ruta', 'orden', 'visible', 'implemented', 'status'
    ];

    protected $rules = [
        'titulo'      => 'required|min:2|max:60',
        'icono'       => 'max:30',
        'ruta'        => 'max:60',
        'orden'       => 'int',
        'visible'     => 'required|int',
        'implemented' => 'required|int',
        'status'      => 'required|int',
    ];

    public function __construct()
    {
        parent::__construct();
    }

    /* ====================================================================
     * LECTURAS
     * ================================================================== */

    /**
     * Lista completa ordenada por orden (para DataTables).
     * Incluye información del módulo asociado (si existe).
     */
    public function selectMenuItems(): array
    {
        try {
            return $this->select_all(
                "SELECT mi.*, m.titulo AS modulo_titulo, m.ruta AS modulo_ruta
                 FROM menu_item mi
                 LEFT JOIN modulo m ON mi.modulo_id = m.idmodulo
                 WHERE mi.status != 10
                 ORDER BY mi.orden ASC, mi.idmenu_item ASC"
            );
        } catch (Exception $e) {
            error_log("[MenuModel] selectMenuItems: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Elemento por PK con info del módulo y título del padre (para el modal ver).
     */
    public function selectMenuItem(int $id)
    {
        try {
            return $this->select(
                "SELECT mi.*, m.titulo AS modulo_titulo, m.ruta AS modulo_ruta,
                        p.titulo AS padre_titulo
                 FROM menu_item mi
                 LEFT JOIN modulo m ON mi.modulo_id = m.idmodulo
                 LEFT JOIN menu_item p ON mi.parent_id = p.idmenu_item
                 WHERE mi.idmenu_item = ?",
                [$id]
            );
        } catch (Exception $e) {
            error_log("[MenuModel] selectMenuItem: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Árbol jerárquico padre→hijos (para renderizado del sidebar).
     * Retorna array indexado por idmenu_item con 'children' anidados.
     */
    public function selectMenuTree(): array
    {
        try {
            $rows = $this->select_all(
                "SELECT idmenu_item, modulo_id, parent_id, titulo, icono, ruta, orden, visible, implemented, status
                 FROM menu_item
                 WHERE status != 10
                 ORDER BY orden ASC, idmenu_item ASC"
            );

            $flat = [];
            foreach ($rows as $r) {
                $id = (int)$r['idmenu_item'];
                $flat[$id] = [
                    'id'          => $id,
                    'modulo_id'   => isset($r['modulo_id']) ? (int)$r['modulo_id'] : null,
                    'parent_id'   => isset($r['parent_id']) ? (int)$r['parent_id'] : null,
                    'titulo'      => $r['titulo'],
                    'icono'       => $r['icono'] ?? 'fa-cube',
                    'ruta'        => $r['ruta'] ?? '#',
                    'orden'       => (int)$r['orden'],
                    'visible'     => (int)$r['visible'] === 1,
                    'implemented' => (int)$r['implemented'] === 1,
                    'children'    => [],
                ];
            }

            $items = [];
            foreach ($flat as $id => &$item) {
                $parentId = $item['parent_id'];
                if ($parentId !== null && isset($flat[$parentId])) {
                    $flat[$parentId]['children'][] = &$item;
                } else {
                    $items[$id] = &$item;
                }
            }
            unset($item);

            return $items;
        } catch (Exception $e) {
            error_log("[MenuModel] selectMenuTree: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Conteo para DataTables serverSide (con búsqueda global).
     */
    public function countMenuItems(string $search = ''): int
    {
        try {
            $sql = "SELECT COUNT(*) AS total FROM menu_item WHERE status != 10";
            $params = [];
            if (trim($search) !== '') {
                $sql .= " AND (titulo LIKE ? OR ruta LIKE ? OR icono LIKE ?)";
                $like = '%' . $search . '%';
                $params = [$like, $like, $like];
            }
            $row = $this->select($sql, $params);
            return (int)($row['total'] ?? 0);
        } catch (Exception $e) {
            error_log("[MenuModel] countMenuItems: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Listado paginado serverSide (DataTables).
     */
    public function selectMenuItemsPaginated(int $start, int $length, string $search, string $orderCol, string $orderDir): array
    {
        try {
            $allowedOrder = ['idmenu_item', 'titulo', 'ruta', 'icono', 'orden', 'status', 'implemented'];
            if (!in_array($orderCol, $allowedOrder, true)) {
                $orderCol = 'orden';
            }
            $orderDir = strtoupper($orderDir) === 'DESC' ? 'DESC' : 'ASC';
            $start = max(0, $start);
            $length = (int)$length;
            if ($length <= 0 || $length > 100) { $length = 10; }

            $sql = "SELECT mi.*, m.titulo AS modulo_titulo
                    FROM menu_item mi
                    LEFT JOIN modulo m ON mi.modulo_id = m.idmodulo
                    WHERE mi.status != 10";
            $params = [];
            if (trim($search) !== '') {
                $sql .= " AND (mi.titulo LIKE ? OR mi.ruta LIKE ? OR mi.icono LIKE ?)";
                $like = '%' . $search . '%';
                $params = [$like, $like, $like];
            }
            $sql .= " ORDER BY mi.{$orderCol} {$orderDir} LIMIT ? OFFSET ?";
            $params[] = $length;
            $params[] = $start;

            return $this->select_all($sql, $params);
        } catch (Exception $e) {
            error_log("[MenuModel] selectMenuItemsPaginated: " . $e->getMessage());
            return [];
        }
    }

    /* ====================================================================
     * ESCRITURA
     * ================================================================== */

    /**
     * Crear elemento del menú.
     */
    public function insertMenuItem(array $data)
    {
        try {
            $errors = $this->validate($data);
            if (!empty($errors)) {
                return ['status' => RESPONSE_ERROR, 'message' => 'Errores de validación', 'errors' => $errors];
            }

            // Normalizar ruta
            if (!empty($data['ruta']) && $data['ruta'][0] !== '/' && $data['ruta'] !== '#') {
                $data['ruta'] = '/' . $data['ruta'];
            }
            if (isset($data['ruta'])) {
                $data['ruta'] = strtolower(trim($data['ruta']));
            }
            // Normalizar icono
            if (!empty($data['icono']) && strpos($data['icono'], 'fa-') === false) {
                $data['icono'] = 'fa-' . $data['icono'];
            }

            $sql = "INSERT INTO menu_item (modulo_id, parent_id, titulo, icono, ruta, orden, visible, implemented, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $params = [
                !empty($data['modulo_id']) ? (int)$data['modulo_id'] : null,
                !empty($data['parent_id']) ? (int)$data['parent_id'] : null,
                $data['titulo'],
                $data['icono'] ?? 'fa-cube',
                $data['ruta'] ?? '#',
                (int)($data['orden'] ?? 0),
                !empty($data['visible']) ? 1 : 0,
                !empty($data['implemented']) ? 1 : 0,
                (int)($data['status'] ?? 1),
            ];
            $id = $this->insert($sql, $params);
            if ($id === false) {
                return ['status' => RESPONSE_ERROR, 'message' => 'No fue posible guardar el elemento'];
            }
            return ['status' => RESPONSE_SUCCESS, 'message' => 'Elemento creado', 'data' => ['id' => $id]];
        } catch (Exception $e) {
            error_log("[MenuModel] insertMenuItem: " . $e->getMessage());
            return ['status' => RESPONSE_ERROR, 'message' => 'Error al guardar'];
        }
    }

    /**
     * Actualizar elemento del menú.
     */
    public function updateMenuItem(int $id, array $data)
    {
        try {
            $existe = $this->select("SELECT idmenu_item FROM menu_item WHERE idmenu_item = ?", [$id]);
            if (empty($existe)) {
                return ['status' => RESPONSE_NOT_FOUND, 'message' => 'Elemento no encontrado'];
            }

            // Normalizar ruta
            if (!empty($data['ruta']) && $data['ruta'][0] !== '/' && $data['ruta'] !== '#') {
                $data['ruta'] = '/' . $data['ruta'];
            }
            if (isset($data['ruta'])) {
                $data['ruta'] = strtolower(trim($data['ruta']));
            }
            // Normalizar icono
            if (!empty($data['icono']) && strpos($data['icono'], 'fa-') === false) {
                $data['icono'] = 'fa-' . $data['icono'];
            }

            $sql = "UPDATE menu_item SET modulo_id=?, parent_id=?, titulo=?, icono=?, ruta=?, orden=?, visible=?, implemented=?, status=? WHERE idmenu_item=?";
            $params = [
                !empty($data['modulo_id']) ? (int)$data['modulo_id'] : null,
                !empty($data['parent_id']) ? (int)$data['parent_id'] : null,
                $data['titulo'],
                $data['icono'] ?? 'fa-cube',
                $data['ruta'] ?? '#',
                (int)($data['orden'] ?? 0),
                !empty($data['visible']) ? 1 : 0,
                !empty($data['implemented']) ? 1 : 0,
                (int)($data['status'] ?? 1),
                $id
            ];
            $ok = $this->update($sql, $params);
            return $ok
                ? ['status' => RESPONSE_SUCCESS, 'message' => 'Elemento actualizado']
                : ['status' => RESPONSE_ERROR, 'message' => 'No fue posible actualizar'];
        } catch (Exception $e) {
            error_log("[MenuModel] updateMenuItem: " . $e->getMessage());
            return ['status' => RESPONSE_ERROR, 'message' => 'Error al actualizar'];
        }
    }

    /**
     * Soft delete (status=10).
     * No permite eliminar elementos base (id<=8, menú canónico) ni con hijos.
     */
    public function deleteMenuItem(int $id): array
    {
        try {
            if ($id <= 8) {
                return ['success' => false, 'message' => 'Los elementos base del sistema no pueden eliminarse'];
            }
            // Verificar hijos activos
            $hijos = $this->select(
                "SELECT COUNT(*) AS total FROM menu_item WHERE parent_id = ? AND status != 10",
                [$id]
            );
            if (!empty($hijos) && (int)$hijos['total'] > 0) {
                return ['success' => false, 'message' => 'No se puede eliminar: tiene elementos hijos. Primero reorganice o elimine los hijos.'];
            }
            $ok = $this->update("UPDATE menu_item SET status=10 WHERE idmenu_item=?", [$id]);
            return $ok
                ? ['success' => true, 'message' => 'Elemento eliminado']
                : ['success' => false, 'message' => 'No se pudo eliminar'];
        } catch (Exception $e) {
            error_log("[MenuModel] deleteMenuItem: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error en BD'];
        }
    }

    /**
     * Override: soft delete en lugar de borrado físico.
     */
    public function deleteById($id): bool
    {
        $sql = "UPDATE {$this->table} SET status = 10 WHERE {$this->primaryKey} = ?";
        return $this->update($sql, [$id]);
    }

    /**
     * Reordenar múltiples elementos (para drag & drop).
     * Espera array de ['id'=>int, 'orden'=>int, 'parent_id'=>int|null].
     */
    public function reorder(array $items): bool
    {
        try {
            $this->beginTransaction();
            foreach ($items as $item) {
                $id = (int)$item['id'];
                $orden = (int)$item['orden'];
                $parentId = isset($item['parent_id']) ? (int)$item['parent_id'] : null;
                $this->update(
                    "UPDATE menu_item SET orden=?, parent_id=? WHERE idmenu_item=?",
                    [$orden, $parentId, $id]
                );
            }
            $this->commit();
            return true;
        } catch (Exception $e) {
            $this->rollback();
            error_log("[MenuModel] reorder: " . $e->getMessage());
            return false;
        }
    }

    /* ====================================================================
     * LOOKUPS (para selects)
     * ================================================================== */

    /**
     * Todos los módulos activos (para select de vinculación).
     * Incluye icono/ruta para que el modal auto-complete el enlace del hijo.
     */
    public function selectAllModulos(): array
    {
        try {
            return $this->select_all(
                "SELECT idmodulo, titulo, ruta, icono FROM modulo WHERE status != 10 ORDER BY titulo ASC"
            );
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Módulos sin menú asignado (disponibles para vincular).
     */
    public function selectModulosDisponibles(): array
    {
        try {
            return $this->select_all(
                "SELECT m.idmodulo, m.titulo, m.ruta
                 FROM modulo m
                 WHERE m.status != 10
                 AND m.idmodulo NOT IN (
                     SELECT modulo_id FROM menu_item
                     WHERE modulo_id IS NOT NULL AND status != 10
                 )
                 ORDER BY m.titulo ASC"
            );
        } catch (Exception $e) {
            error_log("[MenuModel] selectModulosDisponibles: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Elementos padre disponibles (para select de jerarquía).
     * REGLA 2 NIVELES: solo raíces (parent_id IS NULL). Un hijo nunca puede ser
     * padre porque el sidebar no renderiza 3er nivel (nietos invisibles).
     * Excluye el elemento actual (para evitar auto-referencia).
     */
    public function selectParents(int $excludeId = 0): array
    {
        try {
            $sql = "SELECT idmenu_item, titulo FROM menu_item WHERE status != 10 AND parent_id IS NULL";
            $params = [];
            if ($excludeId > 0) {
                $sql .= " AND idmenu_item != ?";
                $params[] = $excludeId;
            }
            $sql .= " ORDER BY orden ASC";
            return $this->select_all($sql, $params);
        } catch (Exception $e) {
            return [];
        }
    }
}
