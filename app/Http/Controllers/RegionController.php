<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Demo\ParseInput;
use App\Demo\RegionDemo;
use App\Demo\Regions;
use App\Support\Text;
use Illuminate\Http\Request;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\HttpFoundation\Response;

/**
 * What the library knows about a region: every region it knows at /region, and one of them at
 * an address of its own, such as /region/GB.
 */
final class RegionController extends Controller
{
    /**
     * @param string|null $country The two letters in the address, when one region is asked for
     */
    public function __invoke(Request $request, ?string $country = null): Response
    {
        $regions = new Regions(PhoneNumberUtil::getInstance());

        if ($country === null) {
            // The form sends its choice as ?country=GB, which is also how regions were once addressed
            $chosen = ParseInput::region(Text::line($request->query('country')));

            return $chosen !== null && $regions->isSupported($chosen)
                ? redirect()->route('region.show', ['country' => $chosen], 301)
                : $this->form($request, 'region', ['region' => null, 'regions' => $regions, 'result' => null]);
        }

        $region = ParseInput::region($country);

        if ($region === null || !$regions->isSupported($region)) {
            abort(404);
        }

        if ($region !== $country) {
            // One address for each region: /region/gb is sent on to /region/GB
            return redirect()->route('region.show', ['country' => $region], 301);
        }

        $result = RegionDemo::create()->run($region);

        // Unlike a lookup of something somebody typed, a region is a page worth finding: it has
        // one lasting address, which search engines may list, and is kept like the forms are.
        return $this->form($request, 'region', [
            'page' => 'region',
            'region' => $region,
            'regions' => $regions,
            'result' => $result,
            'subject' => $result->name,
            'canonical' => route('region.show', ['country' => $region]),
        ], indexable: true);
    }
}
