<?php
// ============================================================================
// Mysql.php - Capa de Acceso a Datos (Core del Sistema Marista)
// ============================================================================
// Clase padre de TODOS los modelos. Envuelve PDO con una API simple:
//   insert() / select() / select_all() / update() / delete()
// más soporte de transacciones y logging centralizado de errores SQL.
//
// Reglas de oro que cumple esta capa:
//  1. NUNCA concatena valores de usuario: siempre prepared statements.
//  2. Nunca muestra errores SQL al usuario final (solo en desarrollo).
//  3. Registra todo error en el log con contexto completo para depurar.
//
// Mejoras v2.0 (ver CORE_README.md sección "Changelog"):
//  - logError() ahora es protected: las subclases pueden reutilizarlo.
//    (Antes era private y Persona.php tuvo que duplicar su propio logger).
//  - Enmascara campos sensibles (password, token) en los logs.
//  - Transacciones con contador de anidamiento: evita el fatal error
//    "There is already an active transaction" cuando dos modelos anidan
//    llamadas sin saberlo.
//  - En modo development lanza ModelException (no Exception genérica),
//    permitiendo a los controladores distinguir errores de BD.
//  - getDebugInfo(): SQL + parámetros reales para depuración.
// ============================================================================

class Mysql extends Conexion
{
    /** @var PDO Conexión heredada del Singleton */
    private $conexion;

    /** @var string Última sentencia ejecutada (para debugging) */
    private $lastQuery = '';

    /** @var array Parámetros vinculados de la última sentencia */
    private $lastParams = [];

    /** @var int Filas afectadas por la última operación */
    private $lastRowCount = 0;

    /** @var int Contador de transacciones anidadas */
    private static int $transactionDepth = 0;

    /** @var array Claves cuyo valor se oculta en logs por seguridad */
    protected array $sensitiveFields = [
        'password', 'pass', 'clave', 'password_hash', 'token',
        'secret', 'smtp_pass', 'api_key', 'confirm_password'
    ];

    public function __construct()
    {
        // Una sola conexión compartida para toda la petición (Singleton padre)
        $this->conexion = parent::getInstance()->getConnection();
    }

    /* ======================================================================
     * OPERACIONES CRUD
     * ==================================================================== */

    /**
     * INSERT. Devuelve lastInsertId (string) o true si no hay autoincrement,
     * false en caso de fallo (el detalle queda en el log de errores).
     *
     * NOTA: se conserva la semántica histórica exacta — el éxito depende solo
     * de que la consulta se ejecute sin excepción. Los stored procedures
     * pueden reportar rowCount = 0 y aun así haber insertado correctamente,
     * por lo que NO se usa rowCount como criterio de éxito aquí.
     */
    public function insert(string $query, array $arrValues = [])
    {
        try {
            $this->prepareAndExecute($query, $arrValues);

            $lastInsert = $this->conexion->lastInsertId();
            return $lastInsert ?: true;

        } catch (PDOException $e) {
            $this->logError($e);
            return false;
        }
    }

    /**
     * SELECT de un solo registro (fetch). Devuelve array asociativo o false.
     */
    public function select(string $query, array $arrValues = [])
    {
        try {
            $stmt = $this->prepareAndExecute($query, $arrValues);
            return $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            $this->logError($e);
            return false;
        }
    }

    /**
     * SELECT de múltiples registros (fetchAll).
     * Siempre devuelve array (vacío si falla): evita nulls inesperados.
     */
    public function select_all(string $query, array $arrValues = []): array
    {
        try {
            $stmt = $this->prepareAndExecute($query, $arrValues);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            $this->logError($e);
            return [];
        }
    }

    /**
     * UPDATE. Devuelve true si la consulta fue exitosa (aunque 0 filas
     * coincidieran: es una actualización válida), false si falló.
     */
    public function update(string $query, array $arrValues = []): bool
    {
        try {
            $stmt = $this->prepareAndExecute($query, $arrValues);
            return true; // Éxito sintáctico/de permisos; rowCount puede ser 0 legítimamente

        } catch (PDOException $e) {
            $this->logError($e);
            return false;
        }
    }

    /**
     * DELETE físico. Para eliminación lógica usar update("SET status = 0 ...").
     * Devuelve true si la consulta fue exitosa. Para saber si realmente se
     * eliminó alguna fila, usar getAffectedRows() después de la llamada.
     */
    public function delete(string $query, array $arrValues = []): bool
    {
        try {
            $this->prepareAndExecute($query, $arrValues);
            return true;

        } catch (PDOException $e) {
            $this->logError($e);
            return false;
        }
    }

    /**
     * Filas afectadas por la última operación (insert/update/delete).
     * Útil tras delete() o update() para confirmar que algo cambió:
     *   if ($this->delete($sql, $params) && $this->getAffectedRows() > 0) { ... }
     */
    public function getAffectedRows(): int
    {
        return $this->lastRowCount;
    }

    /* ======================================================================
     * TRANSACCIONES (con protección contra anidamiento accidental)
     * ====================================================================
     * Uso típico en un modelo:
     *   $this->beginTransaction();
     *   try { ...inserts/updates...; $this->commit(); }
     *   catch (Exception $e) { $this->rollback(); throw $e; }
     */

    /**
     * Inicia una transacción. Si ya hay una activa, solo incrementa el
     * contador interno (savepoint implícito): la confirmación real ocurre
     * al cerrar todos los niveles abiertos.
     */
    public function beginTransaction(): bool
    {
        if (self::$transactionDepth === 0) {
            if (!$this->conexion->beginTransaction()) {
                return false;
            }
        }
        self::$transactionDepth++;
        return true;
    }

    /**
     * Confirma la transacción solo cuando se cierra el último nivel anidado.
     */
    public function commit(): bool
    {
        if (self::$transactionDepth === 0) {
            error_log("[Mysql] commit() llamado sin transacción activa.");
            return false;
        }

        self::$transactionDepth--;

        if (self::$transactionDepth === 0) {
            return $this->conexion->commit();
        }
        return true; // Aún hay niveles externos pendientes de confirmar
    }

    /**
     * Revierte la transacción completa y reinicia el contador:
     * tras un rollback no debe quedar ningún nivel "activo".
     */
    public function rollback(): bool
    {
        if (self::$transactionDepth === 0) {
            error_log("[Mysql] rollback() llamado sin transacción activa.");
            return false;
        }

        self::$transactionDepth = 0;
        // InnoDB puede haber revertido ya la transacción al resolver un deadlock.
        return !$this->conexion->inTransaction() || $this->conexion->rollback();
    }

    /**
     * Indica si hay una transacción en curso.
     */
    public function inTransaction(): bool
    {
        if (self::$transactionDepth > 0 && !$this->conexion->inTransaction()) {
            self::$transactionDepth = 0;
        }
        return self::$transactionDepth > 0 && $this->conexion->inTransaction();
    }

    /* ======================================================================
     * DEBUGGING Y ERRORES
     * ==================================================================== */

    /** Última sentencia SQL ejecutada (sin parámetros). */
    public function getLastQuery(): string
    {
        return $this->lastQuery;
    }

    /** Parámetros vinculados de la última sentencia. */
    public function getLastParams(): array
    {
        return $this->lastParams;
    }

    /** Contexto completo de depuración (SQL + params enmascarados). */
    public function getDebugInfo(): array
    {
        return [
            'query'  => $this->lastQuery,
            'params' => $this->maskSensitive($this->lastParams),
        ];
    }

    /**
     * Prepara y ejecuta dejando registro para debugging centralizado.
     */
    private function prepareAndExecute(string $query, array $arrValues): PDOStatement
    {
        $this->lastQuery  = $query;
        $this->lastParams = $arrValues;

        $stmt = $this->conexion->prepare($query);
        $stmt->execute($arrValues);
        $this->lastRowCount = $stmt->rowCount();
        return $stmt;
    }

    /**
     * Logging centralizado de errores SQL.
     *
     * VISIBILIDAD protected (antes private): cualquier subclase puede
     * registrar sus propios errores PDO con este mismo formato.
     *
     * @param PDOException $e       Excepción capturada
     * @param array        $context Datos adicionales del negocio (opcional)
     */
    protected function logError(PDOException $e, array $context = []): void
    {
        $errorMsg = sprintf(
            "[%s] SQL Error: %s | Code: %s\nQuery: %s\nParams: %s\nContext: %s",
            date('Y-m-d H:i:s'),
            $e->getMessage(),
            $e->getCode(),
            $this->lastQuery,
            json_encode($this->maskSensitive($this->lastParams)),
            json_encode($this->maskSensitive($context))
        );

        error_log($errorMsg);

        // Solo en desarrollo se propaga la excepción hacia arriba.
        // En producción la operación devuelve false/array vacío y el
        // controlador decide cómo informar al usuario.
        if ($this->isDevelopment() || self::$transactionDepth > 0) {
            throw new ModelException(
                "Error en consulta SQL: " . $e->getMessage(),
                (int) $e->getCode(),
                $this->getDebugInfo(),
                $e
            );
        }
    }

    /**
     * ¿Estamos en entorno de desarrollo? Centralizado aquí para evitar
     * constantes mal escritas dispersas (bug histórico: ENV_DEVELOPMENT
     * no existe; la constante correcta es ENVIRONMENT === 'development').
     */
    protected function isDevelopment(): bool
    {
        return defined('ENVIRONMENT') && ENVIRONMENT === 'development';
    }

    /**
     * Oculta valores sensibles antes de escribirlos al log.
     * Un log con contraseñas en texto claro es una vulnerabilidad.
     */
    protected function maskSensitive(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), $this->sensitiveFields, true)) {
                $data[$key] = '***MASKED***';
            }
        }
        return $data;
    }
}
