@inject ('productSuggestions', 'App\Support\ProductSuggestions')

@php
    $storefront = app(\MSP\StorefrontTheme\Support\Storefront::class);

    $suggestionProduct ??= null;

    $historyEnabled = $productSuggestions->historyEnabled();
@endphp

@if ($suggestionProduct || $historyEnabled)
    <v-msp-suggestions></v-msp-suggestions>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-msp-suggestions-template"
        >
            <div ref="suggestions">
                <section
                    class="msp-wrap msp-pdp-related"
                    v-if="suggested.length"
                >
                    <h2 class="msp-heading msp-pdp-related-title">{{ $storefront->emphasis(trans($suggestionProduct ? 'msp-storefront::app.product.also-like' : 'msp-storefront::app.browsing.picked')) }}</h2>

                    <div class="msp-catalog-grid">
                        <x-shop::products.card
                            v-for="product in suggested"
                            ::key="'suggested-' + product.id"
                        />
                    </div>
                </section>

                <section
                    class="msp-wrap msp-pdp-related msp-browsing"
                    v-if="viewed.length"
                >
                    <h2 class="msp-heading msp-pdp-related-title">{{ $storefront->emphasis(trans('msp-storefront::app.browsing.viewed')) }}</h2>

                    <div class="msp-catalog-grid">
                        <x-shop::products.card
                            v-for="product in viewed"
                            ::key="'viewed-' + product.id"
                        />
                    </div>

                    <p class="msp-browsing-note">
                        @lang('msp-storefront::app.browsing.note', ['days' => \App\Support\ProductSuggestions::HISTORY_DAYS])

                        <button
                            type="button"
                            class="msp-link-button"
                            @click="clear()"
                        >@lang('msp-storefront::app.browsing.clear')</button>

                        <button
                            type="button"
                            class="msp-link-button"
                            @click="turnOff()"
                        >@lang('msp-storefront::app.browsing.turn-off')</button>
                    </p>
                </section>

                <p
                    class="msp-wrap msp-browsing-note"
                    role="status"
                    v-if="message"
                >
                    <span v-text="message"></span>

                    <button
                        type="button"
                        class="msp-link-button"
                        v-if="isOff"
                        @click="turnOn()"
                    >@lang('msp-storefront::app.browsing.turn-on')</button>
                </p>
            </div>
        </script>

        <script type="module">
            app.component('v-msp-suggestions', {
                template: '#v-msp-suggestions-template',

                data() {
                    return {
                        enabled: @json($historyEnabled),

                        productId: @json($suggestionProduct ? (int) $suggestionProduct->id : null),

                        suggested: @json($suggestionProduct ? $productSuggestions->forProduct($suggestionProduct) : []),

                        viewed: [],

                        isOff: false,

                        message: '',
                    };
                },

                created() {
                    this.storageKey = 'msp-browsing';
                    this.maxItems = {{ \App\Support\ProductSuggestions::HISTORY_LIMIT }};
                    this.maxAge = {{ \App\Support\ProductSuggestions::HISTORY_DAYS }} * 24 * 60 * 60 * 1000;
                    this.messages = {{ \Illuminate\Support\Js::from(['cleared' => trans('msp-storefront::app.browsing.cleared'), 'off' => trans('msp-storefront::app.browsing.off')]) }};
                },

                mounted() {
                    this.isOff = this.read().off;

                    if (this.productId && this.enabled && this.isOff) {
                        this.message = this.messages.off;
                    }

                    if (! this.enabled) {
                        this.write([]);
                    }

                    const history = this.history();

                    this.remember();

                    if (this.productId || history.length) {
                        this.loadWhenNear(history);
                    }
                },

                beforeUnmount() {
                    this.observer?.disconnect();
                },

                methods: {
                    read() {
                        try {
                            const saved = JSON.parse(localStorage.getItem(this.storageKey)) || {};

                            return { off: saved.off === true, items: Array.isArray(saved.items) ? saved.items : [] };
                        } catch (error) {
                            return { off: false, items: [] };
                        }
                    },

                    write(items, off = this.isOff) {
                        try {
                            if (! items.length && ! off) {
                                localStorage.removeItem(this.storageKey);

                                return;
                            }

                            localStorage.setItem(this.storageKey, JSON.stringify({ off, items }));
                        } catch (error) {
                        }
                    },

                    history() {
                        if (! this.enabled || this.isOff) {
                            return [];
                        }

                        const oldest = Date.now() - this.maxAge;
                        const items = this.read().items.filter((item) => Number.isInteger(item?.id) && item.id > 0 && item.at > oldest);

                        this.write(items);

                        return [...new Set(items.map((item) => item.id))].slice(0, this.maxItems);
                    },

                    remember() {
                        if (! this.productId || ! this.enabled || this.isOff) {
                            return;
                        }

                        const items = this.read().items.filter((item) => item.id !== this.productId);

                        this.write([{ id: this.productId, at: Date.now() }, ...items].slice(0, this.maxItems));

                        this.countView();
                    },

                    countView() {
                        const key = this.storageKey + '-counted';

                        try {
                            const counted = JSON.parse(sessionStorage.getItem(key)) || [];

                            if (counted.includes(this.productId)) {
                                return;
                            }

                            sessionStorage.setItem(key, JSON.stringify([...counted, this.productId]));
                        } catch (error) {
                            return;
                        }

                        this.$axios.post({{ \Illuminate\Support\Js::from($suggestionProduct ? route('manpleasure.browsing.view', $suggestionProduct->id) : '') }})
                            .catch(() => {});
                    },

                    loadWhenNear(history) {
                        this.observer = new IntersectionObserver((entries) => {
                            if (entries.some((entry) => entry.isIntersecting)) {
                                this.observer.disconnect();

                                this.load(history);
                            }
                        }, { rootMargin: '600px' });

                        this.observer.observe(this.$refs.suggestions);
                    },

                    load(history) {
                        this.$axios.post(@json(route('manpleasure.browsing.suggestions')), { product: this.productId, viewed: history })
                            .then((response) => {
                                this.suggested = response.data.suggested;

                                this.viewed = this.isOff ? [] : response.data.viewed;
                            })
                            .catch(() => {});
                    },

                    clear() {
                        this.write([]);

                        this.viewed = [];

                        this.message = this.messages.cleared;

                        this.forgetSuggestions();
                    },

                    turnOff() {
                        this.isOff = true;

                        this.write([]);

                        this.viewed = [];

                        this.message = this.messages.off;

                        this.forgetSuggestions();
                    },

                    turnOn() {
                        this.isOff = false;

                        this.write([]);

                        this.message = '';

                        this.remember();
                    },

                    forgetSuggestions() {
                        if (this.productId) {
                            this.load([]);
                        } else {
                            this.suggested = [];
                        }
                    },
                },
            });
        </script>
    @endPushOnce
@endif
