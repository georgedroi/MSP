<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ShipmentRefusedException;
use App\Repositories\OrderQueueRepository;
use App\Support\OrderVoid;
use App\Support\OrderWorkflow;
use App\Support\PickupEmail;
use App\Support\RefundPayback;
use App\Support\ToShipQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Payment\Repositories\PaymentReceiptRepository;
use Webkul\Sales\Repositories\OrderCommentRepository;
use Webkul\Sales\Repositories\OrderRepository;

/**
 * Manage verified manual orders, private courier labels and fulfillment stages.
 */
class OrderWorkflowController extends Controller
{
    /**
     * Create the workflow controller.
     */
    public function __construct(
        protected OrderRepository $orderRepository,
        protected OrderCommentRepository $orderCommentRepository,
        protected PaymentReceiptRepository $paymentReceiptRepository,
        protected ToShipQueue $toShipQueue,
        protected OrderVoid $orderVoid,
        protected OrderQueueRepository $orderQueueRepository,
        protected PickupEmail $pickupEmail,
        protected RefundPayback $refundPayback
    ) {}

    /**
     * Confirm a payment whose slip the customer sent on WhatsApp. No file is stored: the order is confirmed and
     * invoiced, and its history notes who confirmed it. Refuses an order that moved on since the page was loaded.
     */
    public function confirmWhatsAppPayment(int $orderId): RedirectResponse
    {
        abort_unless(bouncer()->hasPermission('sales.orders.workflow'), 403);

        $data = request()->validate([
            'expected_status' => ['required', 'string', 'in:awaiting_payment,payment_clarification'],
        ]);

        $admin = auth()->guard('admin')->user();

        $note = trans('payment::workflow.whatsapp-confirm-note', ['admin' => $admin?->name ?: '#'.$admin?->id]);

        if (! $this->paymentReceiptRepository->confirmMatchedPayment($orderId, $data['expected_status'], $note)) {
            session()->flash('error', trans('payment::workflow.whatsapp-not-confirmed'));

            return redirect()->route('admin.sales.orders.view', $orderId);
        }

        session()->flash('success', trans('payment::workflow.whatsapp-confirmed'));

        return redirect()->route('admin.sales.orders.view', $orderId);
    }

    /**
     * Apply a sequential, locked workflow transition and record its activity, then show the order, or go back to the
     * order list when the change was made there.
     */
    public function update(int $orderId): RedirectResponse
    {
        abort_unless(bouncer()->hasPermission('sales.orders.workflow'), 403);

        $data = request()->validate([
            'workflow_status' => ['required', 'string', 'in:packing,ready_to_ship,handed_to_courier,in_transit,out_for_delivery,delivered,failed_to_deliver'],
            'note' => ['required_if:workflow_status,failed_to_deliver', 'nullable', 'string', 'max:1000'],
            'expected_status' => ['required', 'string', 'max:100'],
            'return_list' => ['nullable', 'boolean'],
        ]);

        $order = DB::transaction(function () use ($data, $orderId) {
            $order = $this->orderRepository->scopeQuery(fn ($query) => $query->lockForUpdate())
                ->with(['payment', 'shipments', 'items'])->findOrFail($orderId);
            $current = OrderWorkflow::current($order);

            abort_unless(OrderWorkflow::supports($order), 422);
            abort_unless($data['expected_status'] === $current, 409, trans('admin::order-status.stale-order'));
            abort_unless(in_array($data['workflow_status'], OrderWorkflow::next($order), true), 422, trans('admin::order-status.invalid-transition'));

            if ($data['workflow_status'] === 'ready_to_ship') {
                abort_unless($this->toShipQueue->hasAwb($order), 422, trans('admin::order-status.awb-required'));
            }

            if ($data['workflow_status'] === 'handed_to_courier') {
                abort_if($order->canShip() || $order->shipments->isEmpty() || $order->shipments->contains(fn ($shipment) => ! trim((string) $shipment->track_number) || ! trim((string) $shipment->carrier_title)), 422, trans('admin::order-status.shipment-required'));
            }

            $this->orderRepository->update(['workflow_status' => $data['workflow_status']], $orderId);
            $note = trans('admin::order-status.history-entry', [
                'from' => trans('admin::order-status.'.$current),
                'to' => trans('admin::order-status.'.$data['workflow_status']),
            ]);

            if ($data['note'] ?? false) {
                $note .= ' — '.$data['note'];
            }

            $this->orderCommentRepository->create([
                'order_id' => $order->id,
                'comment' => $note,
                'customer_notified' => false,
            ]);

            return $order;
        });

        $this->pickupEmail->stageChanged($order, $data['workflow_status']);

        session()->flash('success', trans('admin::order-status.updated'));

        return ($data['return_list'] ?? false) ? redirect()->back() : redirect()->route('admin.sales.orders.view', $orderId);
    }

    /**
     * Void a packed order from the order list: cancel its courier booking, put its stock back and record its refund.
     */
    public function void(int $orderId): RedirectResponse
    {
        foreach (['sales.orders.workflow', 'sales.to_ship', 'sales.refunds.create'] as $permission) {
            abort_unless(bouncer()->hasPermission($permission), 403);
        }

        try {
            $result = $this->orderVoid->void($orderId);
        } catch (ShipmentRefusedException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }

        $message = trans('admin::order-status.voided', [
            'order' => $result['order'],
            'amount' => core()->formatBasePrice($result['amount']),
        ]);

        if ($result['awbs']) {
            $message .= ' '.trans('admin::order-status.void-awb', ['awb' => implode(', ', $result['awbs'])]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Record that the refund of a voided order or a return was sent back to the customer, with its date and payment reference.
     */
    public function refundSent(int $orderId): RedirectResponse
    {
        abort_unless(bouncer()->hasPermission('sales.refunds.create'), 403);

        $data = request()->validate([
            'payback_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.core()->formatDate(now(), 'Y-m-d')],
            'payback_reference' => ['required', 'string', 'max:100'],
            'refund_id' => ['nullable', 'integer', 'min:1'],
        ], [], [
            'payback_date' => trans('admin::order-status.refund-date'),
            'payback_reference' => trans('admin::order-status.refund-reference'),
        ]);

        $refund = $this->refundPayback->record($orderId, $data['payback_date'], $data['payback_reference'], auth()->guard('admin')->id(), isset($data['refund_id']) ? (int) $data['refund_id'] : null);

        if (! $refund) {
            return redirect()->back()->with('error', trans('admin::order-status.refund-none'));
        }

        return redirect()->back()->with('success', trans('admin::order-status.refund-recorded', [
            'order' => $refund->order->increment_id,
            'amount' => core()->formatBasePrice($refund->base_grand_total),
        ]));
    }

    /**
     * Void an unpaid order from the order list: cancel it and put its held stock back. Nothing is refunded.
     */
    public function voidUnpaid(int $orderId): RedirectResponse
    {
        abort_unless(bouncer()->hasPermission('sales.orders.cancel'), 403);

        if (! $this->orderQueueRepository->voidUnpaid($orderId)) {
            return redirect()->back()->with('error', trans('admin::order-status.invalid-transition'));
        }

        return redirect()->back()->with('success', trans('admin::order-status.updated'));
    }

    /**
     * Store a carrier-issued AWB image for printing during packing.
     */
    public function uploadAwb(int $orderId): RedirectResponse
    {
        abort_unless(bouncer()->hasPermission('sales.orders.workflow'), 403);

        request()->validate(['awb' => ['required', 'file', 'extensions:jpg,jpeg,png,webp', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);

        $path = request()->file('awb')->store('order-awb', 'local');

        try {
            $oldPath = DB::transaction(function () use ($orderId, $path) {
                $order = $this->orderRepository->scopeQuery(fn ($query) => $query->lockForUpdate())->findOrFail($orderId);

                abort_unless(in_array(OrderWorkflow::current($order), ['packing', 'ready_to_ship'], true), 422, trans('admin::order-status.invalid-transition'));

                $oldPath = $order->workflow_awb_path;
                $this->orderRepository->update([
                    'workflow_awb_path' => $path,
                    'workflow_awb_name' => request()->file('awb')->getClientOriginalName(),
                ], $orderId);

                return $oldPath;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        if ($oldPath && $oldPath !== $path) {
            Storage::disk('local')->delete($oldPath);
        }

        session()->flash('success', trans('admin::order-status.awb-saved'));

        return redirect()->route('admin.sales.orders.view', $orderId);
    }

    /**
     * Display the carrier label in a printable view.
     */
    public function printAwb(int $orderId)
    {
        abort_unless(bouncer()->hasPermission('sales.orders.workflow'), 403);

        $order = $this->orderRepository->findOrFail($orderId);

        abort_unless($order->workflow_awb_path, 404);

        return view('manpleasure-admin::order-awb', compact('order'));
    }

    /**
     * Stream the private carrier label only to an authorized administrator.
     */
    public function awbImage(int $orderId)
    {
        abort_unless(bouncer()->hasPermission('sales.orders.workflow'), 403);

        $order = $this->orderRepository->findOrFail($orderId);

        abort_unless($order->workflow_awb_path && Storage::disk('local')->exists($order->workflow_awb_path), 404);

        return Storage::disk('local')->response($order->workflow_awb_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
