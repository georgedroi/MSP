<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Remember where a customer was before signing in, so signing in or registering takes them back there.
 *
 * The sign-in and registration pages remember the storefront page the customer came from. A page that
 * sends a guest to sign in on purpose (checkout, an account page) pins its own address instead, which
 * the next sign-in page load keeps. Only a path on this site is stored, never a full URL, so the
 * address cannot send the customer to another site.
 */
class LoginReturn
{
    /**
     * Session key holding the path to return to after signing in.
     */
    public const SESSION_KEY = 'shop.url.intended';

    /**
     * Flashed session key marking the stored path as pinned for the next request.
     */
    public const PINNED_KEY = 'shop.url.intended_pinned';

    /**
     * Pages a customer is never returned to: sign-in, registration and password pages, the admin and
     * the API.
     */
    protected const SKIPPED_PATHS = [
        'customer/login',
        'customer/login/*',
        'customer/register',
        'customer/register/*',
        'customer/forgot-password',
        'customer/forgot-password/*',
        'customer/reset-password',
        'customer/reset-password/*',
        'customer/verify-account/*',
        'customer/resend/*',
        'api/*',
    ];

    /**
     * Send the customer to this address after signing in, ahead of the page they came from.
     */
    public static function pin(string $url): void
    {
        $path = static::storefrontPath($url, request()->getHost());

        if (! $path) {
            return;
        }

        session()->put(self::SESSION_KEY, $path);

        session()->flash(self::PINNED_KEY, true);
    }

    /**
     * On the sign-in or registration page, remember the storefront page the customer came from.
     *
     * A pinned address is kept. Coming from another sign-in or registration page (a failed attempt,
     * the Create account tab) keeps what was remembered. With no usable referring page, such as an
     * address typed in, anything remembered from an earlier visit is forgotten.
     */
    public static function remember(Request $request): void
    {
        if (session()->get(self::PINNED_KEY)) {
            return;
        }

        $referer = (string) $request->headers->get('referer');

        if (static::isSkippedSameSitePage($referer, $request->getHost())) {
            return;
        }

        $path = static::storefrontPath($referer, $request->getHost());

        if ($path) {
            session()->put(self::SESSION_KEY, $path);

            return;
        }

        session()->forget(self::SESSION_KEY);
    }

    /**
     * Take the remembered path, if any, out of the session.
     */
    public static function pull(): ?string
    {
        $path = session()->pull(self::SESSION_KEY);

        return is_string($path) && $path !== '' ? $path : null;
    }

    /**
     * Return the path and query of an address on this site that a customer may be returned to.
     */
    protected static function storefrontPath(string $url, string $host): ?string
    {
        $parts = static::sameSiteParts($url, $host);

        if (! $parts || static::isSkipped($parts['path'])) {
            return null;
        }

        return '/'.$parts['path'].(isset($parts['query']) ? '?'.$parts['query'] : '');
    }

    /**
     * Whether the address is a page on this site that a customer is never returned to.
     */
    protected static function isSkippedSameSitePage(string $url, string $host): bool
    {
        $parts = static::sameSiteParts($url, $host);

        return $parts && static::isSkipped($parts['path']);
    }

    /**
     * Split an address on this host into its trimmed path and query, or null for another site.
     */
    protected static function sameSiteParts(string $url, string $host): ?array
    {
        if ($url === '') {
            return null;
        }

        $parts = parse_url($url);

        if (
            $parts === false
            || ! isset($parts['host'])
            || strcasecmp($parts['host'], $host) !== 0
        ) {
            return null;
        }

        return [
            'path' => trim($parts['path'] ?? '', '/'),
            'query' => $parts['query'] ?? null,
        ];
    }

    /**
     * Whether a trimmed path is a page a customer is never returned to.
     */
    protected static function isSkipped(string $path): bool
    {
        $adminUrl = trim((string) config('app.admin_url'), '/');

        return Str::is([...self::SKIPPED_PATHS, $adminUrl, $adminUrl.'/*'], $path);
    }
}
