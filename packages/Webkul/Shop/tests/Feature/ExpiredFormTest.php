<?php

use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\from;
use function Pest\Laravel\postJson;

beforeEach(function () {
    Route::post('_test/expired-form', fn () => throw new TokenMismatchException)->middleware('web');
});

it('sends a form with an expired security token back to its page with a message instead of a 419 page', function () {
    from(route('shop.customer.session.index'))
        ->post('_test/expired-form', ['email' => 'qa.expired@example.test', 'password' => 'secret123'])
        ->assertRedirect(route('shop.customer.session.index'))
        ->assertSessionHas('warning', trans('manpleasure.session-expired'))
        ->assertSessionHasInput('email', 'qa.expired@example.test')
        ->assertSessionMissing('_old_input.password');
});

it('keeps the 419 status for requests that expect JSON', function () {
    postJson('_test/expired-form')->assertStatus(419);
});
