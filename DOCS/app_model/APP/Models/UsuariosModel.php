<?php
/**
 * UsuariosModel.php - Modelo de usuarios (v2.0 módulo)
 * Sistema de Gestión Escolar Marista SS.CC.
 *
 * Correcciones clave de esta versión:
 *  • CONTRATO UNIFICADO: todas las respuestas usan 'status' => RESPONSE_*
 *    (el bug histórico mezclaba 'success'/'status': el perfil NUNCA guardaba).
 *  • Eliminado updatePerfil() duplicado (la lógica vive en Persona::updatePersona
 *    y la orquesta el controlador).
 *  • Eliminado selectPensiones() que instanciaba la clase INEXISTENTE
 *    PensionModel (fatal para estudiantes al abrir su pestaña).
 *  • formatResponse(): usa constantes RESPONSE_* reales (antes MSG_GUARDADO/
 *    MSG_ERROR no existían = fatal PHP 8).
 *  • Datos fiscales REALES contra tabla datos_fiscales (verificada existente).
 */

class UsuariosModel extends Persona {

    public function __construct() {
        parent::__construct();
    }

    /* ====================================================================
     * DATOS FISCALES (tabla verificada: datos_fiscales)
     * ================================================================== */

    /** Guarda o actualiza los datos fiscales del usuario (upsert por persona). */
    public function saveDataFiscal(int $idUsuario, string $nit, string $nombreFiscal, string $direccionFiscal): array {
        try {
            $existe = $this->select(
                "SELECT id_fiscal FROM datos_fiscales WHERE id_persona = ? LIMIT 1",
                [$idUsuario]
            );

            if ($existe) {
                $ok = $this->update(
                    "UPDATE datos_fiscales SET nit = ?, nombre_fiscal = ?, direccion_fiscal = ? WHERE id_persona = ?",
                    [$nit, $nombreFiscal, $direccionFiscal, $idUsuario]
                );
            } else {
                $ok = $this->insert(
                    "INSERT INTO datos_fiscales (id_persona, nit, nombre_fiscal, direccion_fiscal) VALUES (?, ?, ?, ?)",
                    [$idUsuario, $nit, $nombreFiscal, $direccionFiscal]
                );
            }

            return $this->formatResponse($ok ? RESPONSE_SUCCESS : RESPONSE_ERROR,
                $ok ? 'Datos fiscales guardados' : 'No fue posible guardar los datos fiscales');

        } catch (Exception $e) {
            error_log("[UsuariosModel] saveDataFiscal: " . $e->getMessage());
            return $this->formatResponse(RESPONSE_ERROR, 'Error al guardar datos fiscales');
        }
    }

    /** Datos fiscales vigentes de un usuario (o null). */
    public function getDataFiscal(int $idUsuario): ?array {
        try {
            $row = $this->select(
                "SELECT nit, nombre_fiscal, direccion_fiscal FROM datos_fiscales WHERE id_persona = ? LIMIT 1",
                [$idUsuario]
            );
            return $row ?: null;
        } catch (Exception $e) {
            error_log("[UsuariosModel] getDataFiscal: " . $e->getMessage());
            return null;
        }
    }

    /* ====================================================================
     * ELIMINACIÓN LÓGICA
     * ================================================================== */

    /**
     * Borrado lógico de usuario. Protege al administrador raíz (id=1).
     * Contrato interno del controlador: ['success'=>bool,'message'=>string].
     */
    public function deleteUsuario(int $idUsuario): array {
        try {
            if ($idUsuario === 1) {
                return ['success' => false, 'message' => 'El usuario Administrador principal no puede eliminarse'];
            }

            // Evitar auto-eliminación (defensa extra al controlador)
            if ((int)($_SESSION['idUser'] ?? 0) === $idUsuario) {
                return ['success' => false, 'message' => 'No puede eliminar su propio usuario'];
            }

            // Verificar existencia previa para distinguir "no existe" de fallo BD
            $existe = $this->getById($idUsuario);
            if (!$existe) {
                return ['success' => false, 'message' => 'El usuario no existe o ya fue eliminado'];
            }

            return $this->deleteById($idUsuario)
                ? ['success' => true, 'message' => 'Usuario eliminado correctamente']
                : ['success' => false, 'message' => 'No se pudo eliminar el usuario'];

        } catch (Exception $e) {
            error_log("[UsuariosModel] deleteUsuario: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error en la base de datos'];
        }
    }

    /**
     * Respuesta estándar del modelo. Contrato ÚNICO:
     * ['status' => RESPONSE_SUCCESS|RESPONSE_ERROR|RESPONSE_EXISTS, 'message' => ..., +extras]
     */
    private function formatResponse(string $status, string $message, array $data = []): array {
        return array_merge(['status' => $status, 'message' => $message], $data);
    }
}
