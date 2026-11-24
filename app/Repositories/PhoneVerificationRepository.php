<?php

namespace App\Repositories;

use App\Models\PhoneVerification;
use Illuminate\Support\Carbon;
use Webkul\Core\Eloquent\Repository;

/**
 * Store WhatsApp phone-verification attempts bound to one browser session.
 */
class PhoneVerificationRepository extends Repository
{
    /**
     * Minutes a code stays usable.
     */
    public const LIFETIME_MINUTES = 15;

    /**
     * Return the model class.
     */
    public function model(): string
    {
        return PhoneVerification::class;
    }

    /**
     * Start a verification and return it with the raw browser token that proves ownership of it.
     *
     * @return array{0: PhoneVerification, 1: string}
     */
    public function start(string $purpose, string $phone, ?array $payload = null): array
    {
        $this->prune();

        $token = bin2hex(random_bytes(32));

        $verification = $this->model->newQuery()->create([
            'purpose' => $purpose,
            'phone' => $phone,
            'code' => $this->freshCode(),
            'session_hash' => hash('sha256', $token),
            'payload' => $payload,
            'status' => PhoneVerification::STATUS_PENDING,
            'expires_at' => Carbon::now()->addMinutes(self::LIFETIME_MINUTES),
        ]);

        return [$verification, $token];
    }

    /**
     * Find the verification that belongs to the browser holding the token.
     */
    public function findByToken(?string $token): ?PhoneVerification
    {
        if (! $token) {
            return null;
        }

        return $this->model->newQuery()->where('session_hash', hash('sha256', $token))->first();
    }

    /**
     * Find the live, unverified attempt matching a code sent from the given phone.
     */
    public function findPendingMatch(string $code, string $phone): ?PhoneVerification
    {
        return $this->model->newQuery()
            ->where('code', $code)
            ->where('phone', $phone)
            ->where('status', PhoneVerification::STATUS_PENDING)
            ->where('expires_at', '>', Carbon::now())
            ->latest('id')
            ->first();
    }

    /**
     * Re-read a verification with a row lock inside the caller's transaction.
     */
    public function lockForUpdate(int $id): ?PhoneVerification
    {
        return $this->model->newQuery()->lockForUpdate()->find($id);
    }

    /**
     * Delete attempts that finished or expired more than a day ago.
     */
    public function prune(): int
    {
        return $this->model->newQuery()->where('expires_at', '<', Carbon::now()->subDay())->delete();
    }

    /**
     * Pick a six-digit code not used by another live attempt.
     */
    private function freshCode(): string
    {
        do {
            $code = (string) random_int(100000, 999999);
        } while (
            $this->model->newQuery()
                ->where('code', $code)
                ->where('status', PhoneVerification::STATUS_PENDING)
                ->where('expires_at', '>', Carbon::now())
                ->exists()
        );

        return $code;
    }
}
