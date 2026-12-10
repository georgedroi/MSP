<?php

namespace MSP\AdminTheme\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use MSP\AdminTheme\Http\ViewComposers\TodayComposer;

/**
 * Loads the MSP studio admin theme. With MSP_ADMIN_THEME=studio its views are put in front of the MSP admin
 * views once every package has booted; with any other value the classic admin is left untouched.
 */
class AdminThemeServiceProvider extends ServiceProvider
{
    /**
     * Register the package configuration.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/msp-admin-theme.php', 'msp-admin-theme');
    }

    /**
     * Load views and translations, and switch the admin menu over when the studio theme is on.
     */
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'msp-admin-theme');

        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'msp-admin-theme');

        $this->app->booted(function () {
            if (static::studio()) {
                static::useStudioViews();
            }
        });
    }

    /**
     * Put the studio views in front of the MSP admin views and give the Today page its data.
     */
    public static function useStudioViews(): void
    {
        app('view')->getFinder()->prependNamespace('manpleasure-admin', __DIR__.'/../Resources/views/overrides');

        View::composer('manpleasure-admin::seller-workspace.pages.overview', TodayComposer::class);
    }

    /**
     * Whether the studio admin theme is switched on.
     */
    public static function studio(): bool
    {
        return config('msp-admin-theme.theme') === 'studio';
    }
}
