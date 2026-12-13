<?php

use Illuminate\Database\Migrations\Migration;
use MSP\StorefrontTheme\Support\HomeSections;
use Webkul\Core\Repositories\CoreConfigRepository;

return new class extends Migration
{
    /**
     * The top bar's WhatsApp setting.
     */
    protected const CODE = 'general.content.manpleasure_topbar.whatsapp';

    /**
     * The number the store moved to on 2026-12-13 and is leaving again.
     */
    protected const DROPPED_NUMBER = '601161899002';

    /**
     * The store's WhatsApp number, restored on 2026-12-13.
     */
    protected const STORE_NUMBER = '601130731060';

    /**
     * Point the top bar setting and the WhatsApp links in the saved MSP sections back at the store's number.
     */
    public function up(): void
    {
        $this->swap(self::DROPPED_NUMBER, self::STORE_NUMBER);
    }

    /**
     * Point them at the dropped number again.
     */
    public function down(): void
    {
        $this->swap(self::STORE_NUMBER, self::DROPPED_NUMBER);
    }

    /**
     * Replace one number with the other in the top bar setting and the saved MSP sections.
     */
    protected function swap(string $from, string $to): void
    {
        $repository = app(CoreConfigRepository::class);

        foreach ($repository->findWhere(['code' => self::CODE, 'value' => $from]) as $config) {
            $repository->update(['value' => $to], $config->id);
        }

        app(HomeSections::class)->replaceWhatsAppNumber($from, $to);
    }
};
