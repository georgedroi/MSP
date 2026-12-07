<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\Sales\Models\OrderProxy;

/**
 * An order's EasyParcel booking: being submitted, paid (EasyParcel charges its wallet on submission; the AWB may come
 * later) or shipped (the Bagisto shipment carries its AWB). The mode is the EasyParcel account it was booked with:
 * sandbox or live.
 */
class EasyParcelBooking extends Model
{
    /**
     * Booking statuses. A submitting row is written before the parcel is sent to EasyParcel and keeps the exact request,
     * so a submission whose answer was lost is sent again unchanged.
     */
    public const SUBMITTING = 'submitting';

    public const PAID = 'paid';

    public const SHIPPED = 'shipped';

    /**
     * The table holding the bookings.
     */
    protected $table = 'easyparcel_bookings';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'order_id', 'mode', 'status', 'ep_order_no', 'parcel_no', 'service_id', 'courier', 'price', 'awb',
        'label_url', 'tracking_url', 'message', 'request_body',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'price' => 'decimal:2',
        'request_body' => 'array',
    ];

    /**
     * The order the parcel was booked for.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(OrderProxy::modelClass(), 'order_id');
    }
}
