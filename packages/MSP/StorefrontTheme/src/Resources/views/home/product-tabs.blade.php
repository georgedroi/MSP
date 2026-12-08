@php
    $storefront = app(\MSP\StorefrontTheme\Support\Storefront::class);

    $tabs = collect($tabSections)
        ->map(function ($section) {
            $data = $section->getTypeInstance()?->sanitize((array) $section->options) ?? (array) $section->options;

            $filters = array_filter((array) ($data['filters'] ?? []), fn ($value) => filled($value));

            return [
                'id' => $section->id,
                'label' => filled($data['title'] ?? null) ? (string) $data['title'] : (string) $section->name,
                'src' => route('shop.api.products.index', $filters + ['limit' => 8]),
                'more' => route('shop.search.index', array_diff_key($filters, ['limit' => true])),
            ];
        })
        ->values();
@endphp

<div
    class="msp-section msp-section-product-tabs"
    @if ($preview ?? false)
        data-section-id="{{ $tabSections[0]->id }}"
        data-section-name="{{ $tabSections[0]->name }}"
    @endif
>
    <div class="msp-wrap">
        <v-msp-product-tabs :tabs='@json($tabs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)'>
            <div class="msp-section-head">
                <h2 class="msp-heading msp-h2">{{ $storefront->emphasis(trans('msp-storefront::app.home.products-title')) }}</h2>
            </div>
        </v-msp-product-tabs>
    </div>
</div>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-msp-product-tabs-template"
    >
        <div>
            <div class="msp-section-head">
                <h2 class="msp-heading msp-h2">{{ $storefront->emphasis(trans('msp-storefront::app.home.products-title')) }}</h2>

                <div
                    class="msp-tabs"
                    role="tablist"
                    aria-label="@lang('msp-storefront::app.home.product-groups')"
                    v-if="tabs.length > 1"
                >
                    <button
                        type="button"
                        role="tab"
                        class="msp-tab"
                        v-for="(tab, index) in tabs"
                        :key="tab.id"
                        :id="'msp-tab-' + tab.id"
                        :aria-selected="index === active ? 'true' : 'false'"
                        :aria-controls="'msp-tab-panel-' + tab.id"
                        :tabindex="index === active ? 0 : -1"
                        @click="select(index)"
                        @keydown.right.prevent="select((active + 1) % tabs.length, true)"
                        @keydown.left.prevent="select((active + tabs.length - 1) % tabs.length, true)"
                        v-text="tab.label"
                    ></button>
                </div>
            </div>

            <div
                class="msp-product-grid"
                role="tabpanel"
                :id="'msp-tab-panel-' + current.id"
                :aria-labelledby="'msp-tab-' + current.id"
                :aria-busy="isLoading ? 'true' : 'false'"
            >
                <template v-if="isLoading">
                    <div
                        class="msp-product-card is-loading"
                        v-for="n in 4"
                        :key="'loading-' + n"
                        aria-hidden="true"
                    >
                        <div class="msp-product-media"></div>
                        <div class="msp-product-line"></div>
                        <div class="msp-product-line is-short"></div>
                    </div>
                </template>

                <template v-else-if="products.length">
                    <a
                        class="msp-product-card"
                        v-for="product in products"
                        :key="product.id"
                        :href="baseUrl + '/' + product.url_key"
                    >
                        <span class="msp-product-media">
                            <img
                                :src="product.base_image.medium_image_url"
                                :alt="product.base_image.alt || product.name"
                                width="300"
                                height="375"
                                loading="lazy"
                            >

                            <span
                                class="msp-badge"
                                v-if="product.on_sale"
                            >@lang('msp-storefront::app.home.badge-sale')</span>

                            <span
                                class="msp-badge msp-badge-line"
                                v-else-if="product.is_new"
                            >@lang('msp-storefront::app.home.badge-new')</span>
                        </span>

                        <span class="msp-product-name" v-text="product.name"></span>

                        <span
                            class="msp-product-price"
                            v-html="product.price_html"
                        ></span>
                    </a>
                </template>

                <p
                    class="msp-empty"
                    v-else
                >@lang('msp-storefront::app.home.no-products')</p>
            </div>

            <div class="msp-view-all">
                <a
                    class="msp-btn-secondary"
                    :href="current.more"
                >@lang('msp-storefront::app.home.view-all')</a>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-msp-product-tabs', {
            template: '#v-msp-product-tabs-template',

            props: {
                tabs: {
                    type: Array,
                    required: true,
                },
            },

            data() {
                return {
                    active: 0,

                    products: [],

                    isLoading: true,

                    cache: {},

                    baseUrl: "{{ url('/') }}",
                };
            },

            computed: {
                current() {
                    return this.tabs[this.active] ?? {};
                },
            },

            mounted() {
                this.load();
            },

            methods: {
                select(index, focus = false) {
                    this.active = index;

                    this.load();

                    if (focus) {
                        this.$nextTick(() => document.getElementById('msp-tab-' + this.current.id)?.focus());
                    }
                },

                load() {
                    const tab = this.current;

                    if (! tab.src) {
                        this.isLoading = false;

                        return;
                    }

                    if (this.cache[tab.id]) {
                        this.products = this.cache[tab.id];

                        this.isLoading = false;

                        return;
                    }

                    this.isLoading = true;

                    this.$axios.get(tab.src)
                        .then((response) => {
                            this.cache[tab.id] = response.data.data ?? [];

                            if (this.current.id === tab.id) {
                                this.products = this.cache[tab.id];
                            }
                        })
                        .catch(() => {
                            this.products = [];
                        })
                        .finally(() => {
                            if (this.current.id === tab.id) {
                                this.isLoading = false;
                            }
                        });
                },
            },
        });
    </script>
@endPushOnce
