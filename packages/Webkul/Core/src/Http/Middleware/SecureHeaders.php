<?php

namespace Webkul\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Adds the browser security headers to every response: HTTPS only, no MIME sniffing, no framing by other sites,
 * a referrer that never carries full page addresses to other sites, and a content policy that blocks other sites' plugins
 * and base-address hijacking.
 */
class SecureHeaders
{
    /**
     * Request attribute a route sets to say its response may be framed by this site.
     */
    public const FRAMABLE = 'framable';

    /**
     * The referrer policy used when a route has not set its own.
     */
    public const REFERRER_POLICY = 'strict-origin-when-cross-origin';

    /**
     * Content policy rules sent on every response; framing rules are added per response.
     */
    public const CONTENT_SECURITY_POLICY = "base-uri 'self'; object-src 'self'";

    /**
     * Browser features no page of the store uses.
     */
    public const PERMISSIONS_POLICY = 'camera=(), microphone=(), geolocation=(), payment=(), usb=()';

    /**
     * Unwanted header list.
     *
     * @var array
     */
    private $unwantedHeaderList = [];

    /**
     * Handle an incoming request.
     *
     * @param  Request  $request
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $this->removeUnwantedHeaders();

        $response = $next($request);

        $this->setHeaders($response, $request);

        return $response;
    }

    /**
     * Set headers.
     *
     * @param  Response  $response
     * @param  Request  $request
     * @return void
     */
    private function setHeaders($response, $request = null)
    {
        if (! $response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', self::REFERRER_POLICY);
        }

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $response->headers->set('Permissions-Policy', self::PERMISSIONS_POLICY);

        if ($request?->attributes->get(self::FRAMABLE)) {
            $response->headers->remove('X-Frame-Options');

            $this->setContentSecurityPolicy($response, "frame-ancestors 'self'");

            return;
        }

        $response->headers->set('X-Frame-Options', 'DENY');

        $this->setContentSecurityPolicy($response, "frame-ancestors 'none'");
    }

    /**
     * Send the store's content policy with the given framing rule, unless the response already carries its own.
     *
     * @param  Response  $response
     */
    private function setContentSecurityPolicy($response, string $frameAncestors): void
    {
        if ($response->headers->has('Content-Security-Policy')) {
            return;
        }

        $response->headers->set('Content-Security-Policy', self::CONTENT_SECURITY_POLICY.'; '.$frameAncestors);
    }

    /**
     * Remove unwanted headers.
     *
     * @return void
     */
    private function removeUnwantedHeaders()
    {
        if (headers_sent()) {
            return;
        }

        foreach ($this->unwantedHeaderList as $header) {
            header_remove($header);
        }
    }
}
