<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The key the owner's phone sends its Touch 'n Go notifications with. Only a hash of the key is kept.
 */
class TngForwarder extends Model
{
    /**
     * The table holding the forwarder keys.
     */
    protected $table = 'tng_forwarders';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = ['token_hash', 'created_by', 'last_used_at'];

    /**
     * The attributes that are hidden from arrays and JSON.
     */
    protected $hidden = ['token_hash'];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'last_used_at' => 'datetime',
    ];
}
