<?php

namespace App\Console\Commands;

use App\Exceptions\ShipmentRefusedException;
use App\Support\PickupEmail;
use Illuminate\Console\Command;

/**
 * Asks EasyParcel which parcels the courier has collected and sends their customers the "shipped" e-mail. When
 * EasyParcel cannot be reached nothing is sent, and the next run asks again.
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
    protected $description = 'E-mail customers whose parcel the courier has collected';

    /**
     * Execute the console command.
     */
    public function handle(PickupEmail $pickupEmail): int
    {
        try {
            $sent = $pickupEmail->checkPickups();
        } catch (ShipmentRefusedException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Sent {$sent} pickup e-mails.");

        return self::SUCCESS;
    }
}
