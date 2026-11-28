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
    :has-header="false"
    :has-feature="false"
    :has-footer="false"
>
    <!-- Page Title -->
    <x-slot:title>
        @lang('shop::app.customers.signup-form.page-title')
    </x-slot>

    <div class="container mt-20 max-1180:px-5 max-md:mt-12">
        {!! view_render_event('bagisto.shop.customers.sign-up.logo.before') !!}

        <!-- Company Logo -->
        <div class="flex items-center gap-x-14 max-[1180px]:gap-x-9">
            @include('manpleasure-storefront::auth-brand')
        </div>

        {!! view_render_event('bagisto.shop.customers.sign-up.logo.after') !!}

        <!-- Form Container -->
        <div class="m-auto w-full max-w-[870px] rounded-xl border border-zinc-200 p-16 px-[90px] max-md:px-8 max-md:py-8 max-sm:border-none max-sm:p-0">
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
                                <select
                                    name="country_code"
                                    aria-label="@lang('manpleasure.phone.country')"
                                >
                                    @foreach (['60' => 'manpleasure.phone.country-my', '65' => 'manpleasure.phone.country-sg'] as $code => $country)
                                        <option
                                            value="{{ $code }}"
                                            @selected((string) old('country_code', '60') === (string) $code)
                                        >
                                            @lang($country) +{{ $code }}
                                        </option>
                                    @endforeach
                                </select>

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

            <p class="mt-5 font-medium text-zinc-500 max-sm:text-center max-sm:text-sm">
                @lang('shop::app.customers.signup-form.account-exists')

                <a class="text-navyBlue"
                    href="{{ route('shop.customer.session.index') }}"
                >
                    @lang('shop::app.customers.signup-form.sign-in-button')
                </a>
            </p>
        </div>

        <div class="mb-4 mt-8 text-center text-xs text-zinc-500" v-pre>
            @include('manpleasure-storefront::store-copyright')
        </div>
    </div>

    @push('scripts')
        {!! \Webkul\Customer\Facades\Captcha::renderJS() !!}
    @endpush
</x-shop::layouts>
