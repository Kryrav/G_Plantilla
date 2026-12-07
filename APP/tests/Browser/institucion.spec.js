import { test, expect } from '@playwright/test';

async function login(page, username = 'admin') {
    await page.goto('/login');
    await page.getByLabel('Usuario', { exact: true }).fill(username);
    await page.getByLabel('Contraseña', { exact: true }).fill(process.env.E2E_PASSWORD);
    await page.getByRole('button', { name: /Ingresar al sistema/ }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
}

async function editInstitution(page) {
    await page.goto('/institucion');
    await page.getByRole('link', { name: /Editar institución/ }).click();
    await expect(page.getByRole('heading', { name: 'Editar institución', exact: true })).toBeVisible();
    await page.waitForFunction(() => document.querySelector('[data-institution-editor]')?.dataset.editorReady === 'true');
}

test('guardar identidad y logo, comprobar persistencia, sustituir y retirar', async ({ page }) => {
    await login(page);
    await editInstitution(page);
    const originalName = await page.getByLabel('Nombre institucional').inputValue();
    await expect(page.locator('[data-editor-status]')).toHaveText('Todo está actualizado');
    await page.getByLabel('Nombre institucional').fill('Vista previa sin guardar');
    await expect(page.locator('[data-profile-name]')).toHaveText('Vista previa sin guardar');
    await expect(page.locator('[data-editor-status]')).toHaveText('Tienes cambios sin guardar');
    await page.getByLabel('Nombre institucional').fill(originalName);
    await expect(page.locator('[data-editor-status]')).toHaveText('Todo está actualizado');
    await page.getByLabel('Nombre institucional').fill('Institución Validada');
    await page.getByLabel('Sigla', { exact: true }).fill('IV');
    await page.getByLabel('Razón social').fill('Organización piloto');
    await page.getByLabel('Misión', { exact: true }).fill('Una misión validada en el navegador.');
    await page.getByLabel('Seleccionar logo', { exact: true }).setInputFiles(process.env.E2E_DATABASE + '.png');
    await expect(page.getByAltText('Vista previa del logo')).toHaveAttribute('src', /^blob:/);
    await expect(page.locator('[data-logo-filename]')).toContainText('Listo para guardar');
    await page.evaluate(() => window.scrollTo(0, 0));
    await expect(page.getByRole('button', { name: 'Guardar institución' })).toBeInViewport();
    await page.screenshot({ path: 'storage/app/private/institucion-editor-escritorio.png' });
    await page.getByRole('button', { name: 'Guardar institución' }).click();
    await expect(page).toHaveURL(/\/institucion$/);
    await expect(page.getByRole('status')).toContainText('guardaron correctamente');
    await page.reload();
    await expect(page.locator('main')).toContainText('Institución Validada');
    await expect(page.locator('main')).toContainText('Una misión validada');
    const logo = page.getByRole('img', { name: 'Logo de Institución Validada', exact: true }).last();
    await expect(logo).toBeVisible();
    await expect.poll(() => logo.evaluate(img => img.complete && img.naturalWidth > 0)).toBe(true);
    const initialUrl = await logo.getAttribute('src');
    await page.screenshot({ path: 'storage/app/private/institucion-validada.png', fullPage: true });
    await page.screenshot({ path: 'storage/app/private/institucion-perfil-escritorio.png' });
    for (const width of [320, 390, 768]) {
        await page.setViewportSize({ width, height: 844 });
        await expect.poll(() => page.locator('#sidebar').evaluate(sidebar => Math.ceil(sidebar.getBoundingClientRect().right))).toBeLessThanOrEqual(0);
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
        await expect(page.getByRole('link', { name: /Editar institución/ })).toBeInViewport();
        if (width === 390) await page.screenshot({ path: 'storage/app/private/institucion-perfil-movil.png', fullPage: true });
    }
    await page.getByRole('navigation', { name: 'Información de la institución' }).getByRole('link', { name: 'Presentación' }).click();
    await expect(page.getByRole('heading', { name: 'Acerca de la institución' })).toBeInViewport();
    await page.setViewportSize({ width: 1440, height: 1050 });
    await editInstitution(page);
    await page.getByLabel('Seleccionar logo', { exact: true }).setInputFiles(process.env.E2E_DATABASE + '.png');
    await page.getByRole('button', { name: 'Guardar institución' }).click();
    await expect(page).toHaveURL(/\/institucion$/);
    await expect(logo).not.toHaveAttribute('src', initialUrl);
    await editInstitution(page);
    await page.getByLabel('Retirar el logo actual').check();
    await expect(page.getByAltText('Vista previa del logo')).toBeHidden();
    await page.getByLabel('Retirar el logo actual').uncheck();
    await expect(page.getByAltText('Vista previa del logo')).toBeVisible();
    await page.getByLabel('Retirar el logo actual').check();
    await page.getByLabel('Seleccionar logo', { exact: true }).setInputFiles(process.env.E2E_DATABASE + '.png');
    await expect(page.getByLabel('Retirar el logo actual')).not.toBeChecked();
    await expect(page.getByAltText('Vista previa del logo')).toHaveAttribute('src', /^blob:/);
    await page.getByLabel('Seleccionar logo', { exact: true }).setInputFiles([]);
    await expect(page.getByAltText('Vista previa del logo')).toHaveAttribute('src', /\/institucion\/logo/);
    await page.getByLabel('Retirar el logo actual').check();
    await page.getByRole('button', { name: 'Guardar institución' }).click();
    await page.getByRole('dialog').getByRole('button', { name: 'Retirar y guardar' }).click();
    await expect(page).toHaveURL(/\/institucion$/);
    await expect(page.getByRole('img', { name: 'Logo de Institución Validada', exact: true })).toHaveCount(0);
    await page.goto('/auditoria?operacion=institucion.actualizar');
    await expect(page.locator('main')).toContainText('cargado');
    await expect(page.locator('main')).toContainText('retirado');
});

test('el servidor rechaza un logo inválido sin modificar la institución', async ({ page }) => {
    await login(page);
    await editInstitution(page);
    const version = await page.locator('[name=version]').inputValue();
    const csrf = await page.locator('meta[name=csrf-token]').getAttribute('content');
    const response = await page.request.post('/institucion/1', {
        headers: { Accept: 'application/json' },
        multipart: { _method: 'PUT', _token: csrf, version,
            codigo: 'NARA', nombre: 'No debe guardarse',
            logo: { name: 'logo.svg', mimeType: 'image/svg+xml', buffer: Buffer.from('<svg xmlns="http://www.w3.org/2000/svg"/>') } },
    });
    expect(response.status()).toBe(422);
    expect((await response.json()).errors.logo).toBeDefined();
    await page.goto('/institucion');
    await expect(page.locator('main')).not.toContainText('No debe guardarse');
});

test('cancelar la edición en móvil conserva los datos y el formulario se adapta', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await login(page);
    await editInstitution(page);
    await page.getByLabel('Nombre institucional').fill('Edición cancelada');
    await page.getByLabel('Seleccionar logo', { exact: true }).setInputFiles(process.env.E2E_DATABASE + '.png');
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
    await page.evaluate(() => window.scrollTo(0, 0));
    await expect(page.getByRole('button', { name: 'Guardar institución' })).toBeInViewport();
    await page.screenshot({ path: 'storage/app/private/institucion-editor-movil.png' });
    await page.screenshot({ path: 'storage/app/private/institucion-movil.png', fullPage: true });
    for (const width of [320, 768]) {
        await page.setViewportSize({ width, height: 844 });
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
        await expect(page.getByRole('button', { name: 'Guardar institución' })).toBeInViewport();
    }
    await page.setViewportSize({ width: 390, height: 844 });
    const sections = page.getByRole('navigation', { name: 'Secciones de información institucional' });
    await sections.getByRole('link', { name: /Presentación/ }).click();
    await expect(page.getByLabel('Misión', { exact: true })).toBeInViewport();
    await expect(sections.getByRole('link', { name: /Presentación/ })).toHaveAttribute('aria-current', 'location');
    await page.getByRole('link', { name: 'Cancelar', exact: true }).click();
    await expect(page).toHaveURL(/\/institucion$/);
    await page.reload();
    await expect(page.locator('main')).not.toContainText('Edición cancelada');
});

test('un operador no puede abrir ni modificar la institución', async ({ page }) => {
    await login(page, 'operador');
    const csrf = await page.locator('meta[name=csrf-token]').getAttribute('content');
    const read = await page.goto('/institucion');
    expect(read.status()).toBe(403);
    const update = await page.request.put('/institucion/1', {
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        data: { codigo: 'NARA', nombre: 'No autorizado', version: 1 },
    });
    expect(update.status()).toBe(403);
});

test('formularios simultáneos exigen recargar antes de sobrescribir cambios', async ({ page, context }) => {
    await login(page);
    await editInstitution(page);
    const oldVersion = await page.locator('[name=version]').inputValue();
    const anotherTab = await context.newPage();
    await editInstitution(anotherTab);
    await anotherTab.getByLabel('Nombre institucional').fill('Cambio guardado desde otra pestaña');
    await anotherTab.getByRole('button', { name: 'Guardar institución' }).click();
    await expect(anotherTab).toHaveURL(/\/institucion$/);
    await page.getByLabel('Nombre institucional').fill('Cambio antiguo que debe bloquearse');
    await page.getByRole('button', { name: 'Guardar institución' }).click();
    await expect(page.getByRole('alert').first()).toContainText('Otra persona actualizó');
    await expect(page.locator('[name=version]')).toHaveValue(oldVersion);
    await page.getByRole('button', { name: 'Guardar institución' }).click();
    await expect(page.getByRole('alert').first()).toContainText('Otra persona actualizó');
    await anotherTab.reload();
    await expect(anotherTab.locator('main')).toContainText('Cambio guardado desde otra pestaña');
    await expect(anotherTab.locator('main')).not.toContainText('Cambio antiguo que debe bloquearse');
    await page.getByRole('link', { name: 'Recargar formulario' }).click();
    await expect(page.getByLabel('Nombre institucional')).toHaveValue('Cambio guardado desde otra pestaña');
    await expect(page.locator('[name=version]')).not.toHaveValue(oldVersion);
    await anotherTab.close();
});
