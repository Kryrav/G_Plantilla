<?php
// ============================================================================
// Persona.php - Modelo base de personas/usuarios (Core del Sistema Marista)
// ============================================================================
// NOTA ARQUITECTÓNICA: aunque vive en Libraries/Core/, es un modelo de
// negocio (tabla `persona`). Se conserva aquí porque UsuariosModel y
// EstudiantesModel heredan directamente de él; migrarlo a Models/ es un
// paso recomendado documentado en CORE_README.md sección "Deuda técnica".
//
// Mejoras v2.0:
//  1. BUG CRÍTICO corregido: se usaba la constante ENV_DEVELOPMENT, que
//     NO EXISTE. En PHP 7.x generaba Warning y evaluaba como string truthy;
//     en PHP 8.x es un Error FATAL. Ahora se usa el helper isDevelopment()
//     heredado de Mysql (ENVIRONMENT === 'development').
//  2. Logger duplicado eliminado: usaba logError() private propio con otra
//     firma que la de Mysql (trampa latente para futuras subclases). Ahora
     // usa el logError() protected unificado de Mysql.
//  3. selectPersonas(): sin interpolación de variables en SQL.
// ============================================================================

class Persona extends BaseModel {

    protected $table = 'persona';
    protected $primaryKey = 'id_persona';

    /** Whitelist: única fuente autorizada de columnas para validaciones */
    protected $allowedFields = [
        'ci', 'nombre', 'apellido', 'sexo', 'direccion_dom',
        'cel', 'email', 'usuario', 'password', 'status', 'id_rol'
    ];

    /** Reglas declarativas consumidas por BaseModel::validate()
     *  (se conservan idénticas al original; los duplicados los detecta
     *  el stored procedure vía SIGNAL 1644) */
    protected $rules = [
        'ci'           => 'required|min:5',
        'nombre'       => 'required|min:2',
        'apellido'     => 'required|min:2',
        'sexo'         => 'required',
        'direccion_dom' => 'max:150',
        'cel'          => 'required|min:8',
        'email'        => 'required|email|unique',
        'usuario'      => 'required|min:4|unique',
        'password'     => 'required|min:6',
        'id_rol'       => 'required|int'
    ];

    /**
     * Insertar persona usando el stored procedure sp_insertar_persona.
     *
     * @param  array $data Datos validables según $rules
     * @return array ['status' => success|exists|error, 'message' => string, ...]
     */
    public function insertPersona(array $data): array {
        try {
            $errors = $this->validate($data);
            if (!empty($errors)) {
                return [
                    'status' => RESPONSE_ERROR,
                    'message' => 'Errores de validación',
                    'errors' => $errors
                ];
            }

            // Nunca almacenar contraseñas en texto claro
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);

            $sql = "CALL sp_insertar_persona(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $arrData = [
                $data['ci'],
                $data['nombre'],
                $data['apellido'],
                $data['sexo'],
                $data['direccion_dom'],
                $data['cel'],
                $data['email'],
                $data['usuario'],
                $data['password'],
                $data['status'] ?? 1,
                $data['id_rol']
            ];

            $result = $this->insert($sql, $arrData);
            // PDO::lastInsertId() no funciona tras CALL; recuperar ID real por CI unico
            if ($result === true) {
                $rowId = $this->select("SELECT id_persona FROM persona WHERE ci = ? ORDER BY id_persona DESC LIMIT 1", [$data['ci']]);
                $result = $rowId['id_persona'] ?? true;
            }
            return [
                'status' => RESPONSE_SUCCESS,
                'message' => 'Persona guardada exitosamente',
                'data' => ['id' => $result]
            ];

        } catch (Throwable $e) {
            // 1644 = SIGNAL duplicado (CI/Email/Usuario/Cel) - puede venir como PDOException o ModelException wrap
            $code = null;
            if ($e instanceof PDOException && isset($e->errorInfo[1])) {
                $code = (int)$e->errorInfo[1];
            } elseif ($e instanceof ModelException) {
                $code = (int)$e->getCode();
                if ($code !== 1644 && $e->getPrevious() instanceof PDOException && isset($e->getPrevious()->errorInfo[1])) {
                    $code = (int)$e->getPrevious()->errorInfo[1];
                }
                // ModelException logError ya logueó, no duplicar
                if ($code == 1644) {
                    return [
                        'status' => RESPONSE_EXISTS,
                        'message' => 'La persona ya existe (CI, Email, Usuario o Cel duplicado)',
                        'data' => null
                    ];
                }
                return [
                    'status' => RESPONSE_ERROR,
                    'message' => $this->isDevelopment() ? $e->getMessage() : 'Error al guardar la persona',
                    'data' => null
                ];
            }
            if ($code == 1644) {
                return [
                    'status' => RESPONSE_EXISTS,
                    'message' => 'La persona ya existe (CI, Email, Usuario o Cel duplicado)',
                    'data' => null
                ];
            }

            // Log solo si no es ModelException (ya logueado)
            if (!($e instanceof ModelException)) {
                $this->logError($e instanceof PDOException ? $e : new PDOException($e->getMessage(), (int)$e->getCode()), ['accion' => 'insertPersona']);
            }

            return [
                'status' => RESPONSE_ERROR,
                'message' => $this->isDevelopment() ? $e->getMessage() : 'Error al guardar la persona',
                'data' => null
            ];
        }
    }

    /**
     * Actualizar persona usando sp_guardar_o_actualizar_persona.
     * Los campos ausentes en $data conservan su valor actual en BD.
     */
    public function updatePersona(int $id, array $data): array {
        try {
            $persona = $this->getById($id);
            if (!$persona) {
                return [
                    'status' => RESPONSE_NOT_FOUND,
                    'message' => 'Persona no encontrada',
                    'data' => null
                ];
            }

            $data[$this->primaryKey] = $id;
            $errors = $this->validate($data, true);
            if (!empty($errors)) {
                return [
                    'status' => RESPONSE_ERROR,
                    'message' => 'Errores de validación',
                    'errors' => $errors
                ];
            }

            // Solo re-hashear si llegó una contraseña nueva;
            // si no, conservar el hash existente tal cual.
            if (!empty($data['password'])) {
                $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }

            // Mezclar: valor nuevo si existe en $data, valor actual si no.
            $finalData = [];
            foreach ($this->allowedFields as $field) {
                $finalData[$field] = array_key_exists($field, $data)
                    ? $data[$field]
                    : ($persona[$field] ?? null);
            }

            $sql = "CALL sp_guardar_o_actualizar_persona(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $arrData = [
                $id,
                $finalData['ci'],
                $finalData['nombre'],
                $finalData['apellido'],
                $finalData['sexo'],
                $finalData['direccion_dom'],
                $finalData['cel'],
                $finalData['email'],
                $finalData['usuario'],
                $finalData['password'],
                $finalData['status'],
                $finalData['id_rol']
            ];

            $this->update($sql, $arrData);
            return [
                'status' => RESPONSE_SUCCESS,
                'message' => 'Persona actualizada exitosamente',
                'data' => ['id' => $id]
            ];

        } catch (Throwable $e) {
            $code = null;
            if ($e instanceof PDOException && isset($e->errorInfo[1])) {
                $code = (int)$e->errorInfo[1];
            } elseif ($e instanceof ModelException) {
                $code = (int)$e->getCode();
                if ($code !== 1644 && $e->getPrevious() instanceof PDOException && isset($e->getPrevious()->errorInfo[1])) {
                    $code = (int)$e->getPrevious()->errorInfo[1];
                }
                if ($code == 1644) {
                    return [
                        'status' => RESPONSE_EXISTS,
                        'message' => 'La persona ya existe (CI, Email, Usuario o Cel duplicado)',
                        'data' => null
                    ];
                }
                return [
                    'status' => RESPONSE_ERROR,
                    'message' => $this->isDevelopment() ? $e->getMessage() : 'Error al actualizar la persona',
                    'data' => null
                ];
            }
            if ($code == 1644) {
                return [
                    'status' => RESPONSE_EXISTS,
                    'message' => 'La persona ya existe (CI, Email, Usuario o Cel duplicado)',
                    'data' => null
                ];
            }
            if (!($e instanceof ModelException)) {
                $this->logError($e instanceof PDOException ? $e : new PDOException($e->getMessage(), (int)$e->getCode()), ['accion' => 'updatePersona', 'id' => $id]);
            }
            return [
                'status' => RESPONSE_ERROR,
                'message' => $this->isDevelopment() ? $e->getMessage() : 'Error al actualizar la persona',
                'data' => null
            ];
        }
    }

    /**
     * Eliminación lógica de persona (status = 0).
     */
    public function deletePersona(int $idPersona): bool {
        return $this->deleteById($idPersona);
    }

    /**
     * Personas con rol. El flag $esAdmin filtra desde el stored procedure.
     * Sin interpolación de datos externos: solo constantes internas.
     * @deprecated Para listados paginados usar selectPersonasPaginated() + countPersonas()
     */
    public function selectPersonas(bool $esAdmin = false): array {
        try {
            // El SP espera TINYINT: 1 = incluir al admin (superadmin), 0 = excluirlo (id != 1)
            $esAdminInt = $esAdmin ? 1 : 0;
            $sql = "CALL sp_select_personas_con_rol({$esAdminInt})";
            return $this->select_all($sql);

        } catch (PDOException $e) {
            $this->logError($e, ['accion' => 'selectPersonas']);
            return [];
        }
    }

    /**
     * Conteo para DataTables serverSide (total / filtrado).
     * Reemplaza el conteo en PHP que cargaba las 20k filas solo para contar.
     */
    public function countPersonas(bool $isSuperAdmin = false, string $search = ''): int {
        try {
            $adminFilter = $isSuperAdmin ? '' : ' AND p.id_persona != 1 ';
            $sql = "SELECT COUNT(*) AS total
                    FROM persona p
                    INNER JOIN rol r ON p.id_rol = r.idrol
                    WHERE p.status != 0 {$adminFilter}";
            $params = [];
            if (trim($search) !== '') {
                $sql .= " AND (p.ci LIKE ? OR p.nombre LIKE ? OR p.apellido LIKE ? OR p.email LIKE ? OR p.cel LIKE ? OR r.nombrerol LIKE ?)";
                $like = '%' . $search . '%';
                $params = [$like, $like, $like, $like, $like, $like];
            }
            $row = $this->select($sql, $params);
            return (int)($row['total'] ?? 0);
        } catch (PDOException $e) {
            $this->logError($e, ['accion' => 'countPersonas', 'search' => $search]);
            return 0;
        }
    }

    /**
     * Listado paginado para DataTables serverSide (20k+ usuarios sin cargar todo).
     *
     * @param bool   $isSuperAdmin  true si $_SESSION['idUser']==1 (ve al admin)
     * @param int    $start         offset (DataTables start)
     * @param int    $length        filas por página (DataTables length)
     * @param string $search        término de búsqueda global
     * @param string $orderCol      columna ORDER BY ya whitelisteada (ej. p.nombre)
     * @param string $orderDir      ASC/DESC ya validado
     * @return array filas con p.id_persona, ci, nombre, apellido, cel, email, status, r.idrol, r.nombrerol
     */
    public function selectPersonasPaginated(bool $isSuperAdmin, int $start, int $length, string $search, string $orderCol, string $orderDir): array {
        try {
            // Whitelist estricta de columnas ordenables (contra inyección en ORDER BY)
            $allowedOrder = ['p.ci','p.nombre','p.apellido','p.email','p.cel','r.nombrerol','p.status','p.id_persona'];
            if (!in_array($orderCol, $allowedOrder, true)) {
                $orderCol = 'p.id_persona';
            }
            $orderDir = strtoupper($orderDir) === 'DESC' ? 'DESC' : 'ASC';

            // Límites saneados (DataTables manda -1 para "todos" -> cap a 100)
            $start = max(0, $start);
            $length = (int)$length;
            if ($length <= 0 || $length > 100) { $length = 10; }

            $adminFilter = $isSuperAdmin ? '' : ' AND p.id_persona != 1 ';
            $sql = "SELECT p.id_persona, p.ci, p.nombre, p.apellido, p.cel, p.email, p.status, p.sexo, p.direccion_dom, p.usuario,
                           r.idrol, r.nombrerol
                    FROM persona p
                    INNER JOIN rol r ON p.id_rol = r.idrol
                    WHERE p.status != 0 {$adminFilter}";
            $params = [];
            if (trim($search) !== '') {
                $sql .= " AND (p.ci LIKE ? OR p.nombre LIKE ? OR p.apellido LIKE ? OR p.email LIKE ? OR p.cel LIKE ? OR r.nombrerol LIKE ?)";
                $like = '%' . $search . '%';
                $params = [$like, $like, $like, $like, $like, $like];
            }
            $sql .= " ORDER BY {$orderCol} {$orderDir} LIMIT ? OFFSET ?";
            $params[] = $length;
            $params[] = $start;

            return $this->select_all($sql, $params);
        } catch (PDOException $e) {
            $this->logError($e, ['accion' => 'selectPersonasPaginated', 'search' => $search, 'start' => $start, 'length' => $length]);
            return [];
        }
    }

    /**
     * Stats sin cargar 20k filas: 3 COUNT(*) en una sola query.
     */
    public function getPersonaStats(bool $isSuperAdmin = false): array {
        try {
            $adminFilter = $isSuperAdmin ? '' : ' AND p.id_persona != 1 ';
            $row = $this->select(
                "SELECT COUNT(*) AS total,
                        SUM(CASE WHEN p.status = 1 THEN 1 ELSE 0 END) AS activos,
                        SUM(CASE WHEN p.status != 1 THEN 1 ELSE 0 END) AS inactivos
                 FROM persona p
                 WHERE p.status != 0 {$adminFilter}"
            );
            return [
                'total'     => (int)($row['total'] ?? 0),
                'activos'   => (int)($row['activos'] ?? 0),
                'inactivos' => (int)($row['inactivos'] ?? 0),
            ];
        } catch (PDOException $e) {
            $this->logError($e, ['accion' => 'getPersonaStats']);
            return ['total'=>0,'activos'=>0,'inactivos'=>0];
        }
    }

    /**
     * Una persona específica con su rol (stored procedure).
     */
    public function selectPersona(int $id) {
        try {
            $sql = "CALL sp_select_persona_rol(?)";
            return $this->select($sql, [$id]);

        } catch (PDOException $e) {
            $this->logError($e, ['accion' => 'selectPersona', 'id' => $id]);
            return null;
        }
    }

    /**
     * Búsqueda por email O usuario (usada por Login). Solo activos.
     */
    public function findByEmailOrUsuario(string $emailOrUsuario) {
        $sql = "SELECT p.*, r.nombrerol
                FROM persona p
                INNER JOIN rol r ON p.id_rol = r.idrol
                WHERE (p.email = ? OR p.usuario = ?) AND p.status = 1";
        return $this->select($sql, [$emailOrUsuario, $emailOrUsuario]);
    }

    /**
     * Verificación segura de credenciales con password_verify().
     * En éxito NUNCA devuelve el hash de contraseña.
     */
    public function verificarCredenciales(string $emailOrUsuario, string $password) {
        $persona = $this->findByEmailOrUsuario($emailOrUsuario);

        if ($persona && password_verify($password, $persona['password'])) {
            unset($persona['password']);
            return $persona;
        }

        return null;
    }

    /**
     * Campos únicos de la tabla persona. Devuelve TRUE cuando ya existe.
     * (Semántica heredada de BaseModel::isUnique — ver nota allí).
     */
    protected function isUnique(string $field, $value, $excludeId = null): bool {
        $uniqueFields = ['ci', 'email', 'usuario'];

        if (!in_array($field, $uniqueFields, true)) {
            return false; // Campo no único: nada que verificar
        }

        return parent::isUnique($field, $value, $excludeId);
    }
}
