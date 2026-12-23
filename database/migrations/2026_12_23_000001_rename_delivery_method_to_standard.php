<?php

use Illuminate\Database\Migrations\Migration;
use Webkul\Core\Repositories\CoreConfigRepository;

return new class extends Migration
{
    /**
     * The zone rate delivery method's name setting.
     */
    protected const CODE = 'sales.carriers.zonerate.title';

    /**
     * The delivery method's name before 2026-12-23.
     */
    protected const OLD_TITLE = 'Delivery (J&T Express)';

    /**
     * The delivery method's name from 2026-12-23.
     */
    protected const NEW_TITLE = 'Standard';

    /**
     * Rename the saved delivery method, where it still holds the old name.
     */
    public function up(): void
    {
        $this->swap(self::OLD_TITLE, self::NEW_TITLE);
    }

    /**
     * Put the old name back, where the setting holds the new one.
     */
    public function down(): void
    {
        $this->swap(self::NEW_TITLE, self::OLD_TITLE);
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
};
