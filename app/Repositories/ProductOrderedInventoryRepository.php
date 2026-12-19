<?php

namespace App\Repositories;

use Webkul\Core\Eloquent\Repository;
use Webkul\Product\Contracts\ProductOrderedInventory;

/**
 * The stock each channel holds back for orders that are placed but not shipped yet.
 */
class ProductOrderedInventoryRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return ProductOrderedInventory::class;
    }

    /**
     * Hold back the quantity again for a product in a channel, where the channel already holds stock back for it.
     */
    public function holdBack(int $productId, int $channelId, float $qty): void
    {
        $inventory = $this->model->newQuery()
            ->where('product_id', $productId)
            ->where('channel_id', $channelId)
            ->first();

        $inventory?->update(['qty' => $inventory->qty + $qty]);
    }
}
