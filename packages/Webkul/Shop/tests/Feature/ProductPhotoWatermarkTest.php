<?php

use App\Http\Controllers\Shop\WatermarkedImageCacheController;
use Illuminate\Support\Facades\File;
use Webkul\ImageCache\Http\Controllers\ImageCacheController;

use function Pest\Laravel\get;

beforeEach(function () {
    File::ensureDirectoryExists(storage_path('app/public/product/990001'));
    File::ensureDirectoryExists(storage_path('app/public/watermark-check'));

    image_manager()->create(1200, 1500)->fill('000000')->toPng()->save(storage_path('app/public/product/990001/photo.png'));

    File::copy(storage_path('app/public/product/990001/photo.png'), storage_path('app/public/watermark-check/photo.png'));
});

afterEach(function () {
    File::deleteDirectory(storage_path('app/public/product/990001'));
    File::deleteDirectory(storage_path('app/public/watermark-check'));
});

/**
 * The brightest red value in the middle band of the served image, where the watermark goes.
 */
function watermarkBandBrightness(string $content): int
{
    $image = image_manager()->read($content);

    $brightest = 0;

    for ($x = (int) ($image->width() * 0.1); $x < (int) ($image->width() * 0.9); $x += 2) {
        for ($y = (int) ($image->height() * 0.45); $y < (int) ($image->height() * 0.55); $y += 2) {
            $brightest = max($brightest, $image->pickColor($x, $y)->red()->value());
        }
    }

    return $brightest;
}

it('serves the watermarking image cache in place of the core one', function () {
    expect(app(ImageCacheController::class))
        ->toBeInstanceOf(WatermarkedImageCacheController::class);
});

it('stamps the store address on a product photo at every size, as the original and as a download', function (string $template) {
    $response = get('cache/'.$template.'/product/990001/photo.png')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');

    expect(watermarkBandBrightness($response->getContent()))->toBeGreaterThan(40);
})->with(['small', 'medium', 'large', 'original', 'download']);

it('leaves images that are not product photos untouched', function () {
    $response = get('cache/original/watermark-check/photo.png')->assertOk();

    expect($response->getContent())->toBe(File::get(storage_path('app/public/watermark-check/photo.png')))
        ->and(watermarkBandBrightness($response->getContent()))->toBe(0);
});
