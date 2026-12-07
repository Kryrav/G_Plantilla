-- ============================================================================
-- Migración 20260908 - Estado canónico: módulos 1-5 + menú 1-8 + permisos base
-- ============================================================================
-- Lleva cualquier BD del proyecto al estado base probado, idéntico al que
-- genera install.sql en una instalación fresca. Permite que otros
-- desarrolladores partan del mismo punto sin errores.
--
-- Qué normaliza (sin tocar `persona` ni datos de negocio):
--   1. `modulo` 1-5 por importancia (Dashboard, Usuarios, Roles,
--      Gestión Módulos, Manual). parent_id=NULL (legado, el sidebar ya no lo usa),
--      orden 10/20/30/40/50, UTF-8 correcto. No borra módulos custom (id>5).
--   2. `rol` 1-2 base (INSERT IGNORE).
--   3. `permisos` base: Administrador full 1-5; Usuario lectura 1,2,4,5
--      (fila explícita en 0 para el módulo 3). Converge por UNIQUE(rol,modulo),
--      no borra permisos de módulos custom.
--   4. `menu_item` reconstruido 1-8 correlativo ( REQUIERE atención ):
--      1 Dashboard | 2 Usuarios(grupo) > 3 Usuarios, 4 Roles |
--      5 Gestión(grupo) > 6 Gestión Módulos, 7 Gestión Menú | 8 Manual.
--      AVISO: hace DELETE + INSERT porque es tabla de configuración con <10 filas.
--      Ítems custom se pierden: re-crearlos luego en Gestión Menú.
--
-- Uso: mysql -u root -p --default-character-set=utf8mb4 db_proyecto < Database/migrations/20260908_menu_canonical.sql
-- Re-ejecutable: SÍ (upserts + rebuild determinista).
-- NOTA: el módulo Gestión Menú (id 6, principal base) se agrega después en
-- 20260909_menu_modulo_principal.sql (aquí la entrada 7 aún apunta al módulo 4).
-- ============================================================================

USE `db_proyecto`;

-- Columna `tipo` (BDs de linaje antiguo no la tienen; install.sql ya la incluye).
DELIMITER //
DROP PROCEDURE IF EXISTS sp_ensure_modulo_tipo //
CREATE PROCEDURE sp_ensure_modulo_tipo()
BEGIN
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'modulo' AND COLUMN_NAME = 'tipo') THEN
        ALTER TABLE `modulo` ADD COLUMN `tipo` VARCHAR(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'modulo' COMMENT 'modulo|grupo' AFTER `implemented`;
    END IF;
END //
DELIMITER ;
CALL sp_ensure_modulo_tipo();
DROP PROCEDURE sp_ensure_modulo_tipo;

START TRANSACTION;

-- -----------------------------------------------------
-- 1. Módulos canónicos 1-5 (upsert por PK, no toca id>5)
-- -----------------------------------------------------
INSERT INTO `modulo` (`idmodulo`, `titulo`, `descripcion`, `ruta`, `icono`, `orden`, `parent_id`, `implemented`, `status`, `tipo`) VALUES
(1, 'Dashboard', 'Panel principal', '/dashboard', 'fa-dashboard', 10, NULL, 1, 1, 'modulo'),
(2, 'Usuarios', 'Gestión de usuarios, roles y permisos', '/usuarios', 'fa-users', 20, NULL, 1, 1, 'modulo'),
(3, 'Roles', 'Gestión de roles del sistema', '/roles', 'fa-user-tag', 30, NULL, 1, 1, 'modulo'),
(4, 'Gestión Módulos', 'Administración y generador de módulos del sistema', '/modulos', 'fa-puzzle-piece', 40, NULL, 1, 1, 'modulo'),
(5, 'Manual Desarrollador', 'Manual completo para desarrolladores', '/manual', 'fa-book', 50, NULL, 1, 1, 'modulo')
AS `new` ON DUPLICATE KEY UPDATE
  `titulo`      = `new`.`titulo`,
  `descripcion` = `new`.`descripcion`,
  `ruta`        = `new`.`ruta`,
  `icono`       = `new`.`icono`,
  `orden`       = `new`.`orden`,
  `parent_id`   = `new`.`parent_id`,
  `implemented` = `new`.`implemented`,
  `status`      = `new`.`status`,
  `tipo`        = `new`.`tipo`;

-- -----------------------------------------------------
-- 2. Roles base (no duplica si existen)
-- -----------------------------------------------------
INSERT IGNORE INTO `rol` (`idrol`, `nombrerol`, `descripcion`, `status`) VALUES
(1, 'Administrador', 'Control total del sistema', 1),
(2, 'Usuario', 'Acceso basico al sistema', 1);

-- -----------------------------------------------------
-- 3. Permisos base (converge por UNIQUE rol+modulo, no toca customs)
-- -----------------------------------------------------
INSERT INTO `permisos` (`rolid`, `moduloid`, `r`, `w`, `u`, `d`) VALUES
(1, 1, 1, 1, 1, 1),
(1, 2, 1, 1, 1, 1),
(1, 3, 1, 1, 1, 1),
(1, 4, 1, 1, 1, 1),
(1, 5, 1, 1, 1, 1),
(2, 1, 1, 0, 0, 0),
(2, 2, 1, 0, 0, 0),
(2, 3, 0, 0, 0, 0),
(2, 4, 1, 0, 0, 0),
(2, 5, 1, 0, 0, 0)
AS `new` ON DUPLICATE KEY UPDATE
  `r` = `new`.`r`,
  `w` = `new`.`w`,
  `u` = `new`.`u`,
  `d` = `new`.`d`;

-- -----------------------------------------------------
-- 4. Menú canónico 1-8 (rebuild; `menu_item` no tiene FKs)
-- Tabla autocontenida por si esta BD nunca aplicó 20260905.
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `menu_item` (
    `idmenu_item`  BIGINT NOT NULL AUTO_INCREMENT,
    `modulo_id`    BIGINT DEFAULT NULL,
    `parent_id`    BIGINT DEFAULT NULL,
    `titulo`       VARCHAR(60) NOT NULL,
    `icono`        VARCHAR(30) DEFAULT NULL,
    `ruta`         VARCHAR(60) DEFAULT NULL,
    `orden`        INT NOT NULL DEFAULT 0,
    `visible`      TINYINT(1) NOT NULL DEFAULT 1,
    `implemented`  TINYINT(1) NOT NULL DEFAULT 1,
    `status`       TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`   DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`idmenu_item`),
    KEY `idx_menu_parent` (`parent_id`),
    KEY `idx_menu_modulo` (`modulo_id`),
    KEY `idx_menu_orden` (`orden`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELETE FROM `menu_item`;

INSERT INTO `menu_item` (`idmenu_item`, `modulo_id`, `parent_id`, `titulo`, `icono`, `ruta`, `orden`, `visible`, `implemented`, `status`) VALUES
(1, 1,   NULL, 'Dashboard',           'fa-dashboard',    '/dashboard', 10, 1, 1, 1),
(2, NULL, NULL, 'Usuarios',            'fa-users',        '#',          20, 1, 1, 1),
(3, 2,   2,    'Usuarios',            'fa-users',        '/usuarios',  10, 1, 1, 1),
(4, 3,   2,    'Roles',               'fa-user-tag',     '/roles',     30, 1, 1, 1),
(5, NULL, NULL, 'Gestión',             'fa-cogs',         '#',          40, 1, 1, 1),
(6, 4,   5,    'Gestión Módulos',     'fa-puzzle-piece', '/modulos',   10, 1, 1, 1),
(7, 4,   5,    'Gestión Menú',        'fa-bars',         '/menu',      20, 1, 1, 1),
(8, 5,   NULL, 'Manual Desarrollador','fa-book',         '/manual',    50, 1, 1, 1);

COMMIT;

-- DDL fuera de la transacción (en MySQL hace commit implícito).
ALTER TABLE `menu_item` AUTO_INCREMENT = 9;

-- -----------------------------------------------------
-- Verificación (descomentar para cotejar):
-- -----------------------------------------------------
-- SELECT idmodulo, titulo, ruta, orden, parent_id, status FROM modulo ORDER BY idmodulo;
-- SELECT rolid, moduloid, r, w, u, d FROM permisos ORDER BY rolid, moduloid;
-- SELECT idmenu_item, modulo_id, parent_id, titulo, ruta, orden FROM menu_item ORDER BY orden, idmenu_item;
