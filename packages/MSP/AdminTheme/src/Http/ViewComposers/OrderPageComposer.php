<?php

namespace MSP\AdminTheme\Http\ViewComposers;

use App\Repositories\OrderEventRepository;
use App\Repositories\OrderQueueRepository;
use App\Repositories\TngPaymentAmountRepository;
use App\Support\OrderWorkflow;
use App\Support\ToShipQueue;
use App\Support\WhatsAppMessage;
use Illuminate\View\View;
use Webkul\Payment\Repositories\PaymentReceiptRepository;
use Webkul\Sales\Models\OrderAddress;
use Webkul\Sales\Repositories\RefundRepository;

/**
 * Gives the studio order page its data: where the order is in Verify payment → Pack → To ship → Delivered, the one next
 * step and the buttons the signed-in admin may use for it, the timed order history, and the previous and next orders in
 * the same list.
 */
class OrderPageComposer
{
    /**
     * Progress bar steps in order.
     */
    public const PROGRESS = ['placed', 'verified', 'packed', 'shipped', 'delivered'];

    /**
     * Workflow stages, the next step they show and how far along the progress bar they are. A paid order goes straight
     * to the AWB step, which prints the packing list with it; once it has its AWB it shows the pack step, where Packed
     * sends it to wait for the courier.
     */
    public const STAGES = [
        'awaiting_payment' => ['verify', 1],
        'awaiting_verification' => ['verify', 1],
        'payment_clarification' => ['verify', 1],
        'confirmed' => ['ship', 2],
        'packing' => ['ship', 2],
        'ready_to_ship' => ['handover', 3],
        'handed_to_courier' => ['shipped', 4],
        'in_transit' => ['shipped', 4],
        'out_for_delivery' => ['shipped', 4],
        'failed_to_deliver' => ['shipped', 4],
        'delivered' => ['delivered', 5],
    ];

    /**
     * Create the composer.
     */
    public function __construct(
        protected OrderQueueRepository $orderQueueRepository,
        protected PaymentReceiptRepository $paymentReceiptRepository,
        protected TngPaymentAmountRepository $tngPaymentAmountRepository,
        protected ToShipQueue $toShipQueue,
        protected OrderEventRepository $orderEventRepository,
        protected RefundRepository $refundRepository
    ) {}

    /**
     * Give the view its studio data.
     */
    public function compose(View $view): void
    {
        $order = $this->orderQueueRepository->resetScope()
            ->with(['payment', 'shipments', 'items', 'addresses', 'comments'])
            ->findOrFail($view->getData()['order']->id);

        $stage = OrderWorkflow::current($order);

        [$step, $reached] = self::STAGES[$stage] ?? ['other', 0];

        if ($step === 'handover' && $order->shipments->isEmpty()) {
            $step = 'ship';
        }

        if ($stage === 'packing' && $this->toShipQueue->hasAwb($order)) {
            $step = 'pack';
        }

        $queue = request('queue');
        $queue = is_string($queue) && array_key_exists($queue, OrderQueueRepository::QUEUES) ? $queue : $this->orderQueueRepository->queueFor($stage);

        $view->with('studio', [
            'order' => $order,
            'stage' => $stage,
            'step' => OrderWorkflow::supports($order) ? $step : 'other',
            'progress' => collect(self::PROGRESS)->map(fn (string $key, int $index) => [
                'key' => $key,
                'state' => $index < $reached || $reached === count(self::PROGRESS) ? 'done' : ($index === $reached ? 'now' : 'todo'),
            ])->all(),
            'list' => $this->neighbours($order->id, $queue),
            'address' => $order->addresses->firstWhere('address_type', OrderAddress::ADDRESS_TYPE_SHIPPING),
            'receipt' => $this->paymentReceiptRepository->resetScope()
                ->scopeQuery(fn ($query) => $query->where('order_id', $order->id)->orderByDesc('id'))
                ->first(),
            'tngAmount' => $step === 'verify' && in_array($order->payment?->method, TngPaymentAmountRepository::WALLET_METHODS, true)
                ? $this->tngPaymentAmountRepository->forOrder($order->id)?->amount
                : null,
            'payAmount' => $step === 'verify' && in_array($order->payment?->method, TngPaymentAmountRepository::METHODS, true)
                ? $this->tngPaymentAmountRepository->forOrder($order->id)?->amount
                : null,
            'weight' => round((float) $order->items->sum(fn ($item) => (float) $item->weight * (float) $item->qty_ordered), 2),
            'shipment' => $order->shipments->sortByDesc('id')->first(),
            'refund' => $stage === OrderWorkflow::VOID ? $this->refundRepository->paybacks([$order->id])->first() : null,
            'awbUrl' => in_array($step, ['pack', 'handover', 'shipped'], true) ? $this->toShipQueue->awbUrl($order) : null,
            'customerOrders' => $this->customerOrders($order),
            'comments' => $order->comments->sortByDesc('id')->take(5)->values(),
            'events' => $this->orderEventRepository->forOrder((int) $order->id),
            'whatsapp' => WhatsAppMessage::format(WhatsAppMessage::phoneFor($order)),
            'sender' => config('manpleasure-jnt.sender.name'),
            'carrier' => config('manpleasure-jnt.carrier_title', 'J&T Express'),
            'can' => [
                'workflow' => bouncer()->hasPermission('sales.orders.workflow'),
                'tng' => bouncer()->hasPermission('sales.tng_payments'),
                'ship' => bouncer()->hasPermission('sales.to_ship'),
                'generate' => bouncer()->hasPermission('sales.to_ship') && $this->toShipQueue->generator() !== null,
                'refund' => bouncer()->hasPermission('sales.refunds.create'),
                'manage' => bouncer()->hasPermission('sales.orders.cancel') || bouncer()->hasPermission('sales.refunds.create'),
            ],
        ]);
    }

    /**
     * The order's place in its list and the orders either side, with the next one to work on after this.
     *
     * @return array{queue: ?string, position: ?int, total: int, previous: ?int, next: ?int}
     */
    protected function neighbours(int $orderId, ?string $queue): array
    {
        $ids = $queue ? $this->orderQueueRepository->queueIds($queue) : [];

        $index = array_search($orderId, $ids, true);

        $others = array_values(array_filter($ids, fn (int $id) => $id !== $orderId));

        return [
            'queue' => $queue,
            'position' => $index === false ? null : $index + 1,
            'total' => count($ids),
            'previous' => $index === false || $index === 0 ? null : $ids[$index - 1],
            'next' => $index === false ? ($others[0] ?? null) : ($ids[$index + 1] ?? null),
        ];
    }

    /**
     * How many orders the customer has placed, matched by account or else by email.
     */
    protected function customerOrders($order): int
    {
        return $order->customer_id
            ? $this->orderQueueRepository->resetScope()->count(['customer_id' => $order->customer_id])
            : $this->orderQueueRepository->resetScope()->count(['customer_email' => $order->customer_email]);
    }
}
