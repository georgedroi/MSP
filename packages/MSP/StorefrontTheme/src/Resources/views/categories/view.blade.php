@php
    $storefront = app(\MSP\StorefrontTheme\Support\Storefront::class);

    $collection = $storefront->collection($category);

    $showProducts = in_array($category->display_mode, [null, 'products_only', 'products_and_description']);

    $showDescription = in_array($category->display_mode, [null, 'description_only', 'products_and_description']) && filled($category->description);
@endphp

@push('meta')
    <meta
        name="description"
        content="{{ trim($category->meta_description) != '' ? $category->meta_description : \Illuminate\Support\Str::limit(strip_tags($category->description), 120, '') }}"
    />

    <meta
        name="keywords"
        content="{{ $category->meta_keywords }}"
    />

    @if (core()->getConfigData('catalog.rich_snippets.categories.enable'))
        <script type="application/ld+json">
            {!! app('Webkul\Product\Helpers\SEO')->getCategoryJsonLd($category) !!}
        </script>
    @endif
@endPush

<x-shop::layouts :has-feature="false">
    <x-slot:title>
        {{ trim($category->meta_title) != '' ? $category->meta_title : $category->name }}
    </x-slot>

    @php
        $heading = view('shop::categories.heading', compact('category', 'collection', 'storefront', 'showDescription'))->render();

        $aside = view('shop::categories.aside', compact('collection'))->render();
    @endphp

    {!! view_render_event('bagisto.shop.categories.view.banner_path.before') !!}

    {!! view_render_event('bagisto.shop.categories.view.banner_path.after') !!}

    @if ($showProducts)
        <x-shop::msp.catalog :base="['category_id' => $category->id]">
            <x-slot:head>
                {!! $heading !!}
            </x-slot>

            <x-slot:aside>
                {!! $aside !!}
            </x-slot>
        </x-shop::msp.catalog>
    @else
        <div class="msp-catalog">
            <div class="msp-wrap msp-catalog-head">
                <div class="msp-catalog-heading">
                    {!! $heading !!}
                </div>
            </div>

            <div class="msp-wrap msp-catalog-body">
                <aside class="msp-catalog-aside">
                    {!! $aside !!}
                </aside>
            </div>
        </div>
    @endif
</x-shop::layouts>
