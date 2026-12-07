<?php 
/**
 * Login.php - Controlador de Autenticación (v2.0)
 * Sistema de Gestión Escolar Marista SS.CC.
 *
 * Responsabilidades: sesión, login con rate limiting, recuperación de
 * contraseña por email y establecimiento de nueva contraseña.
 *
 * v2.0 (detalle completo en DOC_MODULO_LOGIN.md):
 *  • Respuestas JSON unificadas vía jsonResponse() heredado del Core
 *    (antes convivían 4 estilos: helper privado, die(json_encode), echo+die).
 *  • Rate limiting usa $loginConfig real (antes estaba declarada pero se
 *    pasaban literales 15/5).
 *  • Cuando el usuario YA está bloqueado NO se registra un intento más:
 *    registrar fallos durante el bloqueo renovaba la ventana = bloqueo
 *    eterno y DoS al legítimo (hallazgo C4).
 *  • getClientIP() solo REMOTE_ADDR: X-Forwarded-For es falsificable y no
 *    hay proxy reverso en este despliegue (hallazgo C7).
 *  • setPassword() pasa la contraseña PLANA al modelo, que es el único que
 *    hashea con bcrypt (elimina doble hash sha256→bcrypt que rompía el
 *    acceso tras recuperar contraseña — hallazgo C1).
 *  • Validación de formato del token de recuperación (hex 64) en ambos
 *    endpoints que lo consumen.
 */

class Login extends Controllers
{
    /** Configuración de seguridad del módulo (única fuente de verdad) */
    private array $loginConfig = [
        'rate_limit_minutes'     => 15,
        'rate_limit_attempts'    => 5,
        'token_ttl_minutes'      => 60,
        'min_password_length'    => 6,
    ];

    public function __construct()
    {
        session_start();

        // Regeneración defensiva si existe sesión previa sin marca
        if (isset($_SESSION['login']) && !isset($_SESSION['initiated'])) {
            session_regenerate_id(true);
            $_SESSION['initiated'] = true;
        }

        if (isset($_SESSION['login'])) {
            header('Location: ' . base_url() . '/dashboard');
            exit;
        }

        parent::__construct();
    }

    /* ====================================================================
     * VISTAS
     * ================================================================== */

    /** Pantalla principal de acceso — GAM Roboré. */
    public function index(): void
    {
        // Inicializar token CSRF para el formulario de login
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = token();
        }

        // Datos institucionales para la vista (usados en panel derecho)
        $institucion = $this->model->select("SELECT nombre, sigla, eslogan, descripcion, direccion, telefono, email, sitio_web, horario_atencion FROM institucion WHERE id_institucion = 1 LIMIT 1");
        if (!$institucion || !is_array($institucion)) {
            $institucion = [
                'nombre' => defined('SITE_NAME') ? SITE_NAME : 'Gobierno Autónomo Municipal de Roboré',
                'sigla'  => defined('SITE_SHORT') ? SITE_SHORT : 'GAM Roboré',
                'eslogan'=> defined('SITE_DESCRIPTION') ? SITE_DESCRIPTION : 'Capital de la Chiquitania',
                'direccion'=>'Plaza Principal 10 de Diciembre s/n, Roboré',
                'telefono'=> defined('DEFAULT_PHONE') ? DEFAULT_PHONE : '(3) 972-2005',
                'email'=> defined('DEFAULT_EMAIL') ? DEFAULT_EMAIL : 'info@robore.gob.bo',
                'sitio_web'=> defined('WEB_EMPRESA') ? WEB_EMPRESA : 'www.robore.gob.bo',
                'horario_atencion'=>'Lunes a Viernes 08:30 - 16:30',
                'alcalde_nombre'=>'',
            ];
        }
        $data['institucion']       = $institucion;
        $data['page_tag']          = "Acceso Funcionarios — " . ($institucion['sigla'] ?? 'GAM Roboré');
        $data['page_title']        = $institucion['sigla'] ?? 'GAM Roboré';
        $data['page_name']         = "login";
        $data['page_functions_js'] = "functions_login.js";

        $this->views->getView($this, "login", $data);
    }

    /**
     * Valida el enlace de recuperación y muestra el formulario de cambio.
     * URL esperada: /login/confirmUser/{email},{token64hex}
     */
    public function confirmUser(string $params = ''): void
    {
        // Cualquier parámetro inválido redirige silenciosamente a la home:
        // nunca se revela QUÉ falló.
        if ($params === '') {
            header('Location: ' . base_url());
            exit;
        }

        $arrParams = explode(',', $params);
        if (count($arrParams) < 2) {
            header('Location: ' . base_url());
            exit;
        }

        $strEmail = strClean($arrParams[0]);
        $strToken = strClean($arrParams[1]);

        if (!filter_var($strEmail, FILTER_VALIDATE_EMAIL)
            || !ctype_xdigit($strToken)
            || strlen($strToken) !== 64) {
            header('Location: ' . base_url());
            exit;
        }

        // El modelo valida existencia + expiración embebida del token
        $arrResponse = $this->model->getUsuario($strEmail, $strToken);

        if (empty($arrResponse)) {
            header("Location: " . base_url());
            exit;
        }

        $institucion = $this->model->select("SELECT nombre, sigla, eslogan FROM institucion WHERE id_institucion = 1 LIMIT 1");
        if (!$institucion) $institucion = ['nombre'=>'Gobierno Autónomo Municipal de Roboré','sigla'=>'GAM Roboré','eslogan'=>'Capital de la Chiquitania'];
        $data['institucion']       = $institucion;
        $data['page_tag']          = "Cambiar contraseña — " . ($institucion['sigla'] ?? 'GAM Roboré');
        $data['page_name']         = "cambiar_contrasenia";
        $data['page_title']        = "Cambiar Contraseña";
        $data['email']             = $strEmail;
        $data['token']             = $strToken;
        $data['idpersona']         = $arrResponse['id_persona'];
        $data['page_functions_js'] = "functions_login.js";

        $this->views->getView($this, "cambiar_password", $data);
    }

    /* ====================================================================
     * ACCIONES AJAX
     * ================================================================== */

    /** POST /login/loginUser — Autenticación con rate limiting. */
    public function loginUser(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }
        $this->requireCsrf();

        if (empty($_POST['txtEmail']) || empty($_POST['txtPassword'])) {
            $this->jsonResponse(['status' => false, 'msg' => 'Complete todos los campos']);
        }

        $strUsuario  = strtolower(strClean($_POST['txtEmail']));
        $strPassword = (string) $_POST['txtPassword']; // plano: SOLO el modelo hashea
        $ipUsuario   = $this->getClientIP();
        $userAgent   = substr($_SERVER['HTTP_USER_AGENT'] ?? 'unknown', 0, 255);

        // Ventana y máximo desde configuración del módulo
        $minutos     = $this->loginConfig['rate_limit_minutes'];
        $maxIntentos = $this->loginConfig['rate_limit_attempts'];

        // ¿Bloqueado? → responder SIN registrar intento adicional
        // (registrar durante bloqueo extendía la ventana indefinidamente).
        if ($this->model->verificarBloqueo($strUsuario, $minutos, $maxIntentos)) {
            error_log("[Login] Bloqueo activo para usuario {$strUsuario} desde {$ipUsuario}");
            $this->jsonResponse([
                'status' => false,
                'msg'    => "Demasiados intentos fallidos. Espere {$minutos} minutos."
            ]);
        }

        $requestUser = $this->model->loginUser($strUsuario, $strPassword);

        if (!$requestUser) {
            $this->model->registrarIntentoLogin($strUsuario, false, $ipUsuario, $userAgent);
            // Mensaje único: no revelar si el usuario existe
            $this->jsonResponse(['status' => false, 'msg' => 'Usuario o contraseña incorrectos']);
        }

        if ((int) $requestUser['status'] !== 1) {
            $this->model->registrarIntentoLogin($strUsuario, false, $ipUsuario, $userAgent);
            $this->jsonResponse(['status' => false, 'msg' => 'Usuario inactivo']);
        }

        // Éxito: auditar y crear sesión
        $this->model->registrarIntentoLogin($strUsuario, true, $ipUsuario, $userAgent);

        $_SESSION['idUser'] = (int) $requestUser['id_persona'];
        $_SESSION['login']  = true;
        session_regenerate_id(true); // anti-fixación post-autenticación

        $userData = $this->model->sessionLogin($_SESSION['idUser']);
        if ($userData === false || empty($userData)) {
            // Caso extremo: usuario borrado entre verify y sessionLogin
            session_destroy();
            $this->jsonResponse(['status' => false, 'msg' => 'Error al iniciar sesión'], 500);
        }
        $_SESSION['userData'] = $userData;

        $this->jsonResponse(['status' => true, 'msg' => 'ok']);
    }

    /** POST /login/resetPass — Solicitud de enlace de recuperación. */
    public function resetPass(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }
        $this->requireCsrf();

        // Rate limit simple: 1 solicitud por minuto por IP
        $ip = $this->getClientIP();
        $key = "reset_rate_{$ip}";
        $last = (int)($_SESSION[$key] ?? 0);
        if (time() - $last < 60) {
            $this->jsonResponse(['status' => false, 'msg' => 'Espere 1 minuto antes de volver a solicitar']);
        }
        $_SESSION[$key] = time();

        if (empty($_POST['txtEmailReset'])) {
            $this->jsonResponse(['status' => false, 'msg' => 'Por favor ingrese un email válido']);
        }

        $strEmail = strtolower(strClean($_POST['txtEmailReset']));

        if (!filter_var($strEmail, FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse(['status' => false, 'msg' => 'El formato del email no es válido']);
        }

        $arrData = $this->model->getUserEmail($strEmail);

        // Anti-enumeración: respuesta idéntica exista o no el correo
        if (empty($arrData)) {
            $this->jsonResponse([
                'status' => true,
                'msg'    => 'Si el email existe en nuestro sistema, recibirás instrucciones para recuperar tu contraseña'
            ]);
        }

        $token         = token();
        $idpersona     = (int) $arrData['id_persona'];
        $nombreUsuario = $arrData['nombre'] . ' ' . $arrData['apellido'];
        $url_recovery  = base_url() . '/login/confirmUser/' . $strEmail . ',' . $token;

        if (!$this->model->setTokenUser($idpersona, $token, $this->loginConfig['token_ttl_minutes'])) {
            $this->jsonResponse([
                'status' => false,
                'msg'    => 'Error al procesar la solicitud. Por favor intente más tarde'
            ]);
        }

        $dataUsuario = [
            'nombreUsuario' => $nombreUsuario,
            'email'         => $strEmail,
            'asunto'        => 'Recuperar cuenta - ' . NOMBRE_REMITENTE,
            'url_recovery'  => $url_recovery,
        ];

        // PHPMailer primero; mail() nativo como fallback histórico
        $enviado = sendMailLocal($dataUsuario, 'email_cambioPassword');
        if (!$enviado) {
            $enviado = sendEmail($dataUsuario, 'email_cambioPassword');
        }

        if ($enviado) {
            log_message('Enlace de recuperación generado', 'info', ['template' => 'email_cambioPassword']);
            $this->jsonResponse([
                'status' => true,
                'msg'    => 'Se ha enviado un correo con instrucciones para recuperar tu contraseña'
            ]);
        }

        log_message('Fallo envío de recuperación', 'error');
        $this->jsonResponse([
            'status' => false,
            'msg'    => 'Error al enviar el correo. Por favor intente más tarde'
        ]);
    }

    /** POST /login/setPassword — Establece la nueva contraseña del enlace. */
    public function setPassword(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => false, 'msg' => 'Método no permitido'], 405);
        }
        $this->requireCsrf();

        if (empty($_POST['txtEmail'])
            || empty($_POST['txtToken']) || empty($_POST['txtPassword'])
            || empty($_POST['txtPasswordConfirm'])) {
            $this->jsonResponse(['status' => false, 'msg' => 'Por favor complete todos los campos']);
        }

        $strPassword        = (string) $_POST['txtPassword'];           // PLANO hacia el modelo
        $strPasswordConfirm = (string) $_POST['txtPasswordConfirm'];
        $strEmail           = strClean($_POST['txtEmail']);
        $strToken           = strClean($_POST['txtToken']);

        if ($strPassword !== $strPasswordConfirm) {
            $this->jsonResponse(['status' => false, 'msg' => 'Las contraseñas no coinciden']);
        }

        $minLen = $this->loginConfig['min_password_length'];
        if (strlen($strPassword) < $minLen) {
            $this->jsonResponse([
                'status' => false,
                'msg'    => "La contraseña debe tener al menos {$minLen} caracteres"
            ]);
        }

        if (!filter_var($strEmail, FILTER_VALIDATE_EMAIL)
            || !ctype_xdigit($strToken) || strlen($strToken) !== 64) {
            $this->jsonResponse(['status' => false, 'msg' => 'Datos del enlace inválidos']);
        }

        // Revalida token+expiración justo antes de aplicar el cambio
        $arrResponseUser = $this->model->getUsuario($strEmail, $strToken);

        if (empty($arrResponseUser)) {
            $this->jsonResponse(['status' => false, 'msg' => 'Token inválido o expirado']);
        }

        // El modelo hashea con bcrypt y anula el token (uso único).
        //
        // SEGURIDAD: el id NO puede venir del POST. getUsuario() ya devolvió el
        // id_persona real del dueño de ese email+token; usar $_POST['idUsuario']
        // permitía cambiarle la contraseña a cualquier otra cuenta enviando su id
        // (y de paso anularle su token). Se usa exclusivamente el id validado.
        $intIdpersona = (int) $arrResponseUser['id_persona'];

        $requestPass = $this->model->insertPassword($intIdpersona, $strPassword);

        if ($requestPass) {
            log_message('Contraseña restablecida', 'info', ['via' => 'reset']);
            $this->jsonResponse(['status' => true, 'msg' => 'Contraseña actualizada correctamente']);
        }

        log_message('Fallo actualización de contraseña', 'error');
        $this->jsonResponse([
            'status' => false,
            'msg'    => 'Error al actualizar la contraseña. Por favor intente más tarde'
        ]);
    }

    /* ====================================================================
     * HELPERS PRIVADOS
     * ================================================================== */

    /**
     * IP del cliente directo.
     *
     * DECISIÓN DE SEGURIDAD: solo REMOTE_ADDR. Las cabeceras
     * X-Forwarded-For/Client-IP son trivialmente falsificables cuando no
     * existe un proxy confiable delante; usarlas contaminaría los logs de
     * auditoría y permitiría evadir el rate limiting por IP. Si algún día
     * se despliega tras proxy reverso, agregar whitelist explícita aquí.
     */
    private function getClientIP(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}
