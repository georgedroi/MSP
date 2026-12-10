<?php

namespace Webkul\Sales\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Product\Repositories\ProductAttributeValueRepository;
use Webkul\RMA\Repositories\RMARuleRepository;

/**
 * Snapshot of an MSP cart item as an order item, including its children and RMA return window.
 */
class OrderItemResource extends JsonResource
{
    /**
     * Indicates if the resource's collection keys should be preserved.
     *
     * @var bool
     */
    public $preserveKeys = true;

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'product_id' => $this->product_id,
            'product_type' => get_class($this->product),
            'sku' => $this->sku,
            'type' => $this->type,
            'name' => $this->name,
            'weight' => $this->weight,
            'total_weight' => $this->total_weight,
            'qty_ordered' => $this->parent_id ? ($this->quantity ?: 1) * $this->parent->quantity : ($this->quantity ?? 1),
            'price' => $this->price,
            'price_incl_tax' => $this->price_incl_tax,
            'base_price' => $this->base_price,
            'base_price_incl_tax' => $this->base_price_incl_tax,
            'total' => $this->total,
            'total_incl_tax' => $this->total_incl_tax,
            'base_total' => $this->base_total,
            'base_total_incl_tax' => $this->base_total_incl_tax,
            'tax_percent' => $this->tax_percent,
            'tax_amount' => $this->tax_amount,
            'base_tax_amount' => $this->base_tax_amount,
            'tax_category_id' => $this->tax_category_id,
            'discount_percent' => $this->discount_percent,
            'discount_amount' => $this->discount_amount,
            'base_discount_amount' => $this->base_discount_amount,
            'additional' => array_merge($this->resource->additional ?? [], ['locale' => core()->getCurrentLocale()->code]),
            'rma_return_period' => $this->resolveRmaReturnPeriod(),
            'children' => self::collection($this->children)->jsonSerialize(),
        ];
    }

    /**
     * Resolve the RMA return period for this cart item at checkout time.
     *
     * Snapshots the effective return window so that future changes to RMA
     * rules or global configuration do not affect already placed orders.
     * Returns null unless the product has allow_rma explicitly enabled and
     * its type is in the allowed product types for RMA. A product-specific
     * active RMA rule wins over the configured default number of days.
     */
    protected function resolveRmaReturnPeriod(): ?int
    {
        if (! $this->product_id) {
            return null;
        }

        $allowedProductTypes = once(function () {
            $config = core()->getConfigData('sales.rma.setting.select_allowed_product_type');

            return $config ? array_map('trim', explode(',', $config)) : [];
        });

        if (empty($allowedProductTypes) || ! in_array($this->type, $allowedProductTypes)) {
            return null;
        }

        $allowRmaAttrId = once(fn () => app(AttributeRepository::class)->findOneByField('code', 'allow_rma')?->id);

        $rmaRuleAttrId = once(fn () => app(AttributeRepository::class)->findOneByField('code', 'rma_rule_id')?->id);

        if (! $allowRmaAttrId || ! $rmaRuleAttrId) {
            return null;
        }

        $attributeValues = app(ProductAttributeValueRepository::class);

        $allowRma = $attributeValues->findOneWhere([
            'product_id' => $this->product_id,
            'attribute_id' => $allowRmaAttrId,
        ])?->boolean_value;

        if ($allowRma != 1) {
            return null;
        }

        $returnPeriod = null;

        foreach ($attributeValues->findWhere(['product_id' => $this->product_id, 'attribute_id' => $rmaRuleAttrId]) as $ruleValue) {
            $rule = $ruleValue->integer_value
                ? app(RMARuleRepository::class)->findOneWhere(['id' => $ruleValue->integer_value, 'status' => 1])
                : null;

            if ($rule) {
                $returnPeriod = $rule->return_period;

                break;
            }
        }

        return (int) ($returnPeriod ?? core()->getConfigData('sales.rma.setting.default_allow_days'));
    }
}
