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
                        v-text="screen === 'payment' ? @js(trans('manpleasure.checkout-page.title-payment')) : @js(trans('manpleasure.checkout-page.title-details'))"
                    ></h1>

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
                                :class="screen === 'details' ? 'is-current' : 'is-done'"
                                :aria-current="screen === 'details' ? 'step' : null"
                            >
                                <span class="msp-co-step">
                                    <span class="msp-co-dot" aria-hidden="true">
                                        <template v-if="screen === 'details'">2</template>

                                        <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5" /></svg>
                                    </span>

                                    <span>@lang('manpleasure.checkout-page.step-details')</span>

                                    <span
                                        class="sr-only"
                                        v-if="screen !== 'details'"
                                    >@lang('manpleasure.checkout-page.step-done')</span>
                                </span>
                            </li>

                            <li
                                :class="{ 'is-current': screen === 'payment' }"
                                :aria-current="screen === 'payment' ? 'step' : null"
                            >
                                <span class="msp-co-step">
                                    <span class="msp-co-dot" aria-hidden="true">3</span>

                                    <span>@lang('manpleasure.checkout-page.step-payment')</span>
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
                        <div v-show="screen === 'details'">
                            @include('shop::checkout.onepage.address')

                            <template v-if="cart.have_stockable_items">
                                @include('shop::checkout.onepage.shipping')
                            </template>

                            <div class="msp-co-actions">
                                <a
                                    href="{{ route('shop.checkout.cart.index') }}"
                                    class="msp-co-back"
                                >
                                    <span aria-hidden="true">&larr;</span> @lang('manpleasure.checkout-page.back-to-cart')
                                </a>

                                <div class="msp-co-cta">
                                    <button
                                        type="button"
                                        class="msp-co-primary"
                                        :class="{ 'is-busy': isContinuing }"
                                        @click="continueToPayment"
                                    >
                                        @lang('manpleasure.checkout-page.continue') <span aria-hidden="true">&rarr;</span>
                                    </button>

                                    <p
                                        class="msp-co-hint"
                                        role="status"
                                        v-if="deliveryHint"
                                    >
                                        @lang('manpleasure.checkout-page.choose-delivery')
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div v-if="screen === 'payment'">
                            <section
                                class="msp-co-card"
                                aria-labelledby="msp-review-title"
                            >
                                <h2
                                    class="msp-co-card-title"
                                    id="msp-review-title"
                                >
                                    @lang('manpleasure.checkout-page.review')
                                </h2>

                                <dl class="msp-co-review">
                                    <div class="msp-co-review-row">
                                        <dt>@lang('manpleasure.checkout-page.contact')</dt>

                                        <dd>
                                            <span v-text="cart.billing_address?.email"></span>

                                            <span
                                                class="msp-co-muted"
                                                v-text="cart.billing_address?.phone"
                                            ></span>
                                        </dd>

                                        <a
                                            href="#msp-contact"
                                            class="msp-co-link"
                                            @click.prevent="goToDetails('msp-contact')"
                                        >
                                            @lang('manpleasure.checkout-page.change')
                                        </a>
                                    </div>

                                    <div
                                        class="msp-co-review-row"
                                        v-if="cart.shipping_address"
                                    >
                                        <dt>@lang('manpleasure.checkout-page.ship-to')</dt>

                                        <dd>
                                            <span v-text="cart.shipping_address.first_name + ' ' + cart.shipping_address.last_name"></span>

                                            <span
                                                class="msp-co-muted"
                                                v-text="addressLine(cart.shipping_address)"
                                            ></span>
                                        </dd>

                                        <a
                                            href="#msp-address-card"
                                            class="msp-co-link"
                                            @click.prevent="goToDetails('msp-address-card')"
                                        >
                                            @lang('manpleasure.checkout-page.change')
                                        </a>
                                    </div>

                                    <div
                                        class="msp-co-review-row"
                                        v-if="cart.have_stockable_items && cart.shipping_method"
                                    >
                                        <dt>@lang('manpleasure.checkout-page.delivery')</dt>

                                        <dd>
                                            <span>
                                                <span v-text="cart.shipping_method_title"></span>
                                                &middot;
                                                <span v-text="shippingPrice"></span>
                                            </span>

                                            <span class="msp-co-muted">
                                                <template v-if="selectedRate?.method_description">
                                                    <span v-text="selectedRate.method_description"></span> &middot;
                                                </template>

                                                @lang('manpleasure.checkout-page.discreet-box')
                                            </span>
                                        </dd>

                                        <a
                                            href="#msp-delivery"
                                            class="msp-co-link"
                                            v-if="rates.length > 1"
                                            @click.prevent="goToDetails('msp-delivery')"
                                        >
                                            @lang('manpleasure.checkout-page.change')
                                        </a>
                                    </div>
                                </dl>
                            </section>

                            <template v-if="['payment', 'review'].includes(currentStep)">
                                @include('shop::checkout.onepage.payment')
                            </template>

                            <x-shop::form
                                v-slot="{ meta, errors, handleSubmit }"
                                as="div"
                            >
                                <form
                                    ref="confirmForm"
                                    @submit="handleSubmit($event, placeOrderWithBilling)"
                                    novalidate
                                >
                                    <fieldset class="msp-co-card">
                                        <legend class="msp-co-card-title">
                                            @lang('manpleasure.checkout-page.confirmations')
                                        </legend>

                                        <template v-if="cart.is_guest && cart.have_stockable_items">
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
                                                <h3 class="msp-co-subtitle">
                                                    @lang('manpleasure.checkout-page.billing-address')
                                                </h3>

                                                <v-msp-checkout-fields
                                                    control-name="billing"
                                                    part="all"
                                                    :address="billingDraft"
                                                ></v-msp-checkout-fields>
                                            </div>
                                        </template>

                                        <label class="msp-co-check">
                                            <input
                                                type="checkbox"
                                                id="msp-confirm-age"
                                                v-model="confirmAge"
                                                required
                                            >

                                            <span>@lang('manpleasure.checkout-page.confirm-age')</span>
                                        </label>

                                        <label class="msp-co-check">
                                            <input
                                                type="checkbox"
                                                id="msp-accept-terms"
                                                v-model="acceptTerms"
                                                required
                                            >

                                            <span>{!! trans('manpleasure.checkout-page.accept-terms', [
                                                'terms' => '<a class="msp-co-link" href="'.e(route('shop.cms.page', 'terms-conditions')).'" target="_blank" rel="noopener">'.e(trans('manpleasure.checkout-page.terms')).'</a>',
                                                'privacy' => '<a class="msp-co-link" href="'.e(route('shop.cms.page', 'privacy-policy')).'" target="_blank" rel="noopener">'.e(trans('manpleasure.checkout-page.privacy')).'</a>',
                                            ]) !!}</span>
                                        </label>
                                    </fieldset>

                                    <div class="msp-co-actions">
                                        <a
                                            href="#msp-contact"
                                            class="msp-co-back"
                                            @click.prevent="goToDetails()"
                                        >
                                            <span aria-hidden="true">&larr;</span> @lang('manpleasure.checkout-page.back-to-details')
                                        </a>

                                        <div class="msp-co-cta">
                                            <button
                                                type="submit"
                                                class="msp-co-primary msp-co-pay"
                                                :class="{ 'is-off': ! confirmed || ! canPlaceOrder, 'is-busy': isPlacingOrder }"
                                                :aria-disabled="! confirmed || ! canPlaceOrder || isPlacingOrder ? 'true' : 'false'"
                                                aria-describedby="msp-confirm-hint"
                                            >
                                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2" /><path d="M8 11V7a4 4 0 0 1 8 0v4" /></svg>

                                                <span v-if="isPlacingOrder">@lang('manpleasure.checkout-page.placing')</span>

                                                <span v-else>@lang('manpleasure.checkout-page.place-order') &middot; <span v-text="money(cart.grand_total)"></span></span>
                                            </button>

                                            <p
                                                class="msp-co-hint"
                                                id="msp-confirm-hint"
                                                role="status"
                                                v-if="! confirmed"
                                            >
                                                @lang('manpleasure.checkout-page.confirm-required')
                                            </p>
                                        </div>
                                    </div>
                                </form>
                            </x-shop::form>
                        </div>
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

                        screen: 'details',

                        isPlacingOrder: false,

                        isContinuing: false,

                        continueRequested: false,

                        deliveryHint: false,

                        currentStep: 'address',

                        shippingMethods: null,

                        paymentMethods: null,

                        selectedPaymentMethod: null,

                        canPlaceOrder: false,

                        cartRequest: 0,

                        billingSame: true,

                        confirmAge: false,

                        acceptTerms: false,

                        states: {},

                        paymentLabels: @json(trans('manpleasure.checkout-payment.labels')),

                        freeLabel: @json(trans('manpleasure.checkout-page.free')),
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

                    confirmed() {
                        return this.confirmAge && this.acceptTerms;
                    },

                    rates() {
                        return Object.values(this.shippingMethods || {}).flatMap(method => method.rates || []);
                    },

                    selectedRate() {
                        return this.rates.find(rate => rate.method === this.cart?.shipping_method) || null;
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

                    this.getStates();
                },

                methods: {
                    money(value) {
                        return 'RM' + Number(value || 0).toLocaleString('en-MY', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                        });
                    },

                    stateName(country, code) {
                        return (this.states[country] || []).find(state => state.code === code)?.default_name || code;
                    },

                    addressLine(address) {
                        return [
                            ...(address.address || []).filter(line => line),
                            [address.postcode, address.city].filter(part => part).join(' '),
                            this.stateName(address.country, address.state),
                        ].filter(part => part).join(', ');
                    },

                    getStates() {
                        this.$axios.get("{{ route('shop.api.core.states') }}")
                            .then(response => {
                                this.states = response.data.data;
                            })
                            .catch(() => {});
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

                    stepForward(step) {
                        this.currentStep = step;

                        this.canPlaceOrder = false;

                        if (step === 'address') {
                            this.deliveryHint = false;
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

                            if (this.continueRequested && this.rates.length > 1) {
                                this.continueRequested = false;

                                this.isContinuing = false;

                                this.deliveryHint = true;

                                this.scrollTo('msp-delivery');
                            }
                        } else if (this.currentStep == 'payment') {
                            this.paymentMethods = data;

                            this.deliveryHint = false;

                            if (this.continueRequested) {
                                this.showPayment();
                            }
                        } else if (this.currentStep == 'review') {
                            this.canPlaceOrder = true;
                        }

                        this.getCart();
                    },

                    continueToPayment() {
                        if (['payment', 'review'].includes(this.currentStep) && this.paymentMethods) {
                            this.showPayment();

                            return;
                        }

                        if (this.currentStep === 'shipping' && this.shippingMethods) {
                            this.deliveryHint = true;

                            this.scrollTo('msp-delivery');

                            return;
                        }

                        const form = document.querySelector('form#msp-address-card, #msp-address-card form');

                        if (! form) {
                            return;
                        }

                        this.continueRequested = true;

                        this.isContinuing = true;

                        form.requestSubmit();

                        setTimeout(() => {
                            const invalid = document.querySelector('#steps-container [class*="border-red-500"]');

                            if (invalid) {
                                this.continueRequested = false;

                                this.isContinuing = false;

                                invalid.scrollIntoView({ behavior: 'smooth', block: 'center' });

                                invalid.focus?.({ preventScroll: true });
                            }
                        }, 150);
                    },

                    showPayment() {
                        this.continueRequested = false;

                        this.isContinuing = false;

                        this.screen = 'payment';

                        this.$nextTick(() => {
                            window.scrollTo({ top: 0, behavior: 'smooth' });

                            this.$refs.title?.focus({ preventScroll: true });
                        });
                    },

                    goToDetails(target = null) {
                        this.screen = 'details';

                        this.$nextTick(() => {
                            if (target) {
                                this.scrollTo(target);
                            } else {
                                window.scrollTo({ top: 0, behavior: 'smooth' });

                                this.$refs.title?.focus({ preventScroll: true });
                            }
                        });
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
                        if (! this.confirmed) {
                            document.getElementById(this.confirmAge ? 'msp-accept-terms' : 'msp-confirm-age')?.focus();

                            return;
                        }

                        if (! this.canPlaceOrder || this.isPlacingOrder) {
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
                        if (! this.confirmed || ! this.canPlaceOrder || this.isPlacingOrder) {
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
