<?php

declare(strict_types=1);

use App\Http\Controllers\CompareController;
use App\Http\Controllers\FindController;
use App\Http\Controllers\ParseController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\TypeController;
use App\Http\Controllers\WhereController;
use Illuminate\Support\Facades\Route;

/*
 * Five pages. Each is a form, and with something filled in, what the library makes of it.
 *
 * The parse page takes the query string parameters the demo has always used (phonenumber,
 * country, language, region), so that links to the old demo still work once they are sent here.
 */

// No more than so many a minute for one visitor: see App\Providers\AppServiceProvider
Route::middleware('throttle:pages')->group(static function (): void {
    Route::get('/', ParseController::class)->name('parse');
    Route::get('/find', FindController::class)->name('find');
    Route::get('/compare', CompareController::class)->name('compare');
    Route::get('/as-you-type', TypeController::class)->name('type');
    Route::get('/region', RegionController::class)->name('region');
    Route::get('/region/{country}', RegionController::class)->name('region.show');

    // Not a page: what the script asks to suggest a default region
    Route::get('/where', WhereController::class)->name('where');
});
