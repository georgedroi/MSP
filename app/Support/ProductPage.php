<?php

namespace App\Support;

use Webkul\Product\Contracts\Product;

/**
 * The data behind the product detail page's buy panel and its information sections: the badges beside the
 * name, the delivery and returns notes set in the admin configuration (Configure > General > Content >
 * Product page) and the review summary.
 */
class ProductPage
{
    /**
     * The configuration field holding the delivery line shown in the buy panel.
     */
    public const DELIVERY_NOTE = 'general.content.manpleasure_product.delivery_note';

    /**
     * The configuration field holding the dispatch time line shown under the delivery line.
     */
    public const DISPATCH_NOTE = 'general.content.manpleasure_product.dispatch_note';

    /**
     * The configuration field holding the delivery and returns section, one paragraph per line.
     */
    public const AFTER_SALES = 'general.content.manpleasure_product.after_sales';

    /**
     * The most specification highlights shown above the full specification list.
     */
    public const MAX_HIGHLIGHTS = 3;

    /**
     * The badges for the product: on sale when its price is discounted, then New and Featured as set on the
     * product in the admin panel.
     *
     * @return array<int, array{key: string, label: string}>
     */
    public function badges(Product $product): array
    {
        $badges = [];

        if ($product->getTypeInstance()->haveDiscount()) {
            $badges[] = ['key' => 'sale', 'label' => trans('manpleasure.product-page.badge-sale')];
        }

        if ($product->new) {
            $badges[] = ['key' => 'new', 'label' => trans('manpleasure.product-page.badge-new')];
        }

        if ($product->featured) {
            $badges[] = ['key' => 'featured', 'label' => trans('manpleasure.product-page.badge-featured')];
        }

        return $badges;
    }

    /**
     * Whether the product has related or up-sell products set in its admin page, so the Recommended section
     * has something to show.
     */
    public function hasRecommendations(Product $product): bool
    {
        return $product->related_products()->exists() || $product->up_sells()->exists();
    }

    /**
     * The delivery line, or the default one when the admin configuration leaves it empty.
     */
    public function deliveryNote(): string
    {
        return $this->text(self::DELIVERY_NOTE) ?: trans('manpleasure.product-page.delivery-default');
    }

    /**
     * The dispatch time line, or the default one when the admin configuration leaves it empty.
     */
    public function dispatchNote(): string
    {
        return $this->text(self::DISPATCH_NOTE) ?: trans('manpleasure.product-page.dispatch-default');
    }

    /**
     * The delivery and returns paragraphs, one per configured line, or the defaults when none are configured.
     *
     * @return array<int, string>
     */
    public function afterSales(): array
    {
        return $this->lines(self::AFTER_SALES) ?: [
            trans('manpleasure.product-page.after-sales-delivery'),
            trans('manpleasure.product-page.after-sales-hygiene'),
            trans('manpleasure.product-page.after-sales-faulty'),
        ];
    }

    /**
     * The first few specifications with a plain text value, shown as highlight cards.
     *
     * @param  iterable<int, array{label: string, value: mixed, type: string}>  $attributes
     * @return array<int, array{label: string, value: string}>
     */
    public function highlights(iterable $attributes): array
    {
        return collect($attributes)
            ->filter(fn ($attribute) => ! in_array($attribute['type'], ['file', 'image'], true)
                && is_scalar($attribute['value'])
                && trim((string) $attribute['value']) !== '')
            ->take(self::MAX_HIGHLIGHTS)
            ->map(fn ($attribute) => ['label' => (string) $attribute['label'], 'value' => (string) $attribute['value']])
            ->values()
            ->all();
    }

    /**
     * The share of reviews rated four or five stars.
     *
     * @param  array<int, int|float>  $percentageRatings
     */
    public function recommendPercent(array $percentageRatings): int
    {
        return (int) min(100, round(($percentageRatings[5] ?? 0) + ($percentageRatings[4] ?? 0)));
    }

    /**
     * A trimmed configuration text value.
     */
    protected function text(string $field): string
    {
        return trim((string) core()->getConfigData($field));
    }

    /**
     * The non-empty lines of a configuration text area.
     *
     * @return array<int, string>
     */
    protected function lines(string $field): array
    {
        return collect(preg_split('/\R/', $this->text($field)))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }
}
