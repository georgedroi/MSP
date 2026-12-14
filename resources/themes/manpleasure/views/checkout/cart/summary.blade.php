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
        >

        <div>
            <label
                class="msp-discreet-title"
                for="msp-discreet"
            >
                @lang('manpleasure.cart-page.discreet')

                <span class="msp-free-tag">@lang('manpleasure.cart-page.free')</span>
            </label>
        </div>
    </div>

    <dl class="msp-totals">
        <div class="msp-total-row">
            <dt>@lang('manpleasure.cart-page.merchandise-subtotal')</dt>

            <dd v-text="money(subtotal)"></dd>
        </div>

        <div
            class="msp-total-row is-discount"
            v-if="automaticDiscount > 0"
        >
            <dt>@lang('manpleasure.cart-page.msp-discount')</dt>

            <dd v-text="'−' + money(automaticDiscount)"></dd>
        </div>

        <div
            class="msp-total-row is-discount is-promo"
            v-if="couponDiscount > 0"
        >
            <dt>
                @lang('manpleasure.cart-page.merchandise-discount')

                <span
                    v-if="cart.coupon_code"
                    v-text="'(' + cart.coupon_code + ')'"
                ></span>
            </dt>

            <dd v-text="'−' + money(couponDiscount)"></dd>
        </div>

        <div
            class="msp-total-row is-tax"
            v-if="productsTax > 0"
        >
            <dt>@lang('shop::app.checkout.cart.summary.tax')</dt>

            <dd v-text="money(productsTax)"></dd>
        </div>

        <div class="msp-total-row is-grand">
            <dt>@lang('manpleasure.cart-page.total')</dt>

            <dd v-text="money(productsTotal)"></dd>
        </div>
    </dl>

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
</aside>
