<?php 
/**
 * LoginModel.php - Modelo de Autenticación (v2.0)
 * Sistema de Gestión Escolar Marista SS.CC.
 *
 * Responsabilidad ÚNICA: consultas de autenticación contra la BD.
 * Reglas del modelo:
 *   • NUNCA registra contraseñas ni hashes en logs (hallazgo C3 v1).
 *   • NUNCA toca $_SESSION (eso es capa controlador) — MVC puro (C5).
 *   • La ÚNICA forma de hashear contraseñas es AQUÍ con password_hash()
 *     bcrypt. Ningún controlador debe pre-hashear (causaba doble hash
 *     roto sha256→bcrypt, hallazgo C1).
 *   • Tokens de recuperación llevan expiración embebida "token:timestamp"
 *     sin requerir migración de BD (C2).
 *
 * Infraestructura requerida (verificada en esta instalación):
 *   tabla login_intentos, SPs sp_registrar_intento_login /
 *   sp_verificar_bloqueo_login, columna persona.token.
 */

class LoginModel extends Mysql
{
    public function __construct()
    {
        parent::__construct();
    }

    /* ====================================================================
     * AUTENTICACIÓN
     * ================================================================== */

    /**
     * Autentica por nombre de usuario con verificación segura bcrypt.
     *
     * Si el hash almacenado fue generado con parámetros antiguos (p.ej.
     * cost menor), lo re-hashea transparentemente al estándar actual
     * (migración progresiva automática).
     *
     * @param string $usuario      Usuario (email o username, ya normalizado)
     * @param string $plainPassword Contraseña EN TEXTO PLANO (solo memoria,
     *                              nunca se loguea ni se persiste plana)
     * @return array|false ['id_persona'=>int, 'status'=>int] o false
     */
    public function loginUser(string $usuario, string $plainPassword)
    {
        // Solo columna usuario: el formulario de este sistema autentica
        // por username; el email se usa únicamente para recuperación.
        $sql = "SELECT id_persona, password, status FROM persona WHERE usuario = ?";
        $request = $this->select($sql, [$usuario]);

        if (!$request || empty($request['password'])) {
            return false;
        }

        if (!password_verify($plainPassword, $request['password'])) {
            return false;
        }

        // Migración automática: si el hash existe pero con cost/algoritmo
        // viejos, se actualiza al default actual (PASSWORD_DEFAULT).
        if (password_needs_rehash($request['password'], PASSWORD_DEFAULT)) {
            $this->update(
                "UPDATE persona SET password = ? WHERE id_persona = ?",
                [password_hash($plainPassword, PASSWORD_DEFAULT), (int) $request['id_persona']]
            );
        }

        return [
            'id_persona' => (int) $request['id_persona'],
            'status'     => (int) $request['status'],
        ];
    }

    /**
     * Carga información completa del usuario para poblar la sesión.
     * NO escribe en $_SESSION (el controlador decide qué guardar).
     */
    public function sessionLogin(int $iduser)
    {
        $sql = "SELECT 
                p.id_persona,
                p.ci,
                p.nombre,
                p.apellido,
                p.cel,
                p.email,
                p.direccion_dom,
                p.sexo,
                p.usuario,
                DATE_FORMAT(p.fecha_reg, '%d-%m-%Y') AS fecha_reg,
                r.idrol,
                r.nombrerol,
                p.status 
            FROM persona p
            INNER JOIN rol r ON p.id_rol = r.idrol
            WHERE p.id_persona = ?";

        return $this->select($sql, [$iduser]);
    }

    /* ====================================================================
     * RECUPERACIÓN DE CONTRASEÑA
     * ================================================================== */

    /**
     * Asigna token de recuperación CON EXPIRACIÓN EMBEBIDA.
     *
     * Formato almacenado: "{token}:{unix_expira}". Ventaja: no requiere
     * migración de BD (columna token varchar existente). El lookup desde
     * la URL usa el token puro y el modelo valida el sufijo de tiempo.
     *
     * @param int    $idpersona ID del usuario
     * @param string $token     Token crudo (hex 64 generado con token())
     * @param int    $minutos   Validez del enlace (default 60 min)
     */
    public function setTokenUser(int $idpersona, string $token, int $minutos = 60): bool
    {
        $almacenado = $token . ':' . (time() + ($minutos * 60));
        $sql = "UPDATE persona SET token = ? WHERE id_persona = ?";
        return $this->update($sql, [$almacenado, $idpersona]);
    }

    /**
     * Valida email+token respetando expiración embebida.
     *
     * Compatibilidad: tokens legacy guardados SIN sufijo ':timestamp' son
     * rechazados (el usuario simplemente solicita un reset nuevo).
     *
     * @return array|false ['id_persona'=>int] si el token es válido y vigente
     */
    public function getUsuario(string $email, string $token)
    {
        // El token crudo nunca contiene ':' (bin2hex); el sufijo sí.
        $sql = "SELECT id_persona, token FROM persona 
                WHERE email = ? AND token LIKE ? AND status = 1";
        $row = $this->select($sql, [$email, $token . ':%']);

        if (!$row || empty($row['token'])) {
            return false;
        }

        $partes = explode(':', $row['token']);
        if (count($partes) !== 2 || !ctype_digit($partes[1])) {
            return false; // formato inesperado / token legacy
        }

        if ((int) $partes[1] < time()) {
            return false; // expirado
        }

        return ['id_persona' => (int) $row['id_persona']];
    }

    /**
     * Establece la nueva contraseña y anula el token (uso único).
     *
     * ⚠ Recibe la contraseña EN TEXTO PLANO y hashea AQUÍ con bcrypt.
     *   (v1 recibía sha256 desde el controlador y re-hasheaba: doble hash
     *   que dejaba al usuario imposible de autenticar — corregido.)
     */
    public function insertPassword(int $idPersona, string $plainPassword): bool
    {
        $hashed = password_hash($plainPassword, PASSWORD_DEFAULT);

        $sql = "UPDATE persona SET password = ?, token = '' WHERE id_persona = ?";
        return $this->update($sql, [$hashed, $idPersona]);
    }

    /**
     * Buscar usuario activo por email (para flujo de recuperación).
     */
    public function getUserEmail(string $strEmail)
    {
        $sql = "SELECT id_persona, nombre, apellido, status 
                FROM persona WHERE email = ? AND status = 1";
        return $this->select($sql, [$strEmail]);
    }

    /* ====================================================================
     * RATE LIMITING (infraestructura verificada: tabla + SPs)
     * ================================================================== */

    /**
     * Registra un intento de login vía sp_registrar_intento_login.
     * Falla silenciosa (log) para no bloquear el flujo de autenticación.
     */
    public function registrarIntentoLogin(
        string $usuario,
        bool $exitoso,
        string $ip,
        string $userAgent = ''
    ): bool {
        try {
            $this->insert(
                "CALL sp_registrar_intento_login(?, ?, ?, ?)",
                [$usuario, $exitoso ? 1 : 0, $ip, $userAgent]
            );
            return true;
        } catch (Exception $e) {
            error_log("[LoginModel] registrarIntentoLogin: " . $e->getMessage());
            return false;
        }
    }

    /**
     * ¿Usuario bloqueado por intentos fallidos recientes?
     * Usa sp_verificar_bloqueo_login. Fail-open documentado: si la
     * infraestructura falla, se prioriza disponibilidad (con log).
     */
    public function verificarBloqueo(string $usuario, int $minutos = 15, int $maxIntentos = 5): bool
    {
        try {
            if (!$this->select("SHOW TABLES LIKE 'login_intentos'")) {
                return false; // sin tabla aún: sistema joven, no bloquear
            }

            $this->select("CALL sp_verificar_bloqueo_login(?, ?, ?, @bloqueado)", [$usuario, $minutos, $maxIntentos]);
            $result = $this->select("SELECT @bloqueado AS bloqueado");

            return isset($result['bloqueado']) && (int) $result['bloqueado'] === 1;

        } catch (Exception $e) {
            error_log("[LoginModel] verificarBloqueo: " . $e->getMessage());
            return false; // fail-open
        }
    }

    /* ====================================================================
     * AUDITORÍA (dashboards futuros de seguridad)
     * ================================================================== */

    /** Top usuarios por actividad de login en últimas N horas. */
    public function getEstadisticasLogin(int $horas = 24): array
    {
        try {
            return $this->select_all(
                "SELECT usuario,
                        COUNT(*) AS total_intentos,
                        SUM(CASE WHEN exitoso = 1 THEN 1 ELSE 0 END) AS exitosos,
                        SUM(CASE WHEN exitoso = 0 THEN 1 ELSE 0 END) AS fallidos,
                        MAX(fecha_intento) AS ultimo_intento
                 FROM login_intentos
                 WHERE fecha_intento > DATE_SUB(NOW(), INTERVAL ? HOUR)
                 GROUP BY usuario
                 ORDER BY fallidos DESC
                 LIMIT 20",
                [$horas]
            );
        } catch (Exception $e) {
            error_log("[LoginModel] getEstadisticasLogin: " . $e->getMessage());
            return [];
        }
    }

    /** IPs con exceso de fallos recientes (candidatas a bloqueo). */
    public function getIPsSospechosas(int $intentos = 10, int $minutos = 60): array
    {
        try {
            return $this->select_all(
                "SELECT ip_address,
                        COUNT(*) AS total_intentos,
                        COUNT(DISTINCT usuario) AS usuarios_diferentes,
                        MAX(fecha_intento) AS ultimo_intento
                 FROM login_intentos
                 WHERE exitoso = 0 
                 AND fecha_intento > DATE_SUB(NOW(), INTERVAL ? MINUTE)
                 GROUP BY ip_address
                 HAVING total_intentos >= ?
                 ORDER BY total_intentos DESC",
                [$minutos, $intentos]
            );
        } catch (Exception $e) {
            error_log("[LoginModel] getIPsSospechosas: " . $e->getMessage());
            return [];
        }
    }

    /** Limpieza de intentos exitosos antiguos (>7 días) de un usuario. */
    public function limpiarIntentosExitosos(string $usuario): bool
    {
        try {
            $this->delete(
                "DELETE FROM login_intentos 
                 WHERE usuario = ? AND exitoso = 1 
                 AND fecha_intento < DATE_SUB(NOW(), INTERVAL 7 DAY)",
                [$usuario]
            );
            return true;
        } catch (Exception $e) {
            error_log("[LoginModel] limpiarIntentosExitosos: " . $e->getMessage());
            return false;
        }
    }
}
