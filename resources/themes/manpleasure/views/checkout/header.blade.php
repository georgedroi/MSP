<header class="msp-co-header">
    <div class="msp-co-header-inner">
        <a
            href="{{ route('shop.home.index') }}"
            class="msp-co-logo"
            aria-label="{{ trans('manpleasure.home') }}"
        >
            <span class="msp-co-logo-name">MAN SECRET <strong>PLEASURE</strong></span>

            <small>{{ trans('manpleasure.tagline') }}</small>
        </a>

        @if ($mode === 'help')
            <a
                href="{{ route('shop.home.contact_us') }}"
                class="msp-co-help"
            >
                @lang('manpleasure.checkout-page.need-help') <span>@lang('manpleasure.checkout-page.contact-us')</span>
            </a>
        @else
            <p class="msp-co-secure">
                <svg
                    viewBox="0 0 24 24"
                    width="16"
                    height="16"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <rect x="4" y="11" width="16" height="10" rx="2" />
                    <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                </svg>

                @lang('manpleasure.checkout-page.secure')
            </p>
        @endif
    </div>
</header>
