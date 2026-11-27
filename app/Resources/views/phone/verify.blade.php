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
            <h1 class="font-dmserif text-4xl max-md:text-3xl max-sm:text-xl">
                @lang('manpleasure.phone.verify.title')
            </h1>

            <p class="mt-4 text-xl text-zinc-500 max-sm:mt-0 max-sm:text-sm">
                @lang($verification->purpose === \App\Models\PhoneVerification::PURPOSE_PASSWORD_RESET ? 'manpleasure.phone.verify.intro-reset' : 'manpleasure.phone.verify.intro', ['phone' => $verification->phone])
            </p>

            <v-phone-verification
                status-url="{{ route('manpleasure.phone-verification.status') }}"
                :seconds-left="{{ (int) $secondsLeft }}"
            >
                <div class="mp-phone-status is-pending">@lang('manpleasure.phone.verify.waiting')</div>
            </v-phone-verification>

            <form
                method="POST"
                action="{{ route('manpleasure.phone-verification.restart') }}"
                class="mp-phone-restart"
            >
                @csrf

                <button type="submit">
                    @lang('manpleasure.phone.verify.restart')
                </button>
            </form>
        </div>

        <div class="mb-4 mt-8 text-center text-xs text-zinc-500" v-pre>
            @include('manpleasure-storefront::store-copyright')
        </div>
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-phone-verification-template"
        >
            <div>
                <div class="mp-phone-grid">
                    <div>
                        <p class="text-base font-medium">@lang('manpleasure.phone.verify.step-1')</p>

                        <a
                            href="{{ $link }}"
                            target="_blank"
                            rel="noopener"
                            class="primary-button mp-phone-button"
                            data-whatsapp-verify-link
                        >
                            @lang('manpleasure.phone.verify.open-whatsapp')
                        </a>

                        <p class="mp-phone-note">
                            @lang('manpleasure.phone.verify.manual', ['number' => $number])
                        </p>

                        <p
                            class="mp-phone-code"
                            data-whatsapp-verify-message
                        >{{ $message }}</p>
                    </div>

                    <div class="mp-phone-qr">
                        <img
                            src="{{ $qr }}"
                            alt="@lang('manpleasure.phone.verify.qr-alt')"
                            width="200"
                            height="200"
                        >

                        <p>@lang('manpleasure.phone.verify.qr-hint')</p>
                    </div>
                </div>

                <div
                    class="mp-phone-status"
                    :class="state === 'pending' ? 'is-pending' : (state === 'verified' ? 'is-verified' : 'is-error')"
                    role="status"
                    aria-live="polite"
                >
                    <template v-if="state === 'pending'">
                        @lang('manpleasure.phone.verify.waiting')
                        <span class="mp-phone-countdown">(@{{ countdown }})</span>
                    </template>

                    <template v-else-if="state === 'verified'">
                        @lang('manpleasure.phone.verify.done')
                    </template>

                    <template v-else>
                        @{{ message }}
                    </template>
                </div>
            </div>
        </script>

        <script type="module">
            app.component('v-phone-verification', {
                template: '#v-phone-verification-template',

                props: ['statusUrl', 'secondsLeft'],

                data() {
                    return {
                        state: 'pending',
                        message: '',
                        remaining: Number(this.secondsLeft),
                        poller: null,
                        ticker: null,
                    };
                },

                computed: {
                    countdown() {
                        const minutes = Math.floor(this.remaining / 60);
                        const seconds = String(this.remaining % 60).padStart(2, '0');

                        return `${minutes}:${seconds}`;
                    },
                },

                mounted() {
                    this.poller = setInterval(() => this.check(), 3000);
                    this.ticker = setInterval(() => {
                        this.remaining = Math.max(0, this.remaining - 1);
                    }, 1000);
                },

                beforeUnmount() {
                    this.stop();
                },

                methods: {
                    check() {
                        this.$axios.get(this.statusUrl)
                            .then(({ data }) => {
                                if (data.status === 'pending') {
                                    this.remaining = data.seconds_left;

                                    return;
                                }

                                this.stop();

                                this.state = data.status;
                                this.message = data.message ?? '';

                                if (data.status === 'verified' && data.redirect) {
                                    window.location.href = data.redirect;
                                }
                            })
                            .catch(() => {});
                    },

                    stop() {
                        clearInterval(this.poller);
                        clearInterval(this.ticker);
                    },
                },
            });
        </script>
    @endPushOnce
</x-shop::layouts>
