<?php
declare(strict_types=1);

class ConfiguracionModel extends Mysql
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getInstitucion(): ?array
    {
        return $this->select(
            'SELECT id_institucion, nombre, sigla, eslogan, descripcion,
                    mision, vision,
                    direccion, maps_url, telefono, email, sitio_web, horario_atencion
             FROM institucion
             WHERE id_institucion = 1 AND status = 1
             LIMIT 1'
        ) ?: null;
    }

    public function saveInstitucion(array $data): bool
    {
        try {
            return $this->update(
                'UPDATE institucion
                 SET nombre = ?, sigla = ?, eslogan = ?, descripcion = ?,
                     mision = ?, vision = ?,
                     direccion = ?, maps_url = ?, telefono = ?, email = ?, sitio_web = ?,
                     horario_atencion = ?
                 WHERE id_institucion = 1',
                [
                    $data['nombre'],
                    $data['sigla'] !== '' ? $data['sigla'] : null,
                    $data['eslogan'] !== '' ? $data['eslogan'] : null,
                    $data['descripcion'] !== '' ? $data['descripcion'] : null,
                    $data['mision'] !== '' ? $data['mision'] : null,
                    $data['vision'] !== '' ? $data['vision'] : null,
                    $data['direccion'] !== '' ? $data['direccion'] : null,
                    $data['maps_url'] !== '' ? $data['maps_url'] : null,
                    $data['telefono'] !== '' ? $data['telefono'] : null,
                    $data['email'] !== '' ? $data['email'] : null,
                    $data['sitio_web'] !== '' ? $data['sitio_web'] : null,
                    $data['horario_atencion'] !== '' ? $data['horario_atencion'] : null,
                ]
            );
        } catch (Exception $e) {
            error_log('[ConfiguracionModel] saveInstitucion: ' . $e->getMessage());
            return false;
        }
    }
}
