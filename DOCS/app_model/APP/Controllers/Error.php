<?php
/**
 * AppError - Controlador de Errores del sistema
 * NOTA: No se usa "Error" porque colisiona con la clase Error nativa de PHP 7+.
 * El Router en Load.php busca la clase 'Error' específicamente, por lo que
 * este archivo debe declarar una clase que el Router pueda instanciar.
 */
class AppError extends Controllers
{
    public function __construct()
    {
        parent::__construct();
    }

    public function index(string $message = ''): void
    {
        $data['page_tag']   = 'Error — ' . SITE_NAME;
        $data['page_title'] = 'Error';
        $data['page_name']  = 'error';
        $data['error_msg']  = $message ?: 'Ha ocurrido un error inesperado.';
        $data['page_functions_js'] = '';

        $viewPath = 'Views/Error/error.php';
        if (is_file($viewPath)) {
            $this->views->getView($this, 'error', $data);
        } else {
            echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Error</title></head><body>';
            echo '<h1>Error</h1><p>' . htmlspecialchars($data['error_msg'], ENT_QUOTES, 'UTF-8') . '</p>';
            echo '<a href="' . base_url() . '">Volver al inicio</a>';
            echo '</body></html>';
        }
    }

    public function notFound(): void
    {
        $this->index('Página no encontrada (404).');
    }
}
