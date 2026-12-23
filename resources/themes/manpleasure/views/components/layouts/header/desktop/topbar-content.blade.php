<div
    class="mp-topbar-welcome"
    v-pre
>
    <div
        class="mp-ticker {{ $topbar->textClasses() }}"
        data-mp-ticker
        data-speed="{{ $topbar->speed() }}"
        style="--mp-ticker-duration: {{ $topbar->duration() }}s"
    >
        <ul class="mp-ticker-track">
            @foreach ($topbar->messages() as $message)
                <li class="mp-ticker-item">{{ $message }}</li>
            @endforeach
        </ul>
    </div>
</div>

@pushOnce('scripts')
    <script>
        (() => {
            const fitTicker = (ticker) => {
                const track = ticker.querySelector('.mp-ticker-track');

                const speed = parseFloat(ticker.dataset.speed) || 50;

                if (track && track.offsetWidth) {
                    ticker.style.setProperty('--mp-ticker-duration', Math.max(8, track.offsetWidth / speed).toFixed(2) + 's');
                }
            };

            const fitTickers = () => document.querySelectorAll('[data-mp-ticker]').forEach(fitTicker);

            window.addEventListener('load', fitTickers);
            window.addEventListener('resize', fitTickers);
        })();
    </script>
@endPushOnce

<div class="mp-topbar-end">
    @if ($whatsappNumber = $topbar->whatsappNumber())
        <span class="mp-topbar-whatsapp">{{ trans('manpleasure.topbar.whatsapp') }} {{ $whatsappNumber }}</span>
    @endif

    @if ($links = $topbar->links())
        <nav
            class="mp-topbar-links"
            aria-label="@lang('manpleasure.topbar.links')"
        >
            @foreach ($links as $network => $link)
                <a
                    href="{{ $link['url'] }}"
                    class="mp-topbar-social"
                    aria-label="{{ $link['label'] }}"
                    title="{{ $link['label'] }}"
                    @if ($link['external'])
                        target="_blank"
                        rel="noopener noreferrer"
                    @endif
                >
                    <svg
                        viewBox="0 0 24 24"
                        width="16"
                        height="16"
                        aria-hidden="true"
                        focusable="false"
                    >{!! $topbar->icon($network) !!}</svg>
                </a>
            @endforeach
        </nav>
    @endif
</div>
