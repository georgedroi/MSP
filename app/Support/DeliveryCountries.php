<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Webkul\Core\Repositories\CountryRepository;

/**
 * The countries the store sells to and delivers in. Address forms offer only these and address requests accept only these.
 */
class DeliveryCountries
{
    /**
     * Country codes the store delivers to.
     */
    public const CODES = ['MY'];

    /**
     * The delivery countries as country records, in list order.
     */
    public static function all(): Collection
    {
        return app(CountryRepository::class)->findWhereIn('code', self::CODES);
    }

    /**
     * The country an address form starts on when the store delivers to one country only.
     */
    public static function default(): string
    {
        return count(self::CODES) === 1 ? self::CODES[0] : '';
    }
}
