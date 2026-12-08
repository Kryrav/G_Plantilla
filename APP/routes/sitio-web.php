<?php

use App\Http\Controllers\SitioWebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SitioWebController::class, 'index'])->name('home');
Route::get('/sitio/logo', [SitioWebController::class, 'logo'])->name('sitio-web.logo');
