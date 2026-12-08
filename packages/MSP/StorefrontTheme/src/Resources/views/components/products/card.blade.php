<v-product-card
    {{ $attributes }}
    :product="product"
>
</v-product-card>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-product-card-template"
    >
        <article class="msp-card-product">
            <div class="msp-card-media">
                {!! view_render_event('bagisto.shop.components.products.card.image.before') !!}

                <a
                    :href="productUrl"
                    :aria-label="product.name"
                    tabindex="-1"
                >
                    <img
                        :src="product.base_image.medium_image_url"
                        :srcset="product.base_image.small_image_url + ' 150w, ' + product.base_image.medium_image_url + ' 300w'"
                        sizes="(max-width: 767px) 50vw, 300px"
                        :alt="product.base_image.alt || product.name"
                        width="300"
                        height="375"
                        loading="lazy"
                        decoding="async"
                    >
                </a>

                {!! view_render_event('bagisto.shop.components.products.card.image.after') !!}

                <span
                    class="msp-badge"
                    v-if="product.on_sale"
                >@lang('shop::app.components.products.card.sale')</span>

                <span
                    class="msp-badge msp-badge-line"
                    v-else-if="product.is_new"
                >@lang('shop::app.components.products.card.new')</span>

                {!! view_render_event('bagisto.shop.components.products.card.compare_option.before') !!}

                @if (core()->getConfigData('catalog.products.settings.compare_option'))
                    <button
                        type="button"
                        class="msp-card-compare"
                        aria-label="@lang('shop::app.components.products.card.add-to-compare')"
                        @click="addToCompare(product.id)"
                    >
                        <span
                            class="icon-compare"
                            aria-hidden="true"
                        ></span>
                    </button>
                @endif

                {!! view_render_event('bagisto.shop.components.products.card.compare_option.after') !!}
            </div>

            <div class="msp-card-info">
                <a
                    class="msp-card-text"
                    :href="productUrl"
                >
                    {!! view_render_event('bagisto.shop.components.products.card.name.before') !!}

                    <span
                        class="msp-card-name"
                        v-text="product.name"
                    ></span>

                    {!! view_render_event('bagisto.shop.components.products.card.name.after') !!}

                    {!! view_render_event('bagisto.shop.components.products.card.price.before') !!}

                    <span
                        class="msp-card-price"
                        v-html="product.price_html"
                    ></span>

                    {!! view_render_event('bagisto.shop.components.products.card.price.after') !!}
                </a>

                {!! view_render_event('bagisto.shop.components.products.card.wishlist_option.before') !!}

                @if (core()->getConfigData('customer.settings.wishlist.wishlist_option'))
                    <button
                        type="button"
                        class="msp-card-wish"
                        aria-label="@lang('shop::app.components.products.card.add-to-wishlist')"
                        :aria-pressed="product.is_wishlist ? 'true' : 'false'"
                        @click="addToWishlist()"
                    >
                        <svg
                            aria-hidden="true"
                            width="18"
                            height="18"
                            viewBox="0 0 24 24"
                            :fill="product.is_wishlist ? 'currentColor' : 'none'"
                            stroke="currentColor"
                            stroke-width="1.6"
                        >
                            <path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z" />
                        </svg>
                    </button>
                @endif

                {!! view_render_event('bagisto.shop.components.products.card.wishlist_option.after') !!}
            </div>

            @if (core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
                {!! view_render_event('bagisto.shop.components.products.card.add_to_cart.before') !!}

                <button
                    type="button"
                    class="msp-card-add"
                    :aria-busy="isAddingToCart ? 'true' : 'false'"
                    :disabled="! product.is_saleable || isAddingToCart"
                    @click="addToCart()"
                >
                    <template v-if="cartState === 'adding'">@lang('manpleasure.cart-page.adding')</template>

                    <template v-else-if="cartState === 'added'">@lang('manpleasure.cart-page.added-button') <span aria-hidden="true">&check;</span></template>

                    <template v-else-if="! product.is_saleable">@lang('msp-storefront::app.catalog.sold-out')</template>

                    <template v-else-if="product.needs_options">@lang('shop::app.components.products.card.select-options')</template>

                    <template v-else>@lang('shop::app.components.products.card.add-to-cart')</template>
                </button>

                {!! view_render_event('bagisto.shop.components.products.card.add_to_cart.after') !!}
            @endif
        </article>
    </script>

    <script type="module">
        app.component('v-product-card', {
            template: '#v-product-card-template',

            props: ['mode', 'product'],

            data() {
                return {
                    isCustomer: '{{ auth()->guard('customer')->check() }}',

                    isAddingToCart: false,

                    cartState: '',

                    cartStateTimer: null,
                }
            },

            computed: {
                productUrl() {
                    return '{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', this.product.url_key);
                },
            },

            beforeUnmount() {
                clearTimeout(this.cartStateTimer);
            },

            methods: {
                addToWishlist() {
                    if (! this.isCustomer) {
                        window.location.href = "{{ route('shop.customer.session.index') }}";

                        return;
                    }

                    this.$axios.post("{{ route('shop.api.customers.account.wishlist.store') }}", {
                            product_id: this.product.id,
                        })
                        .then(response => {
                            this.product.is_wishlist = ! this.product.is_wishlist;

                            this.$emitter.emit('add-flash', { type: 'success', message: response.data.data.message });
                        })
                        .catch(() => {});
                },

                addToCompare(productId) {
                    if (this.isCustomer) {
                        this.$axios.post("{{ route('shop.api.compare.store') }}", {
                                product_id: productId,
                            })
                            .then(response => {
                                this.$emitter.emit('add-flash', { type: 'success', message: response.data.data.message });
                            })
                            .catch(error => {
                                if ([400, 422].includes(error.response.status)) {
                                    this.$emitter.emit('add-flash', { type: 'warning', message: error.response.data.data.message });

                                    return;
                                }

                                this.$emitter.emit('add-flash', { type: 'error', message: error.response.data.message });
                            });

                        return;
                    }

                    let items = JSON.parse(localStorage.getItem('compare_items') || '[]');

                    if (items.includes(productId)) {
                        this.$emitter.emit('add-flash', { type: 'warning', message: "@lang('shop::app.components.products.card.already-in-compare')" });

                        return;
                    }

                    items.push(productId);

                    localStorage.setItem('compare_items', JSON.stringify(items));

                    this.$emitter.emit('add-flash', { type: 'success', message: "@lang('shop::app.components.products.card.add-to-compare-success')" });
                },

                addToCart() {
                    if (this.product.needs_options) {
                        window.location.href = this.productUrl;

                        return;
                    }

                    clearTimeout(this.cartStateTimer);

                    this.isAddingToCart = true;

                    this.cartState = 'adding';

                    this.$axios.post("{{ route('shop.api.checkout.cart.store') }}", {
                            quantity: 1,
                            product_id: this.product.id,
                        })
                        .then(response => {
                            if (response.data.message) {
                                this.$emitter.emit('update-mini-cart', response.data.data);

                                this.$emitter.emit('cart-item-added');

                                this.cartState = 'added';

                                this.cartStateTimer = setTimeout(() => {
                                    this.cartState = '';
                                }, 2000);
                            } else {
                                this.cartState = '';

                                this.$emitter.emit('add-flash', { type: 'warning', message: response.data.data.message });
                            }

                            this.isAddingToCart = false;
                        })
                        .catch(error => {
                            this.cartState = '';

                            this.$emitter.emit('add-flash', { type: 'error', message: error.response.data.message });

                            if (error.response.data.redirect_uri) {
                                window.location.href = error.response.data.redirect_uri;
                            }

                            this.isAddingToCart = false;
                        });
                },
            },
        });
    </script>
@endpushOnce
