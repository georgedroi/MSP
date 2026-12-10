<?php

use Illuminate\Support\Facades\Route;
use MSP\AdminTheme\Http\Controllers\OrderLabelController;
use MSP\AdminTheme\Http\Controllers\ProductQuickEditController;
use Webkul\Core\Http\Middleware\NoCacheMiddleware;
use Webkul\Core\Http\Middleware\PreventRequestsDuringMaintenance;

Route::middleware(['web', PreventRequestsDuringMaintenance::class, 'admin', NoCacheMiddleware::class])
    ->prefix(config('app.admin_url').'/studio')
    ->group(function () {
        Route::get('orders/labels', [OrderLabelController::class, 'index'])->name('admin.msp_studio.orders.labels');

        Route::put('products/{id}/price', [ProductQuickEditController::class, 'price'])->whereNumber('id')->name('admin.msp_studio.products.price');

        Route::put('products/{id}/stock', [ProductQuickEditController::class, 'stock'])->whereNumber('id')->name('admin.msp_studio.products.stock');
    });
