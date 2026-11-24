<?php

use App\Models\MediaAsset;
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
        ->and($html)->toMatch('/<nav class="mp-market-categories"[^>]*v-pre/');
});

it('shows the MAN SECRET PLEASURE copyright in the footer', function () {
    get(route('shop.home.index'))->assertOk()
        ->assertSee('MAN SECRET PLEASURE. All rights reserved.', false)
        ->assertDontSee('Webkul Software (Registered in India)', false);
});
