<div v-pre>
    <nav
        class="msp-breadcrumb"
        aria-label="@lang('msp-storefront::app.catalog.breadcrumb')"
    >
        <a href="{{ route('shop.home.index') }}">@lang('msp-storefront::app.catalog.home')</a>

        @foreach ($category->ancestors()->defaultOrder()->get()->filter(fn ($ancestor) => $ancestor->parent_id) as $ancestor)
            <span aria-hidden="true">/</span>

            <a href="{{ $ancestor->url }}">{{ $ancestor->name }}</a>
        @endforeach

        <span aria-hidden="true">/</span>

        <span aria-current="page">{{ $category->name }}</span>
    </nav>

    @if ($collection['number'])
        <p class="msp-eyebrow">@lang('msp-storefront::app.catalog.collection', ['number' => $collection['number']])</p>
    @endif

    <h1 class="msp-heading msp-catalog-title">{{ $storefront->collectionTitle($category->name) }}</h1>

    {!! view_render_event('bagisto.shop.categories.view.description.before') !!}

    @if ($showDescription)
        <div class="msp-catalog-lead">
            {!! clean_content((string) $category->description) !!}
        </div>
    @endif

    {!! view_render_event('bagisto.shop.categories.view.description.after') !!}
</div>
