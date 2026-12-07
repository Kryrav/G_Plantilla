<?php
declare(strict_types=1);

/**
 * HomeModel - Modelo Base para Pagina Principal
 * ============================================================================
 * Modelo limpio y reutilizable. Los proyectos hijos deben sobrescribir
 * los metodos para retornar datos especificos de su rubro.
 * ============================================================================
 */

class HomeModel extends Mysql
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Datos de la empresa/institucion.
     * @return array|null
     */
    public function getDatosEmpresa(): ?array
    {
        $sql = "SELECT * FROM institucion WHERE id_institucion = 1 AND status = 1 LIMIT 1";
        $row = $this->select($sql);
        return $row ?: null;
    }

    /**
     * Alias para getDatosEmpresa() - compatibilidad con el controlador base.
     * @return array|null
     */
    public function getInstitucion(): ?array
    {
        return $this->getDatosEmpresa();
    }

    /**
     * Estadisticas basicas para hero/KPIs.
     * @return array
     */
    public function getEstadisticas(): array
    {
        $totalUsuarios = $this->select("SELECT COUNT(*) FROM persona WHERE status = 1");
        return [
            'total_usuarios' => (int) ($totalUsuarios ?: 0),
        ];
    }

    /**
     * Gestion activa.
     * @return array|null
     */
    public function getGestionActiva(): ?array
    {
        $sql = "SELECT * FROM gestion WHERE status = 1 AND cerrada = 0 ORDER BY gestion DESC LIMIT 1";
        $row = $this->select($sql);
        if (!$row) {
            $row = $this->select("SELECT * FROM gestion WHERE status = 1 ORDER BY gestion DESC LIMIT 1");
        }
        return $row ?: null;
    }

    /**
     * Contacto de emergencia.
     * @return array|null
     */
    public function getContactoEmergencia(): ?array
    {
        $sql = "SELECT telefono, email, direccion, valor FROM configuracion WHERE tipo = 'emergencia' AND status = 1 LIMIT 1";
        $row = $this->select($sql);
        return $row ?: null;
    }
}