<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Repositories\ProductSuggestionRepository;
use App\Repositories\ProductViewRepository;
use App\Support\ProductSuggestions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Answers the storefront's suggestion rows and counts product views. The viewed products arrive in the request body,
 * so they are not written to the web server's access log, and are not stored.
 */
class BrowsingController extends Controller
{
    /**
     * Create the controller.
     */
    public function __construct(
        protected ProductSuggestions $productSuggestions,
        protected ProductSuggestionRepository $productSuggestionRepository,
        protected ProductViewRepository $productViewRepository
    ) {}

    /**
     * On a product page, what goes with the product; elsewhere, what goes with the viewed products. Both come with the
     * viewed products themselves. While the switch is off the viewed products are ignored.
     */
    public function suggestions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product' => ['nullable', 'integer', 'min:1'],
            'viewed' => ['nullable', 'array', 'max:'.ProductSuggestions::HISTORY_LIMIT],
            'viewed.*' => ['integer', 'min:1', 'distinct'],
        ]);

        $viewed = $this->productSuggestions->historyEnabled() ? array_map('intval', array_values($data['viewed'] ?? [])) : [];
        $product = isset($data['product']) ? $this->productSuggestionRepository->visible([(int) $data['product']])->first() : null;

        abort_if(isset($data['product']) && ! $product, 404);

        return response()->json([
            'suggested' => $product ? $this->productSuggestions->forProduct($product, $viewed) : $this->productSuggestions->forVisitor($viewed),
            'viewed' => $this->productSuggestions->viewed($viewed, $product?->id),
        ]);
    }

    /**
     * Count one view of a product, unless the switch is off or the visitor is signed in to the admin.
     */
    public function view(int $productId): Response
    {
        abort_unless($this->productSuggestions->historyEnabled() && $this->productSuggestionRepository->visible([$productId])->isNotEmpty(), 404);

        if (! auth()->guard('admin')->check()) {
            $this->productViewRepository->record($productId);
        }

        return response()->noContent();
    }
}
