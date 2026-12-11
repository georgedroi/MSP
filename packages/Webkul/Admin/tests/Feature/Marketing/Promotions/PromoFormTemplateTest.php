<?php

use Webkul\CartRule\Models\CartRule;

use function Pest\Laravel\get;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    $this->loginAsAdmin();
});

/**
 * The state the promotion form starts with on a page.
 */
function promoTemplateState(string $html): array
{
    preg_match('/const cfg = (\{.*?\});\n/s', $html, $match);

    return json_decode($match[1], true)['state'];
}

it('offers the ready-made vouchers on a new promotion and fills in the picked one', function () {
    $blank = get(route('admin.marketing.promotions.cart_rules.create'))->assertOk()->getContent();

    expect($blank)->toContain('data-template="ship"')
        ->toContain('data-template="blank"')
        ->toContain('href="'.route('admin.marketing.promotions.cart_rules.create', ['template' => 'order']).'"')
        ->and(promoTemplateState($blank)['offer'])->toBe('percent')
        ->and(promoTemplateState($blank)['amount'])->toBe('');

    $order = promoTemplateState(get(route('admin.marketing.promotions.cart_rules.create', ['template' => 'order']))->getContent());

    expect([$order['offer'], $order['amount'], $order['minSpend'], $order['code']])->toBe(['order_fixed', '20', '150', 'TAKE20']);

    $bxgy = promoTemplateState(get(route('admin.marketing.promotions.cart_rules.create', ['template' => 'bxgy']))->getContent());

    expect([$bxgy['offer'], $bxgy['buyQty'], $bxgy['amount'], $bxgy['couponMode']])->toBe(['bxgy', '1', '1', 'auto']);

    expect(promoTemplateState(get(route('admin.marketing.promotions.cart_rules.create', ['template' => 'nonsense']))->getContent())['offer'])->toBe('percent');
});

it('shows no ready-made vouchers when editing and ignores a template there', function () {
    $rule = CartRule::factory()->afterCreating(function (CartRule $rule) {
        $rule->cart_rule_customer_groups()->sync([1, 2, 3]);
        $rule->cart_rule_channels()->sync([1]);
    })->create(['action_type' => 'by_percent', 'discount_amount' => 15]);

    $html = get(route('admin.marketing.promotions.cart_rules.edit', [$rule->id, 'template' => 'order']))->assertOk()->getContent();

    expect($html)->not->toContain('data-template=')
        ->and(promoTemplateState($html)['amount'])->toBe('15');
});
