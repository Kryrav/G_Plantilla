-- Referencia estructural de e_01_diciembre.
-- Solo CREATE TABLE: sin registros, credenciales, triggers ni procedimientos.
-- No sustituye las migraciones de la aplicación Laravel.

CREATE TABLE `auditoria_operacion` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `id_usuario` bigint NOT NULL,
  `operacion` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `referencia` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `datos` json NOT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `auditoria_operacion_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `persona` (`id_persona`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `autorizacion_operacion` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `accion` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `documento` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `solicitante` bigint NOT NULL,
  `aprobador` bigint DEFAULT NULL,
  `ejecutor` bigint DEFAULT NULL,
  `motivo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` json NOT NULL,
  `huella` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` enum('solicitada','autorizada','rechazada','ejecutada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'solicitada',
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_aprobacion` datetime DEFAULT NULL,
  `fecha_ejecucion` datetime DEFAULT NULL,
  `resultado` json DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `solicitante` (`solicitante`),
  KEY `aprobador` (`aprobador`),
  KEY `ejecutor` (`ejecutor`),
  CONSTRAINT `autorizacion_operacion_ibfk_1` FOREIGN KEY (`solicitante`) REFERENCES `persona` (`id_persona`),
  CONSTRAINT `autorizacion_operacion_ibfk_2` FOREIGN KEY (`aprobador`) REFERENCES `persona` (`id_persona`),
  CONSTRAINT `autorizacion_operacion_ibfk_3` FOREIGN KEY (`ejecutor`) REFERENCES `persona` (`id_persona`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `caja_movimiento` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `id_sesion` bigint NOT NULL,
  `id_usuario` bigint NOT NULL,
  `id_forma_pago` bigint DEFAULT NULL,
  `tipo` enum('venta','abono','ingreso','retiro','devolucion') COLLATE utf8mb4_unicode_ci NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `efectivo` tinyint NOT NULL,
  `origen` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `motivo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `origen` (`origen`),
  KEY `id_sesion` (`id_sesion`),
  KEY `id_usuario` (`id_usuario`),
  KEY `id_forma_pago` (`id_forma_pago`),
  CONSTRAINT `caja_movimiento_ibfk_1` FOREIGN KEY (`id_sesion`) REFERENCES `caja_sesion` (`id_sesion`),
  CONSTRAINT `caja_movimiento_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `persona` (`id_persona`),
  CONSTRAINT `caja_movimiento_ibfk_3` FOREIGN KEY (`id_forma_pago`) REFERENCES `forma_pago` (`id_forma_pago`),
  CONSTRAINT `caja_movimiento_chk_1` CHECK ((`monto` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `caja_sesion` (
  `id_sesion` bigint NOT NULL AUTO_INCREMENT,
  `id_usuario` bigint NOT NULL,
  `fecha_apertura` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_cierre` datetime DEFAULT NULL,
  `monto_inicial` decimal(12,2) NOT NULL DEFAULT '0.00',
  `monto_final_declarado` decimal(12,2) DEFAULT NULL,
  `total_ventas` decimal(12,2) NOT NULL DEFAULT '0.00',
  `diferencia` decimal(12,2) DEFAULT NULL,
  `estado` enum('abierta','cerrada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'abierta',
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  `id_sucursal` bigint DEFAULT NULL,
  `id_terminal` bigint DEFAULT NULL,
  `motivo_diferencia` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `efectivo_esperado` decimal(12,2) DEFAULT NULL,
  `version_operacion` tinyint NOT NULL DEFAULT '1',
  `usuario_abierto` bigint GENERATED ALWAYS AS ((case when (`estado` = _utf8mb4'abierta') then `id_usuario` else NULL end)) STORED,
  `terminal_abierta` bigint GENERATED ALWAYS AS ((case when (`estado` = _utf8mb4'abierta') then `id_terminal` else NULL end)) STORED,
  PRIMARY KEY (`id_sesion`),
  UNIQUE KEY `ux_e2_usuario_abierto` (`usuario_abierto`),
  UNIQUE KEY `ux_e2_terminal_abierta` (`terminal_abierta`),
  KEY `idx_caja_usuario_estado` (`id_usuario`,`estado`),
  KEY `e4_caja_usuario_fecha` (`id_usuario`,`fecha_apertura`,`id_sesion`),
  CONSTRAINT `fk_caja_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `persona` (`id_persona`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categoria` (
  `id_categoria` bigint NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `fecha_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_update` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `eliminado_en` datetime DEFAULT NULL,
  PRIMARY KEY (`id_categoria`),
  UNIQUE KEY `ux_categoria_nombre` (`nombre`),
  KEY `idx_categoria_activo` (`activo`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cliente` (
  `id_cliente` bigint NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo_documento` enum('CI','NIT','PASAPORTE') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'CI',
  `numero_documento` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion` text COLLATE utf8mb4_unicode_ci,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `fecha_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_update` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `eliminado_en` datetime DEFAULT NULL,
  PRIMARY KEY (`id_cliente`),
  UNIQUE KEY `ux_cliente_documento` (`tipo_documento`,`numero_documento`),
  KEY `e4_cliente_busqueda` (`activo`,`eliminado_en`,`nombre`,`id_cliente`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `compra` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `id_proveedor` bigint NOT NULL,
  `id_usuario` bigint NOT NULL,
  `id_sucursal` bigint NOT NULL,
  `numero_documento` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('pendiente','recibida','cancelada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente',
  `total` decimal(12,2) NOT NULL,
  `id_entrada` bigint DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `id_entrada` (`id_entrada`),
  KEY `id_proveedor` (`id_proveedor`),
  KEY `id_usuario` (`id_usuario`),
  KEY `e4_compra_sucursal_fecha` (`id_sucursal`,`fecha`,`id`),
  CONSTRAINT `compra_ibfk_1` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedor` (`id_proveedor`),
  CONSTRAINT `compra_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `persona` (`id_persona`),
  CONSTRAINT `compra_ibfk_3` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursal` (`id`),
  CONSTRAINT `compra_ibfk_4` FOREIGN KEY (`id_entrada`) REFERENCES `entrada_inventario` (`id_entrada`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `compra_detalle` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `id_compra` bigint NOT NULL,
  `id_producto` bigint NOT NULL,
  `cantidad` decimal(15,3) NOT NULL,
  `cantidad_base` decimal(15,3) NOT NULL,
  `costo_unitario` decimal(12,2) NOT NULL,
  `costo_base` decimal(15,6) NOT NULL,
  `factor` decimal(15,3) NOT NULL,
  `descripcion` varchar(250) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_compra` (`id_compra`),
  KEY `id_producto` (`id_producto`),
  CONSTRAINT `compra_detalle_ibfk_1` FOREIGN KEY (`id_compra`) REFERENCES `compra` (`id`),
  CONSTRAINT `compra_detalle_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `configuracion` (
  `id_config` bigint NOT NULL AUTO_INCREMENT,
  `tipo` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `valor` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id_config`),
  KEY `idx_config_tipo` (`tipo`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `correlativo` (
  `id_correlativo` bigint NOT NULL AUTO_INCREMENT,
  `clave` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `gestion` smallint unsigned NOT NULL,
  `ultimo` bigint NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_correlativo`),
  UNIQUE KEY `ux_correlativo_clave_gestion` (`clave`,`gestion`),
  KEY `fk_correlativo_gestion` (`gestion`),
  CONSTRAINT `fk_correlativo_gestion` FOREIGN KEY (`gestion`) REFERENCES `gestion` (`gestion`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `datos_fiscales` (
  `id_fiscal` bigint NOT NULL AUTO_INCREMENT,
  `id_persona` bigint NOT NULL,
  `nit` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre_fiscal` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `direccion_fiscal` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_update` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_fiscal`),
  UNIQUE KEY `ux_datos_fiscales_persona` (`id_persona`),
  CONSTRAINT `fk_datos_fiscales_persona` FOREIGN KEY (`id_persona`) REFERENCES `persona` (`id_persona`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `detalle_entrada_inventario` (
  `id_detalle_entrada` bigint NOT NULL AUTO_INCREMENT,
  `id_entrada` bigint NOT NULL,
  `id_producto` bigint NOT NULL,
  `cantidad` decimal(15,3) NOT NULL DEFAULT '0.000',
  `costo_unitario` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id_detalle_entrada`),
  KEY `idx_detalle_entrada` (`id_entrada`),
  KEY `fk_detalle_producto` (`id_producto`),
  CONSTRAINT `fk_detalle_entrada` FOREIGN KEY (`id_entrada`) REFERENCES `entrada_inventario` (`id_entrada`),
  CONSTRAINT `fk_detalle_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `detalle_pedido` (
  `id_detalle` bigint NOT NULL AUTO_INCREMENT,
  `id_pedido` bigint NOT NULL,
  `id_producto` bigint NOT NULL,
  `id_unidad_medida` bigint DEFAULT NULL,
  `cantidad` decimal(15,3) NOT NULL DEFAULT '0.000',
  `precio_unitario` decimal(12,2) NOT NULL DEFAULT '0.00',
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `id_presentacion` bigint DEFAULT NULL,
  `cantidad_base` decimal(15,3) DEFAULT NULL,
  `factor` decimal(15,3) DEFAULT NULL,
  `presentacion` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `descripcion` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unidad_base` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `descuento` decimal(12,2) DEFAULT NULL,
  `impuesto_tasa` decimal(5,2) DEFAULT NULL,
  PRIMARY KEY (`id_detalle`),
  KEY `idx_detalle_pedido` (`id_pedido`),
  KEY `idx_detalle_producto` (`id_producto`),
  KEY `idx_detalle_unidad` (`id_unidad_medida`),
  CONSTRAINT `fk_dp_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`),
  CONSTRAINT `fk_dp_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`),
  CONSTRAINT `fk_dp_unidad` FOREIGN KEY (`id_unidad_medida`) REFERENCES `unidad_medida` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `detalle_venta` (
  `id_detalle` bigint NOT NULL AUTO_INCREMENT,
  `id_venta` bigint NOT NULL,
  `id_producto` bigint NOT NULL,
  `cantidad` decimal(15,3) NOT NULL DEFAULT '0.000',
  `precio_unitario` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `id_presentacion` bigint DEFAULT NULL,
  `cantidad_base` decimal(15,3) DEFAULT NULL,
  `factor` decimal(15,3) DEFAULT NULL,
  `presentacion` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `descripcion` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unidad_base` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `descuento` decimal(12,2) DEFAULT NULL,
  `impuesto_tasa` decimal(5,2) DEFAULT NULL,
  PRIMARY KEY (`id_detalle`),
  KEY `idx_detalle_venta` (`id_venta`),
  KEY `idx_detalle_producto` (`id_producto`),
  CONSTRAINT `fk_dv_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`),
  CONSTRAINT `fk_dv_venta` FOREIGN KEY (`id_venta`) REFERENCES `venta` (`id_venta`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `devolucion` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `id_venta` bigint DEFAULT NULL,
  `id_pedido` bigint DEFAULT NULL,
  `id_detalle` bigint DEFAULT NULL,
  `id_producto` bigint DEFAULT NULL,
  `cantidad_base` decimal(15,3) DEFAULT NULL,
  `monto` decimal(12,2) NOT NULL,
  `id_forma_pago` bigint NOT NULL,
  `motivo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `solicitante` bigint NOT NULL,
  `autorizador` bigint DEFAULT NULL,
  `ejecutor` bigint DEFAULT NULL,
  `id_sesion` bigint DEFAULT NULL,
  `estado` enum('solicitada','autorizada','ejecutada','rechazada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'solicitada',
  `mercancia_recibida` tinyint NOT NULL DEFAULT '0',
  `destino` enum('stock','merma') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_autorizacion` datetime DEFAULT NULL,
  `fecha_ejecucion` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_venta` (`id_venta`),
  KEY `id_pedido` (`id_pedido`),
  KEY `id_producto` (`id_producto`),
  KEY `solicitante` (`solicitante`),
  KEY `autorizador` (`autorizador`),
  KEY `ejecutor` (`ejecutor`),
  KEY `id_forma_pago` (`id_forma_pago`),
  KEY `id_sesion` (`id_sesion`),
  CONSTRAINT `devolucion_ibfk_1` FOREIGN KEY (`id_venta`) REFERENCES `venta` (`id_venta`),
  CONSTRAINT `devolucion_ibfk_2` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`),
  CONSTRAINT `devolucion_ibfk_3` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`),
  CONSTRAINT `devolucion_ibfk_4` FOREIGN KEY (`solicitante`) REFERENCES `persona` (`id_persona`),
  CONSTRAINT `devolucion_ibfk_5` FOREIGN KEY (`autorizador`) REFERENCES `persona` (`id_persona`),
  CONSTRAINT `devolucion_ibfk_6` FOREIGN KEY (`ejecutor`) REFERENCES `persona` (`id_persona`),
  CONSTRAINT `devolucion_ibfk_7` FOREIGN KEY (`id_forma_pago`) REFERENCES `forma_pago` (`id_forma_pago`),
  CONSTRAINT `devolucion_ibfk_8` FOREIGN KEY (`id_sesion`) REFERENCES `caja_sesion` (`id_sesion`),
  CONSTRAINT `devolucion_chk_1` CHECK ((`monto` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `entrada_inventario` (
  `id_entrada` bigint NOT NULL AUTO_INCREMENT,
  `id_proveedor` bigint NOT NULL,
  `id_usuario` bigint NOT NULL,
  `numero_documento` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_entrada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `estado` enum('registrada','anulada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'registrada',
  `id_sucursal` bigint DEFAULT NULL,
  PRIMARY KEY (`id_entrada`),
  KEY `idx_entrada_fecha` (`fecha_entrada`),
  KEY `fk_entrada_proveedor` (`id_proveedor`),
  KEY `fk_entrada_usuario` (`id_usuario`),
  CONSTRAINT `fk_entrada_proveedor` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedor` (`id_proveedor`),
  CONSTRAINT `fk_entrada_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `persona` (`id_persona`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `esquema_version` (
  `version` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `evento` (
  `id_evento` bigint NOT NULL AUTO_INCREMENT,
  `titulo` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'OTRO',
  `descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `lugar` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_inicio` datetime NOT NULL,
  `fecha_fin` datetime DEFAULT NULL,
  `imagen` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `publicado_web` tinyint(1) NOT NULL DEFAULT '1',
  `id_persona_creador` bigint DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_evento`),
  KEY `idx_evento_fecha` (`fecha_inicio`),
  KEY `idx_evento_publicado` (`publicado_web`,`status`),
  KEY `fk_evento_creador` (`id_persona_creador`),
  CONSTRAINT `fk_evento_creador` FOREIGN KEY (`id_persona_creador`) REFERENCES `persona` (`id_persona`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `forma_pago` (
  `id_forma_pago` bigint NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `es_efectivo` tinyint DEFAULT NULL,
  PRIMARY KEY (`id_forma_pago`),
  UNIQUE KEY `ux_forma_pago_nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `gestion` (
  `gestion` smallint unsigned NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `cerrada` tinyint(1) NOT NULL DEFAULT '0' COMMENT '1 = cerrada (solo lectura)',
  `descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`gestion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `institucion` (
  `id_institucion` tinyint NOT NULL DEFAULT '1',
  `nombre` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sigla` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `eslogan` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `mision` text COLLATE utf8mb4_unicode_ci,
  `vision` text COLLATE utf8mb4_unicode_ci,
  `logo_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `escudo_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `maps_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fax` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sitio_web` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `horario_atencion` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `facebook` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `twitter` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `youtube` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_institucion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `login_intentos` (
  `id_intento` bigint NOT NULL AUTO_INCREMENT,
  `usuario` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `exitoso` tinyint(1) NOT NULL DEFAULT '0',
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_agent` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_intento` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_intento`),
  KEY `idx_usuario` (`usuario`),
  KEY `idx_fecha` (`fecha_intento`),
  KEY `idx_ip` (`ip_address`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `manual` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `menu_item` (
  `idmenu_item` bigint NOT NULL AUTO_INCREMENT,
  `modulo_id` bigint DEFAULT NULL COMMENT 'FK lógica a modulo (NULL = grupo contenedor)',
  `parent_id` bigint DEFAULT NULL COMMENT 'Padre en el árbol (NULL = raíz, solo 2 niveles)',
  `titulo` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `icono` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ruta` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'URL interna o # para grupo',
  `orden` int NOT NULL DEFAULT '0',
  `visible` tinyint(1) NOT NULL DEFAULT '1',
  `implemented` tinyint(1) NOT NULL DEFAULT '1',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1=activo, 0=inactivo, 10=eliminado',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`idmenu_item`),
  KEY `idx_menu_parent` (`parent_id`),
  KEY `idx_menu_modulo` (`modulo_id`),
  KEY `idx_menu_orden` (`orden`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `modulo` (
  `idmodulo` bigint NOT NULL AUTO_INCREMENT,
  `titulo` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ruta` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `icono` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `orden` int NOT NULL DEFAULT '0',
  `parent_id` bigint DEFAULT NULL,
  `implemented` tinyint(1) NOT NULL DEFAULT '1',
  `tipo` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'modulo' COMMENT 'modulo|grupo',
  `descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`idmodulo`),
  UNIQUE KEY `ux_modulo_ruta` (`ruta`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `movimiento_inventario` (
  `id_movimiento` bigint NOT NULL AUTO_INCREMENT,
  `id_producto` bigint NOT NULL,
  `id_usuario` bigint NOT NULL,
  `tipo` enum('entrada','salida','ajuste_entrada','ajuste_salida') COLLATE utf8mb4_unicode_ci NOT NULL,
  `cantidad` decimal(15,3) NOT NULL DEFAULT '0.000',
  `referencia` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `motivo` text COLLATE utf8mb4_unicode_ci,
  `fecha_movimiento` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_sucursal` bigint DEFAULT NULL,
  PRIMARY KEY (`id_movimiento`),
  KEY `idx_mov_producto` (`id_producto`),
  KEY `fk_mov_usuario` (`id_usuario`),
  KEY `e4_mov_sucursal_fecha` (`id_sucursal`,`fecha_movimiento`,`id_movimiento`),
  KEY `e4_mov_sucursal_id` (`id_sucursal`,`id_movimiento`),
  CONSTRAINT `fk_mov_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`),
  CONSTRAINT `fk_mov_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `persona` (`id_persona`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `normativa` (
  `id_normativa` bigint NOT NULL AUTO_INCREMENT,
  `tipo` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ORDENANZA_MUNICIPAL',
  `numero` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `titulo` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `archivo_pdf` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_publicacion` date NOT NULL,
  `vigente` tinyint(1) NOT NULL DEFAULT '1',
  `descargas` int unsigned NOT NULL DEFAULT '0',
  `id_persona_publicador` bigint DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_normativa`),
  KEY `idx_normativa_fecha` (`fecha_publicacion`),
  KEY `idx_normativa_vigente` (`vigente`,`status`),
  KEY `fk_normativa_publicador` (`id_persona_publicador`),
  CONSTRAINT `fk_normativa_publicador` FOREIGN KEY (`id_persona_publicador`) REFERENCES `persona` (`id_persona`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `noticia` (
  `id_noticia` bigint NOT NULL AUTO_INCREMENT,
  `titulo` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(220) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `resumen` varchar(400) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contenido` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `imagen_portada` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `categoria` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INSTITUCIONAL',
  `destacada` tinyint(1) NOT NULL DEFAULT '0',
  `publicada` tinyint(1) NOT NULL DEFAULT '0',
  `vistas` int unsigned NOT NULL DEFAULT '0',
  `fecha_publicacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_autor` bigint DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_noticia`),
  UNIQUE KEY `ux_noticia_slug` (`slug`),
  KEY `idx_noticia_fecha` (`fecha_publicacion`),
  KEY `idx_noticia_categoria` (`categoria`),
  KEY `idx_noticia_publicada` (`publicada`,`status`),
  KEY `fk_noticia_autor` (`id_autor`),
  CONSTRAINT `fk_noticia_autor` FOREIGN KEY (`id_autor`) REFERENCES `persona` (`id_persona`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `operacion_idempotente` (
  `id_usuario` bigint NOT NULL,
  `operacion` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `clave` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `huella` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `resultado` json DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_usuario`,`operacion`,`clave`),
  CONSTRAINT `operacion_idempotente_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `persona` (`id_persona`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pago_venta` (
  `id_pago` bigint NOT NULL AUTO_INCREMENT,
  `id_venta` bigint NOT NULL,
  `id_forma_pago` bigint NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `fecha_pago` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `monto_recibido` decimal(12,2) DEFAULT NULL,
  `id_sesion` bigint DEFAULT NULL,
  PRIMARY KEY (`id_pago`),
  KEY `idx_pago_venta` (`id_venta`),
  KEY `fk_pago_forma` (`id_forma_pago`),
  CONSTRAINT `fk_pago_forma` FOREIGN KEY (`id_forma_pago`) REFERENCES `forma_pago` (`id_forma_pago`),
  CONSTRAINT `fk_pago_venta` FOREIGN KEY (`id_venta`) REFERENCES `venta` (`id_venta`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pedido` (
  `id_pedido` bigint NOT NULL AUTO_INCREMENT,
  `numero_pedido` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_cliente` bigint NOT NULL,
  `id_usuario` bigint NOT NULL COMMENT 'Usuario del turno que registró el pedido',
  `fecha_pedido` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `estado` enum('pendiente','confirmado','entregado','cancelado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente',
  `observaciones` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `fecha_update` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `eliminado_en` datetime DEFAULT NULL,
  `id_sucursal` bigint DEFAULT NULL,
  `version_operacion` tinyint NOT NULL DEFAULT '1',
  `snapshot_cliente` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_pedido`),
  UNIQUE KEY `ux_pedido_numero` (`numero_pedido`),
  KEY `idx_pedido_cliente` (`id_cliente`),
  KEY `idx_pedido_usuario` (`id_usuario`),
  KEY `idx_pedido_estado` (`estado`),
  KEY `e4_pedido_usuario_fecha` (`id_usuario`,`fecha_pedido`,`id_pedido`),
  KEY `e4_pedido_estado_fecha` (`estado`,`fecha_pedido`,`id_pedido`),
  CONSTRAINT `fk_pedido_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`),
  CONSTRAINT `fk_pedido_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `persona` (`id_persona`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pedido_entrega` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `id_pedido` bigint NOT NULL,
  `id_usuario` bigint NOT NULL,
  `id_venta` bigint DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `id_pedido` (`id_pedido`),
  UNIQUE KEY `id_venta` (`id_venta`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `pedido_entrega_ibfk_1` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`),
  CONSTRAINT `pedido_entrega_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `persona` (`id_persona`),
  CONSTRAINT `pedido_entrega_ibfk_3` FOREIGN KEY (`id_venta`) REFERENCES `venta` (`id_venta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pedido_pago` (
  `id_pago` bigint NOT NULL AUTO_INCREMENT,
  `id_pedido` bigint NOT NULL,
  `id_forma_pago` bigint NOT NULL,
  `monto` decimal(12,2) NOT NULL DEFAULT '0.00',
  `monto_recibido` decimal(12,2) NOT NULL DEFAULT '0.00',
  `cambio` decimal(12,2) NOT NULL DEFAULT '0.00',
  `estado` enum('pendiente','pagado','cancelado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente',
  `usuario_registra` bigint DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_sesion` bigint DEFAULT NULL,
  PRIMARY KEY (`id_pago`),
  KEY `idx_pago_pedido` (`id_pedido`),
  KEY `idx_pago_forma` (`id_forma_pago`),
  KEY `idx_pago_usuario` (`usuario_registra`),
  KEY `e4_abono_saldo` (`id_pedido`,`estado`,`monto`),
  CONSTRAINT `fk_pp_forma` FOREIGN KEY (`id_forma_pago`) REFERENCES `forma_pago` (`id_forma_pago`),
  CONSTRAINT `fk_pp_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`),
  CONSTRAINT `fk_pp_usuario` FOREIGN KEY (`usuario_registra`) REFERENCES `persona` (`id_persona`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pedido_programacion` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `id_pedido` bigint NOT NULL,
  `fecha_programada` date DEFAULT NULL,
  `hora_programada` time DEFAULT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_entrega` date DEFAULT NULL,
  `estado` enum('programado','en_proceso','entregado','cancelado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'programado',
  `observaciones` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_programacion_pedido` (`id_pedido`),
  CONSTRAINT `fk_prog_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permisos` (
  `idpermiso` bigint NOT NULL AUTO_INCREMENT,
  `rolid` bigint NOT NULL,
  `moduloid` bigint NOT NULL,
  `r` tinyint NOT NULL DEFAULT '0',
  `w` tinyint NOT NULL DEFAULT '0',
  `u` tinyint NOT NULL DEFAULT '0',
  `d` tinyint NOT NULL DEFAULT '0',
  PRIMARY KEY (`idpermiso`),
  UNIQUE KEY `ux_permisos_rol_modulo` (`rolid`,`moduloid`),
  KEY `rolid` (`rolid`),
  KEY `moduloid` (`moduloid`),
  CONSTRAINT `fk_permisos_modulo` FOREIGN KEY (`moduloid`) REFERENCES `modulo` (`idmodulo`),
  CONSTRAINT `fk_permisos_rol` FOREIGN KEY (`rolid`) REFERENCES `rol` (`idrol`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `persona` (
  `id_persona` bigint NOT NULL AUTO_INCREMENT,
  `ci` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sexo` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'M/F',
  `direccion_dom` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `cel` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `usuario` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` text CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `cargo` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` tinyint NOT NULL DEFAULT '1' COMMENT '1=Activo,2=Pendiente,0=Inactivo',
  `token` text CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `fecha_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_rol` bigint NOT NULL,
  `auth_version` bigint NOT NULL DEFAULT '1',
  `must_change_password` tinyint NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_persona`),
  UNIQUE KEY `ci` (`ci`),
  UNIQUE KEY `cel` (`cel`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `usuario` (`usuario`),
  KEY `idx_persona_status` (`status`),
  KEY `idx_persona_nombre_apellido` (`nombre`,`apellido`),
  KEY `fk_persona_rol` (`id_rol`),
  CONSTRAINT `fk_persona_rol` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`idrol`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `politica_e2` (
  `id` tinyint NOT NULL,
  `confirmar_abono` tinyint NOT NULL DEFAULT '0',
  `reglas_confirmadas` tinyint NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `producto` (
  `id_producto` bigint NOT NULL AUTO_INCREMENT,
  `codigo_barras` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nombre` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `id_categoria` bigint NOT NULL,
  `id_proveedor_preferente` bigint DEFAULT NULL,
  `precio_compra` decimal(12,2) NOT NULL,
  `precio_venta` decimal(12,2) NOT NULL,
  `iva` tinyint(1) NOT NULL DEFAULT '1',
  `stock_minimo` decimal(15,3) NOT NULL DEFAULT '0.000',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `fecha_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_update` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `eliminado_en` datetime DEFAULT NULL,
  `id_unidad_medida` bigint DEFAULT NULL,
  PRIMARY KEY (`id_producto`),
  UNIQUE KEY `ux_producto_codigo_barras` (`codigo_barras`),
  KEY `idx_producto_categoria` (`id_categoria`),
  KEY `idx_producto_proveedor` (`id_proveedor_preferente`),
  KEY `idx_producto_activo` (`activo`),
  KEY `idx_producto_unidad` (`id_unidad_medida`),
  KEY `e4_producto_catalogo` (`activo`,`eliminado_en`,`nombre`,`id_producto`),
  CONSTRAINT `fk_producto_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categoria` (`id_categoria`),
  CONSTRAINT `fk_producto_proveedor` FOREIGN KEY (`id_proveedor_preferente`) REFERENCES `proveedor` (`id_proveedor`),
  CONSTRAINT `fk_producto_unidad` FOREIGN KEY (`id_unidad_medida`) REFERENCES `unidad_medida` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `producto_presentacion` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `id_producto` bigint NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `factor` decimal(15,3) NOT NULL,
  `modo` enum('automatico','independiente','volumen') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'automatico',
  `precio` decimal(12,2) DEFAULT NULL,
  `umbral` decimal(15,3) DEFAULT NULL,
  `descuento_pct` decimal(5,2) NOT NULL DEFAULT '0.00',
  `activo` tinyint NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `e4_presentacion` (`id_producto`,`activo`,`id`),
  CONSTRAINT `producto_presentacion_ibfk_1` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`),
  CONSTRAINT `producto_presentacion_chk_1` CHECK ((`factor` > 0)),
  CONSTRAINT `producto_presentacion_chk_2` CHECK (((`descuento_pct` >= 0) and (`descuento_pct` <= 100)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `proveedor` (
  `id_proveedor` bigint NOT NULL AUTO_INCREMENT,
  `ruc` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `razon_social` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre_contacto` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `correo` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `fecha_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_update` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `eliminado_en` datetime DEFAULT NULL,
  PRIMARY KEY (`id_proveedor`),
  UNIQUE KEY `ux_proveedor_ruc` (`ruc`),
  KEY `idx_proveedor_activo` (`activo`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reserva_evento` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `id_pedido` bigint NOT NULL,
  `id_producto` bigint NOT NULL,
  `id_usuario` bigint NOT NULL,
  `tipo` enum('reserva','liberacion','entrega') COLLATE utf8mb4_unicode_ci NOT NULL,
  `cantidad` decimal(15,3) NOT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_pedido` (`id_pedido`),
  KEY `id_producto` (`id_producto`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `reserva_evento_ibfk_1` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`),
  CONSTRAINT `reserva_evento_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`),
  CONSTRAINT `reserva_evento_ibfk_3` FOREIGN KEY (`id_usuario`) REFERENCES `persona` (`id_persona`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reserva_inventario` (
  `id_pedido` bigint NOT NULL,
  `id_producto` bigint NOT NULL,
  `id_sucursal` bigint NOT NULL,
  `cantidad` decimal(15,3) NOT NULL,
  PRIMARY KEY (`id_pedido`,`id_producto`),
  KEY `id_producto` (`id_producto`),
  KEY `id_sucursal` (`id_sucursal`),
  CONSTRAINT `reserva_inventario_ibfk_1` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`),
  CONSTRAINT `reserva_inventario_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`),
  CONSTRAINT `reserva_inventario_ibfk_3` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursal` (`id`),
  CONSTRAINT `reserva_inventario_chk_1` CHECK ((`cantidad` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rol` (
  `idrol` bigint NOT NULL AUTO_INCREMENT,
  `nombrerol` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`idrol`),
  UNIQUE KEY `ux_rol_nombrerol` (`nombrerol`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rol_capacidad` (
  `id_rol` bigint NOT NULL,
  `capacidad` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alcance` enum('propio','sucursal','global') COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_rol`,`capacidad`),
  CONSTRAINT `rol_capacidad_ibfk_1` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`idrol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stock_actual` (
  `id_producto` bigint NOT NULL,
  `cantidad_disponible` decimal(15,3) NOT NULL DEFAULT '0.000',
  `ultima_actualizacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `id_sucursal` bigint NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_producto`,`id_sucursal`),
  CONSTRAINT `fk_stock_producto` FOREIGN KEY (`id_producto`) REFERENCES `producto` (`id_producto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sucursal` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `terminal` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `id_sucursal` bigint NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `id_sucursal` (`id_sucursal`,`nombre`),
  CONSTRAINT `terminal_ibfk_1` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursal` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `terminal_usuario` (
  `id_terminal` bigint NOT NULL,
  `id_usuario` bigint NOT NULL,
  PRIMARY KEY (`id_terminal`,`id_usuario`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `terminal_usuario_ibfk_1` FOREIGN KEY (`id_terminal`) REFERENCES `terminal` (`id`),
  CONSTRAINT `terminal_usuario_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `persona` (`id_persona`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `unidad_medida` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `abreviatura` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `valor` decimal(10,2) DEFAULT NULL COMMENT 'Presentación (ej. gramaje)',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `fecha_reg` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_update` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `eliminado_en` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_unidad_activo` (`activo`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `venta` (
  `id_venta` bigint NOT NULL AUTO_INCREMENT,
  `numero_ticket` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_usuario` bigint NOT NULL,
  `id_cliente` bigint DEFAULT NULL,
  `fecha_venta` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `subtotal` decimal(12,2) NOT NULL,
  `iva` decimal(12,2) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `estado` enum('pagada','anulada','pendiente') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pagada',
  `observacion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `id_sucursal` bigint DEFAULT NULL,
  `version_operacion` tinyint NOT NULL DEFAULT '1',
  `snapshot_cliente` varchar(250) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `snapshot_comprobante` json DEFAULT NULL,
  PRIMARY KEY (`id_venta`),
  UNIQUE KEY `ux_venta_numero` (`numero_ticket`),
  KEY `idx_venta_fecha` (`fecha_venta`),
  KEY `fk_venta_cliente` (`id_cliente`),
  KEY `e4_venta_usuario_fecha` (`id_usuario`,`fecha_venta`,`id_venta`),
  KEY `e4_venta_fecha` (`fecha_venta`,`id_venta`),
  CONSTRAINT `fk_venta_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`),
  CONSTRAINT `fk_venta_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `persona` (`id_persona`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
