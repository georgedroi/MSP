<?php

use App\Models\MediaAsset;
use App\Repositories\NavigationMenuRepository;
use App\Support\HomepageMedia;
use Illuminate\Support\Facades\Storage;
use Webkul\Category\Models\Category;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Customer\Models\Customer;

use function Pest\Laravel\artisan;
use function Pest\Laravel\get;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    Storage::fake('public');

    core()->getCurrentChannel()->theme = 'manpleasure';
});

function homepageCategory(): Category
{
    return Category::factory()->create([
        'parent_id' => core()->getCurrentChannel()->root_category_id,
        'en' => ['name' => 'Night Kit', 'slug' => 'night-kit', 'description' => 'Night Kit'],
    ]);
}

function chooseHomepagePicture(string $field, string $value): void
{
    app(CoreConfigRepository::class)->create([
        'channel' => core()->getCurrentChannelCode(),
        'locale' => 'en',
        'general' => ['content' => ['manpleasure_home' => [$field => $value]]],
    ]);
}

it('lays the homepage out as categories, banner, account card, feed and about text', function () {
    homepageCategory();

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)->toContain('class="mp-market-categories"')
        ->toContain('class="mp-market-center"')
        ->toContain('class="mp-market-account"')
        ->toContain('<v-home-feed')
        ->toContain(trans('manpleasure.market.about-title'))
        ->toContain(route('shop.customer.session.index'))
        ->toContain(route('shop.customers.register.index'));
});

it('uses the theme pictures until Media Bank pictures are chosen', function () {
    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)->toContain(asset('themes/shop/manpleasure/hero.webp'))
        ->toContain(asset('themes/shop/manpleasure/care-banner.webp'))
        ->toContain(asset('themes/shop/manpleasure/couple-banner.webp'));
});

it('keeps the homepage pictures in the Media Bank and shows them from there', function () {
    artisan('manpleasure:import-homepage-media')->assertSuccessful();

    $assets = MediaAsset::query()->where('collection', HomepageMedia::COLLECTION)->get();

    expect($assets)->toHaveCount(3);

    foreach ($assets as $asset) {
        Storage::disk('public')->assertExists($asset->path);
    }

    artisan('manpleasure:import-homepage-media')->assertSuccessful();

    expect(MediaAsset::query()->count())->toBe(3);

    $hero = MediaAsset::query()->where('original_name', 'hero.webp')->firstOrFail();

    get(route('shop.home.index'))->assertOk()
        ->assertSee('/storage/'.$hero->path, false)
        ->assertDontSee(asset('themes/shop/manpleasure/hero.webp'), false);
});

it('falls back to the theme picture when the chosen picture was deleted or is not a picture', function () {
    chooseHomepagePicture('hero_image', '999999');

    get(route('shop.home.index'))->assertOk()->assertSee(asset('themes/shop/manpleasure/hero.webp'), false);

    $video = MediaAsset::query()->create([
        'disk' => 'public', 'path' => 'media-library/clip.mp4', 'original_name' => 'clip.mp4',
        'mime_type' => 'video/mp4', 'size' => 10, 'checksum' => str_repeat('a', 64), 'collection' => 'library',
    ]);

    chooseHomepagePicture('hero_image', (string) $video->id);

    get(route('shop.home.index'))->assertOk()
        ->assertSee(asset('themes/shop/manpleasure/hero.webp'), false)
        ->assertDontSee('clip.mp4', false);
});

it('offers only Media Bank pictures in the homepage picture dropdown', function () {
    MediaAsset::query()->create([
        'disk' => 'public', 'path' => 'media-library/banner.webp', 'original_name' => 'banner.webp',
        'mime_type' => 'image/webp', 'size' => 10, 'checksum' => str_repeat('b', 64), 'collection' => 'library',
    ]);

    MediaAsset::query()->create([
        'disk' => 'public', 'path' => 'media-library/clip.mp4', 'original_name' => 'clip.mp4',
        'mime_type' => 'video/mp4', 'size' => 10, 'checksum' => str_repeat('c', 64), 'collection' => 'library',
    ]);

    $titles = collect(app(HomepageMedia::class)->options())->pluck('title');

    expect($titles->first())->toBe('manpleasure.market.media-default')
        ->and($titles->contains(fn ($title) => str_starts_with($title, 'banner.webp')))->toBeTrue()
        ->and($titles->contains(fn ($title) => str_starts_with($title, 'clip.mp4')))->toBeFalse();
});

it('greets a signed-in customer without letting their name run as a Vue template', function () {
    homepageCategory();

    $customer = Customer::factory()->create(['first_name' => '{{ 7*7 }}']);

    $this->actingAs($customer, 'customer');

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)->toContain(e(trans('manpleasure.market.hello', ['name' => '{{ 7*7 }}'])))
        ->and($html)->toMatch('/<aside class="mp-market-account"[^>]*v-pre/')
        ->and($html)->toMatch('/<div class="mp-side-rail" v-pre>\s*<nav class="mp-market-categories"/');
});

it('shows the main menu down the side with each category sub-menu folded', function () {
    $parent = homepageCategory();

    Category::factory()->create([
        'parent_id' => $parent->id,
        'en' => ['name' => 'Night Kit Minis', 'slug' => 'night-kit-minis', 'description' => 'Night Kit Minis'],
    ]);

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)->toContain('<ul class="mp-side-menu">')
        ->toContain('<span class="mp-side-label">'.trans('manpleasure.home').'</span>')
        ->not->toContain('<span class="mp-side-label">'.trans('manpleasure.blog').'</span>')
        ->toContain(e(trans('manpleasure.market.toggle-menu', ['name' => 'Night Kit'])))
        ->toMatch('/<ul class="mp-side-submenu" id="mp-side-menu-\d+"\s+hidden\s*>\s*<li>\s*<a href="[^"]*"[^>]*>Night Kit Minis<\/a>/')
        ->not->toContain('mp-side-menu-spacer')
        ->toContain('<div class="mp-navigation mp-navigation-spacer">'.trans('manpleasure.header-spacer').'</div>')
        ->not->toContain('<v-desktop-category')
        ->not->toContain('mp-market-flyout');
});

it('opens and closes each side menu sub-menu on its own, leaving the others open', function () {
    homepageCategory();

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)->toContain("toggle.setAttribute('aria-expanded', String(open));")
        ->toContain("document.getElementById(toggle.getAttribute('aria-controls')).hidden = ! open;")
        ->not->toContain("querySelectorAll('.mp-side-menu-toggle')");
});

it('puts the side menu in its own fixed rail between the header and the page, placed below the sticky header', function () {
    homepageCategory();

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)->toMatch('/<div class="mp-side-rail" v-pre>\s*<nav class="mp-market-categories"/')
        ->and(strpos($html, '<header'))->toBeLessThan(strpos($html, 'class="mp-side-rail"'))
        ->and(strpos($html, 'class="mp-side-rail"'))->toBeLessThan(strpos($html, 'id="main"'))
        ->and(substr_count($html, 'class="mp-side-rail"'))->toBe(1)
        ->and($html)->toContain("document.documentElement.style.setProperty('--mp-side-top', top + 'px');")
        ->and($html)->toContain('const height = Math.max(0, window.innerHeight - top);');
});

it('gives the shop-by-channel section a template id that its component can find', function () {
    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)->toContain('id="v-home-channels-template"')
        ->toContain("template: '#v-home-channels-template'")
        ->not->toContain('v-home-channels-template\\"');
});

it('uses the saved main menu in the side menu, renamed, in order and without hidden items', function () {
    $category = homepageCategory();

    app(NavigationMenuRepository::class)->saveMenuText(
        core()->getCurrentChannelCode(),
        'en',
        "Sale | /search?sale=1\nNight Gear #{$category->id}\nGone (hidden) | /gone"
    );

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)->toMatch('/<ul class="mp-side-menu">.*?>Sale<\/span>.*?>Night Gear<\/span>/s')
        ->not->toContain('>Gone</span>')
        ->not->toContain('<span class="mp-side-label">'.trans('manpleasure.blog').'</span>');
});

it('shows the MAN SECRET PLEASURE copyright in the footer', function () {
    get(route('shop.home.index'))->assertOk()
        ->assertSee('MAN SECRET PLEASURE. All rights reserved.', false)
        ->assertDontSee('Webkul Software (Registered in India)', false);
});
