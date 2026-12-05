<div
    class="mp-topbar-welcome"
    v-pre
>
    <div
        class="mp-ticker"
        data-mp-ticker
        data-speed="{{ $topbar->speed() }}"
        style="--mp-ticker-duration: {{ $topbar->duration() }}s"
    >
        <div class="mp-ticker-track">
            @foreach ([false, true] as $copy)
                <ul
                    class="mp-ticker-group"
                    @if ($copy) aria-hidden="true" @endif
                >
                    @foreach ($topbar->messages() as $message)
                        <li class="mp-ticker-item">{{ $message }}</li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    </div>

    <button
        type="button"
        class="mp-ticker-toggle"
        data-mp-ticker-toggle
        aria-pressed="false"
        aria-label="@lang('manpleasure.topbar.pause')"
        title="@lang('manpleasure.topbar.pause')"
        data-label-pause="@lang('manpleasure.topbar.pause')"
        data-label-play="@lang('manpleasure.topbar.play')"
    >
        <svg
            class="mp-ticker-icon-pause"
            viewBox="0 0 24 24"
            width="12"
            height="12"
            aria-hidden="true"
            focusable="false"
        ><path fill="currentColor" d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>

        <svg
            class="mp-ticker-icon-play"
            viewBox="0 0 24 24"
            width="12"
            height="12"
            aria-hidden="true"
            focusable="false"
        ><path fill="currentColor" d="M8 5v14l11-7z"/></svg>
    </button>
</div>

@pushOnce('scripts')
    <script>
        (() => {
            const fitTicker = (ticker) => {
                const group = ticker.querySelector('.mp-ticker-group');

                const speed = parseFloat(ticker.dataset.speed) || 50;

                if (group && group.offsetWidth) {
                    ticker.style.setProperty('--mp-ticker-duration', Math.max(8, group.offsetWidth / speed).toFixed(2) + 's');
                }
            };

            const fitTickers = () => document.querySelectorAll('[data-mp-ticker]').forEach(fitTicker);

            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-mp-ticker-toggle]');

                const ticker = button?.parentElement.querySelector('[data-mp-ticker]');

                if (! ticker) {
                    return;
                }

                const paused = ticker.classList.toggle('is-paused');

                const label = paused ? button.dataset.labelPlay : button.dataset.labelPause;

                button.setAttribute('aria-pressed', paused ? 'true' : 'false');
                button.setAttribute('aria-label', label);
                button.setAttribute('title', label);
            });

            window.addEventListener('load', fitTickers);
            window.addEventListener('resize', fitTickers);
        })();
    </script>
@endPushOnce

<div class="mp-topbar-end">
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
