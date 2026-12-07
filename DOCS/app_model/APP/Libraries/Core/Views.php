<?php
// ============================================================================
// Views.php - Renderizador de Vistas (Core del Sistema Marista)
// ============================================================================
// Responsabilidad única: localizar el archivo de vista correcto, inyectar
// los datos del controlador y ejecutarlo.
//
// Mejoras v2.0 (ver CORE_README.md sección "Changelog"):
//  1. Validación de existencia del archivo ANTES del require:
//     antes, una vista mal escrita provocaba un Fatal Error en pantalla
//     ("Failed opening required...") exponiendo rutas del servidor.
//  2. Sanitización del nombre de vista: solo [A-Za-z0-9_-] permitido,
//     bloqueando path traversal (ej. "../../Config/Config").
//  3. extract($data): las vistas pueden usar variables directas
//     ($page_tag) además del array $data completo (retrocompatible).
// ============================================================================

class Views
{
    /**
     * Renderiza una vista dentro del contexto del controlador.
     *
     * @param object $controller Instancia del controlador que solicita la vista
     * @param string $view       Nombre de la vista (sin extensión .php)
     * @param mixed  $data       Datos para la vista (típicamente un array)
     */
    public function getView($controller, string $view, $data = "")
    {
        $controllerName = get_class($controller);

        // Home es el único controlador cuyas vistas viven en Views/ raíz.
        // (Comportamiento histórico conservado para no romper el sitio público).
        // Soporta subcarpetas: "secciones/intro" -> Views/Manual/secciones/intro.php
        if ($controllerName === "Home") {
            $path = "Views/" . $this->sanitizeViewPath($view) . ".php";
        } else {
            $path = "Views/" . $this->sanitizeViewName($controllerName) . "/"
                  . $this->sanitizeViewPath($view) . ".php";
        }

        if (!is_file($path)) {
            error_log("[Views] Vista no encontrada: {$path} (solicitada por {$controllerName})");

            http_response_code(500);
            if ($this->isDevelopment()) {
                die('<b>Error de vista:</b> no existe <code>' . htmlspecialchars($path) . '</code>');
            }
            die('Lo sentimos, ocurrió un error al cargar esta página.');
        }

        // Las variables de $data quedan disponibles con su propio nombre en
        // la vista. El array $data original sigue accesible (compatibilidad
        // con vistas existentes que usan $data['clave']).
        if (is_array($data)) {
            extract($data, EXTR_SKIP); // EXTR_SKIP: no sobrescribe variables ya definidas
        }

        require $path;
    }

    /**
     * Valida nombres de vista/controlador: solo letras, números, guion y
     * guion bajo. Bloquea puntos y barras (path traversal).
     */
    private function sanitizeViewName(string $name): string
    {
        $clean = preg_replace('/[^A-Za-z0-9_\-]/', '', $name);
        if ($clean === '' || $clean === null) {
            error_log("[Views] Nombre de vista inválido rechazado: {$name}");
            http_response_code(400);
            die('Solicitud inválida.');
        }
        return $clean;
    }

    /**
     * Valida ruta de vista con subdirectorios: "secciones/intro"
     * Cada segmento se sanitiza por separado, permitiendo "/" como separador.
     */
    private function sanitizeViewPath(string $path): string
    {
        $parts = explode('/', $path);
        $cleanParts = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') { continue; }
            // Bloquear ".." y "."
            if ($part === '.' || $part === '..') {
                error_log("[Views] Path traversal bloqueado: {$path}");
                http_response_code(400);
                die('Solicitud inválida.');
            }
            $clean = preg_replace('/[^A-Za-z0-9_\-]/', '', $part);
            if ($clean === '' || $clean === null) {
                error_log("[Views] Segmento de vista inválido: {$part} en {$path}");
                http_response_code(400);
                die('Solicitud inválida.');
            }
            $cleanParts[] = $clean;
        }
        if (empty($cleanParts)) {
            error_log("[Views] Ruta de vista vacía: {$path}");
            http_response_code(400);
            die('Solicitud inválida.');
        }
        return implode('/', $cleanParts);
    }

    private function isDevelopment(): bool
    {
        return defined('ENVIRONMENT') && ENVIRONMENT === 'development';
    }
}
