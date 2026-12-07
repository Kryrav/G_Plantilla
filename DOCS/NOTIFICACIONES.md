# Notificaciones y confirmaciones

Integración de SweetAlert2 11.26.26 en la primera entrega, dentro de `dev_ale`. La dependencia se instala con npm y se compila con Vite; no requiere paquetes Composer ni cambios de base de datos.

## Comportamiento común

| Situación | Presentación |
| --- | --- |
| Guardado correcto de institución, contactos, sucursales, terminales, usuarios, roles, navegación, gestiones y parámetros ordinarios | Toast de éxito arriba a la derecha |
| Solicitud de parámetro protegido o cambio de sucursal activa | Toast informativo |
| Desactivar un registro o restringir un usuario activo | Confirmación central antes de enviar |
| Editar un rol existente, revocar una sesión, cerrar o reabrir una gestión | Confirmación central antes de enviar |
| Aprobar o rechazar una solicitud, retirar el logo o desactivar segundo factor | Confirmación central con la acción específica |
| Validación, formulario institucional obsoleto o cambio obligatorio de contraseña | Aviso persistente en la página; se conservan los errores del formulario |
| Activación pendiente de segundo factor o nuevos códigos de recuperación | Instrucciones persistentes |
| HTTP 403, 419, 429, errores 5xx o fallo de conexión en Axios/Livewire | Modal con explicación segura |

Los toasts duran cuatro segundos, incluyen progreso y botón de cierre, y pausan el tiempo al señalar con el ratón o enfocar su contenido. Se anuncian como estado accesible. La presentación se adapta al móvil y respeta la preferencia de movimiento reducido.

Las confirmaciones enfocan inicialmente **Cancelar**. Cancelar no envía la operación; confirmar conserva el botón elegido, CSRF, método y validación nativa. El envío confirmado se bloquea frente a pulsaciones repetidas. La cola evita que un toast sustituya una confirmación y descarta mensajes idénticos recibidos en menos de un segundo.

Las decisiones de autorización, validación, alcance, auditoría e idempotencia siguen en Laravel. Las confirmaciones son ayuda de interacción y requieren JavaScript. Sin JavaScript se mantienen los formularios nativos y los mensajes de sesión legibles. Los mensajes sin clasificación explícita permanecen en la página.

## Uso desde Laravel

Clasificar el mensaje después de confirmar el resultado de la operación:

```php
return back()
    ->with('status', 'Cambios guardados correctamente.')
    ->with('status_type', 'success');
```

Usar `info` para operaciones que solo registran una solicitud. Usar `warning` para instrucciones que deben seguir visibles. Los estados técnicos de Fortify se traducen y clasifican en `APP/config/notifications.php`.

La vista `partials/messages.blade.php` ofrece el texto de respaldo y los atributos que consume el módulo común. Si existen errores de validación, conserva la información en la página.

## Uso desde JavaScript y Livewire

```js
window.dispatchEvent(new CustomEvent('app:notify', {
    detail: { type: 'success', message: 'Cambios guardados correctamente.' },
}));

// Una advertencia que requiere lectura explícita:
window.appNotifications.notify({
    type: 'warning', mode: 'modal', message: 'Recarga la página antes de continuar.',
});

const accepted = await window.appNotifications.confirm({
    title: '¿Deseas continuar?',
    message: 'Confirma la operación solicitada.',
    confirmText: 'Confirmar operación',
});
```

Los eventos Livewire con nombre `app:notify` utilizan el mismo formato de propiedades. El módulo central está en `APP/resources/js/notifications.js`. Las alertas usan texto y atributos escapados; no interpretan HTML recibido en mensajes ni muestran respuestas internas del servidor.

Axios conserva la promesa rechazada para que cada consumidor gestione sus errores específicos. Los errores 422 continúan bajo el control del formulario. Livewire utiliza `interceptRequest` de la versión 4 instalada. Los fallos de red no reenvían operaciones automáticamente. Las páginas completas de error 403, 419 y 500 conservan sus códigos HTTP y un contenido legible. En desarrollo, la pantalla de depuración de Laravel puede tener prioridad para errores internos; la página 500 segura corresponde al entorno sin depuración.

## Confirmaciones declarativas

```html
<form method="POST"
      data-confirm-title="¿Revocar esta sesión?"
      data-confirm-message="La persona tendrá que volver a ingresar."
      data-confirm-button="Revocar sesión">
    <!-- Acción, CSRF y campos del formulario habitual -->
</form>
```

En formularios con distintas decisiones se colocan los atributos en cada botón; esto conserva `name="decision"` y su valor. Las condiciones existentes usan `data-confirm-when="deactivate"` con el estado original y el campo de estado, o `data-confirm-when="remove-logo"` para la casilla de retiro del logo.

Se corrigió además la revocación de la sesión propia: después de eliminarla y auditar, Laravel cierra la autenticación e invalida la sesión antes de redirigir al acceso. Así el middleware de sesión no vuelve a guardar una sesión autenticada revocada.

## Validación y revisión manual

Desde `APP`:

```powershell
php artisan test --compact
npm.cmd run build
npm.cmd run test:browser
```

La suite PHP completa pasa con **51 pruebas y 300 aserciones**. Incluye ocho casos nuevos de clasificación, advertencias persistentes, escape de HTML, traducción de Fortify, acceso denegado, solicitudes protegidas y revocación de sesiones. Las pruebas utilizan SQLite aislada.

La suite de navegador pasa con **17 recorridos**, incluidos los módulos existentes y ocho casos de notificaciones: pausa y cierre automático, deduplicación y texto seguro, cancelar y confirmar una desactivación, aprobar y rechazar con otra persona, errores de validación, sesión Livewire vencida, móvil y HTTP 403, fallos Axios y navegación sin JavaScript. Los casos HTTP de error se simulan en el navegador de pruebas y no alteran el servidor local. También pasan Pint, la compilación Vite y la compilación de vistas Blade.

Para revisar manualmente:

1. Guardar una edición institucional válida: comprobar un único toast en la esquina superior derecha.
2. Editar un contacto activo, seleccionar Inactivo y guardar: cancelar y comprobar que permanece activo; repetir y confirmar.
3. Solicitar un parámetro protegido: comprobar el aviso informativo. Revisar con otra cuenta administrativa y cancelar antes de aprobar o rechazar.
4. Enviar datos incompletos: comprobar que los errores se mantienen junto al formulario.
5. Repetir en móvil y con teclado. El foco inicial de una confirmación debe estar en Cancelar.

Las capturas de revisión se guardan localmente en `APP/storage/app/private/alerta-toast.png`, `alerta-confirmacion.png` y `alerta-movil.png`, fuera del historial Git.
