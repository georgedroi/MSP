<?php

namespace App\Generators;

use Webkul\Sales\Generators\OrderSequencer;
use Webkul\Sales\Repositories\OrderRepository;

/**
 * Numbers new orders MSPO, the year and month, a dash and random characters, such as MSPO2512-7K4XQ2, so an order
 * number does not tell how many orders the store has had.
 */
class OrderNumberSequencer extends OrderSequencer
{
    /**
     * Take the prefix and the number of random characters from the store's order settings instead of the generic sales
     * configuration.
     *
     * @return void
     */
    public function setAllConfigs()
    {
        $this->prefix = (string) config('manpleasure-orders.number_prefix');

        $this->length = (int) config('manpleasure-orders.number_random_length');

        $this->suffix = '';

        $this->generatorClass = (string) core()->getConfigData('sales.order_settings.order_number.order_number_generator');
    }

    /**
     * A new order number that no order has yet.
     */
    public function generate(): string
    {
        $orders = app(OrderRepository::class)->getModel();

        do {
            $number = $this->prefix.now()->format('ym').'-'.$this->randomCharacters();
        } while ($orders->newQuery()->where('increment_id', $number)->exists());

        return $number;
    }

    /**
     * Unpredictable characters from the allowed set.
     */
    protected function randomCharacters(): string
    {
        $allowed = (string) config('manpleasure-orders.number_characters');

        return implode('', array_map(fn () => $allowed[random_int(0, strlen($allowed) - 1)], range(1, $this->length)));
    }
}
