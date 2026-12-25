<?php

namespace MSP\AdminTheme\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use MSP\AdminTheme\Http\ViewComposers\CustomersComposer;
use MSP\AdminTheme\Http\ViewComposers\OrderPageComposer;
use MSP\AdminTheme\Http\ViewComposers\OrdersComposer;
use MSP\AdminTheme\Http\ViewComposers\ProductFormComposer;
use MSP\AdminTheme\Http\ViewComposers\ProductsComposer;
use MSP\AdminTheme\Http\ViewComposers\PromotionsComposer;
use MSP\AdminTheme\Http\ViewComposers\ReturnsComposer;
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
     * Load routes, views and translations, and switch the admin menu over when the studio theme is on.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/admin.php');

        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'msp-admin-theme');

        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'msp-admin-theme');

        $this->app->booted(function () {
            if (static::studio()) {
                static::useStudioViews();
            }
        });
    }

    /**
     * Put the studio views in front of the MSP admin views and the order page, and give the Today, Orders, order and
     * Returns, Products, Promotions and Customers pages and the product form their data.
     */
    public static function useStudioViews(): void
    {
        app('view')->getFinder()->prependNamespace('manpleasure-admin', __DIR__.'/../Resources/views/overrides');

        View::composer('manpleasure-admin::seller-workspace.pages.overview', TodayComposer::class);

        View::composer('manpleasure-admin::seller-workspace.pages.orders', OrdersComposer::class);

        View::composer('manpleasure-admin::seller-workspace.pages.returns', ReturnsComposer::class);

        View::composer('manpleasure-admin::seller-workspace.pages.products', ProductsComposer::class);

        View::composer('manpleasure-admin::seller-workspace.product-form.studio-top', ProductFormComposer::class);

        View::composer('manpleasure-admin::seller-workspace.pages.promotions', PromotionsComposer::class);

        View::composer('manpleasure-admin::seller-workspace.pages.customers', CustomersComposer::class);

        app('view')->getFinder()->prependNamespace('admin', __DIR__.'/../Resources/views/overrides-admin');

        View::composer('admin::sales.orders.view', OrderPageComposer::class);
    }

    /**
     * Whether the studio admin theme is switched on.
     */
    public static function studio(): bool
    {
        return config('msp-admin-theme.theme') === 'studio';
    }
}
