import { readFile } from 'node:fs/promises';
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
    await navigation.getByText('Catálogo maestro', { exact: true }).click();
    for (const [nombre, icono] of [
        ['Productos', 'package'],
        ['Categorías', 'tags'],
        ['Presentaciones', 'package-open'],
        ['Unidades de medida', 'ruler'],
    ]) {
        const iconoEnlace = navigation.getByRole('link', { name: nombre, exact: true }).locator(`svg.lucide-${icono}`);
        await expect(iconoEnlace).toBeVisible();
        await expect(iconoEnlace).toHaveAttribute('aria-hidden', 'true');
    }
    await navigation.getByRole('link', { name: 'Productos', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Productos', exact: true })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Nuevo producto' })).toBeVisible();
    for (const area of ['Categorías', 'Presentaciones', 'Unidades de medida']) {
        await sidebarToggle.click();
        const link = navigation.getByRole('link', { name: area, exact: true });
        await expect(link).toBeVisible();
        await link.click();
        await expect(page.getByRole('heading', { name: area, exact: true })).toBeVisible();
    }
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
    await expect(page.getByRole('heading', { name: 'Compras', exact: true })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Registrar compra' })).toBeVisible();
    await expect(page.getByRole('navigation', { name: 'Secciones de compras' }).getByRole('link', { name: 'Proveedores' })).toBeVisible();
    await page.goto('/almacen');
    await expect(page.getByRole('heading', { name: 'Almacén', exact: true })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Recibir compra' })).toBeVisible();
    await page.goto('/inventario');
    await expect(page.getByRole('heading', { name: 'Control de inventario' })).toBeVisible();
    await expect(page.getByRole('navigation', { name: 'Secciones de Control de inventario' }).getByRole('link', { name: 'Kardex' })).toBeVisible();
    await page.goto('/parametros/estilo-comercial/vista-previa/abastecimiento?tema=original');
    await page.getByRole('button', { name: 'Ver entradas', exact: true }).click();
    await expect(page.locator('#entry-expiration')).toHaveAttribute('required', '');
    await page.getByLabel('Producto recibido').selectOption({ label: 'Bolsa reutilizable' });
    await expect(page.locator('#entry-expiration')).not.toHaveAttribute('required', '');
    await expect(page.getByRole('button', { name: 'Registrar entrada', exact: true })).toBeDisabled();
    await page.getByRole('button', { name: 'Consultar detalle' }).nth(1).click();
    await expect(page.getByRole('heading', { name: /ENT-00411/ })).toBeVisible();

    await page.goto('/operacion-comercial');
    await page.getByRole('link', { name: 'Ir a Caja' }).click();
    await expect(page.getByRole('heading', { name: 'Caja', exact: true })).toBeVisible();
    await page.getByRole('link', { name: 'Punto de venta', exact: true }).click();
    await expect(page).toHaveURL(/\/operacion-comercial#pos$/);
    await expect(page.getByText('Abre una caja en esta sucursal para cobrar.')).toBeVisible();
    await page.goto('/parametros/estilo-comercial/vista-previa/operacion-comercial?tema=original#pos');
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
    await page.getByRole('combobox', { name: 'Módulo', exact: true }).selectOption({ label: 'Órdenes de compra' });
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

async function elegirCategoria(contenedor, etiqueta) {
    const buscador = contenedor.getByRole('combobox', { name: 'Categoría', exact: true });
    await buscador.focus();
    await buscador.fill(etiqueta.slice(0, 15));
    await contenedor.getByRole('listbox', { name: 'Categoría' }).getByRole('option', { name: etiqueta, exact: true }).click();
    await expect(buscador).toBeFocused();
    await expect(buscador).toHaveAttribute('aria-expanded', 'false');
    await expect(buscador).toHaveCSS('caret-color', 'rgba(0, 0, 0, 0)');
    await expect(buscador).toHaveCSS('cursor', 'pointer');
}

test('crear un producto con foto, filtrarlo, consultar su ficha y quitar la foto', async ({ page }) => {
    await login(page);
    await page.goto('/catalogo-categorias/nuevo');
    await page.getByLabel('Nombre', { exact: true }).fill('Categoría de la foto');
    await page.getByRole('button', { name: 'Guardar cambios' }).click();
    await expect(page.getByRole('heading', { name: 'Categorías', exact: true })).toBeVisible();

    await page.goto('/catalogo-productos');
    const header = page.locator('.product-module-header');
    const resumen = page.getByRole('region', { name: 'Resumen del catálogo' });
    const example = header.getByRole('button', { name: 'Ver ejemplo' });
    const nuevo = header.getByRole('link', { name: 'Nuevo producto' });
    await expect(header.getByText('Productos y presentaciones de Casa matriz.')).toBeVisible();
    const tarjetas = resumen.getByRole('link');
    await expect(tarjetas).toHaveCount(5);
    const primera = await tarjetas.first().boundingBox();
    const ultima = await tarjetas.last().boundingBox();
    const accion = await nuevo.boundingBox();
    expect(primera.y).toBeGreaterThan(accion.y + accion.height);
    expect(ultima.y).toBeCloseTo(primera.y, 0);

    const filtros = page.getByRole('form', { name: 'Filtros de productos' });
    await expect(filtros.getByRole('combobox', { name: 'Sucursal' })).toHaveCount(0);
    const selectorSuperior = page.getByRole('combobox', { name: 'Sucursal activa', exact: true });
    await expect(selectorSuperior.locator('option:checked')).toHaveText('Casa matriz');
    await expect(page.getByRole('navigation', { name: 'Filtros rápidos de productos' })).toBeVisible();
    await page.setViewportSize({ width: 390, height: 844 });
    const primeraMovil = await tarjetas.nth(0).boundingBox();
    const terceraMovil = await tarjetas.nth(2).boundingBox();
    expect(terceraMovil.x).toBeCloseTo(primeraMovil.x, 0);
    expect(terceraMovil.y).toBeGreaterThan(primeraMovil.y);
    await page.setViewportSize({ width: 1440, height: 1050 });

    await example.click();
    const guia = page.getByRole('dialog', { name: 'Ejemplo de registro' });
    await expect(guia).toBeVisible();
    const lata = guia.getByRole('img', { name: 'Lata roja de Coca-Cola' });
    await expect.poll(() => lata.evaluate(imagen => imagen.naturalWidth)).toBeGreaterThan(0);
    await expect(guia.getByText('5.00', { exact: true })).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(guia).toBeHidden();
    await expect(example).toBeFocused();

    await nuevo.click();
    const alta = page.getByRole('dialog', { name: 'Registrar producto' });
    await expect(alta).toBeVisible();
    await expect(page).toHaveURL(/\/catalogo-productos\/productos\/nuevo$/);
    expect(await alta.evaluate(dialogo => dialogo.matches(':modal'))).toBe(true);
    await alta.getByRole('link', { name: 'Cancelar', exact: true }).click();
    await expect(alta).toBeHidden();
    await expect(page).toHaveURL(/\/catalogo-productos$/);
    await nuevo.click();
    await expect(alta).toBeVisible();
    const form = alta.locator('.product-create-form');
    await expect(form.locator('label').first().locator('svg')).toBeVisible();
    const desktop = await form.evaluate(element => {
        const name = element.querySelector('#catalogo-nombre').getBoundingClientRect();
        const photo = element.querySelector('[data-product-photo]').getBoundingClientRect();
        return { nameRight: name.right, photoLeft: photo.left };
    });
    expect(desktop.photoLeft).toBeGreaterThan(desktop.nameRight);
    await page.setViewportSize({ width: 390, height: 844 });
    const mobile = await form.evaluate(element => {
        const fields = element.querySelector('.form-grid').getBoundingClientRect();
        const photo = element.querySelector('[data-product-photo]').getBoundingClientRect();
        return { fieldsBottom: fields.bottom, photoTop: photo.top, width: element.clientWidth, scroll: element.scrollWidth };
    });
    expect(mobile.photoTop).toBeGreaterThan(mobile.fieldsBottom);
    expect(mobile.scroll).toBeLessThanOrEqual(mobile.width);
    await expect(page.getByRole('combobox', { name: 'Unidad base', exact: true }))
        .toHaveAccessibleDescription(/Así se cuenta el stock/);
    await page.getByText('Ejemplo de costo por unidad', { exact: true }).click();
    await expect(page.getByText('Bs 120,00 por caja', { exact: true })).toBeVisible();
    await page.getByLabel('Nombre', { exact: true }).fill('Producto con foto');
    await alta.getByRole('button', { name: 'Ver ejemplo' }).click();
    await expect(guia).toBeVisible();
    await guia.getByRole('button', { name: 'Cerrar guía' }).click();
    await expect(guia).toBeHidden();
    await expect(alta).toBeVisible();
    await expect(alta.getByLabel('Nombre', { exact: true })).toHaveValue('Producto con foto');
    await form.evaluate(elemento => { elemento.noValidate = true; });
    await alta.getByRole('button', { name: 'Guardar producto', exact: true }).click();
    await expect(alta.getByRole('alert')).toContainText('Revisa los campos marcados');
    await expect(alta.getByLabel('Nombre', { exact: true })).toHaveValue('Producto con foto');
    await elegirCategoria(alta, 'Categoría de la foto');
    const selectorCategoria = alta.getByRole('combobox', { name: 'Categoría', exact: true });
    await selectorCategoria.press('ArrowDown');
    await expect(selectorCategoria).toHaveAttribute('aria-expanded', 'true');
    await expect(selectorCategoria).not.toHaveCSS('caret-color', 'rgba(0, 0, 0, 0)');
    await selectorCategoria.press('Escape');
    await selectorCategoria.press('Tab');
    await expect(alta.getByRole('combobox', { name: 'Proveedor preferente', exact: true })).toBeFocused();

    await alta.getByLabel('Precio de compra (Bs)', { exact: true }).fill('5.00');
    await alta.getByLabel('Precio de venta (Bs)', { exact: true }).fill('4.99');
    await alta.getByRole('button', { name: 'Guardar producto', exact: true }).click();
    await expect(alta.getByText('El precio de venta debe ser igual o mayor al costo referencial.', { exact: true })).toBeVisible();
    await expect(alta.getByLabel('Precio de compra (Bs)', { exact: true })).toHaveValue('5.00');
    await alta.getByLabel('Precio de venta (Bs)', { exact: true }).fill('5.00');
    const lote = alta.getByRole('switch', { name: 'Exigir lote', exact: true });
    await expect(lote).not.toBeChecked();
    await lote.focus();
    await expect(lote).toBeFocused();
    await lote.press('Space');
    await expect(lote).toBeChecked();
    await lote.press('Space');
    await expect(lote).not.toBeChecked();
    await alta.getByRole('switch', { name: 'Exigir vencimiento y lote' }).click();
    await alta.getByRole('switch', { name: 'Marcar para catálogo web' }).click();

    const imageData = await page.evaluate(() => {
        const canvas = document.createElement('canvas');
        canvas.width = 180;
        canvas.height = 120;
        const context = canvas.getContext('2d');
        context.fillStyle = '#176d60';
        context.fillRect(0, 0, canvas.width, canvas.height);
        return canvas.toDataURL('image/png').split(',')[1];
    });
    const fileChooser = page.waitForEvent('filechooser');
    await form.getByText('Cargar foto', { exact: true }).click();
    await (await fileChooser).setFiles({
        name: 'producto.png', mimeType: 'image/png', buffer: Buffer.from(imageData, 'base64'),
    });
    await expect(page.getByRole('img', { name: 'Vista previa de la foto del producto' })).toBeVisible();
    await page.getByRole('button', { name: 'Guardar producto' }).click();
    const product = page.getByRole('row').filter({ hasText: 'Producto con foto' });
    await expect(product.locator('img')).toBeVisible();

    const matriz = await selectorSuperior.inputValue();
    const otraSucursal = await selectorSuperior.locator('option:not(:checked):not([disabled])').first().getAttribute('value');
    await selectorSuperior.selectOption(otraSucursal);
    await expect(header.getByText('Productos y presentaciones de Casa matriz.')).toBeHidden();
    await expect(page).toHaveURL(/\/catalogo-productos$/);
    await expect(product).toHaveCount(0);
    await selectorSuperior.selectOption(matriz);
    await expect(header.getByText('Productos y presentaciones de Casa matriz.')).toBeVisible();
    await expect(product).toBeVisible();

    await expect(page.getByRole('region', { name: 'Resumen del catálogo' })).toBeVisible();
    await page.getByLabel('Buscar', { exact: true }).fill('Producto con foto');
    await page.getByRole('combobox', { name: 'Estado', exact: true }).selectOption('activo');
    await elegirCategoria(page.getByRole('form', { name: 'Filtros de productos' }), 'Categoría de la foto');
    await page.getByRole('combobox', { name: 'Foto', exact: true }).selectOption('con');
    await page.getByRole('button', { name: 'Filtrar', exact: true }).click();
    await expect(product).toBeVisible();
    await expect(page.getByText('Mostrando 1–1 de 1 producto', { exact: true })).toBeVisible();
    for (const nombre of ['Ver ficha', 'Presentaciones', 'Editar', 'Historial de precios']) {
        await expect(product.getByRole('link', { name: nombre, exact: true })).toBeVisible();
    }
    await expect(product.getByRole('button', { name: 'Desactivar', exact: true })).toBeVisible();
    await product.getByRole('link', { name: 'Ver ficha', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Producto con foto' })).toBeVisible();
    const photo = page.getByRole('img', { name: 'Foto de Producto con foto' });
    await expect(photo).toBeVisible();
    await expect.poll(() => photo.evaluate(img => img.naturalWidth)).toBeGreaterThan(0);
    const identificacion = page.getByRole('complementary', { name: 'Foto e identificación' });
    const datos = page.getByRole('region', { name: 'Datos del producto' });
    await expect(datos.getByText('Precio de venta', { exact: true })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Inventario en Casa matriz' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Presentaciones (0)' })).toBeVisible();
    const identificacionMovil = await identificacion.boundingBox();
    expect((await datos.boundingBox()).y).toBeGreaterThan(identificacionMovil.y + identificacionMovil.height);

    await page.setViewportSize({ width: 1440, height: 1050 });
    const identificacionEscritorio = await identificacion.boundingBox();
    const datosEscritorio = await datos.boundingBox();
    expect(datosEscritorio.x).toBeGreaterThan(identificacionEscritorio.x + identificacionEscritorio.width);
    expect(datosEscritorio.y).toBeCloseTo(identificacionEscritorio.y, 0);
    await page.getByRole('link', { name: 'Historial de precios', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Historial de precios' })).toBeVisible();
    await expect(page.getByRole('table').getByText('Alta', { exact: true })).toBeVisible();
    await page.getByRole('link', { name: 'Volver a la ficha' }).click();

    await page.getByRole('link', { name: 'Volver a Productos' }).click();
    await expect(page.getByRole('combobox', { name: 'Foto', exact: true })).toHaveValue('con');
    await expect(page.getByRole('combobox', { name: 'Estado', exact: true })).toHaveValue('activo');
    await expect(page.getByLabel('Buscar', { exact: true })).toHaveValue('Producto con foto');
    await product.getByRole('link', { name: 'Producto con foto', exact: true }).click();
    await page.getByRole('link', { name: 'Cambiar foto', exact: true }).click();
    await expect(page).toHaveURL(/\/editar#foto-producto$/);
    await expect(page.getByRole('img', { name: 'Vista previa de la foto del producto' })).toBeVisible();
    await expect(page.getByRole('switch', { name: 'Exigir lote', exact: true })).toBeChecked();
    await expect(page.getByRole('switch', { name: 'Exigir vencimiento y lote' })).toBeChecked();
    await expect(page.getByRole('switch', { name: 'Marcar para catálogo web' })).toBeChecked();
    await page.getByLabel('Quitar foto actual').check();
    await expect(page.getByText('Sin foto', { exact: true })).toBeVisible();
    await page.getByRole('button', { name: 'Guardar producto' }).click();
    await expect(product).toBeVisible();
    await expect(product.locator('img')).toHaveCount(0);
    await page.getByRole('link', { name: /Sin foto registrada/ }).click();
    await expect(page.getByRole('combobox', { name: 'Foto', exact: true })).toHaveValue('sin');
    await expect(product).toBeVisible();
    await product.getByRole('button', { name: 'Desactivar', exact: true }).click();
    await page.getByRole('dialog', { name: '¿Desactivar este registro?' })
        .getByRole('button', { name: 'Desactivar', exact: true }).click();
    await expect(product.getByRole('button', { name: 'Activar', exact: true })).toBeVisible();
});

test('escanear la unidad y el pack agrega renglones distintos al carrito de caja', async ({ page }) => {
    await login(page);
    await page.goto('/catalogo-categorias/nuevo');
    await page.getByLabel('Nombre', { exact: true }).fill('Bebidas para caja');
    await page.getByRole('button', { name: 'Guardar cambios' }).click();
    await expect(page.getByRole('heading', { name: 'Categorías', exact: true })).toBeVisible();

    await page.goto('/catalogo-productos/productos/nuevo');
    const alta = page.getByRole('dialog', { name: 'Registrar producto' });
    await expect(alta).toBeVisible();
    await alta.getByLabel('Nombre', { exact: true }).fill('Refresco 355 ml');
    await alta.getByLabel('Código de barras de la unidad base').fill('000355');
    await elegirCategoria(alta, 'Bebidas para caja');
    await alta.getByLabel('Precio de compra (Bs)').fill('4.00');
    await page.getByLabel('Precio de venta (Bs)').fill('5.50');
    await page.getByRole('button', { name: 'Guardar producto' }).click();

    const product = page.getByRole('row').filter({ hasText: 'Refresco 355 ml' });
    await product.getByRole('link', { name: 'Presentaciones' }).click();
    await expect(page.getByRole('region', { name: 'Resumen de presentaciones' }).getByRole('link')).toHaveCount(3);
    await page.setViewportSize({ width: 390, height: 840 });
    await page.getByRole('link', { name: 'Nueva presentación' }).click();
    const empaque = page.getByRole('dialog', { name: 'Nueva presentación' });
    await expect(empaque).toBeVisible();
    await expect(empaque.getByLabel('Nombre de la presentación')).toBeFocused();
    const ancho = await empaque.boundingBox();
    expect(ancho.x + ancho.width).toBeLessThan(390);
    const modo = empaque.getByLabel('Forma de calcular el precio');
    const guardar = empaque.getByRole('button', { name: 'Guardar presentación' });
    await empaque.getByLabel('Nombre de la presentación').fill('Pack de 6');
    await empaque.getByLabel('Unidades base por presentación').fill('6');
    await empaque.getByLabel('Código de barras del empaque').fill('000355-P6');
    const estimado = empaque.locator('[data-presentation-preview]');
    await expect(estimado).toContainText('6 × unidad');
    await modo.selectOption('volumen');
    await expect(empaque.getByLabel('Cantidad mínima de presentaciones')).toBeEditable();
    await expect(empaque.getByLabel('Precio independiente (Bs)')).toBeDisabled();
    await empaque.getByLabel('Cantidad mínima de presentaciones').fill('3');
    await empaque.getByLabel('Descuento (%)').fill('10');
    await expect(estimado).toContainText(/Desde 3 presentaciones: Bs 29[,.]70/);
    await modo.selectOption('independiente');
    await expect(empaque.getByLabel('Descuento (%)')).toBeDisabled();
    await empaque.getByLabel('Precio independiente (Bs)').fill('23.99');
    await guardar.click();
    await expect(empaque.getByLabel('Precio independiente (Bs)')).toHaveAttribute('aria-invalid', 'true');
    await expect(empaque.locator('#presentacion-precio-error')).toContainText('debe cubrir el costo referencial');
    await modo.selectOption('automatico');
    await guardar.click();
    const filaEmpaque = page.getByRole('row').filter({ hasText: '000355-P6' });
    await expect(filaEmpaque).toContainText('Según precio base');
    await page.setViewportSize({ width: 1440, height: 1050 });
    const filtrosPresentaciones = page.getByRole('form', { name: 'Filtros de presentaciones' });
    await filtrosPresentaciones.getByLabel('Tipo de precio').selectOption('automatico');
    await filtrosPresentaciones.getByRole('button', { name: 'Filtrar', exact: true }).click();
    await filaEmpaque.getByRole('link', { name: 'Editar', exact: true }).click();
    const edicionEmpaque = page.getByRole('dialog', { name: 'Editar presentación' });
    await expect(edicionEmpaque.getByLabel('Producto', { exact: true })).toHaveAttribute('readonly', '');
    await page.keyboard.press('Escape');
    await expect(page).toHaveURL(/\/catalogo-presentaciones\?.*modo=automatico/);

    await page.goto('/operacion-comercial#pos');
    const code = page.getByRole('textbox', { name: 'Código de barras' });
    const cart = page.locator('#posCartBody');
    for (const value of ['000355', '000355-P6', '000355-P6']) {
        await code.fill(value);
        await code.press('Enter');
        await expect(page.locator('#posScanStatus')).toContainText('Agregado: Refresco 355 ml');
    }
    await expect(cart.getByRole('row')).toHaveCount(2);
    await expect(cart.getByRole('row').filter({ hasText: 'Pack de 6 · 6 unidad' }).getByRole('spinbutton')).toHaveValue('2');
    await expect(page.locator('#posTotal')).toHaveText('Bs 71.50');
    await code.fill('355');
    await code.press('Enter');
    await expect(page.locator('#posScanStatus')).toHaveText('Código sin presentación activa.');
    await expect(cart.getByRole('row')).toHaveCount(2);
});

test('cobrar un paquete y recuperar la venta sin duplicarla después de perder la respuesta', async ({ page }) => {
    await page.goto('/login');
    await page.getByLabel('Usuario', { exact: true }).fill('revisor');
    await page.getByLabel('Contraseña', { exact: true }).fill(process.env.E2E_PASSWORD);
    await page.getByRole('button', { name: /Ingresar al sistema/ }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await page.goto('/caja');
    await page.getByLabel('Turno').selectOption({ label: 'Turno de prueba POS (08:00–17:00)' });
    await page.getByLabel('Terminal').selectOption({ label: 'Terminal administrativa 1' });
    await page.getByLabel('Monto inicial (Bs)').fill('50');
    await page.getByRole('button', { name: 'Abrir caja' }).click();
    await expect(page.getByRole('heading', { name: /Sesión #/ })).toBeVisible();
    await page.getByRole('link', { name: 'Punto de venta', exact: true }).click();

    await page.getByRole('searchbox', { name: 'Buscar por nombre' }).fill('Paquete prueba de cobro');
    await page.getByRole('button', { name: 'Buscar productos' }).click();
    const opcion = page.getByRole('button', { name: /Mercadería prueba cobro · Paquete prueba de cobro · Vendible 2/ });
    await opcion.click();
    const carrito = page.locator('#posCartBody');
    await expect(carrito.getByRole('row')).toContainText('Paquete prueba de cobro');
    const botonTotal = page.getByRole('button', { name: 'Confirmar total' });
    const botonCobrar = page.getByRole('button', { name: 'Cobrar / Registrar venta' });
    await expect(botonCobrar).toBeDisabled();
    await carrito.getByRole('spinbutton').fill('3');
    await botonTotal.click();
    await expect(page.locator('[data-pos-estado]')).toContainText('Existencia vendible insuficiente');
    await expect(botonCobrar).toBeDisabled();
    await expect(carrito.getByRole('spinbutton')).toHaveValue('3');

    await carrito.getByRole('spinbutton').fill('1');
    await botonTotal.click();
    await expect(page.locator('[data-pos-cotizacion]')).toContainText('Bs 33.00');
    await page.getByLabel('Forma de pago').selectOption({ label: 'Efectivo' });
    await page.getByLabel('Monto recibido (Bs)').fill('40');
    const ventas = /\/operacion-comercial\/pos\/ventas$/;
    let enviada;
    await page.route(ventas, async route => {
        enviada = route.request().postDataJSON();
        expect((await route.fetch()).ok()).toBe(true);
        await route.abort();
    }, { times: 1 });

    await botonCobrar.click();
    await expect(page.getByRole('button', { name: 'Reintentar cobro' })).toBeEnabled();
    await page.reload();
    await expect(carrito.getByRole('row')).toContainText('Paquete prueba de cobro');
    const reenviada = page.waitForRequest(ventas);
    await page.getByRole('button', { name: 'Reintentar cobro' }).click();
    expect((await reenviada).postDataJSON()).toEqual(enviada);
    await expect(page.locator('[data-pos-ticket]')).toContainText(/POS-\d+ · Bs 33\.00 · Cambio Bs 7\.00/);
    await expect(carrito.getByRole('row')).toHaveCount(0);
    await page.getByRole('link', { name: 'Ver comprobante' }).click();
    await expect(page.getByRole('heading', { name: 'Comprobante interno' })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Imprimir comprobante' })).toBeVisible();

    await page.goto('/pedidos/crear');
    const recojo = page.getByLabel('Recojo programado');
    const minimoRecojo = await recojo.getAttribute('min');
    await recojo.fill(new Date(Date.parse(minimoRecojo + 'Z') + 1800000).toISOString().slice(0, 16));
    await page.getByRole('combobox', { name: 'Producto', exact: true }).selectOption({ label: 'Mercadería prueba cobro · unidad' });
    await page.getByRole('button', { name: 'Agregar producto' }).click();
    await expect(page.getByRole('combobox', { name: 'Producto', exact: true })).toHaveCount(2);
    await page.getByRole('button', { name: 'Quitar', exact: true }).last().click();
    await page.getByRole('button', { name: 'Guardar pedido' }).click();
    await expect(page).toHaveURL(/\/pedidos\/\d+$/);
    await page.getByRole('button', { name: 'Confirmar reserva' }).click();
    await expect(page.getByRole('button', { name: 'Marcar listo' })).toBeVisible();
    await page.getByRole('button', { name: 'Cancelar pedido y liberar reserva' }).click();
    await expect(page.getByRole('main').getByText(/Cliente de mostrador.*Cancelado/)).toBeVisible();

    await page.goto('/caja');
    const movimientos = page.getByRole('region', { name: 'Tabla de movimientos de caja' });
    await expect(movimientos.getByRole('row').filter({ hasText: /Venta/ })).toHaveCount(1);
    await expect(movimientos.getByRole('row').filter({ hasText: /Venta/ })).toContainText('Bs 33,00');
    await page.getByLabel('Efectivo contado (Bs)').fill('83');
    await page.getByRole('button', { name: 'Cerrar caja' }).click();
    await expect(page.getByText('Efectivo esperado', { exact: true })).toBeVisible();
    await expect(page.getByText('Cerrada', { exact: true })).toBeVisible();
});

test('revisar, importar y exportar productos con las columnas elegidas', async ({ page }) => {
    await login(page);
    await page.goto('/catalogo-categorias/nuevo');
    await page.getByLabel('Nombre', { exact: true }).fill('Categoría para CSV');
    await page.getByRole('button', { name: 'Guardar cambios' }).click();
    await expect(page.getByRole('heading', { name: 'Categorías', exact: true })).toBeVisible();

    await page.goto('/catalogo-productos');
    await page.getByRole('link', { name: 'Importar', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Importar productos' })).toBeVisible();
    await page.getByText('Plantillas y valores del catálogo', { exact: true }).click();
    const categoria = await page.getByRole('listitem').filter({ hasText: 'Categoría para CSV' }).locator('code').textContent();
    const enviarCsv = async (text) => {
        await page.getByLabel('Archivo CSV').setInputFiles({ name: 'productos.csv', mimeType: 'text/csv', buffer: Buffer.from(text) });
        await page.getByRole('button', { name: 'Revisar archivo' }).click();
    };
    await enviarCsv('codigo_barras;nombre;id_categoria;unidad_base;precio_venta;precio_compra\n'
        + `00880;Café de importación;${categoria};unidad;9,50;6,00\n`);
    await expect(page.getByRole('region', { name: 'Muestra del archivo' })).toContainText('Café de importación');
    await page.getByRole('button', { name: 'Confirmar importación' }).click();
    const fila = page.getByRole('row').filter({ hasText: 'Café de importación' });
    await expect(fila.getByText('00880')).toBeVisible();

    await page.getByRole('link', { name: 'Importar', exact: true }).click();
    await page.getByLabel('Modo de importación').selectOption('actualizar');
    await page.getByLabel('Separador').selectOption('coma');
    await enviarCsv('codigo_barras,precio_venta\n00880,10.50\n');
    await expect(page.getByRole('region', { name: 'Muestra del archivo' })).toContainText('10.50');
    await page.getByRole('button', { name: 'Confirmar importación' }).click();
    await expect(fila.getByText('Bs 10.50')).toBeVisible();

    await page.getByLabel('Buscar', { exact: true }).fill('00880');
    await page.getByRole('button', { name: 'Filtrar', exact: true }).click();
    await page.getByRole('link', { name: 'Exportar', exact: true }).click();
    await expect(page.getByLabel('Productos a exportar')).toHaveValue('filtrados');
    for (const checkbox of await page.locator('input[name="columnas[]"]').all()) {
        const campo = await checkbox.getAttribute('value');
        await checkbox.setChecked(['codigo_barras', 'precio_venta'].includes(campo));
    }
    const descarga = page.waitForEvent('download');
    await page.getByRole('button', { name: 'Descargar CSV' }).click();
    const csv = await readFile(await (await descarga).path(), 'utf8');
    expect(csv.replace(/^\uFEFF/, '').trim().split(/\r?\n/)).toEqual(['codigo_barras;precio_venta', '00880;10.5']);
});

test('Categorías administra sus modales y su CSV de forma independiente', async ({ page }) => {
    await login(page);
    await page.goto('/catalogo-categorias');
    await expect(page.getByRole('region', { name: 'Resumen de categorías' })).toBeVisible();
    await page.getByRole('link', { name: 'Nueva categoría', exact: true }).click();
    const alta = page.getByRole('dialog', { name: 'Nueva categoría', exact: true });
    await expect(alta).toBeVisible();
    expect(await alta.evaluate(dialogo => dialogo.matches(':modal'))).toBe(true);
    const nombre = alta.getByLabel('Nombre', { exact: true });
    await expect(nombre).toBeFocused();
    const margen = await nombre.evaluate(input => input.getBoundingClientRect().left - input.closest('dialog').getBoundingClientRect().left);
    expect(margen).toBeGreaterThan(12);

    await page.setViewportSize({ width: 390, height: 780 });
    const modalMovil = await alta.boundingBox();
    expect(modalMovil.x).toBeGreaterThan(0);
    expect(modalMovil.x + modalMovil.width).toBeLessThan(390);
    const [cancelar, guardar] = await alta.locator('.category-form-actions .button').evaluateAll(
        botones => botones.map(boton => boton.getBoundingClientRect().toJSON()),
    );
    expect(cancelar.width).toBeCloseTo(guardar.width, 0);
    expect(cancelar.y).toBeCloseTo(guardar.y, 0);
    await page.setViewportSize({ width: 1440, height: 1050 });

    await nombre.fill('Categoría modal');
    await alta.getByRole('button', { name: 'Guardar cambios' }).click();
    const fila = page.getByRole('row').filter({ hasText: 'Categoría modal' });
    await fila.getByRole('link', { name: 'Editar', exact: true }).click();
    const edicion = page.getByRole('dialog', { name: 'Editar categoría' });
    await expect(edicion).toBeVisible();
    await expect(edicion.getByLabel('Nombre', { exact: true })).toHaveValue('Categoría modal');
    await page.keyboard.press('Escape');
    await expect(page).toHaveURL(/\/catalogo-categorias$/);

    await page.getByRole('link', { name: 'Nueva categoría', exact: true }).click();
    await nombre.fill('Categoría modal');
    await alta.getByRole('button', { name: 'Guardar cambios' }).click();
    await expect(alta.getByRole('alert')).toContainText('Revisa los campos marcados');
    await expect(nombre).toHaveAttribute('aria-invalid', 'true');
    await expect(alta.getByText('Ya existe una categoría con ese nombre.')).toBeVisible();
    await alta.getByRole('link', { name: 'Cancelar' }).click();

    await page.getByRole('link', { name: 'Importar', exact: true }).click();
    await page.getByLabel('Archivo CSV').setInputFiles({
        name: 'categorias.csv', mimeType: 'text/csv', buffer: Buffer.from('nombre;descripcion\nCategoría del archivo;Catálogo institucional\n'),
    });
    await page.getByRole('button', { name: 'Revisar archivo' }).click();
    await expect(page.getByRole('region', { name: 'Muestra del archivo' })).toContainText('Categoría del archivo');
    await page.getByRole('button', { name: 'Confirmar importación' }).click();
    await expect(page.getByRole('row').filter({ hasText: 'Categoría del archivo' })).toBeVisible();
    await page.getByRole('form', { name: 'Filtros de categorías' }).getByLabel('Buscar').fill('Categoría del archivo');
    await page.getByRole('button', { name: 'Filtrar', exact: true }).click();
    await page.getByRole('link', { name: 'Exportar', exact: true }).click();
    const descarga = page.waitForEvent('download');
    await page.getByRole('button', { name: 'Descargar CSV' }).click();
    const archivo = await descarga;
    expect(archivo.suggestedFilename()).toContain('categorias-');
    const contenido = await readFile(await archivo.path(), 'utf8');
    expect(contenido).toContain('id_categoria;nombre;descripcion;activo');
    expect(contenido).toContain('Categoría del archivo');
    expect(contenido).not.toContain('Categoría modal');
});
