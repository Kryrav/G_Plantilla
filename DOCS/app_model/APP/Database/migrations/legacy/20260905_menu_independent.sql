-- =====================================================
-- Migración: Menú independiente de módulos
-- Fecha: 2026-09-05
-- Descripción: Crea la tabla menu_item para gestionar
--              el sidebar de forma independiente a los
--              módulos del sistema.
-- =====================================================

-- -----------------------------------------------------
-- Tabla: menu_item
-- Almacena la estructura jerárquica del menú lateral.
-- Permite reorganizar el menú sin modificar la tabla modulo.
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `menu_item` (
    `idmenu_item`  BIGINT NOT NULL AUTO_INCREMENT,
    `modulo_id`    BIGINT DEFAULT NULL,              -- FK a modulo (NULL = solo contenedor/grupo)
    `parent_id`    BIGINT DEFAULT NULL,              -- padre en el árbol del menú (NULL = raíz)
    `titulo`       VARCHAR(60) NOT NULL,             -- label visible en el sidebar
    `icono`        VARCHAR(30) DEFAULT NULL,         -- clase FontAwesome (ej: fa-cube)
    `ruta`         VARCHAR(60) DEFAULT NULL,         -- ruta interna (ej: /dashboard) o # para grupo
    `orden`        INT NOT NULL DEFAULT 0,           -- posición en el menú (huecos de 10)
    `visible`      TINYINT(1) NOT NULL DEFAULT 1,    -- 1=visible, 0=oculto
    `implemented`  TINYINT(1) NOT NULL DEFAULT 1,    -- 1=tiene controlador, 0=solo grupo
    `status`       TINYINT(1) NOT NULL DEFAULT 1,    -- 1=activo, 0=inactivo, 10=eliminado
    `created_at`   DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`idmenu_item`),
    KEY `idx_menu_parent` (`parent_id`),
    KEY `idx_menu_modulo` (`modulo_id`),
    KEY `idx_menu_orden` (`orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Migrar módulos existentes a menu_item
-- -----------------------------------------------------
INSERT INTO `menu_item` (`modulo_id`, `parent_id`, `titulo`, `icono`, `ruta`, `orden`, `implemented`, `status`)
SELECT
    m.idmodulo,
    NULL,
    m.titulo,
    m.icono,
    m.ruta,
    m.orden,
    m.implemented,
    m.status
FROM modulo m
WHERE m.status != 10;

-- -----------------------------------------------------
-- Establecer Roles como hijo de Usuarios
-- (según la lógica original del hardcode en MenuMap)
-- -----------------------------------------------------
UPDATE menu_item
SET parent_id = (
    SELECT id FROM (
        SELECT idmenu_item AS id FROM menu_item WHERE modulo_id = 2 LIMIT 1
    ) AS tmp
)
WHERE modulo_id = 3;

-- -----------------------------------------------------
-- Verificar migración
-- -----------------------------------------------------
-- SELECT mi.*, m.titulo AS modulo_titulo
-- FROM menu_item mi
-- LEFT JOIN modulo m ON mi.modulo_id = m.idmodulo
-- ORDER BY mi.orden ASC;
