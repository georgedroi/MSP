<?php

namespace App\Support;

use App\Repositories\EasyParcelBookingRepository;
use App\Repositories\EasyParcelExtraBookingRepository;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Contracts\Shipment as ShipmentContract;
use Webkul\Sales\Repositories\ShipmentRepository;
use Webkul\Shop\Listeners\Shipment as ShipmentMailer;

/**
 * Sends the customer's "shipped" e-mail once the courier has the parcel, not when its AWB is booked. EasyParcel's
 * tracking says when a parcel booked through it was collected; for any other AWB, staff say so by pressing Handover.
 */
class PickupEmail
{
    /**
     * Days a shipment is watched for its pickup after its AWB was made.
     */
    public const WATCH_DAYS = 30;

    /**
     * Stages staff only choose for a parcel that is already travelling, whatever EasyParcel says.
     */
    protected const TRAVELLING = ['in_transit', 'out_for_delivery', 'delivered'];

    /**
     * Create the sender.
     */
    public function __construct(
        protected ShipmentRepository $shipmentRepository,
        protected EasyParcelBookingRepository $easyParcelBookingRepository,
        protected EasyParcelExtraBookingRepository $easyParcelExtraBookingRepository,
        protected EasyParcelClient $easyParcelClient,
        protected ShipmentMailer $shipmentMailer
    ) {}

    /**
     * Send the e-mails due when staff move an order to the given stage. At Handover a parcel EasyParcel can report on
     * is left to its pickup scan.
     */
    public function stageChanged(OrderContract $order, string $stage): void
    {
        if ($stage !== 'handed_to_courier' && ! in_array($stage, self::TRAVELLING, true)) {
            return;
        }

        foreach ($order->shipments as $shipment) {
            if ($stage === 'handed_to_courier' && $this->watched($shipment)) {
                continue;
            }

            $this->shipmentMailer->notify($shipment);
        }
    }

    /**
     * Ask EasyParcel which waiting parcels the courier has collected and e-mail their customers. Gives back how many
     * e-mails were sent.
     */
    public function checkPickups(): int
    {
        $environment = $this->easyParcelClient->enabled() ? $this->easyParcelClient->environment() : null;

        if (! $environment || ($environment !== 'live' && app()->isProduction())) {
            return 0;
        }

        $shipments = $this->shipmentRepository->awaitingEmail(now()->subDays(self::WATCH_DAYS))
            ->filter(fn (ShipmentContract $shipment) => $this->bookedThroughEasyParcel($shipment));

        [$deliveries, $parcels] = $shipments->partition(fn (ShipmentContract $shipment) => $this->easyParcelClient->onDemandNumber((string) $shipment->track_number));

        $sent = 0;

        foreach ($parcels->chunk(EasyParcelClient::TRACK_LIMIT) as $chunk) {
            $tracking = $this->easyParcelClient->tracking($chunk->pluck('track_number')->all());

            foreach ($chunk as $shipment) {
                if ($tracking[strtoupper($shipment->track_number)]['collected'] ?? false) {
                    $sent += (int) $this->shipmentMailer->notify($shipment);
                }
            }
        }

        if ($deliveries->isNotEmpty()) {
            $statuses = $this->easyParcelClient->onDemandStatuses();

            foreach ($deliveries as $shipment) {
                if (in_array($statuses[$shipment->track_number]['code'] ?? null, EasyParcelClient::ON_DEMAND_COLLECTED, true)) {
                    $sent += (int) $this->shipmentMailer->notify($shipment);
                }
            }
        }

        return $sent;
    }

    /**
     * Whether EasyParcel will report this shipment's pickup: it was booked there and the account is still connected.
     */
    protected function watched(ShipmentContract $shipment): bool
    {
        return $this->easyParcelClient->enabled()
            && $this->easyParcelClient->connection()
            && $this->bookedThroughEasyParcel($shipment);
    }

    /**
     * Whether the shipment's AWB came from an EasyParcel booking.
     */
    protected function bookedThroughEasyParcel(ShipmentContract $shipment): bool
    {
        $awb = trim((string) $shipment->track_number);

        return $awb !== '' && (
            $this->easyParcelBookingRepository->findOneByField('awb', $awb)
            || $this->easyParcelExtraBookingRepository->findOneByField('awb', $awb)
            || $this->easyParcelExtraBookingRepository->findOneByField('parcel_no', $awb)
        );
    }
}
