<?php

namespace App\Http\Controllers\Shop;

use Illuminate\Http\Response;
use Intervention\Image\Typography\FontFactory;
use Throwable;
use Webkul\ImageCache\Http\Controllers\ImageCacheController;

/**
 * Serves stored images like the core image cache, stamping every product photo, at every size and as
 * the original or a download, with the store's address in its bottom-right corner.
 */
class WatermarkedImageCacheController extends ImageCacheController
{
    /**
     * The text stamped on product photos.
     */
    public const TEXT = 'mansecretpleasure.com';

    /**
     * The folder product photos are stored under.
     */
    public const PRODUCT_FOLDER = 'product/';

    /**
     * The requested file, kept so the response can tell whether it is a product photo.
     */
    protected string $filename = '';

    /**
     * Get the HTTP response for the requested image.
     */
    public function getResponse(string $template, string $filename): Response
    {
        $this->filename = $filename;

        return parent::getResponse($template, $filename);
    }

    /**
     * Build the HTTP response, stamping the image first when it is a product photo.
     */
    protected function buildResponse(string $content): Response
    {
        if ($this->stamps()) {
            $content = $this->stamp($content);
        }

        return parent::buildResponse($content);
    }

    /**
     * Whether the requested image is a product photo that gets the watermark.
     */
    protected function stamps(): bool
    {
        return $this->template !== 'logo'
            && str_starts_with(ltrim($this->filename, '/'), self::PRODUCT_FOLDER);
    }

    /**
     * Draw the store's address on the image, scaled to its width, and return the encoded result; the
     * image is returned untouched when it cannot be read.
     */
    protected function stamp(string $content): string
    {
        try {
            $image = image_manager()->read($content);

            $size = max(10, (int) round($image->width() * 0.045));

            $margin = max(4, (int) round($size * 0.6));

            $shadow = max(1, (int) round($size / 18));

            $x = $image->width() - $margin;

            $y = $image->height() - $margin;

            $image->text(self::TEXT, $x + $shadow, $y + $shadow, $this->font($size, 'rgba(0, 0, 0, 0.35)'));

            $image->text(self::TEXT, $x, $y, $this->font($size, 'rgba(255, 255, 255, 0.65)'));

            return (string) $image->encodeByMediaType();
        } catch (Throwable $exception) {
            report($exception);

            return $content;
        }
    }

    /**
     * The watermark font at the given size and colour, anchored by its bottom-right corner.
     */
    protected function font(int $size, string $color): callable
    {
        return function (FontFactory $font) use ($size, $color) {
            $font->file(public_path('fonts/Hind-Bold.ttf'));
            $font->size($size);
            $font->color($color);
            $font->align('right');
            $font->valign('bottom');
        };
    }
}
