<?php

use Webkul\Category\Models\Category;
use Webkul\Marketing\Models\URLRewrite;

use function Pest\Laravel\get;

beforeEach(function () {
    config(['responsecache.enabled' => true]);

    $this->category = Category::factory()->create(['parent_id' => core()->getCurrentChannel()->root_category_id, 'status' => 1]);

    $this->slug = 'loop-check-'.$this->category->id;

    $this->category->translateOrNew(app()->getLocale())->fill([
        'name' => 'Loop Check',
        'slug' => $this->slug,
    ]);

    $this->category->save();
});

it('opens a category whose old address differs only in letter case', function () {
    URLRewrite::query()->create([
        'entity_type' => 'category',
        'request_path' => ucfirst($this->slug),
        'target_path' => $this->slug,
        'locale' => app()->getLocale(),
        'redirect_type' => 301,
    ]);

    get('/'.$this->slug)->assertOk();
});

it('ignores a rewrite that points at its own address', function () {
    URLRewrite::query()->create([
        'entity_type' => 'product',
        'request_path' => 'self-loop-'.$this->category->id,
        'target_path' => 'self-loop-'.$this->category->id,
        'locale' => app()->getLocale(),
        'redirect_type' => 301,
    ]);

    get('/self-loop-'.$this->category->id)->assertNotFound();
});

it('still follows a real category rewrite', function () {
    URLRewrite::query()->create([
        'entity_type' => 'category',
        'request_path' => 'old-loop-'.$this->category->id,
        'target_path' => $this->slug,
        'locale' => app()->getLocale(),
        'redirect_type' => 301,
    ]);

    get('/old-loop-'.$this->category->id)->assertRedirect($this->slug)->assertStatus(301);
});
