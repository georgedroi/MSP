<?php

namespace App\Providers;

use App\Http\Controllers\BlogController;
use App\Http\Controllers\Shop\BrowsingController;
use App\Http\Controllers\Shop\PhoneVerificationController;
use App\Http\Controllers\Shop\WatermarkedImageCacheController;
use App\Listeners\AssignTngPaymentAmount;
use App\Listeners\SaveCheckoutEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Webkul\Core\Http\Middleware\PreventRequestsDuringMaintenance;
use Webkul\ImageCache\Http\Controllers\ImageCacheController;
use Webkul\Theme\ViewRenderEventManager;

/**
 * The storefront's own routes, listeners, image cache and customer sign-in limits.
 */
class ManPleasureStorefrontServiceProvider extends ServiceProvider
{
    /**
     * Sign-in attempts allowed per minute for one email from one address.
     */
    public const LOGIN_ACCOUNT_ATTEMPTS_PER_MINUTE = 5;

    /**
     * Sign-in attempts allowed per minute from one address across all emails.
     */
    public const LOGIN_ADDRESS_ATTEMPTS_PER_MINUTE = 20;

    /**
     * Register storefront configuration fields and the image cache that watermarks product photos.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(config_path('manpleasure-storefront-system.php'), 'core');

        $this->mergeConfigFrom(config_path('manpleasure-customer-system.php'), 'core');

        $this->app->bind(ImageCacheController::class, WatermarkedImageCacheController::class);
    }

    /**
     * Bootstrap storefront services.
     */
    public function boot(): void
    {
        $this->loadViewsFrom(app_path('Resources/views'), 'manpleasure-storefront');

        $this->registerCustomerLoginRateLimiter();

        Route::middleware(['web', 'shop', PreventRequestsDuringMaintenance::class])
            ->get('blog', [BlogController::class, 'index'])
            ->name('manpleasure.blog.index');

        Route::middleware(['web', 'shop', PreventRequestsDuringMaintenance::class])
            ->controller(PhoneVerificationController::class)
            ->prefix('customer')
            ->group(function (): void {
                Route::get('verify-phone', 'show')->name('manpleasure.phone-verification.show');
                Route::post('verify-phone', 'check')->middleware('throttle:10,1,phone-code')->name('manpleasure.phone-verification.check');
                Route::post('verify-phone/resend', 'resend')->middleware('throttle:5,1,phone-resend')->name('manpleasure.phone-verification.resend');
                Route::post('verify-phone/restart', 'restart')->name('manpleasure.phone-verification.restart');
                Route::get('whatsapp-reset', 'resetRequest')->name('manpleasure.phone-reset.create');
                Route::post('whatsapp-reset', 'resetStart')->middleware('throttle:10,1,phone-reset')->name('manpleasure.phone-reset.store');
                Route::get('whatsapp-reset/new-password', 'resetEdit')->name('manpleasure.phone-reset.edit');
                Route::post('whatsapp-reset/new-password', 'resetUpdate')->middleware('throttle:10,1,phone-reset-password')->name('manpleasure.phone-reset.update');
            });

        Route::middleware(['web', 'shop', PreventRequestsDuringMaintenance::class])
            ->controller(BrowsingController::class)
            ->prefix('browsing')
            ->group(function (): void {
                Route::post('suggestions', 'suggestions')->middleware('throttle:60,1,browsing-suggestions')->name('manpleasure.browsing.suggestions');
                Route::post('views/{productId}', 'view')->whereNumber('productId')->middleware('throttle:60,1,browsing-views')->name('manpleasure.browsing.view');
            });

        Event::listen('checkout.order.save.after', [SaveCheckoutEmail::class, 'handle']);

        Event::listen('checkout.order.save.after', [AssignTngPaymentAmount::class, 'handle']);

        Event::listen('bagisto.shop.layout.body.before', function (ViewRenderEventManager $manager): void {
            $manager->addTemplate('manpleasure-storefront::age-gate');
        });

        Event::listen('bagisto.shop.layout.footer.after', function (ViewRenderEventManager $manager): void {
            $manager->addTemplate('manpleasure-storefront::privacy-links');
        });
    }

    /**
     * Limit customer sign-in attempts per email and address, plus a looser cap per address, so passwords cannot be
     * guessed at speed. The address is request()->ip(), which honours only the trusted proxies.
     */
    protected function registerCustomerLoginRateLimiter(): void
    {
        RateLimiter::for('customer-login', function (Request $request) {
            $email = $request->input('email');

            $email = is_string($email) ? Str::lower(trim($email)) : '';

            return [
                Limit::perMinute(self::LOGIN_ACCOUNT_ATTEMPTS_PER_MINUTE)->by('customer-login:'.$email.'|'.$request->ip()),
                Limit::perMinute(self::LOGIN_ADDRESS_ATTEMPTS_PER_MINUTE)->by('customer-login-address:'.$request->ip()),
            ];
        });
    }
}
