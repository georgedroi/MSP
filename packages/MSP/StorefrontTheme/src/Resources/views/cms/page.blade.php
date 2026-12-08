@php
    $storefront = app(\MSP\StorefrontTheme\Support\Storefront::class);

    $policyPage = app(\MSP\StorefrontTheme\Support\PolicyPage::class);

    $isHelp = $policyPage->isHelp($page->url_key);

    $parts = $policyPage->split(clean_content((string) $page->html_content));

    $links = $policyPage->links($isHelp ? $policyPage::HELP_PAGES : $policyPage::LEGAL_PAGES, $page->url_key);

    $whatsappUrl = $storefront->whatsappUrl();

    $contactPage = $policyPage->links(['customer-service'], null)[0] ?? null;
@endphp

@push('meta')
    <meta name="title" content="{{ $page->meta_title }}" />

    <meta name="description" content="{{ $page->meta_description }}" />

    <meta name="keywords" content="{{ $page->meta_keywords }}" />
@endPush

<x-shop::layouts :has-feature="false">
    <x-slot:title>
        {{ $page->meta_title ?: $page->page_title }}
    </x-slot>

    @if ($isHelp)
        <div class="msp-wrap msp-help">
            <p class="msp-eyebrow">@lang('msp-storefront::app.cms.help-eyebrow')</p>

            <h1 class="msp-heading msp-help-title">{!! $storefront->emphasis(trans('msp-storefront::app.cms.help-title')) !!}</h1>

            <nav
                class="msp-help-tabs"
                aria-label="@lang('msp-storefront::app.cms.help-topics')"
            >
                @foreach ($links as $link)
                    <a
                        href="{{ $link['url'] }}"
                        @if ($link['current']) aria-current="page" @endif
                    >{{ $link['title'] }}</a>
                @endforeach
            </nav>

            <div class="msp-help-body">
                <div class="msp-help-main">
                    <h2 class="msp-heading msp-help-heading">{{ $page->page_title }}</h2>

                    @if ($parts['updated'])
                        <p class="msp-cms-updated">@lang('msp-storefront::app.cms.updated', ['date' => $parts['updated']])</p>
                    @endif

                    @if (trim($parts['intro']) !== '')
                        <div class="msp-cms-content msp-help-intro" v-pre>{!! $parts['intro'] !!}</div>
                    @endif

                    @if ($parts['sections'])
                        <div class="msp-faq">
                            @foreach ($parts['sections'] as $section)
                                <details class="msp-faq-item" @if ($loop->first) open @endif>
                                    <summary>
                                        <span>{{ $section['title'] }}</span>

                                        <span class="msp-faq-sign" aria-hidden="true"></span>
                                    </summary>

                                    <div class="msp-cms-content" v-pre>{!! $section['body'] !!}</div>
                                </details>
                            @endforeach
                        </div>
                    @endif
                </div>

                <aside class="msp-help-aside">
                    @if ($whatsappUrl)
                        <div class="msp-help-ask">
                            <p class="msp-heading">{!! $storefront->emphasis(trans('msp-storefront::app.cms.ask-title')) !!}</p>

                            <p>@lang('msp-storefront::app.cms.ask-text')</p>

                            <a
                                class="msp-btn"
                                href="{{ $whatsappUrl }}"
                                target="_blank"
                                rel="noopener"
                            >@lang('msp-storefront::app.cms.chat')</a>
                        </div>
                    @endif

                    <a
                        class="msp-help-link"
                        href="{{ route('shop.customers.account.orders.index') }}"
                    >
                        @lang('msp-storefront::app.cms.my-orders')

                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </aside>
            </div>
        </div>
    @else
        <div class="msp-wrap msp-legal">
            @if ($links)
                <nav
                    class="msp-account-nav msp-legal-nav"
                    aria-label="@lang('msp-storefront::app.cms.policies')"
                >
                    @foreach ($links as $link)
                        <a
                            href="{{ $link['url'] }}"
                            @if ($link['current']) aria-current="page" @endif
                        >{{ $link['title'] }}</a>
                    @endforeach
                </nav>
            @endif

            <article class="msp-legal-article">
                <p class="msp-eyebrow">@lang('msp-storefront::app.cms.updated', ['date' => $parts['updated'] ?? core()->formatDate($page->updated_at, 'd F Y')])</p>

                <h1 class="msp-heading msp-legal-title">{{ $page->page_title }}</h1>

                @if (trim($parts['intro']) !== '')
                    <div class="msp-cms-content msp-legal-intro" v-pre>{!! $parts['intro'] !!}</div>
                @endif

                @foreach ($parts['sections'] as $section)
                    <h2 class="msp-heading msp-legal-h">{{ $section['title'] }}</h2>

                    <div class="msp-cms-content" v-pre>{!! $section['body'] !!}</div>
                @endforeach

                @if ($contactPage)
                    <p class="msp-legal-contact">
                        @lang('msp-storefront::app.cms.questions')

                        <a href="{{ $contactPage['url'] }}">@lang('msp-storefront::app.cms.contact')</a>.
                    </p>
                @endif
            </article>
        </div>
    @endif
</x-shop::layouts>
