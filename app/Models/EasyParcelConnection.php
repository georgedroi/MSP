<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The store's EasyParcel Open API sign-in: the sandbox or live account the admin connected, and its tokens, kept
 * encrypted.
 */
class EasyParcelConnection extends Model
{
    /**
     * The table holding the sign-in.
     */
    protected $table = 'easyparcel_connections';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'environment', 'account_name', 'access_token', 'refresh_token', 'expires_at', 'refresh_expires_at',
        'redirect_uri', 'connected_by',
    ];

    /**
     * The attributes hidden from arrays and JSON.
     */
    protected $hidden = ['access_token', 'refresh_token'];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
        'expires_at' => 'datetime',
        'refresh_expires_at' => 'datetime',
    ];
}
