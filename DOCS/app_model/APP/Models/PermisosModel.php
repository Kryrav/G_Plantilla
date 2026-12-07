<?php 
/**
 * PermisosModel.php - Modelo del módulo de permisos (v2.2 — Fase 2)
 * Sistema de Gestión Escolar Marista SS.CC.
 *
 * Cambios Fase 2:
 *   • 100% prepared statements: selectPermisosRol()/deletePermisos() aún
 *     interpolaban el id (seguro por casting int, pero inconsistente con
 *     la regla de oro del Core).
 *   • selectPermisosRol indexado por moduloid directamente desde el modelo:
 *     elimina el remapeo posicional que era fuente de corrupción (T2).
 *   • insertPermisos tolera carrera contra UNIQUE(rolid,moduloid) de DB_S3.
 */

class PermisosModel extends Mysql
{
    public function __construct()
    {
        parent::__construct();
    }

    /** Módulos activos disponibles para asignar permisos. */
    public function selectModulos(): array
    {
        return $this->select_all(
            "SELECT idmodulo, titulo, descripcion, status 
             FROM modulo 
             WHERE status != 0 
             ORDER BY idmodulo"
        );
    }

    /** Nombre de un rol (para títulos contextuales del modal de permisos). */
    public function getNombreRol(int $idrol): string
    {
        $row = $this->select("SELECT nombrerol FROM rol WHERE idrol = ?", [$idrol]);
        return $row['nombrerol'] ?? '';
    }

    /**
     * Filas crudas de permisos de un rol (rolid, moduloid, r, w, u, d).
     */
    public function selectPermisosRol(int $idrol): array
    {
        return $this->select_all(
            "SELECT rolid, moduloid, r, w, u, d 
             FROM permisos 
             WHERE rolid = ?",
            [$idrol]
        );
    }

    /**
     * Mapa de permisos de un rol indexado por moduloid.
     * Formato consumido por controlador/modal — sin posiciones ambiguas.
     *
     * @return array [moduloid => ['r'=>int,'w'=>int,'u'=>int,'d'=>int]]
     */
    public function mapaPermisosRol(int $idrol): array
    {
        $mapa = [];
        foreach ($this->selectPermisosRol($idrol) as $fila) {
            $mapa[(int) $fila['moduloid']] = [
                'r' => (int) $fila['r'],
                'w' => (int) $fila['w'],
                'u' => (int) $fila['u'],
                'd' => (int) $fila['d'],
            ];
        }
        return $mapa;
    }

    /** Elimina TODOS los permisos de un rol (usar dentro de transacción). */
    public function deletePermisos(int $idrol): bool
    {
        try {
            return $this->delete(
                "DELETE FROM permisos WHERE rolid = ?",
                [$idrol]
            );
        } catch (Exception $e) {
            // Duplicado imposible aquí; fallo real → false para rollback
            error_log("[PermisosModel] deletePermisos rol {$idrol}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Inserta una fila de permiso. Tolerante a carrera contra
     * UNIQUE(rolid, moduloid): si la fila ya existe la actualiza.
     */
    public function insertPermisos(int $idrol, int $idmodulo, int $r, int $w, int $u, int $d): bool
    {
        try {
            $resultado = $this->insert(
                "INSERT INTO permisos(rolid, moduloid, r, w, u, d) VALUES(?, ?, ?, ?, ?, ?)",
                [$idrol, $idmodulo, $r, $w, $u, $d]
            );
            return $resultado !== false;

        } catch (Exception $e) {
            // Carrera UNIQUE: actualizar en lugar de fallar toda la transacción
            try {
                return $this->update(
                    "UPDATE permisos SET r = ?, w = ?, u = ?, d = ? WHERE rolid = ? AND moduloid = ?",
                    [$r, $w, $u, $d, $idrol, $idmodulo]
                );
            } catch (Exception $e2) {
                error_log("[PermisosModel] insertPermisos rol {$idrol} mod {$idmodulo}: " . $e2->getMessage());
                return false;
            }
        }
    }

    /**
     * Permisos por módulo para la sesión (consumido por Helpers::getPermisos).
     * Contrato histórico intacto: [moduloid => fila completa].
     */
    public function permisosModulo(int $idrol): array
    {
        $request = $this->select_all(
            "SELECT p.rolid,
                    p.moduloid,
                    m.titulo AS modulo,
                    p.r,
                    p.w,
                    p.u,
                    p.d
             FROM permisos p
             INNER JOIN modulo m ON p.moduloid = m.idmodulo
             WHERE p.rolid = ?",
            [$idrol]
        );

        $arrPermisos = [];
        foreach ($request as $fila) {
            $arrPermisos[(int) $fila['moduloid']] = $fila;
        }
        return $arrPermisos;
    }
}
