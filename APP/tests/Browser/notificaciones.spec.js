import { test, expect } from '@playwright/test';

async function login(page, username = 'admin', javascript = true) {
    await page.goto('/login');
    await page.getByLabel('Usuario', { exact: true }).fill(username);
    await page.getByLabel('Contraseña', { exact: true }).fill(process.env.E2E_PASSWORD);
    await page.getByRole('button', { name: /Ingresar al sistema/ }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    if (javascript) await page.waitForFunction(() => Boolean(window.appNotifications));
}

test('toast único, texto seguro, pausa al señalar y cierre accesible', async ({ page }) => {
    await login(page);
    await page.evaluate(() => {
        const detail = { type: 'success', message: '<img data-injected> Mensaje de prueba' };
        window.dispatchEvent(new CustomEvent('app:notify', { detail }));
        window.dispatchEvent(new CustomEvent('app:notify', { detail }));
    });
    const toast = page.locator('.app-toast');
    await expect(toast).toContainText('<img data-injected> Mensaje de prueba');
    await expect(toast).toHaveAttribute('role', 'status');
    await expect(page.locator('[data-injected]')).toHaveCount(0);
    await expect(page.locator('.swal2-top-end')).toBeVisible();
    await toast.hover();
    await page.waitForTimeout(4200);
    await expect(toast).toBeVisible();
    await page.screenshot({ path: 'storage/app/private/alerta-toast.png' });
    await toast.getByRole('button', { name: 'Cerrar aviso' }).click();
    await expect(toast).toHaveCount(0);
    await page.waitForTimeout(300);
    await expect(toast).toHaveCount(0);
    await page.mouse.move(0, 0);
    await page.evaluate(() => window.dispatchEvent(new CustomEvent('app:notify', { detail: { type: 'info', message: 'Aviso temporal' } })));
    await expect(toast).toBeVisible();
    await expect(toast).toHaveCount(0, { timeout: 6500 });
});

test('cancelar conserva datos y confirmar envía una sola desactivación', async ({ page }) => {
    await login(page);
    await page.goto('/contactos/nuevo');
    await page.getByLabel('Tipo de contacto').fill('Prueba');
    await page.getByLabel('Nombre', { exact: true }).fill('Contacto para confirmación');
    await page.getByRole('button', { name: 'Guardar cambios' }).click();
    await expect(page).toHaveURL(/\/contactos$/);
    await expect(page.locator('.app-toast')).toContainText('Cambios guardados');
    await page.getByRole('row').filter({ hasText: 'Contacto para confirmación' }).getByRole('link', { name: /Editar/ }).click();
    const url = page.url();
    const submissions = [];
    page.on('request', request => { if (request.method() === 'POST' && request.url() === url.replace('/editar', '')) submissions.push(request); });
    await page.getByLabel('Estado').selectOption('0');
    await page.getByRole('button', { name: 'Guardar cambios' }).dblclick();
    const dialog = page.getByRole('dialog');
    await expect(dialog).toContainText('¿Desactivar este registro?');
    await expect(dialog).toBeInViewport();
    await expect(dialog.getByRole('button', { name: 'Cancelar' })).toBeFocused();
    await page.evaluate(() => window.dispatchEvent(new CustomEvent('app:notify', { detail: { type: 'info', message: 'Aviso en espera' } })));
    await expect(dialog).toContainText('¿Desactivar este registro?');
    await expect(dialog).toBeVisible();
    await expect(dialog).toBeInViewport();
    await expect.poll(() => dialog.evaluate(element => getComputedStyle(element).opacity)).toBe('1');
    await page.screenshot({ path: 'storage/app/private/alerta-confirmacion.png' });
    await dialog.getByRole('button', { name: 'Cancelar' }).click();
    await expect(page.locator('.app-toast')).toContainText('Aviso en espera');
    expect(submissions).toHaveLength(0);
    await page.reload();
    await expect(page.getByLabel('Estado')).toHaveValue('1');
    await page.getByLabel('Estado').selectOption('0');
    await page.getByRole('button', { name: 'Guardar cambios' }).click();
    await page.getByRole('dialog').getByRole('button', { name: 'Desactivar registro' }).click();
    await expect(page).toHaveURL(/\/contactos$/);
    expect(submissions).toHaveLength(1);
    await expect(page.getByRole('row').filter({ hasText: 'Contacto para confirmación' })).toContainText('Inactivo');
});

test('aprobación y rechazo conservan la decisión y requieren otra persona', async ({ page, browser }) => {
    await login(page);
    const reviewerContext = await browser.newContext();
    const reviewer = await reviewerContext.newPage();
    try {
        await login(reviewer, 'revisor');
        for (const [decision, value] of [['aprobar', '65'], ['rechazar', '70']]) {
            await page.goto('/parametros');
            await page.locator('select[name=clave]').selectOption('seguridad.sesion_minutos');
            await page.getByLabel('Nuevo valor').fill(value);
            await page.getByLabel('Motivo').fill('Notificaciones ' + decision);
            await page.getByRole('button', { name: 'Guardar o solicitar cambio' }).click();
            await expect(page.locator('.app-toast .swal2-info')).toBeVisible();
            await page.goto('/autorizaciones');
            const own = page.getByRole('row').filter({ hasText: 'Notificaciones ' + decision });
            await expect(own).toContainText('Requiere otra persona');
            await reviewer.goto('/autorizaciones');
            const row = reviewer.getByRole('row').filter({ hasText: 'Notificaciones ' + decision });
            const button = row.getByRole('button', { name: decision === 'aprobar' ? 'Aprobar y aplicar' : 'Rechazar', exact: true });
            await button.click();
            await reviewer.getByRole('dialog').getByRole('button', { name: 'Cancelar' }).click();
            await expect(row).toContainText('solicitada');
            await button.click();
            const request = reviewer.waitForRequest(r => r.method() === 'POST' && r.url().includes('/autorizaciones/'));
            await reviewer.getByRole('dialog').getByRole('button', { name: decision === 'aprobar' ? 'Aprobar y aplicar' : 'Rechazar solicitud' }).click();
            expect(new URLSearchParams((await request).postData()).get('decision')).toBe(decision);
            await expect(row).toContainText(decision === 'aprobar' ? 'ejecutada' : 'rechazada');
            await reviewer.goto('/parametros');
            await expect(reviewer.getByRole('row').filter({ hasText: 'seguridad.sesion_minutos' })).toContainText('65');
        }
    } finally { await reviewerContext.close(); }
});

test('validación del servidor permanece junto al formulario sin toast de éxito', async ({ page }) => {
    await login(page);
    await page.goto('/institucion/1/editar');
    await page.getByLabel('Nombre institucional').fill('');
    await page.locator('form.institution-form').evaluate(form => form.noValidate = true);
    await page.getByRole('button', { name: 'Guardar institución' }).click();
    await expect(page.getByRole('alert').first()).toContainText('Revisa los datos ingresados.');
    await expect(page.getByLabel('Nombre institucional')).toHaveValue('');
    await expect(page.locator('.app-toast, .app-dialog')).toHaveCount(0);
});

test('sesión Livewire vencida muestra modal seguro y no la respuesta interna', async ({ page }) => {
    await login(page);
    await page.route(/\/livewire[^/]*\/update$/, route => route.fulfill({ status: 419, contentType: 'text/html', body: '<h1>respuesta-interna-privada</h1>' }));
    await page.getByLabel('Sucursal activa').selectOption('2');
    await expect(page.getByRole('dialog')).toContainText('La sesión ha vencido');
    await expect(page.locator('body')).not.toContainText('respuesta-interna-privada');
    await page.getByRole('dialog').getByRole('button', { name: 'Entendido' }).click();
    await page.reload();
    await expect(page.getByLabel('Sucursal activa')).toHaveValue('1');
});

test('avisos se adaptan a móvil y acceso denegado mantiene el código 403', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await login(page, 'operador');
    await page.evaluate(() => window.dispatchEvent(new CustomEvent('app:notify', { detail: { type: 'success', message: 'Cambio guardado correctamente desde el teléfono.' } })));
    const toast = page.locator('.app-toast');
    await expect(toast).toBeVisible();
    const box = await toast.boundingBox();
    expect(box.x).toBeGreaterThanOrEqual(0);
    expect(box.x + box.width).toBeLessThanOrEqual(390);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
    await page.screenshot({ path: 'storage/app/private/alerta-movil.png' });
    const response = await page.goto('/institucion');
    expect(response.status()).toBe(403);
    await expect(page.getByRole('dialog')).toContainText('Tu cuenta no tiene permiso');
    await page.getByRole('dialog').getByRole('button', { name: 'Entendido' }).click();
    await expect(page.getByRole('heading', { name: 'Acceso restringido' })).toBeVisible();
});

test('Axios presenta fallos de servidor y red, mantiene 422 en el formulario y no reintenta', async ({ page }) => {
    await login(page);
    const probe = '**/notification-probe';
    const request = () => page.evaluate(() => window.axios.get('/notification-probe').catch(() => null));
    await page.route(probe, route => route.fulfill({ status: 500, body: 'respuesta-interna-privada' }));
    await request();
    await expect(page.getByRole('dialog')).toContainText('La operación no se pudo confirmar.');
    await expect(page.locator('body')).not.toContainText('respuesta-interna-privada');
    await page.getByRole('dialog').getByRole('button', { name: 'Entendido' }).click();
    await page.unroute(probe);
    await page.route(probe, route => route.fulfill({ status: 422, contentType: 'application/json', body: '{"errors":{"nombre":["Requerido"]}}' }));
    await request();
    await expect(page.locator('.app-dialog, .app-toast')).toHaveCount(0);
    await page.unroute(probe);
    let attempts = 0;
    await page.route(probe, route => { attempts++; return route.abort('failed'); });
    await request();
    await expect(page.getByRole('dialog')).toContainText('No se pudo conectar con el servidor');
    expect(attempts).toBe(1);
});

test('sin JavaScript se conservan los mensajes legibles y el guardado normal', async ({ browser }) => {
    const context = await browser.newContext({ javaScriptEnabled: false });
    const page = await context.newPage();
    try {
        await login(page, 'admin', false);
        await page.goto('/contactos/nuevo');
        await page.getByLabel('Tipo de contacto').fill('Prueba');
        await page.getByLabel('Nombre', { exact: true }).fill('Guardado sin JavaScript');
        await page.getByRole('button', { name: 'Guardar cambios' }).click();
        await expect(page.getByRole('status')).toContainText('Cambios guardados correctamente.');
        await expect(page.getByRole('row').filter({ hasText: 'Guardado sin JavaScript' })).toBeVisible();
    } finally { await context.close(); }
});
