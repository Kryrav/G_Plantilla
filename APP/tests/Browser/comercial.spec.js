import { test, expect } from '@playwright/test';

async function login(page) {
    await page.goto('/login');
    await page.getByLabel('Usuario', { exact: true }).fill('admin');
    await page.getByLabel('Contraseña', { exact: true }).fill(process.env.E2E_PASSWORD);
    await page.getByRole('button', { name: /Ingresar al sistema/ }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
}

test('navegación móvil, filtros de catálogo, recepción de muestra y carrito local', async ({ page }) => {
    await login(page);
    await page.setViewportSize({ width: 390, height: 840 });
    const sidebarToggle = page.getByRole('button', { name: 'Abrir menú' });
    await sidebarToggle.click();
    await expect(page.getByRole('button', { name: 'Cerrar menú' })).toHaveAttribute('aria-expanded', 'true');
    await page.keyboard.press('Escape');
    await expect(sidebarToggle).toBeFocused();
    await sidebarToggle.click();
    const navigation = page.getByRole('navigation', { name: 'Menú principal' });
    await navigation.getByText('Inventario', { exact: true }).click();
    await navigation.getByRole('link', { name: 'Catálogo de productos' }).click();
    await expect(page.getByRole('heading', { name: 'Catálogo de productos' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Nuevo producto' })).toBeVisible();
    await page.goto('/parametros/estilo-comercial/vista-previa/catalogo-productos?tema=original');
    await expect(page.getByText('Vista previa · Datos de ejemplo')).toBeVisible();
    const tabs = page.getByRole('tablist', { name: 'Secciones del catálogo' });
    await tabs.getByRole('tab', { name: 'Categorías y unidades' }).press('ArrowRight');
    await expect(tabs.getByRole('tab', { name: 'Proveedores' })).toBeFocused();
    await page.locator('#tab-proveedores').getByLabel('Buscar', { exact: true }).fill('lacteos');
    await expect(page.getByRole('row', { name: /Lácteos del Valle/ })).toBeVisible();
    await expect(page.getByRole('row', { name: /Alicorp Mayorista/ })).toBeHidden();
    const table = page.locator('#tab-proveedores .catalog-table-wrap');
    expect(await table.evaluate(el => el.scrollWidth > el.clientWidth)).toBe(true);

    await page.goto('/abastecimiento');
    await expect(page.getByRole('heading', { name: 'Abastecimiento', exact: true })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Registrar compra' })).toBeVisible();
    await page.goto('/parametros/estilo-comercial/vista-previa/abastecimiento?tema=original');
    await page.getByRole('button', { name: 'Ver entradas', exact: true }).click();
    await expect(page.locator('#entry-expiration')).toHaveAttribute('required', '');
    await page.getByLabel('Producto recibido').selectOption({ label: 'Bolsa reutilizable' });
    await expect(page.locator('#entry-expiration')).not.toHaveAttribute('required', '');
    await expect(page.getByRole('button', { name: 'Registrar entrada', exact: true })).toBeDisabled();
    await page.getByRole('button', { name: 'Consultar detalle' }).nth(1).click();
    await expect(page.getByRole('heading', { name: /ENT-00411/ })).toBeVisible();

    await page.goto('/operacion-comercial');
    await page.getByRole('tab', { name: 'Punto de venta (POS)' }).click();
    await page.locator('#posClear').click();
    await page.locator('#posCatalog').getByRole('button', { name: 'Agregar' }).first().click();
    await expect(page.locator('#posCartBody tr')).toHaveCount(1);
    await expect(page.locator('#posTotal')).not.toHaveText('Bs 0.00');
    await expect(page.getByRole('button', { name: 'Cobrar / Registrar venta' })).toBeDisabled();
});

test('comparar los estilos, guardar por institución y regresar al diseño original', async ({ page }) => {
    await login(page);
    await page.goto('/parametros');
    await page.getByRole('button', { name: 'Ver vista previa' }).click();
    const preview = page.frameLocator('iframe[data-commercial-preview-frame]');
    const module = preview.locator('[data-commercial-theme]');
    await expect(module).toHaveAttribute('data-commercial-theme', 'original');
    await expect(module.locator('.catalog-tab.is-active')).toHaveCSS('background-color', 'rgb(23, 107, 80)');
    await page.getByRole('radio', { name: /Identidad NaraServices/ }).check();
    await expect(module).toHaveAttribute('data-commercial-theme', 'naraservices');
    await expect(module.locator('.catalog-tab.is-active')).toHaveCSS('background-color', 'rgb(19, 124, 116)');

    const comparison = page.getByRole('checkbox', { name: 'Comparar ambos estilos' });
    await comparison.check();
    const nara = page.frameLocator('iframe[data-commercial-compare-frame]');
    await expect(module).toHaveAttribute('data-commercial-theme', 'original');
    await expect(nara.locator('[data-commercial-theme]')).toHaveAttribute('data-commercial-theme', 'naraservices');
    await expect(module.locator('.catalog-kpi-icon.warm')).toHaveCSS('border-color', 'rgb(244, 163, 64)');
    await expect(module.locator('.pill-status.off').first()).toHaveCSS('background-color', 'rgb(238, 242, 237)');
    await expect(preview.locator('.catalog-tab.is-active')).toHaveCSS('background-color', 'rgb(23, 107, 80)');
    await expect(nara.locator('.catalog-tab.is-active')).toHaveCSS('background-color', 'rgb(19, 124, 116)');
    await preview.getByRole('tab', { name: 'Stock y kardex' }).click();
    await nara.getByRole('tab', { name: 'Stock y kardex' }).click();
    await expect(preview.locator('.catalog-note-icon')).toHaveCSS('background-color', 'rgb(244, 163, 64)');
    await page.locator('[data-commercial-preview-grid]').screenshot({ path: 'storage/app/private/comparacion-paletas-comerciales.png' });

    await page.getByLabel('Ancho').selectOption('mobile');
    await expect(page.locator('[data-commercial-preview-frame]')).toHaveAttribute('data-width', 'mobile');
    await expect(page.locator('[data-commercial-compare-frame]')).toHaveAttribute('data-width', 'mobile');
    await page.getByRole('combobox', { name: 'Módulo', exact: true }).selectOption({ label: 'Abastecimiento' });
    await expect(preview.getByRole('heading', { name: 'Compras y entradas de inventario' })).toBeVisible();
    await expect(nara.getByRole('heading', { name: 'Compras y entradas de inventario' })).toBeVisible();
    await comparison.uncheck();
    await expect(page.locator('[data-commercial-compare-sample]')).toBeHidden();
    await expect(module).toHaveAttribute('data-commercial-theme', 'naraservices');
    await page.getByRole('button', { name: 'Guardar estilo' }).click();
    await expect(page.getByRole('radio', { name: /Identidad NaraServices/ })).toBeChecked();
    await page.goto('/operacion-comercial');
    await expect(page.locator('[data-commercial-theme]')).toHaveAttribute('data-commercial-theme', 'naraservices');
    await page.goto('/parametros');
    await page.getByRole('radio', { name: /Original/ }).check();
    await page.getByRole('button', { name: 'Guardar estilo' }).click();
    await page.goto('/catalogo-productos');
    await expect(page.locator('[data-commercial-theme]')).toHaveAttribute('data-commercial-theme', 'original');
});
