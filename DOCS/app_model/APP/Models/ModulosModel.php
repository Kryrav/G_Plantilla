<?php
/**
 * ModulosModel.php - Modelo de gestión de módulos del sistema
 * Sistema CleanMVC - Módulo de automatización (Fase 1)
 *
 * Gestiona la tabla `modulo` (identidad del módulo + enlace a permisos).
 * Responsabilidad: registro de módulos y ciclo de vida (crear, habilitar, eliminar lógico).
 * La presentación del sidebar vive en `menu_item` (Gestión Menú); MenuMap solo la lee.
 *
 * Tablas relacionadas:
 *   - permisos (moduloid FK -> modulo.idmodulo) con r/w/u/d
 *   - menu_item (modulo_id FK -> modulo.idmodulo, nullable) presentación
 */

class ModulosModel extends BaseModel
{
    protected $table = 'modulo';
    protected $primaryKey = 'idmodulo';

    protected $allowedFields = [
        'titulo', 'descripcion', 'ruta', 'icono', 'orden', 'parent_id', 'implemented', 'status', 'tipo'
    ];

    protected $rules = [
        'titulo'      => 'required|min:3|max:60|unique',
        'descripcion' => 'max:255',
        'ruta'        => 'required|min:1|max:60|unique',
        'icono'       => 'max:30',
        'orden'       => 'int',
        'status'      => 'required|int',
        'tipo'        => 'required'
    ];

    public function __construct()
    {
        parent::__construct();
    }

    /* ====================================================================
     * LECTURAS ESPECÍFICAS
     * ================================================================== */

    /**
     * Lista completa ordenada por `orden` (para sidebar o selects).
     * Filtra por status !=0 (lógico).
     */
    public function selectModulos(bool $soloActivos = false): array
    {
        try {
            // status 10 = eliminado (oculto), 1=activo y 0=inactivo ambos visibles
            $where = $soloActivos ? " WHERE status != 10 AND implemented = 1 " : " WHERE status != 10 ";
            return $this->select_all(
                "SELECT idmodulo, titulo, descripcion, ruta, icono, orden, parent_id, implemented, status, tipo
                 FROM modulo {$where}
                 ORDER BY orden ASC, idmodulo ASC"
            );
        } catch (Exception $e) {
            error_log("[ModulosModel] selectModulos: " . $e->getMessage());
            return [];
        }
    }

    public function selectModulo(int $id)
    {
        return $this->getById($id);
    }

    /**
     * Conteo para DataTables serverSide (con búsqueda global).
     */
    public function countModulos(string $search = ''): int
    {
        try {
            $sql = "SELECT COUNT(*) AS total FROM modulo WHERE status != 10";
            $params = [];
            if (trim($search) !== '') {
                $sql .= " AND (titulo LIKE ? OR descripcion LIKE ? OR ruta LIKE ? OR icono LIKE ?)";
                $like = '%' . $search . '%';
                $params = [$like, $like, $like, $like];
            }
            $row = $this->select($sql, $params);
            return (int)($row['total'] ?? 0);
        } catch (Exception $e) {
            error_log("[ModulosModel] countModulos: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Listado paginado serverSide (DataTables).
     */
    public function selectModulosPaginated(int $start, int $length, string $search, string $orderCol, string $orderDir): array
    {
        try {
            $allowedOrder = ['idmodulo','titulo','ruta','icono','orden','status','implemented'];
            // Mapear a columna real con prefijo si es necesario
            if (!in_array($orderCol, $allowedOrder, true)) {
                $orderCol = 'orden';
            }
            $orderDir = strtoupper($orderDir) === 'DESC' ? 'DESC' : 'ASC';
            $start = max(0, $start);
            $length = (int)$length;
            if ($length <= 0 || $length > 100) { $length = 10; }

            $sql = "SELECT idmodulo, titulo, descripcion, ruta, icono, orden, implemented, status, tipo
                    FROM modulo
                    WHERE status != 10";
            $params = [];
            if (trim($search) !== '') {
                $sql .= " AND (titulo LIKE ? OR descripcion LIKE ? OR ruta LIKE ? OR icono LIKE ?)";
                $like = '%' . $search . '%';
                $params = [$like, $like, $like, $like];
            }
            $sql .= " ORDER BY {$orderCol} {$orderDir} LIMIT ? OFFSET ?";
            $params[] = $length;
            $params[] = $start;

            return $this->select_all($sql, $params);
        } catch (Exception $e) {
            error_log("[ModulosModel] selectModulosPaginated: " . $e->getMessage());
            return [];
        }
    }

    public function getModuloStats(): array
    {
        try {
            $row = $this->select(
                "SELECT COUNT(*) AS total,
                        SUM(CASE WHEN status = 1 AND implemented = 1 THEN 1 ELSE 0 END) AS activos,
                        SUM(CASE WHEN status = 0 OR implemented = 0 THEN 1 ELSE 0 END) AS inactivos
                 FROM modulo
                 WHERE status != 10"
            );
            return [
                'total'     => (int)($row['total'] ?? 0),
                'activos'   => (int)($row['activos'] ?? 0),
                'inactivos' => (int)($row['inactivos'] ?? 0),
            ];
        } catch (Exception $e) {
            error_log("[ModulosModel] getModuloStats: " . $e->getMessage());
            return ['total'=>0,'activos'=>0,'inactivos'=>0];
        }
    }

    /* ====================================================================
     * ESCRITURA
     * ================================================================== */

    public function insertModulo(array $data)
    {
        try {
            $errors = $this->validate($data);
            if (!empty($errors)) {
                return ['status'=>RESPONSE_ERROR, 'message'=>'Errores de validación', 'errors'=>$errors];
            }
            // Normalizar ruta: debe iniciar con /
            if (!empty($data['ruta']) && $data['ruta'][0] !== '/') {
                $data['ruta'] = '/' . $data['ruta'];
            }
            $data['ruta'] = strtolower(trim($data['ruta']));
            // Icono sin prefijo fa- se normaliza
            if (!empty($data['icono'])) {
                $data['icono'] = str_replace('fa-', '', trim($data['icono']));
                $data['icono'] = 'fa-' . $data['icono'];
            }

            // Tipo grupo no requiere ruta válida ni icono, pero si es modulo sí
            if (($data['tipo'] ?? 'modulo') === 'grupo') {
                $data['ruta'] = '#';
                $data['icono'] = $data['icono'] ?? 'fa-folder';
            }
            $sql = "INSERT INTO modulo (titulo, descripcion, ruta, icono, orden, parent_id, implemented, status, tipo)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $params = [
                $data['titulo'],
                $data['descripcion'] ?? null,
                $data['ruta'],
                $data['icono'] ?? 'fa-cube',
                (int)($data['orden'] ?? 0),
                !empty($data['parent_id']) ? (int)$data['parent_id'] : null,
                !empty($data['implemented']) ? 1 : 0,
                (int)($data['status'] ?? 1),
                $data['tipo'] ?? 'modulo'
            ];
            $id = $this->insert($sql, $params);
            if ($id === false) {
                return ['status'=>RESPONSE_ERROR, 'message'=>'No fue posible guardar el módulo'];
            }
            // Auto-crear permisos para Administrador
            try {
                $this->insert(
                    "INSERT INTO permisos (rolid, moduloid, r, w, u, d) VALUES (1, ?, 1, 1, 1, 1)",
                    [(int)$id]
                );
            } catch (Exception $e) {
                // Si ya existe (UNIQUE), ignorar
            }
            return ['status'=>RESPONSE_SUCCESS, 'message'=>'Módulo creado', 'data'=>['id'=>$id]];
        } catch (Exception $e) {
            // Duplicado por índice UNIQUE titulo
            if (strpos($e->getMessage(), 'Duplicate') !== false || strpos($e->getMessage(), 'ux_') !== false) {
                return ['status'=>RESPONSE_EXISTS, 'message'=>'Ya existe un módulo con ese título o ruta'];
            }
            error_log("[ModulosModel] insertModulo: " . $e->getMessage());
            return ['status'=>RESPONSE_ERROR, 'message'=>'Error al guardar el módulo'];
        }
    }

    public function updateModulo(int $id, array $data)
    {
        try {
            $existe = $this->getById($id);
            if (!$existe) {
                return ['status'=>RESPONSE_NOT_FOUND, 'message'=>'Módulo no encontrado'];
            }
            $data[$this->primaryKey] = $id;
            $errors = $this->validate($data, true);
            if (!empty($errors)) {
                return ['status'=>RESPONSE_ERROR, 'message'=>'Errores de validación', 'errors'=>$errors];
            }
            if (!empty($data['ruta']) && $data['ruta'][0] !== '/') {
                $data['ruta'] = '/' . $data['ruta'];
            }
            if (isset($data['ruta'])) { $data['ruta'] = strtolower(trim($data['ruta'])); }
            if (!empty($data['icono'])) {
                $data['icono'] = str_replace('fa-', '', trim($data['icono']));
                $data['icono'] = 'fa-' . $data['icono'];
            }
            // Mezclar con valores actuales si no vienen
            $final = [];
            foreach ($this->allowedFields as $f) {
                $final[$f] = array_key_exists($f, $data) ? $data[$f] : ($existe[$f] ?? null);
            }
            if (($final['tipo'] ?? 'modulo') === 'grupo') {
                $final['ruta'] = '#';
            }
            $sql = "UPDATE modulo SET titulo=?, descripcion=?, ruta=?, icono=?, orden=?, parent_id=?, implemented=?, status=?, tipo=? WHERE idmodulo=?";
            $params = [
                $final['titulo'],
                $final['descripcion'],
                $final['ruta'],
                $final['icono'],
                (int)($final['orden'] ?? 0),
                !empty($final['parent_id']) ? (int)$final['parent_id'] : null,
                !empty($final['implemented']) ? 1 : 0,
                (int)($final['status'] ?? 1),
                $final['tipo'] ?? 'modulo',
                $id
            ];
            $ok = $this->update($sql, $params);
            return $ok
                ? ['status'=>RESPONSE_SUCCESS, 'message'=>'Módulo actualizado']
                : ['status'=>RESPONSE_ERROR, 'message'=>'No fue posible actualizar'];
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                return ['status'=>RESPONSE_EXISTS, 'message'=>'Ya existe un módulo con ese título o ruta'];
            }
            error_log("[ModulosModel] updateModulo: " . $e->getMessage());
            return ['status'=>RESPONSE_ERROR, 'message'=>'Error al actualizar'];
        }
    }

    public function deleteModulo(int $id): array
    {
        try {
            if ($id <= 6) {
                // Proteger módulos base principales (1-6: Dashboard, Usuarios, Roles,
                // Gestión Módulos, Manual, Gestión Menú). Ver MenuMap::MOD_*.
                return ['success'=>false, 'message'=>'Los módulos base del sistema no pueden eliminarse (protegidos)'];
            }
            // Verificar permisos huérfanos
            $enUso = $this->select("SELECT idpermiso FROM permisos WHERE moduloid=? LIMIT 1", [$id]);
            if (!empty($enUso)) {
                // Eliminar permisos asociados en transacción y marcar eliminado (10)
                $this->beginTransaction();
                $this->delete("DELETE FROM permisos WHERE moduloid=?", [$id]);
                $ok = $this->update("UPDATE modulo SET status=10 WHERE idmodulo=?", [$id]);
                if ($ok) {
                    $this->commit();
                    $this->ocultarMenuDeModulo($id);
                    return ['success'=>true, 'message'=>'Módulo eliminado y permisos limpiados'];
                }
                $this->rollback();
                return ['success'=>false, 'message'=>'No se pudo eliminar el módulo'];
            }
            $ok = $this->update("UPDATE modulo SET status=10 WHERE idmodulo=?", [$id]);
            if ($ok) { $this->ocultarMenuDeModulo($id); }
            return $ok
                ? ['success'=>true, 'message'=>'Módulo eliminado']
                : ['success'=>false, 'message'=>'No se pudo eliminar'];
        } catch (Exception $e) {
            $this->rollback();
            error_log("[ModulosModel] deleteModulo: " . $e->getMessage());
            return ['success'=>false, 'message'=>'Error en BD'];
        }
    }

    /**
     * Limpieza best-effort: oculta las entradas del sidebar ligadas al módulo
     * para no dejar huérfanos en `menu_item` (el sidebar lee esa tabla).
     * No falla el borrado si la tabla no existe (instalaciones antiguas).
     */
    private function ocultarMenuDeModulo(int $id): void
    {
        try {
            $tbl = $this->select("SHOW TABLES LIKE 'menu_item'");
            if (empty($tbl)) { return; }
            $this->update(
                "UPDATE menu_item SET visible = 0, status = 10 WHERE modulo_id = ? AND status != 10",
                [$id]
            );
        } catch (Exception $e) {
            error_log("[ModulosModel] ocultarMenuDeModulo: " . $e->getMessage());
        }
    }

    // Override BaseModel deleteById para usar status 10 (eliminado) en lugar de 0
    public function deleteById($id): bool
    {
        $sql = "UPDATE {$this->table} SET status = 10 WHERE {$this->primaryKey} = ?";
        return $this->update($sql, [$id]);
    }

    /**
     * Verifica si columnas extendidas existen (para instalaciones sin migración).
     */
    public function hasExtendedColumns(): bool
    {
        try {
            $row = $this->select("SHOW COLUMNS FROM modulo LIKE 'ruta'");
            return !empty($row);
        } catch (Exception $e) { return false; }
    }
}
