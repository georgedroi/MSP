<?php

namespace Webkul\Shop\Listeners;

use App\Support\OrderWorkflow;
use Webkul\Sales\Contracts\Shipment as ShipmentContract;
use Webkul\Sales\Repositories\ShipmentRepository;
use Webkul\Shop\Mail\Order\ShippedNotification;

class Shipment extends Base
{
    /**
     * Create the listener.
     */
    public function __construct(protected ShipmentRepository $shipmentRepository) {}

    /**
     * After a shipment is created. An order with the fulfillment workflow only has its AWB by now, so its e-mail waits
     * until the courier has the parcel (App\Support\PickupEmail).
     *
     * @param  ShipmentContract  $shipment
     * @return void
     */
    public function afterCreated($shipment)
    {
        if (OrderWorkflow::supports($shipment->order)) {
            return;
        }

        $this->notify($shipment);
    }

    /**
     * Send the customer the shipped e-mail, once per shipment, unless they gave no address. A mail problem is
     * reported and never stops the caller. Gives back whether it was sent now.
     */
    public function notify(ShipmentContract $shipment): bool
    {
        try {
            if (
                ! $shipment->order->customer_email
                || ! core()->getConfigData('emails.general.notifications.emails.general.notifications.new_shipment')
                || ! $this->shipmentRepository->claimEmail($shipment->id)
            ) {
                return false;
            }

            $this->prepareMail($shipment, new ShippedNotification($shipment));

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
