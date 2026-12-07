-- ============================================================================
-- Migración 20250904 - Extender tabla modulo para gestión dinámica
-- Agrega campos para automatización de módulos (ruta, icono, orden, etc.)
-- ============================================================================
-- *** OBSOLETA / LEGADO DE OTRO PROYECTO ***
-- Sus UPDATEs referencian módulos ajenos (predios/activos/productos/noticias,
-- configuracion ids 3-7) y CORROMPERÍAN los seeds canónicos 1-5 de CleanMVC.
-- NO aplicarla sobre esta base. Se conserva solo como historial.
-- Estado canónico actual: install.sql + 20260908_menu_canonical.sql.
-- ============================================================================
USE `db_proyecto`;

-- Añadir columnas si no existen (MySQL 9.1 soporta IF NOT EXISTS via procedimiento, aquí directo con ADD COLUMN)
-- Usamos procedimiento para compatibilidad

DELIMITER //
CREATE PROCEDURE sp_migrate_modulo()
BEGIN
    IF NOT EXISTS (SELECT * FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'modulo' AND COLUMN_NAME = 'ruta') THEN
        ALTER TABLE `modulo` ADD COLUMN `ruta` VARCHAR(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `titulo`;
    END IF;
    IF NOT EXISTS (SELECT * FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'modulo' AND COLUMN_NAME = 'icono') THEN
        ALTER TABLE `modulo` ADD COLUMN `icono` VARCHAR(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `ruta`;
    END IF;
    IF NOT EXISTS (SELECT * FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'modulo' AND COLUMN_NAME = 'orden') THEN
        ALTER TABLE `modulo` ADD COLUMN `orden` INT NOT NULL DEFAULT 0 AFTER `icono`;
    END IF;
    IF NOT EXISTS (SELECT * FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'modulo' AND COLUMN_NAME = 'parent_id') THEN
        ALTER TABLE `modulo` ADD COLUMN `parent_id` BIGINT DEFAULT NULL AFTER `orden`;
    END IF;
    IF NOT EXISTS (SELECT * FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'modulo' AND COLUMN_NAME = 'implemented') THEN
        ALTER TABLE `modulo` ADD COLUMN `implemented` TINYINT(1) NOT NULL DEFAULT 1 AFTER `parent_id`;
    END IF;
END //
DELIMITER ;
CALL sp_migrate_modulo();
DROP PROCEDURE sp_migrate_modulo;

-- Actualizar datos existentes (IDs fijos MenuMap)
UPDATE `modulo` SET `ruta`='/dashboard', `icono`='fa-dashboard', `orden`=10, `implemented`=1 WHERE `idmodulo`=1;
UPDATE `modulo` SET `ruta`='/usuarios', `icono`='fa-users', `orden`=70, `implemented`=1 WHERE `idmodulo`=2;
UPDATE `modulo` SET `ruta`='/predios', `icono`='fa-map-marker', `orden`=20, `implemented`=1 WHERE `idmodulo`=3;
UPDATE `modulo` SET `ruta`='/activos', `icono`='fa-cubes', `orden`=30, `implemented`=1 WHERE `idmodulo`=4;
UPDATE `modulo` SET `ruta`='/productos', `icono`='fa-archive', `orden`=40, `implemented`=0 WHERE `idmodulo`=5;
UPDATE `modulo` SET `ruta`='/noticias', `icono`='fa-newspaper-o', `orden`=50, `implemented`=0 WHERE `idmodulo`=6;
UPDATE `modulo` SET `ruta`='/configuracion', `icono`='fa-gear', `orden`=60, `implemented`=1 WHERE `idmodulo`=7;

-- Añadir módulo propio de gestión (si no existe)
INSERT INTO `modulo` (`idmodulo`, `titulo`, `descripcion`, `ruta`, `icono`, `orden`, `implemented`, `status`)
SELECT 8, 'Gestión Módulos', 'Administración y generador de módulos del sistema', '/modulos', 'fa-puzzle-piece', 80, 1, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `modulo` WHERE `idmodulo`=8);

-- Permisos para Administrador en nuevo módulo
INSERT INTO `permisos` (`rolid`, `moduloid`, `r`, `w`, `u`, `d`)
SELECT 1, 8, 1, 1, 1, 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `permisos` WHERE `rolid`=1 AND `moduloid`=8);
