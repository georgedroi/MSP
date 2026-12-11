<?php

namespace App\Listeners;

use App\Repositories\ProductPriceHistoryRepository;
use Webkul\Product\Repositories\ProductRepository;

/**
 * Records price history around every admin product save: takes the pricing fields of the product and its variants
 * before the save, compares them after it and keeps a new price point for each one whose pricing changed. Bound as a
 * singleton so the before and after halves share their snapshots.
 */
class RecordProductPriceHistory
{
    /**
     * Snapshots taken before a save, keyed by the saved product's id.
     *
     * @var array<int, array<int, array<string, ?string>>>
     */
    protected array $pending = [];

    /**
     * Create the listener.
     */
    public function __construct(
        protected ProductPriceHistoryRepository $productPriceHistoryRepository,
        protected ProductRepository $productRepository
    ) {}

    /**
     * Take the pricing fields as they are before a product is saved.
     */
    public function before(mixed $id): void
    {
        $id = (int) $id;

        $this->pending[$id] = $this->productPriceHistoryRepository->snapshot($this->family($id));
    }

    /**
     * Record what a save changed. A save with no snapshot before it, such as stock moving with an invoice, is skipped.
     */
    public function after(mixed $product): void
    {
        $id = (int) (is_object($product) ? $product->id : $product);

        if (! array_key_exists($id, $this->pending)) {
            return;
        }

        $before = $this->pending[$id];

        unset($this->pending[$id]);

        $this->write($before, $id);
    }

    /**
     * Record the pricing a new or copied product starts with.
     */
    public function created(mixed $product): void
    {
        $this->write([], (int) (is_object($product) ? $product->id : $product));
    }

    /**
     * Compare a snapshot with the pricing now and keep a price point for each product that changed.
     *
     * @param  array<int, array<string, ?string>>  $before
     */
    protected function write(array $before, int $id): void
    {
        $this->productPriceHistoryRepository->record(
            $before,
            $this->productPriceHistoryRepository->snapshot($this->family($id)),
            auth()->guard('admin')->id(),
            request()->route()?->getName()
        );
    }

    /**
     * The product and its variants.
     *
     * @return array<int, int>
     */
    protected function family(int $id): array
    {
        return array_values(array_unique([
            $id,
            ...$this->productRepository->findWhere(['parent_id' => $id])->pluck('id')->map(fn ($variant) => (int) $variant)->all(),
        ]));
    }
}
