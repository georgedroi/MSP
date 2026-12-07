<?php

namespace App\Repositories;

use App\Models\TngForwarder;
use Illuminate\Support\Facades\DB;
use Webkul\Core\Eloquent\Repository;

/**
 * The one key the owner's phone forwards Touch 'n Go notifications with. A new key replaces the old one; only its
 * hash is stored, so the key is shown once, when it is made.
 */
class TngForwarderRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return TngForwarder::class;
    }

    /**
     * The forwarder in use, if one is set up.
     */
    public function current(): ?TngForwarder
    {
        return $this->model->newQuery()->latest('id')->first();
    }

    /**
     * Replace any forwarder with a new one and return its key, which is not stored and cannot be shown again.
     */
    public function issue(?int $adminId): string
    {
        $token = 'tng_'.bin2hex(random_bytes(24));

        DB::transaction(function () use ($token, $adminId) {
            $this->model->newQuery()->delete();

            $this->model->newQuery()->create([
                'token_hash' => hash('sha256', $token),
                'created_by' => $adminId,
            ]);
        });

        return $token;
    }

    /**
     * Turn the forwarder off: its key stops working.
     */
    public function revoke(): void
    {
        $this->model->newQuery()->delete();
    }

    /**
     * The forwarder a key belongs to, if any.
     */
    public function findByToken(?string $token): ?TngForwarder
    {
        if (! is_string($token) || $token === '') {
            return null;
        }

        return $this->model->newQuery()->where('token_hash', hash('sha256', $token))->first();
    }

    /**
     * Record that the forwarder just sent a notification.
     */
    public function touchUsed(TngForwarder $forwarder): void
    {
        $forwarder->forceFill(['last_used_at' => now()])->save();
    }
}
