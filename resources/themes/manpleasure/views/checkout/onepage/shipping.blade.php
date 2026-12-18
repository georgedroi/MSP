{!! view_render_event('bagisto.shop.checkout.onepage.shipping_methods.before') !!}

<v-shipping-methods
    :methods="shippingMethods"
    :current-step="currentStep"
    @processing="stepForward"
    @processed="stepProcessed"
></v-shipping-methods>

{!! view_render_event('bagisto.shop.checkout.onepage.shipping_methods.after') !!}

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-shipping-methods-template"
    >
        <section
            class="msp-co-card"
            id="msp-delivery"
            v-if="methods && rateCount !== 1"
            aria-labelledby="msp-delivery-title"
        >
            <fieldset class="msp-co-fieldset">
                <legend
                    class="msp-co-card-title"
                    id="msp-delivery-title"
                >
                    @lang('manpleasure.checkout-page.delivery-method')
                </legend>

                <p
                    class="msp-co-muted"
                    v-if="currentStep === 'address'"
                >
                    @lang('manpleasure.checkout-page.delivery-pending')
                </p>

                <p
                    class="msp-co-muted"
                    role="status"
                    v-else-if="! methods"
                >
                    @lang('manpleasure.checkout-page.delivery-loading')
                </p>

                <div
                    class="msp-co-options"
                    v-else
                >
                    <template v-for="method in methods">
                        {!! view_render_event('bagisto.shop.checkout.onepage.shipping_method.before') !!}

                        <label
                            class="msp-co-option"
                            :class="{ 'is-selected': chosen === rate.method }"
                            v-for="rate in method.rates"
                        >
                            <input
                                type="radio"
                                name="shipping_method"
                                :id="rate.method"
                                :value="rate.method"
                                :checked="chosen === rate.method"
                                @change="store(rate.method)"
                            >

                            <span class="msp-co-option-body">
                                <span
                                    class="msp-co-option-title"
                                    v-text="rate.method_title"
                                ></span>

                                <span
                                    class="msp-co-option-sub"
                                    v-text="rate.method_description"
                                    v-if="rate.method_description && rate.method_description !== rate.method_title"
                                ></span>
                            </span>

                            <span
                                class="msp-co-option-price"
                                v-text="price(rate)"
                            ></span>
                        </label>

                        {!! view_render_event('bagisto.shop.checkout.onepage.shipping_method.after') !!}
                    </template>
                </div>
            </fieldset>

            <p class="msp-co-note">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" /><path d="m3 8 9 5 9-5M12 13v8" /></svg>

                @lang('manpleasure.checkout-page.discreet-ship')
            </p>
        </section>
    </script>

    <script type="module">
        app.component('v-shipping-methods', {
            template: '#v-shipping-methods-template',

            props: {
                methods: {
                    type: Object,
                    default: () => null,
                },

                currentStep: {
                    type: String,
                    default: 'address',
                },
            },

            emits: ['processing', 'processed'],

            data() {
                return {
                    chosen: null,

                    freeLabel: @json(trans('manpleasure.checkout-page.free')),
                };
            },

            watch: {
                methods: {
                    immediate: true,

                    handler(methods) {
                        const rates = Object.values(methods || {}).flatMap((method) => method.rates || []);

                        this.chosen = null;

                        if (rates.length === 1) {
                            this.store(rates[0].method);
                        }
                    },
                },
            },

            computed: {
                rateCount() {
                    return Object.values(this.methods || {}).flatMap((method) => method.rates || []).length;
                },
            },

            methods: {
                price(rate) {
                    const value = parseFloat(rate.base_price ?? rate.price ?? 0);

                    if (value <= 0) {
                        return this.freeLabel;
                    }

                    return 'RM' + value.toLocaleString('en-MY', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2,
                    });
                },

                store(selectedMethod) {
                    this.chosen = selectedMethod;

                    this.$emit('processing', 'payment');

                    this.$axios.post("{{ route('shop.checkout.onepage.shipping_methods.store') }}", {
                            shipping_method: selectedMethod,
                        })
                        .then(response => {
                            if (response.data.redirect_url) {
                                window.location.href = response.data.redirect_url;
                            } else {
                                this.$emit('processed', response.data.payment_methods);
                            }
                        })
                        .catch(error => {
                            this.chosen = null;

                            this.$emit('processing', 'shipping');

                            if (error.response?.data?.redirect_url) {
                                window.location.href = error.response.data.redirect_url;
                            }
                        });
                },
            },
        });
    </script>
@endPushOnce
