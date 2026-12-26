<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\OrderQueueRepository;
use App\Repositories\ProductViewRepository;
use App\Support\AdminMenu;
use App\Support\ProductSuggestions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The Seller Workspace Product views page: how often each product page is opened next to what was ordered.
 */
class ProductViewController extends Controller
{
    /**
     * Periods the page offers, in days; the first is the default.
     */
    public const PERIODS = [30, 7, 90];

    /**
     * Products listed per page.
     */
    public const PER_PAGE = 50;

    /**
     * Create a controller instance.
     */
    public function __construct(
        protected ProductViewRepository $productViewRepository,
        protected ProductSuggestions $productSuggestions,
        protected AdminMenu $adminMenu,
        protected OrderQueueRepository $orderQueueRepository
    ) {}

    /**
     * List the viewed products of a period, or only the ones nobody ordered in it.
     */
    public function index(Request $request): View
    {
        $data = $request->validate([
            'days' => ['nullable', 'integer', Rule::in(self::PERIODS)],
            'show' => ['nullable', Rule::in(['not_ordered'])],
        ]);

        $days = (int) ($data['days'] ?? self::PERIODS[0]);
        $notOrdered = isset($data['show']);

        return view('manpleasure-admin::seller-workspace.page', [
            'page' => 'product_views',
            'rows' => $this->productViewRepository->report($days, $notOrdered, self::PER_PAGE),
            'periods' => self::PERIODS,
            'days' => $days,
            'notOrdered' => $notOrdered,
            'counting' => $this->productSuggestions->historyEnabled(),
            'overviewUrl' => $this->adminMenu->overviewUrl(),
            'queues' => $this->orderQueueRepository->queueCounts(),
            'admin' => auth()->guard('admin')->user(),
        ]);
    }
}
