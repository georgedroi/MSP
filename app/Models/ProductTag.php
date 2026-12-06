<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Webkul\Product\Models\ProductProxy;

/**
 * An internal product tag. Customers never see tags; a tag with a code is built in and picks one storefront collection.
 */
class ProductTag extends Model
{
    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = ['code', 'name', 'sort_order'];

    /**
     * The products carrying the tag.
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(ProductProxy::modelClass(), 'product_tag_products', 'product_tag_id', 'product_id');
    }
}
