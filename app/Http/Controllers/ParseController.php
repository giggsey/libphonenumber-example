<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Demo\ParseDemo;
use App\Demo\ParseInput;
use App\Demo\Regions;
use Illuminate\Http\Request;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\HttpFoundation\Response;

/**
 * The front page: a form for a phone number and, once one is entered, everything the library
 * says about it.
 */
final class ParseController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $input = ParseInput::fromRequest($request);
        $data = ['input' => $input, 'regions' => new Regions(PhoneNumberUtil::getInstance()), 'result' => null];

        if ($input->number === '') {
            return $this->form($request, 'parse', $data);
        }

        return $this->elsewhere($request)
            ?? $this->result($request, 'parse', ['result' => ParseDemo::create()->run($input), 'subject' => $input->number] + $data);
    }
}
