-- ============================================================================
-- Migración: misión, visión y link de Maps en la institución
-- ============================================================================
-- Motivo: en about.php el texto de Misión y Visión estaba escrito a mano en
-- el PHP, así que no se podía cambiar sin tocar código. También faltaba una
-- forma de que la dirección fuera un enlace a Maps.
--
-- Ejecutar en MariaDB/MySQL sobre db_proyecto
-- ============================================================================

-- La transacción cubre los dos UPDATE del paso 2. OJO: el ALTER del paso 1
-- provoca un commit implícito en MariaDB, así que no es una transacción
-- atómica; es idempotente, que es lo que importa al poder re-ejecutarla.

START TRANSACTION;

-- 1) COLUMNAS NUEVAS EN institucion
--    mision / vision van junto a descripcion porque las tres son textos
--    largos del bloque "Quiénes somos / Misión / Visión" de about.php.
--    maps_url va junto a direccion porque es su enlace asociado.
--
--    IF NOT EXISTS porque esta migración ya se aplicó una vez sobre db_proyecto.
--    Sin eso, un segundo intento aborta con "Duplicate column name 'mision'" y
--    las líneas siguientes no llegan a ejecutarse. MariaDB 10.4 lo admite.
ALTER TABLE `institucion`
    ADD COLUMN IF NOT EXISTS `mision`   TEXT         NULL AFTER `descripcion`,
    ADD COLUMN IF NOT EXISTS `vision`   TEXT         NULL AFTER `mision`,
    ADD COLUMN IF NOT EXISTS `maps_url` VARCHAR(500) NULL AFTER `direccion`;

-- 2) SEMBRAR EL TEXTO QUE ESTABA HARDCODEADO EN about.php
--    Solo si viene vacío: así la migración es idempotente y no pisa un texto
--    que alguien ya haya escrito desde Configuración.
UPDATE `institucion`
SET `mision` = 'Administrar los recursos del municipio de manera eficiente, transparente y participativa, garantizando servicios de calidad a la comunidad roborense y promoviendo el desarrollo sostenible de la Chiquitania.'
WHERE `id_institucion` = 1 AND (`mision` IS NULL OR `mision` = '');

UPDATE `institucion`
SET `vision` = 'Ser un gobierno municipal referente en gestión pública, innovación tecnológica y participación ciudadana, reconocido por la transparencia en sus procesos y el impacto positivo en la calidad de vida de los habitantes de Roboré.'
WHERE `id_institucion` = 1 AND (`vision` IS NULL OR `vision` = '');

-- maps_url se deja vacío a propósito: depende de la dirección real de cada
-- institución. Si queda vacío, about.php y contact.php arman el enlace de
-- Maps a partir de `direccion`.

COMMIT;

-- ============================================================================
-- VERIFICACIÓN
-- ============================================================================
SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME   = 'institucion'
  AND COLUMN_NAME IN ('mision', 'vision', 'maps_url')
ORDER BY ORDINAL_POSITION;

SELECT id_institucion,
       CHAR_LENGTH(COALESCE(mision, ''))  AS len_mision,
       CHAR_LENGTH(COALESCE(vision, ''))  AS len_vision,
       COALESCE(maps_url, '(vacio)')     AS maps_url
FROM institucion
WHERE id_institucion = 1;