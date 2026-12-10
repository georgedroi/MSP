<?php

namespace MSP\AdminTheme\Http\ViewComposers;

use App\Repositories\CustomerOrderStatsRepository;
use Illuminate\View\View;
use Webkul\Customer\Repositories\CustomerGroupRepository;
use Webkul\Product\Repositories\ProductReviewRepository;

/**
 * Gives the studio customer list its group chips, each buyer's order count, spend and last order, the guest buyers
 * when the Guest orders chip is picked, and the reviews waiting for approval.
 */
class CustomersComposer
{
    /**
     * Guest buyers per page.
     */
    public const PER_PAGE = 20;

    /**
     * Reviews shown at most in the approval panel.
     */
    public const REVIEWS = 5;

    /**
     * Create the composer.
     */
    public function __construct(
        protected CustomerOrderStatsRepository $customerOrderStatsRepository,
        protected CustomerGroupRepository $customerGroupRepository,
        protected ProductReviewRepository $productReviewRepository
    ) {}

    /**
     * Give the view its studio data.
     */
    public function compose(View $view): void
    {
        $group = (string) request()->query('group', '');
        $search = $view->offsetGet('search');
        $guests = $group === 'guest' ? $this->customerOrderStatsRepository->guests($search, self::PER_PAGE) : null;

        $groups = $this->customerGroupRepository->all()
            ->filter(fn ($item) => $item->code !== 'guest')
            ->map(fn ($item) => ['code' => $item->code, 'name' => $item->name])
            ->values()
            ->all();

        $showReviews = bouncer()->hasPermission('customers.reviews');

        $view->with('studioCustomers', [
            'group' => $group,
            'groups' => $groups,
            'guests' => $guests,
            'guestCount' => $this->customerOrderStatsRepository->guestCount(),
            'stats' => $guests ? collect() : $this->customerOrderStatsRepository->forCustomers($view->offsetGet('rows')->pluck('id')->all()),
            'reviews' => $showReviews ? $this->productReviewRepository->resetScope()->with('product')->scopeQuery(fn ($query) => $query->where('status', 'pending')->orderBy('id')->limit(self::REVIEWS))->all() : collect(),
            'reviewCount' => $showReviews ? $this->productReviewRepository->resetScope()->count(['status' => 'pending']) : 0,
            'can' => [
                'view' => bouncer()->hasPermission('customers.customers'),
                'reviews' => $showReviews,
                'approve' => bouncer()->hasPermission('customers.reviews.edit'),
                'orders' => bouncer()->hasPermission('sales.workspace'),
            ],
        ]);
    }
}
