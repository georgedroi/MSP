<?php

use function Pest\Laravel\get;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    core()->getCurrentChannel()->theme = 'msp';
});

it('leaves the header account icon in the normal colour for a guest', function () {
    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('class="msp-header"')
        ->toContain('href="'.route('shop.customer.session.create').'"')
        ->not->toContain('is-signed-in');
});

it('marks the header account icon once a customer is signed in', function () {
    $this->loginAsCustomer();

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)->toContain('class="msp-icon-link is-signed-in"');
});

it('paints the signed-in account icon green in the storefront stylesheet', function () {
    expect(file_get_contents(public_path('themes/shop/msp/msp.css')))
        ->toContain('.msp-icon-link.is-signed-in,.msp-icon-link.is-signed-in:hover{color:#4eba65}');
});
