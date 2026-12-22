<?php

namespace App\Jobs;

use App\Exceptions\ShipmentRefusedException;
use App\Support\ToShipQueue;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Throwable;
use Webkul\Sales\Repositories\OrderCommentRepository;

/**
 * Book the AWB of an order the phone's payment notification confirmed as paid, through the To ship page's service
 * (EasyParcel or the J&T API), so it waits on To ship with its AWB for an admin to pack it. It runs once only, because a
 * repeated EasyParcel booking is charged again; when the AWB cannot be made, the reason is noted on the order and the
 * order stays on To ship for Generate AWB or a typed AWB.
 */
class GenerateAwbForPaidOrder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /**
     * Attempts: one, so a booking is never sent twice by the queue.
     */
    public int $tries = 1;

    /**
     * Seconds the booking may take, under the database queue's 90 second retry window.
     */
    public int $timeout = 85;

    /**
     * Create the job for one order.
     */
    public function __construct(public int $orderId) {}

    /**
     * Book and save the order's AWB, or note on the order why it was not made.
     */
    public function handle(ToShipQueue $toShipQueue, OrderCommentRepository $orderCommentRepository): void
    {
        if (! $toShipQueue->generator()) {
            $this->note($orderCommentRepository, trans('admin::seller-workspace.to-ship.auto-manual'));

            return;
        }

        try {
            $toShipQueue->generate($this->orderId, true);
        } catch (ShipmentRefusedException $exception) {
            $this->note($orderCommentRepository, trans('admin::seller-workspace.to-ship.auto-failed', ['reason' => $exception->getMessage()]));
        } catch (Throwable $exception) {
            Log::warning('Automatic AWB failed', ['order_id' => $this->orderId, 'error' => $exception->getMessage()]);

            $this->note($orderCommentRepository, trans('admin::seller-workspace.to-ship.auto-failed', [
                'reason' => trans('admin::seller-workspace.to-ship.errors.failed', ['id' => $this->orderId]),
            ]));
        }
    }

    /**
     * Note on the order that the AWB was not made when the worker stops the job, for example on its time limit.
     */
    public function failed(?Throwable $exception): void
    {
        Log::warning('Automatic AWB stopped', ['order_id' => $this->orderId, 'error' => $exception?->getMessage()]);

        $this->note(app(OrderCommentRepository::class), trans('admin::seller-workspace.to-ship.auto-failed', [
            'reason' => trans('admin::seller-workspace.to-ship.errors.failed', ['id' => $this->orderId]),
        ]));
    }

    /**
     * Add an admin-only note to the order.
     */
    protected function note(OrderCommentRepository $orderCommentRepository, string $comment): void
    {
        $orderCommentRepository->create([
            'order_id' => $this->orderId,
            'comment' => $comment,
            'customer_notified' => false,
        ]);
    }
}
