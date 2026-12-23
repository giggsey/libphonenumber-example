<?php

declare(strict_types=1);

namespace App\Providers;

use App\Library;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // A person gets nowhere near this limit. A script that asks for one page after another
        // does, and is told to wait. Pages that a cache in front answers for are never counted:
        // they do not get here. It is set here and not beside the routes, which are not read
        // again once they have been cached.
        RateLimiter::for('pages', static fn(Request $request): Limit => Limit::perMinute(60)->by((string) $request->ip()));

        // Every page says which release of the library it runs, and every form passes it on
        View::share('libraryVersion', Library::version());

        // What the frame around every page needs, whichever page or error page is inside it
        View::composer('layout', static function (ViewContract $view): void {
            $given = $view->getData();

            $view->with([
                'page' => $given['page'] ?? Route::currentRouteName() ?? '',
                'subject' => $given['subject'] ?? '',
                'indexable' => $given['indexable'] ?? false,
                'canonical' => $given['canonical'] ?? null,
                'releaseUrl' => Library::releaseUrl(),
                'phpVersion' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
                'stylesheet' => self::asset('app.css'),
                'script' => self::asset('app.js'),
                'themeScript' => self::asset('theme.js'),
                'icon' => self::asset('favicon.svg'),
            ]);
        });
    }

    /**
     * The address of a file in public/assets. It carries a fingerprint of the file's contents, so
     * the file can be kept for as long as anyone likes: when it changes, so does its address.
     */
    private static function asset(string $name): string
    {
        $hash = @hash_file('sha256', public_path('assets/' . $name));

        return '/assets/' . $name . (is_string($hash) ? '?v=' . substr($hash, 0, 10) : '');
    }
}
