import { test, expect } from '@playwright/test';

async function login(page, username = 'admin') {
    await page.goto('/login');
    await page.getByLabel('Usuario', { exact: true }).fill(username);
    await page.getByLabel('Contraseña', { exact: true }).fill(process.env.E2E_PASSWORD);
    await page.getByRole('button', { name: /Ingresar al sistema/ }).click();
    await expect(page).toHaveURL(username === 'inicial' ? /\/perfil$/ : /\/dashboard$/);
    await page.waitForFunction(() => Boolean(window.appNotifications));
}

test('alta de usuario conserva asignaciones tras un error y muestra Pendiente al guardar', async ({ page }) => {
    await login(page);
    await page.goto('/usuarios');
    await page.getByRole('link', { name: 'Nuevo usuario' }).click();
    await page.getByLabel('Nombre', { exact: true }).fill('Cuenta');
    await page.getByLabel('Apellido', { exact: true }).fill('Pendiente');
    await page.getByLabel('Nombre de usuario').fill('cuenta_pendiente');
    await page.getByLabel('Correo', { exact: true }).fill('cuenta_pendiente@example.test');
    await page.getByLabel('Contraseña inicial').fill(process.env.E2E_PASSWORD);
    await page.getByLabel('Rol', { exact: true }).selectOption({ label: 'Usuario' });
    await page.getByLabel('Estado', { exact: true }).selectOption('2');
    await page.getByRole('checkbox', { name: 'Casa matriz', exact: true }).check();
    await page.getByLabel('Sucursal predeterminada', { exact: true }).selectOption({ label: 'Sucursal Norte' });
    await page.getByRole('button', { name: 'Guardar usuario' }).click();
    await expect(page.getByRole('alert')).toContainText('La sucursal predeterminada debe estar asignada.');
    await expect(page.getByRole('checkbox', { name: 'Casa matriz', exact: true })).toBeChecked();
    await expect(page.getByLabel('Contraseña inicial')).toHaveValue('');
    await page.getByLabel('Contraseña inicial').fill(process.env.E2E_PASSWORD);
    await page.getByLabel('Sucursal predeterminada', { exact: true }).selectOption({ label: 'Casa matriz' });
    await page.getByRole('button', { name: 'Guardar usuario' }).click();
    await expect(page).toHaveURL(/\/usuarios$/);

    await page.getByLabel('Buscar', { exact: true }).fill('cuenta_pendiente');
    await page.getByLabel('Estado', { exact: true }).selectOption('2');
    await page.getByRole('button', { name: 'Filtrar' }).click();
    const row = page.getByRole('row').filter({ hasText: 'cuenta_pendiente@example.test' });
    await expect(row.getByRole('cell', { name: 'Pendiente', exact: true })).toBeVisible();
    await expect(row.getByRole('cell', { name: 'Casa matriz', exact: true })).toBeVisible();
    await page.screenshot({ path: 'storage/app/private/seguridad-usuarios.png' });
});

test('ficha laboral sin cuenta, alta de acceso, baja y reingreso', async ({ page }) => {
    await login(page);
    await page.goto('/empleados');
    await page.getByRole('link', { name: 'Nuevo empleado' }).click();
    await page.getByLabel('Nombre', { exact: true }).fill('Personal');
    await page.getByLabel('Apellido', { exact: true }).fill('Piloto');
    await page.getByLabel('Código de empleado').fill('PILOTO-001');
    await page.getByLabel('Cargo', { exact: true }).fill('Cajero');
    await page.getByLabel('Sucursal laboral').selectOption({ label: 'Casa matriz' });
    await page.getByLabel('Fecha de ingreso').fill('2026-01-01');
    await page.getByRole('button', { name: 'Guardar empleado' }).click();
    await expect(page.getByRole('heading', { name: 'Personal Piloto' })).toBeVisible();
    const employeeUrl = page.url();
    await expect(page.getByText('Esta ficha no tiene una cuenta interna.')).toBeVisible();
    await page.getByLabel('Seleccionar foto').setInputFiles(process.env.E2E_DATABASE + '.png');
    await page.getByRole('button', { name: 'Guardar foto' }).click();
    await expect(page.getByRole('img', { name: 'Foto de Personal Piloto' })).toBeVisible();
    await page.getByRole('link', { name: 'Ver credencial' }).click();
    const cardUrl = page.url();
    const card = page.getByRole('article', { name: 'Credencial de Personal Piloto' });
    await expect(card).toContainText('PILOTO-001');
    await expect(card).toContainText('Casa matriz');
    await expect.poll(() => card.getByRole('img', { name: 'Foto de Personal Piloto' }).evaluate(image => image.complete && image.naturalWidth > 0)).toBe(true);
    await page.evaluate(() => { window.print = () => { document.body.dataset.printInvoked = 'true'; }; });
    await page.getByRole('button', { name: 'Imprimir credencial' }).click();
    await expect(page.locator('body')).toHaveAttribute('data-print-invoked', 'true');
    await page.emulateMedia({ media: 'print' });
    await expect(page.getByRole('heading', { name: 'Credencial del personal' })).toBeHidden();
    const dimensions = await card.boundingBox();
    expect(dimensions.width * 25.4 / 96).toBeCloseTo(85.6, 1);
    expect(dimensions.height * 25.4 / 96).toBeCloseTo(54, 1);
    await card.screenshot({ path: 'storage/app/private/credencial-empleado.png' });
    const pdf = await page.pdf({ printBackground: true, preferCSSPageSize: true });
    expect(pdf.toString('latin1').match(/\/Type\s*\/Page\b/g)).toHaveLength(1);
    await page.emulateMedia({ media: 'screen' });
    await page.getByRole('link', { name: 'Volver a la ficha' }).click();
    await page.getByRole('link', { name: 'Habilitar acceso' }).click();
    await page.getByLabel('Nombre de usuario').fill('personal_piloto');
    await page.getByLabel('Correo', { exact: true }).fill('personal_piloto@example.test');
    await page.getByLabel('Contraseña inicial').fill(process.env.E2E_PASSWORD);
    await page.getByLabel('Rol', { exact: true }).selectOption({ label: 'Usuario' });
    await page.getByRole('checkbox', { name: 'Casa matriz', exact: true }).check();
    await page.getByLabel('Sucursal predeterminada', { exact: true }).selectOption({ label: 'Casa matriz' });
    await page.getByRole('button', { name: 'Guardar usuario' }).click();
    await expect(page).toHaveURL(/\/usuarios$/);
    await page.goto(employeeUrl);
    await expect(page.getByText('personal_piloto', { exact: true })).toBeVisible();
    await page.getByLabel('Motivo', { exact: true }).fill('Finalización de actividad de prueba');
    await page.getByRole('button', { name: 'Registrar baja', exact: true }).click();
    await page.getByRole('dialog').getByRole('button', { name: 'Registrar baja', exact: true }).click();
    await expect(page.getByText('Baja registrada', { exact: true })).toBeVisible();
    await expect(page.getByText('Inactivo', { exact: true })).toBeVisible();
    expect((await page.request.get(cardUrl)).status()).toBe(403);
    await page.getByRole('button', { name: 'Registrar reingreso', exact: true }).click();
    await page.getByRole('dialog').getByRole('button', { name: 'Registrar reingreso', exact: true }).click();
    await expect(page.getByText('Reingreso registrado', { exact: true })).toBeVisible();
    await expect(page.getByText('Inactivo', { exact: true })).toBeVisible();
});

test('atajo de lectura permanece en su grupo y conserva el alcance al guardar el rol', async ({ page }) => {
    await login(page);
    await page.goto('/roles');
    const ownRole = page.getByRole('row').filter({ hasText: 'Rol del sistema' });
    await ownRole.getByRole('link', { name: 'Ver permisos' }).click();
    await expect(page.getByRole('heading', { name: 'Consultar rol' })).toBeVisible();
    await expect(page.getByRole('checkbox', { name: 'Sucursales: Ver', exact: true })).toBeDisabled();

    await page.goto('/roles/nuevo');
    await page.getByLabel('Nombre del rol').fill('Consulta piloto');
    await page.getByLabel('Código', { exact: true }).fill('consulta-piloto');
    await page.getByRole('checkbox', { name: 'Sucursales: Crear', exact: true }).check();
    await page.getByRole('checkbox', { name: 'Usuarios y asignaciones: Editar', exact: true }).check();
    await page.locator('[name="alcances[branches]"]').selectOption('sucursal');
    await page.getByRole('button', { name: 'Solo lectura en Organización', exact: true }).click();
    await expect(page.getByRole('checkbox', { name: 'Sucursales: Crear', exact: true })).not.toBeChecked();
    await expect(page.getByRole('checkbox', { name: 'Usuarios y asignaciones: Editar', exact: true })).toBeChecked();
    await page.getByRole('button', { name: 'Guardar rol y permisos' }).click();
    await expect(page).toHaveURL(/\/roles$/);

    await page.getByRole('row').filter({ hasText: 'consulta-piloto' }).getByRole('link', { name: 'Permisos', exact: true }).click();
    await expect(page).toHaveURL(/#permisos$/);
    await expect(page.getByRole('checkbox', { name: 'Sucursales: Ver', exact: true })).toBeChecked();
    await expect(page.locator('[name="alcances[branches]"]')).toHaveValue('sucursal');
    await page.setViewportSize({ width: 390, height: 844 });
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
    await page.screenshot({ path: 'storage/app/private/seguridad-permisos-movil.png', animations: 'disabled' });
});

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
    await expect(page.locator('.branch-context')).toHaveCSS('background-color', 'rgb(237, 245, 250)');
    await expect(page.locator('[wire\\:loading]')).not.toBeVisible();
    await expect(page.locator('.app-toast')).toContainText('Sucursal activa actualizada.');
    await page.getByRole('navigation', { name: 'Menú principal' }).getByRole('link', { name: 'Mi perfil' }).click();
    const home = page.locator('#inicio');
    await expect(home.locator('.my-space-shortcut-label')).toHaveText(['Empleados', 'Usuarios y asignaciones', 'Roles y permisos']);
    await expect(home.getByRole('heading', { name: 'Por revisar' })).toBeVisible();
    await expect(home.getByText('Sucursal Norte', { exact: true })).toBeVisible();
    await page.screenshot({ path: 'storage/app/private/mi-espacio-administrador.png', animations: 'disabled' });
    for (const route of ['institucion', 'sucursales', 'terminales', 'contactos', 'usuarios', 'roles', 'modulos', 'menu', 'parametros', 'gestiones', 'sesiones', 'auditoria', 'accesos', 'autorizaciones']) {
        const response = await page.goto('/' + route);
        expect(response.status(), route).toBe(200);
        await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    }
    expect(errors).toEqual([]);
});

test('operador ve solo su sucursal y no puede abrir seguridad', async ({ page }) => {
    await login(page, 'operador');
    await expect(page.locator('.session-role')).toHaveText('Rol activo Operador de sucursal');
    await expect(page.locator('.session-role')).toHaveCSS('background-color', 'rgb(236, 243, 252)');
    const menu = page.getByRole('navigation', { name: 'Menú principal' });
    await expect(menu).not.toContainText('Roles y permisos');
    await menu.getByRole('searchbox', { name: 'Buscar módulos' }).fill('auditoría');
    await expect(menu.getByRole('status')).toHaveText('No hay coincidencias.');
    await expect(menu.locator('[data-nav-option="auditoria"]')).toHaveCount(0);
    await page.goto('/sucursales');
    await expect(page.locator('main')).toContainText('Sucursal Norte');
    await expect(page.locator('main')).not.toContainText('Casa matriz');
    const response = await page.goto('/usuarios');
    expect(response.status()).toBe(403);
});

test('perfil móvil muestra datos y actividad propia junto a la seguridad de la cuenta', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 844 });
    await login(page, 'operador');
    await page.getByRole('link', { name: 'Abrir mi perfil' }).click();
    await expect(page.getByRole('heading', { name: 'Operador Navegador' })).toBeVisible();
    const home = page.locator('#inicio');
    await expect(home.locator('.my-space-shortcut-label')).toHaveText(['Sucursales', 'Terminales', 'Parámetros']);
    await expect(home.getByRole('heading', { name: 'Mi sucursal' })).toBeVisible();
    await expect(home.getByText('Sucursal Norte', { exact: true })).toBeVisible();
    await expect(home.getByText('Iniciaste sesión', { exact: true }).first()).toBeVisible();
    await expect(page.getByLabel('Sucursal activa')).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
    await page.screenshot({ path: 'storage/app/private/mi-espacio-operador-movil.png', animations: 'disabled' });

    const sections = page.getByRole('navigation', { name: 'Secciones de mi perfil' });
    const tabRows = await sections.getByRole('link').evaluateAll((links) => new Set(links.map((link) => link.offsetTop)).size);
    expect(tabRows).toBe(1);
    await expect(sections.getByRole('link', { name: 'Inicio' })).toHaveAttribute('aria-current', 'location');
    await home.getByRole('link', { name: 'Ver mi actividad' }).click();
    await expect(page).toHaveURL(/\/perfil#actividad$/);
    await expect(page.locator('#actividad')).toBeVisible();
    await expect(home).toBeHidden();
    await page.goBack();
    await expect(home).toBeVisible();
    await sections.getByRole('link', { name: 'Información' }).click();
    await expect(page.getByRole('heading', { name: 'Datos personales' })).toBeVisible();
    await sections.getByRole('link', { name: 'Seguridad' }).click();
    await expect(page).toHaveURL(/\/perfil#seguridad$/);
    await page.reload();
    await expect(page.getByRole('button', { name: 'Actualizar contraseña' })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Configurar segundo factor' })).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
    await page.screenshot({ path: 'storage/app/private/mi-perfil-movil.png', fullPage: true, animations: 'disabled' });
    await page.setViewportSize({ width: 1440, height: 1050 });
    await page.goto('/perfil');
    await page.screenshot({ path: 'storage/app/private/mi-perfil-escritorio.png', animations: 'disabled' });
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
    await expect(page.locator('.session-role')).toHaveText('Rol activo Administrador');
    await expect(page.locator('.session-role')).toHaveCSS('background-color', 'rgb(234, 245, 240)');
    await expect(page.locator('main')).toContainText('Hola, Admin.');
    await page.getByRole('button', { name: 'Abrir menú' }).click();
    await expect(page.locator('#sidebar')).toHaveClass(/is-open/);
    const menu = page.getByRole('navigation', { name: 'Menú principal' });
    const search = menu.getByRole('searchbox', { name: 'Buscar módulos' });
    await expect(menu).toBeVisible();
    await expect(menu.getByRole('link', { name: 'Sucursales', exact: true })).toBeHidden();
    await menu.getByText('Organización', { exact: true }).click();
    await expect(menu.getByRole('link', { name: 'Sucursales', exact: true })).toBeVisible();
    await search.fill('organizacion');
    await expect(menu.getByRole('link', { name: 'Sucursales', exact: true })).toBeVisible();
    await search.fill('auditoría');
    await expect(menu.getByRole('link', { name: 'Auditoría', exact: true })).toBeVisible();
    await expect(menu.getByRole('link', { name: 'Sucursales', exact: true })).toBeHidden();
    await search.press('Escape');
    await expect(search).toHaveValue('');
    await expect(menu.getByRole('link', { name: 'Sucursales', exact: true })).toBeVisible();
    await expect(menu.getByRole('link', { name: 'Auditoría', exact: true })).toBeHidden();
    await menu.getByRole('link', { name: 'Sucursales', exact: true }).click();
    await expect(page).toHaveURL(/\/sucursales$/);
    await page.getByRole('button', { name: 'Abrir menú' }).click();
    await expect(menu.getByRole('link', { name: 'Sucursales', exact: true })).toHaveAttribute('aria-current', 'page');
    await expect(menu.getByRole('link', { name: 'Terminales', exact: true })).toBeVisible();
    await search.press('Escape');
    await expect(page.getByRole('button', { name: 'Abrir menú' })).toBeFocused();
    await page.goto('/dashboard');
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
    await page.screenshot({ path: 'storage/app/private/dashboard-movil.png', fullPage: true });
});

test('la apariencia se previsualiza en móvil y solo cambia el sitio al publicar', async ({ page }) => {
    await login(page);
    const menu = page.getByRole('navigation', { name: 'Menú principal' });
    await menu.getByRole('searchbox', { name: 'Buscar módulos' }).fill('apariencia');
    await menu.getByRole('link', { name: 'Apariencia' }).click();
    const frame = page.locator('iframe[title="Vista previa del sitio web"]');
    const preview = frame.contentFrame();
    const paleta = page.getByRole('group', { name: 'Paleta' });
    await expect(preview.locator('body')).toHaveAttribute('data-tema', 'institucional');
    await paleta.getByText('Computadoras', { exact: true }).click();
    await page.getByLabel('Formato', { exact: true }).selectOption('catalogo-tecnico');
    await expect(preview.getByRole('heading', { name: 'Catálogo técnico' })).toBeVisible();
    await expect(preview.locator('body')).toHaveAttribute('data-tema', 'computadoras');
    await expect(preview.locator('body')).toHaveCSS('background-color', 'rgb(13, 16, 21)');
    await expect(page.getByRole('button', { name: 'Publicar' })).toBeDisabled();
    await page.getByRole('button', { name: 'Móvil' }).click();
    await expect(frame).toHaveCSS('width', '390px');
    await page.screenshot({ path: 'storage/app/private/apariencia-web.png', animations: 'disabled' });

    const publico = await page.context().newPage();
    await publico.goto('/');
    await expect(publico.locator('body')).toHaveAttribute('data-tema', 'institucional');

    await page.getByLabel('Formato', { exact: true }).selectOption('institucional');
    await page.getByText('Contenido de portada', { exact: true }).click();
    await page.getByLabel('Título', { exact: true }).fill('Portada en edición');
    await expect(preview.getByRole('heading', { name: 'Portada en edición' })).toBeVisible();
    await expect(page.getByText('Cambios sin publicar', { exact: true })).toBeVisible();
    await publico.reload();
    await expect(publico.getByRole('heading', { name: 'Portada en edición' })).toHaveCount(0);
    await page.getByRole('link', { name: 'Descartar cambios' }).click();
    await expect(preview.locator('body')).toHaveAttribute('data-tema', 'institucional');
    await expect(page.getByText('Cambios sin publicar', { exact: true })).toHaveCount(0);

    await paleta.getByText('Computadoras', { exact: true }).click();
    await page.getByText('Contenido de portada', { exact: true }).click();
    await page.getByLabel('Título', { exact: true }).fill('Bienvenidos a nuestro sitio');
    await page.getByLabel('Imagen de portada').selectOption('abarrotes');
    await page.getByText('Secciones visibles', { exact: true }).click();
    await page.getByLabel('Mostrar contenido de referencia').check();
    await page.getByRole('button', { name: 'Publicar' }).click();
    await expect(page.locator('.app-toast')).toContainText('se publicó correctamente');
    await publico.reload();
    await expect(publico.locator('body')).toHaveAttribute('data-tema', 'computadoras');
    await expect(publico.getByRole('heading', { name: 'Bienvenidos a nuestro sitio' })).toBeVisible();
    await expect(publico.locator('.site-hero-image')).toHaveAttribute('src', /abarrotes-portada\.webp$/);
    await expect(publico.getByRole('heading', { name: 'Contenido de referencia' })).toBeVisible();
    await publico.setViewportSize({ width: 320, height: 740 });
    await expect.poll(() => publico.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
    await publico.screenshot({ path: 'storage/app/private/sitio-web-movil.png', fullPage: true, animations: 'disabled' });
    await publico.close();
});
