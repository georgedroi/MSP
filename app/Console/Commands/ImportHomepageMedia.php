<?php

namespace App\Console\Commands;

use App\Repositories\MediaAssetRepository;
use App\Support\HomepageMedia;
use Illuminate\Console\Command;
use Webkul\Core\Repositories\CoreConfigRepository;

/**
 * Copy the theme's homepage pictures into the Media Bank and choose them in the homepage settings, so the
 * owner can later swap them from the admin. Choices already made are left alone, and running it twice
 * changes nothing.
 */
class ImportHomepageMedia extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'manpleasure:import-homepage-media';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Keep the homepage pictures in the Media Bank and select them in the homepage settings';

    /**
     * Execute the console command.
     */
    public function handle(
        HomepageMedia $homepageMedia,
        MediaAssetRepository $mediaAssetRepository,
        CoreConfigRepository $coreConfigRepository
    ): int {
        foreach (core()->getAllChannels() as $channel) {
            $chosen = [];

            foreach (array_keys(HomepageMedia::FIELDS) as $field) {
                $current = core()->getConfigData(HomepageMedia::CONFIG_KEY.'.'.$field, $channel->code);

                if ($mediaAssetRepository->findImage($current)) {
                    $this->line("{$channel->code} {$field}: already set to Media Bank #{$current}");

                    continue;
                }

                $file = $homepageMedia->themeFile($field);

                if (! is_file($file)) {
                    $this->warn("{$channel->code} {$field}: theme file missing, skipped");

                    continue;
                }

                [$asset, $reused] = $mediaAssetRepository->importLocalFile($file, HomepageMedia::COLLECTION);

                $chosen[$field] = (string) $asset->id;

                $this->info("{$channel->code} {$field}: Media Bank #{$asset->id}".($reused ? ' (already in the bank)' : ' (imported)'));
            }

            if ($chosen) {
                $coreConfigRepository->create([
                    'channel' => $channel->code,
                    'locale' => core()->getDefaultLocaleCodeFromDefaultChannel(),
                    'general' => ['content' => ['manpleasure_home' => $chosen]],
                ]);
            }
        }

        return self::SUCCESS;
    }
}
