<?php
declare(strict_types=1);

/**
 * Home - Controlador Base Publico
 * ============================================================================
 * Pagina principal publica. NO requiere login.
 * Los proyectos hijos pueden sobrescribir los metodos para agregar
 * contenido especifico de su rubro.
 * ============================================================================
 */
class Home extends Controllers
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Pagina principal.
     */
    public function index(): void
    {
        $institucion   = $this->model->getInstitucion();
        $gestionActiva = $this->model->getGestionActiva();
        $estadisticas  = $this->model->getEstadisticas();

        $nombre   = $institucion['nombre']   ?? SITE_NAME;
        $eslogan  = $institucion['eslogan']  ?? SITE_DESCRIPTION;

        $data['page_tag']         = $nombre . ' - ' . $eslogan;
        $data['page_title']       = $nombre;
        $data['page_name']        = 'home';
        $data['page_description'] = $institucion['descripcion'] ?? SITE_DESCRIPTION;
        $data['institucion']      = $institucion;
        $data['gestionActiva']    = $gestionActiva;
        $data['estadisticas']     = $estadisticas;
        $data['anio_actual']      = date('Y');

        $this->views->getView($this, 'home', $data);
    }

    /**
     * Institucional.
     */
    public function about(): void
    {
        $institucion = $this->model->getInstitucion();

        $data['page_tag']    = 'Nuestra Institucion - ' . ($institucion['nombre'] ?? SITE_NAME);
        $data['page_title']  = 'Nuestra Institucion';
        $data['page_name']   = 'about';
        $data['institucion'] = $institucion;
        $data['anio_actual'] = date('Y');

        $this->views->getView($this, 'about', $data);
    }

    /**
     * Contacto.
     */
    public function contact(): void
    {
        $institucion = $this->model->getInstitucion();
        $contacto    = $this->model->getContactoEmergencia();

        $data['page_tag']    = 'Contacto - ' . ($institucion['nombre'] ?? SITE_NAME);
        $data['page_title']  = 'Contacto';
        $data['page_name']   = 'contact';
        $data['institucion'] = $institucion;
        $data['contacto']    = $contacto;
        $data['anio_actual'] = date('Y');

        $this->views->getView($this, 'contact', $data);
    }
}