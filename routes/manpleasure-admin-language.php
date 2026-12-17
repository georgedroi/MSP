<?php

use App\Http\Controllers\Admin\AdminLanguageController;
use Illuminate\Support\Facades\Route;
use Webkul\Core\Http\Middleware\NoCacheMiddleware;

Route::middleware(['web', NoCacheMiddleware::class, 'throttle:30,1'])
    ->prefix(config('app.admin_url'))
    ->post('language', [AdminLanguageController::class, 'update'])
    ->name('admin.language.update');
