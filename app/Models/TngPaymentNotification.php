<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\Sales\Models\OrderProxy;

/**
 * A Touch 'n Go notification the owner's phone forwarded, with the amount read from it and, when exactly one waiting
 * order has that amount, the order it points to. It only suggests a match: a person still confirms the payment.
 */
class TngPaymentNotification extends Model
{
    /**
     * Exactly one waiting order has the amount; it waits for a person to confirm it.
     */
    public const STATUS_MATCHED = 'matched';

    /**
     * No amount could be read, or no single waiting order has it.
     */
    public const STATUS_UNMATCHED = 'unmatched';

    /**
     * A person confirmed the payment of the matched order.
     */
    public const STATUS_CONFIRMED = 'confirmed';

    /**
     * A person put the notification aside as not a customer payment.
     */
    public const STATUS_DISMISSED = 'dismissed';

    /**
     * The table holding the notifications.
     */
    protected $table = 'tng_payment_notifications';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = ['forwarder_id', 'title', 'text', 'amount', 'order_id', 'status', 'fingerprint', 'handled_by'];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'amount' => 'decimal:2',
    ];

    /**
     * The order the amount points to.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(OrderProxy::modelClass(), 'order_id');
    }
}
