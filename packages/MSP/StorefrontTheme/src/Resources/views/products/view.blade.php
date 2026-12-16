@inject ('reviewHelper', 'Webkul\Product\Helpers\Review')
@inject ('productViewHelper', 'Webkul\Product\Helpers\View')
@inject ('productPage', 'App\Support\ProductPage')

@php
    $avgRatings = $reviewHelper->getAverageRating($product);

    $percentageRatings = $reviewHelper->getPercentageRating($product);

    $customAttributeValues = $productViewHelper->getAdditionalData($product);

    $attributeData = collect($customAttributeValues)->filter(fn ($item) => ! empty($item['value']));

    $totalReviews = $reviewHelper->getTotalReviews($product);

    $productBadges = $productPage->badges($product);

    $hasRecommendations = $productPage->hasRecommendations($product);

    $relatedProducts = $productPage->relatedProducts($product);

    $storefront = app(\MSP\StorefrontTheme\Support\Storefront::class);

    $productCategory = $product->categories
        ->reject(fn ($category) => (int) $category->id === (int) core()->getCurrentChannel()->root_category_id)
        ->first();

    $paymentMethods = collect($storefront->paymentMethods())->implode(', ');

    $servicePromises = $storefront->servicePromises();

    $showBuyNow = (bool) core()->getConfigData('catalog.products.storefront.buy_now_button_display');
@endphp

@push('meta')
    <meta name="description" content="{{ trim($product->meta_description) != "" ? $product->meta_description : \Illuminate\Support\Str::limit(strip_tags($product->description), 120, '') }}"/>

    <meta name="keywords" content="{{ $product->meta_keywords }}"/>

    @if (core()->getConfigData('catalog.rich_snippets.products.enable'))
        <script type="application/ld+json">
            {!! app('Webkul\Product\Helpers\SEO')->getProductJsonLd($product) !!}
        </script>
    @endif

    <?php $productBaseImage = product_image()->getProductBaseImage($product); ?>

    <meta name="twitter:card" content="summary_large_image" />

    <meta name="twitter:title" content="{{ $product->name }}" />

    <meta name="twitter:description" content="{!! htmlspecialchars(trim(strip_tags($product->description))) !!}" />

    <meta name="twitter:image:alt" content="" />

    <meta name="twitter:image" content="{{ $productBaseImage['medium_image_url'] }}" />

    <meta property="og:type" content="og:product" />

    <meta property="og:title" content="{{ $product->name }}" />

    <meta property="og:image" content="{{ $productBaseImage['medium_image_url'] }}" />

    <meta property="og:description" content="{!! htmlspecialchars(trim(strip_tags($product->description))) !!}" />

    <meta property="og:url" content="{{ route('shop.product_or_category.index', $product->url_key) }}" />
@endPush

<x-shop::layouts :has-feature="false">
    
    <x-slot:title>
        {{ trim($product->meta_title) != "" ? $product->meta_title : $product->name }}
    </x-slot>

    {!! view_render_event('bagisto.shop.products.view.before', ['product' => $product]) !!}

    <div class="msp-pdp">
        @if (core()->getConfigData('general.general.breadcrumbs.shop'))
            <nav
                class="msp-wrap msp-breadcrumb msp-pdp-breadcrumb"
                aria-label="@lang('msp-storefront::app.catalog.breadcrumb')"
                v-pre
            >
                <a href="{{ route('shop.home.index') }}">@lang('msp-storefront::app.catalog.home')</a>

                @if ($productCategory)
                    <span aria-hidden="true">/</span>

                    <a href="{{ $productCategory->url }}">{{ $productCategory->name }}</a>
                @endif

                <span aria-hidden="true">/</span>

                <span aria-current="page">{{ $product->name }}</span>
            </nav>
        @endif

        <v-product>
            <x-shop::shimmer.products.view />
        </v-product>
    </div>

    {!! view_render_event('bagisto.shop.products.view.after', ['product' => $product]) !!}

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-product-template"
        >
            <x-shop::form
                v-slot="{ meta, errors, handleSubmit }"
                as="div"
            >
                <div class="msp-wrap msp-pdp-layout">
                    <div class="msp-pdp-gallery">
                        @include('shop::products.view.gallery')
                    </div>

                    <div class="msp-pdp-buy">
                        <form
                            ref="formData"
                            class="msp-pdp-card"
                            @submit="handleSubmit($event, addToCart)"
                        >
                            <input
                                type="hidden"
                                name="product_id"
                                value="{{ $product->id }}"
                            >

                            <input
                                type="hidden"
                                name="is_buy_now"
                                v-model="is_buy_now"
                            >

                            @if ($productCategory)
                                <p
                                    class="msp-eyebrow"
                                    v-pre
                                >{{ $productCategory->name }}</p>
                            @endif

                            {!! view_render_event('bagisto.shop.products.name.before', ['product' => $product]) !!}

                            <div class="msp-pdp-head">
                                <h1
                                    class="msp-heading msp-pdp-title"
                                    v-pre
                                >{{ $product->name }}</h1>

                                @if (core()->getConfigData('customer.settings.wishlist.wishlist_option'))
                                    <button
                                        type="button"
                                        class="msp-pdp-wish"
                                        aria-label="@lang('shop::app.components.products.card.add-to-wishlist')"
                                        :aria-pressed="isWishlist ? 'true' : 'false'"
                                        @click="addToWishlist"
                                    >
                                        <svg
                                            aria-hidden="true"
                                            width="18"
                                            height="18"
                                            viewBox="0 0 24 24"
                                            :fill="isWishlist ? 'currentColor' : 'none'"
                                            stroke="currentColor"
                                            stroke-width="1.6"
                                        >
                                            <path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z" />
                                        </svg>

                                        <span v-if="isWishlist">@lang('manpleasure.product-page.saved')</span>

                                        <span v-else>@lang('manpleasure.product-page.save')</span>
                                    </button>
                                @endif
                            </div>

                            {!! view_render_event('bagisto.shop.products.name.after', ['product' => $product]) !!}

                            {!! view_render_event('bagisto.shop.products.price.before', ['product' => $product]) !!}

                            <div class="msp-pdp-price-row">
                                <div class="msp-pdp-price mp-detail-price">
                                    {!! $product->getTypeInstance()->getPriceHtml() !!}
                                </div>

                                @foreach ($productBadges as $badge)
                                    <span @class(['msp-badge', 'msp-badge-line' => $badge['key'] !== 'sale'])>{{ $badge['label'] }}</span>
                                @endforeach

                                <div class="msp-pdp-meta">
                                    {!! view_render_event('bagisto.shop.products.rating.before', ['product' => $product]) !!}

                                    <button
                                        type="button"
                                        class="msp-pdp-link"
                                        @click="openPanel('reviews', true)"
                                    >
                                        @if ($totalReviews)
                                            <span aria-hidden="true">★</span>
                                            {{ number_format($avgRatings, 1) }} ·
                                            @lang('manpleasure.product-page.reviews-count', ['count' => $totalReviews])
                                        @else
                                            @lang('manpleasure.product-page.no-reviews')
                                        @endif
                                    </button>

                                    {!! view_render_event('bagisto.shop.products.rating.after', ['product' => $product]) !!}
                                </div>
                            </div>

                            @if (\Webkul\Tax\Facades\Tax::isInclusiveTaxProductPrices())
                                <p class="msp-pdp-muted">(@lang('shop::app.products.view.tax-inclusive'))</p>
                            @endif

                            {!! view_render_event('bagisto.shop.products.price.after', ['product' => $product]) !!}

                            {!! view_render_event('bagisto.shop.products.short_description.before', ['product' => $product]) !!}

                            @if (trim(strip_tags((string) $product->short_description)) !== '')
                                <div
                                    class="msp-pdp-short"
                                    v-pre
                                >
                                    {!! clean_content((string) $product->short_description) !!}
                                </div>
                            @endif

                            {!! view_render_event('bagisto.shop.products.short_description.after', ['product' => $product]) !!}

                            @php
                                $groupOffers = $product->getTypeInstance()->getCustomerGroupPricingOffers();
                            @endphp

                            <dl class="msp-pdp-rows">
                                @if (count($groupOffers))
                                    <div class="msp-pdp-row">
                                        <dt>@lang('manpleasure.product-page.offers')</dt>

                                        <dd class="msp-pdp-offers">
                                            @foreach ($groupOffers as $offer)
                                                <span class="msp-chip">{!! $offer !!}</span>
                                            @endforeach
                                        </dd>
                                    </div>
                                @endif

                                <div
                                    class="msp-pdp-row"
                                    v-pre
                                >
                                    <dt>@lang('manpleasure.product-page.deliver')</dt>

                                    <dd>
                                        {{ $productPage->deliveryNote() }}

                                        <span class="msp-pdp-row-sub">{{ $productPage->dispatchNote() }}</span>
                                    </dd>
                                </div>
                            </dl>

                            <div class="msp-pdp-types">
                                @include('shop::products.view.types.simple')

                                @include('shop::products.view.types.configurable')

                                @include('shop::products.view.types.grouped')

                                @include('shop::products.view.types.bundle')

                                @include('shop::products.view.types.downloadable')

                                @include('shop::products.view.types.booking')
                            </div>

                            @if ($paymentMethods || $servicePromises)
                                <dl
                                    class="msp-pdp-rows"
                                    v-pre
                                >
                                    @if ($paymentMethods)
                                        <div class="msp-pdp-row">
                                            <dt>@lang('manpleasure.product-page.payment')</dt>

                                            <dd>{{ $paymentMethods }}</dd>
                                        </div>
                                    @endif

                                    @if ($servicePromises)
                                        <div class="msp-pdp-row">
                                            <dt>@lang('manpleasure.product-page.service')</dt>

                                            <dd class="msp-pdp-services">
                                                @foreach ($servicePromises as $promise)
                                                    <span>{{ $promise }}</span>
                                                @endforeach
                                            </dd>
                                        </div>
                                    @endif
                                </dl>
                            @endif

                            {!! view_render_event('bagisto.shop.products.view.compare.before', ['product' => $product]) !!}

                            @if (core()->getConfigData('catalog.products.settings.compare_option'))
                                <button
                                    type="button"
                                    class="msp-pdp-link msp-pdp-compare"
                                    @click="is_buy_now=0; addToCompare({{ $product->id }})"
                                >@lang('manpleasure.product-page.compare')</button>
                            @endif

                            {!! view_render_event('bagisto.shop.products.view.compare.after', ['product' => $product]) !!}

                            {!! view_render_event('bagisto.shop.products.view.additional_actions.before', ['product' => $product]) !!}

                            {!! view_render_event('bagisto.shop.products.view.additional_actions.after', ['product' => $product]) !!}

                            <div class="msp-pdp-actions mp-detail-purchase">
                                {!! view_render_event('bagisto.shop.products.view.quantity.before', ['product' => $product]) !!}

                                @if ($product->getTypeInstance()->showQuantityBox())
                                    <x-shop::quantity-changer
                                        name="quantity"
                                        value="1"
                                        class="msp-pdp-qty"
                                        :aria-label="trans('manpleasure.product-page.quantity')"
                                    />
                                @endif

                                {!! view_render_event('bagisto.shop.products.view.quantity.after', ['product' => $product]) !!}

                                @if (core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
                                    {!! view_render_event('bagisto.shop.products.view.add_to_cart.before', ['product' => $product]) !!}

                                    <button
                                        type="submit"
                                        @class(['msp-pdp-add', 'msp-btn-secondary' => $showBuyNow, 'msp-btn' => ! $showBuyNow])
                                        :aria-busy="cartState === 'adding' ? 'true' : 'false'"
                                        :disabled="{{ $product->isSaleable(1) ? 'false' : 'true' }} || isStoring.addToCart"
                                        @click="is_buy_now=0;"
                                    >
                                        <template v-if="cartState === 'adding'">@lang('manpleasure.cart-page.adding')</template>

                                        <template v-else-if="cartState === 'added'">@lang('manpleasure.cart-page.added-button') <span aria-hidden="true">&check;</span></template>

                                        <template v-else>{{ $product->isSaleable(1) ? trans('manpleasure.product-page.add-to-cart') : trans('msp-storefront::app.catalog.sold-out') }}</template>
                                    </button>

                                    {!! view_render_event('bagisto.shop.products.view.add_to_cart.after', ['product' => $product]) !!}

                                    @if ($showBuyNow)
                                        {!! view_render_event('bagisto.shop.products.view.buy_now.before', ['product' => $product]) !!}

                                        <button
                                            type="submit"
                                            class="msp-btn msp-pdp-buy-now"
                                            :disabled="{{ $product->isSaleable(1) ? 'false' : 'true' }} || isStoring.buyNow"
                                            @click="is_buy_now=1;"
                                        >@lang('manpleasure.product-page.buy-now')</button>

                                        {!! view_render_event('bagisto.shop.products.view.buy_now.after', ['product' => $product]) !!}
                                    @endif
                                @else
                                    <button
                                        type="button"
                                        class="msp-btn msp-pdp-add"
                                        @click="$refs.contactUsModal.open()"
                                    >@lang('shop::app.components.layouts.footer.contact-us')</button>
                                @endif
                            </div>
                        </form>

                        <div class="msp-pdp-panels">
                            {!! view_render_event('bagisto.shop.products.view.description.before', ['product' => $product]) !!}

                            <div class="msp-pdp-panel">
                                <h2>
                                    <button
                                        type="button"
                                        id="msp-pdp-panel-description-button"
                                        aria-controls="msp-pdp-panel-description"
                                        :aria-expanded="isOpen('description') ? 'true' : 'false'"
                                        @click="openPanel('description')"
                                    >
                                        @lang('msp-storefront::app.product.description')

                                        <span
                                            aria-hidden="true"
                                            v-text="isOpen('description') ? '−' : '+'"
                                        ></span>
                                    </button>
                                </h2>

                                <div
                                    id="msp-pdp-panel-description"
                                    class="msp-pdp-panel-body"
                                    role="region"
                                    aria-labelledby="msp-pdp-panel-description-button"
                                    v-show="isOpen('description')"
                                >
                                    @if (trim(strip_tags((string) $product->description, '<img>')) !== '')
                                        <div
                                            class="msp-pdp-description"
                                            v-pre
                                        >
                                            {!! clean_content((string) $product->description) !!}
                                        </div>
                                    @else
                                        <p>@lang('manpleasure.product-page.no-details')</p>
                                    @endif
                                </div>
                            </div>

                            {!! view_render_event('bagisto.shop.products.view.description.after', ['product' => $product]) !!}

                            @if (count($attributeData))
                                <div class="msp-pdp-panel">
                                    <h2>
                                        <button
                                            type="button"
                                            id="msp-pdp-panel-specs-button"
                                            aria-controls="msp-pdp-panel-specs"
                                            :aria-expanded="isOpen('specs') ? 'true' : 'false'"
                                            @click="openPanel('specs')"
                                        >
                                            @lang('manpleasure.product-page.specifications')

                                            <span
                                                aria-hidden="true"
                                                v-text="isOpen('specs') ? '−' : '+'"
                                            ></span>
                                        </button>
                                    </h2>

                                    <div
                                        id="msp-pdp-panel-specs"
                                        class="msp-pdp-panel-body"
                                        role="region"
                                        aria-labelledby="msp-pdp-panel-specs-button"
                                        v-show="isOpen('specs')"
                                    >
                                        <dl class="msp-pdp-specs">
                                            @foreach ($customAttributeValues as $customAttributeValue)
                                                @if (! empty($customAttributeValue['value']))
                                                    <div>
                                                        <dt v-pre>{{ $customAttributeValue['label'] }}</dt>

                                                        <dd>
                                                            @if (in_array($customAttributeValue['type'], ['file', 'image']))
                                                                <a
                                                                    href="{{ Storage::url($product[$customAttributeValue['code']]) }}"
                                                                    download="{{ $customAttributeValue['label'] }}"
                                                                >@lang('msp-storefront::app.product.download')</a>
                                                            @else
                                                                <span v-pre>{{ $customAttributeValue['value'] }}</span>
                                                            @endif
                                                        </dd>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </dl>
                                    </div>
                                </div>
                            @endif

                            <div
                                class="msp-pdp-panel"
                                id="msp-pdp-reviews"
                            >
                                <h2>
                                    <button
                                        type="button"
                                        id="msp-pdp-panel-reviews-button"
                                        aria-controls="msp-pdp-panel-reviews"
                                        :aria-expanded="isOpen('reviews') ? 'true' : 'false'"
                                        @click="openPanel('reviews')"
                                    >
                                        @lang('manpleasure.product-page.reviews-title', ['count' => $totalReviews])

                                        <span
                                            aria-hidden="true"
                                            v-text="isOpen('reviews') ? '−' : '+'"
                                        ></span>
                                    </button>
                                </h2>

                                <div
                                    id="msp-pdp-panel-reviews"
                                    class="msp-pdp-panel-body"
                                    role="region"
                                    aria-labelledby="msp-pdp-panel-reviews-button"
                                    v-show="isOpen('reviews')"
                                >
                                    @if ($totalReviews)
                                        <p class="msp-pdp-accent">
                                            @lang('manpleasure.product-page.recommend', ['percent' => $productPage->recommendPercent($percentageRatings)])
                                        </p>
                                    @endif

                                    <div class="msp-pdp-reviews">
                                        @include('shop::products.view.reviews')
                                    </div>
                                </div>
                            </div>

                            <div class="msp-pdp-panel">
                                <h2>
                                    <button
                                        type="button"
                                        id="msp-pdp-panel-delivery-button"
                                        aria-controls="msp-pdp-panel-delivery"
                                        :aria-expanded="isOpen('delivery') ? 'true' : 'false'"
                                        @click="openPanel('delivery')"
                                    >
                                        @lang('msp-storefront::app.product.delivery')

                                        <span
                                            aria-hidden="true"
                                            v-text="isOpen('delivery') ? '−' : '+'"
                                        ></span>
                                    </button>
                                </h2>

                                <div
                                    id="msp-pdp-panel-delivery"
                                    class="msp-pdp-panel-body"
                                    role="region"
                                    aria-labelledby="msp-pdp-panel-delivery-button"
                                    v-show="isOpen('delivery')"
                                >
                                    <p v-pre>{{ $productPage->deliveryNote() }} {{ $productPage->dispatchNote() }}</p>

                                    <p v-pre>
                                        @lang('msp-storefront::app.product.delivery-help')

                                        <a href="{{ url('page/shipping-policy') }}">@lang('msp-storefront::app.product.shipping-policy')</a>
                                        ·
                                        <a href="{{ url('page/return-policy') }}">@lang('msp-storefront::app.product.return-policy')</a>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @if (count($relatedProducts))
                    <section class="msp-wrap msp-pdp-related">
                        <h2 class="msp-heading msp-pdp-related-title">{{ $storefront->emphasis(trans('msp-storefront::app.product.also-like')) }}</h2>

                        <div class="msp-catalog-grid">
                            <x-shop::products.card
                                v-for="product in relatedProducts"
                                ::key="product.id"
                            />
                        </div>
                    </section>
                @endif

                @if ($hasRecommendations)
                    <section class="msp-wrap msp-pdp-recommended">
                        <v-product-associations></v-product-associations>
                    </section>
                @endif
            </x-shop::form>

            <x-shop::modal ref="contactUsModal">
                <x-slot:header>
                <h2 class="text-lg font-semibold max-md:text-base">
                        @lang('shop::app.products.view.contact-us.title')
                    </h2>
                </x-slot>

                <x-slot:content>
                    <x-shop::form :action="route('shop.home.contact_us.send_mail')">
                        <x-shop::form.control-group>
                            <x-shop::form.control-group.label class="required">
                                @lang('shop::app.products.view.contact-us.name')
                            </x-shop::form.control-group.label>

                            <x-shop::form.control-group.control
                                type="text"
                                name="name"
                                rules="required"
                                :value="old('name')"
                                :label="trans('shop::app.products.view.contact-us.name')"
                                :placeholder="trans('shop::app.products.view.contact-us.name')"
                                :aria-label="trans('shop::app.products.view.contact-us.name')"
                                aria-required="true"
                            />

                            <x-shop::form.control-group.error control-name="name" />
                        </x-shop::form.control-group>

                        <x-shop::form.control-group>
                            <x-shop::form.control-group.label class="required">
                                @lang('shop::app.products.view.contact-us.email')
                            </x-shop::form.control-group.label>

                            <x-shop::form.control-group.control
                                type="email"
                                name="email"
                                rules="required|email"
                                :value="old('email')"
                                :label="trans('shop::app.products.view.contact-us.email')"
                                :placeholder="trans('shop::app.products.view.contact-us.email')"
                                :aria-label="trans('shop::app.products.view.contact-us.email')"
                                aria-required="true"
                            />

                            <x-shop::form.control-group.error control-name="email" />
                        </x-shop::form.control-group>

                        <x-shop::form.control-group>
                            <x-shop::form.control-group.label>
                                @lang('shop::app.products.view.contact-us.phone-number')
                            </x-shop::form.control-group.label>

                            <x-shop::form.control-group.control
                                type="text"
                                name="contact"
                                rules="phone"
                                :value="old('contact')"
                                :label="trans('shop::app.products.view.contact-us.phone-number')"
                                :placeholder="trans('shop::app.products.view.contact-us.phone-number')"
                                :aria-label="trans('shop::app.products.view.contact-us.phone-number')"
                            />

                            <x-shop::form.control-group.error control-name="contact" />
                        </x-shop::form.control-group>

                        <x-shop::form.control-group>
                            <x-shop::form.control-group.label class="required">
                                @lang('shop::app.products.view.contact-us.desc')
                            </x-shop::form.control-group.label>

                            <x-shop::form.control-group.control
                                type="textarea"
                                name="message"
                                rules="required"
                                :label="trans('shop::app.products.view.contact-us.message')"
                                :placeholder="trans('shop::app.products.view.contact-us.describe-here')"
                                :aria-label="trans('shop::app.products.view.contact-us.message')"
                                aria-required="true"
                                rows="6"
                            />

                            <x-shop::form.control-group.error control-name="message" />
                        </x-shop::form.control-group>

                        @if (core()->getConfigData('customer.captcha.credentials.status'))
                            <x-shop::form.control-group class="mt-5">
                                {!! \Webkul\Customer\Facades\Captcha::render() !!}

                                <x-shop::form.control-group.error control-name="recaptcha_token" />
                            </x-shop::form.control-group>
                        @endif

                        <div class="mt-6 flex justify-end">
                            <button
                                type="submit"
                                class="primary-button rounded-2xl px-8 py-3 max-sm:rounded-lg max-sm:px-6 max-sm:py-2"
                            >
                                @lang('shop::app.products.view.contact-us.submit')
                            </button>
                        </div>
                    </x-shop::form>
                </x-slot>
            </x-shop::modal>
        </script>

        <script type="module">
            app.component('v-product', {
                template: '#v-product-template',

                data() {
                    return {
                        isWishlist: false,

                        isCustomer: '{{ auth()->guard('customer')->check() }}',

                        is_buy_now: 0,

                        isStoring: {
                            addToCart: false,

                            buyNow: false,
                        },

                        cartState: '',

                        cartStateTimer: null,

                        openPanels: ['description'],

                        relatedProducts: @json($relatedProducts),
                    }
                },

                mounted() {
                    this.checkWishlistStatus();
                },

                beforeUnmount() {
                    clearTimeout(this.cartStateTimer);
                },

                methods: {
                    addToCart(params) {
                        const operation = this.is_buy_now ? 'buyNow' : 'addToCart';

                        this.isStoring[operation] = true;

                        if (operation === 'addToCart') {
                            clearTimeout(this.cartStateTimer);

                            this.cartState = 'adding';
                        }

                        let formData = new FormData(this.$refs.formData);

                        this.ensureQuantity(formData);

                        this.$axios.post('{{ route("shop.api.checkout.cart.store") }}', formData, {
                                headers: {
                                    'Content-Type': 'multipart/form-data'
                                }
                            })
                            .then(response => {
                                if (response.data.message) {
                                    this.$emitter.emit('update-mini-cart', response.data.data);

                                    if (response.data.redirect) {
                                        this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                        window.location.href= response.data.redirect;
                                    } else if (operation === 'addToCart') {
                                        this.showCartAdded();
                                    } else {
                                        this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });
                                    }
                                } else {
                                    this.cartState = '';

                                    this.$emitter.emit('add-flash', { type: 'warning', message: response.data.data.message });
                                }

                                this.isStoring[operation] = false;
                            })
                            .catch(error => {
                                this.isStoring[operation] = false;

                                this.cartState = '';

                                this.$emitter.emit('add-flash', { type: 'warning', message: error.response.data.message });
                            });
                    },

                    showCartAdded() {
                        this.cartState = 'added';

                        this.$emitter.emit('cart-item-added');

                        this.cartStateTimer = setTimeout(() => {
                            this.cartState = '';
                        }, 2000);
                    },

                    checkWishlistStatus() {
                        if (this.isCustomer) {
                            
                            this.$axios.get('{{ route('shop.api.customers.account.wishlist.index') }}')
                                .then(response => {
                                    const wishlistItems = response.data.data || [];

                                    this.isWishlist = Boolean(wishlistItems.find(item => item.product.id == "{{ $product->id }}")?.product?.is_wishlist);
                                })
                                .catch(error => {});
                        }
                    },

                    addToWishlist() {
                        if (this.isCustomer) {
                            this.$axios.post('{{ route('shop.api.customers.account.wishlist.store') }}', {
                                    product_id: "{{ $product->id }}"
                                })
                                .then(response => {
                                    this.isWishlist = ! this.isWishlist;

                                    this.$emitter.emit('add-flash', { type: 'success', message: response.data.data.message });
                                })
                                .catch(error => {});
                        } else {
                            window.location.href = "{{ route('shop.customer.session.index')}}";
                        }
                    },

                    addToCompare(productId) {
                        
                        if (this.isCustomer) {
                            this.$axios.post('{{ route("shop.api.compare.store") }}', {
                                    'product_id': productId
                                })
                                .then(response => {
                                    this.$emitter.emit('add-flash', { type: 'success', message: response.data.data.message });
                                })
                                .catch(error => {
                                    if ([400, 422].includes(error.response.status)) {
                                        this.$emitter.emit('add-flash', { type: 'warning', message: error.response.data.data.message });

                                        return;
                                    }

                                    this.$emitter.emit('add-flash', { type: 'error', message: error.response.data.message});
                                });

                            return;
                        }

                        let existingItems = this.getStorageValue(this.getCompareItemsStorageKey()) ?? [];

                        if (existingItems.length) {
                            if (! existingItems.includes(productId)) {
                                existingItems.push(productId);

                                this.setStorageValue(this.getCompareItemsStorageKey(), existingItems);

                                this.$emitter.emit('add-flash', { type: 'success', message: "@lang('shop::app.products.view.add-to-compare')" });
                            } else {
                                this.$emitter.emit('add-flash', { type: 'warning', message: "@lang('shop::app.products.view.already-in-compare')" });
                            }
                        } else {
                            this.setStorageValue(this.getCompareItemsStorageKey(), [productId]);

                            this.$emitter.emit('add-flash', { type: 'success', message: "@lang('shop::app.products.view.add-to-compare')" });
                        }
                    },

                    updateQty(quantity, id) {
                        this.isLoading = true;

                        let qty = {};

                        qty[id] = quantity;

                        this.$axios.put('{{ route('shop.api.checkout.cart.update') }}', { qty })
                            .then(response => {
                                if (response.data.message) {
                                    this.cart = response.data.data;
                                } else {
                                    this.$emitter.emit('add-flash', { type: 'warning', message: response.data.data.message });
                                }

                                this.isLoading = false;
                            }).catch(error => this.isLoading = false);
                    },

                    getCompareItemsStorageKey() {
                        return 'compare_items';
                    },

                    setStorageValue(key, value) {
                        localStorage.setItem(key, JSON.stringify(value));
                    },

                    getStorageValue(key) {
                        let value = localStorage.getItem(key);

                        if (value) {
                            value = JSON.parse(value);
                        }

                        return value;
                    },

                    isOpen(panel) {
                        return this.openPanels.includes(panel);
                    },

                    openPanel(panel, reveal = false) {
                        if (reveal) {
                            if (! this.isOpen(panel)) {
                                this.openPanels.push(panel);
                            }

                            this.$nextTick(() => document.getElementById('msp-pdp-' + panel)?.scrollIntoView({ behavior: 'smooth', block: 'start' }));

                            return;
                        }

                        this.openPanels = this.isOpen(panel)
                            ? this.openPanels.filter((item) => item !== panel)
                            : [...this.openPanels, panel];
                    },

                    ensureQuantity(formData) {
                        if (! formData.has('quantity')) {
                            formData.append('quantity', 1);
                        }
                    },
                },
            });
        </script>

        <script
            type="text/x-template"
            id="v-product-associations-template"
        >
            <div ref="carouselWrapper">
                <template v-if="isVisible">
                    
                    <x-shop::products.carousel
                        :title="trans('shop::app.products.view.related-product-title')"
                        :src="route('shop.api.products.related.index', ['id' => $product->id])"
                    />

                    <x-shop::products.carousel
                        :title="trans('shop::app.products.view.up-sell-title')"
                        :src="route('shop.api.products.up-sell.index', ['id' => $product->id])"
                    />
                </template>
            </div>
        </script>

        <script type="module">
            app.component('v-product-associations', {
                template: '#v-product-associations-template',

                data() {
                    return {
                        isVisible: false,
                    };
                },

                mounted() {
                    const observer = new IntersectionObserver(
                        (entries) => {
                            entries.forEach((entry) => {
                                if (entry.isIntersecting) {
                                    this.isVisible = true;
                                    observer.unobserve(entry.target);
                                }
                            });
                        },
                        { threshold: 0.1 }
                    );

                    observer.observe(this.$refs.carouselWrapper);
                }
            });
        </script>

        @if (core()->getConfigData('customer.captcha.credentials.status'))
            {!! \Webkul\Customer\Facades\Captcha::renderJS() !!}
        @endif
    @endPushOnce
</x-shop::layouts>
