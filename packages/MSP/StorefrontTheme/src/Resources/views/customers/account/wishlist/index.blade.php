<x-shop::layouts.account>
    <x-slot:title>
        @lang('shop::app.customers.account.wishlist.page-title')
    </x-slot>

    <div class="max-md:hidden">
        <x-shop::layouts.account.navigation />
    </div>

    <div class="msp-account-main">
        <v-wishlist-products>
            <x-shop::shimmer.customers.account.wishlist :count="4" />
        </v-wishlist-products>
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-wishlist-products-template"
        >
            <div class="msp-wishlist">
                <template v-if="isLoading">
                    <x-shop::shimmer.customers.account.wishlist :count="4" />
                </template>

                {!! view_render_event('bagisto.shop.customers.account.wishlist.list.before') !!}

                <template v-else>
                    <div class="msp-account-head">
                        <div>
                            <a
                                class="msp-account-back"
                                href="{{ route('shop.customers.account.index') }}"
                            >&larr; @lang('msp-storefront::app.account.eyebrow')</a>

                            <h2 class="msp-heading msp-account-h">{!! app(\MSP\StorefrontTheme\Support\Storefront::class)->emphasis(trans('msp-storefront::app.account.wishlist-title')) !!}</h2>

                            <p
                                class="msp-account-sub"
                                v-text="savedText.replace('__COUNT__', wishlistItems.length)"
                            ></p>
                        </div>

                        {!! view_render_event('bagisto.shop.customers.account.wishlist.delete_all.before') !!}

                        <button
                            type="button"
                            class="msp-btn-secondary"
                            @click="removeAll"
                            v-if="wishlistItems.length"
                        >
                            @lang('shop::app.customers.account.wishlist.delete-all')
                        </button>

                        {!! view_render_event('bagisto.shop.customers.account.wishlist.delete_all.after') !!}
                    </div>

                    <div
                        class="msp-wish-grid"
                        v-if="wishlistItems.length"
                    >
                        <v-wishlist-products-item
                            v-for="(wishlist, index) in wishlistItems"
                            :wishlist="wishlist"
                            :key="wishlist.id"
                            @wishlist-items="(items) => wishlistItems = items"
                        ></v-wishlist-products-item>
                    </div>

                    <div
                        class="msp-wish-empty"
                        v-else
                    >
                        <p class="msp-heading">{!! app(\MSP\StorefrontTheme\Support\Storefront::class)->emphasis(trans('msp-storefront::app.account.wishlist-empty')) !!}</p>

                        <p>@lang('msp-storefront::app.account.wishlist-empty-help')</p>

                        <a
                            class="msp-btn"
                            href="{{ route('shop.search.index') }}"
                        >@lang('msp-storefront::app.account.start-browsing')</a>
                    </div>
                </template>

                {!! view_render_event('bagisto.shop.customers.account.wishlist.list.after') !!}
            </div>
        </script>

        <script
            type="text/x-template"
            id="v-wishlist-products-item-template"
        >
            <article class="msp-wish-card">
                <div class="msp-wish-media">
                    {!! view_render_event('bagisto.shop.customers.account.wishlist.image.before') !!}

                    <a :href="'{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', wishlist.product.url_key)">
                        <img
                            :src="wishlist.product.base_image.medium_image_url || wishlist.product.base_image.small_image_url"
                            :alt="wishlist.product.base_image.alt || wishlist.product.name"
                            loading="lazy"
                        />
                    </a>

                    {!! view_render_event('bagisto.shop.customers.account.wishlist.image.after') !!}

                    {!! view_render_event('bagisto.shop.customers.account.wishlist.remove_button.before') !!}

                    <button
                        type="button"
                        class="msp-wish-remove"
                        aria-label="@lang('shop::app.customers.account.wishlist.remove')"
                        @click="remove"
                    >
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.4"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z" /></svg>
                    </button>

                    {!! view_render_event('bagisto.shop.customers.account.wishlist.remove_button.after') !!}
                </div>

                <a
                    class="msp-wish-name"
                    :href="'{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', wishlist.product.url_key)"
                    v-text="wishlist.product.name"
                ></a>

                <p
                    class="msp-wish-options"
                    v-if="wishlist.options?.attributes"
                >
                    <span
                        v-for="option in wishlist.options.attributes"
                        v-text="option.attribute_type === 'file' ? option.file_name : option.option_label"
                    ></span>
                </p>

                <div
                    class="msp-wish-price"
                    v-html="wishlist.product.price_html"
                ></div>

                {!! view_render_event('bagisto.shop.customers.account.wishlist.perform_actions.before') !!}

                <div class="msp-wish-actions">
                    <x-shop::quantity-changer
                        name="quantity"
                        ::value="wishlist.options.quantity ?? 1"
                        class="msp-stepper"
                        @change="(qty) => wishlist.quantity = qty"
                    />

                    @if (core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
                        <x-shop::button
                            class="msp-btn msp-wish-add"
                            :title="trans('shop::app.customers.account.wishlist.move-to-cart')"
                            ::loading="movingToCart"
                            ::disabled="movingToCart"
                            @click="moveToCart"
                        />
                    @endif
                </div>

                {!! view_render_event('bagisto.shop.customers.account.wishlist.perform_actions.after') !!}
            </article>
        </script>

        <script type="module">
            app.component("v-wishlist-products", {
                template: '#v-wishlist-products-template',

                data() {
                    return {
                        savedText: @json(trans('msp-storefront::app.account.wishlist-saved', ['count' => '__COUNT__'])),

                        isLoading: true,

                        wishlistItems: [],
                    };
                },

                mounted() {
                    this.get();
                },

                methods: {
                    get() {
                        this.$axios.get("{{ route('shop.api.customers.account.wishlist.index') }}")
                            .then(response => {
                                this.isLoading = false;

                                this.wishlistItems = response.data.data;
                            })
                            .catch(error => {});
                    },

                    removeAll() {
                        this.$emitter.emit('open-confirm-modal', {
                            agree: () => {
                                this.$axios.post("{{ route('shop.api.customers.account.wishlist.destroy_all') }}", {
                                        '_method': 'DELETE',
                                    })
                                    .then(response => {
                                        this.wishlistItems = [];

                                        this.$emitter.emit('add-flash', { type: 'success', message: response.data.data.message });
                                    })
                                    .catch(error => {});
                            },
                        });
                    },
                },
            });

            app.component('v-wishlist-products-item', {
                template: '#v-wishlist-products-item-template',

                props: ['wishlist'],

                emits: ['wishlist-items'],

                data() {
                    return {
                        movingToCart: false,
                    };
                },

                methods: {
                    remove() {
                        this.$emitter.emit('open-confirm-modal', {
                            agree: () => {
                                this.$axios
                                    .delete('{{ route('shop.api.customers.account.wishlist.destroy', ':id') }}'.replace(':id', this.wishlist.id))
                                    .then(response => {
                                        this.$emit('wishlist-items', response.data.data);

                                        this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });
                                    })
                                    .catch(error => {});
                            },
                        });
                    },

                    moveToCart() {
                        this.movingToCart = true;

                        const endpoint = `{{ route('shop.api.customers.account.wishlist.move_to_cart', ':wishlistId:') }}`.replace(':wishlistId:', this.wishlist.id);

                        this.$axios.post(endpoint, {
                                quantity: (this.wishlist.quantity ?? this.wishlist.options.quantity) ?? 1,
                                product_id: this.wishlist.product.id,
                            })
                            .then(response => {
                                if (response.data?.redirect) {
                                    this.$emitter.emit('add-flash', { type: 'warning', message: response.data.message });

                                    window.location.href = response.data.data;

                                    return;
                                }

                                this.$emit('wishlist-items', response.data.data?.wishlist);

                                this.$emitter.emit('update-mini-cart', response.data.data.cart);

                                this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                this.movingToCart = false;
                            })
                            .catch(error => {
                                this.movingToCart = false;

                                this.$emitter.emit('add-flash', { type: 'warning', message: error.response.data.message });
                            });
                    },
                },
            });
        </script>
    @endpushOnce
</x-shop::layouts.account>
