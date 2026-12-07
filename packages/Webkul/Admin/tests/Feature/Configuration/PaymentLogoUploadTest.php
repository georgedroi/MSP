<?php

use App\Support\ManualPaymentPolicy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Core\Repositories\CoreConfigRepository;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

/**
 * Submit the DuitNow QR payment section with complete bank details and the given logo value.
 */
function submitDuitNowLogo(mixed $logo)
{
    return post(route('admin.configuration.store', ['sales', 'payment_methods']), [
        'locale' => core()->getDefaultLocaleCodeFromDefaultChannel(),
        'channel' => core()->getDefaultChannel()->code,
        'sales' => ['payment_methods' => ['duitnowqr_manual' => [
            'active' => '1',
            'title' => 'DuitNow QR',
            'bank_name' => 'QA Bank',
            'account_name' => 'QA Account',
            'account_number' => '1234567890',
            'image' => $logo,
        ]]],
    ]);
}

/**
 * The stored DuitNow QR logo value for the default channel.
 */
function savedDuitNowLogo(): ?string
{
    return app(CoreConfigRepository::class)->findOneWhere([
        'code' => 'sales.payment_methods.duitnowqr_manual.image',
        'channel_code' => core()->getDefaultChannel()->code,
    ])?->value;
}

beforeEach(function () {
    Storage::fake();

    $this->loginAsAdmin();
});

it('keeps the saved payment logo when a save sends no new file', function (string $stray) {
    submitDuitNowLogo(UploadedFile::fake()->image('logo.png', 224, 176))->assertRedirect();

    $saved = savedDuitNowLogo();

    expect($saved)->toStartWith('configuration/');

    submitDuitNowLogo($stray)->assertRedirect();

    expect(savedDuitNowLogo())->toBe($saved);

    Storage::assertExists($saved);
})->with(['empty value' => '', 'stray zero' => '0']);

it('replaces the payment logo with a new upload and removes it when asked', function () {
    submitDuitNowLogo(UploadedFile::fake()->image('first.png', 224, 176));

    $first = savedDuitNowLogo();

    submitDuitNowLogo(UploadedFile::fake()->image('second.png', 224, 176))->assertSessionHasNoErrors();

    $second = savedDuitNowLogo();

    expect($second)->not->toBe($first)->toStartWith('configuration/');

    Storage::assertMissing($first);

    submitDuitNowLogo(['delete' => '1'])->assertSessionHasNoErrors();

    expect(savedDuitNowLogo())->toBeNull();
});

it('refuses the save and keeps the saved logo when the disk will not write the new file', function () {
    submitDuitNowLogo(UploadedFile::fake()->image('first.png', 224, 176));

    $saved = savedDuitNowLogo();

    $disk = Mockery::mock(Storage::disk());
    $disk->shouldReceive('putFileAs')->andReturn(false);
    Storage::set(config('filesystems.default'), $disk);

    submitDuitNowLogo(UploadedFile::fake()->image('second.png', 224, 176))
        ->assertSessionHasErrors(['sales.payment_methods.duitnowqr_manual.image' => trans('admin::app.configuration.index.file-not-saved')]);

    expect(savedDuitNowLogo())->toBe($saved)->not->toBe('0');
});

it('still reports a logo upload the server could not receive', function () {
    $path = tempnam(sys_get_temp_dir(), 'logo');

    file_put_contents($path, 'x');

    submitDuitNowLogo(new UploadedFile($path, 'logo.png', 'image/png', UPLOAD_ERR_INI_SIZE, true))
        ->assertSessionHasErrors('sales.payment_methods.duitnowqr_manual.image');
});

it('saves the settings when the page cache folder disappears while it is cleared', function () {
    $calls = 0;

    ResponseCache::shouldReceive('clear')->twice()->andReturnUsing(function () use (&$calls) {
        if ($calls++ === 0) {
            throw new UnexpectedValueException('Failed to open directory');
        }

        return true;
    });

    submitDuitNowLogo(UploadedFile::fake()->image('logo.png', 224, 176))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(savedDuitNowLogo())->toStartWith('configuration/');
});

it('offers the crop and zoom picker for payment logos only', function () {
    $html = get(route('admin.configuration.index', ['sales', 'payment_methods']))->assertOk()->getContent();

    expect($html)
        ->toContain('id="v-image-crop-template"')
        ->toContain("app.component('v-image-crop'")
        ->toContain(trans('payment::settings.crop-help'))
        ->and(substr_count($html, 'crop="{&quot;width&quot;:224,&quot;height&quot;:176}"'))->toBe(count(ManualPaymentPolicy::METHODS))
        ->and(substr_count($html, '<v-configurable'))->toBe(count(ManualPaymentPolicy::METHODS));
});
