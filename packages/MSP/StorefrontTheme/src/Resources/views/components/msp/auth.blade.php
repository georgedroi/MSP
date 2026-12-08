@props(['tab' => null])

@php
    $storefront = app(\MSP\StorefrontTheme\Support\Storefront::class);
@endphp

<div class="msp-wrap msp-auth">
    <div class="msp-auth-panel">
        <div class="msp-auth-panel-text">
            <p class="msp-heading msp-auth-headline">{!! $storefront->emphasis(trans('msp-storefront::app.auth.headline')) !!}</p>

            <p class="msp-auth-lead">@lang('msp-storefront::app.auth.lead')</p>
        </div>
    </div>

    <div class="msp-auth-form">
        @if ($tab)
            <nav
                class="msp-auth-tabs"
                aria-label="@lang('msp-storefront::app.auth.tabs')"
            >
                <a
                    href="{{ route('shop.customer.session.index') }}"
                    @if ($tab === 'in') aria-current="page" @endif
                >@lang('msp-storefront::app.auth.sign-in')</a>

                <a
                    href="{{ route('shop.customers.register.index') }}"
                    @if ($tab === 'new') aria-current="page" @endif
                >@lang('msp-storefront::app.auth.create')</a>
            </nav>
        @endif

        {{ $slot }}

        @if ($tab)
            <p class="msp-auth-guest">
                @lang('msp-storefront::app.auth.guest')

                <a href="{{ route('shop.checkout.cart.index') }}">@lang('msp-storefront::app.auth.guest-link')</a>.
            </p>
        @endif
    </div>
</div>
