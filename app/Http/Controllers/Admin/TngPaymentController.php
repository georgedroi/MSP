<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\OrderQueueRepository;
use App\Repositories\TngPaymentAmountRepository;
use App\Support\AdminMenu;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Webkul\Payment\Repositories\PaymentReceiptRepository;

/**
 * The TnG payments page: Touch 'n Go orders waiting for payment, each with the exact amount its customer pays, so a
 * payment seen in the TnG app is matched to its order by amount and confirmed in one click.
 */
class TngPaymentController extends Controller
{
    /**
     * Create a controller instance.
     */
    public function __construct(
        protected TngPaymentAmountRepository $tngPaymentAmountRepository,
        protected PaymentReceiptRepository $paymentReceiptRepository,
        protected AdminMenu $adminMenu,
        protected OrderQueueRepository $orderQueueRepository
    ) {}

    /**
     * List the TnG orders waiting for payment, or only those with the amount received.
     */
    public function index(Request $request): View
    {
        $amount = $this->amount($request);

        $rows = $this->tngPaymentAmountRepository->waiting($amount);

        $receipts = $this->paymentReceiptRepository
            ->scopeQuery(fn ($query) => $query->whereIn('order_id', $rows->pluck('order_id')->all() ?: [0])->orderByDesc('id'))
            ->all()
            ->unique('order_id')
            ->keyBy('order_id');

        return view('manpleasure-admin::seller-workspace.page', [
            'page' => 'tng_payments',
            'rows' => $rows,
            'receipts' => $receipts,
            'amount' => $amount,
            'overviewUrl' => $this->adminMenu->overviewUrl(),
            'queues' => $this->orderQueueRepository->queueCounts(),
            'admin' => auth()->guard('admin')->user(),
        ]);
    }

    /**
     * Confirm the payment of one order whose exact amount the owner found in the TnG app.
     */
    public function confirm(Request $request, int $orderId): RedirectResponse
    {
        abort_unless(bouncer()->hasPermission('sales.orders.workflow'), 403);

        $data = $request->validate([
            'expected_status' => ['required', 'string', Rule::in(TngPaymentAmountRepository::OPEN_STAGES)],
            'amount' => ['required', 'string', 'regex:/^\d{1,9}\.\d{2}$/'],
        ]);

        $reserved = $this->tngPaymentAmountRepository->forOrder($orderId);

        if (! $reserved || $reserved->amount !== $data['amount']) {
            return $this->back('tng-error', trans('admin::seller-workspace.tng-payments.not-confirmed'));
        }

        $admin = auth()->guard('admin')->user();
        $note = trans('admin::seller-workspace.tng-payments.history-note', [
            'amount' => 'RM'.$reserved->amount,
            'admin' => $admin?->name ?: '#'.$admin?->id,
        ]);

        if (! $this->paymentReceiptRepository->confirmMatchedPayment($orderId, $data['expected_status'], $note)) {
            return $this->back('tng-error', trans('admin::seller-workspace.tng-payments.not-confirmed'));
        }

        return $this->back('tng-status', trans('admin::seller-workspace.tng-payments.confirmed', [
            'order' => $reserved->order?->increment_id,
            'amount' => 'RM'.$reserved->amount,
        ]));
    }

    /**
     * The amount typed to search for, as 0.00, or null when none was typed. "RM", spaces and commas are ignored.
     */
    protected function amount(Request $request): ?string
    {
        $typed = preg_replace('/rm|[\s,]/i', '', (string) $request->query('amount', ''));

        if ($typed === '') {
            return null;
        }

        $request->merge(['amount' => $typed]);
        $request->validate(['amount' => ['regex:/^\d{1,9}(\.\d{1,2})?$/']]);

        return number_format((float) $typed, 2, '.', '');
    }

    /**
     * Back to the TnG payments page with a message.
     */
    protected function back(string $key, string $message): RedirectResponse
    {
        return redirect()->route('admin.seller_workspace.tng_payments')->with($key, $message);
    }
}
