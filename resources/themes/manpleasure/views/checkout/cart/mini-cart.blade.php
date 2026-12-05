<v-mini-cart>
    <a
        class="msp-cart-toggle"
        href="{{ route('shop.checkout.cart.index') }}"
        aria-label="@lang('shop::app.checkout.cart.mini-cart.shopping-cart')"
    >
        <span
            class="icon-cart text-2xl"
            aria-hidden="true"
        ></span>
    </a>
</v-mini-cart>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-mini-cart-template"
    >
        {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.before') !!}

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

        <Teleport to="body">
            <div
                class="msp-added"
                role="status"
                aria-live="polite"
                aria-atomic="true"
            >
                <div
                    class="msp-added-bar"
                    v-if="isAdded"
                >
                    <span class="msp-added-text">
                        <svg
                            viewBox="0 0 24 24"
                            width="18"
                            height="18"
                            aria-hidden="true"
                            focusable="false"
                        ><path d="m5 12.5 4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>

                        @lang('manpleasure.cart-page.added')
                    </span>

                    <a
                        class="msp-added-link"
                        href="{{ route('shop.checkout.cart.index') }}"
                    >
                        @lang('manpleasure.cart-page.view-cart-short')

                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </div>
        </Teleport>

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

                    isAdded: false,

                    addedTimer: null,

                    countBy: "{{ core()->getConfigData('sales.checkout.my_cart.summary') == 'display_item_quantity' ? 'items_qty' : 'items_count' }}",

                    cartItems: @json(trans('manpleasure.cart-page.cart-items')),
                };
            },

            computed: {
                badgeCount() {
                    return this.cart?.[this.countBy] ? parseInt(this.cart[this.countBy]) : 0;
                },

                cartLabel() {
                    return this.cartItems.replace(':count', this.badgeCount);
                },
            },

            mounted() {
                if (typeof this.cart === 'string') {
                    this.cart = null;
                }

                if (! this.cart) {
                    this.getCart();
                }

                this.$emitter.on('update-mini-cart', this.setCart);

                this.$emitter.on('cart-item-added', this.showAdded);
            },

            beforeUnmount() {
                this.$emitter.off('update-mini-cart', this.setCart);

                this.$emitter.off('cart-item-added', this.showAdded);

                clearTimeout(this.addedTimer);
            },

            methods: {
                getCart() {
                    this.$axios.get('{{ route('shop.api.checkout.cart.index') }}')
                        .then(response => {
                            this.cart = response.data.data;
                        })
                        .catch(error => {});
                },

                setCart(cart) {
                    this.cart = cart;
                },

                showAdded() {
                    clearTimeout(this.addedTimer);

                    this.isAdded = false;

                    this.$nextTick(() => {
                        this.isAdded = true;

                        this.addedTimer = setTimeout(() => {
                            this.isAdded = false;
                        }, 4000);
                    });
                },
            },
        });
    </script>
@endpushOnce
