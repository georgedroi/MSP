<?php

namespace App\Support;

use Webkul\Core\Contracts\Currency;

/**
 * The currency MSP product prices are typed and listed in: the default channel's base currency
 * (MYR, shown as RM). Only the label follows it; stored amounts are never converted.
 */
class ProductCurrency
{
    /**
     * The default channel's base currency, or the configured base currency when no channel has one.
     */
    public function currency(): ?Currency
    {
        return core()->getDefaultChannel()?->base_currency ?? core()->getBaseCurrency();
    }

    /**
     * The label written beside a price box, such as RM.
     */
    public function symbol(): string
    {
        $currency = $this->currency();

        return (string) ($currency?->symbol ?: $currency?->code);
    }

    /**
     * A product price written with that currency, such as RM39.90.
     */
    public function format(?float $amount): string
    {
        $currency = $this->currency();

        return $currency ? core()->formatCurrency((float) $amount, $currency) : core()->formatBasePrice($amount);
    }
}
