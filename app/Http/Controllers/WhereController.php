<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Demo\ParseInput;
use App\Demo\Regions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use libphonenumber\PhoneNumberUtil;

/**
 * Says which country a visitor seems to be in, for the script that suggests a default region.
 *
 * The pages cannot say it themselves: they are the same for everybody, so that a cache may keep
 * them. This answer is different for each visitor and is never kept. The country is the one
 * Cloudflare works out from the visitor's address and passes on with the request, so behind
 * anything else there is no answer, and the forms are left as they are.
 */
final class WhereController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $region = ParseInput::region((string) $request->header('CF-IPCountry'));

        if ($region !== null && !(new Regions(PhoneNumberUtil::getInstance()))->isSupported($region)) {
            // Cloudflare also has codes for what is not a country, such as XX and T1
            $region = null;
        }

        return response()
            ->json(['region' => $region])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
