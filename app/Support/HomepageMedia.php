<?php

namespace App\Support;

use App\Repositories\MediaAssetRepository;

/**
 * The homepage pictures are chosen from the Media Bank in the admin configuration. A picture that is not
 * chosen, or was deleted from the bank, falls back to the theme's own file.
 */
class HomepageMedia
{
    /**
     * The configuration group holding the choices.
     */
    public const CONFIG_KEY = 'general.content.manpleasure_home';

    /**
     * The Media Bank collection the theme's pictures are imported into.
     */
    public const COLLECTION = 'homepage';

    /**
     * Each picture's configuration field and the theme file it falls back to.
     */
    public const FIELDS = [
        'hero_image' => 'hero.webp',
        'promo_care_image' => 'care-banner.webp',
        'promo_couples_image' => 'couple-banner.webp',
    ];

    /**
     * Create a new instance.
     */
    public function __construct(protected MediaAssetRepository $mediaAssetRepository) {}

    /**
     * The address of a homepage picture.
     */
    public function url(string $field): string
    {
        $asset = $this->mediaAssetRepository->findImage(core()->getConfigData(self::CONFIG_KEY.'.'.$field));

        return $asset
            ? $this->mediaAssetRepository->publicPath($asset)
            : asset('themes/shop/manpleasure/'.self::FIELDS[$field]);
    }

    /**
     * The Media Bank pictures offered in the configuration dropdowns.
     */
    public function options(): array
    {
        return collect([['title' => 'manpleasure.market.media-default', 'value' => '']])
            ->merge($this->mediaAssetRepository->images()->map(fn ($asset) => [
                'title' => $asset->original_name.' (#'.$asset->id.')',
                'value' => (string) $asset->id,
            ]))
            ->all();
    }

    /**
     * The theme file a picture falls back to.
     */
    public function themeFile(string $field): string
    {
        return public_path('themes/shop/manpleasure/'.self::FIELDS[$field]);
    }
}
