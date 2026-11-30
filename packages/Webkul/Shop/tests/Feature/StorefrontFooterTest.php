<?php

use Webkul\Core\Repositories\CoreConfigRepository;

use function Pest\Laravel\get;

it('shows no newsletter sign-up in the storefront footer, even with the newsletter setting on', function () {
    config(['responsecache.enabled' => false]);

    core()->getCurrentChannel()->theme = 'manpleasure';

    app(CoreConfigRepository::class)->create([
        'channel' => core()->getCurrentChannelCode(),
        'locale' => 'en',
        'customer' => ['settings' => ['newsletter' => ['subscription' => '1']]],
    ]);

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('class="mp-footer')
        ->not->toContain(route('shop.subscription.store'))
        ->not->toContain(trans('shop::app.components.layouts.footer.newsletter-text'))
        ->not->toContain('toolname="subscribe_to_newsletter"');
});
