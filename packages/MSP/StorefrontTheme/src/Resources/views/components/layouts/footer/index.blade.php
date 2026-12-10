{!! view_render_event('bagisto.shop.layout.footer.before') !!}

@inject('sectionRepository', 'Webkul\Theme\Repositories\SectionRepository')

@php
    $channel = core()->getCurrentChannel();

    $storefront = app(\MSP\StorefrontTheme\Support\Storefront::class);

    $whatsappUrl = $storefront->whatsappUrl();

    $section = $sectionRepository->findOneOfType(
        \Webkul\Theme\Enums\SectionTypeEnum::FOOTER_LINKS->value,
        $channel->id,
        $channel->theme,
        app()->getLocale()
    );

    $columns = collect($section?->getTypeInstance()?->sanitize((array) $section->options) ?? [])
        ->map(fn ($links) => collect((array) $links)
            ->filter(fn ($link) => filled($link['title'] ?? null) && filled($link['url'] ?? null))
            ->sortBy(fn ($link) => (int) ($link['sort_order'] ?? 0))
            ->values()
            ->all())
        ->filter()
        ->values();

    if ($columns->isEmpty()) {
        $columns = collect([
            [
                ['title' => trans('msp-storefront::app.footer.shipping'), 'url' => route('shop.cms.page', 'shipping-policy')],
                ['title' => trans('msp-storefront::app.footer.returns'), 'url' => route('shop.cms.page', 'return-policy')],
                ['title' => trans('msp-storefront::app.footer.track-order'), 'url' => route('shop.customers.account.orders.index')],
                ['title' => trans('msp-storefront::app.footer.support'), 'url' => $whatsappUrl ?? route('shop.cms.page', 'customer-service')],
            ],
            [
                ['title' => trans('msp-storefront::app.footer.sign-in'), 'url' => route('shop.customer.session.create')],
                ['title' => trans('msp-storefront::app.footer.orders'), 'url' => route('shop.customers.account.orders.index')],
                ['title' => trans('msp-storefront::app.footer.wishlist'), 'url' => route('shop.customers.account.wishlist.index')],
            ],
        ]);
    }

    $columnTitles = [
        trans('msp-storefront::app.footer.help'),
        trans('msp-storefront::app.footer.account'),
        trans('msp-storefront::app.footer.more'),
    ];

    $paymentMethods = $storefront->paymentLogos();

    $policyLinks = $storefront->policyLinks();
@endphp

<footer
    class="msp-footer"
    v-pre
    @if ($section && $sectionRepository->isPreviewing())
        data-section-id="{{ $section->id }}"
        data-section-name="{{ $section->name }}"
    @endif
>
    <div class="msp-footer-main">
        <div class="msp-footer-brand">
            <p class="msp-wordmark-name">MANSECRET</p>
            <p class="msp-wordmark-sub">PLEASURE</p>
            <p class="msp-footer-about">@lang('msp-storefront::app.footer.about')</p>
        </div>

        @foreach ($columns as $index => $links)
            <div class="msp-footer-column">
                <p class="msp-footer-heading">{{ $columnTitles[$index] ?? $columnTitles[2] }}</p>

                <ul>
                    @foreach ($links as $link)
                        <li>
                            <a href="{{ $link['url'] }}">{{ $link['title'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        @if ($paymentMethods)
            <div class="msp-footer-column msp-footer-payments">
                <p class="msp-footer-heading">@lang('msp-storefront::app.footer.we-accept')</p>

                <ul class="msp-pay-logos">
                    @foreach ($paymentMethods as $method)
                        @if (! $method['logo'])
                            <li class="msp-chip">{{ $method['title'] }}</li>
                        @elseif ($method['brand'])
                            <li class="msp-pay-logo" title="{{ $method['title'] }}">
                                <img src="{{ $method['logo'] }}" alt="{{ $method['title'] }}" width="40" height="40" loading="lazy" decoding="async">
                            </li>
                        @else
                            <li class="msp-pay-logo msp-pay-logo-text">
                                <img src="{{ $method['logo'] }}" alt="" width="28" height="28" loading="lazy" decoding="async">

                                <span>{{ $method['title'] }}</span>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    {!! view_render_event('bagisto.shop.layout.footer.footer_text.before') !!}

    <div class="msp-footer-bottom">
        <span>
            @lang('msp-storefront::app.footer.copyright', ['year' => date('Y')])
            ·
            @lang('msp-storefront::app.footer.adults')
        </span>

        @if ($policyLinks)
            <nav aria-label="@lang('msp-storefront::app.footer.policies')">
                @foreach ($policyLinks as $link)
                    <a href="{{ $link['url'] }}">{{ $link['title'] }}</a>
                @endforeach
            </nav>
        @endif
    </div>

    {!! view_render_event('bagisto.shop.layout.footer.footer_text.after') !!}
</footer>

{!! view_render_event('bagisto.shop.layout.footer.after') !!}
