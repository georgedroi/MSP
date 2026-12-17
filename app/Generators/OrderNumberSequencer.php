<?php

namespace App\Generators;

use Webkul\Sales\Generators\OrderSequencer;
use Webkul\Sales\Repositories\OrderRepository;

/**
 * Numbers new orders OR0001, OR0002 and so on, counting from the highest order number that already carries the prefix.
 */
class OrderNumberSequencer extends OrderSequencer
{
    /**
     * Take the prefix and length from the store's order settings instead of the generic sales configuration.
     *
     * @return void
     */
    public function setAllConfigs()
    {
        $this->prefix = (string) config('manpleasure-orders.number_prefix');

        $this->length = (int) config('manpleasure-orders.number_length');

        $this->suffix = '';

        $this->generatorClass = (string) core()->getConfigData('sales.order_settings.order_number.order_number_generator');

        $this->lastId = $this->getLastId();
    }

    /**
     * The counter of the highest order number with the prefix, or 0 when no order has one yet.
     *
     * @return int
     */
    public function getLastId()
    {
        $last = app(OrderRepository::class)->getModel()->newQuery()
            ->where('increment_id', 'like', addcslashes($this->prefix, '%_\\').'%')
            ->orderByRaw('LENGTH(increment_id) DESC')
            ->orderByDesc('increment_id')
            ->value('increment_id');

        return $last === null ? 0 : (int) substr($last, strlen($this->prefix));
    }
}
