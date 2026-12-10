<?php

namespace MSP\AdminTheme\Http\Controllers;

use App\Repositories\CustomerOrderStatsRepository;
use App\Repositories\OrderQueueRepository;
use App\Support\AdminMenu;
use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use Webkul\Customer\Repositories\CustomerGroupRepository;
use Webkul\Customer\Repositories\CustomerRepository;

/**
 * The studio edit-customer page: contact, group, active switch, addresses, staff notes and the customer's orders at a
 * glance. Saving uses the existing customer update and note routes, so their validation and events still apply.
 */
class CustomerEditController extends Controller
{
    /**
     * Most staff notes shown.
     */
    public const NOTES = 5;

    /**
     * Create the controller.
     */
    public function __construct(
        protected CustomerRepository $customerRepository,
        protected CustomerGroupRepository $customerGroupRepository,
        protected CustomerOrderStatsRepository $customerOrderStatsRepository,
        protected OrderQueueRepository $orderQueueRepository,
        protected AdminMenu $adminMenu
    ) {}

    /**
     * Show the edit page for one customer.
     */
    public function edit(int $id): View
    {
        abort_unless(AdminThemeServiceProvider::studio(), 404);

        $customer = $this->customerRepository->with(['group', 'addresses', 'notes'])->findOrFail($id);

        return view('manpleasure-admin::seller-workspace.page', [
            'page' => 'customers',
            'pageView' => 'customer-edit',
            'overviewUrl' => $this->adminMenu->overviewUrl(),
            'queues' => $this->orderQueueRepository->queueCounts(),
            'admin' => auth()->guard('admin')->user(),
            'customerEdit' => [
                'customer' => $customer,
                'groups' => $this->customerGroupRepository->findWhere([['code', '<>', 'guest']]),
                'stats' => $this->customerOrderStatsRepository->forCustomers([$customer->id])->get($customer->id),
                'notes' => $customer->notes->sortByDesc('id')->take(self::NOTES)->values(),
                'can' => [
                    'edit' => bouncer()->hasPermission('customers.customers.edit'),
                    'note' => bouncer()->hasPermission('customers.note'),
                    'orders' => bouncer()->hasPermission('sales.workspace'),
                    'voucher' => bouncer()->hasPermission('marketing.promotions.cart_rules.create'),
                ],
            ],
        ]);
    }
}
