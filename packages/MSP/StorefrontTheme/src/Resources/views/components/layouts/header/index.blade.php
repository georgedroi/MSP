{!! view_render_event('bagisto.shop.layout.header.before') !!}

@php
    $storefront = app(\MSP\StorefrontTheme\Support\Storefront::class);

    $announcements = $storefront->announcements();

    $whatsappUrl = $storefront->whatsappUrl();

    $categoryMenu = $storefront->categoryMenu(url()->current());

    $menuBar = app(\App\Support\StoreMenuBar::class);

    $isCustomer = auth()->guard('customer')->check();
@endphp

<div
    class="msp-announce"
    v-pre
>
    <p class="msp-announce-text">
        @foreach ($announcements as $message)
            <span>{{ $message }}</span>
        @endforeach
    </p>

    @if ($whatsappUrl)
        <a
            class="msp-announce-link"
            href="{{ $whatsappUrl }}"
            target="_blank"
            rel="noopener noreferrer"
        >
            @lang('msp-storefront::app.header.whatsapp')
        </a>
    @endif
</div>

<header class="msp-header">
    <div class="msp-header-row">
        <a
            class="msp-wordmark"
            href="{{ route('shop.home.index') }}"
            aria-label="@lang('msp-storefront::app.header.home')"
        >
            <span class="msp-wordmark-name">MANSECRET</span>
            <span class="msp-wordmark-sub">PLEASURE</span>
        </a>

        {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.search_bar.before') !!}

        <form
            class="msp-search"
            action="{{ route('shop.search.index') }}"
            role="search"
            toolname="search_products"
            tooldescription="{{ trans('shop::app.components.layouts.webmcp.search-products') }}"
            toolautosubmit
        >
            <label
                for="msp-search-input"
                class="msp-sr-only"
            >
                @lang('msp-storefront::app.header.search-label')
            </label>

            <svg
                class="msp-search-icon"
                aria-hidden="true"
                width="18"
                height="18"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.6"
            ><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>

            <input
                id="msp-search-input"
                type="search"
                name="query"
                value="{{ request('query') }}"
                toolparamdescription="{{ trans('shop::app.components.layouts.webmcp.search-products-query') }}"
                minlength="{{ core()->getConfigData('catalog.products.search.min_query_length') }}"
                maxlength="{{ core()->getConfigData('catalog.products.search.max_query_length') }}"
                placeholder="@lang('msp-storefront::app.header.search-placeholder')"
                pattern="[^\\]+"
                required
            >

            @if (core()->getConfigData('catalog.products.settings.image_search'))
                <div class="msp-image-search">
                    @include('shop::search.images.index')
                </div>
            @endif
        </form>

        {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.search_bar.after') !!}

        <nav
            class="msp-header-icons"
            aria-label="@lang('msp-storefront::app.header.account-menu')"
        >
            @if ($isCustomer)
                <details
                    class="msp-account-menu"
                    data-msp-account-menu
                    v-pre
                >
                    <summary
                        class="msp-icon-link is-signed-in"
                        aria-label="@lang('msp-storefront::app.header.account')"
                    >
                        <svg
                        aria-hidden="true"
                        width="20"
                        height="20"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.6"
                    ><circle cx="12" cy="8" r="4"></circle><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"></path></svg>
                    </summary>

                    <nav
                        class="msp-account-menu-panel"
                        aria-label="@lang('msp-storefront::app.account.sections')"
                    >
                        @include('shop::components.layouts.account.menu-links')
                    </nav>
                </details>
            @else
                <a
                    class="msp-icon-link"
                    href="{{ route('shop.customer.session.create') }}"
                    aria-label="@lang('msp-storefront::app.header.sign-in')"
                >
                    <svg
                        aria-hidden="true"
                        width="20"
                        height="20"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.6"
                    ><circle cx="12" cy="8" r="4"></circle><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"></path></svg>
                </a>
            @endif

            @if (core()->getConfigData('customer.settings.wishlist.wishlist_option'))
                <a
                    class="msp-icon-link"
                    href="{{ route('shop.customers.account.wishlist.index') }}"
                    aria-label="@lang('msp-storefront::app.header.wishlist')"
                >
                    <svg
                        aria-hidden="true"
                        width="20"
                        height="20"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.6"
                    ><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"></path></svg>
                </a>
            @endif

            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.mini_cart.before') !!}

            @if (core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
                <div class="msp-header-cart">
                    @include('shop::checkout.cart.mini-cart')
                </div>
            @endif

            {!! view_render_event('bagisto.shop.components.layouts.header.desktop.bottom.mini_cart.after') !!}
        </nav>
    </div>

    @if ($categoryMenu)
        <div
            class="msp-category-bar"
            style="{{ $menuBar->style() }}"
        >
            <nav
                class="msp-category-menu"
                aria-label="@lang('msp-storefront::app.header.categories')"
                v-pre
            >
                <a
                    class="msp-category-new"
                    href="{{ route('shop.search.index', ['sort' => 'created_at-desc']) }}"
                >
                    @lang('msp-storefront::app.header.new-in')
                </a>

                @foreach ($categoryMenu as $item)
                    <a
                        href="{{ $item['url'] }}"
                        @class(['is-active' => $item['active']])
                        @if ($item['active']) aria-current="page" @endif
                    >{{ $item['name'] }}</a>
                @endforeach
            </nav>
        </div>
    @endif
</header>

{!! view_render_event('bagisto.shop.layout.header.after') !!}

@if ($isCustomer)
    @pushOnce('scripts', 'msp-account-menu')
        <script>
            (() => {
                const menus = () => document.querySelectorAll('[data-msp-account-menu][open]');

                document.addEventListener('click', (event) => {
                    menus().forEach((menu) => {
                        if (! menu.contains(event.target)) {
                            menu.removeAttribute('open');
                        }
                    });
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key !== 'Escape') {
                        return;
                    }

                    menus().forEach((menu) => {
                        menu.removeAttribute('open');
                        menu.querySelector('summary')?.focus();
                    });
                });
            })();
        </script>
    @endPushOnce
@endif
