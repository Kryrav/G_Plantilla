# Migraciones legacy (historial, NO aplicar)

Archivos conservados solo como historial del proyecto. El estado que
generaban está consolidado y superado por
[la migración de convergencia](../../DOCS/app_model/APP/Database/migrations/20260910_convergencia_canonica.sql) para bases existentes y el archivo local `DOCS/app_model/APP/Database/install.sql` para instalaciones nuevas. Consulta la [guía de CleanMVC](BASE_DE_DATOS_CLEANMVC.md) y los [archivos históricos](../../DOCS/app_model/APP/Database/migrations/legacy).

| Archivo | Estado |
|---|---|
| `20250904_modulo_extend.sql` | ⛔ OBSOLETA y peligrosa: legado de otro proyecto (predios/activos/…). NO aplicar jamás sobre esta base; corrompe los seeds 1-6. |
| `20260905_menu_independent.sql` | Supersedida: creaba `menu_item` y migraba desde `modulo`. No es re-ejecutable (duplica). |
| `20260908_menu_canonical.sql` | Supersedida: normalización 1-5 + menú 1-8 (la entrada 7 aún apuntaba al módulo 4). |
| `20260909_menu_modulo_principal.sql` | Supersedida: módulo Menú id 6 + re-enlace de la entrada 7. |
| `create_manual_table.sql` | Supersedida: tabla `manual` (ya incluida en `install.sql` y en la convergencia). |
