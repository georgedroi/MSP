<?php

namespace Webkul\FPC\Listeners;

use Spatie\ResponseCache\Facades\ResponseCache;
use UnexpectedValueException;

/**
 * Clears the full page cache after the configuration is saved, so storefront pages show the new settings.
 */
class CoreConfig
{
    /**
     * After core configuration update. A cache folder another request removes while the file cache is being
     * cleared is retried once, and a second failure is only reported, because the settings are already saved.
     *
     * @return void
     */
    public function afterUpdate()
    {
        try {
            ResponseCache::clear();
        } catch (UnexpectedValueException) {
            try {
                ResponseCache::clear();
            } catch (UnexpectedValueException $exception) {
                report($exception);
            }
        }
    }
}
