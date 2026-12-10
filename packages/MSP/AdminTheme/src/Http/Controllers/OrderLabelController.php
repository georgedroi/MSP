<?php

namespace MSP\AdminTheme\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Webkul\Sales\Models\OrderAddress;
use Webkul\Sales\Repositories\OrderRepository;

/**
 * Plain shipping labels for the orders ticked in the studio order list: recipient, phone, the store's neutral sender
 * and the neutral parcel description from the J&T settings. Product names never appear on a label.
 */
class OrderLabelController extends Controller
{
    /**
     * Most labels printed at once, one order list page.
     */
    public const MAX_LABELS = 50;

    /**
     * Create the controller.
     */
    public function __construct(protected OrderRepository $orderRepository) {}

    /**
     * Show the printable labels for the chosen orders, in the order they were ticked.
     */
    public function index(Request $request): View
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:'.self::MAX_LABELS],
            'ids.*' => ['integer', 'min:1', 'distinct'],
        ]);

        $ids = array_map('intval', $data['ids']);

        $orders = $this->orderRepository->resetScope()
            ->with('addresses')
            ->findWhereIn('id', $ids)
            ->sortBy(fn ($order) => array_search($order->id, $ids, true))
            ->values();

        abort_if($orders->isEmpty(), 404);

        return view('msp-admin-theme::orders.labels', [
            'labels' => $orders->map(fn ($order) => [
                'order' => $order->increment_id,
                'address' => $order->addresses->firstWhere('address_type', OrderAddress::ADDRESS_TYPE_SHIPPING)
                    ?? $order->addresses->first(),
            ]),
            'sender' => config('manpleasure-jnt.sender'),
            'contents' => config('manpleasure-jnt.parcel_description'),
        ]);
    }
}
