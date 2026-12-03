<?php

use Webkul\Product\Models\Product as ProductModel;

use function Pest\Laravel\get;

it('offers the picture editor on each product photo, saving a 1200 x 1200 square', function () {
    $product = ProductModel::factory()->simple()->create();

    $this->loginAsAdmin();

    get(route('admin.catalog.products.edit', $product->id))
        ->assertOk()
        ->assertSee('id="v-image-editor-template"', false)
        ->assertSee('v-bind:enable-editor="true"', false)
        ->assertSee('class="mp-image-edit-button', false)
        ->assertSee('size: 1200,', false)
        ->assertSee(e(trans('manpleasure.image-editor.help', ['size' => 1200])), false)
        ->assertSeeText(trans('admin::app.catalog.products.edit.images.info'));

    expect(trans('admin::app.catalog.products.edit.images.info'))->toContain('1200px X 1200px');
});

it('leaves the picture editor off the other image uploads', function () {
    $this->loginAsAdmin();

    get(route('admin.catalog.categories.create'))
        ->assertOk()
        ->assertSee('v-bind:enable-editor="false"', false)
        ->assertDontSee('id="v-image-editor-template"', false);
});
