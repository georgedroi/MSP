@push('meta')
    <meta name="description" content="@lang('shop::app.checkout.onepage.index.checkout')"/>

    <meta name="keywords" content="@lang('shop::app.checkout.onepage.index.checkout')"/>
@endPush

<x-shop::layouts
    :has-header="true"
    :has-feature="false"
    :has-footer="true"
    :has-side-menu="false"
    checkout="secure"
>
    <x-slot:title>
        @lang('shop::app.checkout.onepage.index.checkout')
    </x-slot>

    {!! view_render_event('bagisto.shop.checkout.onepage.header.before') !!}

    {!! view_render_event('bagisto.shop.checkout.onepage.header.after') !!}

    <div class="msp-co">
        {!! view_render_event('bagisto.shop.checkout.onepage.breadcrumbs.before') !!}

        {!! view_render_event('bagisto.shop.checkout.onepage.breadcrumbs.after') !!}

        <v-checkout>
            <x-shop::shimmer.checkout.onepage />
        </v-checkout>
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-checkout-template"
        >
            <template v-if="! cart">
                <x-shop::shimmer.checkout.onepage />
            </template>

            <template v-else>
                <div class="msp-co-title">
                    <h1
                        class="msp-co-h1"
                        tabindex="-1"
                        ref="title"
                    >
                        @lang('shop::app.checkout.onepage.index.checkout')
                    </h1>

                    <nav aria-label="@lang('manpleasure.checkout-page.steps')">
                        <ol class="msp-co-steps">
                            <li class="is-done">
                                <a
                                    href="{{ route('shop.checkout.cart.index') }}"
                                    class="msp-co-step"
                                >
                                    <span class="msp-co-dot" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5" /></svg>
                                    </span>

                                    <span>@lang('manpleasure.checkout-page.step-cart')</span>

                                    <span class="sr-only">@lang('manpleasure.checkout-page.step-done')</span>
                                </a>
                            </li>

                            <li
                                class="is-current"
                                aria-current="step"
                            >
                                <span class="msp-co-step">
                                    <span class="msp-co-dot" aria-hidden="true">2</span>

                                    <span>@lang('shop::app.checkout.onepage.index.checkout')</span>
                                </span>
                            </li>
                        </ol>
                    </nav>
                </div>

                <div class="msp-co-cols">
                    <div
                        class="msp-co-main"
                        id="steps-container"
                    >
                        @include('shop::checkout.onepage.address')

                        <template v-if="cart.have_stockable_items">
                            @include('shop::checkout.onepage.shipping')
                        </template>

                        <template v-if="['payment', 'review'].includes(currentStep)">
                            @include('shop::checkout.onepage.payment')
                        </template>

                        <section
                            class="msp-co-card"
                            id="msp-payment"
                            aria-labelledby="msp-payment-pending-title"
                            v-if="! ['payment', 'review'].includes(currentStep)"
                        >
                            <h2
                                class="msp-co-card-title"
                                id="msp-payment-pending-title"
                            >
                                @lang('manpleasure.checkout-page.payment-method')
                            </h2>

                            <p class="msp-co-muted">
                                @lang('manpleasure.checkout-page.payment-pending')
                            </p>
                        </section>

                        <x-shop::form
                            v-slot="{ meta, errors, handleSubmit }"
                            as="div"
                        >
                            <form
                                ref="confirmForm"
                                @submit="handleSubmit($event, placeOrderWithBilling)"
                                novalidate
                            >
                                <section
                                    class="msp-co-card"
                                    aria-labelledby="msp-billing-title"
                                    v-if="cart.is_guest && cart.have_stockable_items"
                                >
                                    <h2
                                        class="msp-co-card-title"
                                        id="msp-billing-title"
                                    >
                                        @lang('manpleasure.checkout-page.billing-address')
                                    </h2>

                                    <label class="msp-co-check">
                                        <input
                                            type="checkbox"
                                            v-model="billingSame"
                                        >

                                        <span>@lang('manpleasure.checkout-page.billing-same')</span>
                                    </label>

                                    <div
                                        class="msp-co-billing"
                                        v-if="! billingSame"
                                    >
                                        <v-msp-checkout-fields
                                            control-name="billing"
                                            part="all"
                                            :address="billingDraft"
                                        ></v-msp-checkout-fields>
                                    </div>
                                </section>

                                <div class="msp-co-actions">
                                    <a
                                        href="{{ route('shop.checkout.cart.index') }}"
                                        class="msp-co-back"
                                    >
                                        <span aria-hidden="true">&larr;</span> @lang('manpleasure.checkout-page.back-to-cart')
                                    </a>

                                    <div class="msp-co-cta">
                                        <button
                                            type="submit"
                                            class="msp-co-primary msp-co-pay"
                                            :class="{ 'is-off': ! canPlaceOrder, 'is-busy': isPlacingOrder }"
                                            :aria-disabled="! canPlaceOrder || isPlacingOrder ? 'true' : 'false'"
                                            aria-describedby="msp-place-legal"
                                        >
                                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2" /><path d="M8 11V7a4 4 0 0 1 8 0v4" /></svg>

                                            <span v-if="isPlacingOrder">@lang('manpleasure.checkout-page.placing')</span>

                                            <span v-else>@lang('manpleasure.checkout-page.place-order') &middot; <span v-text="money(cart.grand_total)"></span></span>
                                        </button>

                                        <p
                                            class="msp-co-hint"
                                            id="msp-place-hint"
                                            role="status"
                                            v-if="hint"
                                        >
                                            <template v-if="hint === 'delivery'">@lang('manpleasure.checkout-page.choose-delivery')</template>

                                            <template v-else-if="hint === 'payment'">@lang('manpleasure.checkout-page.choose-payment')</template>
                                        </p>

                                        <p
                                            class="msp-co-legal"
                                            id="msp-place-legal"
                                        >
                                            {!! trans('manpleasure.checkout-page.place-order-consent', [
                                                'terms' => '<a class="msp-co-link" href="'.e(route('shop.cms.page', 'terms-conditions')).'" target="_blank" rel="noopener">'.e(trans('manpleasure.checkout-page.terms')).'</a>',
                                                'privacy' => '<a class="msp-co-link" href="'.e(route('shop.cms.page', 'privacy-policy')).'" target="_blank" rel="noopener">'.e(trans('manpleasure.checkout-page.privacy')).'</a>',
                                            ]) !!}
                                        </p>
                                    </div>
                                </div>
                            </form>
                        </x-shop::form>
                    </div>

                    <aside class="msp-co-side">
                        @include('shop::checkout.onepage.summary')
                    </aside>
                </div>
            </template>
        </script>

        <script type="module">
            app.component('v-checkout', {
                template: '#v-checkout-template',

                data() {
                    return {
                        cart: null,

                        displayTax: {
                            prices: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_prices') }}",

                            subtotal: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_subtotal') }}",

                            shipping: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_shipping_amount') }}",
                        },

                        isPlacingOrder: false,

                        hint: null,

                        currentStep: 'address',

                        shippingMethods: null,

                        paymentMethods: null,

                        selectedPaymentMethod: null,

                        canPlaceOrder: false,

                        cartRequest: 0,

                        billingSame: true,

                        paymentLabels: @json(trans('manpleasure.checkout-payment.labels')),

                        freeLabel: @json(trans('manpleasure.checkout-page.free')),

                        promo: {
                            code: '',

                            message: '',

                            success: true,

                            isApplying: false,
                        },
                    }
                },

                computed: {
                    selectedPaymentLabel() {
                        if (! this.cart) {
                            return null;
                        }

                        if (this.selectedPaymentMethod && ['payment', 'review'].includes(this.currentStep)) {
                            return this.paymentLabels[this.selectedPaymentMethod] || this.cart.payment_method_label;
                        }

                        return this.cart.payment_method_label;
                    },

                    rates() {
                        return Object.values(this.shippingMethods || {}).flatMap(method => method.rates || []);
                    },

                    shippingPrice() {
                        return parseFloat(this.cart?.shipping_amount || 0) > 0 ? this.money(this.cart.shipping_amount) : this.freeLabel;
                    },

                    couponDiscount() {
                        return parseFloat(this.cart?.coupon_discount_amount || 0);
                    },

                    otherDiscount() {
                        return Math.max(0, parseFloat(this.cart?.items_discount_amount || 0) - this.couponDiscount);
                    },

                    shippingDiscount() {
                        return parseFloat(this.cart?.shipping_discount_amount || 0);
                    },

                    billingDraft() {
                        const address = this.cart?.billing_address;

                        if (! address || address.use_for_shipping) {
                            return {
                                id: 0,
                                company_name: '',
                                first_name: '',
                                last_name: '',
                                email: address?.email || '',
                                address: [],
                                country: address?.country || '',
                                state: '',
                                city: '',
                                postcode: '',
                                phone: address?.phone || '',
                            };
                        }

                        return address;
                    },
                },

                mounted() {
                    this.getCart();
                },

                methods: {
                    money(value) {
                        return 'RM' + Number(value || 0).toLocaleString('en-MY', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                        });
                    },

                    getCart() {
                        const request = ++this.cartRequest;

                        this.$axios.get("{{ route('shop.checkout.onepage.summary') }}")
                            .then(response => {
                                if (request !== this.cartRequest) {
                                    return;
                                }

                                this.cart = response.data.data;

                                if (! this.cart.billing_address?.use_for_shipping && this.cart.billing_address && this.cart.shipping_address) {
                                    this.billingSame = false;
                                }
                            })
                            .catch(() => {});
                    },

                    applyCoupon() {
                        const code = this.promo.code.trim();

                        if (! code || this.promo.isApplying) {
                            return;
                        }

                        this.promo.isApplying = true;

                        this.$axios.post("{{ route('shop.api.checkout.cart.coupon.apply') }}", { code })
                            .then(response => {
                                this.promo.success = true;

                                this.promo.message = response.data.message;

                                this.promo.code = '';

                                this.getCart();
                            })
                            .catch(error => {
                                this.promo.success = false;

                                this.promo.message = error.response?.data?.message || error.message;
                            })
                            .finally(() => {
                                this.promo.isApplying = false;
                            });
                    },

                    removeCoupon() {
                        if (this.promo.isApplying) {
                            return;
                        }

                        this.promo.isApplying = true;

                        this.$axios.delete("{{ route('shop.api.checkout.cart.coupon.remove') }}")
                            .then(response => {
                                this.promo.success = true;

                                this.promo.message = response.data.message;

                                this.getCart();
                            })
                            .catch(error => {
                                this.promo.success = false;

                                this.promo.message = error.response?.data?.message || error.message;
                            })
                            .finally(() => {
                                this.promo.isApplying = false;
                            });
                    },

                    stepForward(step) {
                        this.currentStep = step;

                        this.canPlaceOrder = false;

                        if (step === 'address') {
                            this.hint = null;
                        }

                        if (this.currentStep == 'shipping') {
                            this.shippingMethods = null;
                        } else if (this.currentStep == 'payment') {
                            this.paymentMethods = null;
                        }
                    },

                    stepProcessed(data) {
                        if (this.currentStep == 'shipping') {
                            this.shippingMethods = data;
                        } else if (this.currentStep == 'payment') {
                            this.paymentMethods = data;

                            if (this.hint === 'delivery') {
                                this.hint = null;
                            }
                        } else if (this.currentStep == 'review') {
                            this.canPlaceOrder = true;

                            this.hint = null;
                        }

                        this.getCart();
                    },

                    showMissingStep() {
                        if (this.currentStep === 'shipping') {
                            if (this.rates.length > 1) {
                                this.hint = 'delivery';

                                this.scrollTo('msp-delivery');
                            }

                            return;
                        }

                        if (this.currentStep === 'payment') {
                            this.hint = 'payment';

                            this.scrollTo('msp-payment');

                            return;
                        }

                        if (this.currentStep !== 'address') {
                            return;
                        }

                        const form = document.querySelector('form#msp-address-card, #msp-address-card form');

                        if (! form) {
                            this.scrollTo('msp-address-card');

                            return;
                        }

                        form.requestSubmit();

                        setTimeout(() => {
                            const invalid = document.querySelector('#steps-container [class*="border-red-500"]');

                            if (invalid) {
                                invalid.scrollIntoView({ behavior: 'smooth', block: 'center' });

                                invalid.focus?.({ preventScroll: true });
                            }
                        }, 150);
                    },

                    scrollTo(id) {
                        this.$nextTick(() => document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
                    },

                    setSelectedPaymentMethod(method) {
                        this.selectedPaymentMethod = method;
                    },

                    shippingParams() {
                        const address = this.cart.shipping_address;

                        return {
                            company_name: address.company_name || '',
                            first_name: address.first_name,
                            last_name: address.last_name,
                            email: address.email,
                            address: address.address,
                            country: address.country,
                            state: address.state,
                            city: address.city,
                            postcode: address.postcode,
                            phone: address.phone,
                        };
                    },

                    async placeOrderWithBilling(params, { setErrors }) {
                        if (this.isPlacingOrder) {
                            return;
                        }

                        if (! this.canPlaceOrder) {
                            this.showMissingStep();

                            return;
                        }

                        if (! this.cart.is_guest || ! this.cart.have_stockable_items || (this.billingSame && this.cart.billing_address?.use_for_shipping)) {
                            this.placeOrder();

                            return;
                        }

                        this.isPlacingOrder = true;

                        const method = Object.values(this.paymentMethods || {}).find(payment => payment.method === this.cart.payment_method);

                        const shippingMethod = this.cart.shipping_method;

                        const billing = this.billingSame
                            ? { ...this.shippingParams(), use_for_shipping: 1 }
                            : { ...params.billing, address: (params.billing.address || []).filter(line => line), use_for_shipping: 0 };

                        try {
                            await this.$axios.post("{{ route('shop.checkout.onepage.addresses.store') }}", {
                                billing,
                                shipping: this.billingSame ? undefined : this.shippingParams(),
                                delivery_note: this.cart.shipping_address?.delivery_note || '',
                            });

                            await this.$axios.post("{{ route('shop.checkout.onepage.shipping_methods.store') }}", { shipping_method: shippingMethod });

                            await this.$axios.post("{{ route('shop.checkout.onepage.payment_methods.store') }}", { payment: method });
                        } catch (error) {
                            this.isPlacingOrder = false;

                            if (error.response?.status == 422) {
                                setErrors(error.response.data.errors);

                                return;
                            }

                            this.$emitter.emit('add-flash', { type: 'error', message: error.response?.data?.message || @js(trans('shop::app.checkout.cart.specify-payment-method')) });

                            return;
                        }

                        this.isPlacingOrder = false;

                        this.placeOrder();
                    },

                    placeOrder() {
                        if (! this.canPlaceOrder || this.isPlacingOrder) {
                            return;
                        }

                        this.isPlacingOrder = true;

                        this.$axios.post('{{ route('shop.checkout.onepage.orders.store') }}', {
                                confirm_age: 1,
                                accept_terms: 1,
                            })
                            .then(response => {
                                if (response.data.data.redirect) {
                                    window.location.href = response.data.data.redirect_url;
                                } else if (response.data.data.message) {
                                    this.isPlacingOrder = false;

                                    this.$emitter.emit('add-flash', { type: 'warning', message: response.data.data.message });

                                    this.getCart();
                                } else {
                                    window.location.href = '{{ route('shop.checkout.onepage.success') }}';
                                }
                            })
                            .catch(error => {
                                this.isPlacingOrder = false;

                                this.$emitter.emit('add-flash', { type: 'error', message: error.response?.data?.message });
                            });
                    },
                },
            });
        </script>
    @endPushOnce
</x-shop::layouts>
