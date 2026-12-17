<?php

use App\Http\Middleware\SetAdminLanguage;
use Illuminate\Http\Request;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    config(['responsecache.enabled' => false, 'msp-admin-theme.theme' => 'studio']);

    AdminThemeServiceProvider::useStudioViews();
});

afterEach(function () {
    app('translator')->setLocale(config('app.locale'));
});

/**
 * The language button of the right rail on a back-office page.
 */
function railLanguageButton(string $html): string
{
    preg_match('#<form class="msw-rail-lang".*?</form>#s', $html, $form);

    return $form[0] ?? '';
}

it('offers the other language in the right rail and switches the back office to Chinese and back', function () {
    $this->loginAsAdmin();

    $html = get(route('admin.msp_studio.payments'))->assertOk()->assertSeeText('Sign out')->getContent();

    expect(railLanguageButton($html))->toContain('action="'.route('admin.language.update').'"')
        ->toContain('value="zh_CN"')
        ->toContain('>中文</button>');

    post(route('admin.language.update'), ['language' => 'zh_CN'], ['referer' => route('admin.msp_studio.payments')])
        ->assertRedirect(route('admin.msp_studio.payments'))
        ->assertCookie(SetAdminLanguage::COOKIE, 'zh_CN');

    $this->withCookie(SetAdminLanguage::COOKIE, 'zh_CN');

    $html = get(route('admin.msp_studio.payments'))
        ->assertOk()
        ->assertSeeText('退出登录')
        ->assertDontSeeText('Sign out')
        ->getContent();

    expect(railLanguageButton($html))->toContain('value="en"')->toContain('>EN</button>');

    $this->withCookie(SetAdminLanguage::COOKIE, 'en');

    get(route('admin.msp_studio.payments'))->assertOk()->assertSeeText('Sign out');
});

it('shows the language button in the right rail of the standard admin pages too', function () {
    $this->loginAsAdmin();

    expect(railLanguageButton(get(route('admin.account.edit'))->assertOk()->getContent()))
        ->toContain('value="zh_CN"');
});

it('refuses a language the back office does not offer', function () {
    $this->loginAsAdmin();

    post(route('admin.language.update'), ['language' => 'fr'])
        ->assertSessionHasErrors('language')
        ->assertCookieMissing(SetAdminLanguage::COOKIE);
});

it('changes only the interface text, never the store locale products and pages are read and saved in', function () {
    $request = Request::create('/'.trim(config('app.admin_url'), '/').'/sales/orders');
    $request->cookies->set(SetAdminLanguage::COOKIE, 'zh_CN');

    app(SetAdminLanguage::class)->handle($request, fn () => response('ok'));

    expect(app('translator')->getLocale())->toBe('zh_CN')
        ->and(app()->getLocale())->toBe(config('app.locale'))
        ->and(core()->getRequestedLocaleCode())->toBe(config('app.locale'));
});

it('leaves the storefront in its own language whatever the back office uses', function () {
    $request = Request::create('/checkout/cart');
    $request->cookies->set(SetAdminLanguage::COOKIE, 'zh_CN');

    app(SetAdminLanguage::class)->handle($request, fn () => response('ok'));

    expect(app('translator')->getLocale())->toBe(config('app.locale'));

    $this->withCookie(SetAdminLanguage::COOKIE, 'zh_CN');

    get(route('shop.home.index'))->assertOk();

    expect(app('translator')->getLocale())->not->toBe('zh_CN');
});
