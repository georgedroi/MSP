@php
    $channel = core()->getCurrentChannel();

    $productCarousel = \Webkul\Theme\Enums\SectionTypeEnum::PRODUCT_CAROUSEL->value;

    $groups = [];

    foreach ($sections ?? [] as $section) {
        $lastIndex = count($groups) - 1;

        if (
            $section->type === $productCarousel
            && $lastIndex >= 0
            && $groups[$lastIndex]['type'] === $productCarousel
        ) {
            $groups[$lastIndex]['sections'][] = $section;

            continue;
        }

        $groups[] = ['type' => $section->type, 'sections' => [$section]];
    }
@endphp

@push('meta')
    <meta name="title" content="{{ $channel->home_seo['meta_title'] ?? 'ManSecretPleasure' }}">
    <meta name="description" content="{{ $channel->home_seo['meta_description'] ?? '' }}">
    <meta name="keywords" content="{{ $channel->home_seo['meta_keywords'] ?? '' }}">
@endpush

<x-shop::layouts :has-feature="false">
    <x-slot:title>{{ $channel->home_seo['meta_title'] ?? 'ManSecretPleasure' }}</x-slot>

    {!! view_render_event('bagisto.shop.home.content.before') !!}

    <div class="msp-home">
        @foreach ($groups as $group)
            @if ($group['type'] === $productCarousel)
                @include('shop::home.product-tabs', ['tabSections' => $group['sections'], 'preview' => $preview ?? false])
            @else
                @include('shop::home.section', ['section' => $group['sections'][0], 'preview' => $preview ?? false])
            @endif
        @endforeach

        @if (! ($preview ?? false))
            @include('shop::products.suggestions')
        @endif
    </div>

    {!! view_render_event('bagisto.shop.home.content.after') !!}

    @if ($preview ?? false)
        @include('shop::home.preview-bridge')
    @endif
</x-shop::layouts>
