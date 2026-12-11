<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\User\Models\AdminProxy;

/**
 * One price point of a product: its retail price, discount price and discount dates from the moment it was saved
 * until the next price point, with the admin who saved it and the admin screen it came from.
 */
class ProductPriceHistory extends Model
{
    /**
     * Price points are written once and never changed, so only the creation time is kept.
     */
    public const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = ['product_id', 'price', 'special_price', 'special_price_from', 'special_price_to', 'admin_id', 'source', 'created_at'];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'special_price_from' => 'date',
        'special_price_to' => 'date',
        'created_at' => 'datetime',
    ];

    /**
     * The admin who saved this price point, if one was signed in.
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(AdminProxy::modelClass(), 'admin_id');
    }
}
