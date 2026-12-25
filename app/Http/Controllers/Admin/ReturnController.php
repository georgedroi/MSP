<?php

namespace App\Http\Controllers\Admin;

use App\Support\ReturnDecision;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\RMA\Repositories\RMARepository;
use Webkul\Sales\Repositories\RefundRepository;

/**
 * Settle return requests from the Returns & Refunds page.
 */
class ReturnController extends Controller
{
    /**
     * Create the controller.
     */
    public function __construct(
        protected RMARepository $rmaRepository,
        protected RefundRepository $refundRepository,
        protected ReturnDecision $returnDecision
    ) {}

    /**
     * Approve a return as a refund, with the order's shipping when asked, and leave it due.
     */
    public function refund(int $id): RedirectResponse
    {
        abort_unless(bouncer()->hasPermission('sales.refunds.create'), 403);

        $data = request()->validate(['with_shipping' => ['nullable', 'boolean']]);

        $rma = $this->rmaRepository->with('order')->findOrFail($id);

        $shipping = ($data['with_shipping'] ?? false) ? $this->refundRepository->getRefundableShippingAmount($rma->order) : 0;

        try {
            return $this->answer($id, $this->returnDecision->refund($id, (float) $shipping));
        } catch (ValidationException $exception) {
            return redirect()->back()->with('error', $exception->validator->errors()->first());
        }
    }

    /**
     * Approve a return as a replacement to send.
     */
    public function replace(int $id): RedirectResponse
    {
        return $this->answer($id, $this->returnDecision->replace($id));
    }

    /**
     * Record that a return's replacement was sent.
     */
    public function replacementSent(int $id): RedirectResponse
    {
        $data = request()->validate(['reference' => ['required', 'string', 'max:100']], [], ['reference' => trans('admin::order-status.returns.tracking')]);

        return $this->answer($id, $this->returnDecision->replacementSent($id, $data['reference']));
    }

    /**
     * Decline a return with a reason.
     */
    public function decline(int $id): RedirectResponse
    {
        $data = request()->validate(['reason' => ['required', 'string', 'max:500']], [], ['reason' => trans('admin::order-status.returns.decline-reason')]);

        return $this->answer($id, $this->returnDecision->decline($id, $data['reason']));
    }

    /**
     * Go back with the result, or say that the return was already settled.
     */
    protected function answer(int $id, bool $settled): RedirectResponse
    {
        return $settled
            ? redirect()->back()->with('success', trans('admin::order-status.returns.saved', ['id' => $id]))
            : redirect()->back()->with('error', trans('admin::order-status.returns.handled'));
    }
}
