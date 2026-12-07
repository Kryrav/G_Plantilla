<?php
// ============================================================================
// ModelException.php - Excepción de la Capa de Datos (Core del Sistema)
// ============================================================================
// Antes era código muerto (definida pero jamás usada). Ahora Mysql la lanza
// en entorno development cuando una consulta falla, permitiendo a los
// controladores distinguir errores de BD de otros errores:
//
//   try {
//       $this->model->insertPersona($data);
//   } catch (ModelException $e) {
//       // Error SQL específico: log detallado disponible
//       $debug = $e->getErrorData(); // ['query' => ..., 'params' => ...]
//   } catch (Exception $e) {
//       // Cualquier otro error de negocio
//   }
//
// En producción las excepciones NO se lanzan desde Mysql (devuelven
// false/array vacío); esta clase solo actúa en modo desarrollo.
// ============================================================================

class ModelException extends Exception {

    /** @var array Contexto de depuración (query + params enmascarados) */
    private $errorData;

    public function __construct(
        string $message,
        int $code = 0,
        array $errorData = [],
        ?Throwable $previous = null
    ) {
        $this->errorData = $errorData;
        parent::__construct($message, $code, $previous);
    }

    /**
     * Contexto técnico del error: sentencia SQL y parámetros (con campos
     * sensibles ya enmascarados por Mysql::maskSensitive()).
     */
    public function getErrorData(): array {
        return $this->errorData;
    }
}
