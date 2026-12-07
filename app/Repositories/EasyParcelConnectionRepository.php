<?php

namespace App\Repositories;

use App\Models\EasyParcelConnection;
use Illuminate\Support\Facades\DB;
use Webkul\Core\Eloquent\Repository;

/**
 * The store's EasyParcel sign-in. There is at most one: connecting again replaces it.
 */
class EasyParcelConnectionRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return EasyParcelConnection::class;
    }

    /**
     * The sign-in in use, if EasyParcel is connected.
     */
    public function current(): ?EasyParcelConnection
    {
        return $this->model->newQuery()->latest('id')->first();
    }

    /**
     * Replace any earlier sign-in with a new one.
     */
    public function replace(array $attributes): EasyParcelConnection
    {
        return DB::transaction(function () use ($attributes) {
            $this->model->newQuery()->delete();

            return $this->create($attributes);
        });
    }

    /**
     * Forget the sign-in.
     */
    public function forget(): void
    {
        $this->model->newQuery()->delete();
    }
}
