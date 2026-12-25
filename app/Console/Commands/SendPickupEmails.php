<?php

namespace App\Console\Commands;

use App\Exceptions\ShipmentRefusedException;
use App\Support\PickupEmail;
use Illuminate\Console\Command;

/**
 * Asks EasyParcel where the parcels are, sends customers the "shipped" e-mail once the courier has collected theirs,
 * and moves the orders on. When EasyParcel cannot be reached nothing changes, and the next run asks again.
 */
class SendPickupEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'manpleasure:send-pickup-emails';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'E-mail customers whose parcel the courier has collected and move their orders to the stage reached';

    /**
     * Execute the console command.
     */
    public function handle(PickupEmail $pickupEmail): int
    {
        try {
            $result = $pickupEmail->checkParcels();
        } catch (ShipmentRefusedException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Sent {$result['sent']} pickup e-mails, moved {$result['moved']} orders.");

        return self::SUCCESS;
    }
}
