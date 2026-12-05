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

    $sectionTabs = array_filter([
        'mp-pdp-reviews' => trans('manpleasure.product-page.tab-reviews'),
        'mp-pdp-details' => trans('manpleasure.product-page.tab-details'),
        'mp-pdp-specs' => count($attributeData) ? trans('manpleasure.product-page.tab-specs') : null,
        'mp-pdp-recommended' => $hasRecommendations ? trans('manpleasure.product-page.tab-recommended') : null,
        'mp-pdp-related' => count($relatedProducts) ? trans('manpleasure.product-page.tab-related') : null,
    ]);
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

<x-shop::layouts>
    
    <x-slot:title>
        {{ trim($product->meta_title) != "" ? $product->meta_title : $product->name }}
    </x-slot>

    {!! view_render_event('bagisto.shop.products.view.before', ['product' => $product]) !!}

    <div class="mp-pdp">
        @if ((core()->getConfigData('general.general.breadcrumbs.shop')))
            <div class="mp-pdp-breadcrumbs max-lg:hidden">
                <x-shop::breadcrumbs
                    name="product"
                    :entity="$product"
                />
            </div>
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
                <div class="mp-pdp-layout">
                    <div class="mp-pdp-card mp-pdp-media">
                        @include('shop::products.view.gallery')
                    </div>

                    <aside class="mp-pdp-aside">
                        <form
                            ref="formData"
                            class="mp-pdp-card mp-pdp-panel"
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

                            <div class="mp-pdp-panel-body">
                                {!! view_render_event('bagisto.shop.products.name.before', ['product' => $product]) !!}

                                <div class="mp-pdp-title-row">
                                    <h1 class="mp-pdp-title">
                                        @foreach ($productBadges as $badge)
                                            <span class="mp-pdp-badge mp-pdp-badge-{{ $badge['key'] }}">{{ $badge['label'] }}</span>
                                        @endforeach

                                        <span v-pre>{{ $product->name }}</span>
                                    </h1>

                                    @if (core()->getConfigData('customer.settings.wishlist.wishlist_option'))
                                        <button
                                            type="button"
                                            class="mp-pdp-save"
                                            :aria-pressed="isWishlist ? 'true' : 'false'"
                                            @click="addToWishlist"
                                        >
                                            <span
                                                class="text-xl"
                                                :class="isWishlist ? 'icon-heart-fill' : 'icon-heart'"
                                                aria-hidden="true"
                                            ></span>

                                            <span v-if="isWishlist">@lang('manpleasure.product-page.saved')</span>

                                            <span v-else>@lang('manpleasure.product-page.save')</span>
                                        </button>
                                    @endif
                                </div>

                                {!! view_render_event('bagisto.shop.products.name.after', ['product' => $product]) !!}

                                {!! view_render_event('bagisto.shop.products.price.before', ['product' => $product]) !!}

                                <div class="mp-pdp-price-row">
                                    <div class="mp-pdp-price mp-detail-price">
                                        {!! $product->getTypeInstance()->getPriceHtml() !!}
                                    </div>

                                    <div class="mp-pdp-price-meta">
                                        {!! view_render_event('bagisto.shop.products.rating.before', ['product' => $product]) !!}

                                        <button
                                            type="button"
                                            class="mp-pdp-link"
                                            @click="scrollToSection('mp-pdp-reviews')"
                                        >
                                            @if ($totalReviews)
                                                <span class="icon-star-fill text-base text-amber-400" aria-hidden="true"></span>
                                                {{ number_format($avgRatings, 1) }} ·
                                                @lang('manpleasure.product-page.reviews-count', ['count' => $totalReviews])
                                            @else
                                                @lang('manpleasure.product-page.no-reviews')
                                            @endif
                                        </button>

                                        {!! view_render_event('bagisto.shop.products.rating.after', ['product' => $product]) !!}

                                        {!! view_render_event('bagisto.shop.products.view.compare.before', ['product' => $product]) !!}

                                        @if (core()->getConfigData('catalog.products.settings.compare_option'))
                                            <button
                                                type="button"
                                                class="mp-pdp-link"
                                                @click="is_buy_now=0; addToCompare({{ $product->id }})"
                                            >
                                                <span class="icon-compare text-base" aria-hidden="true"></span>
                                                @lang('manpleasure.product-page.compare')
                                            </button>
                                        @endif

                                        {!! view_render_event('bagisto.shop.products.view.compare.after', ['product' => $product]) !!}
                                    </div>
                                </div>

                                @if (\Webkul\Tax\Facades\Tax::isInclusiveTaxProductPrices())
                                    <p class="mp-pdp-muted">
                                        (@lang('shop::app.products.view.tax-inclusive'))
                                    </p>
                                @endif

                                @php
                                    $groupOffers = $product->getTypeInstance()->getCustomerGroupPricingOffers();
                                @endphp

                                @if (count($groupOffers) || $product->getTypeInstance()->haveDiscount())
                                    <div class="mp-pdp-row">
                                        <span class="mp-pdp-row-label">@lang('manpleasure.product-page.offers')</span>

                                        <div class="mp-pdp-row-value mp-pdp-offers">
                                            @if ($product->getTypeInstance()->haveDiscount())
                                                <span class="mp-pdp-offer">@lang('manpleasure.product-page.badge-sale')</span>
                                            @endif

                                            @foreach ($groupOffers as $offer)
                                                <span class="mp-pdp-offer">{!! $offer !!}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                {!! view_render_event('bagisto.shop.products.price.after', ['product' => $product]) !!}

                                {!! view_render_event('bagisto.shop.products.short_description.before', ['product' => $product]) !!}

                                @if (trim(strip_tags((string) $product->short_description)) !== '')
                                    <div class="mp-pdp-short" v-pre>
                                        {!! clean_content((string) $product->short_description) !!}
                                    </div>
                                @endif

                                {!! view_render_event('bagisto.shop.products.short_description.after', ['product' => $product]) !!}

                                <div class="mp-pdp-row">
                                    <span class="mp-pdp-row-label">@lang('manpleasure.product-page.deliver')</span>

                                    <div class="mp-pdp-row-value">
                                        <p v-pre>{{ $productPage->deliveryNote() }}</p>

                                        <p class="mp-pdp-accent" v-pre>{{ $productPage->dispatchNote() }}</p>
                                    </div>
                                </div>

                                @include('shop::products.view.types.simple')

                                @include('shop::products.view.types.configurable')

                                @include('shop::products.view.types.grouped')

                                @include('shop::products.view.types.bundle')

                                @include('shop::products.view.types.downloadable')

                                @include('shop::products.view.types.booking')

                                {!! view_render_event('bagisto.shop.products.view.additional_actions.before', ['product' => $product]) !!}

                                {!! view_render_event('bagisto.shop.products.view.additional_actions.after', ['product' => $product]) !!}
                            </div>

                            <div class="mp-pdp-buybar mp-detail-purchase">
                                {!! view_render_event('bagisto.shop.products.view.quantity.before', ['product' => $product]) !!}

                                @if ($product->getTypeInstance()->showQuantityBox())
                                    <x-shop::quantity-changer
                                        name="quantity"
                                        value="1"
                                        class="mp-pdp-qty"
                                        :aria-label="trans('manpleasure.product-page.quantity')"
                                    />
                                @endif

                                {!! view_render_event('bagisto.shop.products.view.quantity.after', ['product' => $product]) !!}

                                @if (core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
                                    @php
                                        $showBuyNow = (bool) core()->getConfigData('catalog.products.storefront.buy_now_button_display');
                                    @endphp

                                    {!! view_render_event('bagisto.shop.products.view.add_to_cart.before', ['product' => $product]) !!}

                                    <button
                                        type="submit"
                                        class="{{ $showBuyNow ? 'mp-pdp-cart-icon' : 'mp-pdp-buy' }}"
                                        aria-label="@lang('manpleasure.product-page.add-to-cart')"
                                        title="@lang('manpleasure.product-page.add-to-cart')"
                                        :class="{ 'is-cart-state': cartState }"
                                        :aria-busy="cartState === 'adding' ? 'true' : 'false'"
                                        :disabled="{{ $product->isSaleable(1) ? 'false' : 'true' }} || isStoring.addToCart"
                                        @click="is_buy_now=0;"
                                    >
                                        <span
                                            class="icon-cart text-2xl"
                                            aria-hidden="true"
                                            v-if="! cartState"
                                        ></span>

                                        <span
                                            class="mp-cart-state"
                                            v-if="cartState === 'adding'"
                                        >@lang('manpleasure.cart-page.adding')</span>

                                        <span
                                            class="mp-cart-state"
                                            v-else-if="cartState === 'added'"
                                        >@lang('manpleasure.cart-page.added-button') <span aria-hidden="true">&check;</span></span>

                                        @unless ($showBuyNow)
                                            <template v-if="! cartState">@lang('manpleasure.product-page.add-to-cart')</template>
                                        @endunless
                                    </button>

                                    {!! view_render_event('bagisto.shop.products.view.add_to_cart.after', ['product' => $product]) !!}

                                    {!! view_render_event('bagisto.shop.products.view.buy_now.before', ['product' => $product]) !!}

                                    @if ($showBuyNow)
                                        <button
                                            type="submit"
                                            class="mp-pdp-buy"
                                            :disabled="{{ $product->isSaleable(1) ? 'false' : 'true' }} || isStoring.buyNow"
                                            @click="is_buy_now=1;"
                                        >
                                            @lang('manpleasure.product-page.buy-now')
                                        </button>
                                    @endif

                                    {!! view_render_event('bagisto.shop.products.view.buy_now.after', ['product' => $product]) !!}
                                @else
                                    <button
                                        type="button"
                                        class="mp-pdp-buy"
                                        @click="$refs.contactUsModal.open()"
                                    >
                                        @lang('shop::app.components.layouts.footer.contact-us')
                                    </button>
                                @endif
                            </div>
                        </form>
                    </aside>

                    <div class="mp-pdp-content">
                        <nav
                            class="mp-pdp-tabs"
                            aria-label="@lang('manpleasure.product-page.section-navigation')"
                        >
                            @foreach ($sectionTabs as $sectionId => $sectionLabel)
                                <a
                                    href="#{{ $sectionId }}"
                                    :class="{ 'is-active': activeSection == '{{ $sectionId }}' }"
                                    @click.prevent="scrollToSection('{{ $sectionId }}')"
                                >{{ $sectionLabel }}</a>
                            @endforeach
                        </nav>

                        <section
                            id="mp-pdp-reviews"
                            class="mp-pdp-card mp-pdp-section"
                        >
                            <div class="mp-pdp-section-head">
                                <h2>@lang('manpleasure.product-page.reviews-title', ['count' => $totalReviews])</h2>

                                @if ($totalReviews)
                                    <span class="mp-pdp-accent">
                                        @lang('manpleasure.product-page.recommend', ['percent' => $productPage->recommendPercent($percentageRatings)])
                                    </span>
                                @endif
                            </div>

                            @if ($totalReviews)
                                <div class="mp-pdp-tags">
                                    @foreach ($percentageRatings as $stars => $percent)
                                        @if ($percent > 0)
                                            <span class="mp-pdp-tag">
                                                @lang('manpleasure.product-page.stars', ['stars' => $stars]) {{ $percent }}%
                                            </span>
                                        @endif
                                    @endforeach
                                </div>
                            @endif

                            <div
                                class="mp-pdp-reviews"
                                :class="{ 'is-collapsed': ! reviewsExpanded }"
                            >
                                @include('shop::products.view.reviews')
                            </div>

                            @if ($totalReviews > 2)
                                <button
                                    type="button"
                                    class="mp-pdp-outline mp-pdp-reviews-toggle"
                                    :aria-expanded="reviewsExpanded ? 'true' : 'false'"
                                    @click="toggleReviews"
                                >
                                    <span v-if="! reviewsExpanded">@lang('manpleasure.product-page.show-all-reviews', ['count' => $totalReviews])</span>

                                    <span v-else>@lang('manpleasure.product-page.show-fewer-reviews')</span>
                                </button>
                            @endif
                        </section>

                        {!! view_render_event('bagisto.shop.products.view.description.before', ['product' => $product]) !!}

                        <section
                            id="mp-pdp-details"
                            class="mp-pdp-card mp-pdp-section"
                        >
                            <div class="mp-pdp-section-head">
                                <h2>@lang('manpleasure.product-page.details-title')</h2>
                            </div>

                            @if (trim(strip_tags((string) $product->description, '<img>')) !== '')
                                <div class="mp-pdp-description" v-pre>
                                    {!! clean_content((string) $product->description) !!}
                                </div>
                            @else
                                <p class="mp-pdp-muted">@lang('manpleasure.product-page.no-details')</p>
                            @endif
                        </section>

                        {!! view_render_event('bagisto.shop.products.view.description.after', ['product' => $product]) !!}

                        @if (count($attributeData))
                            <section
                                id="mp-pdp-specs"
                                class="mp-pdp-card mp-pdp-section"
                            >
                                <div class="mp-pdp-section-head">
                                    <h2>@lang('manpleasure.product-page.specifications')</h2>
                                </div>

                                <dl class="mp-specs-grid mp-specs-grid-full">
                                    @foreach ($customAttributeValues as $customAttributeValue)
                                        @if (! empty($customAttributeValue['value']))
                                            <div>
                                                <dt v-pre>{{ $customAttributeValue['label'] }}</dt>

                                                <dd>
                                                    @if ($customAttributeValue['type'] == 'file')
                                                        <a
                                                            href="{{ Storage::url($product[$customAttributeValue['code']]) }}"
                                                            download="{{ $customAttributeValue['label'] }}"
                                                        >
                                                            <span class="icon-download text-2xl"></span>
                                                        </a>
                                                    @elseif ($customAttributeValue['type'] == 'image')
                                                        <a
                                                            href="{{ Storage::url($product[$customAttributeValue['code']]) }}"
                                                            download="{{ $customAttributeValue['label'] }}"
                                                        >
                                                            <img
                                                                class="h-5 w-5"
                                                                src="{{ Storage::url($customAttributeValue['value']) }}"
                                                                alt=""
                                                            />
                                                        </a>
                                                    @else
                                                        <span v-pre>{{ $customAttributeValue['value'] }}</span>
                                                    @endif
                                                </dd>
                                            </div>
                                        @endif
                                    @endforeach
                                </dl>
                            </section>
                        @endif

                        @if ($hasRecommendations)
                            <section
                                id="mp-pdp-recommended"
                                class="mp-pdp-card mp-pdp-section"
                            >
                                <div class="mp-pdp-section-head">
                                    <h2>@lang('manpleasure.product-page.recommended-title')</h2>
                                </div>

                                <v-product-associations></v-product-associations>
                            </section>
                        @endif

                        @if (count($relatedProducts))
                            <section
                                id="mp-pdp-related"
                                class="mp-pdp-card mp-pdp-section mp-pdp-related"
                            >
                                <div class="mp-pdp-section-head">
                                    <h2>@lang('manpleasure.product-page.related-title')</h2>
                                </div>

                                <div class="mp-product-track mp-pdp-related-track">
                                    <x-shop::products.card
                                        class="min-w-0"
                                        v-for="product in relatedProducts"
                                    />
                                </div>
                            </section>
                        @endif
                    </div>
                </div>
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

                        activeSection: 'mp-pdp-reviews',

                        sectionLockedUntil: 0,

                        reviewsExpanded: false,

                        relatedProducts: @json($relatedProducts),
                    }
                },

                mounted() {
                    this.checkWishlistStatus();

                    window.addEventListener('scroll', this.trackSection, { passive: true });

                    window.addEventListener('resize', this.fitPanel, { passive: true });

                    window.addEventListener('load', this.fitPanel);

                    this.$nextTick(this.fitPanel);

                    setTimeout(this.fitPanel, 400);
                },

                beforeUnmount() {
                    clearTimeout(this.cartStateTimer);

                    window.removeEventListener('scroll', this.trackSection);

                    window.removeEventListener('resize', this.fitPanel);

                    window.removeEventListener('load', this.fitPanel);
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

                    sectionOffset() {
                        const header = document.querySelector('header');

                        const tabs = document.querySelector('.mp-pdp-tabs');

                        return Math.max(0, header?.getBoundingClientRect().bottom ?? 0) + (tabs?.offsetHeight ?? 0) + 12;
                    },

                    toggleReviews() {
                        this.reviewsExpanded = ! this.reviewsExpanded;

                        if (! this.reviewsExpanded) {
                            this.scrollToSection('mp-pdp-reviews');
                        }
                    },

                    scrollToSection(id) {
                        const section = document.getElementById(id);

                        if (! section) {
                            return;
                        }

                        this.activeSection = id;

                        this.sectionLockedUntil = Date.now() + 1000;

                        window.scrollTo({
                            top: section.getBoundingClientRect().top + window.scrollY - this.sectionOffset(),
                            behavior: 'smooth',
                        });
                    },

                    fitPanel() {
                        const panel = document.querySelector('.mp-pdp-panel');

                        if (! panel) {
                            return;
                        }

                        const top = Math.max(0, panel.getBoundingClientRect().top);

                        document.documentElement.style.setProperty('--mp-pdp-panel-height', Math.max(360, window.innerHeight - top - 16) + 'px');
                    },

                    trackSection() {
                        this.fitPanel();

                        if (Date.now() < this.sectionLockedUntil) {
                            return;
                        }

                        const offset = this.sectionOffset() + 4;

                        let current = 'mp-pdp-reviews';

                        document.querySelectorAll('.mp-pdp-content > section[id]').forEach((section) => {
                            if (section.getBoundingClientRect().top <= offset) {
                                current = section.id;
                            }
                        });

                        if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2) {
                            const sections = document.querySelectorAll('.mp-pdp-content > section[id]');

                            current = sections[sections.length - 1]?.id ?? current;
                        }

                        this.activeSection = current;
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
