<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Library;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Route;
use Illuminate\Support\Arr;

/**
 * What the three pages have in common: how long their answers may be kept, and by whom.
 *
 * Nothing here depends on who is asking, so every page may be kept by a cache in front of the
 * site as well as by the browser. What a result says does depend on the release of the library,
 * so a result lives at an address that names the release (?v=9.0.46). A new release means new
 * addresses, and nothing that was kept for the old one is ever served in its place.
 */
abstract class Controller
{
    /**
     * A page with a form and nothing looked up yet.
     *
     * It shows the release of the library, so a cache keeps it only for a few minutes.
     *
     * @param array<string, mixed> $data
     * @param bool|null $indexable Whether search engines should list it. Left out, only the plain
     *                             address of the page is: not every half-filled form.
     */
    protected function form(Request $request, string $view, array $data, ?bool $indexable = null): Response
    {
        $indexable ??= $request->query->count() === 0;

        $response = response()->view($view, $data + ['indexable' => $indexable]);

        if (!$indexable) {
            $response->header('X-Robots-Tag', 'noindex, nofollow');
        }

        return $this->kept($request, $response, browser: 300, cache: 600);
    }

    /**
     * A page showing what the library made of some input, at an address that names the release.
     *
     * @param array<string, mixed> $data
     */
    protected function result(Request $request, string $view, array $data): Response
    {
        $response = response()
            ->view($view, $data + ['indexable' => false])
            ->header('X-Robots-Tag', 'noindex, nofollow');

        return $this->kept($request, $response, browser: 3600, cache: 86400);
    }

    /**
     * Where a lookup has to go first when its address does not name the installed release of
     * the library: the same address with that release in it. Null when it does.
     */
    protected function elsewhere(Request $request): ?RedirectResponse
    {
        $version = Library::version();

        if ($request->query('v') === $version) {
            return null;
        }

        $query = $request->query->all();
        unset($query['v']);

        // The page's own path, not the one that was asked for: "//" and "/find/" lead to pages
        // too, and are not addresses to send anybody to. A path rather than a full address, so
        // that it holds whatever this is served behind.
        $route = $request->route();
        $path = $route instanceof Route ? '/' . ltrim($route->uri(), '/') : '/';

        return new RedirectResponse($path . '?' . Arr::query($query + ['v' => $version]), 302, ['Cache-Control' => 'no-store']);
    }

    /**
     * Lets browsers and caches keep a response, and answers "304 Not Modified" to one that
     * already holds it.
     *
     * @param int $browser Seconds a browser may keep it for
     * @param int $cache Seconds a cache shared between visitors may
     */
    private function kept(Request $request, Response $response, int $browser, int $cache): Response
    {
        $response
            ->setPublic()
            ->setMaxAge($browser)
            ->setSharedMaxAge($cache)
            ->setEtag(substr(hash('sha256', (string) $response->getContent()), 0, 16), weak: true);

        $response->isNotModified($request);

        return $response;
    }
}
