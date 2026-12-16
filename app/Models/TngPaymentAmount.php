<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\Sales\Models\OrderProxy;

/**
 * The exact amount a Touch 'n Go, DuitNow QR or bank transfer order is paid with: the order total less the few sen,
 * usually none, that keep it different from every other such order still waiting for payment. Amounts given before
 * 17 December 2026 added sen instead, recorded as a positive extra_sen.
 */
class TngPaymentAmount extends Model
{
    /**
     * The table holding the amounts.
     */
    protected $table = 'tng_payment_amounts';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = ['order_id', 'amount', 'extra_sen'];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'amount' => 'decimal:2',
        'extra_sen' => 'integer',
    ];

    /**
     * The order the amount belongs to.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(OrderProxy::modelClass(), 'order_id');
    }
}
