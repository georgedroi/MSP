@php
    $paymentLabels = trans('manpleasure.checkout-payment.labels');

    $paymentBadges = collect(\Webkul\Payment\Facades\Payment::getPaymentMethods())
        ->map(fn (array $method) => $paymentLabels[$method['method']] ?? $method['method_title'])
        ->unique()
        ->values();
@endphp

<aside
    class="msp-summary"
    aria-labelledby="msp-summary-title"
>
    <h2
        class="msp-summary-title"
        id="msp-summary-title"
    >
        @lang('manpleasure.cart-page.summary')
    </h2>

    {!! view_render_event('bagisto.shop.checkout.cart.coupon.before') !!}

    <div class="msp-promo">
        <label
            class="msp-label"
            for="msp-promo-code"
        >
            @lang('manpleasure.cart-page.promo')
        </label>

        <div
            class="msp-promo-applied"
            v-if="cart.coupon_code"
        >
            <span
                class="msp-promo-code"
                v-text="cart.coupon_code"
            ></span>

            <button
                type="button"
                class="msp-text-button"
                @click="removeCoupon"
            >
                @lang('manpleasure.cart-page.remove-code')
            </button>
        </div>

        <form
            class="msp-promo-row"
            v-else
            @submit.prevent="applyCoupon"
        >
            <input
                type="text"
                id="msp-promo-code"
                class="msp-input"
                v-model="promo.code"
                autocomplete="off"
                placeholder="@lang('manpleasure.cart-page.promo-placeholder')"
            >

            <button
                type="submit"
                class="msp-pill msp-pill-outline"
                :disabled="promo.isApplying || ! promo.code.trim()"
            >
                @lang('manpleasure.cart-page.apply')
            </button>
        </form>

        <p
            class="msp-promo-message"
            :class="promo.success ? 'is-success' : 'is-error'"
            role="status"
            v-if="promo.message"
            v-text="promo.message"
        ></p>
    </div>

    {!! view_render_event('bagisto.shop.checkout.cart.coupon.after') !!}

    <div class="msp-discreet">
        <input
            type="checkbox"
            id="msp-discreet"
            checked
            disabled
            aria-describedby="msp-discreet-help"
        >

        <div>
            <label
                class="msp-discreet-title"
                for="msp-discreet"
            >
                @lang('manpleasure.cart-page.discreet')

                <span class="msp-free-tag">@lang('manpleasure.cart-page.free')</span>
            </label>

            <p
                class="msp-discreet-help"
                id="msp-discreet-help"
            >
                @lang('manpleasure.cart-page.discreet-help') @lang('manpleasure.cart-page.discreet-always')
            </p>
        </div>
    </div>

    <dl class="msp-totals">
        <div class="msp-total-row">
            <dt>@lang('manpleasure.cart-page.subtotal')</dt>

            <dd v-text="money(subtotal)"></dd>
        </div>

        <div
            class="msp-total-row is-discount"
            v-if="hasDiscount"
        >
            <dt>@lang('manpleasure.cart-page.discount')</dt>

            <dd v-text="'−' + money(cart.discount_amount)"></dd>
        </div>

        <div
            class="msp-total-row"
            v-if="cart.have_stockable_items"
        >
            <dt>@lang('manpleasure.cart-page.shipping')</dt>

            <dd v-text="shippingText"></dd>
        </div>

        <div
            class="msp-total-row is-tax"
            v-if="parseFloat(cart.tax_total) > 0"
        >
            <dt>@lang('shop::app.checkout.cart.summary.tax')</dt>

            <dd v-text="money(cart.tax_total)"></dd>
        </div>

        <div class="msp-total-row is-grand">
            <dt>@lang('manpleasure.cart-page.total')</dt>

            <dd v-text="money(cart.grand_total)"></dd>
        </div>
    </dl>

    <p
        class="msp-total-note"
        v-if="cart.have_stockable_items && ! cart.free_shipping?.unlocked"
    >
        @lang('manpleasure.cart-page.shipping-note')
    </p>

    {!! view_render_event('bagisto.shop.checkout.cart.summary.proceed_to_checkout.before') !!}

    <a
        class="msp-checkout"
        href="{{ route('shop.checkout.onepage.index') }}"
    >
        <svg
            viewBox="0 0 24 24"
            width="18"
            height="18"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <rect x="5" y="11" width="14" height="10" rx="2" />
            <path d="M8 11V7a4 4 0 0 1 8 0v4" />
        </svg>

        @lang('manpleasure.cart-page.checkout')
    </a>

    {!! view_render_event('bagisto.shop.checkout.cart.summary.proceed_to_checkout.after') !!}

    @if ($paymentBadges->isNotEmpty())
        <ul
            class="msp-badges"
            aria-label="@lang('manpleasure.cart-page.payments')"
        >
            @foreach ($paymentBadges as $badge)
                <li>{{ $badge }}</li>
            @endforeach
        </ul>
    @endif

    <ul class="msp-trust">
        <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" />
                <path d="M3 8l9 5 9-5M12 13v8" />
            </svg>

            @lang('manpleasure.cart-page.trust-box')
        </li>

        <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="5" width="18" height="14" rx="2" />
                <path d="M3 10h18M7 15h4" />
            </svg>

            @lang('manpleasure.cart-page.trust-billing')
        </li>

        <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6l-8-3Z" />
                <path d="m9 12 2 2 4-4" />
            </svg>

            @lang('manpleasure.cart-page.trust-data')
        </li>
    </ul>
</aside>
