{!! view_render_event('bagisto.shop.layout.footer.before') !!}

@inject('sectionRepository', 'Webkul\Theme\Repositories\SectionRepository')

@php
    $channel = core()->getCurrentChannel();

    $section = $sectionRepository->findOneOfType(
        \Webkul\Theme\Enums\SectionTypeEnum::FOOTER_LINKS->value,
        $channel->id,
        $channel->theme,
        app()->getLocale()
    );

    $columns = collect($section?->getTypeInstance()?->sanitize((array) $section->options) ?? [])
        ->map(fn ($links) => array_filter((array) $links, fn ($link) => filled($link['title'] ?? null)))
        ->filter();
@endphp

<footer
    class="mp-footer mt-9 bg-lightOrange max-sm:mt-10"
    @if ($section && $sectionRepository->isPreviewing())
        data-section-id="{{ $section->id }}"
        data-section-name="{{ $section->name }}"
    @endif
>
    <div class="mp-footer-main flex justify-between gap-x-6 gap-y-8 p-[60px] max-1060:flex-col-reverse max-md:gap-5 max-md:p-8 max-sm:px-4 max-sm:py-5">
        
        <div
            class="grid min-w-0 flex-1 grid-cols-[repeat(auto-fill,minmax(160px,1fr))] items-start gap-x-6 gap-y-10 max-1060:hidden"
            v-pre
        >
            @foreach ($columns as $footerLinkSection)
                <ul class="grid gap-5 break-words text-sm">
                    @foreach ($footerLinkSection as $link)
                        <li>
                            <a href="{{ $link['url'] }}">
                                {{ $link['title'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </div>

        <x-shop::accordion
            :is-active="false"
            class="hidden !w-full rounded-xl !border-2 !border-[#e9decc] max-1060:block max-sm:rounded-lg"
        >
            <x-slot:header class="rounded-t-lg bg-[#F1EADF] font-medium max-md:p-2.5 max-sm:px-3 max-sm:py-2 max-sm:text-sm">
                @lang('shop::app.components.layouts.footer.footer-content')
            </x-slot>

            <x-slot:content class="grid grid-cols-[repeat(auto-fill,minmax(140px,1fr))] items-start gap-x-6 gap-y-8 !bg-transparent !p-4">
                @foreach ($columns as $footerLinkSection)
                    <ul
                        class="grid gap-5 break-words text-sm"
                        v-pre
                    >
                        @foreach ($footerLinkSection as $link)
                            <li>
                                <a
                                    href="{{ $link['url'] }}"
                                    class="text-sm font-medium max-sm:text-xs"
                                >
                                    {{ $link['title'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </x-slot>
        </x-shop::accordion>

        {!! view_render_event('bagisto.shop.layout.footer.newsletter_subscription.before') !!}

        {!! view_render_event('bagisto.shop.layout.footer.newsletter_subscription.after') !!}
    </div>

    <div class="mp-footer-bottom flex justify-between bg-[#F1EADF] px-[60px] py-3.5 max-md:justify-center max-sm:px-5">
        {!! view_render_event('bagisto.shop.layout.footer.footer_text.before') !!}

        <div class="text-sm text-zinc-600 max-md:text-center" v-pre>
            @if (core()->getConfigData('general.content.footer.copyright_content'))
                {!! clean_content((string) core()->getConfigData('general.content.footer.copyright_content')) !!}
            @else
                @lang('manpleasure.footer-copyright', ['current_year' => date('Y')])
            @endif
        </div>

        {!! view_render_event('bagisto.shop.layout.footer.footer_text.after') !!}
    </div>
</footer>

{!! view_render_event('bagisto.shop.layout.footer.after') !!}
