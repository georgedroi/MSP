<?php

use App\Support\ProductPage;
use MSP\StorefrontTheme\Support\HomeSections;
use MSP\StorefrontTheme\Support\PolicyPage;
use MSP\StorefrontTheme\Support\Storefront;
use Webkul\Category\Models\Category;
use Webkul\CMS\Repositories\PageRepository;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Payment\Facades\Payment;
use Webkul\Theme\Repositories\SectionRepository;

use function Pest\Laravel\get;

beforeEach(function () {
    config(['responsecache.enabled' => false]);
});

/**
 * Gives the CMS page with this URL key the title and body, creating the page when the install has none.
 */
function mspPolicyPage(string $urlKey, string $title, string $body): void
{
    $repository = app(PageRepository::class);

    $page = $repository->findByUrlKey($urlKey) ?: $repository->create([
        'page_title' => $title,
        'url_key' => $urlKey,
        'html_content' => $body,
        'meta_title' => $title,
        'meta_keywords' => '',
        'meta_description' => '',
        'channels' => [core()->getCurrentChannel()->id],
        'locale' => app()->getLocale(),
    ]);

    $page->translations()->update(['page_title' => $title, 'html_content' => $body]);
}

it('installs the msp theme on top of the current storefront theme', function () {
    expect(config('themes.shop.msp.parent'))->toBe('manpleasure')
        ->and(themes()->find('msp')->getViewPaths())->toBe([
            'packages/MSP/StorefrontTheme/src/Resources/views',
            'resources/themes/manpleasure/views',
        ]);
});

it('shows the msp header and footer and no side rail on a channel running the msp theme', function () {
    core()->getCurrentChannel()->theme = 'msp';

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('msp-theme')
        ->toContain('class="msp-header"')
        ->toContain('class="msp-wordmark"')
        ->toContain('id="msp-search-input"')
        ->toContain('class="msp-footer"')
        ->toContain(trans('msp-storefront::app.footer.adults'))
        ->toContain('themes/shop/msp/msp.css')
        ->not->toContain('class="mp-side-rail"')
        ->not->toContain('class="mp-footer');
});

it('shows the phone product gallery in the same 4:5 shape as the product cards', function () {
    $css = file_get_contents(public_path('themes/shop/msp/msp.css'));

    expect($css)->toContain('.msp-pdp-gallery .mp-gallery-mobile img,.msp-pdp-gallery .mp-gallery-mobile .shimmer{aspect-ratio:4/5!important;height:auto}')
        ->and($css)->toContain('.msp-card-media{position:relative;aspect-ratio:4/5;');
});

it('keeps the msp header and the checkout header on screen while the page scrolls', function () {
    core()->getCurrentChannel()->theme = 'msp';

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    $mainCss = file_get_contents(public_path('themes/shop/msp/msp.css'));

    $checkoutCss = file_get_contents(public_path('themes/shop/manpleasure/msp-checkout.css'));

    expect($html)->toContain("setProperty('--msp-header-h'")
        ->and($mainCss)->toContain('.msp-header{position:sticky;top:0;z-index:30;')
        ->and($mainCss)->toContain('html{scroll-padding-top:var(--msp-header-h,0px)}')
        ->and($checkoutCss)->toContain('.msp-co-header{position:sticky;top:0;z-index:30;')
        ->and($checkoutCss)->toContain('.msp-co-side{flex:1 1 340px;min-width:0;position:sticky;top:calc(var(--msp-header-h,76px) + 24px)}');
});

it('keeps the current header and footer on a channel running the manpleasure theme', function () {
    core()->getCurrentChannel()->theme = 'manpleasure';

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('class="mp-footer')
        ->not->toContain('class="msp-header"')
        ->not->toContain('themes/shop/msp/msp.css');
});

it('gives the msp theme its starting home page and footer sections once per channel', function () {
    app(HomeSections::class)->install();
    app(HomeSections::class)->install();

    $sections = app(SectionRepository::class)->findWhere([
        'channel_id' => core()->getCurrentChannel()->id,
        'theme_code' => 'msp',
    ])->sortBy('sort_order');

    expect($sections->pluck('name')->all())->toBe([
        'Hero',
        'Promise strip',
        'Promo tiles',
        'Find your pleasure',
        'New arrivals',
        'Featured picks',
        'On sale',
        'Hot products',
        'Nobody needs to know',
        'WhatsApp banner',
        'Footer links',
    ])->and($sections->every(fn ($section) => (int) $section->status === 1))->toBeTrue();
});

it('renders the msp home page from its sections, with the product sections as one set of tabs', function () {
    app(HomeSections::class)->install();

    core()->getCurrentChannel()->theme = 'msp';

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('class="msp-hero"')
        ->toContain('Explore your <em>darker</em> side.')
        ->not->toContain('msp-hero-note')
        ->not->toContain('msp-hero-badge')
        ->toContain('class="msp-promises"')
        ->toContain('Discreet packaging')
        ->toContain('class="msp-wrap msp-tiles"')
        ->toContain('class="msp-discreet"')
        ->toContain('class="msp-help-banner"')
        ->toContain('Shipping</a>')
        ->and(substr_count($html, '<v-msp-product-tabs'))->toBe(1)
        ->and($html)->toContain('New arrivals')
        ->toContain('Hot products');
});

it('hides a home page section the owner switched off', function () {
    app(HomeSections::class)->install();

    core()->getCurrentChannel()->theme = 'msp';

    $hero = app(SectionRepository::class)->findOneWhere([
        'channel_id' => core()->getCurrentChannel()->id,
        'theme_code' => 'msp',
        'name' => 'Hero',
    ]);

    app(SectionRepository::class)->massUpdateStatus(['status' => 0], [$hero->id]);

    expect(get(route('shop.home.index'))->assertOk()->getContent())
        ->not->toContain('class="msp-hero"')
        ->toContain('class="msp-promises"');
});

it('escapes admin-written headings and only turns words between asterisks into emphasis', function () {
    expect((string) app(Storefront::class)->emphasis('<b>Find *your* pleasure</b>'))
        ->toBe('&lt;b&gt;Find <em>your</em> pleasure&lt;/b&gt;');
});

it('takes the payment note and the plain-box badge off a saved hero and can put them back', function () {
    app(HomeSections::class)->install();

    $hero = app(SectionRepository::class)->findOneWhere(['theme_code' => HomeSections::THEME, 'name' => 'Hero']);

    $translation = $hero->translations->first();

    $translation->options = ['html' => str_replace(
        ["</p>\n</div>\n<div class=\"msp-hero-media\">", '600">'],
        ["</p>\n".HomeSections::HERO_NOTE."\n</div>\n<div class=\"msp-hero-media\">", '600">'."\n".HomeSections::HERO_BADGE],
        $translation->options['html']
    ), 'css' => ''];

    $translation->save();

    $original = $translation->fresh()->options['html'];

    expect($original)->toContain('msp-hero-note')->toContain('msp-hero-badge');

    app(HomeSections::class)->removeHeroExtras();

    $removed = $translation->fresh()->options['html'];

    expect($removed)
        ->not->toContain('msp-hero-note')
        ->not->toContain('msp-hero-badge')
        ->toContain('Explore your <em>darker</em> side.')
        ->toContain('class="msp-hero-actions"');

    app(HomeSections::class)->restoreHeroExtras();

    expect($translation->fresh()->options['html'])->toBe($original);
});

it('moves the WhatsApp links written into the saved sections to the new number and can move them back', function () {
    config(['manpleasure-contact.whatsapp' => '601130731060']);

    app(HomeSections::class)->install();
    app(HomeSections::class)->restoreWhatsAppLinks();

    $saved = fn () => app(SectionRepository::class)->findWhere(['theme_code' => HomeSections::THEME])
        ->flatMap(fn ($section) => $section->translations)
        ->map(fn ($translation) => json_encode([$translation->options, $translation->draft_options], JSON_UNESCAPED_SLASHES))
        ->implode("\n");

    expect($saved())->toContain('wa.me/601130731060');

    app(HomeSections::class)->replaceWhatsAppNumber('601130731060', '601161899002');

    expect($saved())->not->toContain('601130731060')->toContain('wa.me/601161899002');

    app(HomeSections::class)->replaceWhatsAppNumber('601161899002', '601130731060');

    expect($saved())->not->toContain('601161899002')->toContain('wa.me/601130731060');
});

it('removes only the msp sections when the theme sections are rolled back', function () {
    app(HomeSections::class)->install();

    $others = app(SectionRepository::class)->findWhere([['theme_code', '!=', 'msp']])->count();

    app(HomeSections::class)->remove();

    expect(app(SectionRepository::class)->findWhere(['theme_code' => 'msp'])->count())->toBe(0)
        ->and(app(SectionRepository::class)->findWhere([['theme_code', '!=', 'msp']])->count())->toBe($others);
});

it('renders a category page in the msp style with its number, sub-collections and other collections', function () {
    core()->getCurrentChannel()->theme = 'msp';

    $rootId = core()->getCurrentChannel()->root_category_id;

    $parent = Category::factory()->create(['parent_id' => $rootId, 'position' => 1, 'status' => 1]);
    $parent->translateOrNew(app()->getLocale())->fill(['name' => 'Rings & Delay', 'slug' => 'msp-rings-delay'])->save();

    $child = Category::factory()->create(['parent_id' => $parent->id, 'status' => 1]);
    $child->translateOrNew(app()->getLocale())->fill(['name' => 'Cock Rings', 'slug' => 'msp-cock-rings'])->save();

    $html = get(route('shop.product_or_category.index', 'msp-rings-delay'))->assertOk()->getContent();

    expect($html)
        ->toContain('<v-msp-catalog')
        ->toContain('Rings <em>&amp;</em> Delay')
        ->toContain(trans('msp-storefront::app.catalog.in-collection'))
        ->toContain('Cock Rings')
        ->toContain(":base='{\"category_id\":{$parent->id}}'")
        ->toContain('class="msp-card-product"')
        ->not->toContain('class="msp-discreet-note"')
        ->not->toContain('class="mp-catalog');
});

it('keeps the search title, the did-you-mean link and the image search results on the msp search page', function () {
    core()->getCurrentChannel()->theme = 'msp';

    $collection = Category::factory()->create(['parent_id' => core()->getCurrentChannel()->root_category_id, 'status' => 1]);
    $collection->translateOrNew(app()->getLocale())->fill(['name' => 'Lubricants & Care', 'slug' => 'msp-lubricants-care'])->save();

    expect(get(route('shop.search.index', ['query' => 'lube']))->assertOk()->getContent())
        ->toContain(trans('shop::app.search.title', ['query' => 'lube']))
        ->toContain('<v-msp-catalog')
        ->toContain(trans('msp-storefront::app.catalog.collections'))
        ->toContain('Lubricants &amp; Care');

    expect(get(route('shop.search.index'))->assertOk()->getContent())
        ->toContain(trans('manpleasure.all-products'));
});

it('escapes a category name and only sets its ampersand in the accent style', function () {
    expect((string) app(Storefront::class)->collectionTitle('<i>Lube</i> & Care'))
        ->toBe('&lt;i&gt;Lube&lt;/i&gt; <em>&amp;</em> Care');
});

it('renders the msp product page with the buy card, fold-out panels and the delivery panel', function () {
    core()->getCurrentChannel()->theme = 'msp';

    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $html = get(route('shop.product_or_category.index', $product->fresh()->url_key))->assertOk()->getContent();

    expect($html)
        ->toContain('class="msp-wrap msp-pdp-layout"')
        ->toContain('class="msp-pdp-card"')
        ->toContain('class="msp-heading msp-pdp-title"')
        ->toMatch('/class="msp-pdp-(add msp-btn|add msp-btn-secondary)"/')
        ->toContain('class="msp-pdp-actions mp-detail-purchase"')
        ->toContain(e(app(ProductPage::class)->deliveryNote()))
        ->toContain(e(app(ProductPage::class)->dispatchNote()))
        ->not->toContain('class="msp-pdp-notes"')
        ->toContain('id="msp-pdp-panel-description"')
        ->toContain('id="msp-pdp-panel-reviews"')
        ->toContain('id="msp-pdp-panel-delivery"')
        ->not->toContain('class="mp-pdp-tabs"');
});

it('shows the msp wordmark in the checkout header and keeps the secure and help variants', function () {
    themes()->set('msp');

    expect(view('shop::checkout.header', ['mode' => 'secure'])->render())
        ->toContain('class="msp-wordmark"')
        ->toContain(trans('manpleasure.checkout-page.secure'))
        ->not->toContain('msp-co-logo');

    expect(view('shop::checkout.header', ['mode' => 'help'])->render())
        ->toContain(route('shop.home.contact_us'));

    themes()->set('manpleasure');

    expect(view('shop::checkout.header', ['mode' => 'secure'])->render())
        ->toContain('msp-co-logo');
});

it('frames the sign in and sign up pages with the msp panel, the tabs and the guest checkout link', function () {
    core()->getCurrentChannel()->theme = 'msp';

    expect(get(route('shop.customer.session.index'))->assertOk()->getContent())
        ->toContain('class="msp-wrap msp-auth"')
        ->toContain('Your account. <em>Your secret.</em>')
        ->toMatch('/href="'.preg_quote(route('shop.customer.session.index'), '/').'"\s+aria-current="page"/')
        ->toContain('action="'.route('shop.customer.session.create').'"')
        ->toContain('name="password"')
        ->toContain(route('shop.customers.forgot_password.create'))
        ->toContain(trans('msp-storefront::app.auth.guest-link'))
        ->not->toContain('class="m-auto w-full max-w-[870px]');

    expect(get(route('shop.customers.register.index'))->assertOk()->getContent())
        ->toContain('class="msp-wrap msp-auth"')
        ->toMatch('/href="'.preg_quote(route('shop.customers.register.index'), '/').'"\s+aria-current="page"/')
        ->toContain('action="'.route('shop.customers.register.phone').'"')
        ->toContain('id="phone"');
});

it('shows the msp account frame with the welcome line and the account menu under the header member icon', function () {
    core()->getCurrentChannel()->theme = 'msp';

    $customer = $this->loginAsCustomer();

    $html = get(route('shop.customers.account.orders.index'))->assertOk()->getContent();

    preg_match('#<details\s+class="msp-account-menu".*?</details>#s', $html, $menu);

    expect($html)
        ->toContain(trans('msp-storefront::app.account.eyebrow'))
        ->toContain('Welcome back, <em>'.e($customer->first_name).'</em>')
        ->not->toContain('class="msp-account-nav"')
        ->not->toContain('Hello!')
        ->and($menu[0] ?? '')
        ->toContain('href="'.route('shop.customers.account.profile.index').'"')
        ->toContain('href="'.route('shop.customers.account.addresses.index').'"')
        ->toMatch('/href="'.preg_quote(route('shop.customers.account.orders.index'), '/').'"\s+aria-current="page"/')
        ->toContain('action="'.route('shop.customer.session.destroy').'"')
        ->toContain(trans('msp-storefront::app.account.sign-out'));
});

it('lists the account sections on the account home page for phones', function () {
    core()->getCurrentChannel()->theme = 'msp';

    $this->loginAsCustomer();

    preg_match('#<nav\s+class="msp-account-nav".*?</nav>#s', get(route('shop.customers.account.index'))->assertOk()->getContent(), $nav);

    expect($nav[0] ?? '')
        ->toContain('href="'.route('shop.customers.account.orders.index').'"')
        ->toContain('class="msp-account-signout"')
        ->toContain(trans('msp-storefront::app.account.sign-out'));
});

it('sends a guest from the header member icon to sign in, with no account menu', function () {
    core()->getCurrentChannel()->theme = 'msp';

    expect(get(route('shop.home.index'))->assertOk()->getContent())
        ->toContain('href="'.route('shop.customer.session.create').'"')
        ->not->toContain('data-msp-account-menu');
});

it('lays the msp wishlist out as cards with a heart to remove and move to cart', function () {
    core()->getCurrentChannel()->theme = 'msp';

    $this->loginAsCustomer();

    expect(get(route('shop.customers.account.wishlist.index'))->assertOk()->getContent())
        ->toContain('class="msp-wish-grid"')
        ->toContain('class="msp-wish-remove"')
        ->toContain('aria-label="'.trans('shop::app.customers.account.wishlist.remove').'"')
        ->toContain(trans('shop::app.customers.account.wishlist.move-to-cart'))
        ->toContain('Nothing saved <em>yet.</em>');
});

it('escapes the customer name in the account welcome line', function () {
    core()->getCurrentChannel()->theme = 'msp';

    $customer = $this->loginAsCustomer();

    $customer->update(['first_name' => '<b>Bold</b>']);

    expect(get(route('shop.customers.account.index'))->assertOk()->getContent())
        ->toContain('<em>&lt;b&gt;Bold&lt;/b&gt;</em>')
        ->not->toContain('<em><b>Bold</b></em>');
});

it('splits an admin-written policy page into its date, intro and sections', function () {
    $parts = app(PolicyPage::class)->split('<h2>Shipping Policy</h2><p><em>Last updated: 24 October 2026</em></p><p>Plain parcels.</p><h3>Where we ship</h3><p>Malaysia only.</p><ul><li>West</li></ul><h3>Tracking</h3><p>J&amp;T Express.</p>');

    expect($parts['updated'])->toBe('24 October 2026')
        ->and($parts['intro'])->toBe('<p>Plain parcels.</p>')
        ->and($parts['sections'])->toHaveCount(2)
        ->and($parts['sections'][0])->toBe(['title' => 'Where we ship', 'body' => '<p>Malaysia only.</p><ul><li>West</li></ul>'])
        ->and($parts['sections'][1]['body'])->toBe('<p>J&amp;T Express.</p>');

    expect(app(PolicyPage::class)->split('<p>Just text.</p>'))
        ->toBe(['updated' => null, 'intro' => '<p>Just text.</p>', 'sections' => []]);
});

it('shows a help page with topic tabs, fold-out sections and the WhatsApp box, keeping the page text', function () {
    core()->getCurrentChannel()->theme = 'msp';

    config(['manpleasure-contact.whatsapp' => '60123456789']);

    foreach (['customer-service' => 'Customer Service', 'shipping-policy' => 'Shipping Policy'] as $urlKey => $title) {
        mspPolicyPage($urlKey, $title, "<h2>{$title}</h2><p>Intro for {$title}.</p><h3>Where we ship</h3><p>Malaysia only.</p>");
    }

    $html = get(route('shop.cms.page', 'shipping-policy'))->assertOk()->getContent();

    expect($html)
        ->toContain('How can we <em>help?</em>')
        ->toMatch('/href="'.preg_quote(route('shop.cms.page', 'shipping-policy'), '/').'"\s+aria-current="page"/')
        ->toContain('href="'.route('shop.cms.page', 'customer-service').'"')
        ->toContain('<details class="msp-faq-item"')
        ->toContain('<span>Where we ship</span>')
        ->toContain('Malaysia only.')
        ->toContain('Intro for Shipping Policy.')
        ->toContain('class="msp-help-ask"')
        ->toContain('<p class="msp-help-number">+60 12-345 6789</p>')
        ->not->toContain('wa.me')
        ->not->toContain('<h2>Shipping Policy</h2>');
});

it('shows a legal page with the policy menu, its date and its sections as headings', function () {
    core()->getCurrentChannel()->theme = 'msp';

    foreach (['privacy-policy' => 'Privacy Policy', 'terms-conditions' => 'Terms & Conditions'] as $urlKey => $title) {
        mspPolicyPage($urlKey, $title, "<h2>{$title}</h2><p><em>Last updated: 1 May 2026</em></p><h3>What we collect</h3><p>Only what we need.</p>");
    }

    expect(get(route('shop.cms.page', 'privacy-policy'))->assertOk()->getContent())
        ->toContain('class="msp-account-nav msp-legal-nav"')
        ->toMatch('/href="'.preg_quote(route('shop.cms.page', 'privacy-policy'), '/').'"\s+aria-current="page"/')
        ->toContain('Terms &amp; Conditions')
        ->toContain(trans('msp-storefront::app.cms.updated', ['date' => '1 May 2026']))
        ->toContain('<h2 class="msp-heading msp-legal-h">What we collect</h2>')
        ->toContain('Only what we need.')
        ->not->toContain('<details');
});

it('shows payment logos in the footer, the bank icon beside its name, and plain text for methods without a logo', function () {
    Payment::shouldReceive('getPaymentMethods')->andReturn([
        ['method' => 'duitnowqr_manual', 'method_title' => 'DuitNow QR', 'sort' => 1],
        ['method' => 'tngewallet', 'method_title' => "Touch 'n Go", 'sort' => 2],
        ['method' => 'banktransfer', 'method_title' => 'Bank Transfer', 'sort' => 3],
        ['method' => 'cryptotransfer', 'method_title' => 'Crypto', 'sort' => 4],
    ]);

    expect(app(Storefront::class)->paymentLogos())->toBe([
        ['title' => 'DuitNow QR', 'logo' => asset('themes/shop/msp/payments/duitnow-qr.svg'), 'brand' => true],
        ['title' => "Touch 'n Go", 'logo' => asset('themes/shop/msp/payments/tng-ewallet.svg'), 'brand' => true],
        ['title' => 'Bank Transfer', 'logo' => asset('themes/shop/msp/payments/bank-transfer.svg'), 'brand' => false],
        ['title' => 'Crypto', 'logo' => null, 'brand' => false],
    ]);

    core()->getCurrentChannel()->theme = 'msp';

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('<img src="'.asset('themes/shop/msp/payments/duitnow-qr.svg').'" alt="DuitNow QR"')
        ->toContain('<img src="'.asset('themes/shop/msp/payments/tng-ewallet.svg').'" alt="Touch &#039;n Go"')
        ->toContain('<span>Bank Transfer</span>')
        ->toContain('<li class="msp-chip">Crypto</li>');

    foreach (['duitnow-qr', 'tng-ewallet', 'bank-transfer'] as $logo) {
        $svg = file_get_contents(public_path('themes/shop/msp/payments/'.$logo.'.svg'));

        expect($svg)->toContain('<svg')->not->toMatch('/<script|\son\w+=|javascript:|<foreignObject/i');
    }
});

it('shows each promise as its title on one line and its description on the next', function () {
    app(HomeSections::class)->install();

    core()->getCurrentChannel()->theme = 'msp';

    $document = new DOMDocument;
    @$document->loadHTML(get(route('shop.home.index'))->assertOk()->getContent());
    $xpath = new DOMXPath($document);

    $subs = collect(iterator_to_array($xpath->query('//p[contains(@class, "msp-promise")]//span[@class="msp-promise-sub"]')))
        ->map(fn (DOMElement $sub) => trim($sub->textContent));

    expect($subs)->not->toBeEmpty()
        ->and($subs->filter(fn (string $text) => str_starts_with($text, '·'))->all())->toBe([])
        ->and($xpath->query('//p[contains(@class, "msp-promise")]//span[@class="msp-promise-text"]/strong')->length)->toBe($xpath->query('//p[contains(@class, "msp-promise")]')->length)
        ->and(file_get_contents(public_path('themes/shop/msp/msp.css')))->toContain('.msp-promise-text strong,.msp-promise-sub{display:block}');
});

it('lays the msp buy card out as title with save, price, options and one action bar', function () {
    core()->getCurrentChannel()->theme = 'msp';

    app(HomeSections::class)->install();

    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $html = get(route('shop.product_or_category.index', $product->fresh()->url_key))->assertOk()->getContent();

    $card = substr($html, strpos($html, 'class="msp-pdp-card"'));

    $card = substr($card, 0, strpos($card, 'class="msp-pdp-panels"'));

    $order = collect([
        'class="msp-pdp-head"',
        'class="msp-heading msp-pdp-title"',
        'class="msp-pdp-price-row"',
        'class="msp-pdp-types"',
        'class="msp-pdp-actions mp-detail-purchase"',
    ])->map(fn ($needle) => strpos($card, $needle));

    expect($order->contains(false))->toBeFalse()
        ->and($order->all())->toBe($order->sort()->values()->all())
        ->and(substr_count($card, 'msp-pdp-actions'))->toBe(1)
        ->and($card)->not->toContain('class="msp-pdp-rows"')
        ->and($card)->not->toContain(e(app(ProductPage::class)->deliveryNote()))
        ->and($card)->not->toContain(e(app(ProductPage::class)->dispatchNote()))
        ->and($card)->not->toContain('Discreet packaging')
        ->and($card)->not->toContain('msp-pdp-services');

    foreach (app(Storefront::class)->paymentMethods() as $method) {
        expect($card)->not->toContain(e($method));
    }
});

it('sets the msp product name in the same sans serif, semibold type as the price', function () {
    $css = file_get_contents(public_path('themes/shop/msp/msp.css'));

    expect($css)->toContain('.msp-pdp-title{flex:1;min-width:0;margin:0;font-family:var(--m-sans);font-size:24px;font-weight:600;')
        ->and($css)->toMatch('/\.msp-pdp-price\{[^}]*font-weight:600/')
        ->and($css)->toContain('--m-sans:');
});

it('sets product names on cards, home page tabs and the wishlist in the sans serif type with lining numbers', function () {
    $css = file_get_contents(public_path('themes/shop/msp/msp.css'));

    foreach (['msp-card-name', 'msp-product-name', 'msp-wish-name'] as $class) {
        preg_match_all('/\.'.$class.'\{([^}]*)\}/', $css, $rules);

        expect($rules[1])->not->toBeEmpty()
            ->and($rules[1][0])->toContain('font-family:var(--m-sans)')
            ->toContain('font-variant-numeric:lining-nums');
    }
});

it('uses no serif font anywhere in the msp theme', function () {
    core()->getCurrentChannel()->theme = 'msp';

    expect(get(route('shop.home.index'))->assertOk()->getContent())->not->toContain('cormorant');

    $css = file_get_contents(public_path('themes/shop/msp/msp.css'));

    expect($css)->not->toContain('--m-serif')
        ->not->toContain('Cormorant')
        ->not->toMatch('/font-style:italic/')
        ->toContain('--msp-heading:var(--m-sans)')
        ->toContain('.msp-theme .font-dmserif{font-family:var(--m-sans)}')
        ->and(file_exists(public_path('themes/shop/msp/fonts/cormorant-garamond-latin.woff2')))->toBeFalse()
        ->and(file_exists(public_path('themes/shop/msp/fonts/cormorant-garamond-italic-latin.woff2')))->toBeFalse();
});

it('keeps the msp buy card pinned under the header on wide screens, with the fold-out panels beside it', function () {
    core()->getCurrentChannel()->theme = 'msp';

    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $html = get(route('shop.product_or_category.index', $product->fresh()->url_key))->assertOk()->getContent();

    $css = file_get_contents(public_path('themes/shop/msp/msp.css'));

    expect($html)->toMatch('/<div class="msp-pdp-gallery">.*<div class="msp-pdp-buy">.*<\/form>\s*<\/div>\s*<div class="msp-pdp-panels">/s')
        ->and($css)->toContain('.msp-pdp-buy{position:sticky;top:146px;grid-column:2;grid-row:1 / span 2;')
        ->and($css)->toContain('.msp-pdp-panels{grid-column:1;grid-row:2;');
});

it('shows the WhatsApp number instead of links in the saved sections, and can put the links back', function () {
    config(['manpleasure-contact.whatsapp' => '601130731060']);

    $migration = require base_path('packages/MSP/StorefrontTheme/src/Database/Migrations/2026_12_23_000003_show_whatsapp_number_in_home_sections.php');

    $saved = fn () => app(SectionRepository::class)->findWhere(['theme_code' => HomeSections::THEME])
        ->flatMap(fn ($section) => $section->translations)
        ->map(fn ($translation) => json_encode([$translation->options, $translation->draft_options], JSON_UNESCAPED_SLASHES))
        ->implode("\n");

    app(HomeSections::class)->install();

    $fresh = $saved();

    expect($fresh)->not->toContain('wa.me')->toContain('+60 11-3073 1060')->toContain(HomeSections::SUPPORT_PAGE);

    $migration->down();

    expect($saved())->toContain('Chat on WhatsApp</a>')->toContain('"url":"https://wa.me/601130731060"');

    $migration->up();

    expect($saved())->toBe($fresh);
});
