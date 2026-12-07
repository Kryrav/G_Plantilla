-- ============================================================================
-- Migración 20260909 - Gestión Menú como módulo principal base (id 6)
-- ============================================================================
-- Promueve `menu_item` a módulo de primera clase:
--   1. Crea la fila `modulo` 6 (Gestión Menú, /menu) con upsert por PK.
--      No toca los módulos 1-5 ni customs (id>6).
--   2. Permisos base del módulo 6: Administrador full, Usuario lectura.
--      Converge por UNIQUE(rol,modulo), no borra permisos custom.
--   3. Re-enlaza la entrada de menú 7 (Gestión Menú) al módulo 6
--      (antes compartía el módulo 4 de Gestión Módulos).
--
-- A partir de aquí los 6 módulos actuales son principales básicos tipo
-- plantilla (protegidos en ModulosModel::deleteModulo, id<=6) y el menú
-- canónico 1-8 en MenuModel::deleteMenuItem (id<=8).
-- Controlador Menu.php usa MenuMap::MOD_MENU (=6).
--
-- Uso: mysql -u root -p --default-character-set=utf8mb4 db_proyecto < Database/migrations/20260909_menu_modulo_principal.sql
-- Re-ejecutable: SÍ (upsert + UPDATE determinista).
-- ============================================================================

USE `db_proyecto`;

START TRANSACTION;

-- -----------------------------------------------------
-- 1. Módulo 6 Gestión Menú (upsert por PK)
-- -----------------------------------------------------
INSERT INTO `modulo` (`idmodulo`, `titulo`, `descripcion`, `ruta`, `icono`, `orden`, `parent_id`, `implemented`, `status`, `tipo`) VALUES
(6, 'Gestión Menú', 'Administración del menú lateral del sistema', '/menu', 'fa-bars', 45, NULL, 1, 1, 'modulo')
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
-- 2. Permisos base del módulo 6 (converge por UNIQUE rol+modulo)
-- -----------------------------------------------------
INSERT INTO `permisos` (`rolid`, `moduloid`, `r`, `w`, `u`, `d`) VALUES
(1, 6, 1, 1, 1, 1),
(2, 6, 1, 0, 0, 0)
AS `new` ON DUPLICATE KEY UPDATE
  `r` = `new`.`r`,
  `w` = `new`.`w`,
  `u` = `new`.`u`,
  `d` = `new`.`d`;

-- -----------------------------------------------------
-- 3. Entrada de menú 7 enlazada al módulo 6
-- -----------------------------------------------------
UPDATE `menu_item`
SET `modulo_id` = 6
WHERE `idmenu_item` = 7 AND `status` != 10;

COMMIT;

-- -----------------------------------------------------
-- Verificación (descomentar para cotejar):
-- -----------------------------------------------------
-- SELECT idmodulo, titulo, ruta, orden, status FROM modulo ORDER BY idmodulo;
-- SELECT rolid, moduloid, r, w, u, d FROM permisos WHERE moduloid = 6 ORDER BY rolid;
-- SELECT idmenu_item, modulo_id, parent_id, titulo, ruta FROM menu_item WHERE idmenu_item = 7;
