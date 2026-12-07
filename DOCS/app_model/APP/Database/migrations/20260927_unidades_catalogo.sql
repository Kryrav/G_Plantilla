-- ============================================================================
-- Migración: Catálogo de unidades de medida + fila de stock faltante
-- Fecha: 2026-09-27
-- Rama: Dani
-- ----------------------------------------------------------------------------
-- 1. unidad_medida : siembra el catálogo base. Venía vacía, por lo que el
--                    desplegable de presentación del carrito de Pedidos nunca
--                    mostraba opciones.
-- 2. stock_actual  : garantiza una fila para TODO producto activo. Un producto
--                    sin fila devolvía COALESCE(...,0) = 0 y el catálogo lo
--                    pintaba como "Agotado" en rojo con el botón + bloqueado.
-- 3. producto.iva  : se marca 1 (precios con IVA incluido) porque las pantallas
--                    ya no muestran ni calculan IVA.
-- ============================================================================

SET NAMES utf8mb4;

-- -----------------------------------------------------
-- 1. CATÁLOGO BASE DE UNIDADES DE MEDIDA
--    Idempotente: no duplica si ya existen.
-- -----------------------------------------------------
INSERT INTO `unidad_medida` (`nombre`, `abreviatura`, `valor`, `activo`)
SELECT 'Unidad', 'und', 1.00, 1
WHERE NOT EXISTS (SELECT 1 FROM `unidad_medida` WHERE `nombre` = 'Unidad' AND `eliminado_en` IS NULL);

INSERT INTO `unidad_medida` (`nombre`, `abreviatura`, `valor`, `activo`)
SELECT 'Pieza', 'pza', 1.00, 1
WHERE NOT EXISTS (SELECT 1 FROM `unidad_medida` WHERE `nombre` = 'Pieza' AND `eliminado_en` IS NULL);

INSERT INTO `unidad_medida` (`nombre`, `abreviatura`, `valor`, `activo`)
SELECT 'Paquete', 'paq', 1.00, 1
WHERE NOT EXISTS (SELECT 1 FROM `unidad_medida` WHERE `nombre` = 'Paquete' AND `eliminado_en` IS NULL);

INSERT INTO `unidad_medida` (`nombre`, `abreviatura`, `valor`, `activo`)
SELECT 'Caja', 'caja', 1.00, 1
WHERE NOT EXISTS (SELECT 1 FROM `unidad_medida` WHERE `nombre` = 'Caja' AND `eliminado_en` IS NULL);

INSERT INTO `unidad_medida` (`nombre`, `abreviatura`, `valor`, `activo`)
SELECT 'Docena', 'doc', 12.00, 1
WHERE NOT EXISTS (SELECT 1 FROM `unidad_medida` WHERE `nombre` = 'Docena' AND `eliminado_en` IS NULL);

-- Gramos / kilos (presentación por peso)
INSERT INTO `unidad_medida` (`nombre`, `abreviatura`, `valor`, `activo`)
SELECT 'Gramo', 'g', 1.00, 1
WHERE NOT EXISTS (SELECT 1 FROM `unidad_medida` WHERE `nombre` = 'Gramo' AND `eliminado_en` IS NULL);

INSERT INTO `unidad_medida` (`nombre`, `abreviatura`, `valor`, `activo`)
SELECT 'Kilo', 'kg', 1000.00, 1
WHERE NOT EXISTS (SELECT 1 FROM `unidad_medida` WHERE `nombre` = 'Kilo' AND `eliminado_en` IS NULL);

INSERT INTO `unidad_medida` (`nombre`, `abreviatura`, `valor`, `activo`)
SELECT 'Litro', 'L', 1000.00, 1
WHERE NOT EXISTS (SELECT 1 FROM `unidad_medida` WHERE `nombre` = 'Litro' AND `eliminado_en` IS NULL);

INSERT INTO `unidad_medida` (`nombre`, `abreviatura`, `valor`, `activo`)
SELECT 'Mililitro', 'ml', 1.00, 1
WHERE NOT EXISTS (SELECT 1 FROM `unidad_medida` WHERE `nombre` = 'Mililitro' AND `eliminado_en` IS NULL);

-- -----------------------------------------------------
-- 2. FILA DE STOCK PARA TODO PRODUCTO ACTIVO
--    Usa el stock mínimo como base para los que no tenían fila.
-- -----------------------------------------------------
INSERT INTO `stock_actual` (`id_producto`, `cantidad_disponible`, `ultima_actualizacion`)
SELECT p.`id_producto`, p.`stock_minimo`, NOW()
FROM `producto` p
WHERE p.`eliminado_en` IS NULL
  AND NOT EXISTS (
        SELECT 1 FROM `stock_actual` s WHERE s.`id_producto` = p.`id_producto`
  );

-- -----------------------------------------------------
-- 3. PRODUCTO.IVA = 1 (precios con IVA incluido, no se muestra en pantalla)
-- -----------------------------------------------------
UPDATE `producto` SET `iva` = 1 WHERE `iva` IS NULL OR `iva` NOT IN (0, 1);

-- -----------------------------------------------------
-- Verificación (descomentar para cotejar)
-- -----------------------------------------------------
-- SELECT id, nombre, abreviatura, valor FROM unidad_medida ORDER BY id;
-- SELECT COUNT(*) AS unidades FROM unidad_medida;
-- SELECT COUNT(*) AS productos_sin_stock
--   FROM producto p LEFT JOIN stock_actual s ON s.id_producto = p.id_producto
--   WHERE p.eliminado_en IS NULL AND s.id_producto IS NULL;
