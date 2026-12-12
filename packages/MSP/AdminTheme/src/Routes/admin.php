<?php

use Illuminate\Support\Facades\Route;
use MSP\AdminTheme\Http\Controllers\CustomerEditController;
use MSP\AdminTheme\Http\Controllers\OrderLabelController;
use MSP\AdminTheme\Http\Controllers\PaymentQueueController;
use MSP\AdminTheme\Http\Controllers\ProductQuickEditController;
use MSP\AdminTheme\Http\Controllers\PromotionSwitchController;
use MSP\AdminTheme\Http\Controllers\RoleSwitchController;
use MSP\AdminTheme\Http\Controllers\TeamController;
use Webkul\Core\Http\Middleware\NoCacheMiddleware;
use Webkul\Core\Http\Middleware\PreventRequestsDuringMaintenance;

Route::middleware(['web', PreventRequestsDuringMaintenance::class, 'admin', NoCacheMiddleware::class])
    ->prefix(config('app.admin_url').'/studio')
    ->group(function () {
        Route::get('customers/{id}', [CustomerEditController::class, 'edit'])->whereNumber('id')->name('admin.msp_studio.customers.edit');

        Route::get('orders/labels', [OrderLabelController::class, 'index'])->name('admin.msp_studio.orders.labels');

        Route::get('orders/packing-list', [OrderLabelController::class, 'packingList'])->name('admin.msp_studio.orders.packing_list');

        Route::get('payments', [PaymentQueueController::class, 'index'])->name('admin.msp_studio.payments');

        Route::put('products/{id}/price', [ProductQuickEditController::class, 'price'])->whereNumber('id')->name('admin.msp_studio.products.price');

        Route::put('products/{id}/stock', [ProductQuickEditController::class, 'stock'])->whereNumber('id')->name('admin.msp_studio.products.stock');

        Route::put('promotions/{id}/status', [PromotionSwitchController::class, 'update'])->whereNumber('id')->name('admin.msp_studio.promotions.status');

        Route::get('roles', [RoleSwitchController::class, 'index'])->name('admin.msp_studio.roles');

        Route::get('team', [TeamController::class, 'index'])->name('admin.msp_studio.team');

        Route::post('team', [TeamController::class, 'store'])->name('admin.msp_studio.team.store');

        Route::put('team/{id}', [TeamController::class, 'update'])->whereNumber('id')->name('admin.msp_studio.team.update');

        Route::post('team/{id}/invite', [TeamController::class, 'invite'])->whereNumber('id')->name('admin.msp_studio.team.invite');
    });
