<?php

use Illuminate\Support\Facades\Route;
use MSP\PromoForm\Http\Controllers\CouponCodeController;
use Webkul\Core\Http\Middleware\NoCacheMiddleware;

Route::group([
    'middleware' => ['web', 'admin', NoCacheMiddleware::class],
    'prefix' => config('app.admin_url'),
], function () {
    Route::get('msp/promotions/check-code', CouponCodeController::class)
        ->name('msp.promo_form.check_code');
});
