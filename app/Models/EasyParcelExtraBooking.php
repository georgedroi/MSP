<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\Sales\Models\OrderProxy;

/**
 * A parcel booked from a parcel's menu on the Manage Parcel page besides the order's own EasyParcel booking: another
 * parcel to the same receiver, a return from the receiver to the store, or an on-demand delivery.
 */
class EasyParcelExtraBooking extends Model
{
    /**
     * Kinds of extra booking.
     */
    public const REBOOK = 'rebook';

    public const RETURN = 'return';

    public const ON_DEMAND = 'on-demand';

    /**
     * Booking statuses. A submitting row is written before the parcel is sent to EasyParcel and keeps the exact request;
     * a dropped one is a submission without an answer that an admin checked was never booked.
     */
    public const SUBMITTING = 'submitting';

    public const BOOKED = 'booked';

    public const CANCELLED = 'cancelled';

    public const DROPPED = 'dropped';

    /**
     * The table holding the extra bookings.
     */
    protected $table = 'easyparcel_extra_bookings';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'order_id', 'kind', 'source_parcel_no', 'submission_key', 'mode', 'status', 'parcel_no', 'service_id', 'courier',
        'price', 'awb', 'label_url', 'tracking_url', 'message', 'request_body',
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
