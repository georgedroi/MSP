<?php

namespace App\Support;

use App\Repositories\EasyParcelBookingRepository;
use App\Repositories\EasyParcelExtraBookingRepository;
use Illuminate\Support\Collection;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Contracts\Shipment as ShipmentContract;
use Webkul\Sales\Repositories\ShipmentRepository;
use Webkul\Shop\Listeners\Shipment as ShipmentMailer;

/**
 * Sends the customer's "shipped" e-mail once the courier has the parcel, not when its AWB is booked. EasyParcel's
 * tracking says when a parcel booked through it was collected, and moves its order on; for any other AWB, staff say
 * so by pressing Handover.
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
     * The order stage of a collected parcel by EasyParcel's status code; any other code only says it was handed over.
     */
    protected const STAGES = [4 => 'in_transit', 5 => 'delivered'];

    /**
     * The order stage of an on-demand delivery by its status code, once the driver has collected it.
     */
    protected const ON_DEMAND_STAGES = [3 => 'in_transit', 6 => 'delivered'];

    /**
     * Create the sender.
     */
    public function __construct(
        protected ShipmentRepository $shipmentRepository,
        protected EasyParcelBookingRepository $easyParcelBookingRepository,
        protected EasyParcelExtraBookingRepository $easyParcelExtraBookingRepository,
        protected EasyParcelClient $easyParcelClient,
        protected ShipmentMailer $shipmentMailer,
        protected DeliveryStage $deliveryStage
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
     * Ask EasyParcel where the parcels on their way are, e-mail the customers of those the courier has collected, and
     * move their orders to the stage reached. Gives back how many e-mails were sent and how many orders moved.
     *
     * @return array{sent: int, moved: int}
     */
    public function checkParcels(): array
    {
        $result = ['sent' => 0, 'moved' => 0];
        $environment = $this->easyParcelClient->enabled() ? $this->easyParcelClient->environment() : null;

        if (! $environment || ($environment !== 'live' && app()->isProduction())) {
            return $result;
        }

        $shipments = $this->shipmentRepository->onTheWay(now()->subDays(self::WATCH_DAYS))
            ->filter(fn (ShipmentContract $shipment) => $this->bookedThroughEasyParcel($shipment));
        $stages = $this->stages($shipments);
        $collected = $shipments->filter(fn (ShipmentContract $shipment) => isset($stages[$this->awb($shipment)]));

        foreach ($collected as $shipment) {
            if (! $shipment->email_sent) {
                $result['sent'] += (int) $this->shipmentMailer->notify($shipment);
            }
        }

        foreach ($collected->pluck('order_id')->unique() as $orderId) {
            $result['moved'] += (int) rescue(fn () => $this->deliveryStage->advance($orderId, $stages), false);
        }

        return $result;
    }

    /**
     * The stage EasyParcel reports for each collected parcel, by AWB; one the courier has not collected is left out.
     *
     * @return array<string, string>
     */
    protected function stages(Collection $shipments): array
    {
        [$deliveries, $parcels] = $shipments->map(fn (ShipmentContract $shipment) => $this->awb($shipment))->unique()
            ->partition(fn (string $awb) => $this->easyParcelClient->onDemandNumber($awb));

        $stages = [];

        foreach ($parcels->chunk(EasyParcelClient::TRACK_LIMIT) as $chunk) {
            foreach ($this->easyParcelClient->tracking($chunk->all()) as $awb => $tracking) {
                if ($tracking['collected']) {
                    $stages[$awb] = self::STAGES[$tracking['code']] ?? 'handed_to_courier';
                }
            }
        }

        if ($deliveries->isNotEmpty()) {
            foreach ($this->easyParcelClient->onDemandStatuses() as $number => $status) {
                if (in_array($status['code'], EasyParcelClient::ON_DEMAND_COLLECTED, true)) {
                    $stages[strtoupper($number)] = self::ON_DEMAND_STAGES[$status['code']];
                }
            }
        }

        return $stages;
    }

    /**
     * The shipment's AWB as EasyParcel's answers are keyed.
     */
    protected function awb(ShipmentContract $shipment): string
    {
        return strtoupper(trim((string) $shipment->track_number));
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
