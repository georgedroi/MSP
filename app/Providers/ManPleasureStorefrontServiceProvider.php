<?php

namespace App\Providers;

use App\Http\Controllers\BlogController;
use App\Http\Controllers\Shop\PhoneVerificationController;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Listeners\SaveCheckoutEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Webkul\Core\Http\Middleware\PreventRequestsDuringMaintenance;
use Webkul\Theme\ViewRenderEventManager;

class ManPleasureStorefrontServiceProvider extends ServiceProvider
{
    /**
     * Register storefront configuration fields.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(config_path('manpleasure-storefront-system.php'), 'core');

        $this->mergeConfigFrom(config_path('manpleasure-customer-system.php'), 'core');
    }

    /**
     * Bootstrap storefront services.
     */
    public function boot(): void
    {
        $this->loadViewsFrom(app_path('Resources/views'), 'manpleasure-storefront');

        Route::middleware(['web', 'shop', PreventRequestsDuringMaintenance::class])
            ->get('blog', [BlogController::class, 'index'])
            ->name('manpleasure.blog.index');

        Route::middleware(['web', 'shop', PreventRequestsDuringMaintenance::class])
            ->controller(PhoneVerificationController::class)
            ->prefix('customer')
            ->group(function (): void {
                Route::get('verify-phone', 'show')->name('manpleasure.phone-verification.show');
                Route::get('verify-phone/status', 'status')->middleware('throttle:60,1')->name('manpleasure.phone-verification.status');
                Route::post('verify-phone/restart', 'restart')->name('manpleasure.phone-verification.restart');
                Route::get('whatsapp-reset', 'resetRequest')->name('manpleasure.phone-reset.create');
                Route::post('whatsapp-reset', 'resetStart')->middleware('throttle:10,1')->name('manpleasure.phone-reset.store');
                Route::get('whatsapp-reset/new-password', 'resetEdit')->name('manpleasure.phone-reset.edit');
                Route::post('whatsapp-reset/new-password', 'resetUpdate')->middleware('throttle:10,1')->name('manpleasure.phone-reset.update');
            });

        Route::middleware('throttle:300,1')
            ->controller(WhatsAppWebhookController::class)
            ->group(function (): void {
                Route::get('whatsapp/webhook', 'verify')->name('manpleasure.whatsapp.webhook.verify');
                Route::post('whatsapp/webhook', 'receive')->name('manpleasure.whatsapp.webhook.receive');
            });

        Event::listen('checkout.order.save.after', [SaveCheckoutEmail::class, 'handle']);

        Event::listen('bagisto.shop.layout.body.before', function (ViewRenderEventManager $manager): void {
            $manager->addTemplate('manpleasure-storefront::age-gate');
        });

        Event::listen('bagisto.shop.layout.footer.after', function (ViewRenderEventManager $manager): void {
            $manager->addTemplate('manpleasure-storefront::privacy-links');
        });
    }
}
