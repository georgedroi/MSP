<?php

namespace App\Repositories;

use Webkul\Core\Repositories\CoreConfigRepository;

class NavigationMenuRepository extends CoreConfigRepository
{
    public const FIELD = 'general.content.manpleasure.navigation_menu';

    /**
     * The menu text saved for a channel, or an empty string when the automatic menu is used.
     */
    public function getMenuText(string $channelCode): string
    {
        return (string) $this->model
            ->where('code', self::FIELD)
            ->where('channel_code', $channelCode)
            ->value('value');
    }

    /**
     * A fingerprint of the saved menu text, so an apply can refuse text reviewed against an older menu.
     */
    public function getRevision(string $channelCode): string
    {
        return hash('sha256', $channelCode."\n".$this->getMenuText($channelCode));
    }

    /**
     * Save a channel's menu text through the configuration events, which also clear the page cache.
     */
    public function saveMenuText(string $channelCode, string $localeCode, string $text): void
    {
        $this->create([
            'channel' => $channelCode,
            'locale' => $localeCode,
            'general' => ['content' => ['manpleasure' => ['navigation_menu' => $text]]],
        ]);
    }
}
