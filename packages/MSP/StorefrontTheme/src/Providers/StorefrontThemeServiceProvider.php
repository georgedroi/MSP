<?php

namespace MSP\StorefrontTheme\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Installs the MSP storefront theme. A channel runs it once its theme is set to "msp" in the
 * admin; pages the theme does not redesign fall back to the current storefront theme.
 */
class StorefrontThemeServiceProvider extends ServiceProvider
{
    /**
     * Register the package configuration and add the theme to the installed shop themes.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/msp-storefront.php', 'msp-storefront');

        if (! is_array(config('themes.shop.msp'))) {
            config(['themes.shop.msp' => config('msp-storefront.theme')]);
        }
    }

    /**
     * Load the theme's translations and the migration that adds its home page sections.
     */
    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'msp-storefront');

        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
