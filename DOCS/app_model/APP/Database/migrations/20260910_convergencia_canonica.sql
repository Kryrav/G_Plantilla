-- ============================================================================
-- Migración 20260910 - CONVERGENCIA CANÓNICA (script único para BDs existentes)
-- ============================================================================
-- Lleva CUALQUIER BD del proyecto al estado base probado, idéntico al que
-- genera install.sql en una instalación fresca. Reemplaza y deja obsoletas a:
--   20260905_menu_independent.sql, 20260908_menu_canonical.sql,
--   20260909_menu_modulo_principal.sql y create_manual_table.sql
--   (conservadas en migrations/legacy/ solo como historial, NO aplicar).
--
-- Estado final (ver README.md de Database/):
--   • `modulo` 1-8 principales (Ventas=7, Almacenes=8) por importancia
--     (upsert por PK, no toca id>8).
--   • `rol` 1-4 base: Administrador, Cajero, Bodeguero, Usuario (INSERT IGNORE).
--   • `permisos` convergidos a los bloques canónicos de install.sql:
--     Administrador full 1-8, Cajero PVT+consulta, Bodeguero Almacenes total,
--     Usuario lectura base. Los roles base (1-4) se limpian de filas fuera
--     del set canónico; los permisos custom de roles >4 no se tocan.
--   • `menu_item` reconstruido 1-19 correlativo (grupos + enlaces POS).
--     AVISO: rehace la tabla por completo; ítems custom se re-crean luego
--     en Gestión Menú.
--   • Tablas `menu_item`, `manual` y columna `modulo.tipo` creadas si faltan.
-- No toca `persona` ni datos de negocio.
--
-- Sintaxis compatible MySQL 8/9: sin VALUES() (removido en v9, se usa
-- `AS new`) y DROP PROCEDURE sin paréntesis.
--
-- Uso: mysql -u root -p --default-character-set=utf8mb4 db_proyecto < Database/migrations/20260910_convergencia_canonica.sql
-- Re-ejecutable: SÍ (upserts + rebuild determinista).
-- ============================================================================

USE `db_proyecto`;

-- -----------------------------------------------------
-- 0. Estructura previa (BDs de linaje antiguo)
-- -----------------------------------------------------
DELIMITER //
DROP PROCEDURE IF EXISTS sp_ensure_menu_schema //
CREATE PROCEDURE sp_ensure_menu_schema()
BEGIN
    IF NOT EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'modulo' AND COLUMN_NAME = 'tipo') THEN
        ALTER TABLE `modulo` ADD COLUMN `tipo` VARCHAR(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'modulo' COMMENT 'modulo|grupo' AFTER `implemented`;
    END IF;
END //
DELIMITER ;
CALL sp_ensure_menu_schema();
DROP PROCEDURE sp_ensure_menu_schema;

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

CREATE TABLE IF NOT EXISTS `manual` (
  `id`          BIGINT NOT NULL AUTO_INCREMENT,
  `nombre`      VARCHAR(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` TEXT COLLATE utf8mb4_unicode_ci,
  `status`      TINYINT(1) DEFAULT 1,
  `created_at`  DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

-- -----------------------------------------------------
-- 1. Módulos principales 1-8 (upsert por PK, no toca id>8)
-- -----------------------------------------------------
INSERT INTO `modulo` (`idmodulo`, `titulo`, `descripcion`, `ruta`, `icono`, `orden`, `parent_id`, `implemented`, `status`, `tipo`) VALUES
(1, 'Dashboard', 'Panel principal', '/dashboard', 'fa-dashboard', 10, NULL, 1, 1, 'modulo'),
(2, 'Usuarios', 'Gestión de usuarios, roles y permisos', '/usuarios', 'fa-users', 20, NULL, 1, 1, 'modulo'),
(3, 'Roles', 'Gestión de roles del sistema', '/roles', 'fa-user-tag', 30, NULL, 1, 1, 'modulo'),
(4, 'Gestión Módulos', 'Administración y generador de módulos del sistema', '/modulos', 'fa-puzzle-piece', 40, NULL, 1, 1, 'modulo'),
(5, 'Manual Desarrollador', 'Manual completo para desarrolladores', '/manual', 'fa-book', 50, NULL, 1, 1, 'modulo'),
(6, 'Gestión Menú', 'Administración del menú lateral del sistema', '/menu', 'fa-bars', 45, NULL, 1, 1, 'modulo'),
(7, 'Ventas', 'Punto de venta, clientes y caja', '/ventas', 'fa-shopping-cart', 60, NULL, 1, 1, 'modulo'),
(8, 'Almacenes', 'Inventario, productos, proveedores y entradas', '/categorias', 'fa-boxes', 55, NULL, 1, 1, 'modulo')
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
-- 2. Roles base 1-4 (renombra por id y crea los que falten)
--    En BDs viejas el rol 2 era "Usuario"; ahora Cajero, y
--    "Usuario" pasa al id 4. Reordenar primero evita colisión
--    en el UNIQUE de nombrerol.
-- -----------------------------------------------------
UPDATE `rol` SET `nombrerol` = 'Administrador', `descripcion` = 'Control total del sistema', `status` = 1 WHERE `idrol` = 1;
UPDATE `rol` SET `nombrerol` = 'Cajero',        `descripcion` = 'Acceso al punto de venta y consultas', `status` = 1 WHERE `idrol` = 2;
UPDATE `rol` SET `nombrerol` = 'Bodeguero',     `descripcion` = 'Gestión de inventario y proveedores', `status` = 1 WHERE `idrol` = 3;
UPDATE `rol` SET `nombrerol` = 'Usuario',       `descripcion` = 'Acceso básico al sistema', `status` = 1 WHERE `idrol` = 4;

INSERT IGNORE INTO `rol` (`idrol`, `nombrerol`, `descripcion`, `status`) VALUES
(1, 'Administrador', 'Control total del sistema', 1),
(2, 'Cajero',        'Acceso al punto de venta y consultas', 1),
(3, 'Bodeguero',     'Gestión de inventario y proveedores', 1),
(4, 'Usuario',       'Acceso básico al sistema', 1);

-- -----------------------------------------------------
-- 3. Permisos convergidos a install.sql (upsert por UNIQUE rol+modulo)
--    + limpieza de filas fuera del set canónico en roles base 1-4.
--    Permisos custom de roles >4 no se tocan.
-- -----------------------------------------------------
INSERT INTO `permisos` (`rolid`, `moduloid`, `r`, `w`, `u`, `d`) VALUES
(1, 1, 1, 1, 1, 1),
(1, 2, 1, 1, 1, 1),
(1, 3, 1, 1, 1, 1),
(1, 4, 1, 1, 1, 1),
(1, 5, 1, 1, 1, 1),
(1, 6, 1, 1, 1, 1),
(1, 7, 1, 1, 1, 1),
(1, 8, 1, 1, 1, 1),
(2, 1, 1, 0, 0, 0),
(2, 7, 1, 1, 1, 0),
(2, 8, 1, 0, 0, 0),
(3, 1, 1, 0, 0, 0),
(3, 7, 1, 0, 0, 0),
(3, 8, 1, 1, 1, 1),
(4, 1, 1, 0, 0, 0),
(4, 2, 1, 0, 0, 0),
(4, 3, 0, 0, 0, 0),
(4, 4, 1, 0, 0, 0),
(4, 5, 1, 0, 0, 0),
(4, 6, 1, 0, 0, 0),
(4, 7, 1, 0, 0, 0),
(4, 8, 1, 0, 0, 0)
AS `new` ON DUPLICATE KEY UPDATE
  `r` = `new`.`r`,
  `w` = `new`.`w`,
  `u` = `new`.`u`,
  `d` = `new`.`d`;

DELETE FROM `permisos`
WHERE `rolid` IN (1, 2, 3, 4)
  AND (`rolid`, `moduloid`) NOT IN (
    (1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 8),
    (2, 1), (2, 7), (2, 8),
    (3, 1), (3, 7), (3, 8),
    (4, 1), (4, 2), (4, 3), (4, 4), (4, 5), (4, 6), (4, 7), (4, 8)
  );

-- -----------------------------------------------------
-- 4. Menú canónico 1-19 (rebuild; `menu_item` no tiene FKs)
-- -----------------------------------------------------
DELETE FROM `menu_item`;

INSERT INTO `menu_item` (`idmenu_item`, `modulo_id`, `parent_id`, `titulo`, `icono`, `ruta`, `orden`, `visible`, `implemented`, `status`) VALUES
(1, 1,   NULL, 'Dashboard',           'fa-dashboard',    '/dashboard', 10, 1, 1, 1),
(2, NULL, NULL, 'Usuarios',            'fa-users',        '#',          20, 1, 1, 1),
(3, 2,   2,    'Usuarios',            'fa-users',        '/usuarios',  10, 1, 1, 1),
(4, 3,   2,    'Roles',               'fa-user-tag',     '/roles',     30, 1, 1, 1),
(5, NULL, NULL, 'Gestión',             'fa-cogs',         '#',          40, 1, 1, 1),
(6, 4,   5,    'Gestión Módulos',     'fa-puzzle-piece', '/modulos',   10, 1, 1, 1),
(7, 6,   5,    'Gestión Menú',        'fa-bars',         '/menu',      20, 1, 1, 1),
(8, 5,   NULL, 'Manual Desarrollador','fa-book',         '/manual',    50, 1, 1, 1),
(9,  7,   NULL, 'Punto de Venta',   'fa-shopping-cart',  '#',          60, 1, 1, 1),
(10, 7,   9,    'Nueva Venta',      'fa-cash-register',  '/ventas',    10, 1, 1, 1),
(11, 7,   9,    'Clientes',         'fa-users',          '/clientes',  20, 1, 1, 1),
(12, 7,   9,    'Caja',             'fa-coins',          '/caja',      30, 1, 1, 1),
(13, 8,   NULL, 'Inventario',       'fa-boxes',          '#',          55, 1, 1, 1),
(14, 8,   13,   'Productos',        'fa-cube',           '/productos', 10, 1, 1, 1),
(15, 8,   13,   'Categorías',       'fa-tags',           '/categorias',20, 1, 1, 1),
(16, 8,   13,   'Proveedores',      'fa-truck',          '/proveedores',30, 1, 1, 1),
(17, 8,   13,   'Entradas',         'fa-arrow-down',     '/entradas',  40, 1, 1, 1),
(18, 8,   13,   'Existencias y Kardex', 'fa-clipboard-list','/kardex', 50, 1, 1, 1),
(19, 8,   13,   'Ajustes de Inventario', 'fa-sliders-h', '/ajustes',   60, 1, 1, 1),
(20, 7,   9,    'Historial de Ventas', 'fa-history',    '/ventas/historial', 40, 1, 1, 1);

COMMIT;

-- DDL fuera de la transacción (en MySQL hace commit implícito).
ALTER TABLE `menu_item` AUTO_INCREMENT = 21;

-- -----------------------------------------------------
-- Verificación (descomentar para cotejar):
-- -----------------------------------------------------
-- SELECT idmodulo, titulo, ruta, orden, status FROM modulo ORDER BY idmodulo;
-- SELECT rolid, moduloid, r, w, u, d FROM permisos ORDER BY rolid, moduloid;
-- SELECT idmenu_item, modulo_id, parent_id, titulo, ruta, orden FROM menu_item ORDER BY orden, idmenu_item;
