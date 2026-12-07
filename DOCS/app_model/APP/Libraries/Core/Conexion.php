<?php
// ============================================================================
// Conexion.php - Conexión PDO Singleton (Core del Sistema Marista)
// ============================================================================
// Responsabilidad única: proveer UNA sola conexión PDO por petición HTTP,
// configurada con valores seguros, y reutilizables por todos los modelos.
//
// Mejoras v2.0 (ver CORE_README.md sección "Changelog"):
//  1. Se eliminó el ping "SELECT 1" en cada getConnection(): duplicaba el
//     número de round-trips a MySQL en CADA consulta del sistema.
//  2. Zona horaria configurable vía constante opcional DB_TIMEZONE
//     (fallback: '-04:00' para no romper instalaciones existentes).
//  3. Atributos PDO aplicados directamente en el constructor (menos llamadas).
//  4. Método isConnected() para diagnósticos de salud sin efectos secundarios.
// ============================================================================

class Conexion
{
    /** @var Conexion|null Instancia única (patrón Singleton) */
    private static $instance = null;

    /** @var PDO Conexión activa */
    private $conect;

    /**
     * Constructor protegido: solo getInstance() puede crear la instancia.
     * Evita que `new Conexion()` desde fuera genere conexiones duplicadas.
     */
    protected function __construct()
    {
        $this->connect();
    }

    /** Clonado y deserialización prohibidos: garantía real de Singleton. */
    private function __clone() {}
    public function __wakeup() {
        throw new Exception("No se puede deserializar un singleton.");
    }

    /**
     * Punto de acceso global a la instancia.
     */
    public static function getInstance(): Conexion
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Alias estático retrocompatible usado por código legado.
     * @return PDO
     */
    public static function conect(): PDO
    {
        return self::getInstance()->getConnection();
    }

    /**
     * Establece la conexión PDO con configuración segura.
     */
    private function connect(): void
    {
        $connectionString = "mysql:host=" . DB_HOST .
                            ";dbname=" . DB_NAME .
                            ";charset=" . DB_CHARSET;

        try {
            // Los atributos se pasan en el constructor: una sola llamada,
            // y quedan aplicados ANTES de cualquier uso de la conexión.
            $this->conect = new PDO($connectionString, DB_USER, DB_PASSWORD, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // Errores como excepciones
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // Arrays asociativos por defecto
                PDO::ATTR_EMULATE_PREPARES   => false,                    // Prepared statements REALES (anti SQL Injection)
                PDO::ATTR_STRINGIFY_FETCHES  => false,                    // Tipos nativos cuando el driver lo soporte
            ]);

            // Charset/collation explícitos (defensa en profundidad contra
            // ataques de inyección basados en encoding, p.ej. GBK).
            $this->conect->exec("SET NAMES " . DB_CHARSET);
            $this->conect->exec("SET CHARACTER SET " . DB_CHARSET);
            $this->conect->exec("SET collation_connection = " . DB_COLLATION);

            // Zona horaria: configurable desde Config/Config.php (constante
            // opcional DB_TIMEZONE). Fallback al valor histórico del sistema.
            $tz = defined('DB_TIMEZONE') ? DB_TIMEZONE : '-04:00';
            $this->conect->exec("SET time_zone = " . $this->quoteIdentifierSafe($tz));

        } catch (PDOException $e) {
            error_log("[" . date('Y-m-d H:i:s') . "] Error de conexión BD: " . $e->getMessage());

            // Nunca filtrar detalles internos al usuario final.
            if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
                throw new Exception("Error de conexión a BD: " . $e->getMessage());
            }
            throw new Exception("Error de conexión. Intente más tarde.");
        }
    }

    /**
     * Devuelve la conexión PDO.
     *
     * NOTA DE RENDIMIENTO: ya NO ejecuta un ping por llamada. En una petición
     * web normal la conexión vive < 2 segundos y MySQL no la cierra; el ping
     * previo duplicaba el costo de cada consulta. Para scripts CLI de larga
     * duración que necesiten verificar la salud, usar isConnected().
     */
    public function getConnection(): PDO
    {
        return $this->conect;
    }

    /**
     * Verifica la salud de la conexión (para scripts largos / health-checks).
     * Si detecta "server has gone away", intenta reconectar UNA vez.
     */
    public function isConnected(bool $reconnectIfLost = false): bool
    {
        try {
            $this->conect->query('SELECT 1');
            return true;
        } catch (PDOException $e) {
            if ($reconnectIfLost) {
                try {
                    $this->connect();
                    return true;
                } catch (Exception $re) {
                    error_log("[Conexion] Reconexion fallida: " . $re->getMessage());
                }
            }
            return false;
        }
    }

    /**
     * Escapa comillas simples para valores usados en SET (timezone).
     * No sustituye a prepared statements; es solo para esta constante interna.
     */
    private function quoteIdentifierSafe(string $value): string
    {
        return "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $value) . "'";
    }
}
