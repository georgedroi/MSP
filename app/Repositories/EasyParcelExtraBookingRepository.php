<?php

namespace App\Repositories;

use App\Models\EasyParcelExtraBooking;
use Illuminate\Support\Collection;
use Webkul\Core\Eloquent\Repository;

/**
 * Parcels booked from a parcel's menu on the Manage Parcel page.
 */
class EasyParcelExtraBookingRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return EasyParcelExtraBooking::class;
    }

    /**
     * The extra bookings of the given EasyParcel shipment numbers with their orders, by shipment number.
     */
    public function forParcels(array $parcelNos): Collection
    {
        if (! $parcelNos) {
            return collect();
        }

        return $this->model->newQuery()
            ->with('order')
            ->whereIn('parcel_no', array_values($parcelNos))
            ->get()
            ->keyBy('parcel_no');
    }

    /**
     * The order's submission of this kind that EasyParcel has not clearly answered, if there is one.
     */
    public function unanswered(int $orderId, string $kind): ?EasyParcelExtraBooking
    {
        return $this->model->newQuery()
            ->where('order_id', $orderId)
            ->where('kind', $kind)
            ->where('status', EasyParcelExtraBooking::SUBMITTING)
            ->latest('id')
            ->first();
    }

    /**
     * The latest on-demand deliveries booked in the given kind of account with their orders, newest first.
     */
    public function recentOnDemand(string $mode, int $limit): Collection
    {
        return $this->model->newQuery()
            ->with('order')
            ->where('kind', EasyParcelExtraBooking::ON_DEMAND)
            ->where('mode', $mode)
            ->whereNotNull('parcel_no')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * The latest on-demand delivery that was booked, whose pickup point is offered for the next one.
     */
    public function lastOnDemand(): ?EasyParcelExtraBooking
    {
        return $this->model->newQuery()
            ->where('kind', EasyParcelExtraBooking::ON_DEMAND)
            ->whereNotNull('parcel_no')
            ->latest('id')
            ->first();
    }
}
