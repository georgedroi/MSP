<?php

namespace App\Console\Commands;

use App\Repositories\OrderQueueRepository;
use App\Support\UnpaidOrderStatus;
use Illuminate\Console\Command;
use Throwable;

/**
 * Cancels the manual payment orders still waiting for the customer to pay after the configured hours, which puts their
 * stock back on sale. An order with a payment slip, a matched payment or a payment query is never touched. One order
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
        $hours = UnpaidOrderStatus::hours('cancel');

        if ($hours < 1) {
            return self::SUCCESS;
        }

        $cancelled = 0;
        $failed = 0;

        foreach ($orderQueueRepository->unpaidIdsOlderThan($hours) as $orderId) {
            try {
                $cancelled += (int) $orderQueueRepository->cancelUnpaid($orderId, $hours);
            } catch (Throwable $exception) {
                report($exception);

                $failed++;
            }
        }

        $this->info("Cancelled {$cancelled} unpaid orders.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
