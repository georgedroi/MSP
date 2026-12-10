<?php

namespace MSP\AdminTheme\Http\ViewComposers;

use App\Repositories\PromotionStatusRepository;
use Carbon\Carbon;
use Illuminate\View\View;
use Webkul\CartRule\Contracts\CartRule;
use Webkul\CatalogRule\Repositories\CatalogRuleRepository;

/**
 * Gives the studio promotions page its tabs with counts and one card per cart promotion: kind, state, a plain
 * headline, code, dates, times used and the actions the signed-in admin may take.
 */
class PromotionsComposer
{
    /**
     * Tabs in order.
     */
    public const TABS = ['running', 'scheduled', 'ended', 'all'];

    /**
     * Create the composer.
     */
    public function __construct(
        protected PromotionStatusRepository $promotionStatusRepository,
        protected CatalogRuleRepository $catalogRuleRepository
    ) {}

    /**
     * Give the view its studio data.
     */
    public function compose(View $view): void
    {
        $tab = in_array(request()->query('tab'), self::TABS, true) ? request()->query('tab') : 'running';

        $cards = $this->promotionStatusRepository->listed()->map(fn (CartRule $rule) => $this->card($rule));

        $counts = collect(self::TABS)->mapWithKeys(fn (string $key) => [$key => $key === 'all' ? $cards->count() : $cards->where('period', $key)->count()]);

        $view->with('studioPromotions', [
            'tab' => $tab,
            'counts' => $counts->all(),
            'cards' => ($tab === 'all' ? $cards : $cards->where('period', $tab))->values()->all(),
            'sales' => $this->catalogRuleRepository->count(['status' => 1]),
            'can' => [
                'create' => bouncer()->hasPermission('marketing.promotions.cart_rules.create'),
                'copy' => bouncer()->hasPermission('marketing.promotions.cart_rules.copy'),
                'edit' => bouncer()->hasPermission('marketing.promotions.cart_rules.edit'),
                'sales' => bouncer()->hasPermission('marketing.promotions.catalog_rules'),
                'salesCreate' => bouncer()->hasPermission('marketing.promotions.catalog_rules.create'),
            ],
        ]);
    }

    /**
     * One promotion as a card.
     */
    protected function card(CartRule $rule): array
    {
        $now = now();
        $starts = $rule->starts_from ? Carbon::parse($rule->starts_from) : null;
        $ends = $rule->ends_till ? Carbon::parse($rule->ends_till) : null;

        $period = match (true) {
            $ends && $ends->lt($now) => 'ended',
            $starts && $starts->gt($now) => 'scheduled',
            default => 'running',
        };

        $state = match (true) {
            $period === 'ended' => 'ended',
            ! $rule->status => 'off',
            default => $period === 'scheduled' ? 'scheduled' : 'live',
        };

        return [
            'id' => $rule->id,
            'name' => $rule->name,
            'period' => $period,
            'state' => $state,
            'on' => (bool) $rule->status,
            'kind' => $rule->coupon_type ? 'coupon' : 'automatic',
            'code' => $rule->coupon_type ? ($rule->getRelation('coupon_code')?->code ?? ($rule->use_auto_generation ? trans('msp-admin-theme::app.promotions.generated') : null)) : null,
            'headline' => $this->headline($rule),
            'dates' => $this->dates($starts, $ends, $period),
            'used' => (int) $rule->times_used,
            'limit' => (int) $rule->uses_per_coupon,
        ];
    }

    /**
     * What the promotion gives, in plain words.
     */
    protected function headline(CartRule $rule): string
    {
        $amount = (float) $rule->discount_amount;
        $money = fn (float $value) => core()->formatBasePrice($value);
        $key = 'msp-admin-theme::app.promotions.headline.';

        $text = match ($rule->action_type) {
            'by_percent' => $amount > 0 ? trans($key.'percent', ['amount' => rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.')]) : null,
            'by_fixed' => $amount > 0 ? trans($key.'fixed', ['amount' => $money($amount)]) : null,
            'cart_fixed' => $amount > 0 ? trans($key.'cart', ['amount' => $money($amount)]) : null,
            'buy_x_get_y' => trans($key.'buy-get', ['buy' => (int) $rule->discount_step, 'free' => (int) $amount]),
            default => null,
        };

        if ($rule->free_shipping) {
            return $text ? trans($key.'plus-shipping', ['offer' => $text]) : trans($key.'shipping');
        }

        return $text ?? (string) $rule->name;
    }

    /**
     * When the promotion runs.
     */
    protected function dates(?Carbon $starts, ?Carbon $ends, string $period): string
    {
        $format = fn (Carbon $date) => $date->format('j M Y');
        $key = 'msp-admin-theme::app.promotions.dates.';

        return match (true) {
            $period === 'ended' => trans($key.'ended', ['date' => $format($ends)]),
            $period === 'scheduled' => trans($key.'starts', ['date' => $format($starts)]).($ends ? ' – '.$format($ends) : ''),
            $starts && $ends => $format($starts).' – '.$format($ends),
            (bool) $ends => trans($key.'until', ['date' => $format($ends)]),
            (bool) $starts => trans($key.'since', ['date' => $format($starts)]),
            default => trans($key.'always'),
        };
    }
}
