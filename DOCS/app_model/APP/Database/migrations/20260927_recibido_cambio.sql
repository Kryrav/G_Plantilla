-- ============================================================================
-- Migración: Recibido y cambio en pagos (Ventas y Pedidos)
-- Fecha: 2026-09-27
-- Ramas: Dani
-- ----------------------------------------------------------------------------
-- Objetivo: al cobrar se registra CUÁNTO RECIBIÓ el cliente (monto recibido),
-- en TODAS las formas de pago (efectivo, QR, tarjeta, crédito, etc.).
-- El CAMBIO se calcula como (recibido - monto aplicado) y, en pedidos, se
-- persiste para poder mostrarlo en la tabla (cambio pendiente del cliente).
--   1. pago_venta   : + monto_recibido
--   2. pedido_pago  : + monto_recibido, + cambio
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------
-- 1. PAGOS DE VENTA
-- -----------------------------------------------------
ALTER TABLE `pago_venta`
  ADD COLUMN `monto_recibido` DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER `monto`;

-- -----------------------------------------------------
-- 2. PAGOS DE PEDIDO
-- -----------------------------------------------------
ALTER TABLE `pedido_pago`
  ADD COLUMN `monto_recibido` DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER `monto`,
  ADD COLUMN `cambio` DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER `monto_recibido`;

SET FOREIGN_KEY_CHECKS = 1;