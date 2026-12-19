<?php

namespace App\Repositories;

use App\Models\EasyParcelBooking;
use Illuminate\Support\Collection;
use Webkul\Core\Eloquent\Repository;

/**
 * EasyParcel bookings made from the To ship page.
 */
class EasyParcelBookingRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return EasyParcelBooking::class;
    }

    /**
     * The booking of an order, if it has one.
     */
    public function forOrder(int $orderId): ?EasyParcelBooking
    {
        return $this->model->newQuery()->where('order_id', $orderId)->first();
    }

    /**
     * The bookings of the given EasyParcel shipment numbers with their orders, by shipment number.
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
     * The latest bookings with their orders, newest first, for the label list.
     */
    public function recent(int $limit): Collection
    {
        return $this->model->newQuery()
            ->with('order')
            ->latest('updated_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Note the outcome of a submission attempt and mark when it was made.
     */
    public function noteAttempt(int $id, ?string $message): EasyParcelBooking
    {
        $booking = $this->model->newQuery()->findOrFail($id);

        $booking->message = $message;

        $booking->touch();

        return $booking;
    }
}
