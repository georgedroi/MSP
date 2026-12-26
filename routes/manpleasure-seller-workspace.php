<?php

use App\Http\Controllers\Admin\EasyParcelConnectionController;
use App\Http\Controllers\Admin\OrderPulseController;
use App\Http\Controllers\Admin\ParcelActionController;
use App\Http\Controllers\Admin\ProductTagController;
use App\Http\Controllers\Admin\ProductViewController;
use App\Http\Controllers\Admin\ReturnController;
use App\Http\Controllers\Admin\SellerWorkspaceController;
use App\Http\Controllers\Admin\TngPaymentController;
use App\Http\Controllers\Admin\ToShipController;
use App\Http\Controllers\TngForwarderController;
use App\Http\Middleware\RequireUpdateOwner;
use App\Support\ParcelActions;
use Illuminate\Support\Facades\Route;
use Webkul\Core\Http\Middleware\NoCacheMiddleware;
use Webkul\Core\Http\Middleware\PreventRequestsDuringMaintenance;

Route::middleware([
    'web',
    PreventRequestsDuringMaintenance::class,
    'admin',
    NoCacheMiddleware::class,
])->group(function () {
    Route::get(config('app.admin_url').'/workspace', [SellerWorkspaceController::class, 'overview'])->name('admin.seller_workspace.home');

    Route::get(config('app.admin_url').'/workspace/pulse', [OrderPulseController::class, 'show'])->name('admin.seller_workspace.pulse');

    Route::controller(SellerWorkspaceController::class)->prefix(config('app.admin_url'))->group(function () {
        Route::get('overview', 'overview')->name('admin.seller_workspace.overview');
        Route::get('orders', 'orders')->name('admin.seller_workspace.orders');
        Route::get('orders/{id}/buyer', 'buyerOrders')->whereNumber('id')->name('admin.seller_workspace.buyer_orders');
        Route::get('shipping', 'shipping')->name('admin.seller_workspace.shipping');
        Route::get('returns', 'returns')->name('admin.seller_workspace.returns');
        Route::get('reviews', 'reviews')->name('admin.seller_workspace.reviews');
        Route::get('customer-list', 'customers')->name('admin.seller_workspace.customers');
        Route::get('products', 'products')->name('admin.seller_workspace.products');
        Route::get('products/add', 'addProduct')->name('admin.seller_workspace.add_product');
        Route::get('products/{id}/edit', 'editProduct')->whereNumber('id')->name('admin.seller_workspace.edit_product');
        Route::post('products/{id}/lifecycle', 'saveLifecycle')->whereNumber('id')->name('admin.seller_workspace.product_lifecycle');
        Route::get('promotions', 'promotions')->name('admin.seller_workspace.promotions');
        Route::get('income', 'income')->name('admin.seller_workspace.income');
        Route::get('refunds', 'refunds')->name('admin.seller_workspace.refunds');
        Route::get('fees', 'fees')->name('admin.seller_workspace.fees');
        Route::get('settings', 'settings')->name('admin.seller_workspace.settings');
    });

    Route::controller(ReturnController::class)->prefix(config('app.admin_url').'/returns/{id}')->whereNumber('id')->middleware('throttle:20,1')->group(function () {
        Route::post('refund', 'refund')->name('admin.returns.refund');
        Route::post('replace', 'replace')->name('admin.returns.replace');
        Route::post('replacement-sent', 'replacementSent')->name('admin.returns.replacement_sent');
        Route::post('decline', 'decline')->name('admin.returns.decline');
    });

    Route::controller(ToShipController::class)->prefix(config('app.admin_url').'/orders/to-ship')->group(function () {
        Route::get('', 'index')->name('admin.seller_workspace.to_ship');
        Route::post('awb', 'storeAwb')->name('admin.seller_workspace.to_ship.awb');
        Route::post('generate', 'generate')->name('admin.seller_workspace.to_ship.generate');
        Route::post('parcels/cancel', 'cancelParcels')->middleware('throttle:10,1')->name('admin.seller_workspace.to_ship.parcels.cancel');
        Route::post('parcels/refresh', 'refreshParcels')->middleware('throttle:20,1')->name('admin.seller_workspace.to_ship.parcels.refresh');
    });

    Route::controller(ParcelActionController::class)->prefix(config('app.admin_url').'/orders/to-ship')->where(['parcel' => '[A-Z]{2}-\d{4}-[A-Z0-9]{3,10}'])->group(function () {
        Route::post('on-demand/{id}/cancel', 'cancelOnDemand')->whereNumber('id')->middleware('throttle:10,1')->name('admin.seller_workspace.to_ship.parcels.on_demand.cancel');
        Route::get('parcels/{parcel}/{action}', 'show')->whereIn('action', ParcelActions::ACTIONS)->middleware('throttle:60,1')->name('admin.seller_workspace.to_ship.parcels.action');
        Route::post('parcels/{parcel}/rebook', 'rebook')->middleware('throttle:10,1')->name('admin.seller_workspace.to_ship.parcels.rebook');
        Route::post('parcels/{parcel}/return', 'bookReturn')->middleware('throttle:10,1')->name('admin.seller_workspace.to_ship.parcels.return');
        Route::post('parcels/{parcel}/on-demand/quotes', 'onDemandQuotes')->middleware('throttle:20,1')->name('admin.seller_workspace.to_ship.parcels.on_demand.quotes');
        Route::post('parcels/{parcel}/on-demand', 'bookOnDemand')->middleware('throttle:10,1')->name('admin.seller_workspace.to_ship.parcels.on_demand');
        Route::post('parcels/{parcel}/report', 'report')->middleware('throttle:20,1')->name('admin.seller_workspace.to_ship.parcels.report');
    });

    Route::controller(TngPaymentController::class)->prefix(config('app.admin_url').'/orders/tng-payments')->group(function () {
        Route::get('', 'index')->name('admin.seller_workspace.tng_payments');
        Route::post('{orderId}/confirm', 'confirm')->whereNumber('orderId')->name('admin.seller_workspace.tng_payments.confirm');
        Route::post('notifications/{notificationId}/dismiss', 'dismiss')->whereNumber('notificationId')->name('admin.seller_workspace.tng_payments.dismiss');
        Route::post('forwarder', 'issueForwarder')->name('admin.seller_workspace.tng_payments.forwarder');
        Route::delete('forwarder', 'revokeForwarder')->name('admin.seller_workspace.tng_payments.forwarder.revoke');
    });

    Route::controller(EasyParcelConnectionController::class)->prefix(config('app.admin_url').'/easyparcel')->middleware(RequireUpdateOwner::class)->group(function () {
        Route::post('connect', 'connect')->name('admin.seller_workspace.easyparcel.connect');
        Route::get('callback', 'callback')->name('admin.seller_workspace.easyparcel.callback');
        Route::post('disconnect', 'disconnect')->name('admin.seller_workspace.easyparcel.disconnect');
    });

    Route::controller(ProductTagController::class)->prefix(config('app.admin_url').'/products/tags')->group(function () {
        Route::get('', 'index')->name('admin.seller_workspace.tags');
        Route::post('', 'store')->name('admin.seller_workspace.tags.store');
        Route::put('{id}', 'update')->whereNumber('id')->name('admin.seller_workspace.tags.update');
        Route::delete('{id}', 'destroy')->whereNumber('id')->name('admin.seller_workspace.tags.delete');
    });

    Route::get(config('app.admin_url').'/products/views', [ProductViewController::class, 'index'])->name('admin.seller_workspace.product_views');

    Route::prefix(config('app.admin_url').'/seller-center')->group(function () {
        Route::redirect('', '/'.config('app.admin_url').'/overview')->name('admin.seller_center.index');
        Route::redirect('products', '/'.config('app.admin_url').'/products')->name('admin.seller_center.products');
        Route::redirect('products/add', '/'.config('app.admin_url').'/products/add')->name('admin.seller_center.add_product');
        Route::redirect('products/{id}/edit', '/'.config('app.admin_url').'/products/{id}/edit')->whereNumber('id')->name('admin.seller_center.edit_product');
    });
});

Route::middleware([PreventRequestsDuringMaintenance::class, 'throttle:60,1'])
    ->post('api/tng/payment-notifications', [TngForwarderController::class, 'store'])
    ->name('tng.payment_notifications.store');
