<?php

use App\Http\Controllers\Admin\NavigationMenuController;
use Illuminate\Support\Facades\Route;
use Webkul\Core\Http\Middleware\NoCacheMiddleware;
use Webkul\Core\Http\Middleware\PreventRequestsDuringMaintenance;

Route::middleware([
    'web',
    PreventRequestsDuringMaintenance::class,
    'admin',
    NoCacheMiddleware::class,
])
    ->prefix(config('app.admin_url').'/catalog/categories/menu')
    ->name('admin.catalog.categories.menu.')
    ->controller(NavigationMenuController::class)
    ->group(function () {
        Route::get('', 'index')->name('index');
        Route::post('preview', 'preview')->name('preview');
        Route::post('apply', 'apply')->name('apply');
    });
