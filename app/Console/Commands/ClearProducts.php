<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Product\Repositories\ProductReviewRepository;
use Webkul\RMA\Repositories\RMAItemRepository;

/**
 * Launch cleanup: delete every product, every product review and every open cart, and keep categories,
 * families, attributes, orders, customers, the Media Bank and all configuration. Without --force it only
 * reports what would be deleted. Products go through the repository with the admin's delete events, so
 * search indexes, page caches and each product's stored pictures are cleaned the same way as in the admin.
 */
class ClearProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'manpleasure:clear-products {--force : Delete instead of only reporting}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete all products, product reviews and open carts, keeping configuration';

    /**
     * Execute the console command.
     */
    public function handle(
        ProductRepository $productRepository,
        ProductReviewRepository $productReviewRepository,
        CartRepository $cartRepository,
        RMAItemRepository $rmaItemRepository
    ): int {
        $productIds = $productRepository->skipCache()
            ->scopeQuery(fn ($query) => $query->orderByRaw('parent_id IS NULL')->orderByDesc('id'))
            ->all(['id'])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $reviewIds = $productReviewRepository->skipCache()->pluck('id')->map(fn ($id) => (int) $id)->all();

        $openCarts = $cartRepository->skipCache()->count(['is_active' => 1]);

        $returnItems = $rmaItemRepository->skipCache()
            ->scopeQuery(fn ($query) => $query->whereNotNull('variant_id'))
            ->count();

        $this->table(['What', 'Rows'], [
            ['Products (including variants)', count($productIds)],
            ['Product reviews', count($reviewIds)],
            ['Open carts', $openCarts],
        ]);

        if ($returnItems > 0) {
            $this->error("{$returnItems} return (RMA) item(s) point at products, and the database refuses to delete those products. Nothing was deleted.");

            return self::FAILURE;
        }

        if (! $this->option('force')) {
            $this->warn('Nothing was deleted. Run again with --force to delete the rows above.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($productIds, $productReviewRepository, $cartRepository, $productRepository) {
            $productReviewRepository->deleteWhere([['id', '>', 0]]);

            $cartRepository->deleteWhere(['is_active' => 1]);

            foreach ($productIds as $productId) {
                Event::dispatch('catalog.product.delete.before', $productId);

                if (! $productRepository->delete($productId)) {
                    throw new RuntimeException("Product {$productId} could not be deleted.");
                }

                Event::dispatch('catalog.product.delete.after', $productId);
            }
        });

        foreach ($reviewIds as $reviewId) {
            Storage::deleteDirectory('review/'.$reviewId);
        }

        $this->info('Deleted '.count($productIds).' products, '.count($reviewIds).' reviews and '.$openCarts.' open carts.');

        return self::SUCCESS;
    }
}
