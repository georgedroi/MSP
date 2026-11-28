<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A pending or completed proof, by a code sent over WhatsApp, that the customer controls a phone number.
 */
class PhoneVerification extends Model
{
    public const PURPOSE_REGISTER = 'register';

    public const PURPOSE_PASSWORD_RESET = 'password_reset';

    public const STATUS_PENDING = 'pending';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_CONFLICT = 'conflict';

    public const STATUS_NO_ACCOUNT = 'no_account';

    public const STATUS_LOCKED = 'locked';

    /**
     * Wrong codes allowed before the attempt is locked.
     */
    public const MAX_ATTEMPTS = 5;

    /**
     * The table that stores verification attempts.
     *
     * @var string
     */
    protected $table = 'customer_phone_verifications';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'purpose',
        'phone',
        'code',
        'session_hash',
        'customer_id',
        'status',
        'attempts',
        'sent_at',
        'expires_at',
        'verified_at',
        'consumed_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array
     */
    protected $hidden = ['code', 'session_hash'];

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'sent_at' => 'datetime',
            'verified_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    /**
     * Whether the code can no longer be used.
     */
    public function isExpired(): bool
    {
        return $this->status === self::STATUS_PENDING && $this->expires_at->isPast();
    }
}
