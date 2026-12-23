<?php

namespace MSP\AdminTheme\Http\ViewComposers;

use App\Repositories\EasyParcelBookingRepository;
use App\Repositories\TngPaymentAmountRepository;
use App\Support\ToShipQueue;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\View\View;

/**
 * Adds the studio order list's data to the workspace Orders view: the status tabs in working order, which bulk actions
 * and More menu items the signed-in admin may use, where each paid order's AWB prints from, and where Verify goes for a
 * Touch 'n Go order: the TnG payments page at its exact amount.
 */
class OrdersComposer
{
    /**
     * Status tabs in working order; null is All.
     */
    public const TABS = ['awaiting_payment', 'to_verify', 'to_ship', 'shipping', 'delivered', 'returns', 'failed_delivery', null];

    /**
     * Workflow stages grouped by the one action their row offers: contact the customer who has not paid, verify the payment, mark
     * a paid order with its AWB as packed, or mark a packed order as handed to the courier.
     */
    public const ACTIONS = [
        'awaiting_payment' => 'contact',
        'awaiting_verification' => 'verify',
        'payment_clarification' => 'verify',
        'confirmed' => 'packed',
        'packing' => 'packed',
        'ready_to_ship' => 'mark-shipped',
    ];

    /**
     * Workflow stages shown in the list under the working name of their step instead of their full status.
     */
    public const LABELS = [
        'awaiting_verification' => 'awaiting-verification',
        'confirmed' => 'awaiting-packing',
        'packing' => 'awaiting-packing',
        'ready_to_ship' => 'to-ship',
    ];

    /**
     * Workflow stages and the colour of their status label.
     */
    public const TONES = [
        'awaiting_payment' => 'gold',
        'awaiting_verification' => 'gold',
        'payment_clarification' => 'gold',
        'confirmed' => 'ok',
        'packing' => 'ok',
        'ready_to_ship' => 'ok',
        'failed_to_deliver' => 'wine',
        'delivered' => 'ok',
    ];

    /**
     * Create the composer.
     */
    public function __construct(
        protected ToShipQueue $toShipQueue,
        protected TngPaymentAmountRepository $tngPaymentAmountRepository,
        protected EasyParcelBookingRepository $easyParcelBookingRepository
    ) {}

    /**
     * Give the view its studio data.
     */
    public function compose(View $view): void
    {
        $view->with('studioOrders', [
            'tabs' => self::TABS,
            'canGenerate' => bouncer()->hasPermission('sales.to_ship') && $this->toShipQueue->generator() !== null,
            'canPrint' => bouncer()->hasPermission('sales.orders.workflow'),
            'canView' => bouncer()->hasPermission('sales.orders.view'),
            'canSlips' => bouncer()->hasPermission('sales.orders.workflow'),
            'canVerify' => bouncer()->hasPermission('sales.tng_payments'),
            'canCancel' => bouncer()->hasPermission('sales.orders.cancel'),
            'canManage' => bouncer()->hasPermission('sales.orders.cancel') || bouncer()->hasPermission('sales.refunds.create'),
            'canBook' => bouncer()->hasPermission('sales.to_ship'),
            'canVoid' => bouncer()->hasPermission('sales.orders.workflow') && bouncer()->hasPermission('sales.to_ship') && bouncer()->hasPermission('sales.refunds.create'),
            'bookings' => $this->bookingUrls($view->getData()['rows'] ?? []),
            'awb' => $this->awbUrls($view->getData()['rows'] ?? []),
            'tngVerify' => $this->tngVerify($view->getData()['rows'] ?? []),
        ]);
    }

    /**
     * Where to print the AWB of each listed paid order waiting to be packed or handed over that has one, by order id.
     *
     * @return array<int, string>
     */
    protected function awbUrls(iterable $rows): array
    {
        return collect($rows instanceof AbstractPaginator ? $rows->items() : $rows)
            ->filter(fn ($order) => in_array(self::ACTIONS[$order->workspace_status] ?? null, ['packed', 'mark-shipped'], true) && $this->toShipQueue->hasAwb($order))
            ->mapWithKeys(fn ($order) => [$order->id => $this->toShipQueue->awbUrl($order)])
            ->all();
    }

    /**
     * Manage Parcel's cancel page for each listed order waiting for the courier whose parcel was booked through
     * EasyParcel, by order id.
     *
     * @return array<int, string>
     */
    protected function bookingUrls(iterable $rows): array
    {
        return collect($rows instanceof AbstractPaginator ? $rows->items() : $rows)
            ->filter(fn ($order) => $order->workspace_status === 'ready_to_ship')
            ->mapWithKeys(fn ($order) => [$order->id => $this->easyParcelBookingRepository->forOrder($order->id)?->parcel_no])
            ->filter()
            ->map(fn (string $parcelNo) => route('admin.seller_workspace.to_ship.parcels.action', [$parcelNo, 'cancel']))
            ->all();
    }

    /**
     * The TnG payments page link, filtered to the order's exact amount, for each listed TnG order waiting for its payment
     * to be checked, when the admin may confirm TnG payments.
     *
     * @return array<int, string>
     */
    protected function tngVerify(iterable $rows): array
    {
        if (! bouncer()->hasPermission('sales.tng_payments')) {
            return [];
        }

        $ids = collect($rows instanceof AbstractPaginator ? $rows->items() : $rows)
            ->filter(fn ($order) => in_array($order->payment?->method, TngPaymentAmountRepository::WALLET_METHODS, true) && (self::ACTIONS[$order->workspace_status] ?? null) === 'verify')
            ->pluck('id')
            ->all();

        if (! $ids) {
            return [];
        }

        return $this->tngPaymentAmountRepository->findWhereIn('order_id', $ids)
            ->mapWithKeys(fn ($reserved) => [$reserved->order_id => route('admin.seller_workspace.tng_payments', ['amount' => $reserved->amount])])
            ->all();
    }
}
