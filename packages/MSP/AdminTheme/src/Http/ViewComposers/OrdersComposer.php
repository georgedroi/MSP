<?php

namespace MSP\AdminTheme\Http\ViewComposers;

use App\Support\ToShipQueue;
use Illuminate\View\View;

/**
 * Adds the studio order list's data to the workspace Orders view: the status tabs in working order and which bulk
 * actions the signed-in admin may use.
 */
class OrdersComposer
{
    /**
     * Status tabs in working order; null is All.
     */
    public const TABS = ['to_verify', 'to_ship', 'shipping', 'delivered', 'returns', 'awaiting_payment', 'failed_delivery', null];

    /**
     * Workflow stages grouped by the one action their row offers: remind the customer to pay, verify the payment, pack
     * and print, or mark a packed order with its AWB as handed to the courier.
     */
    public const ACTIONS = [
        'awaiting_payment' => 'remind',
        'awaiting_verification' => 'verify',
        'payment_clarification' => 'verify',
        'confirmed' => 'pack',
        'packing' => 'pack',
        'ready_to_ship' => 'mark-shipped',
    ];

    /**
     * Workflow stages shown in the list under the working name of their step instead of their full status.
     */
    public const LABELS = [
        'awaiting_payment' => 'awaiting-payment',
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
        'confirmed' => 'wine',
        'packing' => 'wine',
        'ready_to_ship' => 'wine',
        'failed_to_deliver' => 'wine',
        'delivered' => 'ok',
    ];

    /**
     * Create the composer.
     */
    public function __construct(protected ToShipQueue $toShipQueue) {}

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
        ]);
    }
}
