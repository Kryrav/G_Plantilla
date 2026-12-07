<?php
// ============================================================================
// Load.php - Router Seguro (Core del Sistema Marista)
// ============================================================================
// Responsabilidad única: resolver Controlador/Metodo/Params y ejecutarlos
// con todas las validaciones de seguridad previas.
//
// Mejoras v2.0 (ver CORE_README.md sección "Changelog"):
//  1. Captura Throwable (no solo Exception): TypeError, ArgumentCountError
//     u otros Error nativos de PHP ya no muestran el stack trace al usuario.
//  2. Los mensajes de excepción SOLO se muestran en desarrollo; en
//     producción el usuario ve una página genérica sin detalles internos.
//  3. showError() ya no recibe mensajes de excepción crudos para códigos
//     de servidor: se registran en log y se ocultan del cliente.
//
// Seguridad conservada de v1: whitelist de caracteres, bloqueo de métodos
// mágicos, prevención de directory traversal, verificación de clase/método.
// ============================================================================

class Router {

    /**
     * Punto de entrada de alto nivel usado por index.php.
     *
     * Analiza la petición actual ($_GET['url'] inyectada por .htaccess),
     * aplica todas las sanitizaciones y despacha al controlador.
     * Deja a index.php como bootstrap puro (front controller delgado).
     *
     * @param string $defaultController Controlador si la URL viene vacía
     * @param string $defaultMethod     Método si la URL no lo especifica
     */
    public static function run(string $defaultController = 'Home', string $defaultMethod = 'index'): void {

        [$controller, $method, $params] = self::parseRequest($defaultController, $defaultMethod);

        // Debug opcional: activar con define('DEBUG', true) en Config.php
        if (defined('DEBUG') && DEBUG === true) {
            error_log("Router: {$controller}::{$method} Params: " . json_encode($params));
        }

        self::dispatch($controller, $method, $params);
    }

    /**
     * Convierte $_GET['url'] en [controlador, método, parámetros].
     *
     * Pipeline de sanitización (orden importa):
     *   1. FILTER_SANITIZE_URL  → solo caracteres válidos de URL
     *   2. explode('/')         → segmentos
     *   3. [a-z] whitelist      → controlador/método solo letras
     *   4. htmlspecialchars+strip_tags por parámetro → neutraliza HTML
     *      antes de que llegue a cualquier capa (defensa en profundidad;
     *      el escapado canónico ocurre igualmente en la salida/Vistas).
     *
     * @return array{0:string,1:string,2:array} [controlador, método, params]
     */
    public static function parseRequest(string $defaultController = 'Home', string $defaultMethod = 'index'): array {

        // 1. Obtener y normalizar la URL cruda
        $url = '';
        if (!empty($_GET['url'])) {
            $url = trim((string) $_GET['url'], '/');
            $url = filter_var($url, FILTER_SANITIZE_URL);
        }
        if ($url === false || $url === '') {
            $url = strtolower($defaultController) . '/' . $defaultMethod;
        }

        // 2. Segmentar
        $arrUrl = explode('/', $url);

        // 3. Controlador: letras, números y guión bajo → ucfirst (Home, Usuarios...)
        // FIX: permitir _ y números para módulos tipo dt_prueba (scaffolder permite _)
        $controller = strtolower((string) ($arrUrl[0] ?? ''));
        $controller = preg_replace('/[^a-z0-9_]/', '', $controller);
        $controller = $controller === '' ? $defaultController : ucfirst($controller);

        // 4. Método: letras, números y _
        $method = strtolower((string) ($arrUrl[1] ?? ''));
        $method = preg_replace('/[^a-z0-9_]/', '', $method);
        $method = $method === '' ? $defaultMethod : $method;

        // 5. Parámetros restantes, sanitizados uno por uno
        $params = [];
        $total  = count($arrUrl);
        for ($i = 2; $i < $total; $i++) {
            if ($arrUrl[$i] !== '') {
                $param = htmlspecialchars($arrUrl[$i], ENT_QUOTES, 'UTF-8');
                $param = strip_tags($param);
                $params[] = $param;
            }
        }

        return [$controller, $method, $params];
    }

    /**
     * Despacha la petición al controlador y método correspondientes.
     *
     * @param string $controller Nombre del controlador (ya sanitizado por index.php)
     * @param string $method     Nombre del método (ya sanitizado por index.php)
     * @param array  $params     Parámetros de URL adicionales
     */
    public static function dispatch($controller, $method, $params = []) {

        // 1. Validar nombres (solo letras permitidas)
        if (!self::isValidName($controller) || !self::isValidName($method)) {
            self::showError(400, "Nombre de controlador o método inválido");
            return;
        }

        // 2. Formatear nombres
        $controller = ucfirst($controller);
        $controllerFile = "Controllers/" . $controller . ".php";

        // 3. Prevenir directory traversal attacks
        if (!self::isValidPath($controllerFile)) {
            self::showError(404, "Controlador no encontrado");
            return;
        }

        // 4. Verificar existencia del archivo
        if (!file_exists($controllerFile)) {
            self::showError(404, "Controlador no encontrado: " . $controller);
            return;
        }

        // 5. Cargar controlador
        require_once $controllerFile;

        // 6. Verificar que la clase exista
        if (!class_exists($controller)) {
            self::showError(500, "La clase del controlador no existe: " . $controller);
            return;
        }

        // 7. Instanciar controlador (su constructor puede redirigir con exit,
        //    p.ej. Login cuando ya hay sesión activa; por eso va antes del try).
        try {
            $controllerInstance = new $controller();
        } catch (Throwable $e) {
            self::logThrowable($e, "Instanciando {$controller}");
            self::showError(500, self::isDevelopment()
                ? "Error al instanciar el controlador: " . $e->getMessage()
                : "Error interno del servidor");
            return;
        }

        // 8. Lista de métodos prohibidos por seguridad (métodos mágicos)
        $forbiddenMethods = [
            '__construct', '__destruct', '__call', '__callStatic',
            '__get', '__set', '__isset', '__unset', '__sleep',
            '__wakeup', '__toString', '__invoke', '__set_state',
            '__clone', '__debugInfo', '__serialize', '__unserialize'
        ];

        // 9. Verificar método
        if (in_array(strtolower($method), $forbiddenMethods, true)) {
            self::showError(403, "Método no permitido por seguridad");
            return;
        }

        if (!method_exists($controllerInstance, $method)) {
            self::showError(404, "Método no encontrado: " . $method);
            return;
        }

        // 10. Ejecutar método con parámetros.
        //     Throwable captura Exception Y Error (TypeError,
        //     ArgumentCountError, PDOException no atrapada, etc.)
        try {
            call_user_func_array([$controllerInstance, $method], $params);
        } catch (Throwable $e) {
            self::logThrowable($e, "{$controller}::{$method}");

            if (self::isDevelopment()) {
                self::showError(500, "Error en la ejecución: " . $e->getMessage());
            } else {
                self::showError(500, "Ocurrió un error inesperado. Intente más tarde.");
            }
        }
    }

    /**
     * Valida que un nombre solo contenga letras, números y _
     */
    private static function isValidName($name): bool {
        return preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/', $name) === 1;
    }

    /**
     * Valida que la ruta sea segura (previene directory traversal)
     */
    private static function isValidPath($path): bool {
        // Normalizar la ruta
        $normalizedPath = realpath($path) ?: $path;

        // Verificar que no intente salir del directorio raíz
        $basePath = realpath("Controllers/");
        if ($basePath === false) {
            return false;
        }

        // Asegurar que la ruta comience con el directorio base
        return strpos($normalizedPath, $basePath) === 0;
    }

    /**
     * ¿Estamos en entorno de desarrollo?
     */
    private static function isDevelopment(): bool {
        return defined('ENVIRONMENT') && ENVIRONMENT === 'development';
    }

    /**
     * Registro técnico del error (para el desarrollador, nunca visible al cliente).
     */
    private static function logThrowable(Throwable $e, string $context): void {
        error_log(sprintf(
            "[%s] Router Throwable en %s: %s (%s)\n%s",
            date('Y-m-d H:i:s'),
            $context,
            $e->getMessage(),
            get_class($e),
            $e->getTraceAsString()
        ));
    }

    /**
     * Muestra página de error.
     *
     * NOTA DE SEGURIDAD: los códigos >= 500 ocultan SIEMPRE el mensaje
     * detallado salvo que ENVIRONMENT sea 'development'. Los mensajes
     * de errores 4xx son informativos y seguros de mostrar (p.ej. el
     * nombre del controlador solicitado).
     */
    private static function showError($code, $message) {
        http_response_code($code);

        // Loggear error siempre (auditoría)
        error_log("Error $code: $message - URL: " . ($_SERVER['REQUEST_URI'] ?? ''));

        // En producción, nunca exponer detalles de errores de servidor
        if ($code >= 500 && !self::isDevelopment()) {
            $message = "Error interno del servidor";
        }

        // Intentar cargar controlador de errores personalizado
        $errorController = "Controllers/Error.php";
        if (file_exists($errorController)) {
            require_once $errorController;
            if (class_exists('Error')) {
                $errorInstance = new Error();
                if (method_exists($errorInstance, 'index')) {
                    $errorInstance->index($message);
                    return;
                }
            }
        }

        // Página de error por defecto
        self::defaultErrorPage($code, $message);
    }

    /**
     * Página de error por defecto
     */
    private static function defaultErrorPage($code, $message) {
        $titles = [
            400 => 'Solicitud incorrecta',
            403 => 'Acceso prohibido',
            404 => 'Página no encontrada',
            500 => 'Error del servidor'
        ];

        $title = isset($titles[$code]) ? $titles[$code] : 'Error';

        echo '<!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>' . $code . ' - ' . $title . '</title>
            <style>
                body { font-family: Arial, sans-serif; text-align: center; padding: 50px; }
                h1 { color: #333; font-size: 50px; }
                h2 { color: #666; }
                .error-code { color: #dc3545; }
                .error-message { color: #6c757d; max-width: 600px; margin: 20px auto; }
                .home-link { display: inline-block; margin-top: 20px; padding: 10px 20px;
                            background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
            </style>
        </head>
        <body>
            <h1><span class="error-code">' . (int) $code . '</span> - ' . htmlspecialchars($title) . '</h1>
            <h2>' . htmlspecialchars($message) . '</h2>
            <a href="' . BASE_URL . '" class="home-link">Volver al inicio</a>
        </body>
        </html>';
    }
}
