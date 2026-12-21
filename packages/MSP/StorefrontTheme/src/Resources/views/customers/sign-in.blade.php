<!-- SEO Meta Content -->
@push('meta')
    <meta name="description" content="@lang('shop::app.customers.login-form.page-title')"/>

    <meta name="keywords" content="@lang('shop::app.customers.login-form.page-title')"/>
@endPush

<x-shop::layouts
    :has-feature="false"
>
    <!-- Page Title -->
    <x-slot:title>
        @lang('shop::app.customers.login-form.page-title')
    </x-slot>

    <x-shop::msp.auth tab="in">
        {!! view_render_event('bagisto.shop.customers.login.logo.before') !!}

        {!! view_render_event('bagisto.shop.customers.login.logo.after') !!}

        <h1 class="font-dmserif text-4xl max-md:text-3xl max-sm:text-xl">
            @lang('shop::app.customers.login-form.page-title')
        </h1>

        <p class="mt-4 text-xl text-zinc-500 max-sm:mt-0 max-sm:text-sm">
            @lang('manpleasure.phone.login-intro')
        </p>

        {!! view_render_event('bagisto.shop.customers.login.before') !!}

        <div class="mt-14 rounded max-sm:mt-8">
            <x-shop::form :action="route('shop.customer.session.create')">
                {!! view_render_event('bagisto.shop.customers.login_form_controls.before') !!}

                <!-- Phone or Email -->
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="required">
                        @lang('manpleasure.phone.login-field')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="text"
                        class="px-6 py-4 max-md:py-3 max-sm:py-2"
                        name="email"
                        rules="required"
                        value="{{ old('email') }}"
                        autocomplete="username"
                        :label="trans('manpleasure.phone.login-field')"
                        :placeholder="trans('manpleasure.phone.login-placeholder')"
                        :aria-label="trans('manpleasure.phone.login-field')"
                        aria-required="true"
                    />

                    <x-shop::form.control-group.error control-name="email" />
                </x-shop::form.control-group>

                <!-- Password -->
                <x-shop::form.control-group>
                    <x-shop::form.control-group.label class="required">
                        @lang('shop::app.customers.login-form.password')
                    </x-shop::form.control-group.label>

                    <x-shop::form.control-group.control
                        type="password"
                        class="px-6 py-4 max-md:py-3 max-sm:py-2"
                        id="password"
                        name="password"
                        rules="required|min:6"
                        value=""
                        :label="trans('shop::app.customers.login-form.password')"
                        :placeholder="trans('shop::app.customers.login-form.password')"
                        :aria-label="trans('shop::app.customers.login-form.password')"
                        aria-required="true"
                    />

                    <x-shop::form.control-group.error control-name="password" />
                </x-shop::form.control-group>

                <div class="flex justify-end">
                    <div class="block">
                        <a
                            href="{{ route('shop.customers.forgot_password.create') }}"
                            class="cursor-pointer text-base text-black max-sm:text-sm"
                        >
                            <span>
                                @lang('shop::app.customers.login-form.forgot-pass')
                            </span>
                        </a>
                    </div>
                </div>

                <!-- Captcha -->
                @if (core()->getConfigData('customer.captcha.credentials.status'))
                    <x-shop::form.control-group class="mt-5">
                        {!! \Webkul\Customer\Facades\Captcha::render() !!}

                        <x-shop::form.control-group.error control-name="recaptcha_token" />
                    </x-shop::form.control-group>
                @endif

                <!-- Submit Button -->
                <div class="mt-8 flex flex-wrap items-center gap-9 max-sm:justify-center max-sm:gap-5 max-sm:text-center">
                    <button
                        class="primary-button m-0 mx-auto block w-full max-w-full rounded-2xl px-11 py-4 text-center text-base max-md:rounded-lg max-md:py-3 max-sm:py-1.5 ltr:ml-0 rtl:mr-0"
                        type="submit"
                    >
                        @lang('shop::app.customers.login-form.button-title')
                    </button>
                </div>

                {!! view_render_event('bagisto.shop.customers.login_form_controls.after') !!}
            </x-shop::form>
        </div>

        {!! view_render_event('bagisto.shop.customers.login.after') !!}

        @if (
            request()->cookie('enable-resend')
            && request()->cookie('email-for-resend')
        )
            <p class="mt-5 font-medium text-zinc-500 max-sm:text-center max-sm:text-sm">
                <a
                    class="text-navyBlue"
                    href="{{ route('shop.customers.resend.verification_email', urlencode(request()->cookie('email-for-resend'))) }}"
                >
                    @lang('shop::app.customers.login-form.resend-verification')
                </a>
            </p>
        @endif
    </x-shop::msp.auth>

    @push('scripts')
        {!! \Webkul\Customer\Facades\Captcha::renderJS() !!}
    @endpush
</x-shop::layouts>
