<?php
/**
 * Logout.php - Cierre de sesión (v2.0)
 * Sistema de Gestión Escolar Marista SS.CC.
 *
 * Invocado por enlaces GET directos (/logout desde nav_admin y header_admin).
 *
 * BUG v1 corregido:
 *   index() estaba declarado PRIVATE. El Router valida con method_exists()
 *   (que pasa indistintamente de la visibilidad) pero al invocar vía
 *   call_user_func_array desde fuera de la clase PHP lanza
 *   "cannot access private method Logout::index()" → página 500.
 *   Además el constructor destruía la sesión SIN exit, por lo que la
 *   ejecución continuaba hacia el Router y agravaba el fallo.
 *
 * v2.0:
 *   • Toda la lógica en index() PÚBLICO + exit inmediato tras redirigir.
 *   • Hereda de Controllers por consistencia del framework.
 *   • Cookie de sesión eliminada explícitamente (no basta session_destroy:
 *     la cookie PHPSESSID seguiría válida en el navegador).
 *   • Guard defensivo de session_status(): evita notice si algo ya inició
 *     la sesión antes en el mismo request.
 */

class Logout extends Controllers
{
    public function __construct()
    {
        parent::__construct();
    }

    /** GET|POST /logout — Destruye la sesión y redirige al login. */
    public function index(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Vaciar datos y destruir almacenamiento del lado servidor
        $_SESSION = [];
        session_unset();
        session_destroy();

        // Invalidar también la cookie en el navegador (expiración inmediata).
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $p['path'],
                'domain'   => $p['domain'],
                'secure'   => (bool) $p['secure'],
                'httponly' => true,
                'samesite' => $p['samesite'] ?? 'Lax',
            ]);
        }

        // Destino: la portada publica, no /login. base_url() sin argumento ya
        // devuelve la raiz de la app, que sirve la home. Antes terminaba en
        // /login y parecia un fallo de redireccion: no lo es, /login es una
        // pagina valida (misma vista que el drawer, en modo documento
        // completo), solo que el usuario que acaba de cerrar sesion espera
        // volver al portal, no a una pantalla de acceso.
        header('Location: ' . base_url());
        exit; // crítico: nada debe ejecutarse después de la redirección
    }
}
