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
    public const LIFETIME_MINUTES = 10;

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
    public function start(string $purpose, string $phone, ?int $customerId = null): array
    {
        $this->prune();

        $token = bin2hex(random_bytes(32));

        $verification = $this->model->newQuery()->create([
            'purpose' => $purpose,
            'phone' => $phone,
            'code' => $this->freshCode(),
            'session_hash' => hash('sha256', $token),
            'customer_id' => $customerId,
            'status' => PhoneVerification::STATUS_PENDING,
            'attempts' => 0,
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
     * Count the codes sent to a phone within the last given minutes.
     */
    public function sentRecently(string $phone, int $minutes): int
    {
        return $this->model->newQuery()
            ->where('phone', $phone)
            ->where('sent_at', '>', Carbon::now()->subMinutes($minutes))
            ->count();
    }

    /**
     * Record that the current code was sent.
     */
    public function markSent(PhoneVerification $verification): PhoneVerification
    {
        $verification->update(['sent_at' => Carbon::now()]);

        return $verification;
    }

    /**
     * Count one wrong code.
     */
    public function addAttempt(PhoneVerification $verification): PhoneVerification
    {
        $verification->increment('attempts');

        return $verification;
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
     * Pick a random six-digit code.
     */
    private function freshCode(): string
    {
        return (string) random_int(100000, 999999);
    }
}
