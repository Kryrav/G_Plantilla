import { test, expect } from '@playwright/test';

async function login(page, username = 'admin') {
    await page.goto('/login');
    await page.getByLabel('Usuario', { exact: true }).fill(username);
    await page.getByLabel('Contraseña', { exact: true }).fill(process.env.E2E_PASSWORD);
    await page.getByRole('button', { name: /Ingresar al sistema/ }).click();
    await expect(page).toHaveURL(username === 'inicial' ? /\/perfil$/ : /\/dashboard$/);
    await page.waitForFunction(() => Boolean(window.appNotifications));
}

test('portada, dashboard, cambio de sucursal y navegación administrativa', async ({ page }) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto('/');
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Tu organización');
    await page.screenshot({ path: 'storage/app/private/portada.png', fullPage: true });
    await login(page);
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Todo empieza');
    await page.screenshot({ path: 'storage/app/private/dashboard.png', fullPage: true });
    // El selector redirige después de guardar: esperar esa navegación antes de abrir otro módulo.
    await Promise.all([
        page.waitForEvent('load'),
        page.getByLabel('Sucursal activa').selectOption({ label: 'Sucursal Norte' }),
    ]);
    await expect(page.getByLabel('Sucursal activa')).toHaveValue('2');
    await expect(page.locator('[wire\\:loading]')).not.toBeVisible();
    await expect(page.locator('.app-toast')).toContainText('Sucursal activa actualizada.');
    for (const route of ['institucion', 'sucursales', 'terminales', 'contactos', 'usuarios', 'roles', 'modulos', 'menu', 'parametros', 'gestiones', 'sesiones', 'auditoria', 'accesos', 'autorizaciones']) {
        const response = await page.goto('/' + route);
        expect(response.status(), route).toBe(200);
        await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    }
    expect(errors).toEqual([]);
});

test('operador ve solo su sucursal y no puede abrir seguridad', async ({ page }) => {
    await login(page, 'operador');
    await expect(page.getByRole('navigation')).not.toContainText('Roles y permisos');
    await page.goto('/sucursales');
    await expect(page.locator('main')).toContainText('Sucursal Norte');
    await expect(page.locator('main')).not.toContainText('Casa matriz');
    const response = await page.goto('/usuarios');
    expect(response.status()).toBe(403);
});

test('primer acceso obliga a cambiar la contraseña', async ({ page }) => {
    await login(page, 'inicial');
    await expect(page.getByRole('alert').or(page.getByRole('status'))).toContainText('cambiar');
    await page.getByLabel('Contraseña actual', { exact: true }).fill(process.env.E2E_PASSWORD);
    await page.getByLabel('Nueva contraseña', { exact: true }).fill(process.env.E2E_PASSWORD + 'Cambio1');
    await page.getByLabel('Confirmar nueva contraseña', { exact: true }).fill(process.env.E2E_PASSWORD + 'Cambio1');
    await page.getByRole('button', { name: 'Actualizar contraseña' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
});

test('dashboard móvil y menú desplegable sin desbordamiento horizontal', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await login(page);
    await page.getByRole('button', { name: 'Abrir menú' }).click();
    await expect(page.locator('#sidebar')).toHaveClass(/is-open/);
    await expect(page.getByRole('navigation')).toBeVisible();
    await page.getByRole('navigation').getByRole('link', { name: 'Sucursales', exact: true }).click();
    await expect(page).toHaveURL(/\/sucursales$/);
    await page.goto('/dashboard');
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
    await page.screenshot({ path: 'storage/app/private/dashboard-movil.png', fullPage: true });
});
