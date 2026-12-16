<?php

use App\Http\Controllers\InventarioAlmacen\ComprasController;
use App\Http\Controllers\InventarioAlmacen\InventarioConsultaController;
use App\Http\Controllers\InventarioAlmacen\MermasController;
use App\Http\Controllers\InventarioAlmacen\ProveedoresAlmacenController;
use App\Http\Controllers\InventarioAlmacen\RecepcionesController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('inventario-almacen')->name('inventario-almacen.')->group(function () {
    Route::get('/', [InventarioConsultaController::class, 'stock'])->name('index');
    Route::get('/stock', [InventarioConsultaController::class, 'stock'])->name('stock');
    Route::get('/kardex', fn () => redirect()->route('inventario-almacen.stock'))->name('kardex');
    Route::get('/kardex/producto/{id}', [InventarioConsultaController::class, 'kardexProducto'])->whereNumber('id')->name('kardex.producto');
    Route::get('/lotes', fn () => redirect()->route('inventario-almacen.alertas'))->name('lotes');

    Route::get('/alertas', [InventarioConsultaController::class, 'alertas'])->name('alertas');

    Route::get('/proveedores', [ProveedoresAlmacenController::class, 'index'])->name('proveedores.index');
    Route::get('/proveedores/crear', [ProveedoresAlmacenController::class, 'create'])->name('proveedores.create');
    Route::post('/proveedores', [ProveedoresAlmacenController::class, 'store'])->name('proveedores.store');
    Route::get('/proveedores/{id}/editar', [ProveedoresAlmacenController::class, 'edit'])->whereNumber('id')->name('proveedores.edit');
    Route::put('/proveedores/{id}', [ProveedoresAlmacenController::class, 'update'])->whereNumber('id')->name('proveedores.update');
    Route::get('/proveedores/{id}', [ProveedoresAlmacenController::class, 'show'])->whereNumber('id')->name('proveedores.show');

    Route::get('/compras', [ComprasController::class, 'index'])->name('compras.index');
    Route::get('/compras/crear', [ComprasController::class, 'create'])->name('compras.create');
    Route::post('/compras', [ComprasController::class, 'store'])->name('compras.store');
    Route::get('/compras/{id}/editar', [ComprasController::class, 'edit'])->whereNumber('id')->name('compras.edit');
    Route::put('/compras/{id}', [ComprasController::class, 'update'])->whereNumber('id')->name('compras.update');
    Route::get('/compras/{id}', [ComprasController::class, 'show'])->whereNumber('id')->name('compras.show');
    Route::post('/compras/{id}/anular', [ComprasController::class, 'anular'])->whereNumber('id')->name('compras.anular');

    Route::get('/recepciones', fn () => redirect()->route('inventario-almacen.compras.index'))->name('recepciones.index');
    Route::get('/recepciones/crear', [RecepcionesController::class, 'create'])->name('recepciones.create');
    Route::post('/recepciones', [RecepcionesController::class, 'store'])->name('recepciones.store');
    Route::get('/recepciones/{id}', [RecepcionesController::class, 'show'])->whereNumber('id')->name('recepciones.show');
    Route::post('/recepciones/{id}/anular', [RecepcionesController::class, 'anular'])->whereNumber('id')->name('recepciones.anular');

    Route::get('/mermas', [MermasController::class, 'index'])->name('mermas.index');
    Route::get('/mermas/crear', [MermasController::class, 'create'])->name('mermas.create');
    Route::post('/mermas', [MermasController::class, 'store'])->name('mermas.store');
    Route::get('/mermas/{id}', [MermasController::class, 'show'])->whereNumber('id')->name('mermas.show');
    Route::post('/mermas/{id}/confirmar', [MermasController::class, 'confirmar'])->whereNumber('id')->name('mermas.confirmar');
    Route::post('/mermas/{id}/anular', [MermasController::class, 'anular'])->whereNumber('id')->name('mermas.anular');
});
