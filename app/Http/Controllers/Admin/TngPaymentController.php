<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\RequireUpdateOwner;
use App\Repositories\OrderQueueRepository;
use App\Repositories\TngForwarderRepository;
use App\Repositories\TngPaymentAmountRepository;
use App\Repositories\TngPaymentNotificationRepository;
use App\Support\AdminMenu;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Webkul\Payment\Repositories\PaymentReceiptRepository;

/**
 * The TnG payments page: Touch 'n Go orders waiting for payment, each with the exact amount its customer pays, so a
 * payment seen in the TnG app is matched to its order by amount and confirmed in one click. When the owner's phone
 * forwards its TnG notifications, the matching is done for them and the order waits on top for a one-tap confirm.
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
        protected OrderQueueRepository $orderQueueRepository,
        protected TngPaymentNotificationRepository $tngPaymentNotificationRepository,
        protected TngForwarderRepository $tngForwarderRepository
    ) {}

    /**
     * List the TnG orders waiting for payment, or only those with the amount received.
     */
    public function index(Request $request): View
    {
        $amount = $this->amount($request);

        $rows = $this->tngPaymentAmountRepository->waiting($amount);

        $reported = $this->tngPaymentNotificationRepository->matchedFor($rows->pluck('order_id')->all());

        $rows = $rows->sortBy(fn ($row) => $reported->has($row->order_id) ? 0 : 1)->values();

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
            'reported' => $reported,
            'unmatched' => $this->tngPaymentNotificationRepository->unmatched(),
            'forwarder' => $this->tngForwarderRepository->current(),
            'isOwner' => RequireUpdateOwner::allows(auth()->guard('admin')->user()),
        ]);
    }

    /**
     * Confirm the payment of one order whose exact amount the owner found in the TnG app, then open the order to pack it
     * and create its AWB. A refused confirm goes back where it came from.
     */
    public function confirm(Request $request, int $orderId): RedirectResponse
    {
        abort_unless(bouncer()->hasPermission('sales.orders.workflow'), 403);

        $data = $request->validate([
            'expected_status' => ['required', 'string', Rule::in(TngPaymentAmountRepository::OPEN_STAGES)],
            'amount' => ['required', 'string', 'regex:/^\d{1,9}\.\d{2}$/'],
            'return_order' => ['nullable', 'boolean'],
            'return_payments' => ['nullable', 'boolean'],
        ]);

        $returnOrder = ($data['return_order'] ?? false) ? $orderId : null;
        $returnPayments = (bool) ($data['return_payments'] ?? false);

        $reserved = $this->tngPaymentAmountRepository->forOrder($orderId);

        if (! $reserved || $reserved->amount !== $data['amount']) {
            return $this->back('tng-error', trans('admin::seller-workspace.tng-payments.not-confirmed'), $returnOrder, $returnPayments);
        }

        $admin = auth()->guard('admin')->user();
        $note = trans('admin::seller-workspace.tng-payments.history-note', [
            'amount' => 'RM'.$reserved->amount,
            'admin' => $admin?->name ?: '#'.$admin?->id,
        ]);

        if (! $this->paymentReceiptRepository->confirmMatchedPayment($orderId, $data['expected_status'], $note)) {
            return $this->back('tng-error', trans('admin::seller-workspace.tng-payments.not-confirmed'), $returnOrder, $returnPayments);
        }

        $this->tngPaymentNotificationRepository->markConfirmed($orderId, $admin?->id);

        return $this->back('tng-status', trans('admin::seller-workspace.tng-payments.confirmed', [
            'order' => $reserved->order?->increment_id,
            'amount' => 'RM'.$reserved->amount,
        ]), $orderId);
    }

    /**
     * Put aside a phone notification that is not a customer payment.
     */
    public function dismiss(int $notificationId): RedirectResponse
    {
        abort_unless(bouncer()->hasPermission('sales.orders.workflow'), 403);

        if (! $this->tngPaymentNotificationRepository->dismiss($notificationId, auth()->guard('admin')->id())) {
            return $this->back('tng-error', trans('admin::seller-workspace.tng-payments.not-dismissed'));
        }

        return $this->back('tng-status', trans('admin::seller-workspace.tng-payments.dismissed'));
    }

    /**
     * Make a new key for the owner's phone, replacing the old one, and show it once.
     */
    public function issueForwarder(): RedirectResponse
    {
        abort_unless(RequireUpdateOwner::allows(auth()->guard('admin')->user()), 403);

        $key = $this->tngForwarderRepository->issue(auth()->guard('admin')->id());

        return $this->back('tng-status', trans('admin::seller-workspace.tng-payments.forwarder-issued'))->with('tng-forwarder-key', $key);
    }

    /**
     * Turn the phone forwarder off: its key stops working.
     */
    public function revokeForwarder(): RedirectResponse
    {
        abort_unless(RequireUpdateOwner::allows(auth()->guard('admin')->user()), 403);

        $this->tngForwarderRepository->revoke();

        return $this->back('tng-status', trans('admin::seller-workspace.tng-payments.forwarder-revoked'));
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
     * Back to the TnG payments page with a message, to the order page the payment was confirmed from, or to the payment
     * queue.
     */
    protected function back(string $key, string $message, ?int $orderId = null, bool $payments = false): RedirectResponse
    {
        $redirect = match (true) {
            $payments => redirect()->route('admin.msp_studio.payments'),
            (bool) $orderId => redirect()->route('admin.sales.orders.view', $orderId),
            default => redirect()->route('admin.seller_workspace.tng_payments'),
        };

        return $redirect->with($key, $message);
    }
}
