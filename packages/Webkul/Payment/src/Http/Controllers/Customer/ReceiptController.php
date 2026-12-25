<?php

namespace Webkul\Payment\Http\Controllers\Customer;

use App\Support\OrderWorkflow;
use Illuminate\Routing\Controller;
use Webkul\Payment\Repositories\PaymentReceiptRepository;
use Webkul\Sales\Repositories\OrderRepository;

/**
 * Render the signed order progress page for customers, including guest checkout. Payment slips are sent on WhatsApp,
 * never uploaded to the store.
 */
class ReceiptController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected OrderRepository $orderRepository,
        protected PaymentReceiptRepository $paymentReceiptRepository
    ) {}

    /**
     * Show a private, signed order progress page for customers including guest checkout.
     */
    public function showSigned(string $id)
    {
        $order = $this->orderRepository->with(['payment', 'shipments'])->findByLinkKey($id);

        abort_unless($order && OrderWorkflow::supports($order), 404);

        $receipts = $this->paymentReceiptRepository
            ->scopeQuery(fn ($query) => $query->where('order_id', $order->id)->orderByDesc('id'))->all();

        return view('manpleasure-admin::order-receipt-portal', compact('order', 'receipts'));
    }
}
