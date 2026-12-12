<?php

use App\Http\Controllers\AbastecimientoController;
use App\Http\Controllers\AparienciaWebController;
use App\Http\Controllers\CatalogoProductosController;
use App\Http\Controllers\CredencialEmpleadoController;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\GestionController;
use App\Http\Controllers\InstitucionController;
use App\Http\Controllers\ModuloComercialController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ParametrosController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\PuntoDeVentaController;
use App\Http\Controllers\SeguridadController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [PanelController::class, 'dashboard'])->name('dashboard.index');
    Route::post('/contexto/sucursal', [PanelController::class, 'switchBranch'])->name('contexto.sucursal');
    Route::get('/perfil', [PerfilController::class, 'show'])->name('perfil.edit');
    Route::get('/perfil/foto', [PerfilController::class, 'photo'])->name('perfil.foto');
    Route::get('/perfil/confirmar', fn () => redirect()->route('perfil.edit')->withFragment('seguridad'))->middleware('password.confirm')->name('perfil.confirmar');
    Route::post('/perfil/password', [SeguridadController::class, 'password'])->name('perfil.password');
    Route::get('/institucion', [InstitucionController::class, 'index'])->name('institucion.index');
    Route::get('/institucion/logo', [InstitucionController::class, 'logo'])->name('institucion.logo');
    Route::get('/sitio-web/apariencia', [AparienciaWebController::class, 'index'])->name('sitio-web.index');
    Route::match(['get', 'post'], '/sitio-web/apariencia/vista-previa', [AparienciaWebController::class, 'preview'])->name('sitio-web.preview');
    Route::put('/sitio-web/apariencia', [AparienciaWebController::class, 'publish'])->name('sitio-web.publish');
    Route::get('/institucion/{institucion}/editar', [InstitucionController::class, 'edit'])->whereNumber('institucion')->name('institucion.edit');
    Route::put('/institucion/{institucion}', [InstitucionController::class, 'update'])->whereNumber('institucion')->name('institucion.update');
    Route::prefix('catalogo-productos')->name('catalogo-productos.')->group(function () {
        $entidades = array_keys(\App\Services\CatalogoProductos::ENTIDADES);
        Route::get('/', [CatalogoProductosController::class, 'index'])->name('index');
        Route::get('/{entidad}/nuevo', [CatalogoProductosController::class, 'form'])->whereIn('entidad', $entidades)->name('create');
        Route::get('/{entidad}/{id}/editar', [CatalogoProductosController::class, 'form'])->whereIn('entidad', $entidades)->whereNumber('id')->name('edit');
        Route::post('/{entidad}', [CatalogoProductosController::class, 'save'])->whereIn('entidad', $entidades)->name('store');
        Route::put('/{entidad}/{id}', [CatalogoProductosController::class, 'save'])->whereIn('entidad', $entidades)->whereNumber('id')->name('update');
        Route::patch('/{entidad}/{id}/estado', [CatalogoProductosController::class, 'estado'])->whereIn('entidad', $entidades)->whereNumber('id')->name('estado');
    });
    Route::prefix('abastecimiento')->name('abastecimiento.')->group(function () {
        $tipos = ['compras', 'recepciones'];
        Route::get('/', [AbastecimientoController::class, 'index'])->name('index');
        Route::get('/{tipo}/nuevo', [AbastecimientoController::class, 'create'])->whereIn('tipo', $tipos)->name('create');
        Route::post('/{tipo}', [AbastecimientoController::class, 'store'])->whereIn('tipo', $tipos)->name('store');
        Route::get('/{tipo}/{id}', [AbastecimientoController::class, 'show'])->whereIn('tipo', $tipos)->whereNumber('id')->name('show');
        Route::patch('/{tipo}/{id}/anulacion', [AbastecimientoController::class, 'destroy'])->whereIn('tipo', $tipos)->whereNumber('id')->name('anular');
    });
    Route::get('/operacion-comercial', [ModuloComercialController::class, 'show'])->defaults('module', 'operacion-comercial')->name('operacion-comercial.index');
    Route::prefix('operacion-comercial/pos')->name('pos.')->group(function () {
        Route::post('/turnos', [PuntoDeVentaController::class, 'programarTurno'])->can('module', ["'operacion-comercial'", "'u'"])->name('turnos.programar');
        Route::post('/cajas', [PuntoDeVentaController::class, 'abrirCaja'])->can('module', ["'operacion-comercial'", "'w'"])->name('cajas.abrir');
        Route::post('/cajas/{sesion}/cierre', [PuntoDeVentaController::class, 'cerrarCaja'])->whereNumber('sesion')->can('module', ["'operacion-comercial'", "'u'"])->name('cajas.cerrar');
        Route::post('/ventas', [PuntoDeVentaController::class, 'registrarVenta'])->can('module', ["'operacion-comercial'", "'w'"])->name('ventas.registrar');
    });
    Route::post('/operacion-comercial/pedidos/{pedido}/reserva', [PuntoDeVentaController::class, 'reservarPedido'])
        ->whereNumber('pedido')->can('module', ["'operacion-comercial'", "'w'"])->name('pedidos.reservar');
    Route::post('/operacion-comercial/pedidos/{pedido}/cancelacion', [PuntoDeVentaController::class, 'cancelarPedido'])
        ->whereNumber('pedido')->can('module', ["'operacion-comercial'", "'u'"])->name('pedidos.cancelar');
    foreach (array_keys(config('recursos')) as $module) {
        if ($module === 'institucion') {
            continue;
        }
        Route::get('/'.$module, [PanelController::class, 'resource'])->defaults('module', $module)->name($module.'.index');
        Route::get('/'.$module.'/nuevo', [PanelController::class, 'form'])->defaults('module', $module)->name($module.'.create');
        Route::get('/'.$module.'/{id}/editar', fn (Request $request, int $id) => app(PanelController::class)->form($request, $module, $id))->whereNumber('id')->name($module.'.edit');
        Route::post('/'.$module, [PanelController::class, 'save'])->defaults('module', $module)->name($module.'.store');
        Route::put('/'.$module.'/{id}', fn (Request $request, int $id) => app(PanelController::class)->save($request, $module, $id))->whereNumber('id')->name($module.'.update');
    }
    foreach (['modulos', 'menu', 'sesiones', 'accesos', 'auditoria', 'gestiones'] as $module) {
        Route::get('/'.$module, [PanelController::class, 'listing'])->defaults('module', $module)->name($module.'.index');
    }
    Route::get('/usuarios', [SeguridadController::class, 'listing'])->defaults('module', 'usuarios')->name('usuarios.index');
    Route::get('/empleados', [EmpleadoController::class, 'index'])->name('empleados.index');
    Route::get('/empleados/nuevo', [EmpleadoController::class, 'create'])->name('empleados.create');
    Route::post('/empleados', [EmpleadoController::class, 'store'])->name('empleados.store');
    Route::get('/empleados/{empleado}', [EmpleadoController::class, 'show'])->whereNumber('empleado')->name('empleados.show');
    Route::get('/empleados/{empleado}/editar', [EmpleadoController::class, 'edit'])->whereNumber('empleado')->name('empleados.edit');
    Route::put('/empleados/{empleado}', [EmpleadoController::class, 'update'])->whereNumber('empleado')->name('empleados.update');
    Route::get('/empleados/{empleado}/foto', [CredencialEmpleadoController::class, 'photo'])->whereNumber('empleado')->name('empleados.photo');
    Route::put('/empleados/{empleado}/foto', [CredencialEmpleadoController::class, 'updatePhoto'])->whereNumber('empleado')->name('empleados.photo.update');
    Route::delete('/empleados/{empleado}/foto', [CredencialEmpleadoController::class, 'deletePhoto'])->whereNumber('empleado')->name('empleados.photo.delete');
    Route::get('/empleados/{empleado}/credencial', [CredencialEmpleadoController::class, 'show'])->whereNumber('empleado')->name('empleados.credential');
    Route::post('/empleados/{empleado}/baja', [EmpleadoController::class, 'close'])->whereNumber('empleado')->name('empleados.close');
    Route::post('/empleados/{empleado}/reingreso', [EmpleadoController::class, 'reopen'])->whereNumber('empleado')->name('empleados.reopen');
    Route::get('/roles', [SeguridadController::class, 'listing'])->defaults('module', 'roles')->name('roles.index');
    Route::get('/usuarios/nuevo', [SeguridadController::class, 'userForm'])->name('usuarios.create');
    Route::get('/usuarios/{id}/editar', [SeguridadController::class, 'userForm'])->whereNumber('id')->name('usuarios.edit');
    Route::post('/usuarios', [SeguridadController::class, 'userSave'])->name('usuarios.store');
    Route::put('/usuarios/{id}', [SeguridadController::class, 'userSave'])->whereNumber('id')->name('usuarios.update');
    Route::get('/roles/nuevo', [SeguridadController::class, 'roleForm'])->name('roles.create');
    Route::get('/roles/{id}/editar', [SeguridadController::class, 'roleForm'])->whereNumber('id')->name('roles.edit');
    Route::post('/roles', [SeguridadController::class, 'roleSave'])->name('roles.store');
    Route::put('/roles/{id}', [SeguridadController::class, 'roleSave'])->whereNumber('id')->name('roles.update');
    Route::post('/menu/{id}', [PanelController::class, 'menu'])->whereNumber('id')->name('menu.update');
    Route::delete('/sesiones/{id}', [PanelController::class, 'revoke'])->name('sesiones.revoke');
    Route::get('/parametros', [ParametrosController::class, 'index'])->name('parametros.index');
    Route::post('/parametros', [ParametrosController::class, 'save'])->name('parametros.save');
    Route::get('/parametros/estilo-comercial/vista-previa/{module}', [ModuloComercialController::class, 'preview'])->name('parametros.estilo-comercial.preview');
    Route::get('/autorizaciones', [ParametrosController::class, 'approvals'])->name('autorizaciones.index');
    Route::post('/autorizaciones/{id}', [ParametrosController::class, 'approve'])->whereNumber('id')->name('autorizaciones.approve');
    Route::post('/gestiones', [GestionController::class, 'save'])->name('gestiones.save');
    Route::post('/gestiones/estado', [GestionController::class, 'close'])->name('gestiones.close');
});
