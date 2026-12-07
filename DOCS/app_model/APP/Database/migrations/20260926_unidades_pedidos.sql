-- ============================================================================
-- Migración: Unidades de medida + Pedidos (con pago y programación)
-- Fecha: 2026-09-26
-- Ramas: Dani
-- ----------------------------------------------------------------------------
-- 1. unidad_medida        : presentaciones (ej. Bolsa 10g/15g/20g) - soft delete
-- 2. producto             : + id_unidad_medida (FK)
-- 3. pedido               : cabecera (cliente, usuario que registra, estado)
-- 4. detalle_pedido       : líneas (producto, unidad, cantidad, precio)
-- 5. pedido_programacion  : fechas (programada / inicio / entrega)
-- 6. pedido_pago          : pagos del pedido (pendiente/pagado/cancelado)
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------
-- 1. UNIDAD DE MEDIDA
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `unidad_medida` (
  `id`           BIGINT(20)     NOT NULL AUTO_INCREMENT,
  `nombre`       VARCHAR(100)   NOT NULL,
  `abreviatura`  VARCHAR(20)    DEFAULT NULL,
  `valor`        DECIMAL(10,2)  DEFAULT NULL COMMENT 'Presentación (ej. gramaje: 10, 15, 20, 25)',
  `activo`       TINYINT(1)     NOT NULL DEFAULT 1,
  `fecha_reg`    DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_update` DATETIME       DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `eliminado_en` DATETIME       DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_unidad_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 2. PRODUCTO + FK UNIDAD DE MEDIDA
-- -----------------------------------------------------
ALTER TABLE `producto`
  ADD COLUMN `id_unidad_medida` BIGINT(20) DEFAULT NULL AFTER `id_categoria`,
  ADD KEY `idx_producto_unidad` (`id_unidad_medida`),
  ADD CONSTRAINT `fk_producto_unidad` FOREIGN KEY (`id_unidad_medida`)
    REFERENCES `unidad_medida` (`id`);

-- -----------------------------------------------------
-- 3. PEDIDO (cabecera)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `pedido` (
  `id_pedido`    BIGINT(20)     NOT NULL AUTO_INCREMENT,
  `numero_pedido` VARCHAR(30)   NOT NULL,
  `id_cliente`   BIGINT(20)     NOT NULL,
  `id_usuario`   BIGINT(20)     NOT NULL COMMENT 'Usuario del turno que registró el pedido',
  `fecha_pedido` DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `subtotal`     DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
  `total`        DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
  `estado`       ENUM('pendiente','confirmado','entregado','cancelado') NOT NULL DEFAULT 'pendiente',
  `observaciones` TEXT          DEFAULT NULL,
  `fecha_update` DATETIME       DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `eliminado_en` DATETIME       DEFAULT NULL,
  PRIMARY KEY (`id_pedido`),
  UNIQUE KEY `ux_pedido_numero` (`numero_pedido`),
  KEY `idx_pedido_cliente` (`id_cliente`),
  KEY `idx_pedido_usuario` (`id_usuario`),
  KEY `idx_pedido_estado` (`estado`),
  CONSTRAINT `fk_pedido_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`),
  CONSTRAINT `fk_pedido_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `persona` (`id_persona`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 4. DETALLE PEDIDO (líneas)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `detalle_pedido` (
  `id_detalle`       BIGINT(20)     NOT NULL AUTO_INCREMENT,
  `id_pedido`        BIGINT(20)     NOT NULL,
  `id_producto`      BIGINT(20)     NOT NULL,
  `id_unidad_medida` BIGINT(20)     DEFAULT NULL COMMENT 'Presentación al momento del pedido',
  `cantidad`         INT(10) UNSIGNED NOT NULL DEFAULT 1,
  `precio_unitario`  DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
  `subtotal`         DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_detalle`),
  KEY `idx_detalle_pedido` (`id_pedido`),
  KEY `idx_detalle_producto` (`id_producto`),
  KEY `idx_detalle_unidad` (`id_unidad_medida`),
  CONSTRAINT `fk_dp_pedido`  FOREIGN KEY (`id_pedido`)    REFERENCES `pedido` (`id_pedido`),
  CONSTRAINT `fk_dp_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`),
  CONSTRAINT `fk_dp_unidad`  FOREIGN KEY (`id_unidad_medida`) REFERENCES `unidad_medida` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 5. PEDIDO PROGRAMACION (fechas de seguimiento)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `pedido_programacion` (
  `id`              BIGINT(20)   NOT NULL AUTO_INCREMENT,
  `id_pedido`       BIGINT(20)   NOT NULL,
  `fecha_programada` DATE        DEFAULT NULL COMMENT 'Día en que se agendó entregar',
  `hora_programada` TIME        DEFAULT NULL COMMENT 'Hora del día en que se agendó entregar',
  `fecha_inicio`    DATE         DEFAULT NULL COMMENT 'Día en que se empezó a preparar',
  `fecha_entrega`   DATE         DEFAULT NULL COMMENT 'Día en que se entregó',
  `estado`          ENUM('programado','en_proceso','entregado','cancelado') NOT NULL DEFAULT 'programado',
  `observaciones`   TEXT         DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_programacion_pedido` (`id_pedido`),
  CONSTRAINT `fk_prog_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- 6. PEDIDO PAGO
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `pedido_pago` (
  `id_pago`        BIGINT(20)   NOT NULL AUTO_INCREMENT,
  `id_pedido`      BIGINT(20)   NOT NULL,
  `id_forma_pago`  BIGINT(20)   NOT NULL,
  `monto`          DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `estado`         ENUM('pendiente','pagado','cancelado') NOT NULL DEFAULT 'pendiente',
  `usuario_registra` BIGINT(20) DEFAULT NULL COMMENT 'Quién registró el pago',
  `fecha`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pago`),
  KEY `idx_pago_pedido` (`id_pedido`),
  KEY `idx_pago_forma` (`id_forma_pago`),
  KEY `idx_pago_usuario` (`usuario_registra`),
  CONSTRAINT `fk_pp_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`),
  CONSTRAINT `fk_pp_forma`  FOREIGN KEY (`id_forma_pago`) REFERENCES `forma_pago` (`id_forma_pago`),
  CONSTRAINT `fk_pp_usuario` FOREIGN KEY (`usuario_registra`) REFERENCES `persona` (`id_persona`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------
-- 7. MÓDULO 12 "Pedidos" + MENÚ + PERMISOS
--    (MenuMap::MOD_PEDIDOS = 12; menu_item 21-24, grupo "Pedidos")
-- -----------------------------------------------------
INSERT INTO `modulo` (`idmodulo`, `titulo`, `descripcion`, `ruta`, `icono`, `orden`, `parent_id`, `implemented`, `status`, `tipo`)
SELECT 12, 'Pedidos', 'Pedidos de productos, calendario de entregas y pagos', '/pedidos', 'fa-clipboard-list', 70, NULL, 1, 1, 'modulo'
WHERE NOT EXISTS (SELECT 1 FROM `modulo` WHERE `idmodulo` = 12);

INSERT INTO `menu_item` (`idmenu_item`, `modulo_id`, `parent_id`, `titulo`, `icono`, `ruta`, `orden`, `visible`, `implemented`, `status`)
SELECT 21, NULL, NULL, 'Pedidos', 'fa-clipboard-list', '#', 70, 1, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_item` WHERE `idmenu_item` = 21);

INSERT INTO `menu_item` (`idmenu_item`, `modulo_id`, `parent_id`, `titulo`, `icono`, `ruta`, `orden`, `visible`, `implemented`, `status`)
SELECT 22, 12, 21, 'Nuevo Pedido', 'fa-file-invoice', '/pedidos', 10, 1, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_item` WHERE `idmenu_item` = 22);

INSERT INTO `menu_item` (`idmenu_item`, `modulo_id`, `parent_id`, `titulo`, `icono`, `ruta`, `orden`, `visible`, `implemented`, `status`)
SELECT 23, 12, 21, 'Calendario de Entregas', 'fa-calendar-check-o', '/pedidos/calendario', 20, 1, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_item` WHERE `idmenu_item` = 23);

INSERT INTO `menu_item` (`idmenu_item`, `modulo_id`, `parent_id`, `titulo`, `icono`, `ruta`, `orden`, `visible`, `implemented`, `status`)
SELECT 24, 12, 21, 'Historial de Pedidos', 'fa-history', '/pedidos/historial', 30, 0, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM `menu_item` WHERE `idmenu_item` = 24);

-- Vista unificada: /pedidos es ahora el formulario + historial (editar/borrar).
UPDATE `menu_item` SET `titulo` = 'Pedidos' WHERE `idmenu_item` = 22 AND `titulo` != 'Pedidos';
UPDATE `menu_item` SET `visible` = 0     WHERE `idmenu_item` = 24 AND `visible` != 0;

ALTER TABLE `menu_item` AUTO_INCREMENT = 25;

-- Permisos (espejo del seed: admin full, cajero rw, bodeguero/usuario r)
INSERT INTO `permisos` (`rolid`, `moduloid`, `r`, `w`, `u`, `d`)
SELECT 1, 12, 1, 1, 1, 1 FROM `rol` WHERE `idrol` = 1 AND NOT EXISTS (SELECT 1 FROM `permisos` WHERE `rolid` = 1 AND `moduloid` = 12);
INSERT INTO `permisos` (`rolid`, `moduloid`, `r`, `w`, `u`, `d`)
SELECT 2, 12, 1, 1, 1, 0 FROM `rol` WHERE `idrol` = 2 AND NOT EXISTS (SELECT 1 FROM `permisos` WHERE `rolid` = 2 AND `moduloid` = 12);
INSERT INTO `permisos` (`rolid`, `moduloid`, `r`, `w`, `u`, `d`)
SELECT 3, 12, 1, 0, 0, 0 FROM `rol` WHERE `idrol` = 3 AND NOT EXISTS (SELECT 1 FROM `permisos` WHERE `rolid` = 3 AND `moduloid` = 12);
INSERT INTO `permisos` (`rolid`, `moduloid`, `r`, `w`, `u`, `d`)
SELECT 4, 12, 1, 0, 0, 0 FROM `rol` WHERE `idrol` = 4 AND NOT EXISTS (SELECT 1 FROM `permisos` WHERE `rolid` = 4 AND `moduloid` = 12);

-- -----------------------------------------------------
-- Verificación (descomentar para cotejar)
-- -----------------------------------------------------
-- SHOW TABLES LIKE 'unidad_medida';
-- SHOW TABLES LIKE 'pedido%';
-- SHOW COLUMNS FROM producto WHERE field='id_unidad_medida';
-- SELECT * FROM modulo WHERE idmodulo = 12;
-- SELECT * FROM menu_item WHERE idmenu_item BETWEEN 21 AND 24;