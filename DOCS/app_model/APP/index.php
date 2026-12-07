<?php
declare(strict_types=1);
// ============================================================================
// index.php - Front Controller CleanMVC APP
// ============================================================================
// Prepara el entorno y despacha al Router.
// Flujo: .htaccess → index.php → Router::run() → Controlador → Modelo/Vista
// ============================================================================

/* 1. CONFIGURACION Y HELPERS ------------------------------------------------ */
require_once __DIR__ . '/Config/Config.php';
require_once __DIR__ . '/Helpers/Helpers.php';

/* 2. POLITICA DE ERRORES SEGUN ENTORNO -------------------------------------- */
if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL);
}

/* 3. ENDURECIMIENTO DE SESIONES --------------------------------------------- */
ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_samesite', 'Lax');
if (defined('ENVIRONMENT') && ENVIRONMENT !== 'development') {
    ini_set('session.cookie_secure', '1');
}

/* 4. CABECERAS HTTP GLOBALES ------------------------------------------------ */
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

/* 5. NUCLEO DEL FRAMEWORK --------------------------------------------------- */
require_once __DIR__ . '/Libraries/Core/Autoload.php';
require_once __DIR__ . '/Libraries/Core/Load.php';

/* 6. DESPACHO --------------------------------------------------------------- */
Router::run('Home', 'index');
