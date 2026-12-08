<?php

namespace MSP\PromoForm\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Serves the MSP promotion form in place of the cart-rule create and edit views,
 * keeping the original views reachable with ?classic=1.
 */
class PromoFormServiceProvider extends ServiceProvider
{
    /**
     * Register the package configuration.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/msp-promo-form.php', 'msp-promo-form');
    }

    /**
     * Load routes, views and translations, and put the form's views in front of the
     * admin views once every other package has booted, remembering the original paths.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/admin.php');

        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'msp-promo-form');

        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'msp-promo-form');

        $this->app->booted(function () {
            $finder = $this->app['view']->getFinder();

            config(['msp-promo-form.classic_paths' => $finder->getHints()['admin'] ?? []]);

            if (config('msp-promo-form.enabled')) {
                $finder->prependNamespace('admin', __DIR__.'/../Resources/views/admin');
            }
        });
    }

    /**
     * Full path of the original view, for the ?classic=1 fallback.
     */
    public static function classicView(string $page): ?string
    {
        foreach (config('msp-promo-form.classic_paths', []) as $path) {
            $file = rtrim($path, '/')."/marketing/promotions/cart-rules/{$page}.blade.php";

            if (is_file($file)) {
                return $file;
            }
        }

        return null;
    }
}
