@props([
    'base' => [],
])

<v-msp-catalog :base='@json((object) $base, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)'>
    <template #head>
        {{ $head ?? '' }}
    </template>

    <template #aside>
        {{ $aside ?? '' }}
    </template>
</v-msp-catalog>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-msp-catalog-template"
    >
        <div class="msp-catalog">
            <div class="msp-wrap msp-catalog-head">
                <div class="msp-catalog-heading">
                    <slot name="head"></slot>
                </div>

                <div class="msp-catalog-tools">
                    <span
                        class="msp-catalog-count"
                        aria-live="polite"
                        v-if="! isLoading"
                        v-text="countLabel"
                    ></span>

                    <label class="msp-catalog-sort">
                        @lang('msp-storefront::app.catalog.sort')

                        <select
                            class="msp-input"
                            v-model="state.sort"
                        >
                            <option value="">@lang('msp-storefront::app.catalog.sort-recommended')</option>
                            <option value="created_at-desc">@lang('msp-storefront::app.catalog.sort-newest')</option>
                            <option value="price-asc">@lang('msp-storefront::app.catalog.sort-price-low')</option>
                            <option value="price-desc">@lang('msp-storefront::app.catalog.sort-price-high')</option>
                            <option value="name-asc">@lang('msp-storefront::app.catalog.sort-name')</option>
                        </select>
                    </label>
                </div>
            </div>

            <div class="msp-wrap msp-catalog-body">
                <aside
                    class="msp-catalog-aside"
                    aria-label="@lang('msp-storefront::app.catalog.filters')"
                >
                    <div class="msp-filter-group">
                        <p class="msp-filter-title">@lang('msp-storefront::app.catalog.show-only')</p>

                        <div class="msp-chips">
                            <button
                                type="button"
                                class="msp-chip-toggle"
                                v-for="chip in chips"
                                :key="chip.key"
                                :aria-pressed="state[chip.key] ? 'true' : 'false'"
                                @click="toggle(chip.key)"
                                v-text="chip.label"
                            ></button>
                        </div>
                    </div>

                    <form
                        class="msp-filter-group"
                        @submit.prevent="applyPrice"
                    >
                        <p class="msp-filter-title">@lang('msp-storefront::app.catalog.price', ['currency' => core()->getCurrentCurrencyCode()])</p>

                        <div class="msp-price-range">
                            <input
                                class="msp-input"
                                type="number"
                                min="0"
                                inputmode="numeric"
                                aria-label="@lang('msp-storefront::app.catalog.price-min')"
                                placeholder="@lang('msp-storefront::app.catalog.min')"
                                v-model="priceMin"
                                @change="applyPrice"
                            >

                            <span aria-hidden="true">–</span>

                            <input
                                class="msp-input"
                                type="number"
                                min="0"
                                inputmode="numeric"
                                aria-label="@lang('msp-storefront::app.catalog.price-max')"
                                placeholder="@lang('msp-storefront::app.catalog.max')"
                                v-model="priceMax"
                                @change="applyPrice"
                            >
                        </div>
                    </form>

                    <button
                        type="button"
                        class="msp-link-button"
                        v-if="hasFilters"
                        @click="clearFilters"
                    >@lang('msp-storefront::app.catalog.clear')</button>

                    <slot name="aside"></slot>
                </aside>

                <div class="msp-catalog-results">
                    {!! view_render_event('bagisto.shop.categories.view.grid.product_card.before') !!}

                    <div
                        class="msp-catalog-grid"
                        v-if="isLoading"
                        aria-hidden="true"
                    >
                        <div
                            class="msp-product-card is-loading"
                            v-for="n in 6"
                            :key="n"
                        >
                            <div class="msp-product-media"></div>
                            <div class="msp-product-line"></div>
                            <div class="msp-product-line is-short"></div>
                        </div>
                    </div>

                    <div
                        class="msp-catalog-grid"
                        v-else-if="products.length"
                    >
                        <x-shop::products.card
                            ::mode="'grid'"
                            v-for="product in products"
                            ::key="product.id"
                        />
                    </div>

                    <div
                        class="msp-catalog-empty"
                        v-else
                    >
                        <p class="msp-heading">@lang('msp-storefront::app.catalog.empty-title')</p>

                        <p>@lang('msp-storefront::app.catalog.empty-text')</p>

                        <button
                            type="button"
                            class="msp-btn-secondary"
                            v-if="hasFilters"
                            @click="clearFilters"
                        >@lang('msp-storefront::app.catalog.clear')</button>
                    </div>

                    {!! view_render_event('bagisto.shop.categories.view.grid.product_card.after') !!}

                    <div
                        class="msp-catalog-more"
                        v-if="! isLoading && products.length && total > products.length"
                    >
                        <span v-text="showingLabel"></span>

                        <span
                            class="msp-progress"
                            aria-hidden="true"
                        >
                            <span :style="{ width: Math.round(products.length / total * 100) + '%' }"></span>
                        </span>

                        <button
                            type="button"
                            class="msp-btn-secondary"
                            :disabled="isLoadingMore"
                            :aria-busy="isLoadingMore ? 'true' : 'false'"
                            @click="loadMore"
                        >@lang('msp-storefront::app.catalog.load-more')</button>
                    </div>
                </div>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-msp-catalog', {
            template: '#v-msp-catalog-template',

            props: {
                base: {
                    type: Object,
                    default: () => ({}),
                },
            },

            data() {
                return {
                    state: {
                        sort: '',
                        on_sale: '',
                        new: '',
                        best_sellers: '',
                        featured: '',
                        price: '',
                    },

                    passthrough: {},

                    priceMin: '',

                    priceMax: '',

                    products: [],

                    total: 0,

                    nextUrl: null,

                    isLoading: true,

                    isLoadingMore: false,

                    request: 0,

                    chips: [
                        { key: 'on_sale', label: "@lang('msp-storefront::app.catalog.on-sale')" },
                        { key: 'new', label: "@lang('msp-storefront::app.catalog.new')" },
                        { key: 'best_sellers', label: "@lang('msp-storefront::app.catalog.best-sellers')" },
                        { key: 'featured', label: "@lang('msp-storefront::app.catalog.featured')" },
                    ],
                };
            },

            computed: {
                params() {
                    const params = { ...this.passthrough, ...this.base };

                    Object.entries(this.state).forEach(([key, value]) => {
                        if (value !== '' && value !== null) {
                            params[key] = value;
                        }
                    });

                    return params;
                },

                hasFilters() {
                    return ['on_sale', 'new', 'best_sellers', 'featured', 'price'].some((key) => this.state[key] !== '');
                },

                countLabel() {
                    return (this.total === 1
                        ? "@lang('msp-storefront::app.catalog.count-one')"
                        : "@lang('msp-storefront::app.catalog.count', ['count' => '__COUNT__'])"
                    ).replace('__COUNT__', this.total);
                },

                showingLabel() {
                    return "@lang('msp-storefront::app.catalog.showing', ['shown' => '__SHOWN__', 'total' => '__TOTAL__'])"
                        .replace('__SHOWN__', this.products.length)
                        .replace('__TOTAL__', this.total);
                },
            },

            watch: {
                params: {
                    handler() {
                        this.syncUrl();

                        this.load();
                    },

                    deep: true,
                },
            },

            created() {
                const query = new URLSearchParams(window.location.search);

                query.forEach((value, key) => {
                    if (Object.prototype.hasOwnProperty.call(this.state, key)) {
                        this.state[key] = value;
                    } else if (! ['page', 'limit', 'mode'].includes(key) && ! Object.prototype.hasOwnProperty.call(this.base, key)) {
                        this.passthrough[key] = value;
                    }
                });

                if (this.state.price) {
                    const [min, max] = this.state.price.split(',');

                    this.priceMin = min && min !== '0' ? min : '';

                    this.priceMax = max && max !== '{{ \MSP\StorefrontTheme\Support\Storefront::PRICE_CEILING }}' ? max : '';
                }

                this.load();
            },

            methods: {
                toggle(key) {
                    this.state[key] = this.state[key] ? '' : '1';
                },

                applyPrice() {
                    const min = Math.max(0, parseInt(this.priceMin, 10) || 0);

                    const max = parseInt(this.priceMax, 10) || 0;

                    this.state.price = (min || max)
                        ? min + ',' + (max >= min && max ? max : {{ \MSP\StorefrontTheme\Support\Storefront::PRICE_CEILING }})
                        : '';
                },

                clearFilters() {
                    ['on_sale', 'new', 'best_sellers', 'featured', 'price'].forEach((key) => {
                        this.state[key] = '';
                    });

                    this.priceMin = '';

                    this.priceMax = '';
                },

                syncUrl() {
                    const query = new URLSearchParams();

                    Object.entries({ ...this.passthrough, ...this.state }).forEach(([key, value]) => {
                        if (value !== '' && value !== null) {
                            query.set(key, value);
                        }
                    });

                    const search = query.toString();

                    window.history.replaceState({}, '', window.location.pathname + (search ? '?' + search : ''));
                },

                load() {
                    const request = ++this.request;

                    this.isLoading = true;

                    this.$axios.get("{{ route('shop.api.products.index') }}", { params: this.params })
                        .then((response) => {
                            if (request !== this.request) {
                                return;
                            }

                            this.products = response.data.data ?? [];

                            this.total = response.data.meta?.total ?? this.products.length;

                            this.nextUrl = response.data.links?.next ?? null;
                        })
                        .catch(() => {
                            if (request === this.request) {
                                this.products = [];

                                this.total = 0;

                                this.nextUrl = null;
                            }
                        })
                        .finally(() => {
                            if (request === this.request) {
                                this.isLoading = false;
                            }
                        });
                },

                loadMore() {
                    if (! this.nextUrl || this.isLoadingMore) {
                        return;
                    }

                    const request = this.request;

                    this.isLoadingMore = true;

                    this.$axios.get(this.nextUrl)
                        .then((response) => {
                            if (request !== this.request) {
                                return;
                            }

                            this.products = [...this.products, ...(response.data.data ?? [])];

                            this.nextUrl = response.data.links?.next ?? null;
                        })
                        .catch(() => {})
                        .finally(() => {
                            this.isLoadingMore = false;
                        });
                },
            },
        });
    </script>
@endPushOnce
