<?php 
/**
 * RolesModel.php - Modelo del módulo de roles (v2.2 — Fase 2)
 * Sistema de Gestión Escolar Marista SS.CC.
 *
 * Cambios Fase 2:
 *   • Contratos de retorno con constantes estándar del sistema (D2):
 *       RESPONSE_SUCCESS / RESPONSE_EXISTS / RESPONSE_ERROR
 *     en lugar de strings mágicos 'ok'/'exist'/'error'.
 *   • Consultas de unicidad respaldadas por constraints UNIQUE en BD
 *     (migración DB_S3_roles_permisos.sql): el chequeo app-level se conserva
 *     para dar mensaje amigable; la integridad final la garantiza MySQL.
 *
 * Prepared statements en el 100% de consultas (desde Fase 1).
 */

class RolesModel extends Mysql
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Todos los roles con status != 0 (eliminación lógica).
     * Regla histórica conservada: salvo el superusuario (idUser=1),
     * nadie lista el rol 1 (Administrador).
     */
    public function selectRoles(): array
    {
        $whereAdmin = "";

        if ((int) ($_SESSION['idUser'] ?? 0) !== 1) {
            $whereAdmin = " AND idrol != 1 ";
        }

        return $this->select_all(
            "SELECT idrol, nombrerol, descripcion, status 
             FROM rol 
             WHERE status != 10" . $whereAdmin . "
             ORDER BY idrol DESC"
        );
    }

    /** Un rol por su PK. */
    public function selectRol(int $idrol)
    {
        return $this->select(
            "SELECT idrol, nombrerol, descripcion, status FROM rol WHERE idrol = ?",
            [$idrol]
        );
    }

    /**
     * Crea un rol si su nombre no existe.
     *
     * @return int|string|false ID creado | RESPONSE_EXISTS | false en fallo BD
     */
    public function insertRol(string $rol, string $descripcion, int $status)
    {
        // Validación temprana amigable; la unicidad real la impone
        // el índice UNIQUE ux_rol_nombrerol (DB_S3).
        $existe = $this->select(
            "SELECT idrol FROM rol WHERE nombrerol = ? LIMIT 1",
            [$rol]
        );

        if (!empty($existe)) {
            return RESPONSE_EXISTS;
        }

        try {
            return $this->insert(
                "INSERT INTO rol(nombrerol, descripcion, status) VALUES(?, ?, ?)",
                [$rol, $descripcion, $status]
            );
        } catch (Exception $e) {
            // Duplicado por carrera (otra sesión lo creó primero)
            return RESPONSE_EXISTS;
        }
    }

    /**
     * Actualiza un rol validando nombre único excluyéndose a sí mismo.
     *
     * @return bool|string true | RESPONSE_EXISTS | false en fallo BD
     */
    public function updateRol(int $idrol, string $rol, string $descripcion, int $status)
    {
        $existe = $this->select(
            "SELECT idrol FROM rol WHERE nombrerol = ? AND idrol != ? LIMIT 1",
            [$rol, $idrol]
        );

        if (!empty($existe)) {
            return RESPONSE_EXISTS;
        }

        try {
            // Éxito = consulta válida (aunque 0 filas cambien); contrato v1 intacto.
            return $this->update(
                "UPDATE rol SET nombrerol = ?, descripcion = ?, status = ? WHERE idrol = ?",
                [$rol, $descripcion, $status, $idrol]
            );
        } catch (Exception $e) {
            return RESPONSE_EXISTS;
        }
    }

    /**
     * Eliminación lógica (status=0). Rechaza roles con usuarios asociados
     * para no dejar personas sin rol.
     *
     * @return string RESPONSE_SUCCESS | RESPONSE_EXISTS | RESPONSE_ERROR
     */
    public function deleteRol(int $idrol): string
    {
        $enUso = $this->select(
            "SELECT id_persona FROM persona WHERE id_rol = ? LIMIT 1",
            [$idrol]
        );

        if (!empty($enUso)) {
            return RESPONSE_EXISTS;
        }

        return $this->update(
            "UPDATE rol SET status = 10 WHERE idrol = ?",
            [$idrol]
        ) ? RESPONSE_SUCCESS : RESPONSE_ERROR;
    }
}
