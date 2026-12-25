<?php

namespace MSP\AdminTheme\Http\ViewComposers;

use App\Support\ReturnDecision;
use Illuminate\View\View;
use Webkul\RMA\Repositories\RMARepository;
use Webkul\Sales\Repositories\RefundRepository;

/**
 * Gives the Returns & Refunds page its tab counts, what each return comes to and what the admin may do.
 */
class ReturnsComposer
{
    /**
     * Create the composer.
     */
    public function __construct(
        protected RMARepository $rmaRepository,
        protected RefundRepository $refundRepository,
        protected ReturnDecision $returnDecision
    ) {}

    /**
     * Give the view its data as $studioReturns.
     */
    public function compose(View $view): void
    {
        $data = $view->getData();
        $returns = ($data['tab'] ?? null) === 'refund' ? collect() : collect($data['rows']->items());

        $view->with('studioReturns', [
            'counts' => ['review' => $this->rmaRepository->countToReview(), 'refund' => $this->refundRepository->countPaybacksDue()],
            'amounts' => $returns->mapWithKeys(fn ($rma) => [$rma->id => $this->returnDecision->amount($rma)])->all(),
            'shipping' => $returns->mapWithKeys(fn ($rma) => [$rma->id => $rma->order ? $this->refundRepository->getRefundableShippingAmount($rma->order) : 0])->all(),
            'refunds' => $this->refundRepository->ofReturns($returns->pluck('id')->all()),
            'canDecide' => bouncer()->hasPermission('sales.rma.requests'),
            'canRefund' => bouncer()->hasPermission('sales.refunds.create'),
            'canOpenOrder' => bouncer()->hasPermission('sales.orders.view'),
        ]);
    }
}
