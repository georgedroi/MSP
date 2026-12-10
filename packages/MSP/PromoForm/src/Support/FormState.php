<?php

namespace MSP\PromoForm\Support;

use Illuminate\Support\Carbon;

/**
 * Builds the starting values for the promotion form, from a saved
 * cart rule (edit), from the defaults (create), or from the values
 * sent back after a failed save (old input always wins).
 */
class FormState
{
    /**
     * Ready-made vouchers a new promotion can start from: the values each one fills in.
     */
    public const TEMPLATES = [
        'ship' => ['offer' => 'free_shipping', 'freeShipping' => true, 'amount' => '', 'code' => 'FREESHIP'],
        'percent' => ['offer' => 'percent', 'amount' => '10', 'code' => 'SAVE10'],
        'order' => ['offer' => 'order_fixed', 'amount' => '20', 'minSpend' => '150', 'code' => 'TAKE20'],
        'bxgy' => ['offer' => 'bxgy', 'buyQty' => '1', 'amount' => '1', 'couponMode' => 'auto', 'code' => ''],
    ];

    /**
     * The ready-made voucher picked for a new promotion, when one is.
     */
    public static function template($rule = null): ?string
    {
        $template = request()->query('template');

        return ! $rule && ! session()->hasOldInput() && is_string($template) && isset(self::TEMPLATES[$template]) ? $template : null;
    }

    /**
     * The form values for a saved rule, the defaults when there is none, or a ready-made voucher's values.
     */
    public static function make($rule = null): array
    {
        $state = self::build($rule);

        if ($template = self::template($rule)) {
            $state = array_merge($state, self::TEMPLATES[$template]);
        }

        return $state;
    }

    /**
     * The form values for a saved rule, or the defaults when there is none.
     */
    protected static function build($rule = null): array
    {
        $hasOld = session()->hasOldInput();

        $old = fn (string $key, $default = null) => $hasOld ? old($key, $default) : $default;

        $actionType = $old('action_type', $rule->action_type ?? 'by_percent');
        $amount = $old('discount_amount', $rule ? self::number($rule->discount_amount) : '');
        $freeShipping = (bool) $old('free_shipping', $rule->free_shipping ?? 0);

        $offer = $old('msp_offer') ?: match (true) {
            $rule && $freeShipping && (float) $rule->discount_amount == 0 => 'free_shipping',
            $actionType === 'cart_fixed' => 'order_fixed',
            $actionType === 'by_fixed' => 'item_fixed',
            $actionType === 'buy_x_get_y' => 'bxgy',
            default => 'percent',
        };

        if ($offer === 'free_shipping') {
            $amount = '';
        }

        $conditionType = (int) $old('condition_type', $rule->condition_type ?? 1) ?: 1;
        $conditions = $old('conditions', $rule->conditions ?? []) ?: [];
        $conditions = array_values(array_filter((array) $conditions, 'is_array'));

        $minSpend = '';
        $minQty = '';
        $advanced = [];
        $canExtract = $conditionType === 1 || count($conditions) === 1;

        foreach ($conditions as $condition) {
            $attribute = $condition['attribute'] ?? '';
            $operator = $condition['operator'] ?? '==';
            $value = $condition['value'] ?? '';

            if ($attribute === '') {
                continue;
            }

            if ($canExtract && $operator === '>=' && $attribute === 'cart|base_sub_total' && $minSpend === '') {
                $minSpend = self::number($value);

                continue;
            }

            if ($canExtract && $operator === '>=' && $attribute === 'cart|items_qty' && $minQty === '') {
                $minQty = self::number($value);

                continue;
            }

            $advanced[] = [
                'attribute' => $attribute,
                'operator' => $operator,
                'value' => $value,
            ];
        }

        $allGroups = app('Webkul\Customer\Repositories\CustomerGroupRepository')->all();
        $allChannels = core()->getAllChannels();

        $groups = $old('customer_groups', $rule ? $rule->customer_groups->pluck('id')->all() : $allGroups->pluck('id')->all());
        $channels = $old('channels', $rule ? $rule->channels->pluck('id')->all() : $allChannels->pluck('id')->all());

        $status = $hasOld ? old('status') !== null : ($rule ? (bool) $rule->status : true);

        $couponType = (int) $old('coupon_type', $rule->coupon_type ?? 1);

        return [
            'name' => (string) $old('name', $rule->name ?? ''),
            'nameTouched' => (bool) ($rule || ($hasOld && old('msp_name_touched'))),
            'description' => (string) $old('description', $rule->description ?? ''),

            'offer' => $offer,
            'amount' => (string) $amount,
            'buyQty' => (string) $old('discount_step', $rule && $rule->discount_step ? self::number($rule->discount_step) : ''),
            'freeShipping' => $freeShipping,
            'applyToShipping' => (bool) $old('apply_to_shipping', $rule->apply_to_shipping ?? 0),
            'endOtherRules' => (bool) $old('end_other_rules', $rule->end_other_rules ?? 0),
            'discountQty' => (string) $old('discount_quantity', $rule && $rule->discount_quantity ? self::number($rule->discount_quantity) : ''),
            'sortOrder' => (string) $old('sort_order', $rule->sort_order ?? ''),

            'couponMode' => $couponType ? 'code' : 'auto',
            'code' => (string) $old('coupon_code', $rule ? ($rule->coupon_code ?? '') : ''),
            'usesPerCoupon' => (string) self::blankZero($old('uses_per_coupon', $rule->uses_per_coupon ?? '')),
            'usagePerCustomer' => (string) self::blankZero($old('usage_per_customer', $rule->usage_per_customer ?? '')),

            'minSpend' => (string) $minSpend,
            'minQty' => (string) $minQty,
            'conditionType' => $conditionType,
            'advanced' => $advanced,

            'startsFrom' => self::toLocalInput($old('starts_from', $rule->starts_from ?? null)),
            'endsTill' => self::toLocalInput($old('ends_till', $rule->ends_till ?? null)),

            'groups' => array_map('intval', (array) $groups),
            'channels' => array_map('intval', (array) $channels),
            'status' => $status,
        ];
    }

    /**
     * 10.0000 -> "10", 12.5000 -> "12.5".
     */
    public static function number($value): string
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return (string) ($value ?? '');
        }

        return rtrim(rtrim(number_format((float) $value, 4, '.', ''), '0'), '.');
    }

    /**
     * Show a stored 0 limit as blank, meaning no limit.
     */
    protected static function blankZero($value)
    {
        return ((string) $value === '0') ? '' : $value;
    }

    /**
     * "2026-12-08 12:00:00" -> "2026-12-08T12:00" for <input type="datetime-local">.
     */
    protected static function toLocalInput($value): string
    {
        if (! $value) {
            return '';
        }

        try {
            return Carbon::parse($value)->format('Y-m-d\TH:i');
        } catch (\Throwable $e) {
            return '';
        }
    }
}
