<p
    class="mp-topbar-welcome"
    v-pre
>{{ $topbar->welcome() }}</p>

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

    @if (! empty($withSwitchers))
        <v-topbar-switchers></v-topbar-switchers>
    @endif
</div>
