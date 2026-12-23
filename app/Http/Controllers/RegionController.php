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
 * What the library knows about a region: every region it knows, and then one of them.
 */
final class RegionController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $regions = new Regions(PhoneNumberUtil::getInstance());
        $region = ParseInput::region(Text::line($request->query('country')));

        if ($region === null || !$regions->isSupported($region)) {
            return $this->form($request, 'region', ['region' => null, 'regions' => $regions, 'result' => null]);
        }

        $result = RegionDemo::create()->run($region);

        return $this->elsewhere($request)
            ?? $this->result($request, 'region', ['region' => $region, 'regions' => $regions, 'result' => $result, 'subject' => $result->name]);
    }
}
