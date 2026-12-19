<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\Sales\Models\OrderProxy;

/**
 * One thing that happened to an order, with the time it happened: a stage change, cancellation included (detail holds
 * the stage), a payment notification and its match (detail holds the amount), or a receipt upload.
 */
class OrderEvent extends Model
{
    /**
     * The order moved to the workflow stage named in the detail.
     */
    public const TYPE_STAGE = 'stage';

    /**
     * The owner's phone forwarded a Touch 'n Go payment notification for the order.
     */
    public const TYPE_NOTIFICATION = 'payment_notification';

    /**
     * The forwarded payment was matched to the order by its exact amount.
     */
    public const TYPE_MATCHED = 'payment_matched';

    /**
     * The customer uploaded a payment receipt.
     */
    public const TYPE_RECEIPT = 'receipt_uploaded';

    /**
     * Events have no update time.
     */
    public const UPDATED_AT = null;

    /**
     * The table name.
     *
     * @var string
     */
    protected $table = 'order_events';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = ['order_id', 'type', 'detail'];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'datetime',
    ];

    /**
     * What happened, in words, for the admin order page and the customer's order page.
     */
    public function label(): string
    {
        if ($this->type !== self::TYPE_STAGE) {
            return trans('manpleasure.order-events.'.$this->type, ['amount' => (string) $this->detail]);
        }

        $key = 'admin::order-status.'.$this->detail;

        return trans($key) !== $key ? trans($key) : trans('admin::order-status.'.str_replace('_', '-', (string) $this->detail));
    }

    /**
     * The order the event happened to.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(OrderProxy::modelClass());
    }
}
