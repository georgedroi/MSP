<?php

namespace MSP\AdminTheme\Http\Controllers;

use App\Repositories\OrderQueueRepository;
use App\Repositories\TngPaymentAmountRepository;
use App\Repositories\TngPaymentNotificationRepository;
use App\Support\AdminMenu;
use App\Support\OrderWorkflow;
use App\Support\WhatsAppMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use Webkul\Payment\Repositories\PaymentReceiptRepository;
use Webkul\Sales\Repositories\OrderRepository;

/**
 * The payment queue: every order waiting for its payment to be checked, worked one at a time beside the bank app.
 * Approving and rejecting use the existing receipt and Touch 'n Go routes, which come back here for the next order.
 */
class PaymentQueueController extends Controller
{
    /**
     * Most orders listed in the queue.
     */
    public const LIMIT = 200;

    /**
     * Create the controller.
     */
    public function __construct(
        protected OrderQueueRepository $orderQueueRepository,
        protected OrderRepository $orderRepository,
        protected PaymentReceiptRepository $paymentReceiptRepository,
        protected TngPaymentAmountRepository $tngPaymentAmountRepository,
        protected TngPaymentNotificationRepository $tngPaymentNotificationRepository,
        protected AdminMenu $adminMenu
    ) {}

    /**
     * Show the queue with one order open: the picked one, or the first still waiting.
     */
    public function index(Request $request): View
    {
        abort_unless(AdminThemeServiceProvider::studio(), 404);

        $data = $request->validate(['order' => ['nullable', 'integer', 'min:1']]);

        $ids = $this->orderQueueRepository->queueIds('to_verify', self::LIMIT);

        $orders = $ids ? $this->orderRepository->with(['payment', 'addresses'])->findWhereIn('id', $ids)->sortBy(fn ($order) => array_search($order->id, $ids, true))->values() : collect();

        $current = $orders->firstWhere('id', $data['order'] ?? null) ?? $orders->first();

        $index = $current ? $orders->search(fn ($order) => $order->id === $current->id) : null;

        return view('manpleasure-admin::seller-workspace.page', [
            'page' => 'orders',
            'pageView' => 'payments',
            'overviewUrl' => $this->adminMenu->overviewUrl(),
            'queues' => $this->orderQueueRepository->queueCounts(),
            'admin' => auth()->guard('admin')->user(),
            'paymentQueue' => [
                'orders' => $orders,
                'current' => $current,
                'stage' => $current ? OrderWorkflow::current($current) : null,
                'skip' => $orders->count() > 1 ? $orders[($index + 1) % $orders->count()]->id : null,
                'receipt' => $current ? $this->paymentReceiptRepository->resetScope()->scopeQuery(fn ($query) => $query->where('order_id', $current->id)->orderByDesc('id'))->first() : null,
                'tngAmount' => $current && in_array($current->payment?->method, TngPaymentAmountRepository::WALLET_METHODS, true) ? $this->tngPaymentAmountRepository->forOrder($current->id)?->amount : null,
                'payAmount' => $current && in_array($current->payment?->method, TngPaymentAmountRepository::METHODS, true) ? $this->tngPaymentAmountRepository->forOrder($current->id)?->amount : null,
                'tngReport' => $current && in_array($current->payment?->method, TngPaymentAmountRepository::WALLET_METHODS, true) ? $this->tngPaymentNotificationRepository->matchedFor([$current->id])->first() : null,
                'phone' => $current ? WhatsAppMessage::phoneFor($current) : null,
                'remind' => $current ? WhatsAppMessage::linkFor($current, WhatsAppMessage::RECEIVED) : null,
                'methods' => collect(config('payment_methods'))->mapWithKeys(fn ($method, $code) => [$code => core()->getConfigData('sales.payment_methods.'.$code.'.title') ?: ($method['title'] ?? $code)])->all(),
                'can' => [
                    'tng' => bouncer()->hasPermission('sales.tng_payments'),
                ],
            ],
        ]);
    }
}
