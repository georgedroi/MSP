@php
    $storefront = app(\MSP\StorefrontTheme\Support\Storefront::class);

    $data = $section->getTypeInstance()?->sanitize((array) $section->options) ?? (array) $section->options;

    $types = \Webkul\Theme\Enums\SectionTypeEnum::class;
@endphp

<div
    @class([
        'msp-section',
        'msp-section-'.str_replace('_', '-', $section->type),
    ])
    id="msp-section-{{ $section->id }}"
    @if (in_array($section->type, [$types::STATIC_CONTENT->value, $types::SERVICES_CONTENT->value, $types::CATEGORY_CAROUSEL->value]))
        v-pre
    @endif
    @if ($preview ?? false)
        data-section-id="{{ $section->id }}"
        data-section-name="{{ $section->name }}"
    @endif
>
    @switch ($section->type)
        @case ($types::STATIC_CONTENT->value)
            @if (! empty($data['css']))
                @push('styles')
                    <style>{!! $data['css'] !!}</style>
                @endpush
            @endif

            @if (! empty($data['html']))
                {!! $data['html'] !!}
            @endif
            @break

        @case ($types::SERVICES_CONTENT->value)
            <div
                class="msp-promises"
                role="list"
                aria-label="@lang('msp-storefront::app.home.promises')"
            >
                @foreach ($data['services'] ?? [] as $service)
                    <p
                        class="msp-promise"
                        role="listitem"
                    >
                        <span
                            class="msp-diamond"
                            aria-hidden="true"
                        ></span>

                        <span class="msp-promise-text">
                            <strong>{{ $service['title'] ?? '' }}</strong>

                            @if (filled($service['description'] ?? null))
                                <span class="msp-promise-sub">{{ $service['description'] }}</span>
                            @endif
                        </span>
                    </p>
                @endforeach
            </div>
            @break

        @case ($types::CATEGORY_CAROUSEL->value)
            @php
                $homeCategories = $storefront->homeCategories((array) ($data['filters'] ?? []));
            @endphp

            @if ($homeCategories)
                <div class="msp-wrap msp-categories">
                    <div class="msp-section-head">
                        <h2 class="msp-heading msp-h2">{{ $storefront->emphasis(filled($data['title'] ?? null) ? $data['title'] : trans('msp-storefront::app.home.categories-title')) }}</h2>

                        <p class="msp-section-lead">@lang('msp-storefront::app.home.categories-lead')</p>
                    </div>

                    <div class="msp-category-grid">
                        @foreach ($homeCategories as $category)
                            <a
                                class="msp-category-card"
                                href="{{ $category['url'] }}"
                            >
                                <span class="msp-category-number">{{ $category['number'] }}</span>

                                <span class="msp-category-foot">
                                    <span class="msp-category-name">{{ $category['name'] }}</span>
                                    <span aria-hidden="true">→</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
            @break

        @case ($types::IMAGE_CAROUSEL->value)
            <div class="msp-wrap">
                <x-shop::carousel
                    :options="$data"
                    aria-label="{{ trans('shop::app.home.index.image-carousel') }}"
                />
            </div>
            @break
    @endswitch
</div>
