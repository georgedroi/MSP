<x-shop::layouts
    :has-header="false"
    :has-feature="false"
    :has-footer="false"
>
    <x-slot:title>
        @lang('manpleasure.register.details-title')
    </x-slot>

    <div class="container mt-20 max-1180:px-5 max-md:mt-12">
        <div class="flex items-center gap-x-14 max-[1180px]:gap-x-9">
            @include('manpleasure-storefront::auth-brand')
        </div>

        <div class="m-auto w-full max-w-[870px] rounded-xl border border-zinc-200 p-16 px-[90px] max-md:px-8 max-md:py-8 max-sm:border-none max-sm:p-0">
            <p class="mp-register-step">@lang('manpleasure.register.step', ['step' => $verified ? 3 : 2, 'total' => $verified ? 3 : 2])</p>

            <h1 class="font-dmserif text-4xl max-md:text-3xl max-sm:text-xl">
                @lang('manpleasure.register.details-title')
            </h1>

            <div class="mp-register">
                <x-shop::form :action="route('shop.customers.register.store')">
                    <div class="mp-register-row">
                        <span class="mp-register-label">@lang('manpleasure.phone.field')</span>

                        <div class="mp-register-field mp-register-number">
                            <strong>{{ $phone }}</strong>

                            @if ($verified)
                                <span class="mp-register-badge">@lang('manpleasure.register.verified')</span>
                            @endif

                            <a href="{{ route('shop.customers.register.index') }}">@lang('manpleasure.register.change-number')</a>
                        </div>
                    </div>

                    @foreach (['first_name' => ['first-name', 'given-name'], 'last_name' => ['last-name', 'family-name']] as $field => [$label, $autocomplete])
                        <div class="mp-register-row">
                            <label
                                class="mp-register-label required"
                                for="{{ $field }}"
                            >
                                @lang('manpleasure.register.'.$label)
                            </label>

                            <div class="mp-register-field">
                                <x-shop::form.control-group.control
                                    type="text"
                                    :id="$field"
                                    :name="$field"
                                    rules="required|max:100"
                                    :autocomplete="$autocomplete"
                                    :value="old($field)"
                                    :label="trans('manpleasure.register.'.$label)"
                                    aria-required="true"
                                />

                                <x-shop::form.control-group.error :control-name="$field" />
                            </div>
                        </div>
                    @endforeach

                    <div class="mp-register-row">
                        <label
                            class="mp-register-label required"
                            for="address_0"
                        >
                            @lang('manpleasure.register.address')
                        </label>

                        <div class="mp-register-field">
                            <input
                                type="text"
                                id="address_0"
                                name="address[0]"
                                value="{{ old('address.0') }}"
                                class="mp-register-input"
                                autocomplete="address-line1"
                                placeholder="@lang('manpleasure.register.address-1')"
                                maxlength="160"
                                required
                            >

                            <input
                                type="text"
                                name="address[1]"
                                value="{{ old('address.1') }}"
                                class="mp-register-input"
                                autocomplete="address-line2"
                                placeholder="@lang('manpleasure.register.address-2')"
                                aria-label="@lang('manpleasure.register.address-2')"
                                maxlength="160"
                            >

                            @error('address.0')
                                <p class="mp-register-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @foreach (['postcode' => ['postcode', 'postal-code', 'required|max:10'], 'city' => ['city', 'address-level2', 'required|max:100']] as $field => [$label, $autocomplete, $rules])
                        <div class="mp-register-row">
                            <label
                                class="mp-register-label required"
                                for="{{ $field }}"
                            >
                                @lang('manpleasure.register.'.$label)
                            </label>

                            <div class="mp-register-field">
                                <x-shop::form.control-group.control
                                    type="text"
                                    :id="$field"
                                    :name="$field"
                                    :rules="$rules"
                                    :autocomplete="$autocomplete"
                                    :value="old($field)"
                                    :label="trans('manpleasure.register.'.$label)"
                                    aria-required="true"
                                />

                                <x-shop::form.control-group.error :control-name="$field" />
                            </div>
                        </div>
                    @endforeach

                    <div class="mp-register-row">
                        <label
                            class="mp-register-label required"
                            for="state"
                        >
                            @lang('manpleasure.register.state')
                        </label>

                        <div class="mp-register-field">
                            <x-shop::form.control-group.control
                                type="select"
                                id="state"
                                name="state"
                                rules="required"
                                autocomplete="address-level1"
                                :value="old('state')"
                                :label="trans('manpleasure.register.state')"
                                aria-required="true"
                            >
                                <option value="">@lang('manpleasure.register.state-choose')</option>

                                @foreach ($states as $countryCode => $countryStates)
                                    <optgroup label="@lang('manpleasure.phone.country-'.strtolower($countryCode))">
                                        @foreach ($countryStates as $state)
                                            <option value="{{ $state->code }}">{{ $state->default_name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </x-shop::form.control-group.control>

                            <x-shop::form.control-group.error control-name="state" />
                        </div>
                    </div>

                    <div class="mp-register-row">
                        <label
                            class="mp-register-label required"
                            for="country"
                        >
                            @lang('manpleasure.register.country')
                        </label>

                        <div class="mp-register-field">
                            <x-shop::form.control-group.control
                                type="select"
                                id="country"
                                name="country"
                                rules="required"
                                autocomplete="country"
                                :value="old('country', $country)"
                                :label="trans('manpleasure.register.country')"
                                aria-required="true"
                            >
                                <option value="MY">@lang('manpleasure.phone.country-my')</option>
                                <option value="SG">@lang('manpleasure.phone.country-sg')</option>
                            </x-shop::form.control-group.control>

                            <x-shop::form.control-group.error control-name="country" />
                        </div>
                    </div>

                    <div class="mp-register-row">
                        <label
                            class="mp-register-label required"
                            for="email"
                        >
                            @lang('manpleasure.register.email')
                        </label>

                        <div class="mp-register-field">
                            <div class="mp-email-check">
                                <x-shop::form.control-group.control
                                    type="email"
                                    id="email"
                                    name="email"
                                    rules="required|email"
                                    autocomplete="email"
                                    :value="old('email')"
                                    :label="trans('manpleasure.register.email')"
                                    placeholder="email@example.com"
                                    aria-required="true"
                                    aria-describedby="email-check-status"
                                />

                                <v-register-email-check url="{{ route('shop.customers.register.email_check') }}"></v-register-email-check>
                            </div>

                            <x-shop::form.control-group.error control-name="email" />
                        </div>
                    </div>

                    <div class="mp-register-row">
                        <label
                            class="mp-register-label required"
                            for="password"
                        >
                            @lang('manpleasure.register.password')
                        </label>

                        <div class="mp-register-field">
                            <x-shop::form.control-group.control
                                type="password"
                                id="password"
                                name="password"
                                rules="required|min:6"
                                value=""
                                autocomplete="new-password"
                                :label="trans('manpleasure.register.password')"
                                :placeholder="trans('manpleasure.phone.password-placeholder')"
                                aria-required="true"
                            />

                            <x-shop::form.control-group.error control-name="password" />
                        </div>
                    </div>

                    <div class="mp-register-row">
                        <span class="mp-register-label"></span>

                        <div class="mp-register-field">
                            <button
                                class="mp-register-submit"
                                type="submit"
                            >
                                @lang('manpleasure.phone.register-button')
                            </button>

                            <p class="mp-register-terms">
                                @lang('manpleasure.phone.agreement')
                                <a href="{{ url('/page/terms-conditions') }}" target="_blank" rel="noopener">@lang('manpleasure.terms-conditions')</a>
                                @lang('manpleasure.phone.agreement-and')
                                <a href="{{ url('/page/privacy-policy') }}" target="_blank" rel="noopener">@lang('manpleasure.privacy-policy')</a>.
                            </p>
                        </div>
                    </div>
                </x-shop::form>
            </div>
        </div>

        <div class="mb-4 mt-8 text-center text-xs text-zinc-500" v-pre>
            @include('manpleasure-storefront::store-copyright')
        </div>
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-register-email-check-template"
        >
            <div class="mp-email-check__status">
                <span
                    v-if="state === 'available'"
                    class="mp-email-check__tick"
                    :style="tickStyle"
                    aria-hidden="true"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>
                </span>

                <p
                    id="email-check-status"
                    role="status"
                    aria-live="polite"
                    :class="state === 'taken' ? 'mp-email-check__message' : 'mp-email-check__hidden'"
                    v-text="message"
                ></p>
            </div>
        </script>

        <script type="module">
            app.component('v-register-email-check', {
                template: '#v-register-email-check-template',

                props: ['url'],

                data() {
                    return {
                        state: null,

                        message: '',

                        tickStyle: {},

                        timer: null,

                        checked: '',
                    };
                },

                mounted() {
                    this.onInput = (event) => event.target.id === 'email' && this.schedule(600);

                    this.onLeave = (event) => event.target.id === 'email' && this.schedule(0);

                    document.addEventListener('input', this.onInput);

                    document.addEventListener('focusout', this.onLeave);

                    if (this.value()) {
                        this.schedule(0);
                    }
                },

                beforeUnmount() {
                    document.removeEventListener('input', this.onInput);

                    document.removeEventListener('focusout', this.onLeave);
                },

                methods: {
                    value() {
                        return (document.getElementById('email')?.value ?? '').trim().toLowerCase();
                    },

                    schedule(delay) {
                        clearTimeout(this.timer);

                        const email = this.value();

                        if (email === this.checked && this.state) {
                            return;
                        }

                        this.reset();

                        if (! /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) {
                            return;
                        }

                        this.timer = setTimeout(() => this.check(email), delay);
                    },

                    check(email) {
                        this.$axios.post(this.url, { email })
                            .then((response) => {
                                const input = document.getElementById('email');

                                if (! input || this.value() !== email) {
                                    return;
                                }

                                this.checked = email;

                                this.state = response.data.available ? 'available' : 'taken';

                                this.message = response.data.message;

                                this.tickStyle = {
                                    top: input.offsetTop + 'px',
                                    height: input.offsetHeight + 'px',
                                };
                            })
                            .catch(() => this.reset());
                    },

                    reset() {
                        this.state = null;

                        this.message = '';

                        this.checked = '';
                    },
                },
            });
        </script>
    @endPushOnce
</x-shop::layouts>
