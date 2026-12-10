<?php

namespace MSP\AdminTheme\Http\ViewComposers;

use Illuminate\View\View;
use Webkul\Product\Repositories\ProductFlatRepository;
use Webkul\Product\Repositories\ProductRepository;

/**
 * Gives the studio additions to the product form their data: the products a new one can be copied from, the
 * product it was copied from, and for a saved product its store link, copy link and last save time.
 */
class ProductFormComposer
{
    /**
     * How many recent products are offered to copy from.
     */
    public const COPY_CHOICES = 200;

    /**
     * Create the composer.
     */
    public function __construct(
        protected ProductRepository $productRepository,
        protected ProductFlatRepository $productFlatRepository
    ) {}

    /**
     * Give the view its studio data.
     */
    public function compose(View $view): void
    {
        $editing = $view->offsetExists('editing') ? $view->offsetGet('editing') : null;

        if ($editing) {
            $product = $this->productRepository->find($editing['id']);

            $view->with('studioForm', [
                'storeUrl' => $editing['status'] && $editing['url_key'] !== '' ? route('shop.product_or_category.index', $editing['url_key']) : null,
                'duplicateUrl' => route('admin.seller_workspace.add_product', ['copy' => $editing['id']]),
                'savedAt' => $product?->updated_at ? core()->formatDate($product->updated_at, 'd M Y, H:i') : null,
            ]);

            return;
        }

        $copied = $view->offsetExists('copy') && $view->offsetGet('copy') ? $this->productRepository->find((int) request()->query('copy')) : null;

        $view->with('studioForm', [
            'choices' => $this->copyChoices(),
            'copiedName' => $copied?->name,
            'copiedId' => $copied?->id,
        ]);
    }

    /**
     * The most recent simple and configurable products, newest first.
     */
    protected function copyChoices(): array
    {
        return $this->productFlatRepository->scopeQuery(fn ($query) => $query
            ->select('product_id', 'name', 'sku')
            ->where('channel', core()->getDefaultChannelCode())
            ->where('locale', core()->getDefaultLocaleCodeFromDefaultChannel())
            ->whereIn('type', ['simple', 'configurable'])
            ->whereNull('parent_id')
            ->orderByDesc('product_id')
            ->limit(self::COPY_CHOICES))
            ->all()
            ->map(fn ($row) => ['id' => (int) $row->product_id, 'label' => trim($row->name.' · '.$row->sku, ' ·')])
            ->all();
    }
}
