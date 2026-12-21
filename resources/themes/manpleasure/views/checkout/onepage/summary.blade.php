<section
    class="msp-co-summary"
    aria-labelledby="msp-summary-title"
>
    <div class="msp-co-summary-head">
        <h2
            class="msp-co-summary-title"
            id="msp-summary-title"
        >
            @lang('manpleasure.checkout-page.order-summary')
        </h2>

        <a
            href="{{ route('shop.checkout.cart.index') }}"
            class="msp-co-link"
            aria-label="@lang('manpleasure.checkout-page.edit-cart')"
        >
            @lang('manpleasure.checkout-page.edit')
        </a>
    </div>

    <ul class="msp-co-lines">
        <li
            class="msp-co-line"
            v-for="item in cart.items"
        >
            {!! view_render_event('bagisto.shop.checkout.onepage.summary.item_image.before') !!}

            <span class="msp-co-thumb">
                <img
                    :src="item.base_image.small_image_url"
                    :alt="item.base_image.alt || ''"
                    width="52"
                    height="52"
                    loading="lazy"
                >
            </span>

            {!! view_render_event('bagisto.shop.checkout.onepage.summary.item_image.after') !!}

            <span class="msp-co-line-body">
                {!! view_render_event('bagisto.shop.checkout.onepage.summary.item_name.before') !!}

                <span
                    class="msp-co-line-name"
                    v-text="item.name"
                ></span>

                {!! view_render_event('bagisto.shop.checkout.onepage.summary.item_name.after') !!}

                <span
                    class="msp-co-line-variant"
                    v-if="item.options?.length"
                    v-text="item.options.map(option => option.option_label).filter(label => label).join(' · ')"
                ></span>

                <span
                    class="msp-co-line-qty"
                    :aria-label="@js(trans('manpleasure.checkout-page.quantity', ['qty' => '__QTY__'])).replace('__QTY__', item.quantity)"
                    v-text="@js(trans('manpleasure.checkout-page.quantity-times', ['qty' => '__QTY__'])).replace('__QTY__', item.quantity)"
                ></span>
            </span>

            <span
                class="msp-co-line-total"
                v-text="money(displayTax.prices == 'including_tax' ? item.total_incl_tax : item.total)"
            ></span>
        </li>
    </ul>

    {!! view_render_event('bagisto.shop.checkout.onepage.summary.coupon.before') !!}

    <div class="msp-promo msp-co-promo">
        <label
            class="msp-label"
            for="msp-co-promo-code"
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
                :disabled="promo.isApplying"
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
                id="msp-co-promo-code"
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

    {!! view_render_event('bagisto.shop.checkout.onepage.summary.coupon.after') !!}

    <div
        class="mp-checkout-selection msp-co-selection"
        v-if="(cart.have_stockable_items && cart.shipping_method_title) || selectedPaymentLabel"
    >
        <p class="msp-co-eyebrow">
            @lang('manpleasure.checkout-payment.selected')
        </p>

        <div
            class="msp-co-row"
            v-if="cart.have_stockable_items && cart.shipping_method_title"
        >
            <span>@lang('manpleasure.checkout-payment.delivery')</span>

            <span v-text="cart.shipping_method_title"></span>
        </div>

        <div
            class="msp-co-row"
            v-if="selectedPaymentLabel"
        >
            <span>@lang('manpleasure.checkout-payment.payment')</span>

            <span v-text="selectedPaymentLabel"></span>
        </div>
    </div>

    <dl class="msp-co-totals">
        {!! view_render_event('bagisto.shop.checkout.onepage.summary.sub_total.before') !!}

        <div class="msp-co-row">
            <dt>@lang('manpleasure.cart-page.merchandise-subtotal')</dt>

            <dd v-text="money(displayTax.subtotal == 'including_tax' ? cart.sub_total_incl_tax : cart.sub_total)"></dd>
        </div>

        {!! view_render_event('bagisto.shop.checkout.onepage.summary.sub_total.after') !!}

        {!! view_render_event('bagisto.shop.checkout.onepage.summary.discount_amount.before') !!}

        <div
            class="msp-co-row msp-co-discount msp-co-promo"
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
            class="msp-co-row msp-co-discount"
            v-if="otherDiscount > 0"
        >
            <dt>@lang('manpleasure.cart-page.msp-discount')</dt>

            <dd v-text="'−' + money(otherDiscount)"></dd>
        </div>

        {!! view_render_event('bagisto.shop.checkout.onepage.summary.discount_amount.after') !!}

        {!! view_render_event('bagisto.shop.checkout.onepage.summary.delivery_charges.before') !!}

        <div
            class="msp-co-row"
            v-if="cart.have_stockable_items"
        >
            <dt>@lang('manpleasure.checkout-page.shipping')</dt>

            <dd
                v-if="cart.shipping_method"
                :class="{ 'msp-co-free': parseFloat(cart.shipping_amount || 0) <= 0 }"
                v-text="shippingPrice"
            ></dd>

            <dd
                class="msp-co-muted"
                v-else
            >
                @lang('manpleasure.checkout-page.shipping-next')
            </dd>
        </div>

        <div
            class="msp-co-row msp-co-discount"
            v-if="cart.have_stockable_items && shippingDiscount > 0"
        >
            <dt>@lang('manpleasure.checkout-page.shipping-discount')</dt>

            <dd v-text="'−' + money(shippingDiscount)"></dd>
        </div>

        {!! view_render_event('bagisto.shop.checkout.onepage.summary.delivery_charges.after') !!}

        {!! view_render_event('bagisto.shop.checkout.onepage.summary.tax.before') !!}

        <div
            class="msp-co-row"
            v-if="parseFloat(cart.tax_total || 0) > 0 && displayTax.subtotal != 'including_tax'"
        >
            <dt>@lang('manpleasure.checkout-page.tax')</dt>

            <dd v-text="money(cart.tax_total)"></dd>
        </div>

        {!! view_render_event('bagisto.shop.checkout.onepage.summary.tax.after') !!}

        {!! view_render_event('bagisto.shop.checkout.onepage.summary.grand_total.before') !!}

        <div class="msp-co-row msp-co-total">
            <dt>@lang('manpleasure.checkout-page.total')</dt>

            <dd v-text="money(cart.grand_total)"></dd>
        </div>

        {!! view_render_event('bagisto.shop.checkout.onepage.summary.grand_total.after') !!}
    </dl>
</section>
