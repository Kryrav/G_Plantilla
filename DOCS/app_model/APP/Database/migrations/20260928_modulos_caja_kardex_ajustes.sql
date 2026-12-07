-- ============================================================================
-- Migración: módulos Caja, Kardex, Ajustes + permisos por rol (2 roles: Admin + Cajero)
-- ============================================================================
-- Ejecutar en MariaDB/MySQL sobre db_proyecto
-- ============================================================================

START TRANSACTION;

-- 1) INSERTAR MÓDULOS (ids 9, 10, 11)
INSERT INTO `modulo` (`idmodulo`, `titulo`, `ruta`, `icono`, `orden`, `parent_id`, `implemented`, `tipo`, `descripcion`, `status`)
VALUES
    (9, 'Caja', '/caja', 'fas fa-cash-register', 30, NULL, 1, 'modulo', 'Apertura, cierre y movimientos de caja', 1),
    (10, 'Kardex', '/kardex', 'fas fa-boxes', 31, NULL, 1, 'modulo', 'Kardex de inventario (entradas/salidas/stock)', 1),
    (11, 'Ajustes', '/ajustes', 'fas fa-tools', 32, NULL, 1, 'modulo', 'Ajustes de inventario (merma, rotura, corrección)', 1)
ON DUPLICATE KEY UPDATE
    `titulo`=VALUES(`titulo`), `ruta`=VALUES(`ruta`), `icono`=VALUES(`icono`),
    `orden`=VALUES(`orden`), `implemented`=VALUES(`implemented`), `status`=VALUES(`status`);

-- 2) PERMISOS POR ROL (SOLO 2 ROLES: 1=Admin, 2=Cajero)
--    Admin (1): rwud en TODO
--    Cajero (2):
--       Ventas:      r=1 w=1 u=0 d=0  (crea venta, no cancela)
--       Pedidos:     r=1 w=1 u=0 d=0  (crea pedido, NO cancela/entrega/edita)
--       Caja:        r=1 w=1 u=1 d=0  (abre/cierra caja, no borra sesión)
--       Almacenes:   r=1 w=0 u=0 d=0  (solo ve productos/categorías/proveedores/entradas)
--       Kardex:      r=1 w=0 u=0 d=0  (solo ve kardex)
--       Ajustes:     r=0 w=0 u=0 d=0  (no ve ajustes)
--       Dashboard:   r=1 w=0 u=0 d=0  (ve dashboard)

-- Limpiar permisos previos de estos módulos para ambos roles
DELETE FROM `permisos` WHERE `moduloid` IN (7,8,9,10,11,12) AND `rolid` IN (1,2);

INSERT INTO `permisos` (`rolid`, `moduloid`, `r`, `w`, `u`, `d`) VALUES
-- Admin (rol 1): full en todo
    (1, 7, 1, 1, 1, 1),   -- Ventas
    (1, 8, 1, 1, 1, 1),   -- Almacenes
    (1, 9, 1, 1, 1, 1),   -- Caja
    (1, 10, 1, 1, 1, 1),  -- Kardex
    (1, 11, 1, 1, 1, 1),  -- Ajustes
    (1, 12, 1, 1, 1, 1),  -- Pedidos

-- Cajero (rol 2):
    (2, 7, 1, 1, 0, 0),   -- Ventas: lee y crea venta
    (2, 8, 1, 0, 0, 0),   -- Almacenes: solo lectura (ve productos/cats/proveedores/entradas)
    (2, 9, 1, 1, 1, 0),   -- Caja: abre (w) y cierra (u), no borra sesión (d=0)
    (2, 10, 1, 0, 0, 0),  -- Kardex: solo lectura
    (2, 11, 0, 0, 0, 0),  -- Ajustes: sin acceso
    (2, 12, 1, 1, 0, 0);  -- Pedidos: lee y crea, NO cancela/entrega/edita (u=0)

COMMIT;

-- ============================================================================
-- VERIFICACIÓN
-- ============================================================================
SELECT m.idmodulo, m.titulo,
       MAX(CASE WHEN p.rolid=1 THEN CONCAT('Admin:',IF(p.r,'r','-'),IF(p.w,'w','-'),IF(p.u,'u','-'),IF(p.d,'d','-')) END) AS admin,
       MAX(CASE WHEN p.rolid=2 THEN CONCAT('Cajero:',IF(p.r,'r','-'),IF(p.w,'w','-'),IF(p.u,'u','-'),IF(p.d,'d','-')) END) AS cajero
FROM modulo m
LEFT JOIN permisos p ON p.moduloid=m.idmodulo
WHERE m.idmodulo IN (7,8,9,10,11,12)
GROUP BY m.idmodulo, m.titulo
ORDER BY m.idmodulo;