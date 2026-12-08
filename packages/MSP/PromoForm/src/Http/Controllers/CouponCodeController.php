<?php

namespace MSP\PromoForm\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Webkul\CartRule\Repositories\CartRuleCouponRepository;

/**
 * Tells the form whether a coupon code is free to use.
 * GET admin/msp/promotions/check-code?code=XMAS10&rule=5
 */
class CouponCodeController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected CartRuleCouponRepository $cartRuleCouponRepository) {}

    /**
     * Report whether the code is unused, ignoring the edited rule's own primary code.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $code = trim((string) $request->query('code', ''));

        if ($code === '') {
            return response()->json(['available' => false]);
        }

        $ruleId = (int) $request->query('rule');

        $usedBy = $this->cartRuleCouponRepository
            ->with('cart_rule')
            ->findWhere(['code' => $code])
            ->first(fn ($coupon) => ! $ruleId || (int) $coupon->cart_rule_id !== $ruleId || ! $coupon->is_primary);

        return response()->json([
            'available' => ! $usedBy,
            'used_by' => $usedBy?->cart_rule?->name,
        ]);
    }
}
