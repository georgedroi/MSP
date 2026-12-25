<?php

namespace App\Console\Commands;

use App\Repositories\OrderQueueRepository;
use App\Support\UnpaidOrderStatus;
use Illuminate\Console\Command;
use Throwable;

/**
 * Cancels the manual payment orders not paid by their deadline and the grace period after it, which puts their stock
 * back on sale. An order with a payment slip, a matched payment or a payment query is never touched. One order
 * that cannot be cancelled is reported and does not stop the others.
 */
class CancelUnpaidOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'manpleasure:cancel-unpaid-orders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cancel orders that were not paid in time';

    /**
     * Execute the console command.
     */
    public function handle(OrderQueueRepository $orderQueueRepository): int
    {
        if (! UnpaidOrderStatus::cancels()) {
            return self::SUCCESS;
        }

        $placedUntil = UnpaidOrderStatus::cancelUntil();

        $cancelled = 0;
        $failed = 0;

        foreach ($orderQueueRepository->unpaidIdsPlacedUntil($placedUntil) as $orderId) {
            try {
                $cancelled += (int) $orderQueueRepository->cancelUnpaid($orderId, $placedUntil);
            } catch (Throwable $exception) {
                report($exception);

                $failed++;
            }
        }

        $this->info("Cancelled {$cancelled} unpaid orders.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
