<?php

use Illuminate\Database\Migrations\Migration;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Sales\Repositories\OrderRepository;

return new class extends Migration
{
    /**
     * The zone rate delivery method's name setting.
     */
    protected const CODE = 'sales.carriers.zonerate.title';

    /**
     * The delivery method's name since earlier on 2026-12-23.
     */
    protected const OLD_TITLE = 'Standard';

    /**
     * The delivery method's name from now on.
     */
    protected const NEW_TITLE = 'Standard Delivery';

    /**
     * Every way an order placed with this delivery method may have its name written, including twice over.
     */
    protected const ORDER_TITLES = [
        'Delivery (J&T Express) - Delivery (J&T Express)',
        'Delivery (J&T Express)',
        'Standard - Standard',
        'Standard',
    ];

    /**
     * Rename the delivery method in the setting and on the orders already placed with it.
     */
    public function up(): void
    {
        $this->swap(self::OLD_TITLE, self::NEW_TITLE);

        $this->renameOrders(self::ORDER_TITLES, self::NEW_TITLE);
    }

    /**
     * Go back to the previous name. Orders get the previous name too, not the older one some of them had.
     */
    public function down(): void
    {
        $this->swap(self::NEW_TITLE, self::OLD_TITLE);

        $this->renameOrders([self::NEW_TITLE], self::OLD_TITLE);
    }

    /**
     * Replace one name with the other in every saved copy of the setting that holds exactly it.
     */
    protected function swap(string $from, string $to): void
    {
        $repository = app(CoreConfigRepository::class);

        foreach ($repository->findWhere(['code' => self::CODE, 'value' => $from]) as $config) {
            $repository->update(['value' => $to], $config->id);
        }
    }

    /**
     * Rename the delivery method on zone rate orders without marking the orders as changed.
     */
    protected function renameOrders(array $from, string $to): void
    {
        app(OrderRepository::class)->getModel()->newQuery()
            ->where('shipping_method', 'zonerate_zonerate')
            ->whereIn('shipping_title', $from)
            ->toBase()
            ->update(['shipping_title' => $to]);
    }
};
