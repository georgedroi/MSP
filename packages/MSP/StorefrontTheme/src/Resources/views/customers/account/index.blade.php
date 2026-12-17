<x-shop::layouts.account>
    <x-slot:title>
        @lang('msp-storefront::app.account.eyebrow')
    </x-slot>

    <nav
        class="msp-account-nav"
        aria-label="@lang('msp-storefront::app.account.sections')"
    >
        @include('shop::components.layouts.account.menu-links', ['formClass' => 'msp-account-signout'])
    </nav>
</x-shop::layouts.account>
