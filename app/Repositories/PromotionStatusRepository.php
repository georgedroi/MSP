<?php

namespace App\Repositories;

use Illuminate\Support\Collection;
use Webkul\CartRule\Contracts\CartRule;
use Webkul\Core\Eloquent\Repository;

/**
 * Reads cart promotions for the promotions list and switches one on or off without touching its channels, groups,
 * conditions or coupon, which the full cart rule save would rewrite.
 */
class PromotionStatusRepository extends Repository
{
    /**
     * Return the cart rule contract.
     */
    public function model(): string
    {
        return CartRule::class;
    }

    /**
     * Every cart promotion with its primary coupon, newest first.
     */
    public function listed(): Collection
    {
        return $this->model->newQuery()->with('coupon_code')->orderByDesc('id')->get();
    }

    /**
     * Switch one promotion on or off.
     */
    public function switchTo(int $id, bool $on): CartRule
    {
        $rule = $this->model->newQuery()->findOrFail($id);

        $rule->forceFill(['status' => $on])->save();

        return $rule;
    }
}
