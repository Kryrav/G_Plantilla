<?php
// ============================================================================
// BaseModel.php - Modelo Base Abstracto (Core del Sistema Marista)
// ============================================================================
// Capa intermedia entre Mysql y los modelos de negocio. Aporta:
//   - CRUD genérico por tabla (getById, getAllActive, deleteById)
//   - Validación declarativa de reglas ($rules) antes de escribir en BD
//
// Uso típico en Models/:
//   class MiModelo extends BaseModel {
//       protected $table = 'mi_tabla';
//       protected $primaryKey = 'id';
//       protected $allowedFields = ['nombre', 'email', ...];
//       protected $rules = ['nombre' => 'required|min:3', 'email' => 'required|email|unique'];
//   }
//
// Reglas de validación soportadas:
//   required      El campo no puede estar vacío
//   email         Debe ser un email válido
//   unique        El valor no debe existir ya en la tabla
//   min:N         Longitud mínima N caracteres
//   max:N         Longitud máxima N caracteres
//   int           Debe ser entero positivo (IDs)
//   numeric       Debe ser numérico (acepta decimales)
//
// Mejoras v2.0 (ver CORE_README.md sección "Changelog"):
//  1. BUG corregido: campos opcionales vacíos ya no fallan la regla
//     email/min/max (antes "direccion_dom" opcional vacía fallaba min:5).
//  2. isUnique() valida el nombre de campo contra $allowedFields:
//     el campo se interpola directo en SQL, así que solo se aceptan
//     columnas autorizadas (blindaje anti-inyección).
//  3. Se añadió deleteById() (nomenclatura correcta); se conserva
//     deletebyId() como alias retrocompatible.
//  4. Reglas nuevas: max:N, int, numeric.
//  5. Transacciones eliminadas de esta clase: se heredan directamente
//     de Mysql (que ahora tiene control de anidamiento). Una sola
//     implementación = menos lugares donde equivocarse.
// ============================================================================

abstract class BaseModel extends Mysql {

    /** @var string Nombre de la tabla principal */
    protected $table;

    /** @var string Columna clave primaria */
    protected $primaryKey = 'id';

    /** @var array Campos/columnas permitidos (whitelist) */
    protected $allowedFields = [];

    /** @var array Reglas de validación por campo */
    protected $rules = [];

    /* ======================================================================
     * CRUD GENÉRICO
     * ==================================================================== */

    /**
     * Todos los registros activos (status = 1), más recientes primero.
     * Requiere que la tabla tenga columna `status`.
     */
    public function getAllActive(): array {
        $sql = "SELECT * FROM {$this->table} WHERE status = 1 ORDER BY {$this->primaryKey} DESC";
        return $this->select_all($sql);
    }

    /**
     * Un registro por su clave primaria. Devuelve array o false si no existe.
     */
    public function getById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?";
        return $this->select($sql, [$id]);
    }

    /**
     * Eliminación lógica (status = 0). Preferible al DELETE físico para
     * conservar trazabilidad/auditoría de registros académicos.
     *
     * NOTA COMPATIBILIDAD: el método histórico se llamaba "deletebyId"
     * (con minúscula). Como PHP resuelve nombres de métodos sin distinguir
     * mayúsculas/minúsculas, el código antiguo que llama $this->deletebyId()
     * sigue funcionando sin cambios contra esta definición.
     */
    public function deleteById($id): bool {
        $sql = "UPDATE {$this->table} SET status = 0 WHERE {$this->primaryKey} = ?";
        return $this->update($sql, [$id]);
    }

    /* ======================================================================
     * VALIDACIÓN DECLARATIVA
     * ==================================================================== */

    /**
     * Valida $data contra $rules declaradas en el modelo.
     *
     * @param array $data     Datos a validar (típicamente $_POST filtrado)
     * @param bool  $isUpdate En update, campos ausentes no generan error
     * @return array Errores indexed por campo; vacío = datos válidos
     */
    protected function validate(array $data, bool $isUpdate = false): array {
        $errors = [];

        foreach ($this->rules as $field => $rule) {

            // En update, un campo no enviado simplemente no se modifica.
            if ($isUpdate && !array_key_exists($field, $data)) {
                continue;
            }

            $value     = $data[$field] ?? null;
            $isEmpty   = $value === null || $value === '';
            $isRequired = strpos($rule, 'required') !== false;

            // Required
            if ($isRequired && $isEmpty) {
                $errors[$field] = "El campo {$field} es requerido";
                continue; // Las demás reglas no aplican sobre valores vacíos
            }

            // CORRECCIÓN v2.0: si el campo es OPCIONAL y está vacío, saltar
            // el resto de reglas. Antes, un campo opcional vacío con regla
            // email|min:N generaba falsos errores de validación.
            if (!$isRequired && $isEmpty) {
                continue;
            }

            // Email
            if (strpos($rule, 'email') !== false && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[$field] = "El campo {$field} debe ser un email válido";
            }

            // Unique: isUnique() devuelve TRUE cuando el valor YA EXISTE
            // (semántica histórica conservada; ver nota en isUnique()).
            if (strpos($rule, 'unique') !== false && $this->isUnique($field, $value, $isUpdate ? ($data[$this->primaryKey] ?? null) : null)) {
                $errors[$field] = "El valor de {$field} ya existe";
            }

            // Min length
            if (preg_match('/min:(\d+)/', $rule, $matches)) {
                if (mb_strlen((string) $value) < (int) $matches[1]) {
                    $errors[$field] = "El campo {$field} debe tener al menos {$matches[1]} caracteres";
                }
            }

            // Max length (NUEVO)
            if (preg_match('/max:(\d+)/', $rule, $matches)) {
                if (mb_strlen((string) $value) > (int) $matches[1]) {
                    $errors[$field] = "El campo {$field} no puede exceder {$matches[1]} caracteres";
                }
            }

            // Entero positivo (NUEVO - útil para IDs y FKs)
            if (strpos($rule, 'int') !== false && !preg_match('/^\d+$/', (string) $value)) {
                $errors[$field] = "El campo {$field} debe ser un número entero válido";
            }

            // Numérico con decimales (NUEVO - útil para montos/pensiones)
            if (strpos($rule, 'numeric') !== false && !is_numeric($value)) {
                $errors[$field] = "El campo {$field} debe ser un valor numérico";
            }
        }

        return $errors;
    }

    /**
     * Verifica si un VALOR ya existe en una columna de la tabla.
     *
     * ⚠ SEMÁNTICA HISTÓRICA (conservada por compatibilidad): devuelve TRUE
     * cuando el valor YA ESTÁ TOMADO (existe), FALSE cuando está disponible.
     * El nombre "isUnique" es engañoso pero Persona.php lo sobrescribe con
     * este mismo criterio; renombrarlo rompería esos modelos.
     *
     * SEGURIDAD: $field se interpola en el SQL, por lo que SOLO se aceptan
     * columnas declaradas en $allowedFields (whitelist).
     *
     * @param string     $field     Columna a verificar
     * @param mixed      $value     Valor buscado
     * @param mixed|null $excludeId ID a excluir (para updates)
     * @return bool TRUE si el valor ya existe (no es único)
     */
    protected function isUnique(string $field, $value, $excludeId = null): bool {

        // Blindaje: rechazar columnas fuera de la whitelist definida.
        if (!empty($this->allowedFields) && !in_array($field, $this->allowedFields, true)) {
            error_log("[BaseModel] Intento de usar columna no autorizada en unicidad: {$field}");
            return false;
        }

        $sql    = "SELECT COUNT(*) AS total FROM {$this->table} WHERE {$field} = ?";
        $params = [$value];

        if ($excludeId !== null && $excludeId !== '') {
            $sql .= " AND {$this->primaryKey} != ?";
            $params[] = $excludeId;
        }

        $result = $this->select($sql, $params);
        return $result !== false && (int) $result['total'] > 0;
    }
}
