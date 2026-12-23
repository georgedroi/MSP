<?php

namespace MSP\StorefrontTheme\Support;

use App\Support\HomepageMedia;
use App\Support\WhatsAppMessage;
use Webkul\Core\Repositories\ChannelRepository;
use Webkul\Theme\Enums\SectionTypeEnum;
use Webkul\Theme\Repositories\SectionRepository;

/**
 * The home page and footer sections the MSP theme starts with. Each one is an ordinary section,
 * so the owner can switch it on or off, reorder and edit it under Appearance in the admin.
 */
class HomeSections
{
    /**
     * The theme the sections belong to.
     */
    public const THEME = 'msp';

    /**
     * The page that shows the store's contact details, for the footer's Support link.
     */
    public const SUPPORT_PAGE = '/page/customer-service';

    /**
     * The payment note under the hero buttons, removed by the owner on 2026-12-13 and kept so the
     * removal can be undone.
     */
    public const HERO_NOTE = '<p class="msp-hero-note">Plain parcel · Private billing · DuitNow QR, bank transfer or Touch \'n Go</p>';

    /**
     * The plain-box badge over the hero photo, removed by the owner on 2026-12-13 and kept so the
     * removal can be undone.
     */
    public const HERO_BADGE = '<p class="msp-hero-badge"><strong>Ships in a plain box.</strong><br>No names, no logos, no hints.</p>';

    /**
     * Create a new instance.
     */
    public function __construct(
        protected SectionRepository $sectionRepository,
        protected ChannelRepository $channelRepository,
        protected HomepageMedia $homepageMedia,
        protected Storefront $storefront
    ) {}

    /**
     * Give every channel that has no MSP sections yet the starting set, in every locale it sells in.
     */
    public function install(): void
    {
        foreach ($this->channelRepository->all() as $channel) {
            $existing = $this->sectionRepository->findWhere([
                'channel_id' => $channel->id,
                'theme_code' => self::THEME,
            ]);

            if ($existing->isNotEmpty()) {
                continue;
            }

            $locales = $channel->locales->pluck('code')->push(config('app.locale'))->unique()->values();

            foreach ($this->definitions((int) ($channel->root_category_id ?: 1)) as $index => $definition) {
                $translations = $locales
                    ->mapWithKeys(fn ($locale) => [$locale => ['options' => $definition['options']]])
                    ->all();

                $this->sectionRepository->create([
                    'type' => $definition['type'],
                    'name' => $definition['name'],
                    'sort_order' => $index + 1,
                    'status' => 1,
                    'channel_id' => $channel->id,
                    'theme_code' => self::THEME,
                ] + $translations);
            }
        }
    }

    /**
     * Remove every MSP section.
     */
    public function remove(): void
    {
        $this->sectionRepository->deleteWhere(['theme_code' => self::THEME]);
    }

    /**
     * Take the payment note and the plain-box badge out of every saved MSP hero, live and draft.
     */
    public function removeHeroExtras(): void
    {
        $this->editHeroes(fn (string $html) => preg_replace(
            ['~\R?<p class="msp-hero-note">.*?</p>~s', '~\R?<p class="msp-hero-badge">.*?</p>~s'],
            '',
            $html
        ));
    }

    /**
     * Put the payment note back after the hero buttons and the badge back after the hero photo, where
     * they are missing.
     */
    public function restoreHeroExtras(): void
    {
        $this->editHeroes(function (string $html) {
            if (! str_contains($html, 'msp-hero-note')) {
                $html = preg_replace('~(<p class="msp-hero-actions">.*?</p>)~s', '$1'."\n".self::HERO_NOTE, $html, 1);
            }

            if (! str_contains($html, 'msp-hero-badge')) {
                $html = preg_replace('~(<div class="msp-hero-media">\R?<img[^>]*>)~s', '$1'."\n".self::HERO_BADGE, $html, 1);
            }

            return $html;
        });
    }

    /**
     * Swap one WhatsApp number for another wherever a saved MSP section has it written in, such as the
     * WhatsApp banner's button and the footer's support link, in live and draft options.
     */
    public function replaceWhatsAppNumber(string $from, string $to): void
    {
        $this->editTexts(fn (string $text) => str_replace($from, $to, $text));
    }

    /**
     * Turn every WhatsApp link written into a saved MSP section into plain information: the banner's button
     * becomes the number, and a menu link goes to the customer service page, which shows the number.
     */
    public function showWhatsAppNumber(): void
    {
        $this->editTexts(fn (string $text) => preg_replace_callback(
            '~<a\b[^>]*href="https://wa\.me/(\d+)[^"]*"[^>]*>.*?</a>~s',
            fn (array $link) => $this->numberHtml(WhatsAppMessage::format($link[1]) ?? '+'.$link[1]),
            preg_replace('~\Ahttps://wa\.me/\d+\z~', self::SUPPORT_PAGE, $text)
        ));
    }

    /**
     * Put the WhatsApp links back where showWhatsAppNumber() took them out: the banner's button and the
     * footer's Support link.
     */
    public function restoreWhatsAppLinks(): void
    {
        $this->editTexts(fn (string $text) => preg_replace_callback(
            '~<p class="msp-help-number">([^<]*)</p>~',
            fn (array $number) => '<a class="msp-btn" href="https://wa.me/'.preg_replace('/\D+/', '', $number[1]).'" rel="noopener noreferrer">Chat on WhatsApp</a>',
            $text === self::SUPPORT_PAGE ? 'https://wa.me/'.config('manpleasure-contact.whatsapp') : $text
        ));
    }

    /**
     * Apply the given change to every text saved in the MSP sections, in live and draft options.
     */
    protected function editTexts(callable $change): void
    {
        $sections = $this->sectionRepository->findWhere(['theme_code' => self::THEME]);

        foreach ($sections as $section) {
            foreach ($section->translations as $translation) {
                $changed = false;

                foreach (['options', 'draft_options'] as $column) {
                    $options = $translation->{$column};

                    if (! is_array($options)) {
                        continue;
                    }

                    array_walk_recursive($options, function (&$value) use ($change, &$changed) {
                        if (is_string($value) && ($edited = $change($value)) !== $value) {
                            $value = $edited;

                            $changed = true;
                        }
                    });

                    $translation->{$column} = $options;
                }

                if ($changed) {
                    $translation->save();
                }
            }
        }
    }

    /**
     * Apply the given change to the html of every MSP hero section, in its live and draft options.
     */
    protected function editHeroes(callable $change): void
    {
        $heroes = $this->sectionRepository->findWhere([
            'theme_code' => self::THEME,
            'type' => SectionTypeEnum::STATIC_CONTENT->value,
            'name' => 'Hero',
        ]);

        foreach ($heroes as $hero) {
            foreach ($hero->translations as $translation) {
                foreach (['options', 'draft_options'] as $column) {
                    $options = $translation->{$column};

                    if (! is_array($options) || ! is_string($options['html'] ?? null)) {
                        continue;
                    }

                    $options['html'] = $change($options['html']);

                    $translation->{$column} = $options;
                }

                $translation->save();
            }
        }
    }

    /**
     * The sections in home page order, with the footer links last; the category grid lists the
     * children of the given root category.
     *
     * @return array<int, array{type: string, name: string, options: array}>
     */
    public function definitions(int $rootCategoryId = 1): array
    {
        return [
            ['type' => SectionTypeEnum::STATIC_CONTENT->value, 'name' => 'Hero', 'options' => ['html' => $this->heroHtml(), 'css' => '']],
            ['type' => SectionTypeEnum::SERVICES_CONTENT->value, 'name' => 'Promise strip', 'options' => ['services' => $this->promises()]],
            ['type' => SectionTypeEnum::STATIC_CONTENT->value, 'name' => 'Promo tiles', 'options' => ['html' => $this->tilesHtml(), 'css' => '']],
            ['type' => SectionTypeEnum::CATEGORY_CAROUSEL->value, 'name' => 'Find your pleasure', 'options' => [
                'title' => 'Find *your* pleasure',
                'filters' => ['parent_id' => $rootCategoryId, 'sort' => 'asc', 'limit' => 8],
            ]],
            ['type' => SectionTypeEnum::PRODUCT_CAROUSEL->value, 'name' => 'New arrivals', 'options' => [
                'title' => 'New arrivals',
                'filters' => ['new' => 1, 'sort' => 'created_at-desc', 'limit' => 8],
            ]],
            ['type' => SectionTypeEnum::PRODUCT_CAROUSEL->value, 'name' => 'Featured picks', 'options' => [
                'title' => 'Featured picks',
                'filters' => ['featured' => 1, 'limit' => 8],
            ]],
            ['type' => SectionTypeEnum::PRODUCT_CAROUSEL->value, 'name' => 'On sale', 'options' => [
                'title' => 'On sale',
                'filters' => ['on_sale' => 1, 'limit' => 8],
            ]],
            ['type' => SectionTypeEnum::PRODUCT_CAROUSEL->value, 'name' => 'Hot products', 'options' => [
                'title' => 'Hot products',
                'filters' => ['best_sellers' => 1, 'limit' => 8],
            ]],
            ['type' => SectionTypeEnum::STATIC_CONTENT->value, 'name' => 'Nobody needs to know', 'options' => ['html' => $this->discreetHtml(), 'css' => '']],
            ['type' => SectionTypeEnum::STATIC_CONTENT->value, 'name' => 'WhatsApp banner', 'options' => ['html' => $this->whatsappHtml(), 'css' => '']],
            ['type' => SectionTypeEnum::FOOTER_LINKS->value, 'name' => 'Footer links', 'options' => $this->footerLinks()],
        ];
    }

    /**
     * The hero: headline, buttons and the current hero photo chosen in the admin.
     */
    protected function heroHtml(): string
    {
        $image = $this->imagePath('hero_image');

        return <<<HTML
<div class="msp-hero">
<div class="msp-hero-copy">
<p class="msp-eyebrow">For bolder nights</p>
<h1 class="msp-heading msp-hero-title">Explore your <em>darker</em> side.</h1>
<p class="msp-hero-lead">Premium intimate products for modern men. Discreet. Confident. Always you.</p>
<p class="msp-hero-actions"><a class="msp-btn" href="/search">Shop now</a> <a class="msp-btn-secondary" href="/search?new=1&amp;sort=created_at-desc">New arrivals</a></p>
</div>
<div class="msp-hero-media">
<img src="{$image}" alt="" width="480" height="600">
</div>
</div>
HTML;
    }

    /**
     * The two promotion tiles with the current promotion photos chosen in the admin.
     */
    protected function tilesHtml(): string
    {
        $solo = $this->imagePath('promo_care_image');

        $couple = $this->imagePath('promo_couples_image');

        return <<<HTML
<div class="msp-wrap msp-tiles">
<a class="msp-tile" href="/search">
<img src="{$solo}" alt="" width="640" height="420">
<span class="msp-tile-copy"><span class="msp-eyebrow">For him</span><span class="msp-heading msp-tile-title">Confidence <em>feels good.</em></span><span class="msp-tile-link">Shop now</span></span>
</a>
<a class="msp-tile" href="/search">
<img src="{$couple}" alt="" width="640" height="420">
<span class="msp-tile-copy"><span class="msp-eyebrow">For two</span><span class="msp-heading msp-tile-title">Better <em>together.</em></span><span class="msp-tile-link">Explore now</span></span>
</a>
</div>
HTML;
    }

    /**
     * The "Nobody needs to know" block with its three steps.
     */
    protected function discreetHtml(): string
    {
        return <<<'HTML'
<div class="msp-discreet">
<div class="msp-wrap msp-discreet-inner">
<div class="msp-discreet-copy">
<p class="msp-eyebrow">Discreet by design</p>
<h2 class="msp-heading msp-h2-lg">Nobody needs <em>to know.</em></h2>
<p>Every order leaves in plain packaging with no product details on the parcel. Pay by bank transfer or QR code, and track it from your account.</p>
</div>
<ol class="msp-steps">
<li><span class="msp-step-number">i</span><span class="msp-step-title">Order privately</span><span class="msp-step-text">Guest checkout or a private account.</span></li>
<li><span class="msp-step-number">ii</span><span class="msp-step-title">Packed plain</span><span class="msp-step-text">Plain box, no logos, no product names.</span></li>
<li><span class="msp-step-number">iii</span><span class="msp-step-title">At your door</span><span class="msp-step-text">Track it quietly from your account.</span></li>
</ol>
</div>
</div>
HTML;
    }

    /**
     * The WhatsApp banner with the store's WhatsApp number.
     */
    protected function whatsappHtml(): string
    {
        $number = $this->numberHtml((string) $this->storefront->whatsappNumber());

        return <<<HTML
<div class="msp-wrap">
<div class="msp-help-banner">
<div class="msp-help-copy">
<h2 class="msp-heading msp-h2-md">Not sure what suits you? <em>Ask us, privately.</em></h2>
<p>Chat with our team on WhatsApp. No judgement, no names shared.</p>
</div>
{$number}
</div>
</div>
HTML;
    }

    /**
     * The WhatsApp number as the banner shows it.
     */
    protected function numberHtml(string $number): string
    {
        return '<p class="msp-help-number">'.e($number).'</p>';
    }

    /**
     * The five promises of the strip under the hero.
     *
     * @return array<int, array{title: string, description: string, service_icon: string}>
     */
    protected function promises(): array
    {
        return [
            ['title' => 'Discreet packaging', 'description' => 'plain parcel', 'service_icon' => ''],
            ['title' => 'Privacy first', 'description' => 'no names shared', 'service_icon' => ''],
            ['title' => 'Secure checkout', 'description' => 'QR or transfer', 'service_icon' => ''],
            ['title' => 'Delivery options', 'description' => 'nationwide', 'service_icon' => ''],
            ['title' => 'Friendly support', 'description' => 'on WhatsApp', 'service_icon' => ''],
        ];
    }

    /**
     * The footer's Help and Account columns.
     */
    protected function footerLinks(): array
    {
        return [
            'column_1' => [
                ['title' => 'Shipping', 'url' => '/page/shipping-policy', 'sort_order' => 1],
                ['title' => 'Returns', 'url' => '/page/return-policy', 'sort_order' => 2],
                ['title' => 'Track my order', 'url' => '/customer/account/orders', 'sort_order' => 3],
                ['title' => 'Support', 'url' => self::SUPPORT_PAGE, 'sort_order' => 4],
            ],
            'column_2' => [
                ['title' => 'Sign in', 'url' => '/customer/login', 'sort_order' => 1],
                ['title' => 'Orders', 'url' => '/customer/account/orders', 'sort_order' => 2],
                ['title' => 'Wishlist', 'url' => '/customer/account/wishlist', 'sort_order' => 3],
            ],
        ];
    }

    /**
     * The site-relative path of a home page photo chosen in the admin.
     */
    protected function imagePath(string $field): string
    {
        $url = $this->homepageMedia->url($field);

        return e(parse_url($url, PHP_URL_PATH) ?: $url);
    }
}
