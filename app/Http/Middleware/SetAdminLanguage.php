<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Show the back office in the language its user picked, English or Chinese, kept in a cookie per browser. Only the
 * interface text changes: the application locale stays as it is, so product, category and page content is still read
 * and saved in the store's own locale.
 */
class SetAdminLanguage
{
    /**
     * The cookie holding the picked language.
     */
    public const COOKIE = 'msp_admin_lang';

    /**
     * Languages the back office can be shown in.
     */
    public const LANGUAGES = ['en', 'zh_CN'];

    /**
     * Switch the interface text of a back office request to the picked language.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $language = $request->cookie(self::COOKIE);

        if (self::isAdmin($request) && in_array($language, self::LANGUAGES, true)) {
            app('translator')->setLocale($language);
        }

        return $next($request);
    }

    /**
     * Whether the request is for the back office.
     */
    public static function isAdmin(Request $request): bool
    {
        $prefix = trim((string) config('app.admin_url'), '/');

        return $prefix !== '' && $request->is($prefix, $prefix.'/*');
    }

    /**
     * The language the back office is shown in now.
     */
    public static function current(): string
    {
        $locale = app('translator')->getLocale();

        return in_array($locale, self::LANGUAGES, true) ? $locale : 'en';
    }
}
