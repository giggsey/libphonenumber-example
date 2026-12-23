<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tells browsers to load nothing for these pages from anywhere but this site.
 *
 * The pages have no script of their own written into them, only the one file they link to. The
 * nonce is there for Cloudflare: its bot detection writes a short script into each page as it
 * passes, and gives it the nonce it finds here so that the browser will run it. Without one the
 * browser refuses that script, and the detection has less to go on.
 */
final class SecurityHeaders
{
    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $nonce = base64_encode(random_bytes(18));

        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'none'; script-src 'self' 'nonce-{$nonce}'; style-src 'self'; img-src 'self' data:; "
                . "font-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'",
        );
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');

        return $response;
    }
}
