# Volcados de la base local

## Respaldo de dev_ale del 7 de diciembre de 2026

| Dato | Valor |
| --- | --- |
| Archivo | [g_plantilla_app_dev_ale_20261207_101440.sql](../../DOCS/db/volcados/g_plantilla_app_dev_ale_20261207_101440.sql) |
| Base de origen | g_plantilla_app |
| Rama | dev_ale |
| Fecha local | 2026-12-07 10:14:40, America/La_Paz |
| Contenido | Estructura y datos completos de la base configurada en APP |
| Tablas | 29 |
| Sentencias INSERT | 20; cada sentencia puede contener varios registros |
| Tamaño | 53 485 bytes |
| SHA-256 | 58083f9cca3e786542fe496eb2a9370abc77a30d0e65bdff8385b781f5cf2e5f |

Se generó con mysqldump de MySQL 9.1.0 usando UTF-8, single-transaction y result-file. Incluye las opciones para exportar procedimientos, eventos y triggers cuando existen, además de las tablas y sus registros. No se modificó la base de origen.

La regla de .gitattributes conserva los bytes de estos archivos SQL sin convertir finales de línea, para mantener la suma SHA-256 al recuperarlos del historial.

La comprobación verificó las sentencias de creación, la presencia de datos, el marcador de finalización y el hash del archivo. No se ejecutó una restauración.

Es un respaldo completo solicitado para el historial local de dev_ale: incluye datos de usuarios y tablas técnicas. Su creación es independiente de la copia estructural sin datos del [esquema original](../../DOCS/db/esquema_01_diciembre.sql) y no cambia la exclusión del volcado histórico de diciembre.

El archivo no crea ni selecciona una base de destino; la restauración debe seleccionar explícitamente una base separada. Contiene instrucciones de reemplazo de tablas. Para recuperar campos cifrados es necesario conservar por separado la APP_KEY original de .env.
