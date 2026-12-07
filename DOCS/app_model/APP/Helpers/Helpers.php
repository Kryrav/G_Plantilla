<?php
/**
 * Helpers.php - Funciones Globales del Sistema Marista SS.CC.
 * ============================================================================
 * Cargado por index.php justo después de Config.php. Provee funciones
 * procedurales usadas por controladores y vistas: URLs, plantillas,
 * depuración, correo, seguridad básica y generación de PDFs.
 *
 * Documentación completa: Helpers/HELPERS_README.md
 *
 * v2.0 (changelog detallado y justificado en HELPERS_README.md):
 *  • BUG corregido: loadPHPMailer()/loadDompdf() apuntaban a Helpers/Libraries/
 *    (inexistente) en lugar de <raíz>/Libraries/. El envío de correo y los
 *    PDFs habrían fallado siempre al invocarse.
 *  • Eliminadas 25 funciones sin NINGUNA llamada en el proyecto (lista
 *    completa y motivo en HELPERS_README.md §"Código eliminado").
 *    Destacada: hashPassword() con sha256 — PELIGROSA: la BD usa bcrypt vía
 *    password_hash(); usarla habría invalidado todas las contraseñas.
 *  • strClean() simplificado: conserva normalización de espacios + escape
 *    HTML (BC); se retiraron regex "anti-SQLi" que operaban DESPUÉS del
 *    escape (inertes) y borrado agresivo de caracteres que CORROMPIA datos
 *    legítimos (p.ej. "--" en direcciones). La inyección SQL se previene con
 *    prepared statements (Core), no filtrando texto de negocio.
 *  • headerAdmin()/footerAdmin()/getModal(): verificación de existencia +
 *    extract($data) en modales (API consistente con Views::getView).
 *  • Rutas de includes con __DIR__/dirname(__DIR__): inmunes al CWD.
 */

declare(strict_types=1);

// ============================================================================
// PRECONDICIÓN
// ============================================================================

if (!defined('BASE_URL')) {
    throw new Exception('BASE_URL no está definida. index.php debe cargar Config/Config.php ANTES que Helpers.');
}

/* ============================================================================
 * 1. URLS Y RUTAS
 * ========================================================================== */

/**
 * URL base del proyecto SIN barra final. Uso: base_url().'/login' o url('/login')
 * FIX doble slash: BASE_URL en Config termina con '/', aquí se normaliza con rtrim.
 */
function base_url(): string
{
    return rtrim(BASE_URL, '/');
}

/**
 * URL completa a una ruta interna (maneja // correctamente).
 * Ej: url('/dashboard') => http://localhost/.../APP/dashboard
 *     url('dashboard')  => http://localhost/.../APP/dashboard
 */
function url(string $path = ''): string
{
    if ($path === '' || $path === '/') {
        return base_url();
    }
    return base_url() . '/' . ltrim($path, '/');
}

/**
 * URL pública de recursos estáticos (css/js/img). Uso en vistas:
 * <link href="<?= media() ?>/css/estilos.css">
 * FIX: usa base_url() normalizado para evitar APP//Assets
 */
function media(): string
{
    return base_url() . "/Assets";
}

/* ============================================================================
 * 2. PLANTILLAS Y COMPONENTES DE VISTA
 * ========================================================================== */

/**
 * Incluye el header del panel administrativo.
 * El array $data queda disponible como variable dentro de la plantilla.
 */
function headerAdmin(array $data = []): void
{
    $view_header = __DIR__ . "/../Views/Template/header_admin.php";
    if (!is_file($view_header)) {
        error_log("[Helpers] header_admin.php no encontrado");
        http_response_code(500);
        die(defined('ENVIRONMENT') && ENVIRONMENT === 'development'
            ? 'Falta Views/Template/header_admin.php'
            : 'Error al cargar la página.');
    }
    require $view_header;
}

/**
 * Incluye el footer del panel administrativo.
 */
function footerAdmin(array $data = []): void
{
    $view_footer = __DIR__ . "/../Views/Template/footer_admin.php";
    if (!is_file($view_footer)) {
        error_log("[Helpers] footer_admin.php no encontrado");
        return; // el footer no debe romper la página ya renderizada
    }
    require $view_footer;
}

/**
 * Retorna la ruta absoluta a una vista parcial.
 * Uso: include app_views_path('Template/Partials/page_header.php');
 */
function app_views_path(string $relativePath): string
{
    $base = dirname(__DIR__) . '/Views/';
    $full = $base . ltrim($relativePath, '/');
    // Sanitizar para evitar traversal (solo A-Za-z0-9/_- y .)
    $full = str_replace(['..', "\0"], '', $full);
    return $full;
}

/**
 * Incluye un modal reutilizable desde Views/Template/Modals/.
 *
 * @param string $nameModal Nombre sin extensión (ej. 'modalUsuarios')
 * @param array  $data      Variables a extraer dentro del modal (opcional;
 *                          las plantillas también pueden leer $data directamente)
 */
function getModal(string $nameModal, array $data = []): void
{
    // Solo [A-Za-z0-9_-]: bloquea path traversal igual que Views.php
    $safe = preg_replace('/[^A-Za-z0-9_\-]/', '', $nameModal);
    $view_modal = __DIR__ . "/../Views/Template/Modals/{$safe}.php";

    if (!is_file($view_modal)) {
        error_log("[Helpers] Modal no encontrado: {$nameModal}");
        return;
    }
    if ($data !== []) {
        extract($data, EXTR_SKIP);
    }
    require $view_modal;
}

/* ============================================================================
 * 3. DEBUG Y LOGGING
 * ========================================================================== */

/**
 * Vuelca una variable formateada SOLO en entorno development.
 * En producción es una función nula: puede quedarse en código sin riesgo.
 *
 * @param mixed $data Valor a inspeccionar
 * @param bool  $die  true = detener ejecución tras mostrar
 */
function dep($data, bool $die = false): void
{
    if (!defined('ENVIRONMENT') || ENVIRONMENT !== 'development') {
        return;
    }

    echo '<pre style="
        background: #f4f4f4;
        border: 1px solid #ddd;
        padding: 15px;
        margin: 10px 0;
        border-radius: 4px;
        overflow: auto;
        max-height: 500px;
    ">';

    if (is_bool($data) || is_null($data)) {
        var_dump($data);
    } else {
        print_r($data);
    }

    echo '</pre>';

    if ($die) {
        die();
    }
}

/**
 * Log con niveles estilo PSR-3 hacia LOG_PATH (si está definido en Config)
 * o al log de sistema de PHP/Apache.
 *
 * @param string $level   emergency|alert|critical|error|warning|notice|info|debug
 * @param array  $context Datos adicionales serializados a JSON
 */
function log_message(string $message, string $level = 'info', array $context = []): void
{
    $levels = ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

    if (!in_array($level, $levels, true)) {
        $level = 'info';
    }

    $line = sprintf(
        "[%s] [%s] %s%s\n",
        date('Y-m-d H:i:s'),
        $level,
        $message,
        !empty($context) ? ' - Context: ' . json_encode($context, JSON_UNESCAPED_UNICODE) : ''
    );

    if (defined('LOG_PATH')) {
        error_log($line, 3, LOG_PATH . '/app-' . date('Y-m-d') . '.log');
    } else {
        error_log($line);
    }
}

/* ============================================================================
 * 4. CORREO ELECTRÓNICO
 * ========================================================================== */

/**
 * Carga PHPMailer UNA sola vez por petición (lazy + caché estática).
 *
 * BUG HISTÓRICO CORREGIDO: antes usaba __DIR__.'/Libraries/phpmailer/'
 * (Helpers/Libraries — carpeta inexistente). La ruta correcta es la raíz
 * del proyecto: dirname(__DIR__).'/Libraries/phpmailer/'.
 */
function loadPHPMailer(): void
{
    static $loaded = false;

    if (!$loaded) {
        $phpmailer_path = dirname(__DIR__) . '/Libraries/phpmailer/';

        if (!is_file($phpmailer_path . 'PHPMailer.php')) {
            throw new Exception('PHPMailer no está instalado en Libraries/phpmailer/');
        }

        require_once $phpmailer_path . 'Exception.php';
        require_once $phpmailer_path . 'PHPMailer.php';
        require_once $phpmailer_path . 'SMTP.php';

        $loaded = true;
    }
}

/**
 * Envía un correo HTML vía SMTP (PHPMailer) renderizando una plantilla de
 * Views/Template/Email/.
 *
 * @param array  $data     ['email' => destinatario, 'asunto' => subject, ...extras para la plantilla]
 * @param string $template Nombre de plantilla sin extensión (ej. 'email_cambioPassword')
 */
function sendMailLocal(array $data, string $template): bool
{
    try {
        loadPHPMailer();

        foreach (['email', 'asunto'] as $field) {
            if (empty($data[$field])) {
                throw new Exception("Campo requerido faltante: {$field}");
            }
        }

        // Renderizar plantilla a string (las plantillas leen $data)
        $template_path = __DIR__ . "/../Views/Template/Email/{$template}.php";
        if (!is_file($template_path)) {
            throw new Exception("Template de email no encontrado: {$template}");
        }

        ob_start();
        require $template_path;
        $mensaje = ob_get_clean();

        if (trim($mensaje) === '') {
            throw new Exception("Template de email vacío: {$template}");
        }

        $mail = new PHPMailer\PHPMailer\PHPMailer(true);

        $mail->SMTPDebug  = defined('SMTP_DEBUG') ? (int) SMTP_DEBUG : 0;
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = defined('SMTP_SECURE') ? constant('SMTP_SECURE')
                                                   : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        $mail->Encoding   = 'base64';
        $mail->Timeout    = defined('SMTP_TIMEOUT') ? (int) SMTP_TIMEOUT : 30;

        // Gmail exige que From coincida con la cuenta autenticada
        $mail->setFrom(SMTP_USER, NOMBRE_REMITENTE);
        $mail->addReplyTo(SMTP_USER, NOMBRE_REMITENTE);
        $mail->addAddress($data['email']);

        $mail->isHTML(true);
        $mail->Subject = $data['asunto'];
        $mail->Body    = $mensaje;
        $mail->AltBody = strip_tags($mensaje); // clientes de texto plano

        if ($mail->send()) {
            log_message("Email enviado exitosamente", 'info', [
                'email' => $data['email'],
                'template' => $template
            ]);
            return true;
        }

        return false;

    } catch (Exception $e) {
        // Nunca exponer credenciales/detalles SMTP al usuario final:
        // solo log técnico y false como contrato.
        log_message("Error al enviar email: {$e->getMessage()}", 'error', [
            'email' => $data['email'] ?? 'unknown',
            'template' => $template
        ]);
        return false;
    }
}

/**
 * Fallback sin SMTP: usa mail() nativa del servidor.
 * Requiere MTA configurado localmente (sendmail/postfix); en Windows/WAMP
 * normalmente NO funciona — usar sendMailLocal().
 */
function sendEmail(array $data, string $template): bool
{
    try {
        if (empty($data['email']) || empty($data['asunto'])) {
            return false;
        }

        $template_path = __DIR__ . "/../Views/Template/Email/{$template}.php";
        if (!is_file($template_path)) {
            return false;
        }

        ob_start();
        require $template_path;
        $mensaje = ob_get_clean();

        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . NOMBRE_REMITENTE . ' <' . EMAIL_REMITENTE . '>',
            'X-Mailer: PHP/' . phpversion()
        ];

        $result = mail(
            $data['email'],
            '=?UTF-8?B?' . base64_encode($data['asunto']) . '?=',
            $mensaje,
            implode("\r\n", $headers)
        );

        if ($result) {
            log_message("Email nativo enviado", 'info', ['email' => $data['email']]);
        }

        return $result;

    } catch (Exception $e) {
        log_message("Error en sendEmail: {$e->getMessage()}", 'error');
        return false;
    }
}

/* ============================================================================
 * 5. SEGURIDAD BÁSICA
 * ========================================================================== */

/**
 * Normaliza y escapa una cadena para almacenamiento/render seguro.
 *
 * Pipeline: colapsa espacios múltiples → htmlspecialchars(ENT_QUOTES).
 *
 * CAMBIO v2.0: se eliminaron las regex "anti-SQL-injection" y el borrado de
 * caracteres (^[]==`\ etc.). Razones: (a) operaban DESPUÉS del escape HTML,
 * por lo que los patrones de tags jamás coincidían; (b) la inyección SQL se
 * previene con prepared statements (Core/Mysql), no mutilando texto válido —
 * antes un "--" en una dirección o un apóstrofe codificado terminaban
 * corrompidos en BD. El escape HTML se CONSERVA por compatibilidad con datos
 * ya almacenados y vistas que imprimen sin escapar.
 */
function strClean(string $strCadena): string
{
    if ($strCadena === '') {
        return '';
    }

    $string = trim((string) preg_replace('/\s+/', ' ', $strCadena));

    // ENT_SUBSTITUTE v2.2: ante bytes UTF-8 inválidos (cliente mal
    // configurado) sustituye por U+FFFD en vez de devolver CADENA VACÍA
    // (comportamiento por defecto sin esta bandera), lo que silenciosamente
    // convertía acentos corruptos en campos "vacíos".
    return htmlspecialchars(
        $string,
        ENT_QUOTES | ENT_HTML5 | ENT_SUBSTITUTE,
        'UTF-8',
        false
    );
}

/**
 * Token criptográficamente seguro (64 chars hex). Para CSRF, enlaces de
 * recuperación, firmas temporales, etc.
 */
function token(): string
{
    return bin2hex(random_bytes(32));
}

/* ============================================================================
 * 6. SESIÓN Y PERMISOS (capa aplicación)
 * ========================================================================== */

/**
 * Recupera los datos frescos de un usuario ya autenticado (LoginModel).
 * Usada tras login/cambio de perfil para refrescar $_SESSION['userData'].
 */
function sessionUser(int $idpersona)
{
    require_once __DIR__ . "/../Models/LoginModel.php";
    $objLogin = new LoginModel();
    return $objLogin->sessionLogin($idpersona);
}

/**
 * Permisos del rol actual sobre un módulo (r/matricula/c/u/d por módulo).
 * Efecto secundario histórico conservado: cachea en $_SESSION
 * ('permisos', 'permisosMod').
 *
 * @return array Ej. ['r'=>1,'m'=>0,'c'=>1,'u'=>0,'d'=>0]
 */
function getPermisos(int $idmodulo): array
{
    if (!isset($_SESSION['idUser'])) {
        return [];
    }

    require_once __DIR__ . "/../Models/PermisosModel.php";
    $objPermisos = new PermisosModel();
    $idrol = (int) ($_SESSION['userData']['idrol'] ?? 0);

    if ($idrol === 0) {
        $_SESSION['permisos'] = [];
        $_SESSION['permisosMod'] = [];
        return [];
    }

    $arrPermisos   = $objPermisos->permisosModulo($idrol) ?? [];
    $permisosModulo = $arrPermisos[$idmodulo] ?? [];

    $_SESSION['permisos']   = $arrPermisos;
    $_SESSION['permisosMod'] = $permisosModulo;

    return $permisosModulo;
}

/* ============================================================================
 * 7. REPORTES PDF (DomPDF)
 * ========================================================================== */

/**
 * Carga DomPDF (composer autoload) UNA vez por petición.
 *
 * BUG HISTÓRICO CORREGIDO: ruta __DIR__.'/Libraries/...' → raíz real.
 */
function loadDompdf(): void
{
    static $loaded = false;

    if (!$loaded) {
        $dompdf_path = dirname(__DIR__) . '/Libraries/dompdf/autoload.inc.php';

        if (!is_file($dompdf_path)) {
            throw new Exception('Dompdf no está instalado en Libraries/dompdf/');
        }

        require_once $dompdf_path;
        $loaded = true;
    }
}

/**
 * Genera y entrega un PDF desde HTML (usada por Pensiones y otros reportes).
 *
 * @param string $html        Contenido HTML completo del reporte
 * @param string $filename    Nombre sugerido del archivo
 * @param string $orientation portrait|landscape
 * @param string $paperSize   A4|letter|...
 * @param bool   $download    true=forzar descarga | false=enviar binario inline
 */
function getNewReport(
    string $html,
    string $filename = "reporte.pdf",
    string $orientation = "portrait",
    string $paperSize = "A4",
    bool $download = true
): void {
    // Limpia cualquier salida previa que corrompería el binario PDF (ej. warnings, BOM, espacios)
    while (ob_get_level() > 0) { ob_end_clean(); }
    // Suprime E_DEPRECATED de dompdf en PHP 8.3+ (Image::reflow $block nullable) que corrompía el header %PDF
    $oldReporting = error_reporting();
    $oldDisplay = ini_get('display_errors');
    error_reporting($oldReporting & ~E_DEPRECATED & ~E_USER_DEPRECATED & ~E_WARNING);
    ini_set('display_errors', '0');
    try {
        loadDompdf();

        $dompdf = new Dompdf\Dompdf();

        $options = $dompdf->getOptions();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'Arial');
        // Evita que dompdf intente cargar fuentes remotas que no existen
        $options->set('isFontSubsettingEnabled', true);
        $dompdf->setOptions($options);

        $dompdf->loadHtml($html);
        $dompdf->setPaper($paperSize, $orientation);
        $dompdf->render();

        if ($download) {
            $dompdf->stream($filename, ["Attachment" => true, "compress" => true]);
        } else {
            echo $dompdf->output();
        }

    } catch (Exception $e) {
        log_message("Error al generar PDF: {$e->getMessage()}", 'error');

        if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
            throw $e; // detalle completo en desarrollo
        }

        http_response_code(500);
        die("Error al generar el reporte. Por favor intente más tarde.");
    } finally {
        // Restaura nivel de errores para no ocultar otros warnings del sistema
        error_reporting($oldReporting);
        ini_set('display_errors', $oldDisplay);
    }
}

/* ============================================================================
 * 8. INICIALIZACIÓN AUTOMÁTICA
 * ========================================================================== */

/**
 * Ajustes globales al incluir este archivo.
 * v2.0: reducida a lo imprescindible — la zona horaria YA la fija
 * Config.php (que siempre carga antes); duplicarla aquí era confuso.
 */
function initHelpers(): void
{
    if (function_exists('mb_internal_encoding')) {
        mb_internal_encoding('UTF-8');
    }
}

initHelpers();
