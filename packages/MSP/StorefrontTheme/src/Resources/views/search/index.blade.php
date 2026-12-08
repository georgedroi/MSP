@php
    $searchTitle = $suggestion ?? $query;

    $collectionTitle = collect([
        'best_sellers' => 'manpleasure.market.hot-title',
        'on_sale' => 'manpleasure.market.sale-title',
        'new' => 'manpleasure.market.new-title',
        'featured' => 'manpleasure.market.featured-title',
    ])->first(fn ($key, $param) => request()->filled($param));

    $isFullCatalog = ! $searchTitle && ! request()->hasAny(['new', 'featured', 'on_sale', 'best_sellers', 'category_id', 'image-search']);

    $title = match (true) {
        (bool) $searchTitle => trans('shop::app.search.title', ['query' => $searchTitle]),
        $collectionTitle !== null && ! request()->has('category_id') => trans($collectionTitle),
        $isFullCatalog => trans('manpleasure.all-products'),
        default => trans('shop::app.search.results'),
    };

    $searchInstead = $suggestion ? $query : null;

    $collection = app(\MSP\StorefrontTheme\Support\Storefront::class)->collection(
        app(\Webkul\Category\Repositories\CategoryRepository::class)->find(core()->getCurrentChannel()->root_category_id)
    );
@endphp

@push('meta')
    <meta
        name="description"
        content="{{ $title }}"
    />

    <meta
        name="keywords"
        content="{{ $title }}"
    />
@endPush

<x-shop::layouts :has-feature="false">
    <x-slot:title>
        {{ $title }}
    </x-slot>

    @if (request()->has('image-search'))
        <div class="msp-wrap msp-image-results">
            @include('shop::search.images.results')
        </div>
    @endif

    <x-shop::msp.catalog>
        <x-slot:head>
            <div v-pre>
                <nav
                    class="msp-breadcrumb"
                    aria-label="@lang('msp-storefront::app.catalog.breadcrumb')"
                >
                    <a href="{{ route('shop.home.index') }}">@lang('msp-storefront::app.catalog.home')</a>

                    <span aria-hidden="true">/</span>

                    <span aria-current="page">@lang('msp-storefront::app.catalog.search')</span>
                </nav>

                <p class="msp-eyebrow">@lang('msp-storefront::app.catalog.search')</p>

                <h1 class="msp-heading msp-catalog-title msp-search-title">{{ $title }}</h1>

                @if ($searchInstead)
                    <form
                        class="msp-catalog-lead"
                        action="{{ route('shop.search.index') }}"
                        role="search"
                    >
                        <input
                            type="hidden"
                            name="query"
                            value="{{ $searchInstead }}"
                        >

                        <input
                            type="hidden"
                            name="suggest"
                            value="0"
                        >

                        {{ trans('shop::app.search.suggest') }}

                        <button
                            type="submit"
                            class="msp-link-button"
                        >{{ $searchInstead }}</button>
                    </form>
                @endif
            </div>
        </x-slot>

        <x-slot:aside>
            @include('shop::categories.aside', ['collection' => ['children' => [], 'others' => $collection['others']], 'othersTitle' => trans('msp-storefront::app.catalog.collections')])
        </x-slot>
    </x-shop::msp.catalog>
</x-shop::layouts>
