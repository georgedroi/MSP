<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * How often one product page was opened on one day, with no record of who opened it.
 */
class ProductView extends Model
{
    /**
     * The day is the only date kept.
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = ['product_id', 'viewed_on', 'views'];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'viewed_on' => 'date',
        'views' => 'integer',
    ];
}
