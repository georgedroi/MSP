{!! view_render_event('bagisto.shop.checkout.onepage.address.guest.before') !!}

<v-checkout-address-guest
    :cart="cart"
    :current-step="currentStep"
    @processing="stepForward"
    @processed="stepProcessed"
></v-checkout-address-guest>

{!! view_render_event('bagisto.shop.checkout.onepage.address.guest.after') !!}

@include('shop::checkout.onepage.address.form')

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-checkout-address-guest-template"
    >
        <x-shop::form
            v-slot="{ meta, errors, handleSubmit }"
            as="div"
        >
            <form
                id="msp-address-card"
                ref="form"
                novalidate
                @submit="handleSubmit($event, addAddress)"
                @input="handleAddressChange"
                @change="handleAddressChange"
            >
                {!! view_render_event('bagisto.shop.checkout.onepage.address.guest.billing.before') !!}

                <section
                    class="msp-co-card"
                    id="msp-contact"
                    aria-labelledby="msp-contact-title"
                >
                    <div class="msp-co-card-head">
                        <h2
                            class="msp-co-card-title"
                            id="msp-contact-title"
                        >
                            @lang('manpleasure.checkout-page.contact')
                        </h2>

                        <p class="msp-co-card-aside">
                            @lang('manpleasure.checkout-page.have-account')

                            <a
                                href="{{ route('shop.customer.session.index') }}"
                                class="msp-co-link"
                            >
                                @lang('manpleasure.checkout-page.log-in')
                            </a>
                        </p>
                    </div>

                    <v-msp-checkout-fields
                        control-name="billing"
                        part="contact"
                        :address="startAddress"
                    ></v-msp-checkout-fields>

                    <p class="msp-co-help">
                        @lang('manpleasure.checkout-page.contact-help')
                    </p>

                    <div class="mp-checkout-account">
                        <label class="msp-co-check">
                            <input
                                type="checkbox"
                                name="create_account"
                                id="create_account"
                                value="1"
                                v-model="createAccount"
                            >

                            <span>@lang('manpleasure.checkout-account.create')</span>
                        </label>

                        <div
                            class="mp-checkout-account-fields"
                            v-if="createAccount"
                        >
                            <p class="mp-checkout-account-info">
                                @lang('manpleasure.checkout-account.info')
                            </p>

                            <div class="msp-co-grid-2">
                                <x-shop::form.control-group>
                                    <x-shop::form.control-group.label class="required !mt-0">
                                        @lang('manpleasure.checkout-account.password')
                                    </x-shop::form.control-group.label>

                                    <x-shop::form.control-group.control
                                        type="password"
                                        name="account_password"
                                        id="account_password"
                                        rules="required|min:{{ \App\Services\CheckoutAccount::MIN_PASSWORD }}"
                                        autocomplete="new-password"
                                        :label="trans('manpleasure.checkout-account.password')"
                                    />

                                    <x-shop::form.control-group.error control-name="account_password" />
                                </x-shop::form.control-group>

                                <x-shop::form.control-group>
                                    <x-shop::form.control-group.label class="required !mt-0">
                                        @lang('manpleasure.checkout-account.confirm-password')
                                    </x-shop::form.control-group.label>

                                    <x-shop::form.control-group.control
                                        type="password"
                                        name="account_password_confirmation"
                                        id="account_password_confirmation"
                                        rules="required|confirmed:@account_password"
                                        autocomplete="new-password"
                                        :label="trans('manpleasure.checkout-account.confirm-password')"
                                    />

                                    <x-shop::form.control-group.error control-name="account_password_confirmation" />
                                </x-shop::form.control-group>
                            </div>
                        </div>
                    </div>
                </section>

                <section
                    class="msp-co-card"
                    aria-labelledby="msp-shipping-title"
                >
                    <h2
                        class="msp-co-card-title"
                        id="msp-shipping-title"
                    >
                        <template v-if="cart.have_stockable_items">
                            @lang('manpleasure.checkout-page.shipping-address')
                        </template>

                        <template v-else>
                            @lang('shop::app.checkout.onepage.address.billing-address')
                        </template>
                    </h2>

                    <v-msp-checkout-fields
                        control-name="billing"
                        part="address"
                        :with-note="cart.have_stockable_items"
                        :address="startAddress"
                    ></v-msp-checkout-fields>

                    <p
                        class="msp-co-saving"
                        role="status"
                        v-if="isStoring"
                    >
                        @lang('manpleasure.checkout-page.delivery-loading')
                    </p>
                </section>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.guest.billing.after') !!}
            </form>
        </x-shop::form>
    </script>

    <script type="module">
        app.component('v-checkout-address-guest', {
            template: '#v-checkout-address-guest-template',

            props: ['cart', 'currentStep'],

            emits: ['processing', 'processed'],

            data() {
                return {
                    createAccount: false,

                    isStoring: false,

                    saveTimer: null,

                    lastSaved: null,
                }
            },

            computed: {
                startAddress() {
                    return this.cart.shipping_address || this.cart.billing_address || undefined;
                },
            },

            mounted() {
                if (this.cart.billing_address) {
                    setTimeout(() => {
                        if (this.currentStep === 'address' && this.formComplete()) {
                            this.$refs.form?.requestSubmit();
                        }
                    }, 900);
                }
            },

            methods: {
                formComplete() {
                    const form = this.$refs.form;

                    if (! form) {
                        return false;
                    }

                    const data = new FormData(form);

                    const filled = name => String(data.get(name) ?? '').trim() !== '';

                    return ['billing.first_name', 'billing.last_name', 'billing.email', 'billing.address.[0]', 'billing.city', 'billing.postcode', 'billing.state', 'billing.phone'].every(filled)
                        && /^\S+@\S+\.\S+$/.test(String(data.get('billing.email')))
                        && String(data.get('billing.phone')).replace(/\D/g, '').length >= 9
                        && (! this.createAccount || (filled('account_password') && data.get('account_password') === data.get('account_password_confirmation')));
                },

                snapshot() {
                    return JSON.stringify([...new FormData(this.$refs.form).entries()]);
                },

                addAddress(params, { setErrors }) {
                    clearTimeout(this.saveTimer);

                    this.isStoring = true;

                    params.billing.use_for_shipping = 1;

                    params.billing.address = (params.billing.address || []).filter(line => String(line ?? '').trim() !== '');

                    params.create_account = this.createAccount ? 1 : 0;

                    params.delivery_note = this.$refs.form.querySelector('[name="delivery_note"]')?.value || '';

                    this.lastSaved = this.snapshot();

                    this.moveToNextStep();

                    this.$axios.post('{{ route('shop.checkout.onepage.addresses.store') }}', params)
                        .then((response) => {
                            this.isStoring = false;

                            if (response.data.data.redirect_url) {
                                window.location.href = response.data.data.redirect_url;
                            } else if (this.cart.have_stockable_items) {
                                this.$emit('processed', response.data.data.shippingMethods ?? response.data.data);
                            } else {
                                this.$emit('processed', response.data.data.payment_methods ?? response.data.data);
                            }
                        })
                        .catch(error => {
                            this.isStoring = false;

                            this.lastSaved = null;

                            this.$emit('processing', 'address');

                            if (error.response?.status == 422) {
                                setErrors(error.response.data.errors);
                            }
                        });
                },

                handleAddressChange(event) {
                    if (event?.target?.closest('.msp-co-check') && event.type === 'input') {
                        return;
                    }

                    clearTimeout(this.saveTimer);

                    this.saveTimer = setTimeout(() => {
                        if (this.lastSaved === this.snapshot()) {
                            return;
                        }

                        this.$emit('processing', 'address');

                        if (this.formComplete()) {
                            this.$refs.form?.requestSubmit();
                        }
                    }, 700);
                },

                moveToNextStep() {
                    if (this.cart.have_stockable_items) {
                        this.$emit('processing', 'shipping');
                    } else {
                        this.$emit('processing', 'payment');
                    }
                }
            }
        });
    </script>
@endPushOnce
