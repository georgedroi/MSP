{!! view_render_event('bagisto.shop.checkout.onepage.payment_methods.before') !!}

<v-payment-methods
    :methods="paymentMethods"
    @payment-method-selected="setSelectedPaymentMethod"
    @processing="stepForward"
    :current="cart.payment_method"
    @processed="stepProcessed"
></v-payment-methods>

{!! view_render_event('bagisto.shop.checkout.onepage.payment_methods.after') !!}

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-payment-methods-template"
    >
        <section
            class="msp-co-card"
            id="msp-payment"
            aria-labelledby="msp-payment-title"
        >
            <fieldset class="msp-co-fieldset">
                <legend
                    class="msp-co-card-title"
                    id="msp-payment-title"
                >
                    @lang('manpleasure.checkout-page.payment-method')
                </legend>

                <p
                    class="msp-co-muted"
                    role="status"
                    v-if="! methods"
                >
                    @lang('manpleasure.checkout-page.delivery-loading')
                </p>

                <div
                    class="msp-co-options"
                    v-else
                >
                    {!! view_render_event('bagisto.shop.checkout.onepage.payment_method.accordion.before') !!}

                    <div
                        class="mp-payment-choice"
                        v-for="(payment, index) in methods"
                    >
                        {!! view_render_event('bagisto.shop.checkout.payment-method.before') !!}

                        <label
                            class="msp-co-option mp-payment-option"
                            :class="{ 'is-selected': selectedCode === payment.method }"
                            :for="payment.method"
                        >
                            <input
                                type="radio"
                                name="payment[method]"
                                :value="payment.method"
                                :id="payment.method"
                                :checked="selectedCode === payment.method"
                                @change="store(payment)"
                            >

                            <span
                                class="mp-payment-icon"
                                aria-hidden="true"
                            >
                                <svg
                                    v-if="payment.method.startsWith('duitnowqr')"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <rect x="3" y="3" width="7" height="7" rx="1.2" />
                                    <rect x="14" y="3" width="7" height="7" rx="1.2" />
                                    <rect x="3" y="14" width="7" height="7" rx="1.2" />
                                    <rect x="5.75" y="5.75" width="1.5" height="1.5" fill="currentColor" stroke="none" />
                                    <rect x="16.75" y="5.75" width="1.5" height="1.5" fill="currentColor" stroke="none" />
                                    <rect x="5.75" y="16.75" width="1.5" height="1.5" fill="currentColor" stroke="none" />
                                    <path d="M14 14h3v3M21 14v.01M14 21h.01M17.5 21H21v-3.5M17.5 17.5h.01" />
                                </svg>

                                <svg
                                    v-else-if="payment.method === 'tngewallet'"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <rect x="6" y="2.5" width="12" height="19" rx="2.5" />
                                    <path d="M10.5 5h3" />
                                    <rect x="9" y="8.5" width="6" height="6" rx="0.8" />
                                    <path d="M11.25 10.75h1.5v1.5h-1.5z" fill="currentColor" stroke="none" />
                                    <path d="M11 18.5h2" />
                                </svg>

                                <svg
                                    v-else
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path d="M3 9.5 12 4l9 5.5" />
                                    <path d="M4 10h16" />
                                    <path d="M6 10v7M10 10v7M14 10v7M18 10v7" />
                                    <path d="M3.5 20h17M4.5 17.5h15" />
                                </svg>
                            </span>

                            <span class="msp-co-option-body">
                                {!! view_render_event('bagisto.shop.checkout.onepage.payment-method.title.before') !!}

                                <span
                                    class="msp-co-option-title"
                                    v-text="label(payment)"
                                ></span>

                                {!! view_render_event('bagisto.shop.checkout.onepage.payment-method.title.after') !!}

                                <span
                                    class="msp-co-option-sub"
                                    v-if="payment.description"
                                    v-text="payment.description"
                                ></span>
                            </span>

                            <span
                                class="msp-co-tag"
                                v-if="tags[payment.method]"
                                v-text="tags[payment.method]"
                            ></span>
                        </label>

                        <div
                            class="msp-co-pay-details"
                            v-if="selectedCode === payment.method && (payment.instructions?.title || payment.qr_image)"
                        >
                            <p
                                class="msp-co-pay-details-title"
                                v-text="payment.instructions?.title ? payment.instructions.title : label(payment)"
                            ></p>

                            <p
                                v-if="payment.instructions?.value"
                                class="msp-co-pay-details-text"
                                v-text="payment.instructions.value"
                            ></p>

                            <img
                                v-if="payment.qr_image"
                                :src="payment.qr_image"
                                :alt="label(payment)"
                                class="msp-co-qr"
                                width="200"
                                height="200"
                            >

                            <p
                                v-if="payment.qr_image"
                                class="msp-co-muted"
                                v-text="payment.method === 'tngewallet' ? @js(trans('payment::app.tngewallet-scan')) : @js(trans('payment::app.duitnowqr-scan'))"
                            ></p>
                        </div>

                        {!! view_render_event('bagisto.shop.checkout.payment-method.after') !!}
                    </div>

                    {!! view_render_event('bagisto.shop.checkout.onepage.payment_method.accordion.after') !!}
                </div>
            </fieldset>

            <p class="msp-co-note">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6l-8-3Z" /><path d="m9 12 2 2 4-4" /></svg>

                @lang('manpleasure.checkout-page.payment-note')
            </p>
        </section>
    </script>

    <script type="module">
        app.component('v-payment-methods', {
            template: '#v-payment-methods-template',

            props: {
                methods: {
                    type: Object,
                    default: () => null,
                },

                current: {
                    type: String,
                    default: null,
                },
            },

            emits: ['payment-method-selected', 'processing', 'processed'],

            data() {
                return {
                    selectedCode: null,

                    labels: @json(trans('manpleasure.checkout-payment.labels')),

                    tags: @json(trans('manpleasure.checkout-page.tags')),
                };
            },

            mounted() {
                const previous = Object.values(this.methods || {}).find(method => method.method === this.current);

                if (previous) {
                    this.store(previous);
                }
            },

            methods: {
                label(payment) {
                    return this.labels[payment.method] || payment.method_title;
                },

                store(selectedMethod) {
                    this.selectedCode = selectedMethod.method;

                    this.$emit('payment-method-selected', selectedMethod.method);

                    this.$emit('processing', 'review');

                    this.$axios.post("{{ route('shop.checkout.onepage.payment_methods.store') }}", {
                            payment: selectedMethod
                        })
                        .then(response => {
                            this.$emit('processed', response.data.cart);
                        })
                        .catch(error => {
                            this.selectedCode = null;

                            this.$emit('processing', 'payment');

                            if (error.response?.data?.redirect_url) {
                                window.location.href = error.response.data.redirect_url;
                            }
                        });
                },
            },
        });
    </script>
@endPushOnce
