<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Demo\FindDemo;
use App\Demo\FindInput;
use App\Demo\Regions;
use Illuminate\Http\Request;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\HttpFoundation\Response;

/**
 * Finding the phone numbers in a piece of text.
 */
final class FindController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $input = FindInput::fromRequest($request);
        $phoneUtil = PhoneNumberUtil::getInstance();
        $data = ['input' => $input, 'regions' => new Regions($phoneUtil), 'result' => null];

        if ($input->text === '') {
            return $this->form($request, 'find', $data);
        }

        if ($input->isTooLong()) {
            // The form is shown again, and says what was wrong
            return response()
                ->view('find', $data + ['indexable' => false], 422)
                ->header('X-Robots-Tag', 'noindex, nofollow')
                ->header('Cache-Control', 'no-store');
        }

        return $this->elsewhere($request)
            ?? $this->result($request, 'find', ['result' => (new FindDemo($phoneUtil))->run($input)] + $data);
    }
}
