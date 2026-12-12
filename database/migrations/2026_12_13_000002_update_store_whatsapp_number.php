<?php

use Illuminate\Database\Migrations\Migration;
use Webkul\Core\Repositories\CoreConfigRepository;

return new class extends Migration
{
    /**
     * The top bar's WhatsApp setting.
     */
    protected const CODE = 'general.content.manpleasure_topbar.whatsapp';

    /**
     * The store's WhatsApp number before 2026-12-13.
     */
    protected const OLD_NUMBER = '601130731060';

    /**
     * The store's WhatsApp number from 2026-12-13.
     */
    protected const NEW_NUMBER = '601161899002';

    /**
     * Point the saved top bar WhatsApp setting at the new number, where it still holds the old one.
     */
    public function up(): void
    {
        $this->swap(self::OLD_NUMBER, self::NEW_NUMBER);
    }

    /**
     * Put the old number back, where the setting holds the new one.
     */
    public function down(): void
    {
        $this->swap(self::NEW_NUMBER, self::OLD_NUMBER);
    }

    /**
     * Replace one number with the other in every saved copy of the setting that holds exactly it.
     */
    protected function swap(string $from, string $to): void
    {
        $repository = app(CoreConfigRepository::class);

        foreach ($repository->findWhere(['code' => self::CODE, 'value' => $from]) as $config) {
            $repository->update(['value' => $to], $config->id);
        }
    }
};
