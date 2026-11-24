@php
    $channel = core()->getCurrentChannel();
    $campaigns = collect(['mp-hero', 'mp-benefits', 'mp-promos'])->mapWithKeys(function ($class) use ($sections) {
        return [$class => $sections->first(fn ($section) => $section->type === \Webkul\Theme\Enums\SectionTypeEnum::STATIC_CONTENT->value && str_contains($section->options['html'] ?? '', $class))];
    });
    $heroSection = $campaigns['mp-hero'] ?? $sections->firstWhere('type', \Webkul\Theme\Enums\SectionTypeEnum::IMAGE_CAROUSEL->value);
    $benefitsSection = $campaigns['mp-benefits'] ?? $sections->firstWhere('type', \Webkul\Theme\Enums\SectionTypeEnum::SERVICES_CONTENT->value);
    $categoryTree = collect(isset($categories) ? $categories->resolve() : []);
    $categoryLinks = $categoryTree->keyBy('name');
    $customer = auth()->guard('customer')->user();
    $homepageMedia = app(\App\Support\HomepageMedia::class);
    $branchIds = function ($node) use (&$branchIds) {
        return collect([$node['id']])->merge(collect($node['children'] ?? [])->flatMap($branchIds));
    };
    $feedCategories = $categoryTree->map(fn ($category) => [
        'id' => $category['id'],
        'name' => $category['name'],
        'ids' => $branchIds($category)->implode(','),
    ])->values();
@endphp

@push('meta')
    <meta name="title" content="{{ $channel->home_seo['meta_title'] ?? 'MANPLEASURE' }}">
    <meta name="description" content="{{ $channel->home_seo['meta_description'] ?? '' }}">
    <meta name="keywords" content="{{ $channel->home_seo['meta_keywords'] ?? '' }}">
@endpush

<x-shop::layouts>
    <x-slot:title>{{ $channel->home_seo['meta_title'] ?? 'MANPLEASURE' }}</x-slot>

    <div class="mp-market">
        <div class="mp-market-top">
            @if ($categoryTree->isNotEmpty())
                <nav class="mp-market-categories" aria-label="{{ trans('manpleasure.market.categories') }}" v-pre>
                    <h2>{{ trans('manpleasure.market.categories') }}</h2>

                    <ul>
                        @foreach ($categoryTree->take(10) as $category)
                            <li>
                                <a class="mp-market-category" href="{{ $category['url'] }}">{{ $category['name'] }}</a>

                                @foreach (collect($category['children'] ?? [])->take(2) as $child)
                                    <a href="{{ $child['url'] }}">{{ $child['name'] }}</a>
                                @endforeach
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif

            <div class="mp-market-center">
                @if ($heroSection)
                    @include('shop::home.section', ['section' => $heroSection])
                @else
                    <section class="mp-hero" aria-label="{{ trans('manpleasure.campaign-alt') }}">
                        <img class="mp-hero-image" src="{{ $homepageMedia->url('hero_image') }}" alt="{{ trans('manpleasure.campaign-alt') }}" width="825" height="311" fetchpriority="high">
                        <div class="mp-hero-copy">
                            <p class="mp-eyebrow">{{ trans('manpleasure.eyebrow') }}</p>
                            <h1><span>{{ trans('manpleasure.hero-explore') }}</span><span>{{ trans('manpleasure.hero-your') }}</span><span class="mp-pink">{{ trans('manpleasure.hero-style') }}</span></h1>
                            <p class="mp-hero-description">{{ trans('manpleasure.hero-description') }}<br>{{ trans('manpleasure.hero-description-second') }}</p>
                            <a class="mp-button" href="{{ route('shop.search.index') }}">{{ trans('manpleasure.shop-now') }} <span class="icon-arrow-right" aria-hidden="true"></span></a>
                        </div>
                    </section>
                @endif

                @if ($campaigns['mp-promos'])
                    @include('shop::home.section', ['section' => $campaigns['mp-promos']])
                @else
                    <section class="mp-promos" aria-label="{{ trans('manpleasure.collections-label') }}">
                        <a class="mp-promo" href="{{ $categoryLinks->get('Men’s Care')['url'] ?? $categoryLinks->get("Men's Care")['url'] ?? route('shop.search.index') }}">
                            <img src="{{ $homepageMedia->url('promo_care_image') }}" alt="{{ trans('manpleasure.care-title') }}" loading="lazy">
                            <div>
                                <h2>{{ trans('manpleasure.care-title') }}<br>{{ trans('manpleasure.care-subtitle') }}</h2>
                                <span class="mp-promo-action">{{ trans('manpleasure.shop-now') }} <span class="icon-arrow-right" aria-hidden="true"></span></span>
                            </div>
                        </a>
                        <a class="mp-promo" href="{{ $categoryLinks->get('For Couples')['url'] ?? route('shop.search.index') }}">
                            <img src="{{ $homepageMedia->url('promo_couples_image') }}" alt="{{ trans('manpleasure.promo-elevate') }}" loading="lazy">
                            <div>
                                <h2>{{ trans('manpleasure.promo-elevate') }}<br><span class="mp-pink">{{ trans('manpleasure.promo-everyday') }}</span></h2>
                                <span class="mp-promo-action">{{ trans('manpleasure.explore-now') }} <span class="icon-arrow-right" aria-hidden="true"></span></span>
                            </div>
                        </a>
                    </section>
                @endif
            </div>

            <aside class="mp-market-account" aria-label="{{ trans('manpleasure.account') }}" v-pre>
                @if ($customer)
                    <p class="mp-market-greeting">{{ trans('manpleasure.market.hello', ['name' => $customer->first_name]) }}</p>
                    <p class="mp-market-note">{{ trans('manpleasure.market.signed-in') }}</p>

                    <a class="mp-market-primary" href="{{ route('shop.customers.account.orders.index') }}">{{ trans('manpleasure.market.orders') }}</a>
                @else
                    <p class="mp-market-greeting">{{ trans('manpleasure.market.welcome') }}</p>
                    <p class="mp-market-note">{{ trans('manpleasure.market.welcome-text') }}</p>

                    <a class="mp-market-primary" href="{{ route('shop.customer.session.index') }}">{{ trans('manpleasure.market.sign-in') }}</a>
                    <a class="mp-market-secondary" href="{{ route('shop.customers.register.index') }}">{{ trans('manpleasure.market.register') }}</a>
                @endif

                <div class="mp-market-shortcuts">
                    <a href="{{ route('shop.customers.account.orders.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2h12v20l-3-2-3 2-3-2-3 2z M9 7h6 M9 11h6 M9 15h4" /></svg>
                        <span>{{ trans('manpleasure.market.orders') }}</span>
                    </a>
                    <a href="{{ route('shop.customers.account.wishlist.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-8-5-8-11a4.5 4.5 0 0 1 8-3 4.5 4.5 0 0 1 8 3c0 6-8 11-8 11z" /></svg>
                        <span>{{ trans('manpleasure.wishlist') }}</span>
                    </a>
                    <a href="{{ route('shop.checkout.cart.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 8h14l-1 13H6z M9 8V6a3 3 0 0 1 6 0v2" /></svg>
                        <span>{{ trans('manpleasure.cart') }}</span>
                    </a>
                    <a href="{{ route('shop.customers.account.profile.index') }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M4 21a8 8 0 0 1 16 0" /></svg>
                        <span>{{ trans('manpleasure.account') }}</span>
                    </a>
                </div>

                @if ($benefitsSection)
                    @include('shop::home.section', ['section' => $benefitsSection])
                @else
                    <x-shop::store-benefits />
                @endif
            </aside>
        </div>

        <v-home-feed
            src="{{ route('shop.api.products.index') }}"
            product-url="{{ route('shop.product_or_category.index', ':slug') }}"
            :categories="{{ json_encode($feedCategories) }}"
        >
            <section class="mp-feed" aria-label="{{ trans('manpleasure.market.feed-title') }}">
                <div class="mp-feed-tabs">
                    <span class="is-active">{{ trans('manpleasure.market.feed-title') }}</span>
                </div>

                <div class="mp-feed-grid">
                    @for ($i = 0; $i < 12; $i++)
                        <div class="mp-feed-card is-loading" aria-hidden="true"><span class="mp-feed-image shimmer"></span></div>
                    @endfor
                </div>
            </section>
        </v-home-feed>

        @php
            $remainingSections = $sections->reject(fn ($section) => $campaigns->filter()->contains('id', $section->id)
                || $section->id === $heroSection?->id
                || $section->id === $benefitsSection?->id
                || $section->getTypeInstance()?->rendersInLayout());
        @endphp

        @if ($remainingSections->isNotEmpty())
            <div class="mp-storefront-sections">
                @foreach ($remainingSections as $section)
                    @include('shop::home.section', ['section' => $section])
                @endforeach
            </div>
        @endif

        <section class="mp-market-about" v-pre>
            <h2>{{ trans('manpleasure.market.about-title') }}</h2>
            <p>{{ trans('manpleasure.market.about-text') }}</p>
        </section>
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-home-feed-template"
        >
            <section class="mp-feed" aria-label="{{ trans('manpleasure.market.feed-title') }}">
                <div class="mp-feed-tabs" role="tablist">
                    <button
                        type="button"
                        role="tab"
                        :class="{ 'is-active': active === null }"
                        :aria-selected="active === null"
                        @click="choose(null)"
                    >
                        {{ trans('manpleasure.market.feed-title') }}
                    </button>

                    <button
                        type="button"
                        role="tab"
                        v-for="category in categories"
                        :key="category.id"
                        :class="{ 'is-active': active === category.id }"
                        :aria-selected="active === category.id"
                        @click="choose(category.id)"
                        v-text="category.name"
                    ></button>
                </div>

                <div class="mp-feed-grid" v-if="products.length">
                    <a
                        class="mp-feed-card"
                        v-for="product in products"
                        :key="product.id"
                        :href="productUrl.replace(':slug', product.url_key)"
                    >
                        <span class="mp-feed-image">
                            <img
                                :src="product.base_image.medium_image_url"
                                :alt="product.base_image.alt || product.name"
                                loading="lazy"
                                width="300"
                                height="300"
                            >

                            <span class="mp-feed-badge" v-if="product.on_sale">{{ trans('shop::app.components.products.card.sale') }}</span>
                            <span class="mp-feed-badge is-new" v-else-if="product.is_new">{{ trans('shop::app.components.products.card.new') }}</span>
                        </span>

                        <span class="mp-feed-name" v-text="product.name"></span>

                        <span class="mp-feed-price" v-html="product.price_html"></span>
                    </a>
                </div>

                <div class="mp-feed-grid" v-else-if="loading">
                    <div class="mp-feed-card is-loading" aria-hidden="true" v-for="index in 12" :key="index">
                        <span class="mp-feed-image shimmer"></span>
                    </div>
                </div>

                <p class="mp-feed-message" v-else-if="failed">
                    {{ trans('manpleasure.load-error') }}
                    <button type="button" @click="load()">{{ trans('manpleasure.try-again') }}</button>
                </p>

                <p class="mp-feed-message" v-else>{{ trans('manpleasure.products-empty-title') }}</p>

                <div class="mp-feed-more" v-if="products.length">
                    <button
                        type="button"
                        v-if="page < lastPage"
                        :disabled="loading"
                        @click="load(page + 1)"
                    >
                        {{ trans('manpleasure.market.load-more') }}
                    </button>

                    <span v-else>{{ trans('manpleasure.market.feed-end') }}</span>
                </div>
            </section>
        </script>

        <script type="module">
            app.component('v-home-feed', {
                template: '#v-home-feed-template',

                props: ['src', 'productUrl', 'categories'],

                data() {
                    return {
                        active: null,
                        products: [],
                        page: 1,
                        lastPage: 1,
                        loading: true,
                        failed: false,
                        request: 0,
                    };
                },

                mounted() {
                    this.load();
                },

                methods: {
                    choose(categoryId) {
                        if (this.active === categoryId) {
                            return;
                        }

                        this.active = categoryId;
                        this.products = [];
                        this.load();
                    },

                    load(page = 1) {
                        const request = ++this.request;
                        const params = { page, limit: 12 };

                        if (this.active !== null) {
                            params.category_id = this.categories.find((category) => category.id === this.active)?.ids ?? this.active;
                        }

                        this.loading = true;
                        this.failed = false;

                        this.$axios.get(this.src, { params })
                            .then(({ data }) => {
                                if (request !== this.request) {
                                    return;
                                }

                                this.products = page === 1 ? data.data : this.products.concat(data.data);
                                this.page = data.meta?.current_page ?? page;
                                this.lastPage = data.meta?.last_page ?? page;
                                this.loading = false;
                            })
                            .catch(() => {
                                if (request !== this.request) {
                                    return;
                                }

                                this.loading = false;
                                this.failed = true;
                            });
                    },
                },
            });
        </script>
    @endPushOnce

    @if ($preview ?? false)
        @include('shop::home.preview-bridge')
    @endif
</x-shop::layouts>
