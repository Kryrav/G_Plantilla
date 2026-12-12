# Contexto del proyecto NaraServices para asistentes de IA

## Objetivo y punto de partida

**NaraServices · G_Plantilla** es una aplicación para administración, ventas e inventario por institución y sucursal. La entrega actual cubre organización, seguridad, personal, sitio público, inventario y servicios comerciales internos. El portal de clientes y la facturación fiscal son fases posteriores.

La aplicación vive en `APP/`. El punto de partida revisado de `main` es el PR #7 (`7df6459`), que incorpora la integración comercial de `dev_ale` (`919ccc8`). El equipo usa `main`, `dev_ale`, `dev_dani` y `Ely`. `v1` y `v2` son cortes históricos. Al retomar, verifica la rama activa y el árbol de trabajo.

## Mapa técnico

| Área | Ubicación y función |
| --- | --- |
| Tecnología | Laravel 13, PHP, Composer y MySQL en WampServer. Revisa `APP/composer.json` y los archivos lock para usar las versiones compatibles. |
| Interfaz | Blade, Livewire 4, Tailwind CSS 4, Vite y SweetAlert2. Las vistas, estilos y scripts viven en `APP/resources/`. |
| Aplicación | `APP/routes/web.php` registra las rutas. Los controladores están en `APP/app/Http/`, los servicios en `APP/app/Services/` y los modelos en `APP/app/Models/`. |
| Base de datos | `APP/database/migrations/` define el esquema vigente. Los seeders están en `APP/database/seeders/`. `APP/config/plantilla.php` define módulos, parámetros y acentos por rol. |
| Pruebas | `APP/tests/Feature/` y `APP/tests/Unit/` usan PHPUnit. `APP/tests/Browser/` usa Playwright y una base SQLite aislada. |
| Material de referencia | `DOCS/app_model/` contiene el modelo anterior, `DOCS/front_model/` las maquetas web y `DOCS/db/` material de diseño. El código de `APP/` y las migraciones aplicadas son la referencia para conocer el comportamiento vigente. |

## Funcionalidad por área

| Área | Estado |
| --- | --- |
| Organización | Ficha institucional, sucursales, terminales, parámetros por ámbito y gestiones. El panel muestra el rol y la sucursal activos. |
| Seguridad | Fortify gestiona la autenticación y el segundo factor. El RBAC propio combina roles, capacidades, permisos `r/w/u/d` y alcances propio, de sucursal o global. El menú y la auditoría usan ese contexto. |
| Personal | Ficha laboral, foto privada, credencial imprimible y portal interno `/perfil` con datos y actividad de la cuenta. |
| Sitio público | La portada `/` se configura en `/sitio-web/apariencia`, con vista previa y publicación. El catálogo público todavía usa datos de referencia. |
| Panel comercial | Catálogo, Abastecimiento y Operación comercial son vistas de demostración. Sus estilos Mi Negrita y NaraServices se pueden comparar y guardar desde Parámetros. |
| Inventario | El esquema contempla productos, presentaciones, proveedores, entradas, existencias por sucursal, lotes, caducidad, mermas y kardex. |
| Operaciones internas | Hay rutas autorizadas para programar turnos, abrir y cerrar caja, registrar ventas POS, y confirmar o cancelar reservas de pedidos existentes. Los formularios de demostración todavía necesitan conexión con esas rutas. |
| Pendientes | Conectar el panel con datos y operaciones reales. Completar documentos de compra, portal de clientes, abonos y entrega de pedidos, ejecución de devoluciones y facturación fiscal. El esquema ya contiene controles para devoluciones. |

## Reglas que deben conservarse

- **Identidad.** `persona.id` identifica la ficha personal. `usuario_interno.id_persona` identifica la cuenta interna y es la referencia de auditoría. `usuario_interno.id_persona_datos` y `empleado.id_persona_datos` apuntan a `persona.id`. Un empleado puede existir sin cuenta. El futuro portal de clientes necesita su propio flujo de autenticación y reglas para evitar duplicar fichas personales.
- **RBAC y sucursal.** Reutiliza `AccesoUsuario`, el Gate `module` y `NavegacionPanel`. Verifica en el servidor el permiso, la institución, la sucursal activa y, cuando corresponda, la propiedad del registro. Los módulos comerciales se provisionan con permiso inicial de consulta para el administrador. Los permisos operativos se habilitan explícitamente.
- **Apariencia.** `sitio_web.apariencia` controla la portada pública e `interfaz.tema_comercial` el estilo del panel comercial. La vista previa es temporal. Guardar una preferencia institucional requiere permiso y deja auditoría.
- **Kardex.** Registra las variaciones físicas en `movimiento_inventario`. Sus controles actualizan el lote y `stock_actual` dentro de la transacción. Un saldo vendible descuenta reservas y excluye lotes bloqueados o vencidos. FEFO prioriza el vencimiento más próximo. Usa la fecha local de la sucursal. Conserva el movimiento original al registrar una reversión.
- **Caja y venta.** La venta valida turno, terminal, gestión y forma de pago. `VentaPos` registra folio, partidas, pagos, caja, salidas por lote, origen y auditoría en una transacción. `operacion_idempotente` evita duplicar ventas al reintentar. Calcula importes y conversiones en el servidor con la precisión del esquema.
- **Pedidos y devoluciones.** `reserva_inventario` compromete unidades por lote y conserva el saldo físico. El esquema de devoluciones vincula pago, documento, autorización y lote, y limita los reintegros acumulados. Para folios y trazabilidad, reutiliza `Correlativos` y `Auditoria`.

## Entorno local y comprobaciones

Desde la raíz del repositorio en PowerShell:

```powershell
cd APP
php artisan migrate:status
npm.cmd run build
php artisan serve --host=127.0.0.1 --port=8013
```

Con MySQL de WampServer iniciado, el panel responde en `http://127.0.0.1:8013/login`. Para instalar desde cero, sigue el README de APP y configura un `.env` con tu conexión. En otra terminal puedes ejecutar `npm.cmd run dev` para recargar los recursos durante el desarrollo. La base local usada en la integración fue `g_plantilla_app`.

| Tarea | Comando desde `APP/` |
| --- | --- |
| Aplicar migraciones pendientes tras verificar destino y respaldo | `php artisan migrate` |
| Agregar los catálogos comerciales a una instalación existente | `php artisan db:seed --class=CatalogosComercialesSeeder` |
| Suite Laravel | `php artisan test --compact` |
| Caja, ventas y reservas | `php artisan test --filter IntegridadComercialTest --compact` |
| Maquetas y comparador | `npm.cmd run build` y `npm.cmd run test:browser -- comercial.spec.js` |

La entrega del PR #7 dejó **23 migraciones aplicadas** en el MySQL local revisado. Se verificaron una instalación limpia y una actualización sobre una copia restaurada, 71 pruebas de Laravel y dos casos de navegador comercial. En una prueba concurrente por la última unidad, solo se registró una venta. Estas cifras describen esa entrega. Verifica el estado actual cuando haya cambios.

## Cómo continuar

1. Lee las rutas, servicios y migraciones del módulo. Identifica qué datos son de muestra y qué acciones escriben en la base.
2. Si conectas una vista, conserva el layout, el menú según permisos y el selector de sucursal. Reutiliza los servicios y contempla estados vacíos y errores de validación.
3. Agrega migraciones de evolución. Antes de aplicarlas a una base en uso, confirma la conexión y toma un respaldo restaurable. Prueba una instalación limpia y una actualización sobre una copia. Reserva cualquier prueba destructiva para bases de ensayo.
4. Usa el seeder comercial para estados y formas de pago. `PersonalExistenteSeeder` se ejecuta de forma explícita para recuperación local y establece credenciales temporales para las cuentas incluidas.
5. Versiona código, migraciones y documentación. Mantén credenciales, `.env`, fotos, datos personales de producción y respaldos SQL en almacenamiento privado. Verifica la rama de destino antes de guardar o publicar cambios. Integra a `main` por pull request.

## Referencias

| Tema | Archivo |
| --- | --- |
| Instalación y pruebas | [Guía de Laravel](../Instalacion/README_LARAVEL.md) |
| Organización y seguridad | [Arquitectura inicial](../Organizacion_y_Seguridad/propuesta_base_organizacion_seguridad_laravel.md) |
| Inventario y kardex | [Reglas de inventario](../Base_de_Datos/README_INVENTARIO.md) |
| Lotes, caducidad y mermas | [Propuesta de inventario](../Base_de_Datos/PROPUESTA_LOTES_CADUCIDAD_MERMAS.md) |
| Actualización comercial y rutas operativas | [Documentación comercial](../Base_de_Datos/README_COMERCIAL.md) |
| Migraciones de Dani | [Informe de migraciones](../Base_de_Datos/INFORME_MIGRACIONES_DEV_DANI.md) |
| Vistas y estilos del panel | [Plan de integración de vistas](../Interfaces/PLAN_INTEGRACION_VISTAS_NARASERVICES.md) |
| Apariencia pública | [Plan del sitio web](../Interfaces/PLAN_SITIO_WEB_APARIENCIA.md) |
| Ramas y cortes | [Versionado](VERSIONADO.md) |
