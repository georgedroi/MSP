<?php

use Webkul\Shipping\Carriers\ZoneRate;
use Webkul\Shipping\Support\ZoneRateTable;

it('matches a zone listed by state name when the address holds the state code', function () {
    // Arrange.
    $carrier = new class extends ZoneRate
    {
        /**
         * Expose the state lookup for the test.
         */
        public function nameFor(?string $country, ?string $state): ?string
        {
            return $this->stateName($country, $state);
        }
    };

    $table = new ZoneRateTable("east: MY: Sabah, Sarawak, Labuan\nwest: MY", "west, 0, *, 10\neast, 0, *, 20");

    // Act and Assert.
    expect($carrier->nameFor('MY', 'SBH'))->toBe('Sabah')
        ->and($carrier->nameFor('MY', 'LBN'))->toBe('W.P. Labuan')
        ->and($carrier->nameFor('MY', 'Selangor'))->toBe('Selangor')
        ->and($table->zoneFor('MY', '', 'SBH'))->toBe('west')
        ->and($table->zoneFor('MY', '', $carrier->nameFor('MY', 'SBH')))->toBe('east')
        ->and($table->zoneFor('MY', '', $carrier->nameFor('MY', 'LBN')))->toBe('east')
        ->and($table->zoneFor('MY', '', $carrier->nameFor('MY', 'SGR')))->toBe('west');
});
