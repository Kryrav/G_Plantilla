<?php
// ============================================================================
// APP Config.php - Plantilla Base CleanMVC
// ============================================================================
// Plantilla reutilizable para cualquier proyecto nuevo.
// Solo edita las secciones marcadas con [EDITAR].
//
// Checklist rapido despues de clonar:
//   1) Cambia BASE_URL y DB_NAME (seccion 2 y 3)
//   2) Cambia SITE_NAME / identidad (seccion 5)
//   3) Importa Database/install.sql y ajusta DB_USER/PASS
//   4) Edita MenuMap.php segun los modulos de tu proyecto
// ============================================================================

/* ============================================================================
 * 1. ENTORNO DE EJECUCION [EDITAR si pasas a produccion]
 * ========================================================================== */
define('ENVIRONMENT', 'development'); // 'development' | 'production'
// Cache-buster de CSS/JS (?v=APP_VERSION). Subirlo es OBLIGATORIO en cada
// cambio de estilo: sin esto el navegador sigue sirviendo el CSS viejo desde
// su cache y da la sensacion de que el fix "no funciona".
define('APP_VERSION', 'etapa1-20261206');
// define('DEBUG', true);

/* ============================================================================
 * 2. URL BASE [EDITAR]
 * ========================================================================== */
const BASE_URL = "http://localhost/git_repo/CleanMVC/APP";

/* ============================================================================
 * 3. BASE DE DATOS [EDITAR]
 * ========================================================================== */
const DB_HOST      = "localhost";
const DB_NAME      = "db_proyecto";
const DB_USER      = "root";
const DB_PASSWORD  = "";
const DB_CHARSET   = "utf8mb4";
const DB_COLLATION = "utf8mb4_unicode_ci";
const DB_TIMEZONE  = "-04:00";

/* ============================================================================
 * 4. LOCALIZACION
 * ========================================================================== */
date_default_timezone_set('America/La_Paz');
const SPD    = ".";
const SPM    = ",";
const SMONEY = "Bs";

/* ============================================================================
 * 5. IDENTIDAD DEL SITIO [EDITAR]
 * ========================================================================== */
define('SITE_NAME',        'Mi Proyecto');
define('SYSTEM_NAME',       'MP');
define('SITE_SHORT',       'MP');
define('SITE_DESCRIPTION', 'Descripcion del proyecto');
define('DEFAULT_EMAIL',    'info@dominio.com');
define('DEFAULT_PHONE',    '(000) 000-0000');
define('WEB_EMPRESA',      'www.dominio.com');

/* ============================================================================
 * 6. CORREO (PHPMailer)
 * ========================================================================== */
const NOMBRE_REMITENTE  = "Mi Proyecto";
const EMAIL_REMITENTE   = "no-reply@dominio.com";
const NOMBRE_EMPRESA    = "Mi Proyecto";
const SMTP_HOST   = 'smtp.gmail.com';
const SMTP_PORT   = 465;
const SMTP_USER   = 'tu_email@gmail.com';
const SMTP_PASS   = 'tu_app_password';
const SMTP_SECURE = 'ssl';
define('SMTP_DEBUG', 0);

/* ============================================================================
 * 7. CODIGOS DE RESPUESTA AJAX
 * ========================================================================== */
define('RESPONSE_SUCCESS',   'success');
define('RESPONSE_EXISTS',    'exists');
define('RESPONSE_ERROR',     'error');
define('RESPONSE_NOT_FOUND', 'not_found');
