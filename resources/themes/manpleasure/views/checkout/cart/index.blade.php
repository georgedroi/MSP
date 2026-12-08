@push('meta')
    <meta name="description" content="@lang('shop::app.checkout.cart.index.cart')"/>

    <meta name="keywords" content="@lang('shop::app.checkout.cart.index.cart')"/>
@endPush

<x-shop::layouts
    :has-header="true"
    :has-feature="false"
    :has-footer="true"
    :has-side-menu="false"
>
    <x-slot:title>
        @lang('shop::app.checkout.cart.index.cart')
    </x-slot>

    {!! view_render_event('bagisto.shop.checkout.cart.header.before') !!}

    {!! view_render_event('bagisto.shop.checkout.cart.header.after') !!}

    <div class="msp-cart-wrap flex-auto">
        <div class="msp-cart-page">
            @php
                $errors = \Webkul\Checkout\Facades\Cart::getErrors();
            @endphp

            @if (! empty($errors) && $errors['error_code'] === 'MINIMUM_ORDER_AMOUNT')
                <div class="msp-cart-alert">
                    {{ $errors['message'] }}: {{ $errors['amount'] }}
                </div>
            @endif

            <v-cart ref="vCart">
                <x-shop::shimmer.checkout.cart :count="3" />
            </v-cart>
        </div>
    </div>

    @if (core()->getConfigData('sales.checkout.shopping_cart.cross_sell'))
        {!! view_render_event('bagisto.shop.checkout.cart.cross_sell_carousel.before') !!}

        <x-shop::products.carousel
            :title="trans('shop::app.checkout.cart.index.cross-sell.title')"
            :src="route('shop.api.checkout.cart.cross-sell.index')"
        >
        </x-shop::products.carousel>

        {!! view_render_event('bagisto.shop.checkout.cart.cross_sell_carousel.after') !!}
    @endif

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-cart-template"
        >
            <div>
                <template v-if="isLoading">
                    <x-shop::shimmer.checkout.cart :count="3" />
                </template>

                <template v-else>
                    <div class="msp-cart-head">
                        <div>
                            <p class="msp-eyebrow">@lang('manpleasure.cart-page.eyebrow')</p>

                            <h1 class="msp-cart-title">
                                @lang('manpleasure.cart-page.title')

                                <span class="msp-cart-title-count">(@{{ itemCount }})</span>
                            </h1>
                        </div>

                        <ol
                            class="msp-steps"
                            aria-label="@lang('manpleasure.cart-page.steps')"
                        >
                            <li
                                class="msp-step is-active"
                                aria-current="step"
                            >
                                <span class="msp-step-dot">1</span>

                                <span class="msp-step-label">@lang('manpleasure.cart-page.step-cart')</span>
                            </li>

                            <li
                                class="msp-step-line"
                                aria-hidden="true"
                            ></li>

                            <li class="msp-step">
                                <span class="msp-step-dot">2</span>

                                <span class="msp-step-label">@lang('manpleasure.cart-page.step-details')</span>
                            </li>

                            <li
                                class="msp-step-line"
                                aria-hidden="true"
                            ></li>

                            <li class="msp-step">
                                <span class="msp-step-dot">3</span>

                                <span class="msp-step-label">@lang('manpleasure.cart-page.step-payment')</span>
                            </li>
                        </ol>
                    </div>

                    <p
                        class="msp-sr-only"
                        aria-live="polite"
                        v-text="liveMessage"
                    ></p>

                    <div
                        class="msp-cart-layout"
                        v-if="cart?.items?.length"
                    >
                        <div class="msp-cart-list">
                            <div
                                class="msp-card msp-ship"
                                v-if="cart.free_shipping"
                            >
                                <p
                                    class="msp-ship-text"
                                    v-if="cart.free_shipping.unlocked && cart.free_shipping.coupon"
                                    v-text="texts.freeCoupon.replace(':code', cart.free_shipping.coupon)"
                                ></p>

                                <p
                                    class="msp-ship-text"
                                    v-else-if="cart.free_shipping.unlocked"
                                >
                                    @lang('manpleasure.cart-page.free-unlocked')
                                </p>

                                <p
                                    class="msp-ship-text"
                                    v-else
                                    v-text="freeMoreText(cart.free_shipping.remaining)"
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

                            {!! view_render_event('bagisto.shop.checkout.cart.item.listing.before') !!}

                            <article
                                class="msp-card msp-item"
                                v-for="item in cart.items"
                                :key="item.id"
                            >
                                <a
                                    class="msp-item-media"
                                    :href="productUrl(item)"
                                >
                                    <img
                                        :src="item.base_image.small_image_url"
                                        :alt="item.base_image.alt || item.name"
                                        width="104"
                                        height="104"
                                        loading="lazy"
                                    >
                                </a>

                                <div class="msp-item-info">
                                    <a
                                        class="msp-item-name"
                                        :href="productUrl(item)"
                                        v-text="item.name"
                                    ></a>

                                    <p
                                        class="msp-item-variant"
                                        v-if="variantText(item)"
                                        v-text="variantText(item)"
                                    ></p>

                                    <div class="msp-item-actions">
                                        @if (auth()->guard('customer')->check() && core()->getConfigData('customer.settings.wishlist.wishlist_option'))
                                            <button
                                                type="button"
                                                class="msp-text-button"
                                                @click="moveToWishlist(item)"
                                            >
                                                @lang('manpleasure.cart-page.move-to-wishlist')
                                            </button>
                                        @endif

                                        <button
                                            type="button"
                                            class="msp-text-button"
                                            @click="removeItem(item.id)"
                                        >
                                            @lang('manpleasure.cart-page.remove')
                                        </button>
                                    </div>
                                </div>

                                <div
                                    class="msp-stepper"
                                    role="group"
                                    :aria-label="'@lang('manpleasure.cart-page.quantity')' + ': ' + item.name"
                                    v-if="item.can_change_qty"
                                >
                                    <button
                                        type="button"
                                        aria-label="@lang('manpleasure.cart-page.decrease')"
                                        :disabled="item.quantity <= 1"
                                        @click="changeQuantity(item, -1)"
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
                                        @click="changeQuantity(item, 1)"
                                    >
                                        <span aria-hidden="true">+</span>
                                    </button>
                                </div>

                                <div class="msp-item-price">
                                    <p
                                        class="msp-item-total"
                                        v-text="money(lineTotal(item))"
                                    ></p>

                                    <p
                                        class="msp-item-each"
                                        v-text="eachText(item)"
                                    ></p>
                                </div>
                            </article>

                            {!! view_render_event('bagisto.shop.checkout.cart.item.listing.after') !!}

                            <a
                                class="msp-link"
                                href="{{ route('shop.home.index') }}"
                            >
                                <span aria-hidden="true">&larr;</span> @lang('manpleasure.cart-page.continue')
                            </a>
                        </div>

                        {!! view_render_event('bagisto.shop.checkout.cart.summary.before') !!}

                        @include('shop::checkout.cart.summary')

                        {!! view_render_event('bagisto.shop.checkout.cart.summary.after') !!}
                    </div>

                    <div
                        class="msp-card msp-empty"
                        v-else
                    >
                        <h2 class="msp-empty-title">@lang('manpleasure.cart-page.empty-title')</h2>

                        <p class="msp-empty-text">@lang('manpleasure.cart-page.empty-text')</p>

                        <a
                            class="msp-pill msp-pill-pink"
                            href="{{ route('shop.home.index') }}"
                        >
                            @lang('manpleasure.cart-page.shop-now')
                        </a>
                    </div>
                </template>
            </div>
        </script>

        <script type="module">
            app.component("v-cart", {
                template: '#v-cart-template',

                data() {
                    return {
                        cart: [],

                        displayTax: {
                            prices: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_prices') }}",

                            subtotal: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_subtotal') }}",
                        },

                        isLoading: true,

                        countBy: "{{ core()->getConfigData('sales.checkout.my_cart.summary') == 'display_item_quantity' ? 'items_qty' : 'items_count' }}",

                        timers: {},

                        liveMessage: '',

                        promo: {
                            code: '',

                            message: '',

                            success: true,

                            isApplying: false,
                        },

                        texts: {
                            freeMore: @json(trans('manpleasure.cart-page.free-more')),

                            each: @json(trans('manpleasure.cart-page.each')),

                            updated: @json(trans('manpleasure.cart-page.quantity-updated')),

                            shippingFrom: @json(trans('manpleasure.cart-page.shipping-from')),

                            freeCoupon: @json(trans('manpleasure.cart-page.free-coupon')),

                            shippingFreeCoupon: @json(trans('manpleasure.cart-page.shipping-free-coupon')),
                        },
                    };
                },

                computed: {
                    itemCount() {
                        return this.cart?.[this.countBy] ? parseInt(this.cart[this.countBy]) : 0;
                    },

                    subtotal() {
                        return ['including_tax', 'both'].includes(this.displayTax.subtotal)
                            ? this.cart.sub_total_incl_tax
                            : this.cart.sub_total;
                    },

                    hasDiscount() {
                        return parseFloat(this.cart.discount_amount || 0) > 0;
                    },

                    shippingText() {
                        const shipping = this.cart.free_shipping;

                        if (! shipping) {
                            return "@lang('shop::app.checkout.cart.summary.delivery-pending')";
                        }

                        if (shipping.unlocked && shipping.coupon) {
                            return this.texts.shippingFreeCoupon.replace(':code', shipping.coupon);
                        }

                        if (shipping.unlocked) {
                            return "@lang('manpleasure.cart-page.shipping-free')";
                        }

                        return shipping.fee_from === null
                            ? "@lang('shop::app.checkout.cart.summary.delivery-pending')"
                            : this.texts.shippingFrom.replace(':amount', this.money(shipping.fee_from));
                    },
                },

                mounted() {
                    this.getCart();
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

                    eachText(item) {
                        const price = ['including_tax', 'both'].includes(this.displayTax.prices) ? item.price_incl_tax : item.price;

                        return this.texts.each.replace(':amount', this.money(price));
                    },

                    freeMoreText(remaining) {
                        return this.texts.freeMore.replace(':amount', this.money(remaining));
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

                    setCart(cart) {
                        this.cart = cart;

                        this.$emitter.emit('update-mini-cart', cart);
                    },

                    getCart() {
                        this.$axios.get('{{ route('shop.api.checkout.cart.index') }}')
                            .then(response => {
                                this.cart = response.data.data;

                                this.isLoading = false;

                                if (response.data.message) {
                                    this.$emitter.emit('add-flash', { type: 'info', message: response.data.message });
                                }
                            })
                            .catch(error => {});
                    },

                    changeQuantity(item, step) {
                        const quantity = parseInt(item.quantity) + step;

                        if (quantity < 1) {
                            return;
                        }

                        item.quantity = quantity;

                        clearTimeout(this.timers[item.id]);

                        this.timers[item.id] = setTimeout(() => this.saveQuantity(item.id, quantity, item.name), 400);
                    },

                    saveQuantity(itemId, quantity, name) {
                        this.$axios.put('{{ route('shop.api.checkout.cart.update') }}', { qty: { [itemId]: quantity } })
                            .then(response => {
                                if (response.data.data?.items !== undefined) {
                                    this.setCart(response.data.data);

                                    this.liveMessage = this.texts.updated.replace(':name', name).replace(':qty', quantity);
                                } else {
                                    this.$emitter.emit('add-flash', {
                                        type: 'warning',
                                        message: response.data.data?.message || response.data.message,
                                    });

                                    this.getCart();
                                }
                            })
                            .catch(error => {
                                this.$emitter.emit('add-flash', {
                                    type: 'error',
                                    message: error.response?.data?.message || error.message,
                                });

                                this.getCart();
                            });
                    },

                    removeItem(itemId) {
                        this.$emitter.emit('open-confirm-modal', {
                            agree: () => {
                                this.$axios.post('{{ route('shop.api.checkout.cart.destroy') }}', {
                                        '_method': 'DELETE',
                                        'cart_item_id': itemId,
                                    })
                                    .then(response => {
                                        this.setCart(response.data.data);

                                        this.liveMessage = response.data.message;

                                        this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });
                                    })
                                    .catch(error => {});
                            }
                        });
                    },

                    moveToWishlist(item) {
                        this.$axios.post('{{ route('shop.api.checkout.cart.move_to_wishlist') }}', {
                                'ids': [item.id],
                                'qty': [item.quantity],
                            })
                            .then(response => {
                                this.setCart(response.data.data);

                                this.liveMessage = response.data.message;

                                this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });
                            })
                            .catch(error => {
                                this.$emitter.emit('add-flash', {
                                    type: 'error',
                                    message: error.response?.data?.message || error.message,
                                });
                            });
                    },

                    applyCoupon() {
                        const code = this.promo.code.trim();

                        if (! code || this.promo.isApplying) {
                            return;
                        }

                        this.promo.isApplying = true;

                        this.$axios.post("{{ route('shop.api.checkout.cart.coupon.apply') }}", { code })
                            .then(response => {
                                this.promo.success = true;

                                this.promo.message = response.data.message;

                                this.promo.code = '';

                                this.refreshAfterCoupon();
                            })
                            .catch(error => {
                                this.promo.success = false;

                                this.promo.message = error.response?.data?.message || error.message;
                            })
                            .finally(() => {
                                this.promo.isApplying = false;
                            });
                    },

                    removeCoupon() {
                        this.$axios.delete("{{ route('shop.api.checkout.cart.coupon.remove') }}")
                            .then(response => {
                                this.promo.success = true;

                                this.promo.message = response.data.message;

                                this.refreshAfterCoupon();
                            })
                            .catch(error => {
                                this.promo.success = false;

                                this.promo.message = error.response?.data?.message || error.message;
                            });
                    },

                    refreshAfterCoupon() {
                        this.$axios.get('{{ route('shop.api.checkout.cart.index') }}')
                            .then(response => this.setCart(response.data.data))
                            .catch(error => {});
                    },
                }
            });
        </script>
    @endpushOnce
</x-shop::layouts>
