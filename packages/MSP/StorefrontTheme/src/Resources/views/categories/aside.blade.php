<div
    class="msp-aside-extra"
    v-pre
>
    @if ($collection['children'])
        <nav
            class="msp-filter-group"
            aria-labelledby="msp-subcollections"
        >
            <p
                class="msp-filter-title"
                id="msp-subcollections"
            >@lang('msp-storefront::app.catalog.in-collection')</p>

            <ul class="msp-link-list">
                @foreach ($collection['children'] as $child)
                    <li><a href="{{ $child['url'] }}">{{ $child['name'] }}</a></li>
                @endforeach
            </ul>
        </nav>
    @endif

    @if ($collection['others'])
        <details
            class="msp-filter-group msp-others"
            open
        >
            <summary class="msp-filter-title">{{ $othersTitle ?? trans('msp-storefront::app.catalog.other-collections') }}</summary>

            <ul class="msp-link-list">
                @foreach ($collection['others'] as $other)
                    <li><a href="{{ $other['url'] }}">{{ $other['name'] }}</a></li>
                @endforeach
            </ul>
        </details>
    @endif

    <div class="msp-discreet-note">
        <p>@lang('msp-storefront::app.catalog.discreet-title')</p>

        @lang('msp-storefront::app.catalog.discreet-text')
    </div>
</div>
