<?php

use App\Http\Controllers\AbastecimientoController;
use App\Http\Controllers\AparienciaWebController;
use App\Http\Controllers\AsignacionProductoController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\CatalogoAnteriorController;
use App\Http\Controllers\CatalogoCategoriasController;
use App\Http\Controllers\CatalogoPresentacionesController;
use App\Http\Controllers\CatalogoProductosController;
use App\Http\Controllers\CatalogoUnidadesController;
use App\Http\Controllers\CredencialEmpleadoController;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\GestionController;
use App\Http\Controllers\InstitucionController;
use App\Http\Controllers\IntercambioCategoriasController;
use App\Http\Controllers\IntercambioProductosController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\ModuloComercialController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ParametrosController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\ProveedoresController;
use App\Http\Controllers\PuntoDeVentaController;
use App\Http\Controllers\ReporteComercialController;
use App\Http\Controllers\SeguridadController;
use App\Http\Controllers\VentaController;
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
    Route::get('/inventario', [InventarioController::class, 'index'])->name('inventario.index');
    Route::get('/almacen', [AbastecimientoController::class, 'index'])->defaults('inicio', 'recepciones')->name('almacen.index');
    Route::get('/almacen/compras-pendientes', [AbastecimientoController::class, 'pendientes'])->name('almacen.pendientes');
    Route::prefix('catalogo-categorias')->name('catalogo-categorias.')->group(function () {
        Route::get('/', [CatalogoCategoriasController::class, 'index'])->name('index');
        Route::get('/nuevo', [CatalogoCategoriasController::class, 'form'])->name('create');
        Route::get('/{id}/editar', [CatalogoCategoriasController::class, 'form'])->whereNumber('id')->name('edit');
        Route::post('/', [CatalogoCategoriasController::class, 'save'])->name('store');
        Route::put('/{id}', [CatalogoCategoriasController::class, 'save'])->whereNumber('id')->name('update');
        Route::patch('/{id}/estado', [CatalogoCategoriasController::class, 'estado'])->whereNumber('id')->name('estado');
        Route::get('/exportar', [IntercambioCategoriasController::class, 'configurarExportacion'])->name('exportar');
        Route::get('/exportar/descargar', [IntercambioCategoriasController::class, 'exportar'])->name('exportar.descargar');
        Route::get('/importar', [IntercambioCategoriasController::class, 'configurarImportacion'])->name('importar');
        Route::get('/importar/plantilla', [IntercambioCategoriasController::class, 'plantilla'])->name('importar.plantilla');
        Route::post('/importar/revisar', [IntercambioCategoriasController::class, 'revisar'])->block(30, 10)->name('importar.revisar');
        Route::post('/importar/confirmar', [IntercambioCategoriasController::class, 'importar'])->block(30, 10)->name('importar.confirmar');
    });
    $controladoresCatalogo = [
        'catalogo-presentaciones' => CatalogoPresentacionesController::class,
        'catalogo-unidades' => CatalogoUnidadesController::class,
        'proveedores' => ProveedoresController::class,
    ];
    foreach ($controladoresCatalogo as $modulo => $controlador) {
        Route::prefix($modulo)->name($modulo.'.')->group(function () use ($controlador) {
            Route::get('/', [$controlador, 'index'])->name('index');
            Route::get('/nuevo', [$controlador, 'form'])->name('create');
            Route::get('/{id}/editar', [$controlador, 'form'])->whereNumber('id')->name('edit');
            Route::post('/', [$controlador, 'save'])->name('store');
            Route::put('/{id}', [$controlador, 'save'])->whereNumber('id')->name('update');
            Route::patch('/{id}/estado', [$controlador, 'estado'])->whereNumber('id')->name('estado');
        });
    }
    Route::prefix('catalogo-productos')->name('catalogo-productos.')->group(function () {
        // Compatibilidad con las direcciones anteriores a la separación del catálogo.
        foreach ([
            'categorias' => CatalogoCategoriasController::class,
            'presentaciones' => CatalogoPresentacionesController::class,
            'unidades' => CatalogoUnidadesController::class,
            'proveedores' => ProveedoresController::class,
        ] as $segmento => $controlador) {
            Route::get('/'.$segmento.'/nuevo', [$controlador, 'form']);
            Route::get('/'.$segmento.'/{id}/editar', [$controlador, 'form'])->whereNumber('id');
            Route::post('/'.$segmento, [$controlador, 'save']);
            Route::put('/'.$segmento.'/{id}', [$controlador, 'save'])->whereNumber('id');
            Route::patch('/'.$segmento.'/{id}/estado', [$controlador, 'estado'])->whereNumber('id');
        }
        Route::get('/', [CatalogoAnteriorController::class, 'index'])->name('index');
        Route::get('/asignaciones', [AsignacionProductoController::class, 'index'])->name('asignaciones');
        Route::post('/asignaciones/{id}', [AsignacionProductoController::class, 'store'])->whereNumber('id')->name('asignaciones.store');
        Route::get('/exportar', [IntercambioProductosController::class, 'configurarExportacion'])->name('exportar');
        Route::get('/exportar/descargar', [IntercambioProductosController::class, 'exportar'])->name('exportar.descargar');
        Route::get('/importar', [IntercambioProductosController::class, 'configurarImportacion'])->name('importar');
        Route::get('/importar/plantilla', [IntercambioProductosController::class, 'plantilla'])->name('importar.plantilla');
        Route::post('/importar/revisar', [IntercambioProductosController::class, 'revisar'])->block(30, 10)->name('importar.revisar');
        Route::post('/importar/confirmar', [IntercambioProductosController::class, 'importar'])->block(30, 10)->name('importar.confirmar');
        Route::get('/{id}', [CatalogoProductosController::class, 'ficha'])->whereNumber('id')->name('show');
        Route::get('/{id}/foto', [CatalogoProductosController::class, 'foto'])->whereNumber('id')->name('foto');
        Route::get('/{id}/historial-precios', [CatalogoProductosController::class, 'historial'])->whereNumber('id')->name('historial');
        Route::get('/{entidad}/nuevo', [CatalogoProductosController::class, 'form'])->where('entidad', 'productos')->name('create');
        Route::get('/{entidad}/{id}/editar', [CatalogoProductosController::class, 'form'])->where('entidad', 'productos')->whereNumber('id')->name('edit');
        Route::post('/{entidad}', [CatalogoProductosController::class, 'save'])->where('entidad', 'productos')->name('store');
        Route::put('/{entidad}/{id}', [CatalogoProductosController::class, 'save'])->where('entidad', 'productos')->whereNumber('id')->name('update');
        Route::patch('/{entidad}/{id}/estado', [CatalogoProductosController::class, 'estado'])->where('entidad', 'productos')->whereNumber('id')->name('estado');
    });
    Route::prefix('abastecimiento')->name('abastecimiento.')->group(function () {
        $tipos = ['compras', 'recepciones'];
        Route::get('/', [AbastecimientoController::class, 'index'])->name('index');
        Route::get('/{tipo}/nuevo', [AbastecimientoController::class, 'create'])->whereIn('tipo', $tipos)->name('create');
        Route::post('/{tipo}', [AbastecimientoController::class, 'store'])->whereIn('tipo', $tipos)->name('store');
        Route::get('/{tipo}/{id}', [AbastecimientoController::class, 'show'])->whereIn('tipo', $tipos)->whereNumber('id')->name('show');
        Route::patch('/{tipo}/{id}/anulacion', [AbastecimientoController::class, 'destroy'])->whereIn('tipo', $tipos)->whereNumber('id')->name('anular');
    });
    Route::get('/operacion-comercial', [ModuloComercialController::class, 'show'])->defaults('modulo', 'operacion-comercial')->name('operacion-comercial.index');
    foreach (['punto-venta', 'clientes', 'devoluciones'] as $modulo) {
        Route::get('/'.$modulo, [ModuloComercialController::class, 'show'])->defaults('modulo', $modulo)->name($modulo.'.index');
    }
    Route::get('/ventas', [VentaController::class, 'index'])->can('module', ["'ventas'"])->name('ventas.index');
    Route::prefix('caja')->name('caja.')->group(function () {
        Route::get('/', [CajaController::class, 'index'])->name('index');
        Route::post('/sesiones', [CajaController::class, 'abrir'])->can('module', ["'caja'", "'w'"])->name('abrir');
        Route::post('/sesiones/{sesion}/movimientos', [CajaController::class, 'movimiento'])->whereNumber('sesion')->can('module', ["'caja'", "'w'"])->name('movimientos.guardar');
        Route::post('/sesiones/{sesion}/cierre', [CajaController::class, 'cerrar'])->whereNumber('sesion')->can('module', ["'caja'", "'u'"])->name('cerrar');
    });
    foreach (['punto-venta/pos' => 'pos.', 'operacion-comercial/pos' => 'pos.legado.'] as $prefijo => $nombre) {
        Route::prefix($prefijo)->name($nombre)->group(function () {
            Route::post('/turnos', [PuntoDeVentaController::class, 'programarTurno'])->can('module', ["'punto-venta'", "'u'"])->name('turnos.programar');
            Route::post('/cajas', [CajaController::class, 'abrir'])->can('module', ["'caja'", "'w'"])->name('cajas.abrir');
            Route::post('/cajas/{sesion}/cierre', [CajaController::class, 'cerrar'])->whereNumber('sesion')->can('module', ["'caja'", "'u'"])->name('cajas.cerrar');
            Route::get('/productos', [PuntoDeVentaController::class, 'buscarProductos'])->can('module', ["'punto-venta'"])->name('productos');
            Route::get('/codigo', [PuntoDeVentaController::class, 'buscarCodigo'])->can('module', ["'punto-venta'"])->name('codigo');
            Route::get('/ventas', [VentaController::class, 'index'])->can('module', ["'ventas'"])->name('ventas.index');
            Route::get('/ventas/{venta}/comprobante', [VentaController::class, 'comprobante'])->whereNumber('venta')->can('module', ["'ventas'"])->name('ventas.comprobante');
            Route::post('/ventas/cotizacion', [PuntoDeVentaController::class, 'cotizar'])->can('module', ["'punto-venta'", "'w'"])->name('ventas.cotizar');
            Route::post('/ventas', [PuntoDeVentaController::class, 'registrarVenta'])->can('module', ["'punto-venta'", "'w'"])->name('ventas.registrar');
        });
    }
    Route::prefix('pedidos')->name('pedidos.')->group(function () {
        Route::get('/', [PedidoController::class, 'index'])->can('module', ["'pedidos'"])->name('index');
        Route::get('/crear', [PedidoController::class, 'crear'])->can('module', ["'pedidos'", "'w'"])->name('crear');
        Route::post('/', [PedidoController::class, 'guardar'])->can('module', ["'pedidos'", "'w'"])->name('guardar');
        Route::get('/{pedido}', [PedidoController::class, 'ver'])->whereNumber('pedido')->can('module', ["'pedidos'"])->name('ver');
        Route::post('/{pedido}/reserva', [PedidoController::class, 'reservar'])->whereNumber('pedido')->can('module', ["'pedidos'", "'w'"])->name('reserva');
        Route::post('/{pedido}/listo', [PedidoController::class, 'listo'])->whereNumber('pedido')->can('module', ["'pedidos'", "'u'"])->name('listo');
        Route::post('/{pedido}/entrega', [PedidoController::class, 'entregar'])->whereNumber('pedido')->can('module', ["'pedidos'", "'u'"])->name('entregar');
        Route::post('/{pedido}/cancelacion', [PedidoController::class, 'cancelar'])->whereNumber('pedido')->can('module', ["'pedidos'", "'u'"])->name('cancelacion');
    });
    Route::post('/operacion-comercial/pedidos/{pedido}/reserva', [PedidoController::class, 'reservar'])
        ->whereNumber('pedido')->can('module', ["'pedidos'", "'w'"])->name('pedidos.reservar');
    Route::post('/operacion-comercial/pedidos/{pedido}/cancelacion', [PedidoController::class, 'cancelar'])
        ->whereNumber('pedido')->can('module', ["'pedidos'", "'u'"])->name('pedidos.cancelar');
    Route::get('/reportes-comerciales', [ReporteComercialController::class, 'index'])->can('module', ["'reportes-comerciales'"])->name('reportes-comerciales.index');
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
