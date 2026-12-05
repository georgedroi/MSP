<v-mini-cart>
    <span
        class="icon-cart cursor-pointer text-2xl"
        role="button"
        aria-label="@lang('shop::app.checkout.cart.mini-cart.shopping-cart')"
    ></span>
</v-mini-cart>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-mini-cart-template"
    >
        {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.before') !!}

        @if (core()->getConfigData('sales.checkout.mini_cart.display_mini_cart'))
            <x-shop::drawer
                class="msp-mini"
                width="420px"
            >
                <x-slot:toggle>
                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.toggle.before') !!}

                    <button
                        type="button"
                        class="msp-cart-toggle"
                        :aria-label="cartLabel"
                        @click="getCart"
                    >
                        <span
                            class="icon-cart text-2xl"
                            aria-hidden="true"
                        ></span>

                        <span
                            class="msp-cart-badge"
                            aria-hidden="true"
                            v-if="badgeCount"
                            v-text="badgeCount"
                        ></span>
                    </button>

                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.toggle.after') !!}
                </x-slot>

                <x-slot:header class="msp-mini-head">
                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.header.before') !!}

                    <div class="msp-mini-top">
                        <h2 class="msp-mini-title">
                            @lang('manpleasure.cart-page.mini-title')

                            <span class="msp-mini-count">(@{{ badgeCount }})</span>
                        </h2>

                        <button
                            type="button"
                            class="msp-icon-button"
                            aria-label="@lang('manpleasure.cart-page.close')"
                            @click="close"
                        >
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                <path d="M6 6l12 12M18 6 6 18" />
                            </svg>
                        </button>
                    </div>

                    <div
                        class="msp-ship is-small"
                        v-if="cart?.items?.length && cart.free_shipping"
                    >
                        <p
                            class="msp-ship-text"
                            v-text="cart.free_shipping.unlocked ? texts.freeUnlocked : texts.freeMore.replace(':amount', money(cart.free_shipping.remaining))"
                        ></p>

                        <div
                            class="msp-ship-track"
                            role="progressbar"
                            aria-label="@lang('manpleasure.cart-page.free-progress')"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            :aria-valuenow="Math.round(cart.free_shipping.progress)"
                        >
                            <span
                                class="msp-ship-fill"
                                :style="{ width: cart.free_shipping.progress + '%' }"
                            ></span>
                        </div>
                    </div>

                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.header.after') !!}
                </x-slot>

                <x-slot:content class="msp-mini-body">
                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.before') !!}

                    <p
                        class="msp-sr-only"
                        aria-live="polite"
                        v-text="liveMessage"
                    ></p>

                    <div
                        class="msp-mini-list"
                        v-if="cart?.items?.length"
                    >
                        <article
                            class="msp-mini-item"
                            v-for="item in cart.items"
                            :key="item.id"
                        >
                            <a :href="productUrl(item)">
                                <img
                                    class="msp-mini-image"
                                    :src="item.base_image.small_image_url"
                                    :alt="item.base_image.alt || item.name"
                                    width="76"
                                    height="76"
                                    loading="lazy"
                                >
                            </a>

                            <div class="msp-mini-info">
                                <a
                                    class="msp-mini-name"
                                    :href="productUrl(item)"
                                    v-text="item.name"
                                ></a>

                                <p
                                    class="msp-item-variant"
                                    v-if="variantText(item)"
                                    v-text="variantText(item)"
                                ></p>

                                <div class="msp-mini-row">
                                    <div
                                        class="msp-stepper is-small"
                                        role="group"
                                        :aria-label="'@lang('manpleasure.cart-page.quantity')' + ': ' + item.name"
                                        v-if="item.can_change_qty"
                                    >
                                        <button
                                            type="button"
                                            aria-label="@lang('manpleasure.cart-page.decrease')"
                                            :disabled="item.quantity <= 1 || isLoading"
                                            @click="updateItem(item, -1)"
                                        >
                                            <span aria-hidden="true">&minus;</span>
                                        </button>

                                        <span
                                            class="msp-stepper-value"
                                            v-text="item.quantity"
                                        ></span>

                                        <button
                                            type="button"
                                            aria-label="@lang('manpleasure.cart-page.increase')"
                                            :disabled="isLoading"
                                            @click="updateItem(item, 1)"
                                        >
                                            <span aria-hidden="true">+</span>
                                        </button>
                                    </div>

                                    <p
                                        class="msp-mini-total"
                                        v-text="money(lineTotal(item))"
                                    ></p>
                                </div>

                                <button
                                    type="button"
                                    class="msp-text-button"
                                    @click="removeItem(item.id)"
                                >
                                    @lang('manpleasure.cart-page.remove')
                                </button>
                            </div>
                        </article>
                    </div>

                    <div
                        class="msp-mini-empty"
                        v-else
                    >
                        <p class="msp-empty-title">@lang('manpleasure.cart-page.empty-title')</p>

                        <p class="msp-empty-text">@lang('manpleasure.cart-page.empty-text')</p>

                        <a
                            class="msp-pill msp-pill-pink"
                            href="{{ route('shop.home.index') }}"
                        >
                            @lang('manpleasure.cart-page.shop-now')
                        </a>
                    </div>

                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.after') !!}
                </x-slot>

                <x-slot:footer class="msp-mini-foot">
                    <div
                        class="msp-mini-footer"
                        v-if="cart?.items?.length"
                    >
                        <p class="msp-mini-discreet">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" />
                                <path d="M3 8l9 5 9-5M12 13v8" />
                            </svg>

                            @lang('manpleasure.cart-page.mini-discreet')
                        </p>

                        {!! view_render_event('bagisto.shop.checkout.mini-cart.subtotal.before') !!}

                        <div class="msp-mini-subtotal">
                            <span>@lang('manpleasure.cart-page.subtotal')</span>

                            <strong v-text="money(subtotal)"></strong>
                        </div>

                        {!! view_render_event('bagisto.shop.checkout.mini-cart.subtotal.after') !!}

                        {!! view_render_event('bagisto.shop.checkout.mini-cart.action.before') !!}

                        <a
                            class="msp-pill msp-pill-pink is-large"
                            href="{{ route('shop.checkout.onepage.index') }}"
                        >
                            @lang('manpleasure.cart-page.mini-checkout')
                        </a>

                        <a
                            class="msp-pill msp-pill-ghost"
                            href="{{ route('shop.checkout.cart.index') }}"
                        >
                            @lang('manpleasure.cart-page.view-cart')
                        </a>

                        {!! view_render_event('bagisto.shop.checkout.mini-cart.action.after') !!}
                    </div>
                </x-slot>
            </x-shop::drawer>
        @else
            <a
                class="msp-cart-toggle"
                href="{{ route('shop.checkout.cart.index') }}"
                :aria-label="cartLabel"
            >
                <span
                    class="icon-cart text-2xl"
                    aria-hidden="true"
                ></span>

                <span
                    class="msp-cart-badge"
                    aria-hidden="true"
                    v-if="badgeCount"
                    v-text="badgeCount"
                ></span>
            </a>
        @endif

        {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.after') !!}
    </script>

    @php
        $hasCartItems = (bool) \Webkul\Checkout\Facades\Cart::getCart()?->items->isNotEmpty();

        $willResponseBeCached = \Webkul\FPC\FullPageCache::willCache();
    @endphp

    <script type="module">
        app.component("v-mini-cart", {
            template: '#v-mini-cart-template',

            data() {
                @if ($willResponseBeCached)
                    let miniCart = '<bagisto-response-cache-mini-cart>';
                @else
                    let miniCart = {!! $hasCartItems ? 'null' : json_encode(['items_qty' => 0, 'items' => []]) !!};
                @endif

                return {
                    cart: miniCart,

                    isLoading: false,

                    liveMessage: '',

                    countBy: "{{ core()->getConfigData('sales.checkout.my_cart.summary') == 'display_item_quantity' ? 'items_qty' : 'items_count' }}",

                    displayTax: {
                        prices: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_prices') }}",

                        subtotal: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_subtotal') }}",
                    },

                    texts: {
                        freeMore: @json(trans('manpleasure.cart-page.free-more')),

                        freeUnlocked: @json(trans('manpleasure.cart-page.free-unlocked')),

                        cartItems: @json(trans('manpleasure.cart-page.cart-items')),

                        updated: @json(trans('manpleasure.cart-page.quantity-updated')),
                    },
                };
            },

            computed: {
                badgeCount() {
                    return this.cart?.[this.countBy] ? parseInt(this.cart[this.countBy]) : 0;
                },

                cartLabel() {
                    return this.texts.cartItems.replace(':count', this.badgeCount);
                },

                subtotal() {
                    return ['including_tax', 'both'].includes(this.displayTax.subtotal)
                        ? this.cart?.sub_total_incl_tax
                        : this.cart?.sub_total;
                },
            },

            mounted() {
                if (typeof this.cart === 'string') {
                    this.cart = null;
                }

                if (! this.cart) {
                    this.getCart();
                }

                this.$emitter.on('update-mini-cart', (cart) => {
                    this.cart = cart;
                });
            },

            methods: {
                money(value) {
                    return 'RM' + Number(value || 0).toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2,
                    });
                },

                lineTotal(item) {
                    return ['including_tax', 'both'].includes(this.displayTax.prices) ? item.total_incl_tax : item.total;
                },

                variantText(item) {
                    return (item.options || [])
                        .filter(option => option.attribute_type !== 'file' && option.option_label)
                        .map(option => option.option_label)
                        .join(' · ');
                },

                productUrl(item) {
                    return '{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', item.product_url_key);
                },

                getCart() {
                    this.$axios.get('{{ route('shop.api.checkout.cart.index') }}')
                        .then(response => {
                            this.cart = response.data.data;
                        })
                        .catch(error => {});
                },

                updateItem(item, step) {
                    const quantity = parseInt(item.quantity) + step;

                    if (quantity < 1 || this.isLoading) {
                        return;
                    }

                    this.isLoading = true;

                    this.$axios.put('{{ route('shop.api.checkout.cart.update') }}', { qty: { [item.id]: quantity } })
                        .then(response => {
                            this.isLoading = false;

                            const payload = response.data.data;

                            if (payload && payload.items !== undefined) {
                                this.cart = payload;

                                this.liveMessage = this.texts.updated.replace(':name', item.name).replace(':qty', quantity);
                            } else {
                                this.$emitter.emit('add-flash', {
                                    type: 'warning',
                                    message: payload?.message || response.data.message,
                                });
                            }
                        })
                        .catch(error => {
                            this.isLoading = false;

                            this.$emitter.emit('add-flash', {
                                type: 'error',
                                message: error.response?.data?.message || error.message,
                            });
                        });
                },

                removeItem(itemId) {
                    this.$emitter.emit('open-confirm-modal', {
                        agree: () => {
                            this.isLoading = true;

                            this.$axios.post('{{ route('shop.api.checkout.cart.destroy') }}', {
                                '_method': 'DELETE',
                                'cart_item_id': itemId,
                            })
                            .then(response => {
                                this.cart = response.data.data;

                                this.liveMessage = response.data.message;

                                this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                this.isLoading = false;
                            })
                            .catch(error => {
                                this.$emitter.emit('add-flash', {
                                    type: 'error',
                                    message: error.response?.data?.message || error.message,
                                });

                                this.isLoading = false;
                            });
                        }
                    });
                },
            },
        });
    </script>
@endpushOnce
