@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-checkout-address-form-template"
    >
        <div class="mt-2 max-md:mt-3">
            <x-shop::form.control-group class="hidden">
                <x-shop::form.control-group.control
                    type="text"
                    ::name="controlName + '.id'"
                    ::value="address.id"
                />
            </x-shop::form.control-group>

            <x-shop::form.control-group>
                <x-shop::form.control-group.label>
                    @lang('shop::app.checkout.onepage.address.company-name')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="text"
                    ::name="controlName + '.company_name'"
                    ::value="address.company_name"
                    :placeholder="trans('shop::app.checkout.onepage.address.company-name')"
                />
            </x-shop::form.control-group>

            {!! view_render_event('bagisto.shop.checkout.onepage.address.form.company_name.after') !!}

            <div class="grid grid-cols-2 gap-x-5 max-md:grid-cols-1">
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="required !mt-0">
                        @lang('shop::app.checkout.onepage.address.first-name')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.first_name'"
                        ::value="address.first_name"
                        rules="required"
                        :label="trans('shop::app.checkout.onepage.address.first-name')"
                        :placeholder="trans('shop::app.checkout.onepage.address.first-name')"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.first_name'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.first_name.after') !!}

                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="required !mt-0">
                        @lang('shop::app.checkout.onepage.address.last-name')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.last_name'"
                        ::value="address.last_name"
                        rules="required"
                        :label="trans('shop::app.checkout.onepage.address.last-name')"
                        :placeholder="trans('shop::app.checkout.onepage.address.last-name')"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.last_name'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.last_name.after') !!}
            </div>

            <x-shop::form.control-group>
                <x-shop::form.control-group.label class="required !mt-0">
                    @lang('shop::app.checkout.onepage.address.email')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="email"
                    ::name="controlName + '.email'"
                    ::value="address.email"
                    rules="required|email"
                    :label="trans('shop::app.checkout.onepage.address.email')"
                    placeholder="email@example.com"
                />

                <x-shop::form.control-group.error ::name="controlName + '.email'" />
            </x-shop::form.control-group>

            {!! view_render_event('bagisto.shop.checkout.onepage.address.form.email.after') !!}

            <x-shop::form.control-group>
                <x-shop::form.control-group.label class="required !mt-0">
                    @lang('shop::app.checkout.onepage.address.street-address')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="text"
                    ::name="controlName + '.address.[0]'"
                    ::value="address.address[0]"
                    rules="required|address"
                    :label="trans('shop::app.checkout.onepage.address.street-address')"
                    :placeholder="trans('shop::app.checkout.onepage.address.street-address')"
                />

                <x-shop::form.control-group.error
                    class="mb-2"
                    ::name="controlName + '.address.[0]'"
                />

                @if (core()->getConfigData('customer.address.information.street_lines') > 1)
                    @for ($i = 1; $i < core()->getConfigData('customer.address.information.street_lines'); $i++)
                        <x-shop::form.control-group.control
                            type="text"
                            ::name="controlName + '.address.[{{ $i }}]'"
                            rules="address"
                            :label="trans('shop::app.checkout.onepage.address.street-address')"
                            :placeholder="trans('shop::app.checkout.onepage.address.street-address')"
                        />

                        <x-shop::form.control-group.error
                            class="mb-2"
                            ::name="controlName + '.address.[{{ $i }}]'"
                        />
                    @endfor
                @endif
            </x-shop::form.control-group>

            {!! view_render_event('bagisto.shop.checkout.onepage.address.form.address.after') !!}

            <div class="grid grid-cols-2 gap-x-5 max-md:grid-cols-1">
                <x-shop::form.control-group class="!mb-4">
                    <x-shop::form.control-group.label class="{{ core()->isCountryRequired() ? 'required' : '' }} !mt-0">
                        @lang('shop::app.checkout.onepage.address.country')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="select"
                        ::name="controlName + '.country'"
                        ::value="address.country"
                        v-model="selectedCountry"
                        rules="{{ core()->isCountryRequired() ? 'required' : '' }}"
                        :label="trans('shop::app.checkout.onepage.address.country')"
                        :placeholder="trans('shop::app.checkout.onepage.address.country')"
                        @change="selectedState = ''"
                    >
                        <option value="">
                            @lang('shop::app.checkout.onepage.address.select-country')
                        </option>

                        <option
                            v-for="country in countries"
                            :value="country.code"
                        >
                            @{{ country.name }}
                        </option>
                    </x-shop::form.control-group.control>

                    <x-shop::form.control-group.error ::name="controlName + '.country'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.country.after') !!}

                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="{{ core()->isStateRequired() ? 'required' : '' }} !mt-0">
                        @lang('shop::app.checkout.onepage.address.state')
                    </x-shop::form.control-group.label>

                    <template v-if="states">
                        <template v-if="haveStates">
                            <x-shop::form.control-group.control
                                type="select"
                                ::name="controlName + '.state'"
                                rules="{{ core()->isStateRequired() ? 'required' : '' }}"
                                ::value="address.state"
                                v-model="selectedState"
                                :label="trans('shop::app.checkout.onepage.address.state')"
                                :placeholder="trans('shop::app.checkout.onepage.address.state')"
                            >
                                <option value="">
                                    @lang('shop::app.checkout.onepage.address.select-state')
                                </option>

                                <option
                                    v-for='(state, index) in states[selectedCountry]'
                                    :value="state.code"
                                >
                                    @{{ state.default_name }}
                                </option>
                            </x-shop::form.control-group.control>
                        </template>

                        <template v-else>
                            <x-shop::form.control-group.control
                                type="text"
                                ::name="controlName + '.state'"
                                ::value="address.state"
                                v-model="selectedState"
                                rules="{{ core()->isStateRequired() ? 'required' : '' }}"
                                :label="trans('shop::app.checkout.onepage.address.state')"
                                :placeholder="trans('shop::app.checkout.onepage.address.state')"
                            />
                        </template>
                    </template>

                    <x-shop::form.control-group.error ::name="controlName + '.state'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.state.after') !!}
            </div>

            <div class="grid grid-cols-2 gap-x-5 max-md:grid-cols-1">
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="required !mt-0">
                        @lang('shop::app.checkout.onepage.address.city')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.city'"
                        ::value="address.city"
                        rules="required"
                        :label="trans('shop::app.checkout.onepage.address.city')"
                        :placeholder="trans('shop::app.checkout.onepage.address.city')"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.city'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.city.after') !!}

                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="{{ core()->isPostCodeRequired() ? 'required' : '' }} !mt-0">
                        @lang('shop::app.checkout.onepage.address.postcode')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.postcode'"
                        ::value="address.postcode"
                        rules="{{ core()->isPostCodeRequired() ? 'required' : '' }}|postcode"
                        :label="trans('shop::app.checkout.onepage.address.postcode')"
                        :placeholder="trans('shop::app.checkout.onepage.address.postcode')"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.postcode'" />
                </x-shop::form.control-group>

                {!! view_render_event('bagisto.shop.checkout.onepage.address.form.postcode.after') !!}
            </div>

            <x-shop::form.control-group>
                <x-shop::form.control-group.label class="required !mt-0">
                    @lang('manpleasure.checkout-address.phone')
                </x-shop::form.control-group.label>

                <v-field
                    v-slot="{ value, errors, handleChange, handleBlur }"
                    :name="controlName + '.phone'"
                    :value="phoneDigits(address.phone)"
                    rules="required|phone"
                    label="@lang('manpleasure.checkout-address.phone')"
                >
                    <input
                        type="tel"
                        class="mp-checkout-phone mb-1.5 w-full rounded-lg border px-5 py-3 text-base font-normal text-gray-600 transition-all hover:border-gray-400 focus:border-gray-400 max-sm:px-4 max-md:py-2 max-sm:text-sm"
                        :class="[errors.length ? 'border !border-red-500 hover:border-red-500' : '']"
                        :name="controlName + '.phone'"
                        :value="formatPhone(value)"
                        inputmode="tel"
                        autocomplete="tel"
                        maxlength="16"
                        placeholder="@lang('manpleasure.checkout-address.phone-placeholder')"
                        aria-label="@lang('manpleasure.checkout-address.phone')"
                        @input="onPhoneInput($event, handleChange, value)"
                        @blur="handleBlur"
                    >
                </v-field>

                <x-shop::form.control-group.error ::name="controlName + '.phone'" />
            </x-shop::form.control-group>

            {!! view_render_event('bagisto.shop.checkout.onepage.address.form.phone.after') !!}
        </div>
    </script>

    <script type="module">
        app.component('v-checkout-address-form', {
            template: '#v-checkout-address-form-template',

            props: {
                controlName: {
                    type: String,
                    required: true,
                },

                address: {
                    type: Object,

                    default: () => ({
                        id: 0,
                        company_name: '',
                        first_name: '',
                        last_name: '',
                        email: '',
                        address: [],
                        country: '',
                        state: '',
                        city: '',
                        postcode: '',
                        phone: '',
                    }),
                },
            },

            data() {
                return {
                    selectedCountry: this.address.country,

                    selectedState: this.address.state,

                    countries: [],

                    states: null,
                }
            },

            computed: {
                haveStates() {
                    return !! this.states[this.selectedCountry]?.length;
                },
            },

            mounted() {
                this.getCountries();

                this.getStates();
            },

            methods: {
                getCountries() {
                    this.$axios.get("{{ route('shop.api.core.countries') }}")
                        .then(response => {
                            this.countries = response.data.data;

                            if (! this.selectedCountry && this.countries.length === 1) {
                                this.selectedCountry = this.countries[0].code;
                            }
                        })
                        .catch(() => {});
                },

                phoneDigits(text) {
                    const value = String(text ?? '').trim();

                    const digits = value.replace(/\D/g, '');

                    return (value.startsWith('+') ? '+' : '') + digits.slice(0, 13);
                },

                formatLocal(digits) {
                    const head = digits.startsWith('1') || digits.startsWith('01') ? (digits.startsWith('0') ? 3 : 2) : (digits.startsWith('0') ? 2 : 1);

                    const prefix = digits.slice(0, head);

                    const rest = digits.slice(head);

                    if (! rest) {
                        return prefix;
                    }

                    const split = rest.length > 7 ? 4 : 3;

                    return rest.length > split
                        ? `${prefix}-${rest.slice(0, split)} ${rest.slice(split)}`
                        : `${prefix}-${rest}`;
                },

                formatPhone(value) {
                    const number = this.phoneDigits(value);

                    if (number.startsWith('+60')) {
                        const local = number.slice(3);

                        return local ? `+60 ${this.formatLocal(local)}` : '+60';
                    }

                    if (number.startsWith('0')) {
                        return this.formatLocal(number);
                    }

                    return number;
                },

                onPhoneInput(event, handleChange, previous) {
                    const input = event.target;

                    const typed = input.value;

                    const caret = input.selectionStart ?? typed.length;

                    let before = typed.slice(0, caret).replace(/[^\d+]/g, '').length;

                    let number = this.phoneDigits(typed);

                    if (event.inputType?.startsWith('delete') && number === this.phoneDigits(previous)) {
                        const index = event.inputType === 'deleteContentBackward' ? before - 1 : before;

                        if (index >= 0 && index < number.length) {
                            number = number.slice(0, index) + number.slice(index + 1);

                            before = index;
                        }
                    }

                    handleChange(number);

                    const shown = this.formatPhone(number);

                    input.value = shown;

                    let position = 0;

                    for (let count = 0; position < shown.length && count < before; position++) {
                        if (/[\d+]/.test(shown[position])) {
                            count++;
                        }
                    }

                    input.setSelectionRange?.(position, position);
                },

                getStates() {
                    this.$axios.get("{{ route('shop.api.core.states') }}")
                        .then(response => {
                            this.states = response.data.data;
                        })
                        .catch(() => {});
                },
            }
        });
    </script>

    <script
        type="text/x-template"
        id="v-msp-checkout-fields-template"
    >
        <div class="msp-co-fields">
            <template v-if="part !== 'address'">
                <x-shop::form.control-group class="hidden">
                    <x-shop::form.control-group.control
                        type="hidden"
                        ::name="controlName + '.id'"
                        ::value="address.id"
                    />
                </x-shop::form.control-group>

                <div class="msp-co-grid-2">
                    <x-shop::form.control-group>
                        <x-shop::form.control-group.label class="required !mt-0" ::for="controlName + '-email'">
                            @lang('manpleasure.checkout-page.email')
                        </x-shop::form.control-group.label>

                        <x-shop::form.control-group.control
                            type="email"
                            ::name="controlName + '.email'"
                            ::value="address.email"
                            ::id="controlName + '-email'"
                            rules="required|email"
                            autocomplete="email"
                            :label="trans('manpleasure.checkout-page.email')"
                            placeholder="email@example.com"
                        />

                        <x-shop::form.control-group.error ::name="controlName + '.email'" />
                    </x-shop::form.control-group>

                    <x-shop::form.control-group>
                        <x-shop::form.control-group.label class="required !mt-0" ::for="controlName + '-phone'">
                            @lang('manpleasure.checkout-page.mobile')
                        </x-shop::form.control-group.label>

                        <v-field
                            v-slot="{ value, errors, handleChange, handleBlur }"
                            :name="controlName + '.phone'"
                            :value="phoneDigits(address.phone)"
                            rules="required|phone"
                            label="@lang('manpleasure.checkout-page.mobile')"
                        >
                            <input
                                type="tel"
                                class="mp-checkout-phone mb-1.5 w-full rounded-lg border px-5 py-3 text-base font-normal"
                                :class="[errors.length ? 'border !border-red-500 hover:border-red-500' : '']"
                                :name="controlName + '.phone'"
                                :id="controlName + '-phone'"
                                :value="formatPhone(value)"
                                inputmode="tel"
                                autocomplete="tel"
                                maxlength="16"
                                placeholder="@lang('manpleasure.checkout-page.mobile-placeholder')"
                                @input="onPhoneInput($event, handleChange, value)"
                                @blur="handleBlur"
                            >
                        </v-field>

                        <x-shop::form.control-group.error ::name="controlName + '.phone'" />
                    </x-shop::form.control-group>
                </div>
            </template>

            <template v-if="part !== 'contact'">
                <div class="msp-co-grid-2">
                    <x-shop::form.control-group>
                        <x-shop::form.control-group.label class="required !mt-0" ::for="controlName + '-first-name'">
                            @lang('manpleasure.checkout-page.first-name')
                        </x-shop::form.control-group.label>

                        <x-shop::form.control-group.control
                            type="text"
                            ::name="controlName + '.first_name'"
                            ::id="controlName + '-first-name'"
                            ::value="address.first_name"
                            rules="required"
                            autocomplete="given-name"
                            :label="trans('manpleasure.checkout-page.first-name')"
                        />

                        <x-shop::form.control-group.error ::name="controlName + '.first_name'" />
                    </x-shop::form.control-group>

                    <x-shop::form.control-group>
                        <x-shop::form.control-group.label class="required !mt-0" ::for="controlName + '-last-name'">
                            @lang('manpleasure.checkout-page.last-name')
                        </x-shop::form.control-group.label>

                        <x-shop::form.control-group.control
                            type="text"
                            ::name="controlName + '.last_name'"
                            ::id="controlName + '-last-name'"
                            ::value="address.last_name"
                            rules="required"
                            autocomplete="family-name"
                            :label="trans('manpleasure.checkout-page.last-name')"
                        />

                        <x-shop::form.control-group.error ::name="controlName + '.last_name'" />
                    </x-shop::form.control-group>
                </div>

                <p
                    class="msp-co-help msp-co-help-tight"
                    v-if="withNote"
                >
                    @lang('manpleasure.checkout-page.name-help')
                </p>

                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="required !mt-0" ::for="controlName + '-address-1'">
                        @lang('manpleasure.checkout-page.address-1')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.address.[0]'"
                        ::id="controlName + '-address-1'"
                        ::value="address.address?.[0]"
                        rules="required|address"
                        autocomplete="address-line1"
                        :label="trans('manpleasure.checkout-page.address-1')"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.address.[0]'" />
                </x-shop::form.control-group>

                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="!mt-0" ::for="controlName + '-address-2'">
                        @lang('manpleasure.checkout-page.address-2')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        ::name="controlName + '.address.[1]'"
                        ::id="controlName + '-address-2'"
                        ::value="address.address?.slice(1).join(', ')"
                        rules="address"
                        autocomplete="address-line2"
                        :label="trans('manpleasure.checkout-page.address-2')"
                    />

                    <x-shop::form.control-group.error ::name="controlName + '.address.[1]'" />
                </x-shop::form.control-group>

                <div class="msp-co-grid-3">
                    <x-shop::form.control-group>
                        <x-shop::form.control-group.label class="{{ core()->isPostCodeRequired() ? 'required' : '' }} !mt-0" ::for="controlName + '-postcode'">
                            @lang('manpleasure.checkout-page.postcode')
                        </x-shop::form.control-group.label>

                        <x-shop::form.control-group.control
                            type="text"
                            ::name="controlName + '.postcode'"
                            ::id="controlName + '-postcode'"
                            ::value="address.postcode"
                            rules="{{ core()->isPostCodeRequired() ? 'required' : '' }}|postcode"
                            inputmode="numeric"
                            autocomplete="postal-code"
                            :label="trans('manpleasure.checkout-page.postcode')"
                        />

                        <x-shop::form.control-group.error ::name="controlName + '.postcode'" />
                    </x-shop::form.control-group>

                    <x-shop::form.control-group>
                        <x-shop::form.control-group.label class="required !mt-0" ::for="controlName + '-city'">
                            @lang('manpleasure.checkout-page.city')
                        </x-shop::form.control-group.label>

                        <x-shop::form.control-group.control
                            type="text"
                            ::name="controlName + '.city'"
                            ::id="controlName + '-city'"
                            ::value="address.city"
                            rules="required"
                            autocomplete="address-level2"
                            :label="trans('manpleasure.checkout-page.city')"
                        />

                        <x-shop::form.control-group.error ::name="controlName + '.city'" />
                    </x-shop::form.control-group>

                    <x-shop::form.control-group>
                        <x-shop::form.control-group.label class="{{ core()->isStateRequired() ? 'required' : '' }} !mt-0" ::for="controlName + '-state'">
                            @lang('manpleasure.checkout-page.state')
                        </x-shop::form.control-group.label>

                        <x-shop::form.control-group.control
                            type="select"
                            ::name="controlName + '.state'"
                            ::id="controlName + '-state'"
                            ::value="address.state"
                            v-model="selectedState"
                            rules="{{ core()->isStateRequired() ? 'required' : '' }}"
                            autocomplete="address-level1"
                            :label="trans('manpleasure.checkout-page.state')"
                        >
                            <option value="">
                                @lang('manpleasure.checkout-page.select-state')
                            </option>

                            <option
                                v-for="state in (states?.[selectedCountry] || [])"
                                :value="state.code"
                                v-text="state.default_name"
                            ></option>
                        </x-shop::form.control-group.control>

                        <x-shop::form.control-group.error ::name="controlName + '.state'" />
                    </x-shop::form.control-group>
                </div>

                <x-shop::form.control-group
                    class="hidden"
                    v-if="countries.length <= 1"
                >
                    <x-shop::form.control-group.control
                        type="hidden"
                        ::name="controlName + '.country'"
                        ::value="selectedCountry"
                    />
                </x-shop::form.control-group>

                <x-shop::form.control-group v-else>
                    <x-shop::form.control-group.label class="{{ core()->isCountryRequired() ? 'required' : '' }} !mt-0" ::for="controlName + '-country'">
                        @lang('shop::app.checkout.onepage.address.country')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="select"
                        ::name="controlName + '.country'"
                        ::id="controlName + '-country'"
                        ::value="address.country"
                        v-model="selectedCountry"
                        rules="{{ core()->isCountryRequired() ? 'required' : '' }}"
                        :label="trans('shop::app.checkout.onepage.address.country')"
                        @change="selectedState = ''"
                    >
                        <option
                            v-for="country in countries"
                            :value="country.code"
                            v-text="country.name"
                        ></option>
                    </x-shop::form.control-group.control>

                    <x-shop::form.control-group.error ::name="controlName + '.country'" />
                </x-shop::form.control-group>

                <div
                    class="msp-co-field"
                    v-if="withNote"
                >
                    <label
                        class="msp-co-label"
                        for="msp-delivery-note"
                    >
                        @lang('manpleasure.checkout-page.delivery-note-optional')
                    </label>

                    <textarea
                        id="msp-delivery-note"
                        name="delivery_note"
                        class="msp-co-textarea"
                        rows="2"
                        maxlength="{{ \App\Services\CheckoutDeliveryNote::MAX_LENGTH }}"
                        placeholder="@lang('manpleasure.checkout-page.delivery-note-placeholder')"
                        :value="address.delivery_note || ''"
                    ></textarea>
                </div>
            </template>
        </div>
    </script>

    <script type="module">
        const mspAddressForm = app.component('v-checkout-address-form');

        app.component('v-msp-checkout-fields', {
            template: '#v-msp-checkout-fields-template',

            props: {
                ...mspAddressForm.props,

                part: {
                    type: String,
                    default: 'all',
                },

                withNote: {
                    type: Boolean,
                    default: false,
                },
            },

            data() {
                return {
                    ...mspAddressForm.data.call(this),

                    selectedCountry: this.address.country || @js(\App\Support\DeliveryCountries::default()),
                };
            },

            mounted() {
                if (this.part !== 'contact') {
                    this.getCountries();

                    this.getStates();
                }
            },

            methods: {
                ...mspAddressForm.methods,
            },
        });
    </script>
@endPushOnce
