<x-shop::layouts
    :has-header="false"
    :has-feature="false"
    :has-footer="false"
>
    <x-slot:title>
        @lang('manpleasure.phone.verify.title')
    </x-slot>

    <div class="container mt-20 max-1180:px-5 max-md:mt-12">
        <div class="flex items-center gap-x-14 max-[1180px]:gap-x-9">
            @include('manpleasure-storefront::auth-brand')
        </div>

        <div class="m-auto w-full max-w-[870px] rounded-xl border border-zinc-200 p-16 px-[90px] max-md:px-8 max-md:py-8 max-sm:border-none max-sm:p-0">
            @if ($verification->purpose === \App\Models\PhoneVerification::PURPOSE_REGISTER)
                <p class="mp-register-step">@lang('manpleasure.register.step', ['step' => 2, 'total' => 3])</p>
            @endif

            <h1 class="font-dmserif text-4xl max-md:text-3xl max-sm:text-xl">
                @lang('manpleasure.phone.verify.title')
            </h1>

            <p class="mt-4 text-xl text-zinc-500 max-sm:mt-0 max-sm:text-sm">
                @lang($verification->purpose === \App\Models\PhoneVerification::PURPOSE_PASSWORD_RESET ? 'manpleasure.phone.verify.intro-reset' : 'manpleasure.phone.verify.intro', ['phone' => $verification->phone])
            </p>

            <form
                method="POST"
                action="{{ route('manpleasure.phone-verification.check') }}"
                class="mp-phone-code-form"
                v-pre
            >
                @csrf

                <label
                    class="mp-register-label required"
                    for="code"
                >
                    @lang('manpleasure.phone.verify.code-label')
                </label>

                <input
                    type="text"
                    id="code"
                    name="code"
                    class="mp-register-input mp-phone-code-input"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    placeholder="123456"
                    aria-describedby="code-hint"
                    required
                    autofocus
                    @disabled($expired)
                >

                <p
                    id="code-hint"
                    class="mp-phone-note"
                >
                    @lang($expired ? 'manpleasure.phone.verify.expired' : 'manpleasure.phone.verify.code-hint')
                </p>

                @error('code')
                    <p
                        class="mp-register-error"
                        role="alert"
                    >{{ $message }}</p>
                @enderror

                <button
                    type="submit"
                    class="mp-register-submit"
                    @disabled($expired)
                >
                    @lang('manpleasure.phone.verify.submit')
                </button>
            </form>

            <div class="mp-phone-actions">
                <form
                    method="POST"
                    action="{{ route('manpleasure.phone-verification.resend') }}"
                >
                    @csrf

                    <button type="submit">
                        @lang('manpleasure.phone.verify.resend')
                    </button>
                </form>

                @if ($resendIn > 0 && ! $expired)
                    <span class="mp-phone-note">@lang('manpleasure.phone.verify.resend-wait', ['seconds' => $resendIn])</span>
                @endif

                <form
                    method="POST"
                    action="{{ route('manpleasure.phone-verification.restart') }}"
                >
                    @csrf

                    <button type="submit">
                        @lang('manpleasure.phone.verify.restart')
                    </button>
                </form>
            </div>
        </div>

        <div class="mb-4 mt-8 text-center text-xs text-zinc-500" v-pre>
            @include('manpleasure-storefront::store-copyright')
        </div>
    </div>
</x-shop::layouts>
