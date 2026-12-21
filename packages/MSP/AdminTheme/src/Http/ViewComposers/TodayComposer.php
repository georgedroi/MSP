<?php

namespace MSP\AdminTheme\Http\ViewComposers;

use App\Repositories\OrderQueueRepository;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use MSP\AdminTheme\Repositories\TodayFiguresRepository;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\RMA\Enums\DefaultRMAStatusEnum;
use Webkul\RMA\Repositories\RMARepository;

/**
 * Adds the studio Today page's data to the workspace Overview view: the greeting, the Needs your attention cards
 * the admin may open, paid sales for today, 7 days or 30 days, and the quick buttons their role allows.
 */
class TodayComposer
{
    /**
     * Sales periods: key and the number of days before today it starts.
     */
    public const RANGES = ['today' => 0, '7d' => 6, '30d' => 29];

    /**
     * Create the composer.
     */
    public function __construct(
        protected TodayFiguresRepository $todayFiguresRepository,
        protected CustomerRepository $customerRepository,
        protected RMARepository $rmaRepository,
        protected OrderQueueRepository $orderQueueRepository
    ) {}

    /**
     * Give the view its Today data.
     */
    public function compose(View $view): void
    {
        $data = $view->getData();
        $range = array_key_exists((string) request('range'), self::RANGES) ? (string) request('range') : 'today';

        $view->with('today', [
            'greeting' => $this->greeting(),
            'date' => now()->translatedFormat('l, j F Y'),
            'tasks' => $this->tasks($data),
            'range' => $range,
            'sales' => bouncer()->hasPermission('dashboard') ? $this->sales($range) : null,
            'addProduct' => bouncer()->hasPermission('catalog.product_entry') ? route('admin.seller_workspace.add_product') : null,
            'newVoucher' => bouncer()->hasPermission('marketing.promotions.cart_rules.create') ? route('admin.marketing.promotions.cart_rules.create') : null,
        ]);
    }

    /**
     * Morning, afternoon or evening in the store's time zone.
     */
    protected function greeting(): string
    {
        $hour = (int) now()->format('G');

        return $hour < 12 ? 'morning' : ($hour < 18 ? 'afternoon' : 'evening');
    }

    /**
     * The attention cards the admin may open, in design order, each with its count, link and tone. The unpaid card also
     * counts its orders by age.
     *
     * @return array<int, array{key: string, count: int, url: string, urgent: bool, ages?: array<string, array{count: int, url: ?string}>}>
     */
    protected function tasks(array $data): array
    {
        $queues = $data['queues'] ?? [];
        $orderRoute = $data['orderRoute'] ?? null;
        $tiles = collect($data['attention'] ?? [])->keyBy('key');
        $tasks = [];

        if ($url = $this->firstAllowed([], $orderRoute, 'awaiting_payment')) {
            $tasks[] = ['key' => 'unpaid', 'count' => (int) ($queues['awaiting_payment'] ?? 0), 'url' => $url, 'urgent' => false, 'ages' => $this->unpaidAges($orderRoute)];
        }

        if ($url = $this->firstAllowed([['sales.tng_payments', 'admin.seller_workspace.tng_payments', []]], $orderRoute, 'to_verify')) {
            $tasks[] = ['key' => 'verify', 'count' => (int) ($queues['to_verify'] ?? 0), 'url' => $url, 'urgent' => true];
        }

        if ($tiles->has('to-ship')) {
            $tasks[] = ['key' => 'ship', 'count' => (int) $tiles['to-ship']['count'], 'url' => $tiles['to-ship']['url'], 'urgent' => true];
        }

        if ($tiles->has('stock')) {
            $tasks[] = ['key' => 'stock', 'count' => (int) $tiles['stock']['count'], 'url' => $tiles['stock']['url'], 'urgent' => false];
        }

        if ($url = $this->firstAllowed([['sales.rma.workspace', 'admin.seller_workspace.returns', []], ['sales.rma', 'admin.sales.rma.requests.index', []]], null, null)) {
            $tasks[] = ['key' => 'returns', 'count' => $this->openReturnRequests(), 'url' => $url, 'urgent' => false];
        }

        if ($tiles->has('reviews')) {
            $tasks[] = ['key' => 'reviews', 'count' => (int) $tiles['reviews']['count'], 'url' => $tiles['reviews']['url'], 'urgent' => false];
        }

        return $tasks;
    }

    /**
     * The first page the admin may open from the given [permission, route, parameters] choices, else the order list
     * filtered to the given queue, else nothing.
     */
    protected function firstAllowed(array $choices, ?string $orderRoute, ?string $queue): ?string
    {
        foreach ($choices as [$permission, $route, $parameters]) {
            if (bouncer()->hasPermission($permission)) {
                return route($route, $parameters);
            }
        }

        return $orderRoute && $queue ? route($orderRoute, ['queue' => $queue]) : null;
    }

    /**
     * The unpaid queue counted by age, each with a link to the order list shortlisted to that age when the admin works
     * from the studio order list, which is the only list that filters by age.
     *
     * @return array<string, array{count: int, url: ?string}>
     */
    protected function unpaidAges(?string $orderRoute): array
    {
        return collect($this->orderQueueRepository->unpaidAgeCounts())
            ->map(fn (int $count, string $age) => [
                'count' => $count,
                'url' => $orderRoute === 'admin.seller_workspace.orders' ? route($orderRoute, ['age' => $age]) : null,
            ])
            ->all();
    }

    /**
     * Return requests still waiting for a decision.
     */
    protected function openReturnRequests(): int
    {
        return $this->rmaRepository->resetScope()
            ->scopeQuery(fn ($query) => $query->where('rma_status_id', DefaultRMAStatusEnum::PENDING->value))
            ->count();
    }

    /**
     * Paid sales, paid orders, average order and new customers for the chosen period.
     *
     * @return array{sales: float, orders: int, average: float, customers: int}
     */
    protected function sales(string $range): array
    {
        $from = Carbon::today()->subDays(self::RANGES[$range]);

        return $this->todayFiguresRepository->paidSince($from) + [
            'customers' => $this->customerRepository->resetScope()
                ->scopeQuery(fn ($query) => $query->where('created_at', '>=', $from))
                ->count(),
        ];
    }
}
