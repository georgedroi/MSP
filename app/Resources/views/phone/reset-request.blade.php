<x-shop::layouts
    :has-header="false"
    :has-feature="false"
    :has-footer="false"
>
    <x-slot:title>
        @lang('manpleasure.phone.reset.title')
    </x-slot>

    <div class="container mt-20 max-1180:px-5 max-md:mt-12">
        <div class="flex items-center gap-x-14 max-[1180px]:gap-x-9">
            @include('manpleasure-storefront::auth-brand')
        </div>

        <div class="m-auto w-full max-w-[870px] rounded-xl border border-zinc-200 p-16 px-[90px] max-md:px-8 max-md:py-8 max-sm:border-none max-sm:p-0">
            <h1 class="font-dmserif text-4xl max-md:text-3xl max-sm:text-xl">
                @lang('manpleasure.phone.reset.title')
            </h1>

            <p class="mt-4 text-xl text-zinc-500 max-sm:mt-0 max-sm:text-sm">
                @lang('manpleasure.phone.reset.intro')
            </p>

            <div class="mt-14 rounded max-sm:mt-8">
                <x-shop::form :action="route('manpleasure.phone-reset.store')">
                    <x-shop::form.control-group>
                        <x-shop::form.control-group.label class="required">
                            @lang('manpleasure.phone.field')
                        </x-shop::form.control-group.label>

                        <x-shop::form.control-group.control
                            type="text"
                            class="px-6 py-4 max-md:py-3 max-sm:py-2"
                            name="phone"
                            rules="required"
                            inputmode="tel"
                            autocomplete="tel"
                            :value="old('phone')"
                            :label="trans('manpleasure.phone.field')"
                            :placeholder="trans('manpleasure.phone.placeholder')"
                            :aria-label="trans('manpleasure.phone.field')"
                            aria-required="true"
                        />

                        <x-shop::form.control-group.error control-name="phone" />
                    </x-shop::form.control-group>

                    <div class="mt-8 flex flex-wrap items-center gap-9 max-sm:mt-0 max-sm:justify-center max-sm:text-center">
                        <button
                            class="primary-button m-0 mx-auto block w-full max-w-[374px] rounded-2xl px-11 py-4 text-center text-base max-md:max-w-full max-md:rounded-lg max-md:py-3 max-sm:py-1.5 max-sm:text-sm ltr:ml-0 rtl:mr-0"
                            type="submit"
                        >
                            @lang('manpleasure.phone.reset.continue')
                        </button>
                    </div>

                    <p class="mt-5 font-medium text-zinc-500 max-sm:text-center max-sm:text-sm">
                        @lang('shop::app.customers.forgot-password.back')

                        <a
                            class="text-navyBlue"
                            href="{{ route('shop.customer.session.index') }}"
                        >
                            @lang('shop::app.customers.forgot-password.sign-in-button')
                        </a>
                    </p>
                </x-shop::form>
            </div>
        </div>

        <div class="mb-4 mt-8 text-center text-xs text-zinc-500" v-pre>
            @include('manpleasure-storefront::store-copyright')
        </div>
    </div>
</x-shop::layouts>
