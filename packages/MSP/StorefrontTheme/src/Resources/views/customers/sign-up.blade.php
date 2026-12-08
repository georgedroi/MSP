<!-- SEO Meta Content -->
@push('meta')
    <meta
        name="description"
        content="@lang('shop::app.customers.signup-form.page-title')"
    />

    <meta
        name="keywords"
        content="@lang('shop::app.customers.signup-form.page-title')"
    />
@endPush

<x-shop::layouts
    :has-feature="false"
>
    <!-- Page Title -->
    <x-slot:title>
        @lang('shop::app.customers.signup-form.page-title')
    </x-slot>

    <x-shop::msp.auth tab="new">
        {!! view_render_event('bagisto.shop.customers.sign-up.logo.before') !!}

        {!! view_render_event('bagisto.shop.customers.sign-up.logo.after') !!}

        <p class="mp-register-step">@lang('manpleasure.register.step', ['step' => 1, 'total' => $verifies ? 3 : 2])</p>

        <h1 class="font-dmserif text-4xl max-md:text-3xl max-sm:text-xl">
            @lang('shop::app.customers.signup-form.page-title')
        </h1>

        <p class="mp-register-intro">
            @lang($verifies ? 'manpleasure.register.phone-intro-verify' : 'manpleasure.register.phone-intro')
        </p>

        <div class="mp-register">
            <x-shop::form :action="route('shop.customers.register.phone')">
                {!! view_render_event('bagisto.shop.customers.signup_form_controls.before') !!}

                <!-- Mobile Number -->
                <div class="mp-register-row">
                    <label
                        class="mp-register-label required"
                        for="phone"
                    >
                        @lang('manpleasure.phone.field')
                    </label>

                    <div class="mp-register-field">
                        <div class="mp-register-phone">
                            <span class="mp-register-prefix">+60</span>

                            <input type="hidden" name="country_code" value="60">

                            <x-shop::form.control-group.control
                                type="text"
                                id="phone"
                                name="phone"
                                rules="required"
                                inputmode="tel"
                                autocomplete="tel-national"
                                :value="old('phone')"
                                :label="trans('manpleasure.phone.field')"
                                :placeholder="trans('manpleasure.phone.placeholder')"
                                :aria-label="trans('manpleasure.phone.field')"
                                aria-required="true"
                            />
                        </div>

                        <x-shop::form.control-group.error control-name="phone" />
                    </div>
                </div>

                {!! view_render_event('bagisto.shop.customers.signup_form.phone.after') !!}

                <!-- Captcha -->
                @if (core()->getConfigData('customer.captcha.credentials.status'))
                    <div class="mp-register-row">
                        <span class="mp-register-label"></span>

                        <div class="mp-register-field">
                            {!! \Webkul\Customer\Facades\Captcha::render() !!}

                            <x-shop::form.control-group.error control-name="recaptcha_token" />
                        </div>
                    </div>
                @endif

                <div class="mp-register-row">
                    <span class="mp-register-label"></span>

                    <div class="mp-register-field">
                        <button
                            class="mp-register-submit"
                            type="submit"
                        >
                            @lang($verifies ? 'manpleasure.register.verify-button' : 'manpleasure.register.continue')
                        </button>
                    </div>
                </div>

                {!! view_render_event('bagisto.shop.customers.signup_form_controls.after') !!}
            </x-shop::form>
        </div>
    </x-shop::msp.auth>

    @push('scripts')
        {!! \Webkul\Customer\Facades\Captcha::renderJS() !!}
    @endpush
</x-shop::layouts>
