<?php

namespace MSP\CategoryForm\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Webkul\Core\Http\Middleware\NoCacheMiddleware;
use Webkul\Core\Http\Middleware\PreventRequestsDuringMaintenance;

/**
 * Serves the MSP category form in place of the category create and edit pages, keeping the same URLs, route names
 * and save actions, and adds the Categories link (the category list) to the MSP studio menu.
 */
class CategoryFormServiceProvider extends ServiceProvider
{
    /**
     * Register the package configuration and the studio menu link.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/msp-category-form.php', 'msp-category-form');

        config(['msp-admin-theme.extra_links' => array_merge(config('msp-admin-theme.extra_links', []), [[
            'item' => 'products',
            'after' => 'add-product',
            'link' => 'set-up-category',
            'label' => 'msp-category-form::app.menu.set-up-category',
            'route' => 'admin.catalog.categories.index',
            'permission' => 'catalog.categories',
        ]])]);
    }

    /**
     * Load the views and translations, and register the two page routes after every other provider has booted, so
     * they replace the original create and edit pages while saving stays with the original actions.
     */
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'msp-category-form');

        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'msp-category-form');

        $this->app->booted(function () {
            if ($this->app->routesAreCached()) {
                return;
            }

            $middleware = ['web', PreventRequestsDuringMaintenance::class, 'admin', NoCacheMiddleware::class];

            if (class_exists('Webkul\\Admin\\Http\\Middleware\\InspectSystemHealth')) {
                $middleware[] = 'Webkul\\Admin\\Http\\Middleware\\InspectSystemHealth';
            }

            Route::middleware($middleware)
                ->prefix(config('app.admin_url'))
                ->group(__DIR__.'/../Routes/admin.php');

            $this->app['router']->getRoutes()->refreshNameLookups();
            $this->app['router']->getRoutes()->refreshActionLookups();
        });
    }
}
