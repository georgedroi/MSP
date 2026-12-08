<?php

use Webkul\Theme\Enums\SectionTypeEnum;

return [
    'theme' => [
        'name' => 'MSP',
        'assets_path' => 'public/themes/shop/msp',
        'views_path' => 'packages/MSP/StorefrontTheme/src/Resources/views',
        'parent' => 'manpleasure',
        'vite' => [
            'hot_file' => 'shop-default-vite.hot',
            'build_directory' => 'themes/shop/default/build',
            'package_assets_directory' => 'src/Resources/assets',
        ],
        'customize' => [
            'sections' => [
                SectionTypeEnum::IMAGE_CAROUSEL,
                SectionTypeEnum::PRODUCT_CAROUSEL,
                SectionTypeEnum::CATEGORY_CAROUSEL,
                SectionTypeEnum::FOOTER_LINKS,
                SectionTypeEnum::STATIC_CONTENT,
                SectionTypeEnum::SERVICES_CONTENT,
            ],
        ],
    ],
];
