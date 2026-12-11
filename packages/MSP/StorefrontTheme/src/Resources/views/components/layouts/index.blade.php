@props([
    'hasHeader'  => true,
    'hasFeature' => true,
    'hasFooter'  => true,
    'hasSideMenu' => true,
    'checkout'   => null,
    'bare'       => false,
])

<!DOCTYPE html>

<html
    lang="{{ app()->getLocale() }}"
    dir="{{ core()->getCurrentLocale()->direction }}"
>
    <head>

        {!! view_render_event('bagisto.shop.layout.head.before') !!}

        <title>{{ $title ?? '' }}</title>

        <meta charset="UTF-8">

        <meta
            http-equiv="X-UA-Compatible"
            content="IE=edge"
        >
        <meta
            http-equiv="content-language"
            content="{{ app()->getLocale() }}"
        >

        <meta
            name="viewport"
            content="width=device-width, initial-scale=1"
        >
        <meta
            name="base-url"
            content="{{ url()->to('/') }}"
        >
        <meta
            name="currency"
            content="{{ core()->getCurrentCurrency()->toJson() }}"
        >
        <meta
            name="generator"
            content="MSP"
        >

        @stack('meta')

        <link
            rel="icon"
            sizes="16x16"
            href="{{ core()->getCurrentChannel()->favicon_url ?? bagisto_asset('images/favicon.ico') }}"
        />

        @bagistoVite(['src/Resources/assets/css/app.css', 'src/Resources/assets/js/app.js'])

        <link rel="stylesheet" href="{{ asset('themes/shop/manpleasure/storefront.css') }}?v={{ filemtime(public_path('themes/shop/manpleasure/storefront.css')) }}">

        <link rel="preload" href="{{ asset('themes/shop/manpleasure/fonts/anton-latin.woff2') }}" as="font" type="font/woff2" crossorigin>

        <link rel="stylesheet" href="{{ asset('themes/shop/manpleasure/msp-cart.css') }}?v={{ filemtime(public_path('themes/shop/manpleasure/msp-cart.css')) }}">

        @if ($checkout)
            <link rel="stylesheet" href="{{ asset('themes/shop/manpleasure/msp-checkout.css') }}?v={{ filemtime(public_path('themes/shop/manpleasure/msp-checkout.css')) }}">
        @endif

        <link rel="preload" href="{{ asset('themes/shop/msp/fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>

        <link rel="preload" href="{{ asset('themes/shop/msp/fonts/cormorant-garamond-latin.woff2') }}" as="font" type="font/woff2" crossorigin>

        <link rel="stylesheet" href="{{ asset('themes/shop/msp/msp.css') }}?v={{ filemtime(public_path('themes/shop/msp/msp.css')) }}">

        @stack('styles')

        <style>
            {!! core()->getConfigData('general.content.custom_scripts.custom_css') !!}
        </style>

        @if(core()->getConfigData('general.content.speculation_rules.enabled'))
            <script type="speculationrules">
                @json(core()->getSpeculationRules(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            </script>
        @endif

        {!! view_render_event('bagisto.shop.layout.head.after') !!}

    </head>

    <body class="mp-store msp-theme">
        {!! view_render_event('bagisto.shop.layout.body.before') !!}

        <a
            href="#main"
            class="skip-to-main-content-link"
        >
            {{ trans('manpleasure.skip-content') }}
        </a>
        <div id="app">
            <x-shop::flash-group />
            <x-shop::modal.confirm />
            @if ($checkout)
                @include('shop::checkout.header', ['mode' => $checkout])
            @elseif (! $bare)
                <x-shop::layouts.header />

                @if ($hasSideMenu)
                    <x-shop::layouts.side-menu />
                @endif
            @endif

            @if(
                core()->getConfigData('general.gdpr.settings.enabled')
                && core()->getConfigData('general.gdpr.cookie.enabled')
            )
                <x-shop::layouts.cookie />
            @endif

            {!! view_render_event('bagisto.shop.layout.content.before') !!}
            <main id="main" class="mp-main bg-white" data-page="{{ request()->route()?->getName() }}">
                {{ $slot }}
            </main>

            {!! view_render_event('bagisto.shop.layout.content.after') !!}
            @if ($hasFeature)
                <x-shop::layouts.services />
            @endif
            @if ($hasFooter)
                <x-shop::layouts.footer />
            @endif
        </div>

        {!! view_render_event('bagisto.shop.layout.body.after') !!}
        <x-shop::layouts.webmcp />

        <script>
            (() => {
                const measure = () => {
                    const header = document.querySelector('.msp-header, .msp-co-header');

                    document.documentElement.style.setProperty('--msp-header-h', header ? header.offsetHeight + 'px' : '0px');
                };

                measure();

                window.addEventListener('load', measure);

                window.addEventListener('resize', measure);
            })();
        </script>

        @stack('scripts')

        {!! view_render_event('bagisto.shop.layout.vue-app-mount.before') !!}
        <script>
            
            function mountApp() {
                app.mount("#app");
            }

            if (document.readyState === "loading") {
                document.addEventListener("DOMContentLoaded", mountApp);
            } else {
                mountApp();
            }
        </script>

        {!! view_render_event('bagisto.shop.layout.vue-app-mount.after') !!}

        <script type="text/javascript">
            {!! core()->getConfigData('general.content.custom_scripts.custom_javascript') !!}
        </script>
    </body>
</html>
