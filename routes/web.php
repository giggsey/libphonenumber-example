<?php

declare(strict_types=1);

use App\Http\Controllers\CompareController;
use App\Http\Controllers\FindController;
use App\Http\Controllers\ParseController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\TypeController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

/*
 * Five pages. Each is a form, and with something filled in, what the library makes of it.
 *
 * The parse page takes the query string parameters the demo has always used (phonenumber,
 * country, language, region), so that links to the old demo still work once they are sent here.
 */

// A person gets nowhere near the limit. A script that asks for one page after another does, and
// is told to wait. Pages that a cache in front answers for are never counted: they do not get here.
RateLimiter::for('pages', static fn(Request $request): Limit => Limit::perMinute(60)->by((string) $request->ip()));

Route::middleware('throttle:pages')->group(static function (): void {
    Route::get('/', ParseController::class)->name('parse');
    Route::get('/find', FindController::class)->name('find');
    Route::get('/compare', CompareController::class)->name('compare');
    Route::get('/as-you-type', TypeController::class)->name('type');
    Route::get('/region', RegionController::class)->name('region');
});
