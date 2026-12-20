<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ core()->getCurrentLocale()->direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ trans('admin::seller-workspace.pages.'.$page) }}</title>
    @include('manpleasure-admin::admin-menu-styles')
    @include('manpleasure-admin::seller-workspace.styles')
    @include('manpleasure-admin::admin-theme')
</head>
<body>
    <div class="msw" v-pre data-msw-page="{{ $page }}" data-msw-loading="{{ trans('admin::seller-workspace.actions.loading') }}" data-msw-saved="{{ trans('admin::seller-workspace.actions.saved') }}" data-msw-failed="{{ trans('admin::seller-workspace.actions.failed') }}">
        @include('manpleasure-admin::admin-menu', ['menuPage' => $page])

        <main @class(['msw-main', 'msw-main-hero' => $page === 'overview'])>
            @include('manpleasure-admin::seller-workspace.pages.'.($pageView ?? $page))
        </main>

        @include('manpleasure-admin::admin-rail')
    </div>
    @include('manpleasure-admin::admin-menu-script')
    @include('manpleasure-admin::seller-workspace.script')
    @includeWhen(($pulse ?? true) && in_array($page, ['overview', 'orders', 'shipping', 'returns', 'refunds', 'income', 'to_ship', 'tng_payments'], true), 'manpleasure-admin::seller-workspace.order-pulse')
</body>
</html>
